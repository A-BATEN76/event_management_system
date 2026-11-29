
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

// Allow POST requests only
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: manage_bookings.php");
    exit();
}

// CSRF protection
if (
    !isset($_POST['csrf_token']) ||
    !isset($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
) {
    die("Invalid request. Please try again.");
}

// Validate booking ID
if (
    !isset($_POST['booking_id']) ||
    !is_string($_POST['booking_id']) ||
    !ctype_digit($_POST['booking_id']) ||
    (int)$_POST['booking_id'] < 1
) {
    die("Invalid booking ID.");
}

$booking_id = (int) $_POST['booking_id'];

// Validate status
if (
    !isset($_POST['status']) ||
    !is_string($_POST['status'])
) {
    die("Invalid booking status.");
}

$status = $_POST['status'];

$allowed_statuses = ['approved', 'cancelled'];

if (!in_array($status, $allowed_statuses, true)) {
    die("Invalid booking status.");
}

// Update booking status
$sql = "UPDATE bookings SET status = ? WHERE id = ?";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die("Database error.");
}

mysqli_stmt_bind_param($stmt, "si", $status, $booking_id);

if (mysqli_stmt_execute($stmt)) {

    $_SESSION['booking_status_message'] = "Booking status updated successfully.";

} else {

    $_SESSION['booking_status_message'] = "Unable to update booking status.";

}

mysqli_stmt_close($stmt);

header("Location: manage_bookings.php");
exit();

?>
