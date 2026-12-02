
<?php

session_start();

require_once "../config/database.php";

// Check user login and role
if (
    !isset($_SESSION['user_id'], $_SESSION['user_role']) ||
    $_SESSION['user_role'] !== 'user'
) {
    header("Location: ../login.php");
    exit();
}

$user_id = (int) $_SESSION['user_id'];

// Validate booking ID
if (
    !isset($_GET['booking_id']) ||
    !ctype_digit($_GET['booking_id']) ||
    (int) $_GET['booking_id'] <= 0
) {
    die("Invalid Ticket Request.");
}

$booking_id = (int) $_GET['booking_id'];

// Fetch approved booking details
$sql = "SELECT
            bookings.id AS booking_id,
            bookings.booking_date,
            bookings.status,
            users.name,
            users.email,
            events.title,
            events.description,
            events.event_date,
            events.event_time,
            events.location
        FROM bookings
        JOIN users ON bookings.user_id = users.id
        JOIN events ON bookings.event_id = events.id
        WHERE bookings.id = ?
        AND bookings.user_id = ?
        AND bookings.status = 'approved'";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die("Unable to prepare ticket request.");
}

mysqli_stmt_bind_param($stmt, "ii", $booking_id, $user_id);

if (!mysqli_stmt_execute($stmt)) {
    mysqli_stmt_close($stmt);
    die("Unable to load ticket.");
}

$result = mysqli_stmt_get_result($stmt);

if (!$result || mysqli_num_rows($result) === 0) {
    mysqli_stmt_close($stmt);
    die("Ticket is unavailable. Only approved bookings can get tickets.");
}

$ticket = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

// Generate unique ticket ID from booking ID
$ticket_id = "EVT-" . str_pad($ticket['booking_id'], 6, "0", STR_PAD_LEFT);

function ticket_escape($value) {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Event Participation Ticket</title>

    <style>

        body {
            margin: 0;
            padding: 30px;
            background: #160d2b;
            font-family: Arial, sans-serif;
            color: #ffffff;
        }

        .ticket {
            max-width: 650px;
            margin: 30px auto;
            padding: 35px;
            background: #24143f;
            border: 2px solid #a78bfa;
            border-radius: 18px;
        }

        .ticket-header {
            text-align: center;
            border-bottom: 1px solid #8063b5;
            padding-bottom: 20px;
        }

        .ticket-header h1 {
            color: #c4b5fd;
            margin-bottom: 8px;
        }

        .ticket-id {
            display: inline-block;
            margin-top: 15px;
            padding: 10px 18px;
            background: #3b2460;
            color: #facc15;
            font-weight: bold;
            border-radius: 8px;
        }

        .ticket-details {
            margin-top: 25px;
            line-height: 1.8;
        }

        .ticket-details p {
            border-bottom: 1px solid #513b70;
            padding-bottom: 10px;
        }

        .ticket-details strong {
            color: #c4b5fd;
        }

        .approved {
            color: #86efac;
            font-weight: bold;
        }

        .footer {
            text-align: center;
            margin-top: 25px;
            color: #c4b5fd;
        }

        .print-button {
            display: block;
            margin: 25px auto;
            padding: 13px 25px;
            background: #8b5cf6;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            cursor: pointer;
        }

        .print-button:hover {
            background: #7c3aed;
        }

        @media print {

            body {
                background: white;
                color: black;
                padding: 0;
            }

            .ticket {
                background: white;
                color: black;
                border: 2px solid #6d28d9;
                margin: 20px auto;
            }

            .ticket-header h1,
            .ticket-details strong,
            .footer {
                color: #4c1d95;
            }

            .ticket-id {
                background: #eee5ff;
                color: #6d28d9;
            }

            .ticket-details p {
                border-bottom: 1px solid #cccccc;
            }

            .print-button {
                display: none;
            }

        }

    </style>

</head>

<body>

    <div class="ticket">

        <div class="ticket-header">

            <h1>EVENT PARTICIPATION TICKET</h1>

            <p>Event Management System</p>

            <div class="ticket-id">
                Ticket ID: <?php echo ticket_escape($ticket_id); ?>
            </div>

        </div>

        <div class="ticket-details">

            <h2><?php echo ticket_escape($ticket['title']); ?></h2>

            <p>
                <strong>Participant Name:</strong>
                <?php echo ticket_escape($ticket['name']); ?>
            </p>

            <p>
                <strong>Email:</strong>
                <?php echo ticket_escape($ticket['email']); ?>
            </p>

            <p>
                <strong>Event Date:</strong>
                <?php echo ticket_escape($ticket['event_date']); ?>
            </p>

            <p>
                <strong>Event Time:</strong>
                <?php echo ticket_escape(substr($ticket['event_time'], 0, 5)); ?>
            </p>

            <p>
                <strong>Location:</strong>
                <?php echo ticket_escape($ticket['location']); ?>
            </p>

            <p>
                <strong>Booking Date:</strong>
                <?php echo ticket_escape($ticket['booking_date']); ?>
            </p>

            <p>
                <strong>Booking Status:</strong>
                <span class="approved">APPROVED</span>
            </p>

        </div>

        <div class="footer">

            <p>Thank you for booking with us!</p>

            <p>Please present this ticket when attending the event.</p>

        </div>

    </div>

    <button class="print-button" onclick="window.print()">
        Download / Print Ticket
    </button>

</body>

</html>
