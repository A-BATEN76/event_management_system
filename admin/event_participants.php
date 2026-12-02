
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

// Escape output
function participant_escape($value) {
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

// Fetch all events
$events_sql = "SELECT
                    id,
                    title,
                    event_date,
                    event_time,
                    registration_deadline,
                    location
               FROM events
               ORDER BY event_date DESC";

$events_result = mysqli_query($conn, $events_sql);

if (!$events_result) {
    error_log("Events query failed: " . mysqli_error($conn));
    http_response_code(500);
    die("Unable to load events.");
}

$events = [];

while ($event = mysqli_fetch_assoc($events_result)) {
    $events[] = $event;
}

mysqli_free_result($events_result);

// Selected event
$selected_event_id = filter_input(
    INPUT_GET,
    'event_id',
    FILTER_VALIDATE_INT
);

if (!$selected_event_id || $selected_event_id < 1) {
    $selected_event_id = 0;
}

// Event details
$selected_event = null;

foreach ($events as $event) {

    if ((int)$event['id'] === $selected_event_id) {
        $selected_event = $event;
        break;
    }

}

// Participant information
$participants = [];

$total_participants = 0;
$pending_participants = 0;
$approved_participants = 0;
$cancelled_participants = 0;

if ($selected_event !== null) {

    $sql = "SELECT
                bookings.id AS booking_id,
                bookings.status,
                bookings.booking_date,
                bookings.cancellation_reason,
                users.name,
                users.email
            FROM bookings
            INNER JOIN users
                ON bookings.user_id = users.id
            WHERE bookings.event_id = ?
            ORDER BY bookings.id DESC";

    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        error_log("Participant query preparation failed: " . mysqli_error($conn));
        http_response_code(500);
        die("Unable to load participants.");
    }

    mysqli_stmt_bind_param(
        $stmt,
        "i",
        $selected_event_id
    );

    if (!mysqli_stmt_execute($stmt)) {
        error_log("Participant query execution failed: " . mysqli_stmt_error($stmt));
        http_response_code(500);
        die("Unable to load participants.");
    }

    $participants_result = mysqli_stmt_get_result($stmt);

    while ($participant = mysqli_fetch_assoc($participants_result)) {

        $participants[] = $participant;

        $total_participants++;

        if ($participant['status'] === 'pending') {
            $pending_participants++;
        } elseif ($participant['status'] === 'approved') {
            $approved_participants++;
        } elseif ($participant['status'] === 'cancelled') {
            $cancelled_participants++;
        }

    }

    mysqli_free_result($participants_result);
    mysqli_stmt_close($stmt);

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Event Participants | Admin</title>

    <link rel="stylesheet" href="../assets/style.css">

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            background:
                radial-gradient(circle at 10% 10%, rgba(124, 58, 237, 0.18), transparent 30%),
                #100d1c;
            color: #f5f3ff;
            font-family: 'Segoe UI', Arial, sans-serif;
        }

        .participants-page {
            width: 94%;
            max-width: 1400px;
            margin: auto;
            padding: 40px 0 60px;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
            margin-bottom: 30px;
        }

        .page-header small {
            color: #c4a5ff;
            font-size: 12px;
            font-weight: 800;
            letter-spacing: 3px;
        }

        .page-header h1 {
            margin: 10px 0;
            color: #ffffff;
            font-size: clamp(27px, 4vw, 38px);
        }

        .page-header p {
            margin: 0;
            color: #c4b5d9;
            line-height: 1.6;
        }

        .back-link {
            padding: 12px 20px;
            border: 1px solid #63458f;
            border-radius: 10px;
            background: #241936;
            color: #e9ddff;
            text-decoration: none;
            font-weight: 700;
            transition: 0.3s;
        }

        .back-link:hover {
            background: #7c3aed;
            color: white;
        }

        .selection-panel,
        .participants-panel {
            margin-bottom: 25px;
            overflow: hidden;
            border: 1px solid #49366b;
            border-radius: 18px;
            background: #1b1630;
        }

        .selection-panel {
            padding: 25px;
        }

        .selection-panel h2 {
            margin: 0 0 8px;
            color: #ffffff;
            font-size: 20px;
        }

        .selection-panel p {
            margin: 0 0 18px;
            color: #c4b5d9;
            font-size: 14px;
        }

        .event-form {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
        }

        .event-select {
            flex: 1;
            min-width: 220px;
            padding: 13px;
            border: 1px solid #63458f;
            border-radius: 10px;
            outline: none;
            background: #171326;
            color: #ffffff;
            font-size: 14px;
        }

        .event-select option {
            background: #171326;
            color: white;
        }

        .event-select:focus {
            border-color: #a78bfa;
        }

        .view-button {
            padding: 13px 24px;
            border: none;
            border-radius: 10px;
            background: linear-gradient(135deg, #7c3aed, #a855f7);
            color: white;
            font-size: 14px;
            font-weight: 800;
            cursor: pointer;
            transition: 0.3s;
        }

        .view-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(124, 58, 237, 0.3);
        }

        .event-information {
            padding: 24px;
            border-bottom: 1px solid #38294e;
        }

        .event-information h2 {
            margin: 0 0 10px;
            color: #e9ddff;
            font-size: 23px;
        }

        .event-information p {
            margin: 6px 0;
            color: #c4b5d9;
            font-size: 14px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 15px;
            padding: 22px;
        }

        .stat-card {
            padding: 20px;
            border: 1px solid #49366b;
            border-radius: 13px;
            background: #211a35;
        }

        .stat-card span {
            display: block;
            margin-bottom: 10px;
            color: #c4b5d9;
            font-size: 12px;
            font-weight: 700;
        }

        .stat-card strong {
            color: #ffffff;
            font-size: 30px;
        }

        .stat-card.total {
            border-top: 3px solid #a78bfa;
        }

        .stat-card.pending {
            border-top: 3px solid #fbbf24;
        }

        .stat-card.approved {
            border-top: 3px solid #4ade80;
        }

        .stat-card.cancelled {
            border-top: 3px solid #fb7185;
        }

        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            padding: 23px;
            border-bottom: 1px solid #38294e;
        }

        .table-header h2 {
            margin: 0;
            color: #ffffff;
            font-size: 20px;
        }

        .search-input {
            width: 260px;
            padding: 12px 14px;
            border: 1px solid #63458f;
            border-radius: 9px;
            outline: none;
            background: #171326;
            color: #ffffff;
            font-size: 13px;
        }

        .search-input::placeholder {
            color: #a99fb9;
        }

        .search-input:focus {
            border-color: #a78bfa;
        }

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
            background: #1b1630;
        }

        .participants-table {
            width: 100%;
            min-width: 850px;
            border-collapse: collapse;
            text-align: left;
        }

        .participants-table thead {
            background: linear-gradient(
                90deg,
                #6d28d9,
                #9333ea,
                #7e22ce
            );
        }

        .participants-table th {
            padding: 17px;
            color: #ffffff;
            font-size: 11px;
            letter-spacing: 1px;
            text-transform: uppercase;
            white-space: nowrap;
        }

        .participants-table td {
            padding: 18px 17px;
            border-bottom: 1px solid #38294e;
            background: #1b1630;
            color: #e9e5f2;
            font-size: 13px;
            vertical-align: top;
        }

        .participants-table tbody tr:hover td {
            background: #302248;
        }

        .participant-name {
            display: block;
            margin-bottom: 5px;
            color: #ffffff;
            font-weight: 700;
        }

        .participant-email {
            color: #c4b5d9;
            overflow-wrap: anywhere;
        }

        .booking-id {
            color: #c4a5ff;
            font-weight: 800;
        }

        .status-badge {
            display: inline-block;
            padding: 7px 12px;
            border-radius: 30px;
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
        }

        .status-pending {
            background: rgba(251, 191, 36, 0.13);
            color: #fcd34d;
        }

        .status-approved {
            background: rgba(74, 222, 128, 0.12);
            color: #86efac;
        }

        .status-cancelled {
            background: rgba(251, 113, 133, 0.12);
            color: #fda4af;
        }

        .empty-state {
            padding: 45px 20px;
            color: #c4b5d9;
            text-align: center;
        }

        .empty-state h3 {
            margin: 0 0 10px;
            color: #ffffff;
        }

        .empty-state p {
            margin: 0;
            font-size: 14px;
        }

        .empty-icon {
            display: block;
            margin-bottom: 12px;
            font-size: 38px;
        }

        .reason-details {
            margin-top: 9px;
        }

        .reason-details summary {
            color: #fda4af;
            cursor: pointer;
            font-size: 12px;
            font-weight: 700;
        }

        .reason-details p {
            max-width: 200px;
            color: #fecdd3;
            font-size: 12px;
            line-height: 1.6;
            overflow-wrap: anywhere;
        }

        .page-footer {
            padding-top: 20px;
            color: #827991;
            font-size: 12px;
            text-align: center;
        }

        @media (max-width: 850px) {
            .stats-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 550px) {
            .participants-page {
                width: 92%;
                padding-top: 25px;
            }

            .back-link {
                width: 100%;
                text-align: center;
            }

            .stats-grid {
                gap: 9px;
                padding: 15px;
            }

            .stat-card {
                padding: 15px;
            }

            .stat-card strong {
                font-size: 25px;
            }

            .search-input {
                width: 100%;
            }

            .event-form {
                flex-direction: column;
            }

            .event-select,
            .view-button {
                width: 100%;
            }
        }

    </style>

