
<?php

session_start();

require_once "../config/database.php";

// Check Admin Authentication
if (
    !isset($_SESSION['user_id'], $_SESSION['user_role']) ||
    $_SESSION['user_role'] !== 'admin'
) {
    header("Location: ../login.php");
    exit();
}

$admin_name = $_SESSION['user_name'] ?? 'Admin';

// CSRF token for reminder forms
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Error message
$error_message = "";

if (isset($_SESSION['error_message'])) {
    $error_message = $_SESSION['error_message'];
    unset($_SESSION['error_message']);
}

// Load events for custom reminders
$reminder_events = [];

$eventQuery = mysqli_query(
    $conn,
    "SELECT id, title, registration_deadline
     FROM events
     WHERE registration_deadline IS NOT NULL
     AND registration_deadline >= NOW()
     ORDER BY registration_deadline ASC"
);

if ($eventQuery) {
    while ($event = mysqli_fetch_assoc($eventQuery)) {
        $reminder_events[] = $event;
    }

    mysqli_free_result($eventQuery);
}


$success_message = "";

if (isset($_SESSION['success_message'])) {
    $success_message = $_SESSION['success_message'];
    unset($_SESSION['success_message']);
}

// Dashboard statistics
$total_users = 0;
$total_events = 0;
$total_bookings = 0;

$result = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM users WHERE role = 'user'"
);

if ($result) {
    $row = mysqli_fetch_assoc($result);
    $total_users = (int)$row['total'];
    mysqli_free_result($result);
}

$result = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM events"
);

if ($result) {
    $row = mysqli_fetch_assoc($result);
    $total_events = (int)$row['total'];
    mysqli_free_result($result);
}

$result = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM bookings"
);

if ($result) {
    $row = mysqli_fetch_assoc($result);
    $total_bookings = (int)$row['total'];
    mysqli_free_result($result);
}

// Recent bookings
$recent_bookings = [];

$sql = "SELECT
            b.id,
            b.booking_date,
            b.status,
            u.name AS user_name,
            e.title AS event_title
        FROM bookings b
        INNER JOIN users u ON b.user_id = u.id
        INNER JOIN events e ON b.event_id = e.id
        ORDER BY b.booking_date DESC
        LIMIT 5";

$result = mysqli_query($conn, $sql);

if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $recent_bookings[] = $row;
    }

    mysqli_free_result($result);
}

// Escape output
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard | Evently</title>

    <link rel="stylesheet" href="../assets/style.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">

<style>

