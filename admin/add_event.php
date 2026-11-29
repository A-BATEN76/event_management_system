
<?php

session_start();

require_once "../config/database.php";

// Check admin access
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['user_role']) ||
    $_SESSION['user_role'] !== 'admin'
) {
    header("Location: ../login.php");
    exit();
}

// CSRF token
if (empty($_SESSION['event_csrf_token'])) {
    $_SESSION['event_csrf_token'] = bin2hex(random_bytes(32));
}

$message = "";

if (isset($_POST['add_event'])) {

    // CSRF Protection
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['event_csrf_token'], $_POST['csrf_token'])
    ) {

        $message = "Invalid request. Please refresh the page.";

    } else {

        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $event_date = $_POST['event_date'] ?? '';
        $event_time = $_POST['event_time'] ?? '';
        $location = trim($_POST['location'] ?? '');

        $created_by = $_SESSION['user_id'];

        // Validate inputs
        if ($title === '' || strlen($title) > 150) {

            $message = "Event title must be between 1 and 150 characters.";

        } elseif ($description === '') {

            $message = "Description is required.";

        } elseif ($event_date === '') {

            $message = "Event date is required.";

        } elseif (!DateTime::createFromFormat('Y-m-d', $event_date) ||
                  DateTime::createFromFormat('Y-m-d', $event_date)->format('Y-m-d') !== $event_date) {

            $message = "Please enter a valid event date.";

        } elseif ($event_time === '' ||
                  !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $event_time)) {

            $message = "Please enter a valid event time.";

        } elseif ($location === '' || strlen($location) > 255) {

            $message = "Location must be between 1 and 255 characters.";

        } else {

            $sql = "INSERT INTO events
                    (title, description, event_date, event_time, location, created_by)
                    VALUES (?, ?, ?, ?, ?, ?)";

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
                    $created_by
                );

                if (mysqli_stmt_execute($stmt)) {

                    mysqli_stmt_close($stmt);

                    $_SESSION['success_message'] = "Event Added Successfully!";

                    unset($_SESSION['event_csrf_token']);

                    header("Location: dashboard.php");
                    exit();

                } else {

                    $message = "Event Adding Failed!";

                }

                mysqli_stmt_close($stmt);

            } else {

                $message = "Could not prepare event information.";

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

    <title>Add Event</title>

    <link rel="stylesheet" href="../assets/style.css">

</head>

<body>

    <h1>Add New Event</h1>

    <p>
        <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
    </p>

    <form method="POST">

        <input
            type="hidden"
            name="csrf_token"
            value="<?php echo htmlspecialchars($_SESSION['event_csrf_token'], ENT_QUOTES, 'UTF-8'); ?>"
        >

        <label>Event Title:</label><br>

        <input type="text" name="title" maxlength="150" required>

        <br><br>

        <label>Description:</label><br>

        <textarea name="description" required></textarea>

        <br><br>

        <label>Event Date:</label><br>

        <input type="date" name="event_date" required>

        <br><br>

        <label>Event Time:</label><br>

        <input type="time" name="event_time" required>

        <br><br>

        <label>Location:</label><br>

        <input type="text" name="location" maxlength="255" required>

        <br><br>

        <button type="submit" name="add_event">
            Add Event
        </button>

    </form>

    <br>

    <a href="dashboard.php">Back to Dashboard</a>

</body>

</html>
