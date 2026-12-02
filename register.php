
<?php

session_start();

require_once "config/database.php";
require_once "config/mail_config.php";

$message = "";

// Create CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if (isset($_POST['register'])) {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {

        $message = "Invalid request. Please refresh the page.";

    } else {

        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if ($name === "" || strlen($name) > 100) {

            $message = "Please enter a valid name.";

        } elseif (
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            strlen($email) > 100
        ) {

            $message = "Please enter a valid email address.";

        } elseif ($password !== $confirm_password) {

            $message = "Passwords do not match!";

        } elseif (strlen($password) < 8 || strlen($password) > 72) {

            $message = "Password must be between 8 and 72 characters.";

        } else {

            // Remove old unverified accounts from the previous system
            $cleanup = mysqli_prepare(
                $conn,
                "DELETE FROM users WHERE email = ? AND is_verified = 0"
            );

            if ($cleanup) {
                mysqli_stmt_bind_param($cleanup, "s", $email);
                mysqli_stmt_execute($cleanup);
                mysqli_stmt_close($cleanup);
            }

            // Check existing verified account
            $stmt = mysqli_prepare(
                $conn,
                "SELECT id FROM users WHERE email = ?"
            );

            if (!$stmt) {

                $message = "Registration could not be completed.";

            } else {

                mysqli_stmt_bind_param($stmt, "s", $email);
                mysqli_stmt_execute($stmt);

                $result = mysqli_stmt_get_result($stmt);

                if (mysqli_num_rows($result) > 0) {

                    $message = "Email already exists!";

                } else {

                    // Hash password
                    $hashed_password = password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );

                    // Generate OTP
                    $otp = (string) random_int(100000, 999999);

                    $otp_hash = password_hash(
                        $otp,
                        PASSWORD_DEFAULT
                    );

                    // Send OTP email first
                    if (sendOTPEmail($email, $otp)) {

                        // Regenerate session ID
                        session_regenerate_id(true);

                        // Store registration temporarily in session
                        // No user is inserted into the database yet

                        $_SESSION['pending_registration'] = [
                            'name' => $name,
                            'email' => $email,
                            'password' => $hashed_password,
                            'otp_hash' => $otp_hash,
                            'otp_expires_at' => time() + 300,
                            'otp_attempts' => 0,
                            'otp_last_sent_at' => time()
                        ];

                        $_SESSION['otp_csrf_token'] =
                            bin2hex(random_bytes(32));

                        header("Location: verify_otp.php");
                        exit;

                    } else {

                        $message = "OTP email could not be sent. Please try again.";

                    }
                }

                mysqli_stmt_close($stmt);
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

    <title>Create Account | Event Management System</title>

    <link rel="stylesheet" href="assets/style.css">

    <style>

        /* Registration Page */

        body {
            margin: 0;
            min-height: 100vh;
            font-family: 'Poppins', 'Segoe UI', sans-serif;

            background:
                radial-gradient(circle at 10% 5%, rgba(185, 45, 255, 0.65), transparent 28%),
                radial-gradient(circle at 90% 10%, rgba(145, 40, 255, 0.55), transparent 30%),
                radial-gradient(circle at 50% 100%, rgba(128, 35, 255, 0.5), transparent 38%),
                linear-gradient(125deg, #170052, #260078, #3900a0);

            color: #ffffff;

            display: flex;
            justify-content: center;
            align-items: center;

            padding: 45px 20px;
            box-sizing: border-box;
            overflow-x: hidden;
            position: relative;
        }

        body::before,
        body::after {
            content: "";
            position: fixed;
            border-radius: 50%;
            pointer-events: none;
            z-index: 0;
        }

        body::before {
            width: 430px;
            height: 430px;
            top: -230px;
            left: -130px;
            background: linear-gradient(135deg, #b12cff, #6b13e8);
            opacity: 0.65;
            filter: blur(2px);
        }

        body::after {
            width: 450px;
            height: 450px;
            bottom: -300px;
            right: -150px;
            background: linear-gradient(135deg, #9c25ff, #e04dff);
            opacity: 0.65;
            filter: blur(2px);
        }

        .register-wrapper {
            width: 100%;
            max-width: 665px;
            position: relative;
            z-index: 1;
            padding: 15px;
            margin: auto;
            animation: fadeIn 0.8s ease;
        }

        /* Candle Logo */

        .register-logo {
            text-align: center;
            font-size: 75px;
            line-height: 1;
            margin-bottom: 18px;
            filter: drop-shadow(0 0 18px rgba(213, 115, 255, 0.8));
            animation: candleGlow 3s ease-in-out infinite;
        }

        /* Heading */

        .register-heading {
            text-align: center;
            margin-bottom: 35px;
        }

        .register-heading h1 {
            font-size: 43px;
            font-weight: 800;
            margin: 0 0 8px;
            letter-spacing: -1.5px;
            color: #ffffff;
            text-align: center;
        }

        .register-heading h1 span {
            background: linear-gradient(90deg, #dca4ff, #ff9de8);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .register-heading p {
            color: #f0e3ff;
            font-size: 17px;
            margin: 0;
            text-align: center;
        }

        /* Registration Form - Transparent */

        .register-form {
            display: block;

            width: 100% !important;
            max-width: none !important;

            padding: 0 !important;
            margin: 0 !important;

            background: transparent !important;
            background-color: transparent !important;

            border: none !important;
            border-radius: 0 !important;
            box-shadow: none !important;
        }

        /* Form Groups */

        .register-form .form-group {
            margin-bottom: 25px;
        }

        .register-form .form-group label {
            display: block;
            color: #ffffff !important;
            font-size: 17px;
            font-weight: 650;
            margin-bottom: 10px;
        }

        .input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-icon {
            position: absolute;
            left: 20px;
            font-size: 22px;
            color: #ffffff;
            pointer-events: none;
        }

        /* Input Fields */

        .register-form .form-group input {
            display: block;

            width: 100%;
            height: 60px;

            box-sizing: border-box;

            border: 1.5px solid rgba(218, 150, 255, 0.85);
            border-radius: 17px;

            background: rgba(255, 255, 255, 0.12) !important;
            color: #ffffff !important;

            font-family: inherit;
            font-size: 16px;

            padding: 0 55px 0 65px;
            margin: 0 !important;

            outline: none;
            transition: all 0.3s ease;

            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
        }

        .register-form .form-group input::placeholder {
            color: #e8d5ff !important;
            opacity: 1;
        }

        .register-form .form-group input:focus {
            border-color: #e5a2ff;

            background: rgba(255, 255, 255, 0.17) !important;

            box-shadow:
                0 0 0 4px rgba(190, 91, 255, 0.17),
                0 0 22px rgba(196, 91, 255, 0.22);

            transform: translateY(-2px);
        }

        /* Password Toggle */

        .password-toggle {
            position: absolute;
            right: 18px;

            background: transparent !important;
            border: none !important;
            box-shadow: none !important;

            color: #ffffff;
            font-size: 21px;

            cursor: pointer;
            padding: 5px;
            transition: 0.3s;
        }

        .password-toggle:hover {
            color: #ffffff;
            transform: scale(1.12);
        }

        /* Register Button */

        .register-form .register-button {
            display: block;

            width: 100%;
            height: 67px;
            margin-top: 10px;

            border: none;
            border-radius: 19px;

            background: linear-gradient(100deg, #a900ff, #7b00ff, #d33cff);

            color: #ffffff;
            font-family: inherit;
            font-size: 21px;
            font-weight: 750;

            cursor: pointer;

            box-shadow:
                0 8px 25px rgba(178, 39, 255, 0.4),
                inset 0 1px 0 rgba(255, 255, 255, 0.35);

            transition: all 0.3s ease;
        }

        .register-form .register-button:hover {
            transform: translateY(-4px);
            box-shadow: 0 13px 32px rgba(194, 57, 255, 0.55);
            filter: brightness(1.12);
        }

        .register-form .register-button:active {
            transform: scale(0.98);
        }

        /* Error Message */

        .message {
            text-align: center;
            color: #ffffff;
            background: rgba(255, 70, 100, 0.18);
            border: 1px solid rgba(255, 140, 160, 0.5);
            border-radius: 12px;
            padding: 12px 15px;
            margin-bottom: 22px;
            font-size: 14px;
        }

        /* Login Section */

        .login-section {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;

            margin-top: 28px;

            color: #ffffff;
            font-size: 16px;
            text-align: center;
        }

        .login-section::before,
        .login-section::after {
            content: "";
            flex: 1;
            height: 1px;
            background: linear-gradient(
                90deg,
                transparent,
                rgba(220, 165, 255, 0.7)
            );
        }

        .login-section::after {
            background: linear-gradient(
                90deg,
                rgba(220, 165, 255, 0.7),
                transparent
            );
        }

        .login-section a {
            color: #ffb5f0;
            font-weight: 750;
            text-decoration: underline;
            transition: 0.3s;
        }

        .login-section a:hover {
            color: #ffffff;
        }

        /* Animations */

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes candleGlow {
            0%, 100% {
                filter: drop-shadow(0 0 12px rgba(213, 115, 255, 0.55));
            }

            50% {
                filter: drop-shadow(0 0 25px rgba(236, 155, 255, 0.95));
            }
        }

        /* Responsive */

        @media (max-width: 600px) {

            body {
                padding: 30px 14px;
            }

            .register-wrapper {
                padding: 5px;
            }

            .register-logo {
                font-size: 62px;
            }

            .register-heading h1 {
                font-size: 32px;
            }

            .register-heading p {
                font-size: 14px;
            }

            .register-form .form-group label {
                font-size: 15px;
            }

            .register-form .form-group input {
                height: 55px;
                font-size: 14px;
                border-radius: 14px;
            }

            .register-form .register-button {
                height: 58px;
                font-size: 18px;
            }

            .login-section {
                font-size: 13px;
                gap: 8px;
            }
        }

    </style>

</head>

<body>

    <div class="register-wrapper">

        <div class="register-logo">🕯️</div>

        <div class="register-heading">
            <h1>Create an <span>Account</span></h1>
            <p>Join our event community and be part of amazing experiences!</p>
        </div>

        <?php if ($message !== ""): ?>
            <div class="message">
                <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="register-form">

            <input
                type="hidden"
                name="csrf_token"
                value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>"
            >

            <div class="form-group">

                <label for="name">👤 &nbsp; Full Name:</label>

                <div class="input-wrapper">

                    <span class="input-icon">♟</span>

                    <input
                        type="text"
                        id="name"
                        name="name"
                        maxlength="100"
                        placeholder="Enter your full name"
                        autocomplete="name"
                        required
                    >

                </div>

            </div>

            <div class="form-group">

                <label for="email">✉ &nbsp; Email Address:</label>

                <div class="input-wrapper">

                    <span class="input-icon">✉</span>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        maxlength="100"
                        placeholder="Enter your email address"
                        autocomplete="email"
                        required
                    >

                </div>

            </div>

            <div class="form-group">

                <label for="password">🔒 &nbsp; Password:</label>

                <div class="input-wrapper">

                    <span class="input-icon">🔐</span>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        minlength="8"
                        maxlength="72"
                        placeholder="Enter your password"
                        autocomplete="new-password"
                        required
                    >

                    <button
                        type="button"
                        class="password-toggle"
                        onclick="togglePassword('password', this)"
                        aria-label="Show password"
                    >◉</button>

                </div>

            </div>

            <div class="form-group">

                <label for="confirm_password">🔒 &nbsp; Confirm Password:</label>

                <div class="input-wrapper">

                    <span class="input-icon">🔐</span>

                    <input
                        type="password"
                        id="confirm_password"
                        name="confirm_password"
                        minlength="8"
                        maxlength="72"
                        placeholder="Confirm your password"
                        autocomplete="new-password"
                        required
                    >

                    <button
                        type="button"
                        class="password-toggle"
                        onclick="togglePassword('confirm_password', this)"
                        aria-label="Show password"
                    >◉</button>

                </div>

            </div>

            <button
                type="submit"
                name="register"
                class="register-button"
            >
                ♟ &nbsp; Register &nbsp; →
            </button>

        </form>

        <div class="login-section">
            <span>Already have an account? <a href="login.php">Login here</a></span>
        </div>

    </div>

    <script>

        function togglePassword(inputId, button) {

            const input = document.getElementById(inputId);

            if (input.type === "password") {
                input.type = "text";
                button.innerHTML = "◎";
                button.setAttribute("aria-label", "Hide password");
            } else {
                input.type = "password";
                button.innerHTML = "◉";
                button.setAttribute("aria-label", "Show password");
            }

        }

    </script>

</body>
</html>
