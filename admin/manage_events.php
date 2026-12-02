
<?php

session_start();

require_once "../config/database.php";

// Bangladesh local timezone
date_default_timezone_set('Asia/Dhaka');

// Check admin access
if (
    !isset($_SESSION['user_id'], $_SESSION['user_role']) ||
    $_SESSION['user_role'] !== 'admin'
) {
    header("Location: ../login.php");
    exit();
}

// Generate CSRF token
if (empty($_SESSION['manage_events_csrf_token'])) {
    $_SESSION['manage_events_csrf_token'] = bin2hex(random_bytes(32));
}

// Get messages
$success_message = $_SESSION['success_message'] ?? '';
$error_message = $_SESSION['error_message'] ?? '';

unset($_SESSION['success_message']);
unset($_SESSION['error_message']);

// Fetch events with booking statistics
$sql = "
    SELECT
        e.*,

        (
            SELECT COUNT(*)
            FROM bookings b
            WHERE b.event_id = e.id
            AND b.status IN ('pending', 'approved')
        ) AS total_applications,

        (
            SELECT COUNT(*)
            FROM bookings b
            WHERE b.event_id = e.id
            AND b.status = 'pending'
        ) AS pending_applications,

        (
            SELECT COUNT(*)
            FROM bookings b
            WHERE b.event_id = e.id
            AND b.status = 'approved'
        ) AS approved_participants,

        (
            SELECT COUNT(*)
            FROM bookings b
            WHERE b.event_id = e.id
            AND b.status = 'cancelled'
        ) AS cancelled_applications

    FROM events e
    ORDER BY e.event_date ASC
";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    error_log("Manage Events Prepare Error: " . mysqli_error($conn));
    die("Unable to load events. Please try again later.");
}

if (!mysqli_stmt_execute($stmt)) {
    error_log("Manage Events Execute Error: " . mysqli_stmt_error($stmt));
    mysqli_stmt_close($stmt);
    die("Unable to load events. Please try again later.");
}

$result = mysqli_stmt_get_result($stmt);

