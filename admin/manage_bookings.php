
<?php

session_start();

require_once "../config/database.php";

// Admin access check
if (
    !isset($_SESSION['user_id'], $_SESSION['user_role']) ||
    $_SESSION['user_role'] !== 'admin'
) {
    header("Location: ../login.php");
    exit();
}

// Generate CSRF token
if (
    !isset($_SESSION['csrf_token']) ||
    !is_string($_SESSION['csrf_token']) ||
    $_SESSION['csrf_token'] === ''
) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Get status update message
$booking_status_message = "";

if (isset($_SESSION['booking_status_message'])) {
    $booking_status_message = $_SESSION['booking_status_message'];
    unset($_SESSION['booking_status_message']);
}

// Fetch all bookings
$sql = "SELECT
            bookings.id AS booking_id,
            bookings.status,
            bookings.booking_date,
            users.name,
            users.email,
            events.title,
            events.event_date,
            events.event_time,
            events.location
        FROM bookings
        JOIN users ON bookings.user_id = users.id
        JOIN events ON bookings.event_id = events.id
        ORDER BY bookings.id DESC";

$result = mysqli_query($conn, $sql);

if (!$result) {
    error_log("Manage bookings query failed: " . mysqli_error($conn));
    http_response_code(500);
    die("Unable to load bookings. Please try again later.");
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Bookings</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>

<body>

    <h1>Manage All Bookings</h1>

    <?php if ($booking_status_message !== "") { ?>

        <p>
            <?php
            echo htmlspecialchars(
                $booking_status_message,
                ENT_QUOTES,
                'UTF-8'
            );
            ?>
        </p>

    <?php } ?>

    <?php if (mysqli_num_rows($result) > 0) { ?>

        <?php while ($booking = mysqli_fetch_assoc($result)) { ?>

            <h3>
                <?php
                echo htmlspecialchars($booking['title'], ENT_QUOTES, 'UTF-8');
                ?>
            </h3>

            <p>
                Booking ID:
                <?php echo (int)$booking['booking_id']; ?>
            </p>

            <p>
                User:
                <?php
                echo htmlspecialchars($booking['name'], ENT_QUOTES, 'UTF-8');
                ?>
            </p>

            <p>
                Email:
                <?php
                echo htmlspecialchars($booking['email'], ENT_QUOTES, 'UTF-8');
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
                echo htmlspecialchars(
                    substr((string)$booking['event_time'], 0, 5),
                    ENT_QUOTES,
                    'UTF-8'
                );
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

            <?php if ($booking['status'] === 'pending') { ?>

                <form action="update_booking_status.php" method="POST">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?php
                        echo htmlspecialchars(
                            $_SESSION['csrf_token'],
                            ENT_QUOTES,
                            'UTF-8'
                        );
                        ?>"
                    >

                    <input
                        type="hidden"
                        name="booking_id"
                        value="<?php echo (int)$booking['booking_id']; ?>"
                    >

                    <button type="submit" name="status" value="approved">
                        Approve
                    </button>

                    <button type="submit" name="status" value="cancelled">
                        Cancel
                    </button>

                </form>

            <?php } else { ?>

                <p>This booking has already been processed.</p>

            <?php } ?>

            <hr>

        <?php } ?>

    <?php } else { ?>

        <p>No bookings found.</p>

    <?php } ?>

    <a href="dashboard.php">Back to Dashboard</a>

</body>

</html>

<?php

mysqli_free_result($result);

?>
