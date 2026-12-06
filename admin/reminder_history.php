
<?php

session_start();

require_once "../config/database.php";

// Admin authentication
if (
    !isset($_SESSION['user_id'], $_SESSION['user_role']) ||
    $_SESSION['user_role'] !== 'admin'
) {
    header("Location: ../login.php");
    exit();
}

// Escape output
function history_escape($value) {
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

// Fetch statistics
$stats_sql = "
    SELECT
        COUNT(*) AS total,
        SUM(status = 'sent') AS sent,
        SUM(status = 'failed') AS failed,
        SUM(reminder_type = 'custom') AS custom,
        SUM(reminder_type = 'scheduled') AS scheduled
    FROM reminder_logs
";

$stats_result = mysqli_query($conn, $stats_sql);

if (!$stats_result) {
    error_log("Reminder history stats error: " . mysqli_error($conn));
    die("Unable to load reminder history.");
}

$stats = mysqli_fetch_assoc($stats_result);

// Fetch reminder history
$sql = "
    SELECT
        id,
        event_title,
        recipient_email,
        reminder_type,
        status,
        error_message,
        created_at
    FROM reminder_logs
    ORDER BY id DESC
";

$result = mysqli_query($conn, $sql);

if (!$result) {
    error_log("Reminder history query error: " . mysqli_error($conn));
    die("Unable to load reminder history.");
}

$logs = [];

while ($row = mysqli_fetch_assoc($result)) {
    $logs[] = $row;
}

mysqli_free_result($result);
mysqli_free_result($stats_result);

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Reminder History | Evently Admin</title>

<link rel="stylesheet" href="../assets/style.css">

<style>

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    min-height: 100vh;
    background:
        radial-gradient(circle at 10% 10%, rgba(124,58,237,.18), transparent 30%),
        #100d1c;
    color: #f5f3ff;
    font-family: 'Segoe UI', Arial, sans-serif;
}

.history-page {
    width: 94%;
    max-width: 1450px;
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
    font-weight: 800;
    letter-spacing: 3px;
}

.page-header h1 {
    margin: 10px 0;
    font-size: 35px;
    color: white;
}

.page-header p {
    color: #b9b2ca;
}

.dashboard-link {
    padding: 12px 20px;
    border: 1px solid #59417d;
    border-radius: 10px;
    background: #241a39;
    color: #e9ddff;
    text-decoration: none;
    font-weight: bold;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(5, 1fr);
    gap: 16px;
    margin-bottom: 30px;
}

.stat-card {
    padding: 22px;
    border: 1px solid #49366b;
    border-radius: 15px;
    background: #1b1630;
}

.stat-card span {
    display: block;
    color: #c4b5d9;
    font-size: 13px;
    margin-bottom: 12px;
}

.stat-card strong {
    font-size: 30px;
    color: white;
}

.history-panel {
    overflow: hidden;
    border: 1px solid #49366b;
    border-radius: 18px;
    background: #1b1630;
}

.panel-header {
    padding: 24px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    border-bottom: 1px solid #38294e;
}

.panel-header h2 {
    margin: 0;
    color: white;
}

.controls {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}

.controls input,
.controls select {
    padding: 11px 14px;
    border: 1px solid #59417d;
    border-radius: 9px;
    background: #171326;
    color: white;
    outline: none;
}

.controls input {
    width: 240px;
}

.controls select option {
    background: #171326;
}

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    min-width: 1000px;
    border-collapse: collapse;
    text-align: left;
}

thead {
    background: #39245b;
}

th {
    padding: 17px;
    color: #e9ddff;
    font-size: 11px;
    letter-spacing: 1px;
    text-transform: uppercase;
}

td {
    padding: 17px;
    border-bottom: 1px solid #38294e;
    color: #e9e5f2;
    font-size: 13px;
    vertical-align: top;
}

tbody tr:hover {
    background: #302248;
}

.event-name {
    color: #e9ddff;
    font-weight: bold;
}

.email-text {
    color: #c4b5d9;
    overflow-wrap: anywhere;
}

