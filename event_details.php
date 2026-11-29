
<?php

session_start();

require_once "config/database.php";

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Validate Event ID
if (
    !isset($_GET['id']) ||
    !is_string($_GET['id']) ||
    !ctype_digit($_GET['id']) ||
    (int) $_GET['id'] <= 0
) {
    die("Invalid Event ID!");
}

$id = (int) $_GET['id'];

// Get Event Details
$sql = "SELECT * FROM events WHERE id = ?";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die("Database error!");
}

mysqli_stmt_bind_param($stmt, "i", $id);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) === 0) {
    mysqli_stmt_close($stmt);
    die("Event not found!");
}

$event = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Event Details</title>

    <link rel="stylesheet" href="assets/style.css">

</head>

<body>

    <h1>Event Details</h1>

    <h2>
        <?php
        echo htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8');
        ?>
    </h2>

    <p>
        Description:

        <?php
        echo nl2br(
            htmlspecialchars($event['description'], ENT_QUOTES, 'UTF-8')
        );
        ?>
    </p>

    <p>
        Date:

        <?php
        echo htmlspecialchars($event['event_date'], ENT_QUOTES, 'UTF-8');
        ?>
    </p>

    <p>
        Time:

        <?php
        echo htmlspecialchars(substr($event['event_time'], 0, 5), ENT_QUOTES, 'UTF-8');
        ?>
    </p>

    <p>
        Location:

        <?php
        echo htmlspecialchars($event['location'], ENT_QUOTES, 'UTF-8');
        ?>
    </p>

    <hr>

    <h3>Book This Event</h3>

    <?php if (
        isset($_SESSION['user_id']) &&
        isset($_SESSION['user_role']) &&
        $_SESSION['user_role'] === 'user'
    ) { ?>

        <form action="user/book_event.php" method="POST">

            <input
                type="hidden"
                name="event_id"
                value="<?php echo (int) $event['id']; ?>"
            >

            <input
                type="hidden"
                name="csrf_token"
                value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>"
            >

            <button type="submit" name="book">
                Book Now
            </button>

        </form>

    <?php } elseif (!isset($_SESSION['user_id'])) { ?>

        <p>Please login to book this event.</p>

        <a href="login.php">Login to Book</a>

    <?php } else { ?>

        <p>Admin and Organizer accounts cannot book events.</p>

    <?php } ?>

    <br>

    <a href="index.php">Back to Events</a>

</body>

</html>
