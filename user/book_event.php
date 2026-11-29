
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

// POST request only
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['book'])) {
    header("Location: dashboard.php");
    exit();
}

// CSRF validation
if (
    !isset($_POST['csrf_token']) ||
    !isset($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
) {
    $_SESSION['booking_message'] = "Invalid request! Please try again.";
    header("Location: dashboard.php");
    exit();
}

// Validate Event ID
if (
    !isset($_POST['event_id']) ||
    !is_string($_POST['event_id']) ||
    !ctype_digit($_POST['event_id']) ||
    (int) $_POST['event_id'] <= 0
) {
    $_SESSION['booking_message'] = "Invalid Event ID!";
    header("Location: dashboard.php");
    exit();
}

$event_id = (int) $_POST['event_id'];
$user_id = (int) $_SESSION['user_id'];

// Check whether event exists
$event_check = mysqli_prepare(
    $conn,
    "SELECT id FROM events WHERE id = ?"
);

if (!$event_check) {
    $_SESSION['booking_message'] = "Database error!";
    header("Location: dashboard.php");
    exit();
}

mysqli_stmt_bind_param($event_check, "i", $event_id);
mysqli_stmt_execute($event_check);

$event_result = mysqli_stmt_get_result($event_check);

if (mysqli_num_rows($event_result) === 0) {

    $_SESSION['booking_message'] = "Event not found!";

    mysqli_stmt_close($event_check);

    header("Location: dashboard.php");
    exit();
}

mysqli_stmt_close($event_check);


// Insert booking
try {

    $sql = "INSERT INTO bookings (user_id, event_id)
            VALUES (?, ?)";

    $insert_stmt = mysqli_prepare($conn, $sql);

    if (!$insert_stmt) {
        throw new Exception("Database error!");
    }

    mysqli_stmt_bind_param(
        $insert_stmt,
        "ii",
        $user_id,
        $event_id
    );

    mysqli_stmt_execute($insert_stmt);

    mysqli_stmt_close($insert_stmt);

    $_SESSION['booking_message'] =
        "Event Booked Successfully!";

} catch (mysqli_sql_exception $e) {

    // Duplicate booking
    if ((int) $e->getCode() === 1062) {

        $_SESSION['booking_message'] =
            "You have already booked this event!";

    } else {

        $_SESSION['booking_message'] =
            "Booking Failed! Please try again.";

    }

} catch (Exception $e) {

    $_SESSION['booking_message'] =
        "Booking Failed! Please try again.";

}

// Redirect to User Dashboard
header("Location: dashboard.php");
exit();

?>
