
<?php

session_start();

require_once "../config/database.php";

// Check admin access
if (
    !isset($_SESSION['user_id'], $_SESSION['user_role']) ||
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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_event'])) {

    // CSRF Protection
    if (
        !isset($_POST['csrf_token'], $_SESSION['event_csrf_token']) ||
        !is_string($_POST['csrf_token']) ||
        !hash_equals($_SESSION['event_csrf_token'], $_POST['csrf_token'])
    ) {

        $message = "Invalid request. Please refresh the page.";

    } else {

        // Read inputs
        $title = $_POST['title'] ?? '';
        $description = $_POST['description'] ?? '';
        $event_date = $_POST['event_date'] ?? '';
        $event_time = $_POST['event_time'] ?? '';
        $registration_deadline = $_POST['registration_deadline'] ?? '';
        $location = $_POST['location'] ?? '';

        // Check input types
        if (
            !is_string($title) ||
            !is_string($description) ||
            !is_string($event_date) ||
            !is_string($event_time) ||
            !is_string($registration_deadline) ||
            !is_string($location)
        ) {

            $message = "Invalid input!";

        } else {

            $title = trim($title);
            $description = trim($description);
            $event_date = trim($event_date);
            $event_time = trim($event_time);
            $registration_deadline = trim($registration_deadline);
            $location = trim($location);

            $created_by = (int) $_SESSION['user_id'];

            // Validate inputs
            if (
                $title === '' ||
                (function_exists('mb_strlen')
                    ? mb_strlen($title, 'UTF-8')
                    : strlen($title)) > 150
            ) {

                $message = "Event title must be between 1 and 150 characters.";

            } elseif ($description === '') {

                $message = "Description is required.";

            } elseif ($event_date === '') {

                $message = "Event date is required.";

            } elseif ($event_time === '') {

                $message = "Event time is required.";

            } elseif ($registration_deadline === '') {

                $message = "Registration deadline is required.";

            } else {

                // Validate event date
                $date_object = DateTime::createFromFormat('!Y-m-d', $event_date);
                $date_errors = DateTime::getLastErrors();

                if (
                    !$date_object ||
                    $date_object->format('Y-m-d') !== $event_date ||
                    ($date_errors !== false &&
                        ($date_errors['warning_count'] > 0 ||
                         $date_errors['error_count'] > 0))
                ) {

                    $message = "Please enter a valid event date.";

                } elseif (
                    !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $event_time)
                ) {

                    $message = "Please enter a valid event time.";

                } else {

                    // Validate registration deadline
                    $deadline_object = DateTime::createFromFormat(
                        '!Y-m-d\TH:i',
                        $registration_deadline
                    );

                    $deadline_errors = DateTime::getLastErrors();

                    if (
                        !$deadline_object ||
                        $deadline_object->format('Y-m-d\TH:i') !== $registration_deadline ||
                        ($deadline_errors !== false &&
                            ($deadline_errors['warning_count'] > 0 ||
                             $deadline_errors['error_count'] > 0))
                    ) {

                        $message = "Please enter a valid registration deadline.";

                    } else {

                        // Create event date and time object
                        $event_datetime = DateTime::createFromFormat(
                            '!Y-m-d H:i',
                            $event_date . ' ' . $event_time
                        );

                        // Deadline must be before event start
                        if ($deadline_object >= $event_datetime) {

                            $message = "Registration deadline must be before the event date and time.";

                        } elseif (
                            $location === '' ||
                            (function_exists('mb_strlen')
                                ? mb_strlen($location, 'UTF-8')
                                : strlen($location)) > 255
                        ) {

                            $message = "Location must be between 1 and 255 characters.";

                        } else {

                            // Convert deadline to MySQL DATETIME format
                            $registration_deadline_db = $deadline_object->format(
                                'Y-m-d H:i:s'
                            );

                            // Insert event using prepared statement
                            $sql = "INSERT INTO events
                                    (
                                        title,
                                        description,
                                        event_date,
                                        event_time,
                                        location,
                                        registration_deadline,
                                        created_by
                                    )
                                    VALUES (?, ?, ?, ?, ?, ?, ?)";

                            $stmt = mysqli_prepare($conn, $sql);

                            if ($stmt) {

                                mysqli_stmt_bind_param(
                                    $stmt,
                                    "ssssssi",
                                    $title,
                                    $description,
                                    $event_date,
                                    $event_time,
                                    $location,
                                    $registration_deadline_db,
                                    $created_by
                                );

                                if (mysqli_stmt_execute($stmt)) {

                                    mysqli_stmt_close($stmt);

                                    $_SESSION['success_message'] =
                                        "Event Added Successfully!";

                                    unset($_SESSION['event_csrf_token']);

                                    header("Location: dashboard.php");
                                    exit();

                                } else {

                                    error_log(
                                        "Add Event Error: " .
                                        mysqli_stmt_error($stmt)
                                    );

                                    $message = "Event Adding Failed! Please try again.";

                                }

                                mysqli_stmt_close($stmt);

                            } else {

                                error_log(
                                    "Add Event Prepare Error: " .
                                    mysqli_error($conn)
                                );

                                $message = "Could not prepare event information.";

                            }
                        }
                    }
                }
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
                    $_SESSION['event_csrf_token'],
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
            required
        >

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

        <label>Registration Deadline:</label><br>

        <input
            type="datetime-local"
            name="registration_deadline"
            required
        >

        <br><br>

        <label>Location:</label><br>

        <input
            type="text"
            name="location"
            maxlength="255"
            required
        >

        <br><br>

        <button type="submit" name="add_event">
            Add Event
        </button>

    </form>

    <br>

    <a href="dashboard.php">Back to Dashboard</a>

</body>

</html>
