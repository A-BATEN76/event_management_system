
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

// Generate CSRF token
if (
    !isset($_SESSION['csrf_token']) ||
    !is_string($_SESSION['csrf_token']) ||
    $_SESSION['csrf_token'] === ''
) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Escape output
function booking_escape($value) {
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

// Get status update message
$booking_status_message = "";

if (isset($_SESSION['booking_status_message'])) {
    $booking_status_message = $_SESSION['booking_status_message'];
    unset($_SESSION['booking_status_message']);
}

// Fetch all bookings
$sql = "SELECT
            bookings.id AS booking_id,
            bookings.status,
            bookings.booking_date,
            bookings.cancellation_reason,
            users.name,
            users.email,
            events.title,
            events.event_date,
            events.event_time,
            events.location
        FROM bookings
        JOIN users ON bookings.user_id = users.id
        JOIN events ON bookings.event_id = events.id
        ORDER BY bookings.id DESC";

$result = mysqli_query($conn, $sql);

if (!$result) {
    error_log("Manage bookings query failed: " . mysqli_error($conn));
    http_response_code(500);
    die("Unable to load bookings. Please try again later.");
}

// Store bookings and calculate statistics
$bookings = [];

$total_bookings = 0;
$pending_bookings = 0;
$approved_bookings = 0;
$cancelled_bookings = 0;

while ($row = mysqli_fetch_assoc($result)) {

    $bookings[] = $row;

    $total_bookings++;

    if ($row['status'] === 'pending') {
        $pending_bookings++;
    } elseif ($row['status'] === 'approved') {
        $approved_bookings++;
    } elseif ($row['status'] === 'cancelled') {
        $cancelled_bookings++;
    }
}

mysqli_free_result($result);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Bookings | Admin Panel</title>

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
                radial-gradient(circle at 90% 80%, rgba(168, 85, 247, 0.12), transparent 30%),
                #100d1c;
            color: #f5f3ff;
            font-family: 'Segoe UI', Arial, sans-serif;
        }

        .booking-page {
            width: 94%;
            max-width: 1500px;
            margin: 0 auto;
            padding: 40px 0 60px;
        }

        /* Header */

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
            margin-bottom: 30px;
        }

        .header-content small {
            color: #c4a5ff;
            font-size: 12px;
            font-weight: 800;
            letter-spacing: 3px;
            text-transform: uppercase;
        }

        .header-content h1 {
            margin: 10px 0;
            color: #ffffff;
            font-size: clamp(27px, 4vw, 38px);
            font-weight: 800;
        }

        .header-content p {
            margin: 0;
            color: #b9b2ca;
            font-size: 15px;
            line-height: 1.7;
        }

        .dashboard-link {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            padding: 12px 20px;
            border: 1px solid rgba(196, 165, 255, 0.3);
            border-radius: 12px;
            background: rgba(124, 58, 237, 0.13);
            color: #e9ddff;
            text-decoration: none;
            font-size: 14px;
            font-weight: 700;
            transition: 0.3s;
        }

        .dashboard-link:hover {
            background: #7c3aed;
            color: #ffffff;
            transform: translateY(-3px);
        }

        /* Success message */

        .success-message {
            padding: 16px 20px;
            margin-bottom: 25px;
            border: 1px solid rgba(74, 222, 128, 0.3);
            border-left: 4px solid #4ade80;
            border-radius: 12px;
            background: rgba(22, 163, 74, 0.12);
            color: #86efac;
            font-weight: 600;
        }

        /* Statistics */

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 18px;
            margin-bottom: 35px;
        }

        .stat-card {
            position: relative;
            overflow: hidden;
            padding: 23px;
            border: 1px solid rgba(196, 165, 255, 0.15);
            border-radius: 18px;
            background: linear-gradient(
                145deg,
                rgba(39, 29, 61, 0.95),
                rgba(25, 20, 40, 0.95)
            );
            transition: 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            border-color: rgba(196, 165, 255, 0.5);
        }

        .stat-card::after {
            content: "";
            position: absolute;
            width: 100px;
            height: 100px;
            right: -35px;
            top: -35px;
            border-radius: 50%;
            background: rgba(168, 85, 247, 0.09);
        }

        .stat-label {
            display: block;
            margin-bottom: 13px;
            color: #c4b5d9;
            font-size: 13px;
            font-weight: 700;
        }

        .stat-number {
            display: block;
            color: #ffffff;
            font-size: 34px;
            font-weight: 800;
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

        /* Main panel */

        .booking-panel {
            overflow: hidden;
            border: 1px solid rgba(196, 165, 255, 0.17);
            border-radius: 20px;
            background: rgba(27, 22, 43, 0.96);
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.25);
        }

        .panel-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 18px;
            padding: 25px;
            border-bottom: 1px solid rgba(196, 165, 255, 0.13);
        }

        .panel-header h2 {
            margin: 0;
            color: #ffffff;
            font-size: 21px;
        }

        .panel-header p {
            margin: 7px 0 0;
            color: #aaa1bc;
            font-size: 13px;
        }

        /* Search and filter */

        .table-controls {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
        }

        .search-input,
        .status-filter {
            min-height: 43px;
            padding: 10px 14px;
            border: 1px solid rgba(196, 165, 255, 0.22);
            border-radius: 10px;
            outline: none;
            background: #171326;
            color: #ffffff;
            font-size: 13px;
        }

        .search-input {
            width: 230px;
        }

        .search-input::placeholder {
            color: #8f879f;
        }

        .search-input:focus,
        .status-filter:focus {
            border-color: #a78bfa;
            box-shadow: 0 0 0 3px rgba(167, 139, 250, 0.12);
        }

        .status-filter option {
            background: #171326;
            color: white;
        }

        /* Table */

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        .booking-table {
            width: 100%;
            min-width: 1150px;
            border-collapse: collapse;
            text-align: left;
        }

        .booking-table thead {
            background: rgba(124, 58, 237, 0.15);
        }

        .booking-table th {
            padding: 17px 16px;
            color: #d8c6ff;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 1px;
            text-transform: uppercase;
            white-space: nowrap;
        }

        .booking-table td {
            padding: 19px 16px;
            border-bottom: 1px solid rgba(196, 165, 255, 0.10);
            color: #e9e5f2;
            font-size: 13px;
            vertical-align: top;
        }

        .booking-table tbody tr {
            transition: background 0.25s;
        }

        .booking-table tbody tr:hover {
            background: rgba(124, 58, 237, 0.09);
        }

        .booking-table tbody tr:last-child td {
            border-bottom: none;
        }

        .booking-id {
            color: #c4a5ff;
            font-weight: 800;
        }

        .participant-name {
            display: block;
            margin-bottom: 5px;
            color: #ffffff;
            font-weight: 700;
        }

        .participant-email {
            display: block;
            color: #a99fb9;
            font-size: 12px;
            overflow-wrap: anywhere;
        }

        .event-name {
            display: block;
            max-width: 190px;
            margin-bottom: 6px;
            color: #e9ddff;
            font-weight: 700;
        }

        .event-location {
            color: #a99fb9;
            font-size: 12px;
        }

        .date-text {
            display: block;
            margin-bottom: 5px;
            color: #ffffff;
            font-weight: 600;
            white-space: nowrap;
        }

        .time-text {
            color: #a99fb9;
            font-size: 12px;
        }

        /* Status badges */

        .status-badge {
            display: inline-block;
            padding: 7px 12px;
            border-radius: 30px;
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            white-space: nowrap;
        }

        .status-pending {
            background: rgba(251, 191, 36, 0.13);
            color: #fcd34d;
            border: 1px solid rgba(251, 191, 36, 0.25);
        }

        .status-approved {
            background: rgba(74, 222, 128, 0.12);
            color: #86efac;
            border: 1px solid rgba(74, 222, 128, 0.25);
        }

        .status-cancelled {
            background: rgba(251, 113, 133, 0.12);
            color: #fda4af;
            border: 1px solid rgba(251, 113, 133, 0.25);
        }

        /* Cancellation reason */

        .reason-details {
            margin-top: 10px;
            max-width: 200px;
        }

        .reason-details summary {
            color: #fda4af;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
        }

        .reason-details p {
            padding: 10px;
            margin-top: 8px;
            border-left: 3px solid #fb7185;
            border-radius: 5px;
            background: rgba(251, 113, 133, 0.08);
            color: #fecdd3;
            font-size: 12px;
            line-height: 1.6;
            overflow-wrap: anywhere;
        }

        /* Action buttons */

        .action-area {
            min-width: 210px;
        }

        .approve-button,
        .cancel-button {
            width: 100%;
            padding: 10px 13px;
            border: none;
            border-radius: 9px;
            color: white;
            font-size: 12px;
            font-weight: 800;
            cursor: pointer;
            transition: 0.25s;
        }

        .approve-button {
            margin-bottom: 9px;
            background: linear-gradient(135deg, #16a34a, #22c55e);
        }

        .approve-button:hover {
            background: linear-gradient(135deg, #15803d, #16a34a);
            transform: translateY(-2px);
        }

        .cancel-button {
            background: linear-gradient(135deg, #e11d48, #f43f5e);
        }

        .cancel-button:hover {
            background: linear-gradient(135deg, #be123c, #e11d48);
            transform: translateY(-2px);
        }

        .booking-reason {
            width: 100%;
            min-height: 65px;
            padding: 10px;
            margin: 5px 0 9px;
            resize: vertical;
            border: 1px solid rgba(251, 113, 133, 0.3);
            border-radius: 8px;
            outline: none;
            background: #171326;
            color: #ffffff;
            font-family: inherit;
            font-size: 12px;
        }

        .booking-reason::placeholder {
            color: #8f879f;
        }

        .booking-reason:focus {
            border-color: #fb7185;
        }

        .reason-label {
            display: block;
            color: #fda4af;
            font-size: 11px;
            font-weight: 700;
        }

        .processed-text {
            color: #a99fb9;
            font-size: 12px;
            font-weight: 600;
        }

        /* Empty state */

        .empty-state {
            padding: 55px 20px;
            text-align: center;
            color: #aaa1bc;
        }

        .empty-state h3 {
            margin: 0 0 10px;
            color: #ffffff;
            font-size: 20px;
        }

        .empty-state p {
            margin: 0;
            font-size: 14px;
        }

        .empty-state-icon {
            display: block;
            margin-bottom: 15px;
            font-size: 38px;
        }

        /* Footer */

        .page-footer {
            padding-top: 25px;
            color: #827991;
            font-size: 12px;
            text-align: center;
        }

        /* Responsive */

        @media (max-width: 900px) {

            .stats-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

        }

        @media (max-width: 600px) {

            .booking-page {
                width: 92%;
                padding-top: 25px;
            }

            .page-header {
                align-items: flex-start;
            }

            .dashboard-link {
                width: 100%;
                justify-content: center;
            }

            .stats-grid {
                gap: 10px;
            }

            .stat-card {
                padding: 17px;
            }

            .stat-number {
                font-size: 27px;
            }

            .panel-header {
                padding: 18px;
            }

            .table-controls {
                width: 100%;
            }

            .search-input,
            .status-filter {
                width: 100%;
            }

        }
        /* ===== DARK TABLE VISIBILITY FIX ===== */

body,
.booking-page {
    background-color: #100d1c !important;
    color: #f5f3ff !important;
}

.booking-panel {
    background: #1b1630 !important;
    border: 1px solid #49366b !important;
}

.table-wrapper {
    background: #1b1630 !important;
}

.booking-table {
    background: #1b1630 !important;
    color: #f5f3ff !important;
}

.booking-table thead,
.booking-table thead tr {
    background: linear-gradient(
        90deg,
        #6d28d9,
        #9333ea,
        #7e22ce
    ) !important;
}

.booking-table th {
    background: transparent !important;
    color: #ffffff !important;
}

.booking-table tbody,
.booking-table tbody tr,
.booking-table tbody td {
    background-color: #1b1630 !important;
    color: #e9e5f2 !important;
}

.booking-table tbody tr:hover,
.booking-table tbody tr:hover td {
    background-color: #302248 !important;
}

.participant-name,
.date-text {
    color: #ffffff !important;
}

.participant-email,
.time-text,
.event-location {
    color: #c4b5d9 !important;
}

.event-name {
    color: #d8b4fe !important;
}

.panel-header h2 {
    color: #ffffff !important;
}

.panel-header p {
    color: #c4b5d9 !important;
}

.booking-table td {
    border-bottom: 1px solid #38294e !important;
}

.empty-state h3 {
    color: #ffffff !important;
}

.empty-state p {
    color: #c4b5d9 !important;
}

    </style>

</head>

<body>

<div class="booking-page">

    <!-- Page Header -->

    <header class="page-header">

        <div class="header-content">

            <small>ADMINISTRATION / BOOKINGS</small>

            <h1>Manage Bookings</h1>

            <p>
                Monitor participants, review applications and manage event bookings.
            </p>

        </div>

        <a href="dashboard.php" class="dashboard-link">
            ← Back to Dashboard
        </a>

    </header>


    <!-- Success Message -->

    <?php if ($booking_status_message !== "") { ?>

        <div class="success-message">
            ✓
            <?php echo booking_escape($booking_status_message); ?>
        </div>

    <?php } ?>


    <!-- Statistics Cards -->

    <section class="stats-grid">

        <div class="stat-card total">

            <span class="stat-label">Total Bookings</span>

            <span class="stat-number">
                <?php echo $total_bookings; ?>
            </span>

        </div>

        <div class="stat-card pending">

            <span class="stat-label">Pending Applications</span>

            <span class="stat-number">
                <?php echo $pending_bookings; ?>
            </span>

        </div>

        <div class="stat-card approved">

            <span class="stat-label">Approved Participants</span>

            <span class="stat-number">
                <?php echo $approved_bookings; ?>
            </span>

        </div>

        <div class="stat-card cancelled">

            <span class="stat-label">Cancelled Bookings</span>

            <span class="stat-number">
                <?php echo $cancelled_bookings; ?>
            </span>

        </div>

    </section>


    <!-- Booking Table Panel -->

    <section class="booking-panel">

        <div class="panel-header">

            <div>

                <h2>All Event Bookings</h2>

                <p>
                    Review and manage every participant's application.
                </p>

            </div>

            <div class="table-controls">

                <input
                    type="search"
                    id="bookingSearch"
                    class="search-input"
                    placeholder="Search bookings..."
                    aria-label="Search bookings"
                >

                <select
                    id="statusFilter"
                    class="status-filter"
                    aria-label="Filter by booking status"
                >

                    <option value="all">All Status</option>
                    <option value="pending">Pending</option>
                    <option value="approved">Approved</option>
                    <option value="cancelled">Cancelled</option>

                </select>

            </div>

        </div>


        <?php if (count($bookings) > 0) { ?>

            <div class="table-wrapper">

                <table class="booking-table">

                    <thead>

                        <tr>

                            <th>Booking ID</th>
                            <th>Participant</th>
                            <th>Event Details</th>
                            <th>Event Schedule</th>
                            <th>Status</th>
                            <th>Booking Date</th>
                            <th>Actions</th>

                        </tr>

                    </thead>

                    <tbody id="bookingTableBody">

                        <?php foreach ($bookings as $booking) { ?>

                            <?php

                            $status = $booking['status'];

                            $status_class = 'status-' . $status;

                            $search_text = strtolower(
                                $booking['booking_id'] . ' ' .
                                $booking['name'] . ' ' .
                                $booking['email'] . ' ' .
                                $booking['title'] . ' ' .
                                $booking['location'] . ' ' .
                                $status
                            );

                            ?>

                            <tr
                                class="booking-row"
                                data-status="<?php echo booking_escape($status); ?>"
                                data-search="<?php echo booking_escape($search_text); ?>"
                            >

                                <!-- Booking ID -->

                                <td>

                                    <span class="booking-id">
                                        #<?php echo (int)$booking['booking_id']; ?>
                                    </span>

                                </td>


                                <!-- Participant -->

                                <td>

                                    <span class="participant-name">
                                        <?php echo booking_escape($booking['name']); ?>
                                    </span>

                                    <span class="participant-email">
                                        <?php echo booking_escape($booking['email']); ?>
                                    </span>

                                </td>


                                <!-- Event Details -->

                                <td>

                                    <span class="event-name">
                                        <?php echo booking_escape($booking['title']); ?>
                                    </span>

                                    <span class="event-location">
                                        📍 <?php echo booking_escape($booking['location']); ?>
                                    </span>

                                </td>


                                <!-- Event Schedule -->

                                <td>

                                    <span class="date-text">
                                        <?php echo booking_escape($booking['event_date']); ?>
                                    </span>

                                    <span class="time-text">
                                        <?php
                                        echo booking_escape(
                                            substr((string)$booking['event_time'], 0, 5)
                                        );
                                        ?>
                                    </span>

                                </td>


                                <!-- Booking Status -->

                                <td>

                                    <span class="status-badge <?php echo booking_escape($status_class); ?>">

                                        <?php echo booking_escape(ucfirst($status)); ?>

                                    </span>


                                    <?php if ($status === 'cancelled') { ?>

                                        <details class="reason-details">

                                            <summary>View Reason</summary>

                                            <p>
                                                <?php

                                                $reason = trim(
                                                    (string)($booking['cancellation_reason'] ?? '')
                                                );

                                                echo $reason !== ''
                                                    ? nl2br(booking_escape($reason))
                                                    : 'No cancellation reason was provided.';

                                                ?>
                                            </p>

                                        </details>

                                    <?php } ?>

                                </td>


                                <!-- Booking Date -->

                                <td>

                                    <span class="date-text">
                                        <?php echo booking_escape($booking['booking_date']); ?>
                                    </span>

                                </td>


                                <!-- Actions -->

                                <td class="action-area">

                                    <?php if ($status === 'pending') { ?>


                                        <!-- Approve Form -->

                                        <form
                                            action="update_booking_status.php"
                                            method="POST"
                                        >

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?php echo booking_escape($_SESSION['csrf_token']); ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="booking_id"
                                                value="<?php echo (int)$booking['booking_id']; ?>"
                                            >

                                            <button
                                                type="submit"
                                                name="status"
                                                value="approved"
                                                class="approve-button"
                                            >
                                                ✓ Approve Booking
                                            </button>

                                        </form>


                                        <!-- Cancel Form -->

                                        <form
                                            action="update_booking_status.php"
                                            method="POST"
                                            onsubmit="return confirm('Are you sure you want to cancel this booking?');"
                                        >

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?php echo booking_escape($_SESSION['csrf_token']); ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="booking_id"
                                                value="<?php echo (int)$booking['booking_id']; ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="status"
                                                value="cancelled"
                                            >

                                            <label class="reason-label">

                                                Cancellation Reason *

                                            </label>

                                            <textarea
                                                name="cancellation_reason"
                                                class="booking-reason"
                                                placeholder="Enter cancellation reason..."
                                                maxlength="2000"
                                                required
                                            ></textarea>

                                            <button
                                                type="submit"
                                                class="cancel-button"
                                            >
                                                ✕ Cancel Booking
                                            </button>

                                        </form>


                                    <?php } else { ?>

                                        <span class="processed-text">
                                            ✓ Already Processed
                                        </span>

                                    <?php } ?>

                                </td>

                            </tr>

                        <?php } ?>

                    </tbody>

                </table>

            </div>


            <!-- No Search Results -->

            <div
                class="empty-state"
                id="noSearchResults"
                style="display: none;"
            >

                <span class="empty-state-icon">🔎</span>

                <h3>No Matching Bookings</h3>

                <p>Try another search term or status filter.</p>

            </div>


        <?php } else { ?>


            <div class="empty-state">

                <span class="empty-state-icon">📋</span>

                <h3>No Bookings Yet</h3>

                <p>
                    There are currently no event booking applications.
                </p>

            </div>


        <?php } ?>

    </section>


    <footer class="page-footer">

        Event Management System
        <br>
        Admin Booking Management Panel

    </footer>

</div>


<!-- Search and Filter JavaScript -->

<script>

    const searchInput = document.getElementById("bookingSearch");
    const statusFilter = document.getElementById("statusFilter");

    const bookingRows = document.querySelectorAll(".booking-row");

    const noSearchResults = document.getElementById("noSearchResults");

    function filterBookings() {

        const searchValue = searchInput.value.toLowerCase().trim();

        const selectedStatus = statusFilter.value;

        let visibleCount = 0;

        bookingRows.forEach(function(row) {

            const rowSearch = row.dataset.search;

            const rowStatus = row.dataset.status;

            const matchesSearch = rowSearch.includes(searchValue);

            const matchesStatus =
                selectedStatus === "all" ||
                rowStatus === selectedStatus;

            if (matchesSearch && matchesStatus) {

                row.style.display = "";

                visibleCount++;

            } else {

                row.style.display = "none";

            }

        });

        if (noSearchResults) {

            noSearchResults.style.display =
                visibleCount === 0 ? "block" : "none";

        }

    }

    searchInput.addEventListener("input", filterBookings);

    statusFilter.addEventListener("change", filterBookings);

</script>

</body>

</html>