</head>

<body>

<div class="participants-page">

    <header class="page-header">

        <div>

            <small>ADMINISTRATION / PARTICIPANTS</small>

            <h1>Event Participants</h1>

            <p>
                Select an event to view its applicants and participants.
            </p>

        </div>

        <a href="dashboard.php" class="back-link">
            ← Back to Dashboard
        </a>

    </header>


    <!-- Event Selection -->

    <section class="selection-panel">

        <h2>Select an Event</h2>

        <p>
            Choose an event to see its complete booking list.
        </p>

        <form method="GET" action="event_participants.php" class="event-form">

            <select
                name="event_id"
                class="event-select"
                required
            >

                <option value="">-- Choose an Event --</option>

                <?php foreach ($events as $event) { ?>

                    <option
                        value="<?php echo (int)$event['id']; ?>"
                        <?php
                        echo (
                            $selected_event_id === (int)$event['id']
                        ) ? 'selected' : '';
                        ?>
                    >

                        <?php echo participant_escape($event['title']); ?>

                    </option>

                <?php } ?>

            </select>

            <button type="submit" class="view-button">
                View Participants
            </button>

        </form>

    </section>


    <?php if ($selected_event !== null) { ?>


        <!-- Selected Event -->

        <section class="participants-panel">

            <div class="event-information">

                <h2>
                    <?php echo participant_escape($selected_event['title']); ?>
                </h2>

                <p>
                    📅
                    <?php echo participant_escape($selected_event['event_date']); ?>
                </p>

                <p>
                    📍
                    <?php echo participant_escape($selected_event['location']); ?>
                </p>
                <p>
    📝 Registration Deadline:
    <strong style="color: #fbbf24;">
        <?php
        if (!empty($selected_event['registration_deadline'])) {
            echo participant_escape(
                date(
                    'd M Y, h:i A',
                    strtotime($selected_event['registration_deadline'])
                )
            );
        } else {
            echo 'Not Set';
        }
        ?>
    </strong>
</p>

            </div>


            <!-- Statistics -->

            <div class="stats-grid">

                <div class="stat-card total">

                    <span>Total Applications</span>

                    <strong>
                        <?php echo $total_participants; ?>
                    </strong>

                </div>

                <div class="stat-card pending">

                    <span>Pending</span>

                    <strong>
                        <?php echo $pending_participants; ?>
                    </strong>

                </div>

                <div class="stat-card approved">

                    <span>Approved</span>

                    <strong>
                        <?php echo $approved_participants; ?>
                    </strong>

                </div>

                <div class="stat-card cancelled">

                    <span>Cancelled</span>

                    <strong>
                        <?php echo $cancelled_participants; ?>
                    </strong>

                </div>

            </div>


            <!-- Participants Table -->

            <div class="table-header">

                <h2>Participant List</h2>
                <a
    href="export_participants_pdf.php?event_id=<?php echo (int)$selected_event_id; ?>"
    class="view-button"
    style="display:inline-block; text-decoration:none; margin-top:12px;"
>
    Download PDF Report
</a>

                <input
                    type="search"
                    id="participantSearch"
                    class="search-input"
                    placeholder="Search participant..."
                    aria-label="Search participants"
                >

            </div>


            <?php if ($total_participants > 0) { ?>

                <div class="table-wrapper">

                    <table class="participants-table">

                        <thead>

                            <tr>
                                <th>Booking ID</th>
                                <th>Participant</th>
                                <th>Booking Date</th>
                                <th>Status</th>
                            </tr>

                        </thead>

                        <tbody id="participantTableBody">

                            <?php foreach ($participants as $participant) { ?>

                                <tr class="participant-row">

                                    <td>

                                        <span class="booking-id">
                                            #<?php echo (int)$participant['booking_id']; ?>
                                        </span>

                                    </td>

                                    <td>

                                        <span class="participant-name">
                                            <?php echo participant_escape($participant['name']); ?>
                                        </span>

                                        <span class="participant-email">
                                            <?php echo participant_escape($participant['email']); ?>
                                        </span>

                                    </td>

                                    <td>
                                        <?php echo participant_escape($participant['booking_date']); ?>
                                    </td>

                                    <td>

                                        <span class="status-badge status-<?php echo participant_escape($participant['status']); ?>">

                                            <?php
                                            echo participant_escape(
                                                ucfirst($participant['status'])
                                            );
                                            ?>

                                        </span>

                                        <?php if ($participant['status'] === 'cancelled') { ?>

                                            <details class="reason-details">

                                                <summary>View Reason</summary>

                                                <p>
                                                    <?php

                                                    $reason = trim(
                                                        (string)($participant['cancellation_reason'] ?? '')
                                                    );

                                                    echo $reason !== ''
                                                        ? nl2br(participant_escape($reason))
                                                        : 'No reason provided.';

                                                    ?>
                                                </p>

                                            </details>

                                        <?php } ?>

                                    </td>

                                </tr>

                            <?php } ?>

                        </tbody>

                    </table>

                </div>


                <div
                    class="empty-state"
                    id="noParticipantsFound"
                    style="display:none;"
                >

                    <span class="empty-icon">🔎</span>

                    <h3>No Matching Participants</h3>

                    <p>Try another search term.</p>

                </div>


            <?php } else { ?>

                <div class="empty-state">

                    <span class="empty-icon">📋</span>

                    <h3>No Applications Yet</h3>

                    <p>
                        Nobody has booked this event yet.
                    </p>

                </div>

            <?php } ?>

        </section>


    <?php } elseif ($selected_event_id > 0) { ?>


        <section class="participants-panel">

            <div class="empty-state">

                <span class="empty-icon">⚠️</span>

                <h3>Event Not Found</h3>

                <p>Please select a valid event.</p>

            </div>

        </section>


    <?php } else { ?>


        <section class="participants-panel">

            <div class="empty-state">

                <span class="empty-icon">🎟️</span>

                <h3>Select an Event First</h3>

                <p>
                    Choose an event above to view its participants.
                </p>

            </div>

        </section>


    <?php } ?>


    <footer class="page-footer">

        Event Management System
        <br>
        Event Participants Management

    </footer>

</div>


<script>

    const participantSearch = document.getElementById("participantSearch");

    if (participantSearch) {

        participantSearch.addEventListener("input", function() {

            const searchValue = this.value.toLowerCase().trim();

            const rows = document.querySelectorAll(".participant-row");

            const emptyMessage = document.getElementById(
                "noParticipantsFound"
            );

            let visibleCount = 0;

            rows.forEach(function(row) {

                const rowText = row.textContent.toLowerCase();

                if (rowText.includes(searchValue)) {

                    row.style.display = "";
                    visibleCount++;

                } else {

                    row.style.display = "none";

                }

            });

            if (emptyMessage) {

                emptyMessage.style.display =
                    visibleCount === 0 ? "block" : "none";

            }

        });

    }

</script>

</body>

</html>
