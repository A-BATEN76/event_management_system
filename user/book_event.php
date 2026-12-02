
<?php

session_start();

require_once "../config/database.php";

// Check user login and role
if (
    !isset($_SESSION['user_id'], $_SESSION['user_role']) ||
    $_SESSION['user_role'] !== 'user'
) {
    header("Location: ../login.php");
    exit();
}

// POST request only
if (
    $_SERVER['REQUEST_METHOD'] !== 'POST' ||
    !isset($_POST['book'])
) {
    header("Location: dashboard.php");
    exit();
}

// CSRF validation
if (
    !isset($_POST['csrf_token'], $_SESSION['csrf_token']) ||
    !is_string($_POST['csrf_token']) ||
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

// Check event and insert booking
try {

    // Check whether event exists and get registration deadline
    $event_sql = "SELECT id, registration_deadline
                  FROM events
                  WHERE id = ?";

    $event_stmt = mysqli_prepare($conn, $event_sql);

    if (!$event_stmt) {
        throw new Exception("Database prepare failed.");
    }

    mysqli_stmt_bind_param($event_stmt, "i", $event_id);

    if (!mysqli_stmt_execute($event_stmt)) {
        mysqli_stmt_close($event_stmt);
        throw new Exception("Event check failed.");
    }

    $event_result = mysqli_stmt_get_result($event_stmt);

    if (!$event_result) {
        mysqli_stmt_close($event_stmt);
        throw new Exception("Event result failed.");
    }

    if (mysqli_num_rows($event_result) === 0) {

        mysqli_stmt_close($event_stmt);

        $_SESSION['booking_message'] = "Event not found!";

        header("Location: dashboard.php");
        exit();
    }

    $event_data = mysqli_fetch_assoc($event_result);

    mysqli_stmt_close($event_stmt);


    // Check registration deadline
    if (
        !empty($event_data['registration_deadline']) &&
        strtotime($event_data['registration_deadline']) <= time()
    ) {

        $_SESSION['booking_message'] =
            "Registration deadline has passed! You cannot book this event.";

        header("Location: dashboard.php");
        exit();
    }


    // Check duplicate booking
    $check_sql = "SELECT id FROM bookings
                  WHERE user_id = ? AND event_id = ?";

    $check_stmt = mysqli_prepare($conn, $check_sql);

    if (!$check_stmt) {
        throw new Exception("Database prepare failed.");
    }

    mysqli_stmt_bind_param($check_stmt, "ii", $user_id, $event_id);

    if (!mysqli_stmt_execute($check_stmt)) {
        mysqli_stmt_close($check_stmt);
        throw new Exception("Duplicate check failed.");
    }

    $check_result = mysqli_stmt_get_result($check_stmt);

    if (!$check_result) {
        mysqli_stmt_close($check_stmt);
        throw new Exception("Duplicate result failed.");
    }

    if (mysqli_num_rows($check_result) > 0) {

        mysqli_stmt_close($check_stmt);

        $_SESSION['booking_message'] =
            "You have already booked this event!";

        header("Location: dashboard.php");
        exit();
    }

    mysqli_stmt_close($check_stmt);


    // Insert booking
    $insert_sql = "INSERT INTO bookings (user_id, event_id)
                   VALUES (?, ?)";

    $insert_stmt = mysqli_prepare($conn, $insert_sql);

    if (!$insert_stmt) {
        throw new Exception("Booking prepare failed.");
    }

    mysqli_stmt_bind_param(
        $insert_stmt,
        "ii",
        $user_id,
        $event_id
    );

    if (!mysqli_stmt_execute($insert_stmt)) {
        mysqli_stmt_close($insert_stmt);
        throw new Exception("Booking insert failed.");
    }

    mysqli_stmt_close($insert_stmt);

    $_SESSION['booking_message'] =
        "Event Booked Successfully!";

} catch (mysqli_sql_exception $e) {

    error_log("Booking Database Error: " . $e->getMessage());

    if ((int) $e->getCode() === 1062) {

        $_SESSION['booking_message'] =
            "You have already booked this event!";

    } else {

        $_SESSION['booking_message'] =
            "Booking Failed! Please try again.";

    }

} catch (Exception $e) {

    error_log("Booking Error: " . $e->getMessage());

    $_SESSION['booking_message'] =
        "Booking Failed! Please try again.";

}

// Redirect to User Dashboard
header("Location: dashboard.php");
exit();

?>
