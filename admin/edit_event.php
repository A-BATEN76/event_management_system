
<?php

session_start();

require_once "../config/database.php";

// Admin access check
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['user_role']) ||
    $_SESSION['user_role'] !== 'admin'
) {
    header("Location: ../login.php");
    exit();
}

// CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = "";

// Check Event ID
if (!isset($_GET['id']) || !ctype_digit($_GET['id'])) {
    die("Invalid Event ID!");
}

$id = (int) $_GET['id'];

// Get event information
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


// Update event
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_event'])) {

    // CSRF validation
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        die("Invalid request!");
    }

    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $event_date = $_POST['event_date'] ?? '';
    $event_time = $_POST['event_time'] ?? '';
    $location = trim($_POST['location'] ?? '');

    // Input validation
    if ($title === '' || strlen($title) > 150) {
        $message = "Title must be between 1 and 150 characters.";
    } elseif ($description === '') {
        $message = "Description is required.";
    } elseif (
        !preg_match('/^\d{4}-\d{2}-\d{2}$/', $event_date) ||
        !checkdate(
            (int) substr($event_date, 5, 2),
            (int) substr($event_date, 8, 2),
            (int) substr($event_date, 0, 4)
        )
    ) {
        $message = "Please enter a valid event date.";
    } elseif (!preg_match('/^\d{2}:\d{2}$/', $event_time)) {
        $message = "Please enter a valid event time.";
    } elseif ($location === '' || strlen($location) > 255) {
        $message = "Location must be between 1 and 255 characters.";
    } else {

        $sql = "UPDATE events
                SET title = ?, description = ?, event_date = ?,
                    event_time = ?, location = ?
                WHERE id = ?";

        $stmt = mysqli_prepare($conn, $sql);

        if ($stmt) {

            mysqli_stmt_bind_param(
                $stmt,
                "sssssi",
                $title,
                $description,
                $event_date,
                $event_time,
                $location,
                $id
            );

            if (mysqli_stmt_execute($stmt)) {

                mysqli_stmt_close($stmt);

                unset($_SESSION['csrf_token']);

                $_SESSION['success_message'] = "Event Updated Successfully!";

                header("Location: manage_events.php");
                exit();

            } else {
                $message = "Update Failed!";
            }

            mysqli_stmt_close($stmt);

        } else {
            $message = "Database error!";
        }
    }

    // Keep entered values if validation fails
    $event['title'] = $title;
    $event['description'] = $description;
    $event['event_date'] = $event_date;
    $event['event_time'] = $event_time;
    $event['location'] = $location;
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Event</title>

    <link rel="stylesheet" href="../assets/style.css">
</head>

<body>

    <h1>Edit Event</h1>

    <p><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></p>

    <form method="POST">

        <input
            type="hidden"
            name="csrf_token"
            value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>"
        >

        <label>Event Title:</label><br>

        <input
            type="text"
            name="title"
            maxlength="150"
            value="<?php echo htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8'); ?>"
            required
        >

        <br><br>

        <label>Description:</label><br>

        <textarea name="description" required><?php echo htmlspecialchars($event['description'], ENT_QUOTES, 'UTF-8'); ?></textarea>

        <br><br>

        <label>Event Date:</label><br>

        <input
            type="date"
            name="event_date"
            value="<?php echo htmlspecialchars($event['event_date'], ENT_QUOTES, 'UTF-8'); ?>"
            required
        >

        <br><br>

        <label>Event Time:</label><br>

        <input
            type="time"
            name="event_time"
            value="<?php echo htmlspecialchars(substr($event['event_time'], 0, 5), ENT_QUOTES, 'UTF-8'); ?>"
            required
        >

        <br><br>

        <label>Location:</label><br>

        <input
            type="text"
            name="location"
            maxlength="255"
            value="<?php echo htmlspecialchars($event['location'], ENT_QUOTES, 'UTF-8'); ?>"
            required
        >

        <br><br>

        <button type="submit" name="update_event">
            Update Event
        </button>

    </form>

    <br>

    <a href="manage_events.php">Back to Events</a>

</body>
</html>
