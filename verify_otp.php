
<?php

session_start();

require_once "config/database.php";
require_once "config/mail_config.php";

$message = "";

// Check pending user session
if (empty($_SESSION['pending_user_id'])) {
    header("Location: register.php");
    exit;
}

$user_id = (int) $_SESSION['pending_user_id'];

// Create CSRF token
if (empty($_SESSION['otp_csrf_token'])) {
    $_SESSION['otp_csrf_token'] = bin2hex(random_bytes(32));
}


// Get pending user information
function getPendingUser($conn, $user_id, $forUpdate = false)
{
    $sql = "SELECT id, name, email, role, is_verified,
                   otp_hash, otp_expires_at,
                   otp_attempts, otp_last_sent_at
            FROM users
            WHERE id = ? AND is_verified = 0";

    if ($forUpdate) {
        $sql .= " FOR UPDATE";
    }

    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        throw new Exception("Database query failed.");
    }

    mysqli_stmt_bind_param($stmt, "i", $user_id);

    if (!mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        throw new Exception("Database query failed.");
    }

    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    return $user ?: null;
}


// Check pending user
try {

    $user = getPendingUser($conn, $user_id);

    if (!$user) {
        unset($_SESSION['pending_user_id']);
        unset($_SESSION['otp_csrf_token']);

        header("Location: register.php");
        exit;
    }

} catch (Throwable $e) {

    $message = "Something went wrong. Please try again.";

    $user = null;
}


// =========================
// CSRF CHECK
// =========================

