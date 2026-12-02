
<?php

/**
 * Shared Deadline Reminder Runner
 *
 * Used by both automatic cron and admin manual reminders.
 */

// Load mail configuration outside the function
require_once __DIR__ . "/../config/mail_config.php";


function runDeadlineReminders($conn, $mode = 'scheduled', $eventId = 0) {

    $sentCount = 0;
    $skippedCount = 0;
    $failedCount = 0;

    if ($mode === 'scheduled') {

        $sql = "
            SELECT
                e.id AS event_id,
                e.title AS event_title,
                e.event_date,
                e.registration_deadline,
                DATE_FORMAT(e.event_date, '%d %b %Y') AS formatted_event_date,
                DATE_FORMAT(e.registration_deadline, '%d %b %Y %h:%i %p') AS formatted_deadline,
                DATEDIFF(DATE(e.registration_deadline), CURDATE()) AS days_left,
                u.id AS user_id,
                u.name AS user_name,
                u.email AS user_email

            FROM events e
            CROSS JOIN users u

            WHERE
                u.role = 'user'
                AND u.is_verified = 1
                AND e.registration_deadline IS NOT NULL
                AND DATEDIFF(DATE(e.registration_deadline), CURDATE()) IN (3, 1)

                AND NOT EXISTS (
                    SELECT 1
                    FROM bookings b
                    WHERE b.event_id = e.id
                    AND b.user_id = u.id
                    AND b.status IN ('pending', 'approved')
                )
        ";

    } elseif ($mode === 'custom' && $eventId > 0) {

        $sql = "
            SELECT
                e.id AS event_id,
                e.title AS event_title,
                e.event_date,
                e.registration_deadline,
                DATE_FORMAT(e.event_date, '%d %b %Y') AS formatted_event_date,
                DATE_FORMAT(e.registration_deadline, '%d %b %Y %h:%i %p') AS formatted_deadline,
                DATEDIFF(DATE(e.registration_deadline), CURDATE()) AS days_left,
                u.id AS user_id,
                u.name AS user_name,
                u.email AS user_email

            FROM events e
            CROSS JOIN users u

            WHERE
                e.id = ?
                AND u.role = 'user'
                AND u.is_verified = 1
                AND e.registration_deadline IS NOT NULL
                AND e.registration_deadline >= NOW()

                AND NOT EXISTS (
                    SELECT 1
                    FROM bookings b
                    WHERE b.event_id = e.id
                    AND b.user_id = u.id
                    AND b.status IN ('pending', 'approved')
                )
        ";

    } else {

        return [
            'sent' => 0,
            'skipped' => 0,
            'failed' => 0
        ];
    }

    if ($mode === 'custom') {

        $stmt = $conn->prepare($sql);

        if (!$stmt) {
            return [
                'sent' => 0,
                'skipped' => 0,
                'failed' => 0
            ];
        }

        $stmt->bind_param("i", $eventId);
        $stmt->execute();

        $result = $stmt->get_result();

    } else {

        $result = $conn->query($sql);
    }

    if (!$result) {

        if (isset($stmt)) {
            $stmt->close();
        }

        return [
            'sent' => 0,
            'skipped' => 0,
            'failed' => 0
        ];
    }

    while ($row = $result->fetch_assoc()) {

        $currentEventId = (int)$row['event_id'];
        $userId = (int)$row['user_id'];
        $daysLeft = (int)$row['days_left'];

        // Only scheduled reminders need duplicate checking.
        if ($mode === 'scheduled') {

            $check = $conn->prepare("
                SELECT id
                FROM event_deadline_reminders
                WHERE event_id = ?
                AND user_id = ?
                AND reminder_days = ?
                LIMIT 1
            ");

            if (!$check) {
                $failedCount++;
                continue;
            }

            $check->bind_param(
                "iii",
                $currentEventId,
                $userId,
                $daysLeft
            );

            $check->execute();

            $checkResult = $check->get_result();

            if ($checkResult->num_rows > 0) {

                $skippedCount++;
                $check->close();
                continue;
            }

            $check->close();
        }

        // Send reminder email
        $emailSent = sendDeadlineReminderEmail(
            $row['user_email'],
            $row['user_name'],
            $row['event_title'],
            $row['formatted_event_date'],
            $row['formatted_deadline'],
            max(0, $daysLeft)
        );

        if (!$emailSent) {
            $failedCount++;
            continue;
        }

        // Save tracking record only for scheduled reminders.
        if ($mode === 'scheduled') {

            $insert = $conn->prepare("
                INSERT IGNORE INTO event_deadline_reminders
                (event_id, user_id, reminder_days)
                VALUES (?, ?, ?)
            ");

            if ($insert) {

                $insert->bind_param(
                    "iii",
                    $currentEventId,
                    $userId,
                    $daysLeft
                );

                if ($insert->execute() && $insert->affected_rows > 0) {
                    $sentCount++;
                } else {
                    $skippedCount++;
                }

                $insert->close();

            } else {
                $failedCount++;
            }

        } else {

            // Custom reminders can be sent repeatedly.
            $sentCount++;
        }
    }

    $result->free();

    if (isset($stmt)) {
        $stmt->close();
    }

    return [
        'sent' => $sentCount,
        'skipped' => $skippedCount,
        'failed' => $failedCount
    ];
}

?>
