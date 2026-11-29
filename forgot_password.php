
<?php

session_start();

require_once "config/database.php";
require_once "config/mail_config.php";

$message = "";
$success = false;

// Create CSRF token
if (empty($_SESSION['forgot_csrf_token'])) {
    $_SESSION['forgot_csrf_token'] = bin2hex(random_bytes(32));
}

if (isset($_POST['send_otp'])) {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals(
            $_SESSION['forgot_csrf_token'],
            $_POST['csrf_token']
        )
    ) {

        $message = "Invalid request. Please refresh the page.";

    } else {

        $email = trim($_POST['email'] ?? '');

        if (
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            strlen($email) > 100
        ) {

            $message = "Please enter a valid email address.";

        } else {

            $sql = "SELECT id, email, is_verified,
                           reset_otp_last_sent_at
                    FROM users
                    WHERE email = ?
                    LIMIT 1";

            $stmt = mysqli_prepare($conn, $sql);

            if ($stmt) {

                mysqli_stmt_bind_param($stmt, "s", $email);
                mysqli_stmt_execute($stmt);

                $result = mysqli_stmt_get_result($stmt);
                $user = mysqli_fetch_assoc($result);

                mysqli_stmt_close($stmt);

                if (!$user || (int)$user['is_verified'] !== 1) {

                    $message = "If this email belongs to a verified account, an OTP will be sent.";

                } else {

                    $last_sent = $user['reset_otp_last_sent_at'];

                    if (
                        !empty($last_sent) &&
                        (time() - strtotime($last_sent)) < 60
                    ) {

                        $message = "Please wait 60 seconds before requesting another OTP.";

                    } else {

                        $otp = (string) random_int(100000, 999999);

                        $otp_hash = password_hash(
                            $otp,
                            PASSWORD_DEFAULT
                        );

                        $expires_at = date(
                            "Y-m-d H:i:s",
                            time() + 300
                        );

                        $sent_at = date("Y-m-d H:i:s");

                        $update = mysqli_prepare(
                            $conn,
                            "UPDATE users
                             SET reset_otp_hash = ?,
                                 reset_otp_expires_at = ?,
                                 reset_otp_attempts = 0,
                                 reset_otp_last_sent_at = ?
                             WHERE id = ? AND is_verified = 1"
                        );

                        if ($update) {

                            mysqli_stmt_bind_param(
                                $update,
                                "sssi",
                                $otp_hash,
                                $expires_at,
                                $sent_at,
                                $user['id']
                            );

                            if (mysqli_stmt_execute($update)) {

                                mysqli_stmt_close($update);

                                if (sendOTPEmail($email, $otp)) {

                                    session_regenerate_id(true);

                                    $_SESSION['reset_user_id'] =
                                        (int)$user['id'];

                                    $_SESSION['reset_otp_csrf_token'] =
                                        bin2hex(random_bytes(32));

                                    unset($_SESSION['forgot_csrf_token']);

                                    header("Location: reset_password_otp.php");
                                    exit;

                                } else {

                                    $clear = mysqli_prepare(
                                        $conn,
                                        "UPDATE users
                                         SET reset_otp_hash = NULL,
                                             reset_otp_expires_at = NULL,
                                             reset_otp_attempts = 0
                                         WHERE id = ?"
                                    );

                                    if ($clear) {
                                        mysqli_stmt_bind_param(
                                            $clear,
                                            "i",
                                            $user['id']
                                        );

                                        mysqli_stmt_execute($clear);
                                        mysqli_stmt_close($clear);
                                    }

                                    $message = "OTP email could not be sent. Please try again.";
                                }

                            } else {

                                mysqli_stmt_close($update);
                                $message = "Something went wrong. Please try again.";

                            }

                        } else {

                            $message = "Something went wrong. Please try again.";

                        }
                    }
                }

            } else {

                $message = "Something went wrong. Please try again.";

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

    <title>Forgot Password | Evently</title>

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

        .forgot-card {
            width: 100%;
            max-width: 480px;
            padding: 45px 35px;
            border-radius: 24px;
            background: rgba(38, 22, 75, .85);
            border: 1px solid rgba(190,140,255,.4);
            box-shadow: 0 20px 60px rgba(0,0,0,.35);
        }

        .forgot-card h1 {
            text-align: center;
            color: #e8c8ff;
            font-size: 27px;
            margin-bottom: 15px;
        }

        .forgot-card p {
            text-align: center;
            color: #d2c2ed;
            line-height: 1.7;
            margin-bottom: 28px;
        }

        .forgot-card label {
            display: block;
            color: #eadbff;
            font-weight: 700;
            margin-bottom: 12px;
        }

        .forgot-card input {
            width: 100%;
            padding: 16px;
            border-radius: 12px;
            border: 1px solid rgba(190,140,255,.5);
            background: #21143f !important;
            color: white !important;
            outline: none;
            margin-bottom: 22px;
        }

        .forgot-card input::placeholder {
            color: #c4b1e4;
        }

        .forgot-card button {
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

        .forgot-card .message {
            color: #ffaddb;
            font-size: 14px;
            margin-bottom: 20px;
        }

        .forgot-card a {
            display: block;
            text-align: center;
            margin-top: 25px;
            color: #e59aff;
            text-decoration: none;
        }

    </style>

</head>

<body>

    <div class="forgot-card">

        <h1>Forgot Password?</h1>

        <p>
            Enter your registered email address.
            We will send you a 6-digit verification code.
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
                    $_SESSION['forgot_csrf_token'],
                    ENT_QUOTES,
                    'UTF-8'
                ); ?>"
            >

            <label for="email">EMAIL ADDRESS</label>

            <input
                type="email"
                id="email"
                name="email"
                maxlength="100"
                placeholder="Enter your registered email"
                required
            >

            <button type="submit" name="send_otp">
                Send Verification Code
            </button>

        </form>

        <a href="login.php">Back to Login</a>

    </div>

</body>
</html>
