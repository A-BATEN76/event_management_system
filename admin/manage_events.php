
<?php

session_start();

require_once "../config/database.php";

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

    <title>Manage Events | Evently Admin</title>

    <link rel="stylesheet" href="../assets/style.css">

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            margin: 0;
            padding: 40px 22px;
            background:
                radial-gradient(ellipse at 10% 5%, rgba(126, 87, 255, 0.17), transparent 35%),
                radial-gradient(ellipse at 95% 85%, rgba(173, 91, 255, 0.12), transparent 35%),
                #100d1b !important;
            color: #f5f0ff;
            font-family: 'DM Sans', Arial, sans-serif;
            line-height: 1.6;
        }

        .manage-wrapper {
            width: 100%;
            max-width: 1150px;
            margin: 0 auto;
        }

        /* Top Navigation */

        .top-navigation {
            margin-bottom: 35px;
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            color: #bba8ed;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            transition: 0.25s;
        }

        .back-link:hover {
            color: #ffffff;
            transform: translateX(-4px);
        }

        /* Page Heading */

        .page-heading {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 20px;
            flex-wrap: wrap;
            margin-bottom: 35px;
        }

        .eyebrow {
            display: inline-block;
            color: #c2a5ff;
            background: rgba(145, 102, 255, 0.12);
            border: 1px solid rgba(173, 140, 255, 0.23);
            padding: 8px 14px;
            border-radius: 30px;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 2px;
            margin-bottom: 15px;
        }

        .page-heading h1 {
            color: #ffffff !important;
            font-family: 'Playfair Display', Georgia, serif;
            font-size: clamp(34px, 5vw, 47px);
            margin: 0 0 10px;
            letter-spacing: -1px;
        }

        .page-heading h1 span {
            color: #b99aff;
        }

        .page-heading p {
            color: #a49ab8;
            font-size: 14px;
            margin: 0;
        }

        .add-event-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            padding: 13px 21px;
            border-radius: 11px;
            background: linear-gradient(110deg, #8655ed, #b06cff);
            color: #ffffff !important;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            box-shadow: 0 8px 25px rgba(139, 84, 235, 0.25);
            transition: 0.25s;
        }

        .add-event-btn:hover {
            color: #ffffff !important;
            transform: translateY(-3px);
            box-shadow: 0 12px 30px rgba(139, 84, 235, 0.4);
        }

        /* Messages */

        .message {
            padding: 15px 18px;
            border-radius: 11px;
            margin-bottom: 22px;
            font-size: 13px;
        }

        .success-message {
            color: #86efac;
            background: rgba(34, 197, 94, 0.10);
            border: 1px solid rgba(34, 197, 94, 0.25);
        }

        .error-message {
            color: #ff9bab;
            background: rgba(255, 76, 108, 0.10);
            border: 1px solid rgba(255, 76, 108, 0.25);
        }

        /* Event Count */

        .event-count {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 22px;
            color: #b8a9d5;
            font-size: 13px;
        }

        .count-number {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 30px;
            height: 30px;
            padding: 0 8px;
            border-radius: 9px;
            color: #d8c5ff;
            background: rgba(153, 107, 255, 0.16);
            font-weight: 700;
        }

        /* Event Card */

        .event-card {
            background: linear-gradient(
                145deg,
                rgba(39, 30, 60, 0.94),
                rgba(25, 20, 40, 0.97)
            ) !important;
            border: 1px solid rgba(180, 147, 255, 0.17);
            border-radius: 20px;
            padding: 27px;
            margin-bottom: 23px;
            box-shadow: 0 15px 45px rgba(0, 0, 0, 0.17);
            transition: transform 0.3s, border-color 0.3s, box-shadow 0.3s;
        }

        .event-card:hover {
            transform: translateY(-4px);
            border-color: rgba(180, 147, 255, 0.42);
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.25);
        }

        .event-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 15px;
            flex-wrap: wrap;
            margin-bottom: 19px;
        }

        .event-label {
            color: #b99aff;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 1.7px;
            text-transform: uppercase;
            margin-bottom: 8px;
        }

        .event-title {
            color: #ffffff !important;
            font-family: 'Playfair Display', Georgia, serif;
            font-size: 25px;
            line-height: 1.35;
            margin: 0;
        }

        .event-id {
            color: #a99abf;
            font-size: 11px;
            background: rgba(153, 107, 255, 0.12);
            border: 1px solid rgba(153, 107, 255, 0.17);
            border-radius: 20px;
            padding: 6px 11px;
            white-space: nowrap;
        }

        .event-description {
            color: #b9aecb;
            font-size: 13px;
            line-height: 1.8;
            margin: 0 0 22px;
            overflow-wrap: anywhere;
        }

        /* Event Details */

        .event-details {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 12px;
            margin-bottom: 24px;
        }

        .detail-item {
            background: rgba(13, 10, 23, 0.42);
            border: 1px solid rgba(177, 151, 226, 0.13);
            border-radius: 12px;
            padding: 14px;
            min-width: 0;
        }

        .detail-label {
            color: #9184a7;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
            margin-bottom: 7px;
        }

        .detail-value {
            color: #eee6ff;
            font-size: 13px;
            font-weight: 600;
            overflow-wrap: anywhere;
        }

        /* Registration Section */

        .registration-section {
            padding-top: 22px;
            border-top: 1px solid rgba(190, 165, 255, 0.13);
        }

        .section-title {
            color: #eee6ff;
            font-size: 14px;
            font-weight: 700;
            margin: 0 0 16px;
        }

        .deadline-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 19px;
        }

        .deadline-label {
            color: #978ca9;
            font-size: 12px;
        }

        .deadline-value {
            color: #d9cbf2;
            font-size: 12px;
            font-weight: 600;
        }

        /* Statistics */

        .event-stats {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 12px;
            margin-bottom: 20px;
        }

        .event-stat {
            min-width: 0;
            padding: 16px 14px;
            border-radius: 13px;
            border: 1px solid rgba(177, 151, 226, 0.14);
            background: rgba(15, 12, 26, 0.48);
            transition: 0.25s;
        }

        .event-stat:hover {
            background: rgba(80, 56, 117, 0.32);
            transform: translateY(-3px);
        }

        .stat-label {
            color: #9d91b2;
            font-size: 10px;
            line-height: 1.5;
            font-weight: 600;
        }

        .stat-number {
            display: block;
            color: #ffffff;
            font-size: 26px;
            font-weight: 700;
            margin-top: 7px;
        }

        .stat-total {
            border-top: 2px solid #a78bfa;
        }

        .stat-pending {
            border-top: 2px solid #fbbf24;
        }

        .stat-approved {
            border-top: 2px solid #4ade80;
        }

        .stat-cancelled {
            border-top: 2px solid #fb7185;
        }

        /* Status */

        .status-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
        }

        .status-label {
            color: #a99db9;
            font-size: 12px;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 7px 13px;
            border-radius: 30px;
            font-size: 11px;
            font-weight: 700;
        }

        .status-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: currentColor;
        }

        .registration-open {
            color: #86efac;
            background: rgba(34, 197, 94, 0.12);
            border: 1px solid rgba(34, 197, 94, 0.22);
        }

        .registration-closed {
            color: #fda4af;
            background: rgba(244, 63, 94, 0.12);
            border: 1px solid rgba(244, 63, 94, 0.22);
        }

        .deadline-not-set {
            color: #fcd34d;
            background: rgba(245, 158, 11, 0.12);
            border: 1px solid rgba(245, 158, 11, 0.22);
        }

        /* Actions */

        .event-actions {
            display: flex;
            align-items: center;
            gap: 11px;
            margin-top: 23px;
            padding-top: 20px;
            border-top: 1px solid rgba(190, 165, 255, 0.13);
        }

        .edit-btn,
        .event-delete-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-width: 105px;
            padding: 11px 18px;
            border-radius: 9px;
            font-family: inherit;
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            transition: 0.25s;
        }

        .edit-btn {
            color: #e4d5ff !important;
            background: rgba(139, 92, 246, 0.17);
            border: 1px solid rgba(167, 139, 250, 0.28);
        }

        .edit-btn:hover {
            color: #ffffff !important;
            background: rgba(139, 92, 246, 0.32);
            transform: translateY(-2px);
        }

        .event-delete-form {
            display: inline-flex !important;
            width: auto !important;
            max-width: none !important;
            margin: 0 !important;
            padding: 0 !important;
            background: transparent !important;
            background-color: transparent !important;
            border: none !important;
            box-shadow: none !important;
            border-radius: 0 !important;
        }

        .event-delete-btn {
            color: #fda4af;
            background: rgba(244, 63, 94, 0.10);
            border: 1px solid rgba(244, 63, 94, 0.25);
            margin: 0 !important;
        }

        .event-delete-btn:hover {
            color: #ffffff;
            background: rgba(244, 63, 94, 0.85);
            transform: translateY(-2px);
        }

        /* Empty State */

        .empty-state {
            text-align: center;
            padding: 65px 20px;
            background: linear-gradient(145deg, #271e3c, #191428);
            border: 1px solid rgba(180, 147, 255, 0.17);
            border-radius: 20px;
        }

        .empty-icon {
            font-size: 42px;
            margin-bottom: 15px;
        }

        .empty-state h2 {
            color: #ffffff;
            font-family: 'Playfair Display', Georgia, serif;
            font-size: 24px;
            margin: 0 0 10px;
        }

        .empty-state p {
            color: #a49ab8;
            font-size: 13px;
            margin: 0 0 22px;
        }

        .bottom-navigation {
            margin-top: 30px;
            padding-top: 22px;
            border-top: 1px solid rgba(190, 165, 255, 0.13);
        }

        .bottom-navigation a {
            color: #bba8ed;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
        }

        .bottom-navigation a:hover {
            color: #ffffff;
        }

        /* Responsive */

        @media (max-width: 850px) {

            .event-stats {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .event-details {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

        }

        @media (max-width: 550px) {

            body {
                padding: 25px 14px;
            }

            .page-heading {
                align-items: stretch;
                flex-direction: column;
            }

            .add-event-btn {
                width: 100%;
            }

            .event-card {
                padding: 20px 16px;
                border-radius: 16px;
            }

            .event-title {
                font-size: 21px;
            }

            .event-details {
                grid-template-columns: 1fr;
            }

            .event-stats {
                gap: 9px;
            }

            .event-stat {
                padding: 13px 11px;
            }

            .stat-number {
                font-size: 23px;
            }

            .event-actions {
                flex-wrap: wrap;
            }

            .edit-btn,
            .event-delete-btn {
                min-width: 95px;
            }

        }

    </style>

</head>

<body>

    <main class="manage-wrapper">

        <div class="top-navigation">
            <a href="dashboard.php" class="back-link">
                ← Back to Dashboard
            </a>
        </div>

        <header class="page-heading">

            <div>
                <span class="eyebrow">✦ EVENTLY ADMIN STUDIO</span>

                <h1>Manage Your <span>Events.</span></h1>

                <p>
                    Keep track of your events, registrations and participants.
                </p>
            </div>

            <a href="add_event.php" class="add-event-btn">
                + Create New Event
            </a>

        </header>

        <?php if ($success_message !== '') { ?>

            <div class="message success-message">
                <?php
                echo htmlspecialchars(
                    $success_message,
                    ENT_QUOTES,
                    'UTF-8'
                );
                ?>
            </div>

        <?php } ?>

        <?php if ($error_message !== '') { ?>

            <div class="message error-message">
                <?php
                echo htmlspecialchars(
                    $error_message,
                    ENT_QUOTES,
                    'UTF-8'
                );
                ?>
            </div>

        <?php } ?>

        <?php
        $event_count = mysqli_num_rows($result);
        ?>

        <div class="event-count">
            <span class="count-number">
                <?php echo $event_count; ?>
            </span>

            Events in your system
        </div>

        <?php if ($event_count > 0) { ?>

            <?php while ($event = mysqli_fetch_assoc($result)) { ?>

                <?php

                $total_applications = (int) $event['total_applications'];
                $pending_applications = (int) $event['pending_applications'];
                $approved_participants = (int) $event['approved_participants'];
                $cancelled_applications = (int) $event['cancelled_applications'];

                $deadline = null;

                if (!empty($event['registration_deadline'])) {
                    $deadline = new DateTime(
                        $event['registration_deadline']
                    );
                }

                $now = new DateTime();

                ?>

                <article class="event-card">

                    <div class="event-top">

                        <div>
                            <div class="event-label">
                                Event Overview
                            </div>

                            <h2 class="event-title">
                                <?php
                                echo htmlspecialchars(
                                    $event['title'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                );
                                ?>
                            </h2>
                        </div>

                        <span class="event-id">
                            EVENT #<?php echo (int) $event['id']; ?>
                        </span>

                    </div>

                    <p class="event-description">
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

                    <div class="event-details">

                        <div class="detail-item">

                            <div class="detail-label">
                                Event Date
                            </div>

                            <div class="detail-value">
                                <?php
                                echo htmlspecialchars(
                                    $event['event_date'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                );
                                ?>
                            </div>

                        </div>

                        <div class="detail-item">

                            <div class="detail-label">
                                Event Time
                            </div>

                            <div class="detail-value">
                                <?php
                                echo htmlspecialchars(
                                    substr($event['event_time'], 0, 5),
                                    ENT_QUOTES,
                                    'UTF-8'
                                );
                                ?>
                            </div>

                        </div>

                        <div class="detail-item">

                            <div class="detail-label">
                                Location
                            </div>

                            <div class="detail-value">
                                <?php
                                echo htmlspecialchars(
                                    $event['location'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                );
                                ?>
                            </div>

                        </div>

                    </div>

                    <section class="registration-section">

                        <h3 class="section-title">
                            Registration Analytics
                        </h3>

                        <div class="deadline-row">

                            <span class="deadline-label">
                                Registration Deadline
                            </span>

                            <span class="deadline-value">

                                <?php if ($deadline !== null) { ?>

                                    <?php
                                    echo htmlspecialchars(
                                        $deadline->format('d M Y, h:i A'),
                                        ENT_QUOTES,
                                        'UTF-8'
                                    );
                                    ?>

                                <?php } else { ?>

                                    Not Set

                                <?php } ?>

                            </span>

                        </div>

                        <div class="event-stats">

                            <div class="event-stat stat-total">

                                <div class="stat-label">
                                    Total Applications
                                </div>

                                <strong class="stat-number">
                                    <?php echo $total_applications; ?>
                                </strong>

                            </div>

                            <div class="event-stat stat-pending">

                                <div class="stat-label">
                                    Pending Applications
                                </div>

                                <strong class="stat-number">
                                    <?php echo $pending_applications; ?>
                                </strong>

                            </div>

                            <div class="event-stat stat-approved">

                                <div class="stat-label">
                                    Approved Participants
                                </div>

                                <strong class="stat-number">
                                    <?php echo $approved_participants; ?>
                                </strong>

                            </div>

                            <div class="event-stat stat-cancelled">

                                <div class="stat-label">
                                    Cancelled Applications
                                </div>

                                <strong class="stat-number">
                                    <?php echo $cancelled_applications; ?>
                                </strong>

                            </div>

                        </div>

                        <div class="status-row">

                            <span class="status-label">
                                Registration Status
                            </span>

                            <?php if ($deadline === null) { ?>

                                <span class="status-badge deadline-not-set">
                                    <span class="status-dot"></span>
                                    Deadline Not Set
                                </span>

                            <?php } elseif ($deadline > $now) { ?>

                                <span class="status-badge registration-open">
                                    <span class="status-dot"></span>
                                    Registration Open
                                </span>

                            <?php } else { ?>

                                <span class="status-badge registration-closed">
                                    <span class="status-dot"></span>
                                    Registration Closed
                                </span>

                            <?php } ?>

                        </div>

                    </section>

                    <div class="event-actions">

                        <a
                            href="edit_event.php?id=<?php echo (int) $event['id']; ?>"
                            class="edit-btn"
                        >
                            ✎ Edit Event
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
                                Delete Event
                            </button>

                        </form>

                    </div>

                </article>

            <?php } ?>

        <?php } else { ?>

            <div class="empty-state">

                <div class="empty-icon">✦</div>

                <h2>No Events Yet</h2>

                <p>
                    Your event collection is waiting to begin.
                    Create your first event to get started.
                </p>

                <a href="add_event.php" class="add-event-btn">
                    + Create Your First Event
                </a>

            </div>

        <?php } ?>

        <div class="bottom-navigation">
            <a href="dashboard.php">
                ← Return to Admin Dashboard
            </a>
        </div>

    </main>

</body>

</html>

<?php

mysqli_stmt_close($stmt);

?>
