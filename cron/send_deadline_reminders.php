
<?php

// Allow command line execution only
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Access denied.");
}

require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../includes/deadline_reminder_runner.php";

echo "Starting Deadline Reminder System...\n";

$result = runDeadlineReminders($conn, 'scheduled');

echo "\nReminder System Completed.\n";
echo "Emails sent: " . $result['sent'] . "\n";
echo "Already sent/skipped: " . $result['skipped'] . "\n";
echo "Failed: " . $result['failed'] . "\n";

$conn->close();

?>