if (isset($_POST['resend']) || isset($_POST['verify'])) {

    if (
        !isset($_POST['csrf_token']) ||
        !isset($_SESSION['otp_csrf_token']) ||
        !hash_equals(
            $_SESSION['otp_csrf_token'],
            $_POST['csrf_token']
        )
    ) {

        $message = "Invalid request. Please refresh the page.";

    } elseif (!$user) {

        $message = "Unable to process your request.";

    } else {


        // =========================
        // RESEND OTP
        // =========================

        if (isset($_POST['resend'])) {

            $new_otp = null;

            try {

                mysqli_begin_transaction($conn);

                // Lock user row to prevent concurrent resend requests
                $user = getPendingUser($conn, $user_id, true);

                if (!$user) {

                    throw new Exception("User not found.");

                }

                $last_sent = $user['otp_last_sent_at'];

                // 60-second cooldown
                if (
                    !empty($last_sent) &&
                    (time() - strtotime($last_sent)) < 60
                ) {

                    mysqli_rollback($conn);

                    $message = "Please wait 60 seconds before requesting another OTP.";

                } else {

                    // Generate new OTP
                    $new_otp = (string) random_int(100000, 999999);

                    $otp_hash = password_hash(
                        $new_otp,
                        PASSWORD_DEFAULT
                    );

                    $expires_at = date(
                        "Y-m-d H:i:s",
                        time() + 300
                    );

                    $sent_at = date("Y-m-d H:i:s");

                    // Update OTP information
                    $sql = "UPDATE users
                            SET otp_hash = ?,
                                otp_expires_at = ?,
                                otp_attempts = 0,
                                otp_last_sent_at = ?
                            WHERE id = ? AND is_verified = 0";

                    $stmt = mysqli_prepare($conn, $sql);

                    if (!$stmt) {
                        throw new Exception("Database update failed.");
                    }

                    mysqli_stmt_bind_param(
                        $stmt,
                        "sssi",
                        $otp_hash,
                        $expires_at,
                        $sent_at,
                        $user_id
                    );

                    if (!mysqli_stmt_execute($stmt)) {
                        mysqli_stmt_close($stmt);
                        throw new Exception("Database update failed.");
                    }

                    mysqli_stmt_close($stmt);

                    mysqli_commit($conn);

                    // Send email after database commit
                    if (sendOTPEmail($user['email'], $new_otp)) {

                        $message = "A new OTP has been sent to your email.";

                    } else {

                        // Invalidate OTP if email sending fails
                        $clear = mysqli_prepare(
                            $conn,
                            "UPDATE users
                             SET otp_hash = NULL,
                                 otp_expires_at = NULL
                             WHERE id = ? AND is_verified = 0"
                        );

                        if ($clear) {

                            mysqli_stmt_bind_param(
                                $clear,
                                "i",
                                $user_id
                            );

                            mysqli_stmt_execute($clear);
                            mysqli_stmt_close($clear);

                        }

                        $message = "Could not send OTP. Please try again after 60 seconds.";
                    }
                }

            } catch (Throwable $e) {

                try {
                    mysqli_rollback($conn);
                } catch (Throwable $ignored) {
                    // Ignore rollback errors
                }

                $message = "Could not process your request. Please try again.";
            }
        }


        // =========================
        // VERIFY OTP
        // =========================

        if (isset($_POST['verify'])) {

            $otp = trim($_POST['otp'] ?? '');

            if (!preg_match('/^[0-9]{6}$/', $otp)) {

                $message = "Please enter a valid 6-digit OTP!";

            } else {

                try {

                    mysqli_begin_transaction($conn);

                    // Get latest database information
                    // and lock the row during verification
                    $user = getPendingUser($conn, $user_id, true);

                    if (!$user) {

                        throw new Exception("User not found.");

                    }

                    // Check maximum attempts
                    if ((int) $user['otp_attempts'] >= 5) {

                        mysqli_rollback($conn);

                        $message = "Too many incorrect attempts. Please request a new OTP.";

                    } elseif (
                        empty($user['otp_hash']) ||
                        empty($user['otp_expires_at']) ||
                        strtotime($user['otp_expires_at']) <= time()
                    ) {

                        mysqli_rollback($conn);

                        $message = "OTP expired. Please request a new OTP.";

                    } elseif (
                        password_verify($otp, $user['otp_hash'])
                    ) {

                        // Verify email and clear OTP information
                        $sql = "UPDATE users
                                SET is_verified = 1,
                                    otp_hash = NULL,
                                    otp_expires_at = NULL,
                                    otp_attempts = 0,
                                    otp_last_sent_at = NULL
                                WHERE id = ? AND is_verified = 0";

                        $stmt = mysqli_prepare($conn, $sql);

                        if (!$stmt) {
                            throw new Exception("Database update failed.");
                        }

                        mysqli_stmt_bind_param(
                            $stmt,
                            "i",
                            $user_id
                        );

                        if (
                            !mysqli_stmt_execute($stmt) ||
                            mysqli_stmt_affected_rows($stmt) !== 1
                        ) {

                            mysqli_stmt_close($stmt);

                            throw new Exception("Verification failed.");
                        }

                        mysqli_stmt_close($stmt);

                        mysqli_commit($conn);

                        // Regenerate session ID
                        session_regenerate_id(true);

                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['user_name'] = $user['name'];
                        $_SESSION['user_role'] = $user['role'];

                        unset($_SESSION['pending_user_id']);
                        unset($_SESSION['otp_csrf_token']);

                        header("Location: user/dashboard.php");
                        exit;

                    } else {

                        // Increase attempts using current database value
                        $update = mysqli_prepare(
                            $conn,
                            "UPDATE users
                             SET otp_attempts = otp_attempts + 1
                             WHERE id = ? AND is_verified = 0"
                        );

                        if (!$update) {
                            throw new Exception("Database update failed.");
                        }

                        mysqli_stmt_bind_param(
                            $update,
                            "i",
                            $user_id
                        );

                        if (!mysqli_stmt_execute($update)) {
                            mysqli_stmt_close($update);
                            throw new Exception("Database update failed.");
                        }

                        mysqli_stmt_close($update);

                        mysqli_commit($conn);

                        $attempts = (int) $user['otp_attempts'] + 1;
                        $remaining = 5 - $attempts;

                        if ($remaining > 0) {

                            $message = "Incorrect OTP. Attempts remaining: " . $remaining;

                        } else {

                            $message = "Too many incorrect attempts. Please request a new OTP.";

                        }
                    }

                } catch (Throwable $e) {

                    try {
                        mysqli_rollback($conn);
                    } catch (Throwable $ignored) {
                        // Ignore rollback errors
                    }

                    $message = "Verification failed. Please try again.";
                }
            }
        }
    }
}


// Refresh user information for the page
try {

    $user = getPendingUser($conn, $user_id);

    if (!$user) {

        unset($_SESSION['pending_user_id']);
        unset($_SESSION['otp_csrf_token']);

        header("Location: register.php");
        exit;
    }

} catch (Throwable $e) {

    $user = null;
    $message = "Something went wrong. Please refresh the page.";
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Verify Email</title>

    <link rel="stylesheet" href="assets/style.css">

</head>

<body>

    <h2>Verify Your Email</h2>

    <p>We have sent a 6-digit OTP to your email address.</p>

    <p>
        <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
    </p>

    <form method="POST">

        <input
            type="hidden"
            name="csrf_token"
            value="<?php echo htmlspecialchars($_SESSION['otp_csrf_token'], ENT_QUOTES, 'UTF-8'); ?>"
        >

        <label>Enter OTP:</label><br>

        <input
            type="text"
            name="otp"
            maxlength="6"
            inputmode="numeric"
            pattern="[0-9]{6}"
            required
        >

        <br><br>

        <button type="submit" name="verify">
            Verify Email
        </button>

        <br><br>

        <button type="submit" name="resend" formnovalidate>
            Resend OTP
        </button>

    </form>

</body>

</html>
