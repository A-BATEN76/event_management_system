
<?php

session_start();

require_once "config/database.php";

$message = "";

// Create CSRF token
if (empty($_SESSION['login_csrf_token'])) {
    $_SESSION['login_csrf_token'] = bin2hex(random_bytes(32));
}

if (isset($_POST['login'])) {

    // CSRF Protection
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['login_csrf_token'], $_POST['csrf_token'])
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

            $sql = "SELECT * FROM users WHERE email = ?";
            $stmt = mysqli_prepare($conn, $sql);

            if ($stmt) {

                mysqli_stmt_bind_param($stmt, "s", $email);
                mysqli_stmt_execute($stmt);

                $result = mysqli_stmt_get_result($stmt);

                if (mysqli_num_rows($result) == 1) {

                    $user = mysqli_fetch_assoc($result);

                    // Check account lock
                    if (
                        !empty($user['locked_until']) &&
                        strtotime($user['locked_until']) > time()
                    ) {

                        $message = "Too many failed attempts. Please try again later.";

                    } elseif (
                        !empty($user['locked_until']) &&
                        strtotime($user['locked_until']) <= time()
                    ) {

                        // Reset expired lock
                        $reset = mysqli_prepare(
                            $conn,
                            "UPDATE users
                             SET login_attempts = 0,
                                 locked_until = NULL
                             WHERE id = ?"
                        );

                        mysqli_stmt_bind_param($reset, "i", $user['id']);
                        mysqli_stmt_execute($reset);
                        mysqli_stmt_close($reset);

                        $user['login_attempts'] = 0;
                        $user['locked_until'] = NULL;
                    }

                    if (
                        empty($message) &&
                        password_verify($password, $user['password'])
                    ) {

                        if ($user['is_verified'] != 1) {

                            $message = "Please verify your email before logging in.";

                        } elseif (
                            !in_array($user['role'], ['admin', 'user'], true)
                        ) {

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

                            mysqli_stmt_bind_param($reset, "i", $user['id']);
                            mysqli_stmt_execute($reset);
                            mysqli_stmt_close($reset);

                            // Create secure session
                            session_regenerate_id(true);

                            $_SESSION['user_id'] = $user['id'];
                            $_SESSION['user_name'] = $user['name'];
                            $_SESSION['user_role'] = $user['role'];

                            unset($_SESSION['login_csrf_token']);

                            // Role-based Redirect
                            if ($user['role'] === 'admin') {

                                header("Location: admin/dashboard.php");
                                exit();

                            } else {

                                header("Location: user/dashboard.php");
                                exit();

                            }
                        }

                    } elseif (empty($message)) {

                        // Increase failed login attempts
                        $attempts = $user['login_attempts'] + 1;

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

                            mysqli_stmt_bind_param(
                                $update,
                                "isi",
                                $attempts,
                                $lock_until,
                                $user['id']
                            );

                            mysqli_stmt_execute($update);
                            mysqli_stmt_close($update);

                            $message = "Too many failed attempts. Account locked for 5 minutes.";

                        } else {

                            $update = mysqli_prepare(
                                $conn,
                                "UPDATE users
                                 SET login_attempts = ?
                                 WHERE id = ?"
                            );

                            mysqli_stmt_bind_param(
                                $update,
                                "ii",
                                $attempts,
                                $user['id']
                            );

                            mysqli_stmt_execute($update);
                            mysqli_stmt_close($update);

                            $message = "Wrong Password! Attempts remaining: " . (5 - $attempts);
                        }
                    }

                } else {

                    $message = "Account not found!";

                }

                mysqli_stmt_close($stmt);

            } else {

                $message = "Login could not be completed.";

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

    <title>User Login</title>

    <link rel="stylesheet" href="assets/style.css">

</head>

<body>

    <h2>Login to Your Account</h2>

    <p>
        <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
    </p>

    <form method="POST">

        <input
            type="hidden"
            name="csrf_token"
            value="<?php echo htmlspecialchars($_SESSION['login_csrf_token'], ENT_QUOTES, 'UTF-8'); ?>"
        >

        <label>Email Address:</label><br>

        <input type="email" name="email" maxlength="100" required>

        <br><br>

        <label>Password:</label><br>

        <input type="password" name="password" maxlength="72" required>

        <br><br>

        <button type="submit" name="login">Login</button>

    </form>

    <p>
        Don't have an account?
        <a href="register.php">Register</a>
    </p>

</body>

</html>
