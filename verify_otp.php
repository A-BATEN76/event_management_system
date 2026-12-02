
<?php

session_start();

require_once "config/database.php";
require_once "config/mail_config.php";

$message = "";

// Check pending registration session
if (
    empty($_SESSION['pending_registration']) ||
    !is_array($_SESSION['pending_registration'])
) {
    header("Location: register.php");
    exit;
}

// Get pending registration information
$pending = &$_SESSION['pending_registration'];

// Create CSRF token
if (empty($_SESSION['otp_csrf_token'])) {
    $_SESSION['otp_csrf_token'] = bin2hex(random_bytes(32));
}


// =========================
// RESEND OTP AND VERIFY OTP
// =========================

if (
    isset($_POST['resend']) ||
    isset($_POST['verify'])
) {

    // CSRF validation
    if (
        !isset($_POST['csrf_token']) ||
        !isset($_SESSION['otp_csrf_token']) ||
        !hash_equals(
            $_SESSION['otp_csrf_token'],
            $_POST['csrf_token']
        )
    ) {

        $message = "Invalid request. Please refresh the page.";

    } else {


        // =========================
        // RESEND OTP
        // =========================

        if (isset($_POST['resend'])) {

            $last_sent = (int) ($pending['otp_last_sent_at'] ?? 0);

            // 60-second cooldown
            if (
                $last_sent > 0 &&
                (time() - $last_sent) < 60
            ) {

                $remaining = 60 - (time() - $last_sent);

                $message = "Please wait " . $remaining .
                           " seconds before requesting another OTP.";

            } else {

                try {

                    // Generate new OTP
                    $new_otp = (string) random_int(100000, 999999);

                    $new_otp_hash = password_hash(
                        $new_otp,
                        PASSWORD_DEFAULT
                    );

                    // Send new OTP email
                    if (sendOTPEmail($pending['email'], $new_otp)) {

                        // Update session only after successful email
                        $pending['otp_hash'] = $new_otp_hash;

                        $pending['otp_expires_at'] = time() + 300;

                        $pending['otp_attempts'] = 0;

                        $pending['otp_last_sent_at'] = time();

                        $message = "A new OTP has been sent to your email.";

                    } else {

                        $message = "Could not send OTP. Please try again.";

                    }

                } catch (Throwable $e) {

                    $message = "Could not process your request. Please try again.";

                }
            }
        }


        // =========================
        // VERIFY OTP
        // =========================

        if (isset($_POST['verify'])) {

            $otp = trim($_POST['otp'] ?? '');

            // Validate OTP format
            if (!preg_match('/^[0-9]{6}$/', $otp)) {

                $message = "Please enter a valid 6-digit OTP!";

            }

            // Maximum attempts check
            elseif ((int) $pending['otp_attempts'] >= 5) {

                $message = "Too many incorrect attempts. Please request a new OTP.";

            }

            // OTP expiry check
            elseif (
                empty($pending['otp_hash']) ||
                empty($pending['otp_expires_at']) ||
                (int) $pending['otp_expires_at'] <= time()
            ) {

                $message = "OTP expired. Please request a new OTP.";

            }

            // Verify submitted OTP
            elseif (
                password_verify(
                    $otp,
                    $pending['otp_hash']
                )
            ) {

                try {

                    // Check email again before creating account
                    $check = mysqli_prepare(
                        $conn,
                        "SELECT id FROM users WHERE email = ?"
                    );

                    if (!$check) {
                        throw new Exception("Database query failed.");
                    }

                    mysqli_stmt_bind_param(
                        $check,
                        "s",
                        $pending['email']
                    );

                    if (!mysqli_stmt_execute($check)) {
                        mysqli_stmt_close($check);
                        throw new Exception("Database query failed.");
                    }

                    $result = mysqli_stmt_get_result($check);

                    $existing = mysqli_fetch_assoc($result);

                    mysqli_stmt_close($check);

                    if ($existing) {

                        unset($_SESSION['pending_registration']);
                        unset($_SESSION['otp_csrf_token']);

                        $message = "This email is already registered.";

                    } else {

                        // =========================
                        // CREATE VERIFIED USER
                        // =========================

                        $sql = "INSERT INTO users
                                (
                                    name,
                                    email,
                                    password,
                                    role,
                                    is_verified
                                )
                                VALUES (?, ?, ?, 'user', 1)";

                        $stmt = mysqli_prepare($conn, $sql);

                        if (!$stmt) {
                            throw new Exception("Account creation failed.");
                        }

                        mysqli_stmt_bind_param(
                            $stmt,
                            "sss",
                            $pending['name'],
                            $pending['email'],
                            $pending['password']
                        );

                        if (!mysqli_stmt_execute($stmt)) {

                            mysqli_stmt_close($stmt);

                            throw new Exception("Account creation failed.");

                        }

                        // Get newly created user ID
                        $user_id = mysqli_insert_id($conn);

                        mysqli_stmt_close($stmt);

                        // Save user information before clearing session
                        $user_name = $pending['name'];
                        $user_email = $pending['email'];

                        // Regenerate session ID
                        session_regenerate_id(true);

                        // Automatic login after verification
                        $_SESSION['user_id'] = $user_id;

                        $_SESSION['user_name'] = $user_name;

                        $_SESSION['user_role'] = 'user';

                        // Remove temporary registration data
                        unset($_SESSION['pending_registration']);

                        unset($_SESSION['otp_csrf_token']);

                        unset($_SESSION['csrf_token']);

                        // Redirect to user dashboard
                        header("Location: user/dashboard.php");
                        exit;
                    }

                } catch (Throwable $e) {

                    $message = "Account creation failed. Please try again.";

                }

            } else {

                // Incorrect OTP
                $pending['otp_attempts']++;

                $remaining = 5 - (int) $pending['otp_attempts'];

                if ($remaining > 0) {

                    $message = "Incorrect OTP. Attempts remaining: " .
                               $remaining;

                } else {

                    $message = "Too many incorrect attempts. Please request a new OTP.";

                }
            }
        }
    }
}


