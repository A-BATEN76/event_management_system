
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

// Fetch user's bookings
$sql = "SELECT
            bookings.id AS booking_id,
            bookings.status,
            bookings.booking_date,
            bookings.cancellation_reason,
            events.title,
            events.description,
            events.event_date,
            events.event_time,
            events.location
        FROM bookings
        JOIN events ON bookings.event_id = events.id
        WHERE bookings.user_id = ?
        ORDER BY events.event_date ASC";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    error_log("My Bookings Prepare Error: " . mysqli_error($conn));
    die("Unable to load bookings. Please try again later.");
}

mysqli_stmt_bind_param($stmt, "i", $user_id);

if (!mysqli_stmt_execute($stmt)) {
    error_log("My Bookings Execute Error: " . mysqli_stmt_error($stmt));
    mysqli_stmt_close($stmt);
    die("Unable to load bookings. Please try again later.");
}

$result = mysqli_stmt_get_result($stmt);

if (!$result) {
    error_log("My Bookings Result Error: " . mysqli_stmt_error($stmt));
    mysqli_stmt_close($stmt);
    die("Unable to load bookings. Please try again later.");
}

// Store bookings and calculate statistics
$bookings = [];
$totalBookings = 0;
$approvedBookings = 0;
$pendingBookings = 0;
$cancelledBookings = 0;

while ($row = mysqli_fetch_assoc($result)) {

    $bookings[] = $row;
    $totalBookings++;

    if ($row['status'] === 'approved') {
        $approvedBookings++;
    } elseif ($row['status'] === 'pending') {
        $pendingBookings++;
    } elseif ($row['status'] === 'cancelled') {
        $cancelledBookings++;
    }
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>My Bookings | Evently</title>

<link rel="stylesheet" href="../assets/style.css">

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>

/* =====================================
   EVENTLY - PREMIUM MY BOOKINGS
===================================== */

* {
    box-sizing: border-box;
}

html {
    scroll-behavior: smooth;
}

body {
    margin: 0 !important;
    min-height: 100vh;
    background:
        radial-gradient(ellipse at 12% 5%, rgba(126, 87, 255, 0.17), transparent 32%),
        radial-gradient(ellipse at 90% 45%, rgba(165, 92, 255, 0.10), transparent 35%),
        #100d19 !important;
    color: #f7f3ff !important;
    font-family: 'DM Sans', sans-serif !important;
}

/* Main wrapper */

.my-bookings-wrapper {
    width: min(1180px, calc(100% - 48px));
    margin: 0 auto;
    padding: 45px 0 75px;
}

/* Top navigation */

.booking-topbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 75px;
}

.brand {
    font-family: 'Manrope', sans-serif;
    font-size: 25px;
    font-weight: 800;
    letter-spacing: -1.2px;
    color: #ffffff;
    text-decoration: none;
}

.brand span {
    color: #ad8aff;
}

.dashboard-link {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    padding: 12px 19px;
    border: 1px solid rgba(195, 173, 255, 0.22);
    border-radius: 30px;
    color: #e9ddff;
    text-decoration: none;
    font-size: 13px;
    font-weight: 700;
    background: rgba(255,255,255,0.045);
    transition: 0.3s ease;
}

.dashboard-link:hover {
    background: rgba(157, 112, 255, 0.16);
    border-color: #a77aff;
    transform: translateY(-2px);
}

/* Hero section */

.booking-hero {
    margin-bottom: 48px;
}

.hero-eyebrow {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    color: #b99aff;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 3px;
    text-transform: uppercase;
    margin-bottom: 20px;
}

.hero-eyebrow::before {
    content: "";
    width: 24px;
    height: 1px;
    background: #a77aff;
}

.booking-hero h1 {
    margin: 0;
    max-width: 750px;
    font-family: 'Manrope', sans-serif;
    font-size: clamp(42px, 6vw, 72px);
    line-height: 1.08;
    letter-spacing: -4px;
    font-weight: 800;
    color: #ffffff;
}

