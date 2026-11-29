
<?php

session_start();

require_once "config/database.php";
require_once "config/mail_config.php";

$message = "";

// Check pending user
if (!isset($_SESSION['pending_user_id'])) {
    header("Location: register.php");
    exit;
}

$user_id = $_SESSION['pending_user_id'];

// Create CSRF token
if (empty($_SESSION['otp_csrf_token'])) {
    $_SESSION['otp_csrf_token'] = bin2hex(random_bytes(32));
}

// Get user information
$sql = "SELECT * FROM users
        WHERE id = ? AND is_verified = 0";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$user) {
    unset($_SESSION['pending_user_id']);
    header("Location: register.php");
    exit;
}


// =========================
// RESEND OTP
// =========================

if (isset($_POST['resend'])) {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['otp_csrf_token'], $_POST['csrf_token'])
    ) {
        $message = "Invalid request. Please refresh the page.";

    } else {

        $last_sent = $user['otp_last_sent_at'];

        if (!empty($last_sent) &&
            (time() - strtotime($last_sent)) < 60) {

            $message = "Please wait 60 seconds before requesting another OTP.";

        } else {

            $otp = (string) random_int(100000, 999999);

            $otp_hash = password_hash($otp, PASSWORD_DEFAULT);

            $expires_at = date("Y-m-d H:i:s", time() + 300);

            // Save new OTP before sending email
            $update = "UPDATE users
                       SET otp_hash = ?,
                           otp_expires_at = ?,
                           otp_attempts = 0,
                           otp_last_sent_at = NOW()
                       WHERE id = ? AND is_verified = 0";

            $update_stmt = mysqli_prepare($conn, $update);

            mysqli_stmt_bind_param(
                $update_stmt,
                "ssi",
                $otp_hash,
                $expires_at,
                $user_id
            );

            if (mysqli_stmt_execute($update_stmt)) {

                if (sendOTPEmail($user['email'], $otp)) {

                    $message = "A new OTP has been sent to your Gmail.";

                } else {

                    // Invalidate OTP if email sending fails
                    $clear = mysqli_prepare(
                        $conn,
                        "UPDATE users
                         SET otp_hash = NULL,
                             otp_expires_at = NULL
                         WHERE id = ?"
                    );

                    mysqli_stmt_bind_param($clear, "i", $user_id);
                    mysqli_stmt_execute($clear);
                    mysqli_stmt_close($clear);

                    $message = "Could not send OTP. Please try again after 60 seconds.";
                }

            } else {

                $message = "Could not generate a new OTP.";

            }

            mysqli_stmt_close($update_stmt);
        }
    }
}


// =========================
// VERIFY OTP
// =========================

if (isset($_POST['verify'])) {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['otp_csrf_token'], $_POST['csrf_token'])
    ) {
        $message = "Invalid request. Please refresh the page.";

    } else {

        $otp = trim($_POST['otp'] ?? '');

        if (!preg_match('/^[0-9]{6}$/', $otp)) {

            $message = "Please enter a valid 6-digit OTP!";

        } elseif ($user['otp_attempts'] >= 5) {

            $message = "Too many incorrect attempts. Please request a new OTP.";

        } elseif (
            empty($user['otp_hash']) ||
            empty($user['otp_expires_at']) ||
            strtotime($user['otp_expires_at']) < time()
        ) {

            $message = "OTP expired. Please request a new OTP.";

        } else {

            if (password_verify($otp, $user['otp_hash'])) {

                // Verify email and clear OTP data
                $update = "UPDATE users
                           SET is_verified = 1,
                               otp_hash = NULL,
                               otp_expires_at = NULL,
                               otp_attempts = 0,
                               otp_last_sent_at = NULL
                           WHERE id = ? AND is_verified = 0";

                $update_stmt = mysqli_prepare($conn, $update);

                mysqli_stmt_bind_param(
                    $update_stmt,
                    "i",
                    $user_id
                );

                if (mysqli_stmt_execute($update_stmt) &&
                    mysqli_stmt_affected_rows($update_stmt) === 1) {

                    session_regenerate_id(true);

                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_name'] = $user['name'];
                    $_SESSION['user_role'] = $user['role'];

                    unset($_SESSION['pending_user_id']);
                    unset($_SESSION['otp_csrf_token']);

                    header("Location: user/dashboard.php");
                    exit;

                } else {

                    $message = "Verification failed. Please try again.";

                }

                mysqli_stmt_close($update_stmt);

            } else {

                // Increase incorrect attempt count
                $attempts = $user['otp_attempts'] + 1;

                $update = mysqli_prepare(
                    $conn,
                    "UPDATE users SET otp_attempts = ?
                     WHERE id = ? AND is_verified = 0"
                );

                mysqli_stmt_bind_param(
                    $update,
                    "ii",
                    $attempts,
                    $user_id
                );

                mysqli_stmt_execute($update);
                mysqli_stmt_close($update);

                $remaining = 5 - $attempts;

                if ($remaining > 0) {
                    $message = "Incorrect OTP. Attempts remaining: " . $remaining;
                } else {
                    $message = "Too many incorrect attempts. Please request a new OTP.";
                }
            }
        }
    }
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

    <p>We have sent a 6-digit OTP to your Gmail account.</p>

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