/* GLOBAL */

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    min-height: 100vh;
    font-family: 'DM Sans', Arial, sans-serif !important;
    color: #ffffff !important;

    background:
        radial-gradient(ellipse at 10% 10%, #34205f 0%, transparent 35%),
        radial-gradient(ellipse at 90% 80%, #29164e 0%, transparent 35%),
        linear-gradient(135deg, #10091f, #17102b 55%, #0c0718) !important;

    overflow-x: hidden;
}

a {
    color: inherit;
    text-decoration: none;
}

/* NAVBAR */

.navbar {
    min-height: 85px;
    padding: 15px 5%;

    display: flex;
    align-items: center;
    justify-content: space-between;

    background: #130c25 !important;
    border-bottom: 1px solid #443064;

    box-shadow: 0 5px 25px rgba(0,0,0,.25);
}

.brand {
    display: flex;
    align-items: center;
    gap: 12px;
}

.brand img {
    width: 45px;
    height: 50px;
    object-fit: contain;
}

.brand span {
    color: #ffffff !important;
    font-family: 'Playfair Display', serif;
    font-size: 30px;
    font-weight: 800;
}

.nav-links {
    display: flex;
    align-items: center;
    gap: 10px;
}

.nav-links a {
    color: #ffffff !important;
    padding: 12px 17px;
    border-radius: 10px;
    font-size: 14px;
    font-weight: 700;
    transition: .3s;
}

.nav-links a:hover,
.nav-links a.active {
    background: linear-gradient(110deg, #7938e8, #bd48e8) !important;
    color: #ffffff !important;
}

.profile {
    display: flex;
    align-items: center;
    gap: 10px;
    color: #ffffff !important;
    font-weight: 700;
}

.profile-icon {
    width: 42px;
    height: 42px;
    border-radius: 50%;
    display: grid;
    place-items: center;
    background: #c084fc;
    color: #180b2c !important;
}

/* MAIN */

.container {
    width: 92%;
    max-width: 1400px;
    margin: auto;
    padding: 45px 0;
}

/* WELCOME */

.welcome-section {
    padding: 42px;
    margin-bottom: 38px;

    display: flex;
    justify-content: space-between;
    align-items: center;

    background: linear-gradient(115deg, #291746, #39205c) !important;
    border: 1px solid #70469a;
    border-radius: 25px;

    box-shadow: 0 15px 40px rgba(0,0,0,.3);
}

.welcome-label {
    display: inline-block;
    padding: 9px 16px;
    margin-bottom: 18px;

    background: #543276 !important;
    border: 1px solid #9566c5;
    border-radius: 30px;

    color: #ffffff !important;
    font-size: 13px;
    font-weight: 800;
}

.welcome-section h1 {
    color: #ffffff !important;
    font-family: 'Playfair Display', serif;
    font-size: clamp(30px, 4vw, 46px);
    margin-bottom: 15px;
}

.welcome-section h1 span {
    color: #e4a8ff !important;
}

.welcome-section p {
    color: #f0e8fa !important;
    font-size: 15px;
    line-height: 1.8;
}

.welcome-symbol {
    width: 115px;
    height: 115px;
    flex-shrink: 0;

    display: grid;
    place-items: center;

    background: #59347b !important;
    border: 1px solid #bd8de5;
    border-radius: 28px;

    color: #ffffff !important;
    font-size: 55px;
}

/* SUCCESS */

.success-message {
    padding: 16px 20px;
    margin-bottom: 25px;
    background: #123c2b !important;
    border: 1px solid #36a875;
    border-radius: 12px;
    color: #d4ffe6 !important;
    font-weight: 700;
}

/* SECTION HEADINGS */

.section-title {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    margin-bottom: 22px;
}

.section-title h2 {
    color: #ffffff !important;
    font-family: 'Playfair Display', serif;
    font-size: 29px;
    font-weight: 800;
}

.section-title p {
    color: #e1d4f2 !important;
    font-size: 14px;
}

/* STAT CARDS */

.stats-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 22px;
    margin-bottom: 42px;
}

.stat-card {
    padding: 27px;
    min-height: 155px;

    background: #25173c !important;
    border: 1px solid #594073;
    border-radius: 20px;

    transition: .3s;
}

.stat-card:hover {
    transform: translateY(-6px);
    border-color: #d18aff;
    box-shadow: 0 12px 30px rgba(153,75,220,.2);
}

.stat-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 20px;
}

.stat-label {
    color: #f0e7fb !important;
    font-size: 15px;
    font-weight: 700;
}

.stat-icon {
    width: 45px;
    height: 45px;
    display: grid;
    place-items: center;
    border-radius: 13px;
    background: #563477 !important;
    color: #ffffff !important;
    font-size: 23px;
}

.stat-card h3 {
    color: #ffffff !important;
    font-size: 36px;
    font-weight: 800;
}

/* MANAGEMENT */

.management-section {
    margin-bottom: 42px;
}

.management-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 22px;
}

.management-card {
    padding: 27px;

    background: #25173c !important;
    border: 1px solid #594073;
    border-radius: 20px;

    transition: .3s;
}

.management-card:hover {
    transform: translateY(-6px);
    background: #32204e !important;
    border-color: #c17bfa;
    box-shadow: 0 12px 30px rgba(153,75,220,.2);
}

.management-icon {
    width: 52px;
    height: 52px;
    display: grid;
    place-items: center;
    margin-bottom: 20px;

    border-radius: 14px;
    background: #563477 !important;
    color: #ffffff !important;
    font-size: 26px;
}

.management-card h3 {
    color: #ffffff !important;
    font-family: 'Playfair Display', serif;
    font-size: 22px;
    margin-bottom: 12px;
}

.management-card p {
    min-height: 48px;
    color: #e5d9f3 !important;
    font-size: 14px;
    line-height: 1.8;
    margin-bottom: 20px;
}

.management-link {
    color: #e5aaff !important;
    font-size: 14px;
    font-weight: 800;
}

.management-link:hover {
    color: #ffffff !important;
}

/* DEADLINE REMINDER SECTION */

.reminder-section {
    margin-bottom: 42px;
}

.reminder-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 22px;
}