.booking-hero h1 span {
    background: linear-gradient(100deg, #c8aaff, #9870ff, #e1caff);
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
}

.hero-description {
    max-width: 520px;
    color: #a9a0ba;
    font-size: 15px;
    line-height: 1.9;
    margin-top: 20px;
}

/* Statistics */

.booking-stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 15px;
    margin-bottom: 55px;
}

.stat-card {
    position: relative;
    overflow: hidden;
    padding: 23px 22px;
    border: 1px solid rgba(190, 166, 255, 0.13);
    border-radius: 18px;
    background: linear-gradient(
        145deg,
        rgba(48, 37, 70, 0.76),
        rgba(27, 22, 40, 0.86)
    );
    transition: 0.3s ease;
}

.stat-card:hover {
    transform: translateY(-5px);
    border-color: rgba(176, 137, 255, 0.48);
}

.stat-label {
    display: block;
    color: #a99fba;
    font-size: 12px;
    font-weight: 600;
    margin-bottom: 12px;
}

.stat-number {
    display: block;
    color: #ffffff;
    font-family: 'Manrope', sans-serif;
    font-size: 34px;
    font-weight: 800;
    letter-spacing: -1px;
}

.stat-card.total {
    border-top: 2px solid #a77aff;
}

.stat-card.approved {
    border-top: 2px solid #45d6a0;
}

.stat-card.pending {
    border-top: 2px solid #f2bd65;
}

.stat-card.cancelled {
    border-top: 2px solid #ff777e;
}

/* Section heading */

.bookings-heading {
    display: flex;
    align-items: end;
    justify-content: space-between;
    gap: 15px;
    margin-bottom: 24px;
}

.bookings-heading h2 {
    margin: 0;
    color: #ffffff;
    font-family: 'Manrope', sans-serif;
    font-size: 25px;
    font-weight: 800;
    letter-spacing: -0.8px;
}

.bookings-heading p {
    margin: 7px 0 0;
    color: #958ba8;
    font-size: 13px;
}

/* Booking list */

.booking-list {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.booking-card {
    position: relative;
    overflow: hidden;
    display: grid;
    grid-template-columns: minmax(0, 1fr) 245px;
    border: 1px solid rgba(188, 164, 255, 0.15);
    border-radius: 23px;
    background: linear-gradient(
        115deg,
        rgba(40, 31, 59, 0.97),
        rgba(24, 20, 36, 0.98)
    );
    box-shadow: 0 15px 45px rgba(0,0,0,0.15);
    transition: 0.35s ease;
    animation: cardAppear 0.6s ease both;
}

.booking-card:hover {
    transform: translateY(-4px);
    border-color: rgba(174, 137, 255, 0.45);
    box-shadow: 0 20px 55px rgba(0,0,0,0.25);
}

.booking-main {
    padding: 30px 32px;
}

.booking-card-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 19px;
}

.booking-reference {
    color: #9c90b2;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 1.5px;
}

.status {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 8px 13px;
    border-radius: 30px;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 0.5px;
    text-transform: uppercase;
}

.status::before {
    content: "";
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: currentColor;
}

.status-approved {
    color: #65e2b2;
    background: rgba(55, 205, 143, 0.12);
    border: 1px solid rgba(55, 205, 143, 0.22);
}

.status-pending {
    color: #f4c477;
    background: rgba(244, 190, 95, 0.11);
    border: 1px solid rgba(244, 190, 95, 0.22);
}

.status-cancelled {
    color: #ff858b;
    background: rgba(255, 105, 115, 0.11);
    border: 1px solid rgba(255, 105, 115, 0.22);
}

.booking-title {
    margin: 0 0 12px;
    color: #ffffff;
    font-family: 'Manrope', sans-serif;
    font-size: clamp(22px, 3vw, 30px);
    font-weight: 800;
    line-height: 1.3;
    letter-spacing: -0.8px;
}

