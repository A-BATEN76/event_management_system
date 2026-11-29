<?php

session_start();

// Check Admin Authentication
if (
    !isset($_SESSION['user_id'], $_SESSION['user_role']) ||
    $_SESSION['user_role'] !== 'admin'
) {
    header("Location: ../login.php");
    exit();
}

?>

<!DOCTYPE html>
<html>
<head>

    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="../assets/style.css">

</head>

<body>

    <h1>Admin Dashboard</h1>

    <h3>
        Welcome, <?php echo htmlspecialchars($_SESSION['user_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>!
    </h3>

    <p>You are logged in as Admin.</p>

    <?php

    if (isset($_SESSION['success_message'])) {

        echo "<p>" . htmlspecialchars(
            $_SESSION['success_message'],
            ENT_QUOTES,
            'UTF-8'
        ) . "</p>";

        unset($_SESSION['success_message']);

    }

    ?>

    <hr>

    <h2>Event Management</h2>

    <a href="add_event.php">Add New Event</a>

    <br><br>

    <a href="manage_events.php">Manage Events</a>

    <hr>

    <h2>Booking Management</h2>

    <a href="manage_bookings.php">Manage Bookings</a>

    <hr>

    <a href="../index.php">Home</a>

    <br><br>

    <a href="../logout.php">Logout</a>

</body>
</html>