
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

    // Check CSRF token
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

        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) ||
                  strlen($email) > 100) {

            $message = "Please enter a valid email address.";

        } elseif ($password !== $confirm_password) {

            $message = "Passwords do not match!";

        } elseif (strlen($password) < 8 || strlen($password) > 72) {

            $message = "Password must be between 8 and 72 characters.";

        } else {

            // Check existing email
            $check = "SELECT id FROM users WHERE email = ?";
            $stmt = mysqli_prepare($conn, $check);

            if ($stmt) {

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

                    $expires_at = date(
                        "Y-m-d H:i:s",
                        time() + 300
                    );

                    // Insert unverified user
                    $sql = "INSERT INTO users
                            (name, email, password, role, is_verified,
                             otp_hash, otp_expires_at)
                            VALUES (?, ?, ?, 'user', 0, ?, ?)";

                    $insert = mysqli_prepare($conn, $sql);

                    if ($insert) {

                        mysqli_stmt_bind_param(
                            $insert,
                            "sssss",
                            $name,
                            $email,
                            $hashed_password,
                            $otp_hash,
                            $expires_at
                        );

                        if (mysqli_stmt_execute($insert)) {

                            $user_id = mysqli_insert_id($conn);

                            // Send OTP email
                            if (sendOTPEmail($email, $otp)) {

                                session_regenerate_id(true);

                                $_SESSION['pending_user_id'] = $user_id;

                                header("Location: verify_otp.php");
                                exit;

                            } else {

                                // Delete account if email fails
                                $delete = mysqli_prepare(
                                    $conn,
                                    "DELETE FROM users WHERE id = ?"
                                );

                                if ($delete) {
                                    mysqli_stmt_bind_param(
                                        $delete,
                                        "i",
                                        $user_id
                                    );

                                    mysqli_stmt_execute($delete);
                                    mysqli_stmt_close($delete);
                                }

                                $message = "OTP email could not be sent. Please try again.";
                            }

                        } else {

                            $message = "Registration failed. Please try again.";

                        }

                        mysqli_stmt_close($insert);

                    } else {

                        $message = "Registration could not be completed.";

                    }
                }

                mysqli_stmt_close($stmt);

            } else {

                $message = "Registration could not be completed.";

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
    <title>User Registration</title>
    <link rel="stylesheet" href="assets/style.css">
</head>

<body>

    <h2>Create an Account</h2>

    <p><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></p>

    <form method="POST">

        <input
            type="hidden"
            name="csrf_token"
            value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>"
        >

        <label>Full Name:</label><br>
        <input type="text" name="name" maxlength="100" required>

        <br><br>

        <label>Email Address:</label><br>
        <input type="email" name="email" maxlength="100" required>

        <br><br>

        <label>Password:</label><br>
        <input type="password" name="password" minlength="8" maxlength="72" required>

        <br><br>

        <label>Confirm Password:</label><br>
        <input type="password" name="confirm_password" minlength="8" maxlength="72" required>

        <br><br>

        <button type="submit" name="register">
            Register
        </button>

    </form>

    <p>
        Already have an account?
        <a href="login.php">Login</a>
    </p>

</body>

</html>
