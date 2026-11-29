
<?php

session_start();

require_once "../config/database.php";

// Check user login and role
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['user_role']) ||
    $_SESSION['user_role'] !== 'user'
) {
    header("Location: ../login.php");
    exit();
}

$user_id = (int) $_SESSION['user_id'];

// Fetch user's bookings
$sql = "SELECT
            bookings.id AS booking_id,
            bookings.status,
            bookings.booking_date,
            events.title,
            events.description,
            events.event_date,
            events.event_time,
            events.location
        FROM bookings
        JOIN events ON bookings.event_id = events.id
        WHERE bookings.user_id = ?
        ORDER BY events.event_date ASC";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die("Database error!");
}

mysqli_stmt_bind_param($stmt, "i", $user_id);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Bookings</title>

    <link rel="stylesheet" href="../assets/style.css">

</head>

<body>

    <h1>My Booked Events</h1>

    <?php if (mysqli_num_rows($result) > 0) { ?>

        <?php while ($booking = mysqli_fetch_assoc($result)) { ?>

            <h3>
                <?php
                echo htmlspecialchars($booking['title'], ENT_QUOTES, 'UTF-8');
                ?>
            </h3>

            <p>
                Description:

                <?php
                echo nl2br(
                    htmlspecialchars($booking['description'], ENT_QUOTES, 'UTF-8')
                );
                ?>
            </p>

            <p>
                Event Date:

                <?php
                echo htmlspecialchars($booking['event_date'], ENT_QUOTES, 'UTF-8');
                ?>
            </p>

            <p>
                Event Time:

                <?php
                echo htmlspecialchars(substr($booking['event_time'], 0, 5), ENT_QUOTES, 'UTF-8');
                ?>
            </p>

            <p>
                Location:

                <?php
                echo htmlspecialchars($booking['location'], ENT_QUOTES, 'UTF-8');
                ?>
            </p>

            <p>
                Booking Status:

                <?php
                echo htmlspecialchars($booking['status'], ENT_QUOTES, 'UTF-8');
                ?>
            </p>

            <p>
                Booking Date:

                <?php
                echo htmlspecialchars($booking['booking_date'], ENT_QUOTES, 'UTF-8');
                ?>
            </p>

            <hr>

        <?php } ?>

    <?php } else { ?>

        <p>You have not booked any events yet.</p>

    <?php } ?>

    <a href="dashboard.php">Back to Dashboard</a>

</body>

</html>

<?php

mysqli_stmt_close($stmt);

?>