.type-badge,
.status-badge {
    display: inline-block;
    padding: 7px 11px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: bold;
    text-transform: uppercase;
}

.type-custom {
    background: #39245b;
    color: #d8b4fe;
}

.type-scheduled {
    background: #173b53;
    color: #7dd3fc;
}

.status-sent {
    background: rgba(74,222,128,.13);
    color: #86efac;
}

.status-failed {
    background: rgba(251,113,133,.13);
    color: #fda4af;
}

.error-details {
    margin-top: 9px;
    max-width: 220px;
}

.error-details summary {
    color: #fda4af;
    cursor: pointer;
    font-weight: bold;
}

.error-details p {
    padding: 9px;
    background: #30202e;
    color: #fecdd3;
    overflow-wrap: anywhere;
}

.date-text {
    white-space: nowrap;
    color: #c4b5d9;
}

.empty-state {
    padding: 55px 20px;
    text-align: center;
    color: #c4b5d9;
}

.empty-state h3 {
    color: white;
}

.footer {
    padding-top: 25px;
    text-align: center;
    color: #827991;
    font-size: 12px;
}

@media(max-width: 1000px) {
    .stats-grid {
        grid-template-columns: repeat(3, 1fr);
    }
}

@media(max-width: 600px) {
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }

    .history-page {
        padding-top: 25px;
    }

    .page-header h1 {
        font-size: 28px;
    }

    .controls,
    .controls input,
    .controls select {
        width: 100%;
    }
}

/* REMOVE WHITE BACKGROUND FROM REMINDER HISTORY TABLE */

.history-panel,
.history-panel .table-wrapper {
    background: #1b1630 !important;
    background-color: #1b1630 !important;
}

.history-panel table {
    background: #1b1630 !important;
    background-color: #1b1630 !important;
}

.history-panel table thead,
.history-panel table thead tr,
.history-panel table thead th {
    background: #39245b !important;
    background-color: #39245b !important;
    color: #e9ddff !important;
}

.history-panel table tbody,
.history-panel table tbody tr,
.history-panel table tbody td {
    background: #211832 !important;
    background-color: #211832 !important;
    color: #e9e5f2 !important;
    border-bottom: 1px solid #49366b !important;
}

.history-panel table tbody tr:nth-child(even) td {
    background: #291d40 !important;
}

.history-panel table tbody tr:hover td {
    background: #382550 !important;
    color: #ffffff !important;
}

/* Keep event and email text readable */

.history-panel .event-name {
    color: #e9ddff !important;
}

.history-panel .email-text {
    color: #d8c9ed !important;
}

.history-panel .date-text {
    color: #c4b5d9 !important;
}


</style>

</head>

<body>

<div class="history-page">

<header class="page-header">

    <div>
        <small>EVENTLY ADMINISTRATION</small>

        <h1>Reminder History</h1>

        <p>Track email recipients and reminder delivery results.</p>
    </div>

    <a href="dashboard.php" class="dashboard-link">
        ← Dashboard
    </a>

</header>


<section class="stats-grid">

    <div class="stat-card">
        <span>Total Attempts</span>
        <strong><?php echo (int)$stats['total']; ?></strong>
    </div>

    <div class="stat-card">
        <span>Emails Sent</span>
        <strong><?php echo (int)$stats['sent']; ?></strong>
    </div>

    <div class="stat-card">
        <span>Emails Failed</span>
        <strong><?php echo (int)$stats['failed']; ?></strong>
    </div>

    <div class="stat-card">
        <span>Custom Reminders</span>
        <strong><?php echo (int)$stats['custom']; ?></strong>
    </div>

    <div class="stat-card">
        <span>Scheduled Reminders</span>
        <strong><?php echo (int)$stats['scheduled']; ?></strong>
    </div>

</section>


