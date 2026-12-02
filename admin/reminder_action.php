
<?php

session_start();

require_once "../config/database.php";
require_once "../includes/deadline_reminder_runner.php";

// Admin authentication
if (
    !isset($_SESSION['user_id'], $_SESSION['user_role']) ||
    $_SESSION['user_role'] !== 'admin'
) {
    header("Location: ../login.php");
    exit();
}

// POST request only
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: dashboard.php");
    exit();
}

// CSRF protection
if (
    !isset($_POST['csrf_token'], $_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
) {
    $_SESSION['error_message'] = "Invalid request. Please try again.";
    header("Location: dashboard.php");
    exit();
}

$mode = $_POST['reminder_mode'] ?? '';

if ($mode === 'scheduled') {

    // Send eligible scheduled reminders immediately
    $result = runDeadlineReminders($conn, 'scheduled');

} elseif ($mode === 'custom') {

    $eventId = filter_input(INPUT_POST, 'event_id', FILTER_VALIDATE_INT);

    if (!$eventId || $eventId < 1) {
        $_SESSION['error_message'] = "Please select a valid event.";
        header("Location: dashboard.php");
        exit();
    }

    // Verify event exists
    $check = $conn->prepare("
        SELECT id
        FROM events
        WHERE id = ?
        LIMIT 1
    ");

    $check->bind_param("i", $eventId);
    $check->execute();

    $eventResult = $check->get_result();
    $eventExists = $eventResult->num_rows > 0;

    $check->close();

    if (!$eventExists) {
        $_SESSION['error_message'] = "Selected event was not found.";
        header("Location: dashboard.php");
        exit();
    }

    $result = runDeadlineReminders($conn, 'custom', $eventId);

} else {

    $_SESSION['error_message'] = "Invalid reminder option.";
    header("Location: dashboard.php");
    exit();
}

// Prepare result message
$_SESSION['success_message'] =
    "Reminder process completed! " .
    "Emails sent: " . $result['sent'] .
    " | Skipped: " . $result['skipped'] .
    " | Failed: " . $result['failed'];

$conn->close();

header("Location: dashboard.php");
exit();

?>