.booking-description {
    max-width: 680px;
    margin: 0 0 25px;
    color: #a9a0b9;
    font-size: 13px;
    line-height: 1.85;
    overflow-wrap: anywhere;
}

/* Event information */

.event-information {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 17px;
    padding-top: 22px;
    border-top: 1px solid rgba(190, 166, 255, 0.12);
}

.info-label {
    display: block;
    color: #9186a5;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 1.2px;
    text-transform: uppercase;
    margin-bottom: 9px;
}

.info-value {
    display: block;
    color: #eee8fa;
    font-size: 13px;
    font-weight: 600;
    line-height: 1.6;
    overflow-wrap: anywhere;
}

/* Right side */

.booking-side {
    position: relative;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: flex-start;
    padding: 28px;
    border-left: 1px dashed rgba(190, 166, 255, 0.24);
    background: rgba(11, 8, 19, 0.20);
}

.booking-side::before,
.booking-side::after {
    content: "";
    position: absolute;
    left: -9px;
    width: 17px;
    height: 17px;
    border-radius: 50%;
    background: #100d19;
    border: 1px solid rgba(190, 166, 255, 0.12);
}

.booking-side::before {
    top: -9px;
}

.booking-side::after {
    bottom: -9px;
}

.side-caption {
    color: #9b90ae;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 1.7px;
    text-transform: uppercase;
    margin-bottom: 11px;
}

.booking-date {
    color: #e9ddff;
    font-size: 13px;
    font-weight: 700;
    margin-bottom: 25px;
}

/* Ticket button */

.ticket-button {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 10px;
    width: 100%;
    padding: 14px 13px;
    border-radius: 12px;
    background: linear-gradient(110deg, #a77aff, #8053ed);
    color: #ffffff !important;
    text-decoration: none !important;
    font-size: 12px;
    font-weight: 800;
    text-align: center;
    box-shadow: 0 8px 24px rgba(133, 84, 239, 0.25);
    transition: 0.3s ease;
}

.ticket-button:hover {
    transform: translateY(-3px);
    box-shadow: 0 12px 30px rgba(133, 84, 239, 0.42);
    background: linear-gradient(110deg, #b58fff, #9066f5);
}

.ticket-icon {
    font-size: 17px;
}

/* Non-approved booking note */

.booking-note {
    color: #9d92b0;
    font-size: 12px;
    line-height: 1.7;
}

/* Cancellation information */

.cancellation-info {
    margin-top: 23px;
    padding: 17px 19px;
    border: 1px solid rgba(255, 116, 124, 0.22);
    border-left: 3px solid #ff777e;
    border-radius: 12px;
    background: rgba(255, 105, 115, 0.07);
}

.cancellation-info strong {
    display: block;
    color: #ff999e;
    font-size: 12px;
    margin-bottom: 8px;
}

.cancellation-info p {
    margin: 0;
    color: #d0b9c1;
    font-size: 13px;
    line-height: 1.8;
    overflow-wrap: anywhere;
}

/* Empty state */

.empty-state {
    padding: 75px 25px;
    text-align: center;
    border: 1px dashed rgba(190, 166, 255, 0.25);
    border-radius: 24px;
    background: rgba(39, 30, 58, 0.45);
}

.empty-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 75px;
    height: 75px;
    border-radius: 23px;
    background: rgba(167, 122, 255, 0.13);
    color: #c6a8ff;
    font-size: 32px;
    margin-bottom: 23px;
}

.empty-state h2 {
    margin: 0 0 12px;
    color: #ffffff;
    font-family: 'Manrope', sans-serif;
    font-size: 26px;
    font-weight: 800;
}

.empty-state p {
    margin: 0;
    color: #a59ab7;
    font-size: 14px;
    line-height: 1.8;
}

/* Footer */

.booking-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    margin-top: 55px;
    padding-top: 23px;
    border-top: 1px solid rgba(190, 166, 255, 0.12);
    color: #827891;
    font-size: 12px;
}

