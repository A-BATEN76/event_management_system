
<?php

session_start();

require_once "../config/database.php";
require_once "../config/mail_config.php";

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
    (int) $_POST['booking_id'] < 1
) {
    $_SESSION['booking_status_message'] = "Invalid booking ID.";
    header("Location: manage_bookings.php");
    exit();
}

$booking_id = (int) $_POST['booking_id'];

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

// Validate cancellation reason
$cancellation_reason = '';

if ($status === 'cancelled') {

    if (
        !isset($_POST['cancellation_reason']) ||
        !is_string($_POST['cancellation_reason'])
    ) {
        $_SESSION['booking_status_message'] =
            "Cancellation reason is required.";

        header("Location: manage_bookings.php");
        exit();
    }

    $cancellation_reason = trim($_POST['cancellation_reason']);

    if ($cancellation_reason === '') {
        $_SESSION['booking_status_message'] =
            "Please provide a cancellation reason.";

        header("Location: manage_bookings.php");
        exit();
    }

    if (strlen($cancellation_reason) > 2000) {
        $_SESSION['booking_status_message'] =
            "Cancellation reason cannot exceed 2000 characters.";

        header("Location: manage_bookings.php");
        exit();
    }
}

// Get booking, user and event information
$select_sql = "
    SELECT
        b.id,
        b.status,
        u.name,
        u.email,
        e.title

    FROM bookings b

    INNER JOIN users u ON b.user_id = u.id
    INNER JOIN events e ON b.event_id = e.id

    WHERE b.id = ?
    AND b.status = 'pending'
";

$select_stmt = mysqli_prepare($conn, $select_sql);

if (!$select_stmt) {

    error_log("Booking Select Prepare Error: " . mysqli_error($conn));

    $_SESSION['booking_status_message'] =
        "Unable to process booking.";

    header("Location: manage_bookings.php");
    exit();
}

mysqli_stmt_bind_param($select_stmt, "i", $booking_id);

if (!mysqli_stmt_execute($select_stmt)) {

    error_log("Booking Select Error: " . mysqli_stmt_error($select_stmt));

    mysqli_stmt_close($select_stmt);

    $_SESSION['booking_status_message'] =
        "Unable to process booking.";

    header("Location: manage_bookings.php");
    exit();
}

$booking_result = mysqli_stmt_get_result($select_stmt);

$booking = mysqli_fetch_assoc($booking_result);

mysqli_stmt_close($select_stmt);

if (!$booking) {

    $_SESSION['booking_status_message'] =
        "Booking not found or already processed.";

    header("Location: manage_bookings.php");
    exit();
}

// Update booking status and cancellation reason
$update_sql = "
    UPDATE bookings

    SET
        status = ?,
        cancellation_reason = ?

    WHERE id = ?
    AND status = 'pending'
";

$update_stmt = mysqli_prepare($conn, $update_sql);

if (!$update_stmt) {

    error_log("Booking Update Prepare Error: " . mysqli_error($conn));

    $_SESSION['booking_status_message'] =
        "Unable to update booking status.";

    header("Location: manage_bookings.php");
    exit();
}

$reason_to_save = ($status === 'cancelled')
    ? $cancellation_reason
    : null;

mysqli_stmt_bind_param(
    $update_stmt,
    "ssi",
    $status,
    $reason_to_save,
    $booking_id
);

if (!mysqli_stmt_execute($update_stmt)) {

    error_log("Booking Update Error: " . mysqli_stmt_error($update_stmt));

    mysqli_stmt_close($update_stmt);

    $_SESSION['booking_status_message'] =
        "Unable to update booking status.";

    header("Location: manage_bookings.php");
    exit();
}

$affected_rows = mysqli_stmt_affected_rows($update_stmt);

mysqli_stmt_close($update_stmt);

if ($affected_rows !== 1) {

    $_SESSION['booking_status_message'] =
        "Booking could not be updated. Please try again.";

    header("Location: manage_bookings.php");
    exit();
}

// Send email notification
$email_sent = sendBookingStatusEmail(
    $booking['email'],
    $booking['name'],
    $booking['title'],
    $status,
    $cancellation_reason
);

// Set success message
if ($status === 'approved') {

    if ($email_sent) {
        $_SESSION['booking_status_message'] =
            "Booking approved successfully. Email notification sent.";
    } else {
        $_SESSION['booking_status_message'] =
            "Booking approved, but email notification could not be sent.";
    }

} elseif ($status === 'cancelled') {

    if ($email_sent) {
        $_SESSION['booking_status_message'] =
            "Booking cancelled successfully. Cancellation reason saved and email sent.";
    } else {
        $_SESSION['booking_status_message'] =
            "Booking cancelled and reason saved, but email notification could not be sent.";
    }

}

header("Location: manage_bookings.php");
exit();

?>
