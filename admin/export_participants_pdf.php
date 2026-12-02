
<?php

session_start();

require_once "../config/database.php";
require_once "../vendor/autoload.php";

use Dompdf\Dompdf;
use Dompdf\Options;

// Admin access check
if (
    !isset($_SESSION['user_id'], $_SESSION['user_role']) ||
    $_SESSION['user_role'] !== 'admin'
) {
    header("Location: ../login.php");
    exit();
}

// Validate Event ID
$event_id = filter_input(INPUT_GET, 'event_id', FILTER_VALIDATE_INT);

if (!$event_id || $event_id < 1) {
    http_response_code(400);
    die("Invalid Event ID.");
}

// Fetch event information
$sql = "SELECT id, title, event_date, event_time, location
        FROM events
        WHERE id = ?";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    error_log("PDF Event Prepare Error: " . mysqli_error($conn));
    die("Unable to generate report.");
}

mysqli_stmt_bind_param($stmt, "i", $event_id);
mysqli_stmt_execute($stmt);

$event_result = mysqli_stmt_get_result($stmt);
$event = mysqli_fetch_assoc($event_result);

mysqli_stmt_close($stmt);

if (!$event) {
    http_response_code(404);
    die("Event not found.");
}

// Fetch participants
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
        ORDER BY bookings.id ASC";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    error_log("PDF Participant Prepare Error: " . mysqli_error($conn));
    die("Unable to generate report.");
}

mysqli_stmt_bind_param($stmt, "i", $event_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$participants = [];

$total = 0;
$pending = 0;
$approved = 0;
$cancelled = 0;

while ($row = mysqli_fetch_assoc($result)) {

    $participants[] = $row;
    $total++;

    if ($row['status'] === 'pending') {
        $pending++;
    } elseif ($row['status'] === 'approved') {
        $approved++;
    } elseif ($row['status'] === 'cancelled') {
        $cancelled++;
    }
}

mysqli_stmt_close($stmt);

// Escape output
function pdf_escape($value) {
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

// Configure Dompdf
$options = new Options();
$options->set('isRemoteEnabled', false);
$options->set('defaultFont', 'DejaVu Sans');

$dompdf = new Dompdf($options);

// Build PDF HTML
$html = '
<!DOCTYPE html>
<html>
<head>

<meta charset="UTF-8">

<style>

    @page {
        margin: 35px 30px;
    }

    body {
        font-family: DejaVu Sans, sans-serif;
        color: #242038;
        font-size: 10px;
    }

    .header {
        background: #25183f;
        color: #ffffff;
        padding: 22px;
        text-align: center;
    }

    .header h1 {
        margin: 0 0 8px;
        font-size: 23px;
    }

    .header p {
        margin: 0;
        color: #e9ddff;
    }

    .event-info {
        margin: 20px 0;
        padding: 14px;
        background: #f1eaff;
        border-left: 4px solid #7c3aed;
        line-height: 1.8;
    }

    .statistics {
        width: 100%;
        margin-bottom: 20px;
        border-collapse: collapse;
    }

    .statistics td {
        width: 25%;
        padding: 12px 5px;
        text-align: center;
        background: #f5f1fc;
        border: 2px solid #ffffff;
    }

    .statistics strong {
        display: block;
        font-size: 19px;
        color: #6d28d9;
        margin-bottom: 5px;
    }

    h2 {
        color: #4c1d95;
        font-size: 15px;
    }

    .participants {
        width: 100%;
        border-collapse: collapse;
        margin-top: 12px;
    }

    .participants th {
        background: #6d28d9;
        color: #ffffff;
        padding: 10px 6px;
        text-align: left;
        font-size: 9px;
    }

    .participants td {
        border: 1px solid #ded6eb;
        padding: 9px 6px;
        font-size: 9px;
    }

    .participants tr:nth-child(even) {
        background: #f7f4fc;
    }

    .status {
        font-weight: bold;
        text-transform: capitalize;
    }

    .pending {
        color: #b77900;
    }

    .approved {
        color: #16803d;
    }

    .cancelled {
        color: #dc2626;
    }

    .footer {
        margin-top: 25px;
        padding-top: 10px;
        border-top: 1px solid #ddd;
        text-align: center;
        color: #777;
        font-size: 9px;
    }

</style>

</head>

<body>

<div class="header">

    <h1>EVENT PARTICIPANTS REPORT</h1>

    <p>Event Management System</p>

</div>

<div class="event-info">

    <strong>Event:</strong> ' . pdf_escape($event['title']) . '<br>

    <strong>Date:</strong> ' . pdf_escape($event['event_date']) . '<br>

    <strong>Time:</strong> ' . pdf_escape(substr($event['event_time'], 0, 5)) . '<br>

    <strong>Location:</strong> ' . pdf_escape($event['location']) . '

</div>

<table class="statistics">

<tr>

    <td>
        <strong>' . $total . '</strong>
        Total Applications
    </td>

    <td>
        <strong>' . $pending . '</strong>
        Pending
    </td>

    <td>
        <strong>' . $approved . '</strong>
        Approved
    </td>

    <td>
        <strong>' . $cancelled . '</strong>
        Cancelled
    </td>

</tr>

</table>

<h2>Participant Details</h2>

<table class="participants">

<thead>

<tr>
    <th>Booking ID</th>
    <th>Participant Name</th>
    <th>Email</th>
    <th>Booking Date</th>
    <th>Status</th>
    <th>Cancellation Reason</th>
</tr>

</thead>

<tbody>
';

// Add participants
if (count($participants) > 0) {

    foreach ($participants as $participant) {

        $status = $participant['status'];

        $html .= '
        <tr>

            <td>#' . (int)$participant['booking_id'] . '</td>

            <td>' . pdf_escape($participant['name']) . '</td>

            <td>' . pdf_escape($participant['email']) . '</td>

            <td>' . pdf_escape($participant['booking_date']) . '</td>

            <td class="status ' . pdf_escape($status) . '">
                ' . pdf_escape(ucfirst($status)) . '
            </td>

            <td>' . (
                $status === 'cancelled'
                ? nl2br(pdf_escape($participant['cancellation_reason'] ?? 'Not provided'))
                : '-'
            ) . '</td>

        </tr>
        ';
    }

} else {

    $html .= '
    <tr>
        <td colspan="6" style="text-align:center;">
            No applications found for this event.
        </td>
    </tr>
    ';
}

$html .= '

</tbody>

</table>

<div class="footer">

    Generated by Event Management System

</div>

</body>
</html>
';

// Generate PDF
$dompdf->loadHtml($html, 'UTF-8');
$dompdf->setPaper('A4', 'landscape');
$dompdf->render();

// Download PDF
$filename = 'Event_Participants_' . $event_id . '.pdf';

$dompdf->stream($filename, [
    'Attachment' => true
]);

exit();

?>