.reminder-card {
    padding: 30px;
    background: linear-gradient(145deg, #291a42, #25173c) !important;
    border: 1px solid #704b91;
    border-radius: 20px;
    transition: .3s;
}

.reminder-card:hover {
    transform: translateY(-5px);
    border-color: #d18aff;
    box-shadow: 0 12px 30px rgba(153,75,220,.2);
}

.reminder-icon {
    width: 55px;
    height: 55px;
    display: grid;
    place-items: center;
    margin-bottom: 20px;
    border-radius: 15px;
    background: #563477 !important;
    color: #ffffff !important;
    font-size: 27px;
}

.reminder-card h3 {
    color: #ffffff !important;
    font-family: 'Playfair Display', serif;
    font-size: 23px;
    margin-bottom: 12px;
}

.reminder-card p {
    color: #e5d9f3 !important;
    font-size: 14px;
    line-height: 1.8;
    margin-bottom: 20px;
}

.reminder-button {
    display: inline-block;
    width: 100%;
    padding: 13px 18px;
    border: none;
    border-radius: 11px;
    background: linear-gradient(110deg, #7938e8, #bd48e8);
    color: #ffffff;
    font-family: 'DM Sans', sans-serif;
    font-size: 14px;
    font-weight: 800;
    cursor: pointer;
    transition: .3s;
}

.reminder-button:hover {
    opacity: .88;
    transform: translateY(-2px);
}

.reminder-select {
    width: 100%;
    padding: 13px;
    margin-bottom: 15px;
    border: 1px solid #805aa2;
    border-radius: 10px;
    background: #190f2b;
    color: #ffffff;
    font-family: 'DM Sans', sans-serif;
    font-size: 14px;
}

.reminder-select option {
    background: #190f2b;
    color: #ffffff;
}

.error-message {
    padding: 16px 20px;
    margin-bottom: 25px;
    background: #632b3b !important;
    border: 1px solid #c75c76;
    border-radius: 12px;
    color: #ffd0d9 !important;
    font-weight: 700;
}

@media (max-width: 560px) {
    .reminder-grid {
        grid-template-columns: 1fr;
    }
}

/* RECENT BOOKINGS */

.recent-section {
    padding: 27px;

    background: #211532 !important;
    border: 1px solid #594073;
    border-radius: 21px;
}

.booking-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 550px;
}

.booking-table th {
    padding: 17px 14px;
    text-align: left;

    background: #38234f !important;
    color: #ffffff !important;

    font-size: 13px;
    font-weight: 800;
}

.booking-table td {
    padding: 17px 14px;
    color: #ffffff !important;
    font-size: 14px;
    border-bottom: 1px solid #49335f;
}

.booking-table tr:hover td {
    background: #302044 !important;
}

.table-wrapper {
    overflow-x: auto;
}

.status {
    display: inline-block;
    padding: 7px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 800;
}

.status-approved {
    background: #164b35 !important;
    color: #baffd4 !important;
}

.status-pending {
    background: #634516 !important;
    color: #ffe5a0 !important;
}

.status-cancelled {
    background: #632b3b !important;
    color: #ffd0d9 !important;
}

.status-other {
    background: #49316a !important;
    color: #ead7ff !important;
}

.empty-bookings {
    padding: 35px;
    text-align: center;
    color: #ffffff !important;
}

.view-bookings {
    color: #e5aaff !important;
    font-weight: 800;
}

.footer {
    margin-top: 40px;
    padding: 20px;
    text-align: center;
    color: #e4d5f5 !important;
    font-size: 14px;
}

/* RESPONSIVE */

@media (max-width: 900px) {

    .stats-grid,
    .management-grid {
        grid-template-columns: repeat(2, 1fr);
    }

    .navbar {
        flex-wrap: wrap;
        gap: 15px;
    }

    .nav-links {
        order: 3;
        width: 100%;
        justify-content: center;
    }
}

@media (max-width: 560px) {

    .container {
        padding-top: 25px;
    }

    .welcome-section {
        padding: 25px 20px;
    }

    .welcome-symbol {
        display: none;
    }

    .stats-grid,
    .management-grid {
        grid-template-columns: 1fr;
    }

    .section-title h2 {
        font-size: 23px;
    }

    .brand span {
        font-size: 25px;
    }

    .nav-links a {
        padding: 9px;
        font-size: 11px;
    }

    .profile {
        font-size: 12px;
    }

    .recent-section {
        padding: 16px;
    }
}

/* REMOVE WHITE FORM BACKGROUND FROM REMINDER CARDS */

.reminder-card form {
    background: transparent !important;
    background-color: transparent !important;
    padding: 0 !important;
    margin: 0 !important;
    border: none !important;
    border-radius: 0 !important;
    box-shadow: none !important;
    width: 100%;
}

/* DARK PURPLE EVENT SELECT */

.reminder-card .reminder-select {
    background: #190f2b !important;
    background-color: #190f2b !important;
    color: #ffffff !important;
    border: 1px solid #805aa2 !important;
}

/* REMINDER BUTTON */

.reminder-card .reminder-button {
    background: linear-gradient(110deg, #7938e8, #bd48e8) !important;
    color: #ffffff !important;
}

/* DARK PURPLE RECENT BOOKINGS TABLE */

.booking-table tbody,
.booking-table tbody tr,
.booking-table tbody td {
    background: #25173c !important;
    background-color: #25173c !important;
    color: #ffffff !important;
    border-bottom: 1px solid #594073 !important;
}

.booking-table tbody tr:nth-child(even) td {
    background: #2c1c42 !important;
}

.booking-table tbody tr:hover td {
    background: #3a2554 !important;
}

.booking-table thead th {
    background: #38234f !important;
    color: #ffffff !important;
}


</style>

</head>

<body>

    <!-- NAVBAR -->

    <header class="navbar">

        <a href="../index.php" class="brand">

            <img src="../assets/evently_logo.png" alt="Evently Logo">

            <span>Evently</span>

        </a>

        <nav class="nav-links">

    <a href="dashboard.php" class="active">
        ◈ Dashboard
    </a>

    <a href="manage_events.php">
        ✦ Events
    </a>

    <a href="manage_bookings.php">
        ▦ Bookings
    </a>

    <a href="event_participants.php">
        ♙ Participants
    </a>

</nav>

        <div class="profile">

            <div class="profile-icon">●</div>

            <span>Hello, <?php echo e($admin_name); ?>!</span>

        </div>

    </header>


    <main class="container">
        <?php if ($error_message !== ""): ?>

    <div class="error-message">
        <?php echo e($error_message); ?>
    </div>

<?php endif; ?>
        <?php if ($success_message !== ""): ?>

            <div class="success-message">
                <?php echo e($success_message); ?>
            </div>

        <?php endif; ?>


        <!-- WELCOME -->

        <section class="welcome-section">

            <div>

                <div class="welcome-label">
                    ✦ &nbsp; EVENTLY ADMIN PANEL
                </div>

                <h1>
                    Welcome back,
                    <span><?php echo e($admin_name); ?>!</span>
                </h1>

                <p>
                    Manage your events, monitor bookings and keep
                    everything running smoothly.
                </p>

            </div>

            <div class="welcome-symbol">
                ◈
            </div>

        </section>


        <!-- OVERVIEW -->

        <section>

            <div class="section-title">

                <h2>Dashboard Overview</h2>

                <p>Your platform at a glance</p>

            </div>


            <div class="stats-grid">

                <div class="stat-card">

                    <div class="stat-top">

                        <span class="stat-label">Total Users</span>

                        <span class="stat-icon">♙</span>

                    </div>

                    <h3><?php echo $total_users; ?></h3>

                </div>


                <div class="stat-card">

                    <div class="stat-top">

                        <span class="stat-label">Total Events</span>

                        <span class="stat-icon">✦</span>

                    </div>

                    <h3><?php echo $total_events; ?></h3>

                </div>


                <div class="stat-card">

                    <div class="stat-top">

                        <span class="stat-label">Total Bookings</span>

                        <span class="stat-icon">▦</span>

                    </div>

                    <h3><?php echo $total_bookings; ?></h3>

                </div>

            </div>

        </section>


        <!-- MANAGEMENT -->

        <section class="management-section">

            <div class="section-title">

                <h2>Management Center</h2>

                <p>Control your Evently platform</p>

            </div>


            <div class="management-grid">


                <div class="management-card">

                    <div class="management-icon">＋</div>

                    <h3>Add New Event</h3>

                    <p>
                        Create and publish exciting new events
                        for your users.
                    </p>

                    <a href="add_event.php" class="management-link">
                        Create Event →
                    </a>

                </div>


                <div class="management-card">

                    <div class="management-icon">✧</div>

                    <h3>Manage Events</h3>

                    <p>
                        View, edit and manage all your published
                        and upcoming events.
                    </p>

                    <a href="manage_events.php" class="management-link">
                        Manage Events →
                    </a>

                </div>


                <div class="management-card">

                    <div class="management-icon">▤</div>

                    <h3>Manage Bookings</h3>

                    <p>
                        Review booking requests and update
                        their approval status.
                    </p>

                    <a href="manage_bookings.php" class="management-link">
                        Manage Bookings →
                    </a>

                </div>
                                <div class="management-card">

                    <div class="management-icon">✉</div>

                    <h3>Reminder History</h3>

                    <p>
                        View reminder emails, recipient addresses,
                        delivery status and sending dates.
                    </p>

                    <a href="reminder_history.php" class="management-link">
                        View Reminder History →
                    </a>

                </div>

            </div>

        </section>

           
<!-- DEADLINE REMINDER SECTION -->

<section class="reminder-section">

    <div class="section-title">
        <h2>Deadline Reminder Center</h2>
        <p>Manage event reminder emails</p>
    </div>

    <div class="reminder-grid">

        <!-- Scheduled Reminder -->

        <div class="reminder-card">

            <div class="reminder-icon">◷</div>

            <h3>Send Scheduled Reminder</h3>

            <p>
                Send pending scheduled reminders immediately.
                Only events with 3 days or 1 day remaining
                will be included.
            </p>

            <form action="reminder_action.php" method="POST">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?php echo e($_SESSION['csrf_token']); ?>"
                >

                <input
                    type="hidden"
                    name="reminder_mode"
                    value="scheduled"
                >

                <button type="submit" class="reminder-button">
                    Send Scheduled Reminder →
                </button>

            </form>

        </div>


        <!-- Custom Reminder -->

        <div class="reminder-card">

            <div class="reminder-icon">✉</div>

            <h3>Send Custom Reminder</h3>

            <p>
                Select an event and send a reminder to
                verified users who have not booked it.
            </p>

            <form action="reminder_action.php" method="POST">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?php echo e($_SESSION['csrf_token']); ?>"
                >

                <input
                    type="hidden"
                    name="reminder_mode"
                    value="custom"
                >

                <select
                    name="event_id"
                    class="reminder-select"
                    required
                >

                    <option value="">Select an Event</option>

                    <?php foreach ($reminder_events as $event): ?>

                        <option value="<?php echo (int)$event['id']; ?>">

                            <?php
                            echo e($event['title']);
                            ?>

                        </option>

                    <?php endforeach; ?>

                </select>

                <button type="submit" class="reminder-button">
                    Send Custom Reminder →
                </button>

            </form>

        </div>

    </div>

</section>
 
        <!-- RECENT BOOKINGS -->

        <section class="recent-section">

            <div class="section-title">

                <h2>Recent Bookings</h2>

                <a href="manage_bookings.php" class="view-bookings">
                    View All →
                </a>

            </div>


            <?php if (!empty($recent_bookings)): ?>

                <div class="table-wrapper">

                    <table class="booking-table">

                        <thead>

                            <tr>
                                <th>BOOKING ID</th>
                                <th>USER</th>
                                <th>EVENT</th>
                                <th>DATE</th>
                                <th>STATUS</th>
                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach ($recent_bookings as $booking): ?>

                                <?php

                                $status = strtolower($booking['status']);

                                $status_class = 'status-other';

                                if ($status === 'approved') {
                                    $status_class = 'status-approved';
                                } elseif ($status === 'pending') {
                                    $status_class = 'status-pending';
                                } elseif ($status === 'cancelled') {
                                    $status_class = 'status-cancelled';
                                }

                                ?>

                                <tr>

                                    <td>#<?php echo (int)$booking['id']; ?></td>

                                    <td><?php echo e($booking['user_name']); ?></td>

                                    <td><?php echo e($booking['event_title']); ?></td>

                                    <td>
                                        <?php
                                        echo e(
                                            date(
                                                'd M Y',
                                                strtotime($booking['booking_date'])
                                            )
                                        );
                                        ?>
                                    </td>

                                    <td>
                                        <span class="status <?php echo e($status_class); ?>">
                                            <?php echo e($status); ?>
                                        </span>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php else: ?>

                <div class="empty-bookings">
                    No bookings available yet.
                </div>

            <?php endif; ?>

        </section>


        <footer class="footer">
            ♥ &nbsp; Evently — Creating unforgettable experiences &nbsp; ✦
        </footer>

    </main>

</body>

</html>
