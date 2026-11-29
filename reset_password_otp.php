
<?php

session_start();

require_once "config/database.php";
require_once "config/mail_config.php";

$message = "";

// Check reset session
if (empty($_SESSION['reset_user_id'])) {
    header("Location: forgot_password.php");
    exit;
}

$user_id = (int) $_SESSION['reset_user_id'];

// Create CSRF token
if (empty($_SESSION['reset_otp_csrf_token'])) {
    $_SESSION['reset_otp_csrf_token'] = bin2hex(random_bytes(32));
}


// Get reset user
function getResetUser($conn, $user_id, $forUpdate = false)
{
    $sql = "SELECT id, email, is_verified,
                   reset_otp_hash,
                   reset_otp_expires_at,
                   reset_otp_attempts,
                   reset_otp_last_sent_at
            FROM users
            WHERE id = ? AND is_verified = 1";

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


// Check user
try {

    $user = getResetUser($conn, $user_id);

    if (!$user) {

        unset($_SESSION['reset_user_id']);
        unset($_SESSION['reset_otp_csrf_token']);

        header("Location: forgot_password.php");
        exit;
    }

} catch (Throwable $e) {

    $user = null;
    $message = "Something went wrong. Please try again.";

}


// CSRF validation
if (isset($_POST['verify']) || isset($_POST['resend'])) {

    if (
        !isset($_POST['csrf_token']) ||
        !isset($_SESSION['reset_otp_csrf_token']) ||
        !hash_equals(
            $_SESSION['reset_otp_csrf_token'],
            $_POST['csrf_token']
        )
    ) {

        $message = "Invalid request. Please refresh the page.";

    } elseif (!$user) {

        $message = "Unable to process your request.";

    } else {


        // =========================
        // VERIFY OTP
        // =========================

        if (isset($_POST['verify'])) {

            $otp = trim($_POST['otp'] ?? '');

            if (!preg_match('/^[0-9]{6}$/', $otp)) {

                $message = "Please enter a valid 6-digit OTP.";

            } else {

                try {

                    mysqli_begin_transaction($conn);

                    $user = getResetUser($conn, $user_id, true);

                    if (!$user) {
                        throw new Exception("User not found.");
                    }

                    if ((int)$user['reset_otp_attempts'] >= 5) {

                        mysqli_rollback($conn);

                        $message = "Too many incorrect attempts. Please request a new OTP.";

                    } elseif (
                        empty($user['reset_otp_hash']) ||
                        empty($user['reset_otp_expires_at']) ||
                        strtotime($user['reset_otp_expires_at']) <= time()
                    ) {

                        mysqli_rollback($conn);

                        $message = "OTP expired. Please request a new OTP.";

                    } elseif (
                        password_verify($otp, $user['reset_otp_hash'])
                    ) {

                        mysqli_commit($conn);

                        // Mark OTP verified for password reset
                        session_regenerate_id(true);

                        $_SESSION['reset_verified_user_id'] = $user_id;
                        $_SESSION['reset_verified_at'] = time();

                        unset($_SESSION['reset_user_id']);
                        unset($_SESSION['reset_otp_csrf_token']);

                        header("Location: reset_password.php");
                        exit;

                    } else {

                        $update = mysqli_prepare(
                            $conn,
                            "UPDATE users
                             SET reset_otp_attempts = reset_otp_attempts + 1
                             WHERE id = ? AND is_verified = 1"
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

                        $attempts = (int)$user['reset_otp_attempts'] + 1;

                        $remaining = 5 - $attempts;

                        $message = $remaining > 0
                            ? "Incorrect OTP. Attempts remaining: " . $remaining
                            : "Too many incorrect attempts. Please request a new OTP.";

                    }

                } catch (Throwable $e) {

                    try {
                        mysqli_rollback($conn);
                    } catch (Throwable $ignored) {
                    }

                    $message = "OTP verification failed. Please try again.";

                }
            }
        }


        // =========================
        // RESEND OTP
        // =========================

        if (isset($_POST['resend'])) {

            $new_otp = null;

            try {

                mysqli_begin_transaction($conn);

                $user = getResetUser($conn, $user_id, true);

                if (!$user) {
                    throw new Exception("User not found.");
                }

                $last_sent = $user['reset_otp_last_sent_at'];

                if (
                    !empty($last_sent) &&
                    (time() - strtotime($last_sent)) < 60
                ) {

                    mysqli_rollback($conn);

                    $message = "Please wait 60 seconds before requesting another OTP.";

                } else {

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

                    $sql = "UPDATE users
                            SET reset_otp_hash = ?,
                                reset_otp_expires_at = ?,
                                reset_otp_attempts = 0,
                                reset_otp_last_sent_at = ?
                            WHERE id = ? AND is_verified = 1";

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

                    if (sendOTPEmail($user['email'], $new_otp)) {

                        $message = "A new OTP has been sent to your email.";

                    } else {

                        $clear = mysqli_prepare(
                            $conn,
                            "UPDATE users
                             SET reset_otp_hash = NULL,
                                 reset_otp_expires_at = NULL
                             WHERE id = ?"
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

                        $message = "Could not send OTP. Please try again later.";

                    }
                }

            } catch (Throwable $e) {

                try {
                    mysqli_rollback($conn);
                } catch (Throwable $ignored) {
                }

                $message = "Could not resend OTP. Please try again.";

            }
        }
    }
}


// Refresh user information
try {

    $user = getResetUser($conn, $user_id);

    if (!$user) {

        unset($_SESSION['reset_user_id']);
        unset($_SESSION['reset_otp_csrf_token']);

        header("Location: forgot_password.php");
        exit;
    }

} catch (Throwable $e) {

    $user = null;
    $message = "Something went wrong. Please try again.";

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Verify OTP | Evently</title>

    <link rel="stylesheet" href="assets/style.css">

    <style>

        body {
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
            background:
                radial-gradient(circle at top right, rgba(192,38,211,.2), transparent 35%),
                linear-gradient(135deg, #10082f, #211044);
            color: white;
        }

        .otp-card {
            width: 100%;
            max-width: 480px;
            padding: 45px 35px;
            border-radius: 24px;
            background: rgba(38,22,75,.85);
            border: 1px solid rgba(190,140,255,.4);
            box-shadow: 0 20px 60px rgba(0,0,0,.35);
        }

        .otp-card h1 {
            text-align: center;
            color: #e8c8ff;
            font-size: 27px;
            margin-bottom: 15px;
        }

        .otp-card p {
            text-align: center;
            color: #d2c2ed;
            line-height: 1.7;
            margin-bottom: 25px;
        }

        .otp-card label {
            display: block;
            color: #eadbff;
            font-weight: 700;
            margin-bottom: 12px;
        }

        .otp-card input {
            width: 100%;
            padding: 16px;
            border-radius: 12px;
            border: 1px solid rgba(190,140,255,.5);
            background: #21143f !important;
            color: white !important;
            outline: none;
            margin-bottom: 22px;
            font-size: 20px;
            letter-spacing: 8px;
            text-align: center;
        }

        .otp-card input::placeholder {
            color: #c4b1e4;
            letter-spacing: 3px;
        }

        .otp-card button {
            width: 100%;
            padding: 16px;
            border: none;
            border-radius: 12px;
            color: white;
            font-weight: 800;
            font-size: 16px;
            cursor: pointer;
            background: linear-gradient(100deg, #7135ff, #b52bdb, #ed36aa);
        }

        .otp-card .resend-button {
            margin-top: 14px;
            background: rgba(255,255,255,.08);
            border: 1px solid rgba(190,140,255,.4);
        }

        .otp-card .message {
            color: #ffaddb;
            font-size: 14px;
            margin-bottom: 20px;
            letter-spacing: normal;
        }

    </style>

</head>

<body>

    <div class="otp-card">

        <h1>Verify Your OTP</h1>

        <p>
            We have sent a 6-digit verification code
            to your registered email address.
        </p>

        <?php if ($message !== ""): ?>

            <div class="message">
                <?php echo htmlspecialchars(
                    $message,
                    ENT_QUOTES,
                    'UTF-8'
                ); ?>
            </div>

        <?php endif; ?>


        <form method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?php echo htmlspecialchars(
                    $_SESSION['reset_otp_csrf_token'],
                    ENT_QUOTES,
                    'UTF-8'
                ); ?>"
            >

            <label for="otp">6-DIGIT OTP</label>

            <input
                type="text"
                id="otp"
                name="otp"
                maxlength="6"
                minlength="6"
                inputmode="numeric"
                pattern="[0-9]{6}"
                placeholder="000000"
                autocomplete="one-time-code"
                required
            >

            <button type="submit" name="verify">
                Verify OTP
            </button>

            <button
                type="submit"
                name="resend"
                class="resend-button"
                formnovalidate
            >
                Resend OTP
            </button>

        </form>

    </div>

</body>

</html>
