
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

// POST requests only
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: manage_bookings.php");
    exit();
}

// CSRF protection
if (
    !isset($_POST['csrf_token'], $_SESSION['csrf_token']) ||
    !is_string($_POST['csrf_token']) ||
    !is_string($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
) {
    $_SESSION['booking_status_message'] = "Invalid request. Please try again.";
    header("Location: manage_bookings.php");
    exit();
}

// Validate booking ID
if (
    !isset($_POST['booking_id']) ||
    !is_string($_POST['booking_id']) ||
    !ctype_digit($_POST['booking_id']) ||
    (int)$_POST['booking_id'] < 1
) {
    $_SESSION['booking_status_message'] = "Invalid booking ID.";
    header("Location: manage_bookings.php");
    exit();
}

$booking_id = (int)$_POST['booking_id'];

// Validate status
if (
    !isset($_POST['status']) ||
    !is_string($_POST['status'])
) {
    $_SESSION['booking_status_message'] = "Invalid booking status.";
    header("Location: manage_bookings.php");
    exit();
}

$status = $_POST['status'];

$allowed_statuses = ['approved', 'cancelled'];

if (!in_array($status, $allowed_statuses, true)) {
    $_SESSION['booking_status_message'] = "Invalid booking status.";
    header("Location: manage_bookings.php");
    exit();
}

// Update only pending bookings
$sql = "UPDATE bookings
        SET status = ?
        WHERE id = ? AND status = 'pending'";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    error_log("Booking status prepare failed: " . mysqli_error($conn));
    $_SESSION['booking_status_message'] = "Unable to update booking status.";
    header("Location: manage_bookings.php");
    exit();
}

mysqli_stmt_bind_param($stmt, "si", $status, $booking_id);

if (mysqli_stmt_execute($stmt)) {

    if (mysqli_stmt_affected_rows($stmt) === 1) {
        $_SESSION['booking_status_message'] = "Booking status updated successfully.";
    } else {
        $_SESSION['booking_status_message'] = "Booking not found or already processed.";
    }

} else {

    error_log("Booking status update failed: " . mysqli_stmt_error($stmt));
    $_SESSION['booking_status_message'] = "Unable to update booking status.";

}

mysqli_stmt_close($stmt);

header("Location: manage_bookings.php");
exit();

?>
