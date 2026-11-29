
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

        <input
            type="email"
            name="email"
            maxlength="100"
            required
        >

        <br><br>

        <label>Password:</label><br>

        <input
            type="password"
            name="password"
            maxlength="72"
            required
        >

        <br><br>

        <button type="submit" name="login">
            Login
        </button>

    </form>

    <p>
        Don't have an account?
        <a href="register.php">Register</a>
    </p>

</body>

</html>
