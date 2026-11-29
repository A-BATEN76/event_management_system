
<?php

session_start();

require_once "config/database.php";

$message = "";

// Check verified reset session
if (
    empty($_SESSION['reset_verified_user_id']) ||
    empty($_SESSION['reset_verified_at']) ||
    (time() - $_SESSION['reset_verified_at']) > 600
) {

    unset($_SESSION['reset_verified_user_id']);
    unset($_SESSION['reset_verified_at']);
    unset($_SESSION['reset_password_csrf_token']);

    header("Location: forgot_password.php");
    exit;
}

$user_id = (int) $_SESSION['reset_verified_user_id'];

// Create CSRF token
if (empty($_SESSION['reset_password_csrf_token'])) {
    $_SESSION['reset_password_csrf_token'] = bin2hex(random_bytes(32));
}


// Process password reset
if (isset($_POST['reset_password'])) {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals(
            $_SESSION['reset_password_csrf_token'],
            $_POST['csrf_token']
        )
    ) {

        $message = "Invalid request. Please refresh the page.";

    } else {

        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if (
            strlen($password) < 8 ||
            strlen($password) > 72
        ) {

            $message = "Password must be between 8 and 72 characters.";

        } elseif ($password !== $confirm_password) {

            $message = "Passwords do not match.";

        } else {

            $hashed_password = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            try {

                mysqli_begin_transaction($conn);

                // Lock verified user row
                $check = mysqli_prepare(
    $conn,
    "SELECT id
     FROM users
     WHERE id = ?
       AND is_verified = 1
       AND reset_otp_hash IS NOT NULL
     FOR UPDATE"
);

                if (!$check) {
                    throw new Exception("Database query failed.");
                }

                mysqli_stmt_bind_param(
                    $check,
                    "i",
                    $user_id
                );

                mysqli_stmt_execute($check);

                $result = mysqli_stmt_get_result($check);
                $user = mysqli_fetch_assoc($result);

                mysqli_stmt_close($check);

                if (!$user) {

                    throw new Exception("Password reset authorization expired. Please verify your OTP again.");

                }

                // Update password and clear reset OTP
                $sql = "UPDATE users
                        SET password = ?,
                            reset_otp_hash = NULL,
                            reset_otp_expires_at = NULL,
                            reset_otp_attempts = 0,
                            reset_otp_last_sent_at = NULL
                        WHERE id = ? AND is_verified = 1";

                $stmt = mysqli_prepare($conn, $sql);

                if (!$stmt) {
                    throw new Exception("Database update failed.");
                }

                mysqli_stmt_bind_param(
                    $stmt,
                    "si",
                    $hashed_password,
                    $user_id
                );

                if (!mysqli_stmt_execute($stmt)) {

                    mysqli_stmt_close($stmt);

                    throw new Exception("Password update failed.");

                }

                mysqli_stmt_close($stmt);

                mysqli_commit($conn);

                // Clear reset session
                unset($_SESSION['reset_user_id']);
                unset($_SESSION['reset_verified_user_id']);
                unset($_SESSION['reset_verified_at']);
                unset($_SESSION['reset_otp_csrf_token']);
                unset($_SESSION['reset_password_csrf_token']);

                // Regenerate session ID
                session_regenerate_id(true);

                // Redirect to login
                header("Location: login.php?password_reset=success");
                exit;

            } catch (Throwable $e) {

                try {
                    mysqli_rollback($conn);
                } catch (Throwable $ignored) {
                }

                $message = "Could not reset password. Please verify your OTP again.";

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

    <title>Reset Password | Evently</title>

    <link rel="stylesheet" href="assets/style.css">

    <style>

        body {
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;

            background:
                radial-gradient(
                    circle at top right,
                    rgba(192,38,211,.2),
                    transparent 35%
                ),
                linear-gradient(135deg, #10082f, #211044);

            color: white;
        }

        .reset-card {
            width: 100%;
            max-width: 480px;
            padding: 45px 35px;
            border-radius: 24px;

            background: rgba(38,22,75,.85);
            border: 1px solid rgba(190,140,255,.4);

            box-shadow: 0 20px 60px rgba(0,0,0,.35);
        }

        .reset-card h1 {
            text-align: center;
            color: #e8c8ff;
            font-size: 27px;
            margin-bottom: 15px;
        }

        .reset-card p {
            text-align: center;
            color: #d2c2ed;
            line-height: 1.7;
            margin-bottom: 28px;
        }

        .reset-card label {
            display: block;
            color: #eadbff;
            font-weight: 700;
            margin-bottom: 12px;
        }

        .reset-card input {
            width: 100%;
            padding: 16px;
            border-radius: 12px;

            border: 1px solid rgba(190,140,255,.5);

            background: #21143f !important;
            color: white !important;

            outline: none;
            margin-bottom: 22px;
        }

        .reset-card input::placeholder {
            color: #c4b1e4;
        }

        .reset-card button {
            width: 100%;
            padding: 16px;

            border: none;
            border-radius: 12px;

            color: white;
            font-weight: 800;
            font-size: 16px;

            cursor: pointer;

            background: linear-gradient(
                100deg,
                #7135ff,
                #b52bdb,
                #ed36aa
            );
        }

        .reset-card .message {
            color: #ffaddb;
            font-size: 14px;
            margin-bottom: 20px;
        }

    </style>

</head>

<body>

    <div class="reset-card">

        <h1>Create New Password</h1>

        <p>
            Choose a new password for your Evently account.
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
                    $_SESSION['reset_password_csrf_token'],
                    ENT_QUOTES,
                    'UTF-8'
                ); ?>"
            >

            <label for="password">NEW PASSWORD</label>

            <input
                type="password"
                id="password"
                name="password"
                minlength="8"
                maxlength="72"
                placeholder="Enter new password"
                autocomplete="new-password"
                required
            >

            <label for="confirm_password">CONFIRM PASSWORD</label>

            <input
                type="password"
                id="confirm_password"
                name="confirm_password"
                minlength="8"
                maxlength="72"
                placeholder="Confirm new password"
                autocomplete="new-password"
                required
            >

            <button type="submit" name="reset_password">
                Reset Password
            </button>

        </form>

    </div>

</body>

</html>