if (!$result) {
    error_log("Manage Events Result Error: " . mysqli_stmt_error($stmt));
    mysqli_stmt_close($stmt);
    die("Unable to load events. Please try again later.");
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Events</title>

    <link rel="stylesheet" href="../assets/style.css">

    <style>

        .event-actions {
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 12px 0;
        }

        .event-delete-form {
            display: inline-flex !important;
            width: auto !important;
            max-width: none !important;
            margin: 0 !important;
            padding: 0 !important;
            background: transparent !important;
            border: none !important;
            box-shadow: none !important;
            border-radius: 0 !important;
        }

        .event-delete-btn {
            display: inline-block !important;
            width: auto !important;
            min-width: 70px;
            padding: 9px 18px !important;
            margin: 0 !important;
            border-radius: 9px;
            cursor: pointer;
        }

        .event-stats {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin: 15px 0;
        }

        .event-stat {
            padding: 12px 16px;
            border: 1px solid #ddd;
            border-radius: 10px;
            min-width: 145px;
        }

        .event-stat strong {
            display: block;
            font-size: 22px;
            margin-top: 5px;
        }

        .registration-open {
            color: green;
            font-weight: bold;
        }

        .registration-closed {
            color: red;
            font-weight: bold;
        }

        .deadline-not-set {
            color: #b7791f;
            font-weight: bold;
        }

    </style>

</head>

<body>

    <h1>Manage Events</h1>

    <?php if ($success_message !== '') { ?>

        <p style="color: green;">
            <?php
            echo htmlspecialchars(
                $success_message,
                ENT_QUOTES,
                'UTF-8'
            );
            ?>
        </p>

    <?php } ?>

    <?php if ($error_message !== '') { ?>

        <p style="color: red;">
            <?php
            echo htmlspecialchars(
                $error_message,
                ENT_QUOTES,
                'UTF-8'
            );
            ?>
        </p>

    <?php } ?>

    <a href="add_event.php">Add New Event</a>

    <hr>

    <?php if (mysqli_num_rows($result) > 0) { ?>

        <?php while ($event = mysqli_fetch_assoc($result)) { ?>

            <h3>
                <?php
                echo htmlspecialchars(
                    $event['title'],
                    ENT_QUOTES,
                    'UTF-8'
                );
                ?>
            </h3>

            <p>
                <?php
                echo nl2br(
                    htmlspecialchars(
                        $event['description'],
                        ENT_QUOTES,
                        'UTF-8'
                    )
                );
                ?>
            </p>

            <p>
                Date:
                <?php
                echo htmlspecialchars(
                    $event['event_date'],
                    ENT_QUOTES,
                    'UTF-8'
                );
                ?>
            </p>

            <p>
                Time:
                <?php
                echo htmlspecialchars(
                    substr($event['event_time'], 0, 5),
                    ENT_QUOTES,
                    'UTF-8'
                );
                ?>
            </p>

            <p>
                Location:
                <?php
                echo htmlspecialchars(
                    $event['location'],
                    ENT_QUOTES,
                    'UTF-8'
                );
                ?>
            </p>

            <hr>

            <h4>Registration Information</h4>

            <p>
                Registration Deadline:

                <?php if (!empty($event['registration_deadline'])) { ?>

                    <?php
                    $deadline = new DateTime(
                        $event['registration_deadline']
                    );

                    echo htmlspecialchars(
                        $deadline->format('d M Y, h:i A'),
                        ENT_QUOTES,
                        'UTF-8'
                    );
                    ?>

                <?php } else { ?>

                    <span class="deadline-not-set">
                        Deadline Not Set
                    </span>

                <?php } ?>

            </p>

            <?php
            $total_applications = (int) $event['total_applications'];
            $pending_applications = (int) $event['pending_applications'];
            $approved_participants = (int) $event['approved_participants'];
            $cancelled_applications = (int) $event['cancelled_applications'];
            ?>

            <div class="event-stats">

                <div class="event-stat">
                    Total Applications
                    <strong>
                        <?php echo $total_applications; ?>
                    </strong>
                </div>

                <div class="event-stat">
                    Pending Applications
                    <strong>
                        <?php echo $pending_applications; ?>
                    </strong>
                </div>

                <div class="event-stat">
                    Approved Participants
                    <strong>
                        <?php echo $approved_participants; ?>
                    </strong>
                </div>

                <div class="event-stat">
                    Cancelled Applications
                    <strong>
                        <?php echo $cancelled_applications; ?>
                    </strong>
                </div>

            </div>

            <p>
                Registration Status:

                <?php if (empty($event['registration_deadline'])) { ?>

                    <span class="deadline-not-set">
                        Deadline Not Set
                    </span>

                <?php } elseif ($deadline > new DateTime()) { ?>

                    <span class="registration-open">
                        Open
                    </span>

                <?php } else { ?>

                    <span class="registration-closed">
                        Closed
                    </span>

                <?php } ?>

            </p>

            <hr>

            <div class="event-actions">

                <a href="edit_event.php?id=<?php echo (int) $event['id']; ?>">
                    Edit
                </a>

                <form
                    method="POST"
                    action="delete_event.php"
                    class="event-delete-form"
                    onsubmit="return confirm('Are you sure you want to delete this event?');"
                >

                    <input
                        type="hidden"
                        name="id"
                        value="<?php echo (int) $event['id']; ?>"
                    >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?php
                            echo htmlspecialchars(
                                $_SESSION['manage_events_csrf_token'],
                                ENT_QUOTES,
                                'UTF-8'
                            );
                        ?>"
                    >

                    <button
                        type="submit"
                        class="event-delete-btn"
                    >
                        Delete
                    </button>

                </form>

            </div>

            <hr>

        <?php } ?>

    <?php } else { ?>

        <p>No events found.</p>

    <?php } ?>

    <a href="dashboard.php">Back to Dashboard</a>

</body>

</html>

<?php

mysqli_stmt_close($stmt);

?>