.footer-brand {
    color: #bca2f5;
    font-weight: 800;
}

/* Animation */

@keyframes cardAppear {
    from {
        opacity: 0;
        transform: translateY(18px);
    }

    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* Global stylesheet conflict protection */

.my-bookings-wrapper form {
    background: transparent !important;
    padding: 0 !important;
    margin: 0 !important;
    max-width: none !important;
    border: none !important;
    box-shadow: none !important;
}

/* Responsive */

@media (max-width: 850px) {

    .booking-stats {
        grid-template-columns: repeat(2, 1fr);
    }

    .booking-card {
        grid-template-columns: 1fr;
    }

    .booking-side {
        border-left: none;
        border-top: 1px dashed rgba(190, 166, 255, 0.24);
        padding: 22px 30px;
    }

    .booking-side::before,
    .booking-side::after {
        display: none;
    }

    .booking-date {
        margin-bottom: 17px;
    }

    .ticket-button {
        max-width: 280px;
    }
}

@media (max-width: 600px) {

    .my-bookings-wrapper {
        width: calc(100% - 32px);
        padding-top: 28px;
    }

    .booking-topbar {
        margin-bottom: 55px;
    }

    .booking-hero h1 {
        letter-spacing: -2.5px;
    }

    .hero-description {
        font-size: 13px;
    }

    .booking-stats {
        gap: 10px;
        margin-bottom: 42px;
    }

    .stat-card {
        padding: 18px 15px;
        border-radius: 14px;
    }

    .stat-number {
        font-size: 29px;
    }

    .booking-main {
        padding: 23px 19px;
    }

    .booking-card-top {
        align-items: flex-start;
        flex-direction: column;
    }

    .event-information {
        grid-template-columns: 1fr 1fr;
        gap: 20px 12px;
    }

    .bookings-heading h2 {
        font-size: 21px;
    }

    .booking-footer {
        flex-direction: column;
        align-items: flex-start;
    }
}

@media (prefers-reduced-motion: reduce) {

    *,
    *::before,
    *::after {
        animation-duration: 0.01ms !important;
        transition-duration: 0.01ms !important;
        scroll-behavior: auto !important;
    }
}

</style>

</head>

<body>

<div class="my-bookings-wrapper">

    <!-- Navigation -->

    <nav class="booking-topbar">

        <a href="../index.php" class="brand">
            event<span>ly.</span>
        </a>

        <a href="dashboard.php" class="dashboard-link">
            <span>←</span>
            Back to Dashboard
        </a>

    </nav>


    <!-- Hero -->

    <header class="booking-hero">

        <div class="hero-eyebrow">
            YOUR EVENT COLLECTION
        </div>

        <h1>
            Every booking.<br>
            <span>Every memory.</span>
        </h1>

        <p class="hero-description">
            Your experiences, all in one place.
            Keep track of your event bookings and get your
            participation tickets whenever you're ready.
        </p>

    </header>


    <!-- Statistics -->

    <section class="booking-stats">

        <div class="stat-card total">

            <span class="stat-label">Total Bookings</span>

            <span class="stat-number">
                <?php echo $totalBookings; ?>
            </span>

        </div>


        <div class="stat-card approved">

            <span class="stat-label">Approved</span>

            <span class="stat-number">
                <?php echo $approvedBookings; ?>
            </span>

        </div>


        <div class="stat-card pending">

            <span class="stat-label">Pending</span>

            <span class="stat-number">
                <?php echo $pendingBookings; ?>
            </span>

        </div>


        <div class="stat-card cancelled">

            <span class="stat-label">Cancelled</span>

            <span class="stat-number">
                <?php echo $cancelledBookings; ?>
            </span>

        </div>

    </section>


    <!-- Booking collection -->

    <section>

        <div class="bookings-heading">

            <div>

                <h2>Your Bookings</h2>

                <p>
                    A complete overview of your event reservations.
                </p>

            </div>

        </div>


        <?php if ($totalBookings > 0) { ?>

            <div class="booking-list">

                <?php foreach ($bookings as $index => $booking) { ?>

                    <article class="booking-card">

                        <div class="booking-main">

                            <div class="booking-card-top">

                                <span class="booking-reference">
                                    BOOKING #<?php echo (int)$booking['booking_id']; ?>
                                </span>


                                <?php if ($booking['status'] === 'approved') { ?>

                                    <span class="status status-approved">
                                        Approved
                                    </span>

                                <?php } elseif ($booking['status'] === 'pending') { ?>

                                    <span class="status status-pending">
                                        Pending
                                    </span>

                                <?php } elseif ($booking['status'] === 'cancelled') { ?>

                                    <span class="status status-cancelled">
                                        Cancelled
                                    </span>

                                <?php } ?>

                            </div>


                            <h3 class="booking-title">
                                <?php echo e($booking['title']); ?>
                            </h3>


                            <p class="booking-description">
                                <?php echo nl2br(e($booking['description'])); ?>
                            </p>


                            <div class="event-information">

                                <div>

                                    <span class="info-label">
                                        Event Date
                                    </span>

                                    <span class="info-value">
                                        <?php echo e($booking['event_date']); ?>
                                    </span>

                                </div>


                                <div>

                                    <span class="info-label">
                                        Event Time
                                    </span>

                                    <span class="info-value">
                                        <?php echo e(substr($booking['event_time'], 0, 5)); ?>
                                    </span>

                                </div>


                                <div>

                                    <span class="info-label">
                                        Location
                                    </span>

                                    <span class="info-value">
                                        <?php echo e($booking['location']); ?>
                                    </span>

                                </div>

                            </div>


                            <?php if ($booking['status'] === 'cancelled') { ?>

                                <div class="cancellation-info">

                                    <strong>
                                        Why was your booking cancelled?
                                    </strong>

                                    <p>
                                        <?php

                                        if (!empty($booking['cancellation_reason'])) {

                                            echo nl2br(e($booking['cancellation_reason']));

                                        } else {

                                            echo "No cancellation reason was provided.";

                                        }

                                        ?>
                                    </p>

                                </div>

                            <?php } ?>

                        </div>


                        <!-- Booking side panel -->

                        <aside class="booking-side">

                            <span class="side-caption">
                                BOOKED ON
                            </span>

                            <span class="booking-date">
                                <?php echo e($booking['booking_date']); ?>
                            </span>


                            <?php if ($booking['status'] === 'approved') { ?>

                                <a
                                    href="download_ticket.php?booking_id=<?php echo (int)$booking['booking_id']; ?>"
                                    class="ticket-button"
                                >

                                    <span class="ticket-icon">♧</span>

                                    Download Ticket

                                </a>

                            <?php } elseif ($booking['status'] === 'pending') { ?>

                                <p class="booking-note">
                                    Your booking is awaiting admin approval.
                                    Your ticket will be available once approved.
                                </p>

                            <?php } elseif ($booking['status'] === 'cancelled') { ?>

                                <p class="booking-note">
                                    This booking is cancelled.
                                    A participation ticket is unavailable.
                                </p>

                            <?php } ?>

                        </aside>

                    </article>

                <?php } ?>

            </div>


        <?php } else { ?>

            <div class="empty-state">

                <div class="empty-icon">
                    ✦
                </div>

                <h2>Your story starts here.</h2>

                <p>
                    You haven't booked any events yet.<br>
                    Discover something exciting and make your first booking.
                </p>

            </div>

        <?php } ?>

    </section>


    <!-- Footer -->

    <footer class="booking-footer">

        <span>
            © <?php echo date('Y'); ?>
            <span class="footer-brand">Evently.</span>
            All rights reserved.
        </span>

        <span>
            Made for moments that matter.
        </span>

    </footer>

</div>

</body>

</html>

<?php

mysqli_stmt_close($stmt);

?>
