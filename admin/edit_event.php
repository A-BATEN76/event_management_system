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

// CSRF token
if (empty($_SESSION['edit_event_csrf_token'])) {
    $_SESSION['edit_event_csrf_token'] = bin2hex(random_bytes(32));
}

$message = "";

// Check Event ID
if (
    !isset($_GET['id']) ||
    !is_string($_GET['id']) ||
    !ctype_digit($_GET['id']) ||
    (int) $_GET['id'] <= 0
) {
    http_response_code(400);
    die("Invalid Event ID!");
}

$id = (int) $_GET['id'];

// Get event information
$sql = "SELECT * FROM events WHERE id = ?";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    error_log("Edit Event Prepare Error: " . mysqli_error($conn));
    die("Database error!");
}

mysqli_stmt_bind_param($stmt, "i", $id);

if (!mysqli_stmt_execute($stmt)) {
    error_log("Edit Event Execute Error: " . mysqli_stmt_error($stmt));
    mysqli_stmt_close($stmt);
    die("Database error!");
}

$result = mysqli_stmt_get_result($stmt);

if (!$result) {
    mysqli_stmt_close($stmt);
    die("Database error!");
}

if (mysqli_num_rows($result) === 0) {

    mysqli_stmt_close($stmt);

    http_response_code(404);
    die("Event not found!");
}

$event = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);


// Update event
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['update_event'])
) {

    // CSRF validation
    if (
        !isset($_POST['csrf_token'], $_SESSION['edit_event_csrf_token']) ||
        !is_string($_POST['csrf_token']) ||
        !hash_equals(
            $_SESSION['edit_event_csrf_token'],
            $_POST['csrf_token']
        )
    ) {

        $message = "Invalid request! Please refresh the page.";

    } else {

        // Read inputs safely
        $title = $_POST['title'] ?? '';
        $description = $_POST['description'] ?? '';
        $event_date = $_POST['event_date'] ?? '';
        $event_time = $_POST['event_time'] ?? '';
        $location = $_POST['location'] ?? '';

        if (
            !is_string($title) ||
            !is_string($description) ||
            !is_string($event_date) ||
            !is_string($event_time) ||
            !is_string($location)
        ) {

            $message = "Invalid input!";

        } else {

            $title = trim($title);
            $description = trim($description);
            $event_date = trim($event_date);
            $event_time = trim($event_time);
            $location = trim($location);

            // Input validation
            if (
                $title === '' ||
                (function_exists('mb_strlen')
                    ? mb_strlen($title, 'UTF-8')
                    : strlen($title)) > 150
            ) {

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

            } elseif (
                !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $event_time)
            ) {

                $message = "Please enter a valid event time.";

            } elseif (
                $location === '' ||
                (function_exists('mb_strlen')
                    ? mb_strlen($location, 'UTF-8')
                    : strlen($location)) > 255
            ) {

                $message = "Location must be between 1 and 255 characters.";

            } else {

                // Update event
                $sql = "UPDATE events
                        SET title = ?,
                            description = ?,
                            event_date = ?,
                            event_time = ?,
                            location = ?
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

                        unset($_SESSION['edit_event_csrf_token']);

                        $_SESSION['success_message'] =
                            "Event Updated Successfully!";

                        header("Location: manage_events.php");
                        exit();

                    } else {

                        error_log(
                            "Edit Event Update Error: " .
                            mysqli_stmt_error($stmt)
                        );

                        $message = "Update Failed! Please try again.";

                    }

                    mysqli_stmt_close($stmt);

                } else {

                    error_log(
                        "Edit Event Prepare Error: " .
                        mysqli_error($conn)
                    );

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
    }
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

    <p>
        <?php
        echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
        ?>
    </p>

    <form method="POST">

        <input
            type="hidden"
            name="csrf_token"
            value="<?php
                echo htmlspecialchars(
                    $_SESSION['edit_event_csrf_token'],
                    ENT_QUOTES,
                    'UTF-8'
                );
            ?>"
        >

        <label>Event Title:</label><br>

        <input
            type="text"
            name="title"
            maxlength="150"
            value="<?php
                echo htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8');
            ?>"
            required
        >

        <br><br>

        <label>Description:</label><br>

        <textarea name="description" required><?php
            echo htmlspecialchars($event['description'], ENT_QUOTES, 'UTF-8');
        ?></textarea>

        <br><br>

        <label>Event Date:</label><br>

        <input
            type="date"
            name="event_date"
            value="<?php
                echo htmlspecialchars($event['event_date'], ENT_QUOTES, 'UTF-8');
            ?>"
            required
        >

        <br><br>

        <label>Event Time:</label><br>

        <input
            type="time"
            name="event_time"
            value="<?php
                echo htmlspecialchars(substr($event['event_time'], 0, 5), ENT_QUOTES, 'UTF-8');
            ?>"
            required
        >

        <br><br>

        <label>Location:</label><br>

        <input
            type="text"
            name="location"
            maxlength="255"
            value="<?php
                echo htmlspecialchars($event['location'], ENT_QUOTES, 'UTF-8');
            ?>"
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