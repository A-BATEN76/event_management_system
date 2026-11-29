<?php

session_start();

// Check User Authentication
if (
    !isset($_SESSION['user_id'], $_SESSION['user_role']) ||
    $_SESSION['user_role'] !== 'user'
) {
    header("Location: ../login.php");
    exit();
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>User Dashboard</title>

    <link rel="stylesheet" href="../assets/style.css">

</head>

<body>

    <h1>Welcome to User Dashboard</h1>

    <h3>
        Hello,
        <?php
        echo htmlspecialchars(
            $_SESSION['user_name'] ?? '',
            ENT_QUOTES,
            'UTF-8'
        );
        ?>!
    </h3>

    <p>You are successfully logged in.</p>

    <?php

    if (isset($_SESSION['booking_message'])) {

        echo "<p>" . htmlspecialchars(
            $_SESSION['booking_message'],
            ENT_QUOTES,
            'UTF-8'
        ) . "</p>";

        unset($_SESSION['booking_message']);

    }

    ?>

    <a href="../index.php">Home</a>

    <br><br>

    <a href="my_bookings.php">My Bookings</a>

    <br><br>

    <a href="../logout.php">Logout</a>

</body>
</html>