<section class="history-panel">

    <div class="panel-header">

        <div>
            <h2>Email Delivery Records</h2>
        </div>

        <div class="controls">

            <input
                type="search"
                id="historySearch"
                placeholder="Search event or email..."
                aria-label="Search reminder history"
            >

            <select id="typeFilter" aria-label="Filter reminder type">
                <option value="all">All Types</option>
                <option value="custom">Custom</option>
                <option value="scheduled">Scheduled</option>
            </select>

            <select id="statusFilter" aria-label="Filter email status">
                <option value="all">All Status</option>
                <option value="sent">Sent</option>
                <option value="failed">Failed</option>
            </select>

        </div>

    </div>


    <?php if (count($logs) > 0) { ?>

    <div class="table-wrapper">

        <table>

            <thead>
                <tr>
                    <th>ID</th>
                    <th>Event</th>
                    <th>Recipient Email</th>
                    <th>Reminder Type</th>
                    <th>Status</th>
                    <th>Date & Time</th>
                </tr>
            </thead>

            <tbody id="historyBody">

            <?php foreach ($logs as $log) { ?>

                <tr
                    class="history-row"
                    data-type="<?php echo history_escape($log['reminder_type']); ?>"
                    data-status="<?php echo history_escape($log['status']); ?>"
                    data-search="<?php echo history_escape(
                        strtolower(
                            $log['event_title'] . ' ' .
                            $log['recipient_email']
                        )
                    ); ?>"
                >

                    <td>
                        #<?php echo (int)$log['id']; ?>
                    </td>

                    <td>
                        <span class="event-name">
                            <?php echo history_escape($log['event_title']); ?>
                        </span>
                    </td>

                    <td>
                        <span class="email-text">
                            <?php echo history_escape($log['recipient_email']); ?>
                        </span>
                    </td>

                    <td>
                        <span class="type-badge type-<?php echo history_escape($log['reminder_type']); ?>">
                            <?php echo history_escape($log['reminder_type']); ?>
                        </span>
                    </td>

                    <td>

                        <span class="status-badge status-<?php echo history_escape($log['status']); ?>">
                            <?php echo history_escape($log['status']); ?>
                        </span>

                        <?php if ($log['status'] === 'failed' && !empty($log['error_message'])) { ?>

                            <details class="error-details">
                                <summary>View Error</summary>
                                <p>
                                    <?php echo history_escape($log['error_message']); ?>
                                </p>
                            </details>

                        <?php } ?>

                    </td>

                    <td>
                        <span class="date-text">
                            <?php echo history_escape($log['created_at']); ?>
                        </span>
                    </td>

                </tr>

            <?php } ?>

            </tbody>

        </table>

    </div>

    <div class="empty-state" id="noResults" style="display:none;">
        <h3>No Matching Records</h3>
        <p>Try another search or filter.</p>
    </div>

    <?php } else { ?>

        <div class="empty-state">
            <h3>No Reminder History Yet</h3>
            <p>Reminder email records will appear here.</p>
        </div>

    <?php } ?>

</section>


<footer class="footer">
    Evently | Admin Reminder Management
</footer>

</div>


<script>

const searchInput = document.getElementById("historySearch");
const typeFilter = document.getElementById("typeFilter");
const statusFilter = document.getElementById("statusFilter");

const rows = document.querySelectorAll(".history-row");
const noResults = document.getElementById("noResults");

function filterHistory() {

    const search = searchInput.value.toLowerCase().trim();
    const type = typeFilter.value;
    const status = statusFilter.value;

    let visible = 0;

    rows.forEach(function(row) {

        const matchesSearch = row.dataset.search.includes(search);

        const matchesType =
            type === "all" || row.dataset.type === type;

        const matchesStatus =
            status === "all" || row.dataset.status === status;

        if (matchesSearch && matchesType && matchesStatus) {
            row.style.display = "";
            visible++;
        } else {
            row.style.display = "none";
        }

    });

    if (noResults) {
        noResults.style.display = visible === 0 ? "block" : "none";
    }

}

searchInput.addEventListener("input", filterHistory);
typeFilter.addEventListener("change", filterHistory);
statusFilter.addEventListener("change", filterHistory);

</script>

</body>
</html>
