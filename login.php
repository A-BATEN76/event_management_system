
<?php

session_start();

require_once "config/database.php";

$message = "";

// Create CSRF token
if (empty($_SESSION['login_csrf_token'])) {
    $_SESSION['login_csrf_token'] = bin2hex(random_bytes(32));
}


// =========================
// LOGIN PROCESS
// =========================

if (isset($_POST['login'])) {

    // CSRF Protection
    if (
        !isset($_POST['csrf_token']) ||
        !isset($_SESSION['login_csrf_token']) ||
        !hash_equals(
            $_SESSION['login_csrf_token'],
            $_POST['csrf_token']
        )
    ) {

        $message = "Invalid request. Please refresh the page.";

    } else {

        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (
            !filter_var($email, FILTER_VALIDATE_EMAIL) ||
            strlen($email) > 100
        ) {

            $message = "Please enter a valid email address.";

        } elseif ($password === "" || strlen($password) > 72) {

            $message = "Please enter a valid password.";

        } else {

            try {

                mysqli_begin_transaction($conn);

                // Get user and lock the row during login
                $sql = "SELECT id, name, email, password, role,
                               is_verified, login_attempts, locked_until
                        FROM users
                        WHERE email = ?
                        FOR UPDATE";

                $stmt = mysqli_prepare($conn, $sql);

                if (!$stmt) {
                    throw new Exception("Database query failed.");
                }

                mysqli_stmt_bind_param($stmt, "s", $email);

                if (!mysqli_stmt_execute($stmt)) {
                    mysqli_stmt_close($stmt);
                    throw new Exception("Database query failed.");
                }

                $result = mysqli_stmt_get_result($stmt);
                $user = mysqli_fetch_assoc($result);

                mysqli_stmt_close($stmt);


                // Account not found
                if (!$user) {

                    mysqli_rollback($conn);

                    $message = "Invalid email or password.";

                } else {

                    $attempts = (int) $user['login_attempts'];

                    // Check account lock
                    if (
                        !empty($user['locked_until']) &&
                        strtotime($user['locked_until']) > time()
                    ) {

                        mysqli_rollback($conn);

                        $message = "Too many failed attempts. Please try again later.";

                    } else {

                        // Reset expired lock
                        if (
                            !empty($user['locked_until']) &&
                            strtotime($user['locked_until']) <= time()
                        ) {

                            $reset = mysqli_prepare(
                                $conn,
                                "UPDATE users
                                 SET login_attempts = 0,
                                     locked_until = NULL
                                 WHERE id = ?"
                            );

                            if (!$reset) {
                                throw new Exception("Database update failed.");
                            }

                            mysqli_stmt_bind_param(
                                $reset,
                                "i",
                                $user['id']
                            );

                            if (!mysqli_stmt_execute($reset)) {
                                mysqli_stmt_close($reset);
                                throw new Exception("Database update failed.");
                            }

                            mysqli_stmt_close($reset);

                            $attempts = 0;
                        }


                        // Check password
                        if (password_verify($password, $user['password'])) {

                            if ($user['is_verified'] != 1) {

                                mysqli_rollback($conn);

                                $message = "Please verify your email before logging in.";

                            } elseif (
                                !in_array(
                                    $user['role'],
                                    ['admin', 'user'],
                                    true
                                )
                            ) {

                                mysqli_rollback($conn);

                                $message = "Invalid account role.";

                            } else {

                                // Reset failed attempts
                                $reset = mysqli_prepare(
                                    $conn,
                                    "UPDATE users
                                     SET login_attempts = 0,
                                         locked_until = NULL
                                     WHERE id = ?"
                                );

                                if (!$reset) {
                                    throw new Exception("Database update failed.");
                                }

                                mysqli_stmt_bind_param(
                                    $reset,
                                    "i",
                                    $user['id']
                                );

                                if (!mysqli_stmt_execute($reset)) {
                                    mysqli_stmt_close($reset);
                                    throw new Exception("Database update failed.");
                                }

                                mysqli_stmt_close($reset);

                                mysqli_commit($conn);

                                // Create secure session
                                session_regenerate_id(true);

                                $_SESSION['user_id'] = $user['id'];
                                $_SESSION['user_name'] = $user['name'];
                                $_SESSION['user_role'] = $user['role'];

                                unset($_SESSION['login_csrf_token']);

                                // Role-based redirect
                                if ($user['role'] === 'admin') {

                                    header("Location: admin/dashboard.php");
                                    exit;

                                } else {

                                    header("Location: user/dashboard.php");
                                    exit;

                                }
                            }

                        } else {

                            // Increase failed login attempts
                            $attempts++;

                            if ($attempts >= 5) {

                                $lock_until = date(
                                    "Y-m-d H:i:s",
                                    time() + 300
                                );

                                $update = mysqli_prepare(
                                    $conn,
                                    "UPDATE users
                                     SET login_attempts = ?,
                                         locked_until = ?
                                     WHERE id = ?"
                                );

                                if (!$update) {
                                    throw new Exception("Database update failed.");
                                }

                                mysqli_stmt_bind_param(
                                    $update,
                                    "isi",
                                    $attempts,
                                    $lock_until,
                                    $user['id']
                                );

                            } else {

                                $update = mysqli_prepare(
                                    $conn,
                                    "UPDATE users
                                     SET login_attempts = ?
                                     WHERE id = ?"
                                );

                                if (!$update) {
                                    throw new Exception("Database update failed.");
                                }

                                mysqli_stmt_bind_param(
                                    $update,
                                    "ii",
                                    $attempts,
                                    $user['id']
                                );
                            }

                            if (!mysqli_stmt_execute($update)) {
                                mysqli_stmt_close($update);
                                throw new Exception("Database update failed.");
                            }

                            mysqli_stmt_close($update);

                            mysqli_commit($conn);

                            if ($attempts >= 5) {

                                $message = "Too many failed attempts. Account locked for 5 minutes.";

                            } else {

                                $message = "Invalid email or password. Attempts remaining: " . (5 - $attempts);

                            }
                        }
                    }
                }

            } catch (Throwable $e) {

                try {
                    mysqli_rollback($conn);
                } catch (Throwable $ignored) {
                    // Ignore rollback errors
                }

                $message = "Login could not be completed. Please try again.";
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

    <title>Login | Evently</title>

    <link rel="stylesheet" href="assets/style.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            font-family: 'Manrope', sans-serif;
            background:
                radial-gradient(circle at 85% 10%, rgba(192, 38, 211, .25), transparent 30%),
                radial-gradient(circle at 10% 90%, rgba(124, 58, 237, .35), transparent 35%),
                linear-gradient(135deg, #10082f, #170d3c 55%, #100824);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 35px 20px;
            overflow-x: hidden;
        }

        .login-wrapper {
            width: 100%;
            max-width: 1450px;
            min-height: 680px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            border: 1px solid rgba(190, 140, 255, .2);
            border-radius: 28px;
            overflow: hidden;
            background: rgba(255, 255, 255, .025);
            box-shadow: 0 25px 90px rgba(0, 0, 0, .4);
        }

        /* LEFT SIDE */

        .hero-section {
            padding: 65px 55px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            position: relative;
            background:
                radial-gradient(circle at 70% 25%, rgba(168, 85, 247, .23), transparent 35%),
                linear-gradient(145deg, rgba(72, 35, 125, .25), rgba(15, 8, 40, .4));
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 105px;
        }

        .brand img {
            width: 65px;
            height: 65px;
            object-fit: contain;
        }

        .brand-name {
            font-size: 32px;
            font-weight: 800;
            letter-spacing: -1px;
        }

        .brand-name small {
            display: block;
            color: #c5a8ff;
            font-size: 10px;
            letter-spacing: 2px;
            margin-top: 5px;
        }

        .hero-title {
            font-size: clamp(42px, 5vw, 75px);
            font-weight: 800;
            line-height: 1.12;
            letter-spacing: -3px;
            color: #ffffff;
            max-width: 750px;
            cursor: default;
            transition: transform .35s ease, text-shadow .35s ease;
        }

        .hero-title span {
            display: inline-block;
            background: linear-gradient(90deg, #b77aff, #e34bdb, #ff63ae);
            background-clip: text;
            -webkit-background-clip: text;
            color: transparent;
            transition: filter .35s ease;
        }

        .hero-title:hover {
            transform: translateY(-5px);
            text-shadow: 0 10px 35px rgba(180, 80, 255, .3);
        }

        .hero-title:hover span {
            filter: drop-shadow(0 0 15px rgba(220, 70, 255, .55));
        }

        .hero-description {
            margin-top: 28px;
            max-width: 600px;
            color: #d2c2ed;
            font-size: 17px;
            line-height: 1.9;
        }

        /* RIGHT SIDE */

        .form-section {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 55px;
            background: rgba(10, 6, 32, .38);
        }

        .login-card {
            width: 100%;
            max-width: 590px;
            padding: 55px 50px;
            border-radius: 25px;
            background: linear-gradient(
                145deg,
                rgba(85, 52, 145, .28),
                rgba(25, 14, 65, .75)
            );
            border: 1px solid rgba(179, 120, 255, .48);
            box-shadow:
                0 0 35px rgba(147, 51, 234, .16),
                inset 0 0 25px rgba(255, 255, 255, .025);
            backdrop-filter: blur(22px);
        }
        .login-card form {
    background: transparent !important;
    background-color: transparent !important;
    padding: 0 !important;
    border: none !important;
    border-radius: 0 !important;
    box-shadow: none !important;
    width: 100%;
}

.login-card {
    background: linear-gradient(
        145deg,
        rgba(85, 52, 145, 0.35),
        rgba(18, 10, 48, 0.92)
    ) !important;

    border: 1px solid rgba(179, 120, 255, 0.65);
    backdrop-filter: blur(25px);
}

        .form-heading {
            text-align: center;
            margin-bottom: 45px;
        }

        .form-heading h2 {
            color: #e5c7ff;
            font-size: 24px;
            font-weight: 800;
            letter-spacing: 5px;
        }

        .heading-line {
            width: 100%;
            height: 3px;
            margin-top: 23px;
            background: linear-gradient(90deg, transparent, #e52dcf, #783bff, transparent);
            border-radius: 10px;
        }

        .message {
            color: #ff9acb;
            font-size: 13px;
            margin-bottom: 20px;
            text-align: center;
            line-height: 1.6;
        }

        .form-group {
            margin-bottom: 32px;
        }

        .form-group label {
            display: block;
            color: #e6d5ff;
            font-size: 14px;
            font-weight: 800;
            margin-bottom: 13px;
            letter-spacing: 1px;
        }

        .input-wrapper {
            position: relative;
        }

        .form-group input {
            width: 100%;
            height: 65px;
            padding: 0 20px;
            border: 1px solid rgba(175, 120, 255, .55);
            border-radius: 17px;
            outline: none;
            background: rgba(255, 255, 255, .07);
            color: #ffffff;
            font-family: inherit;
            font-size: 15px;
            transition: .3s ease;
        }

        .form-group input::placeholder {
            color: #c4b1e4;
            opacity: 1;
        }

        .form-group input:focus {
            border-color: #d45aff;
            background: rgba(255, 255, 255, .11);
            box-shadow: 0 0 0 4px rgba(178, 74, 255, .13);
        }

        .password-input {
            padding-right: 60px !important;
        }

        .toggle-password {
            position: absolute;
            right: 19px;
            top: 50%;
            transform: translateY(-50%);
            color: #d8a7ff;
            background: none;
            border: none;
            cursor: pointer;
            font-size: 13px;
            font-weight: 700;
        }

        .forgot-password {
            display: block;
            text-align: right;
            margin-top: -12px;
            margin-bottom: 35px;
        }

        .forgot-password a {
            color: #f08bff;
            text-decoration: none;
            font-size: 14px;
            font-weight: 700;
            transition: .3s;
        }

        .forgot-password a:hover {
            color: #ffffff;
            text-shadow: 0 0 12px #d946ef;
        }

        .login-button {
            width: 100%;
            height: 67px;
            border: none;
            border-radius: 17px;
            background: linear-gradient(100deg, #7135ff, #b52bdb, #ed36aa);
            color: white;
            font-size: 17px;
            font-family: inherit;
            font-weight: 800;
            cursor: pointer;
            box-shadow: 0 12px 30px rgba(171, 45, 230, .28);
            transition: .35s ease;
        }

        .login-button:hover {
            transform: translateY(-4px);
            box-shadow: 0 18px 40px rgba(198, 45, 230, .45);
            filter: brightness(1.12);
        }

        .register-text {
            margin-top: 40px;
            text-align: center;
            color: #cbb9e8;
            font-size: 14px;
        }

        .register-text a {
            color: #e59aff;
            font-weight: 800;
            text-decoration: none;
            margin-left: 5px;
        }

        .register-text a:hover {
            color: white;
        }

        /* MOBILE RESPONSIVE */

        @media (max-width: 900px) {
            .login-wrapper {
                grid-template-columns: 1fr;
            }

            .hero-section {
                padding: 45px 35px;
            }

            .brand {
                margin-bottom: 55px;
            }

            .form-section {
                padding: 40px 25px;
            }
        }

        @media (max-width: 520px) {
            body {
                padding: 12px;
            }

            .login-wrapper {
                border-radius: 20px;
            }

            .hero-section {
                padding: 35px 24px;
            }

            .brand img {
                width: 52px;
                height: 52px;
            }

            .brand-name {
                font-size: 25px;
            }

            .hero-title {
                font-size: 43px;
                letter-spacing: -2px;
            }

            .hero-description {
                font-size: 14px;
            }

            .form-section {
                padding: 25px 15px;
            }

            .login-card {
                padding: 35px 22px;
            }

            .form-heading h2 {
                font-size: 19px;
                letter-spacing: 3px;
            }
        }
        /* Dark Email and Password Fields */

.form-group input {
    background: rgba(255, 255, 255, 0.07) !important;
    background-color: rgba(255, 255, 255, 0.07) !important;
    color: #ffffff !important;
    border: 1px solid rgba(175, 120, 255, 0.55);
}

/* Browser Autofill Fix */

.form-group input:-webkit-autofill,
.form-group input:-webkit-autofill:hover,
.form-group input:-webkit-autofill:focus {
    -webkit-text-fill-color: #ffffff !important;
    -webkit-box-shadow: 0 0 0 1000px #21143f inset !important;
    caret-color: #ffffff;
    transition: background-color 999999s ease-in-out 0s;
}

.form-group input::placeholder {
    color: #c4b1e4 !important;
    opacity: 1;
}
    
    </style>

</head>

<body>

<div class="login-wrapper">

    <!-- LEFT SIDE -->

    <section class="hero-section">

        <div class="brand">

            <img src="assets/evently_logo.png" alt="Evently Logo">

            <div class="brand-name">
                Evently
                <small>EVENT MANAGEMENT SYSTEM</small>
            </div>

        </div>

        <h1 class="hero-title">
            Make every event
            <span>memorable.</span>
        </h1>

        <p class="hero-description">
            Sign in to discover events, manage your plans,
            and bring unforgettable moments together.
        </p>

    </section>


    <!-- RIGHT SIDE -->

    <section class="form-section">

        <div class="login-card">

            <div class="form-heading">

                <h2>WELCOME TO EVENTLY</h2>

                <div class="heading-line"></div>

            </div>


            <?php if (!empty($message)): ?>

                <p class="message">
                    <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
                </p>

            <?php endif; ?>


            <form method="POST">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?php echo htmlspecialchars($_SESSION['login_csrf_token'], ENT_QUOTES, 'UTF-8'); ?>"
                >


                <div class="form-group">

                    <label for="email">EMAIL ADDRESS</label>

                    <div class="input-wrapper">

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

                    <label for="password">PASSWORD</label>

                    <div class="input-wrapper">

                        <input
                            type="password"
                            id="password"
                            class="password-input"
                            name="password"
                            maxlength="72"
                            placeholder="Enter your password"
                            autocomplete="current-password"
                            required
                        >

                        <button
                            type="button"
                            class="toggle-password"
                            onclick="togglePassword()"
                        >
                            SHOW
                        </button>

                    </div>

                </div>


                <div class="forgot-password">
                    <a href="forgot_password.php">Forgot password?</a>
                </div>


                <button
                    type="submit"
                    name="login"
                    class="login-button"
                >
                    Sign In to Evently &nbsp; →
                </button>

            </form>


            <p class="register-text">
                Don't have an account?

                <a href="register.php">Create an account</a>
            </p>

        </div>

    </section>

</div>


<script>

function togglePassword() {

    let password = document.getElementById("password");

    let button = document.querySelector(".toggle-password");

    if (password.type === "password") {

        password.type = "text";

        button.innerText = "HIDE";

    } else {

        password.type = "password";

        button.innerText = "SHOW";

    }

}

</script>

</body>
</html>