// =========================
// REFRESH PENDING SESSION
// =========================

if (
    empty($_SESSION['pending_registration']) ||
    !is_array($_SESSION['pending_registration'])
) {
    header("Location: register.php");
    exit;
}

$pending = $_SESSION['pending_registration'];

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Verify Email | Event Management System</title>

    <link rel="stylesheet" href="assets/style.css">

</head>

<body>

    <h2>Verify Your Email</h2>

    <p>
        We have sent a 6-digit OTP to:
    </p>

    <p>
        <?php
        echo htmlspecialchars(
            $pending['email'],
            ENT_QUOTES,
            'UTF-8'
        );
        ?>
    </p>

    <?php if ($message !== ""): ?>

        <p>
            <?php
            echo htmlspecialchars(
                $message,
                ENT_QUOTES,
                'UTF-8'
            );
            ?>
        </p>

    <?php endif; ?>


    <!-- OTP Verification Form -->

    <form method="POST">

        <input
            type="hidden"
            name="csrf_token"
            value="<?php
            echo htmlspecialchars(
                $_SESSION['otp_csrf_token'],
                ENT_QUOTES,
                'UTF-8'
            );
            ?>"
        >

        <label for="otp">Enter OTP:</label>

        <br><br>

        <input
            type="text"
            id="otp"
            name="otp"
            maxlength="6"
            minlength="6"
            inputmode="numeric"
            pattern="[0-9]{6}"
            placeholder="Enter 6-digit OTP"
            required
        >

        <br><br>

        <button
            type="submit"
            name="verify"
        >
            Verify Email
        </button>

    </form>


    <br>


    <!-- Resend OTP Form -->

    <form method="POST">

        <input
            type="hidden"
            name="csrf_token"
            value="<?php
            echo htmlspecialchars(
                $_SESSION['otp_csrf_token'],
                ENT_QUOTES,
                'UTF-8'
            );
            ?>"
        >

        <button
            type="submit"
            name="resend"
        >
            Resend OTP
        </button>

    </form>

</body>

</html>
