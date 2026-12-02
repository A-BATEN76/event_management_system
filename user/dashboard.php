
<?php

session_start();

require_once "../config/database.php";

// Check User Authentication
if (
    !isset($_SESSION['user_id'], $_SESSION['user_role']) ||
    $_SESSION['user_role'] !== 'user'
) {
    header("Location: ../login.php");
    exit();
}

$user_name = $_SESSION['user_name'] ?? 'User';

$booking_message = "";

if (isset($_SESSION['booking_message'])) {
    $booking_message = $_SESSION['booking_message'];
    unset($_SESSION['booking_message']);
}

// Get upcoming events
$events = [];

$sql = "SELECT id, title, description, event_date, event_time,
               location, image, registration_deadline
        FROM events
        WHERE event_date >= CURDATE()
        ORDER BY event_date ASC, event_time ASC
        LIMIT 3";

$result = mysqli_query($conn, $sql);

if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $events[] = $row;
    }

    mysqli_free_result($result);
}

// Escape output
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Event image path
function eventImagePath($image) {

    if (empty($image)) {
        return '';
    }

    if (preg_match('/^https?:\/\//i', $image)) {
        return $image;
    }

    return '../' . ltrim($image, '/');
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>User Dashboard | Evently</title>

    <link rel="stylesheet" href="../assets/style.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">

    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            font-family: 'DM Sans', sans-serif;
            color: #fff;
            background:
                radial-gradient(ellipse at 8% 12%, rgba(112, 24, 195, .38), transparent 35%),
                radial-gradient(ellipse at 92% 75%, rgba(130, 24, 210, .32), transparent 35%),
                linear-gradient(120deg, #100622, #16072e 55%, #0c0620);
            overflow-x: hidden;
        }

        a {
            text-decoration: none;
            color: inherit;
        }

        /* NAVBAR */

        .navbar {
            width: 100%;
            min-height: 84px;
            padding: 0 4%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid rgba(190, 105, 255, .25);
            background: rgba(15, 5, 35, .82);
            backdrop-filter: blur(18px);
            position: relative;
            z-index: 10;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .brand img {
            width: 43px;
            height: 52px;
            object-fit: contain;
        }

        .brand span {
            font-family: 'Playfair Display', serif;
            font-size: 30px;
            font-weight: 700;
            letter-spacing: -.8px;
        }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 18px;
        }

        .nav-links a {
            display: flex;
            align-items: center;
            gap: 9px;
            padding: 13px 19px;
            border-radius: 14px;
            color: #eee2ff;
            font-size: 14px;
            font-weight: 600;
            transition: .3s ease;
        }

        .nav-links a:hover,
        .nav-links a.active {
            background: linear-gradient(110deg, #7415d8, #a52bea);
            box-shadow: 0 5px 22px rgba(150, 35, 240, .3);
            color: white;
        }

        .nav-icon {
            font-size: 19px;
        }

        .profile {
            display: flex;
            align-items: center;
            gap: 12px;
            color: #eee2ff;
            font-size: 14px;
            font-weight: 600;
        }

        .profile-icon {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            display: grid;
            place-items: center;
            background: linear-gradient(135deg, #d49aff, #8a36e8);
            color: #210b3d;
            font-size: 21px;
        }

        /* MAIN */

        .main-container {
            width: 94%;
            max-width: 1600px;
            margin: auto;
            padding: 42px 0 30px;
        }

        /* HERO */

        .hero {
            min-height: 355px;
            display: grid;
            grid-template-columns: .9fr 1.1fr;
            gap: 35px;
            align-items: center;
            margin-bottom: 34px;
        }

        .hero-content {
            padding: 15px 0 15px 35px;
        }

        .welcome-label {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 11px 17px;
            margin-bottom: 15px;
            border: 1px solid rgba(210, 150, 255, .25);
            border-radius: 30px;
            background: rgba(180, 105, 255, .16);
            color: #f0d9ff;
            font-size: 14px;
        }

        .hero h1 {
            font-family: 'Playfair Display', serif;
            font-size: clamp(42px, 5vw, 65px);
            line-height: 1.12;
            font-weight: 700;
            margin-bottom: 18px;
        }

        .hero h1 span {
            display: block;
            font-size: clamp(62px, 7vw, 88px);
            background: linear-gradient(100deg, #e3a5ff, #9b36ff, #e34cff);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .hero-description {
            max-width: 460px;
            color: #d7c8ed;
            font-size: 16px;
            line-height: 1.75;
            margin-bottom: 23px;
        }

        .explore-btn {
            display: inline-flex;
            align-items: center;
            gap: 20px;
            padding: 13px 17px 13px 24px;
            border-radius: 35px;
            background: linear-gradient(100deg, #791ce5, #bd36ed);
            color: white;
            font-weight: 700;
            box-shadow: 0 8px 25px rgba(155, 40, 230, .3);
            transition: .3s;
        }

        .explore-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 30px rgba(177, 50, 255, .45);
        }

        .explore-arrow {
            width: 29px;
            height: 29px;
            display: grid;
            place-items: center;
            border-radius: 50%;
            background: white;
            color: #8e20db;
            font-size: 19px;
        }

        /* HERO VISUAL */

        .hero-visual {
            min-height: 345px;
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(190, 92, 255, .65);
            border-radius: 25px;
            background:
                linear-gradient(90deg, rgba(20, 4, 42, .2), rgba(20, 4, 42, .05)),
                radial-gradient(circle at 50% 45%, #a52bea, #34105e 55%, #150629);
            box-shadow: 0 15px 45px rgba(0, 0, 0, .3);
        }

        .hero-visual img {
            width: 100%;
            height: 100%;
            min-height: 345px;
            position: absolute;
            inset: 0;
            object-fit: cover;
        }

        .hero-visual::after {
            content: "";
            position: absolute;
            inset: 0;
            background: linear-gradient(90deg, rgba(16, 4, 35, .05), rgba(16, 4, 35, .25));
            pointer-events: none;
        }

        .hero-visual-text {
            position: absolute;
            top: 30px;
            right: 35px;
            z-index: 2;
            font-family: 'Playfair Display', serif;
            font-size: clamp(24px, 3vw, 39px);
            font-style: italic;
            text-align: right;
            text-shadow: 0 3px 15px rgba(0, 0, 0, .5);
        }

        .hero-visual-text span {
            display: block;
        }

        /* CONTENT GRID */

        .content-grid {
            display: grid;
            grid-template-columns: minmax(0, 3fr) minmax(260px, .95fr);
            gap: 30px;
            align-items: stretch;
        }

        .events-panel,
        .quick-panel {
            border: 1px solid rgba(176, 87, 255, .3);
            border-radius: 23px;
            background: rgba(19, 7, 43, .75);
            box-shadow: 0 12px 35px rgba(0, 0, 0, .18);
        }

        .events-panel {
            padding: 18px;
        }

        .section-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 20px;
        }

        .section-heading h2,
        .quick-heading h2 {
            font-family: 'Playfair Display', serif;
            font-size: 27px;
            font-weight: 700;
        }

        .section-heading h2 {
            border-left: 5px solid #c04aff;
            padding-left: 16px;
        }

        .view-all {
            color: #d35aff;
            font-weight: 600;
            font-size: 14px;
            transition: .3s;
        }

        .view-all:hover {
            color: white;
        }

        /* EVENT CARDS */

        .event-list {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 20px;
        }

        .event-card {
            min-width: 0;
            overflow: hidden;
            border: 1px solid rgba(167, 74, 255, .45);
            border-radius: 19px;
            background: linear-gradient(150deg, #29104d, #120725);
            transition: .3s ease;
        }

        .event-card:hover {
            transform: translateY(-5px);
            border-color: #ce6aff;
            box-shadow: 0 12px 28px rgba(134, 34, 220, .2);
        }

        .event-image {
            height: 125px;
            position: relative;
            overflow: hidden;
            background:
                radial-gradient(circle at 50% 20%, #b347f6, transparent 45%),
                linear-gradient(135deg, #53118d, #17072d);
        }

        .event-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .event-date {
            position: absolute;
            top: 12px;
            left: 12px;
            min-width: 49px;
            padding: 7px 8px;
            border-radius: 12px;
            background: rgba(20, 5, 43, .88);
            border: 1px solid rgba(207, 130, 255, .5);
            text-align: center;
            line-height: 1.2;
        }

        .event-date strong {
            display: block;
            font-size: 18px;
        }

        .event-date small {
            font-size: 11px;
            color: #e5c5ff;
        }

        .event-info {
            padding: 13px;
        }

        .event-info h3 {
            font-family: 'Playfair Display', serif;
            font-size: 18px;
            margin-bottom: 12px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .event-meta {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 8px;
            color: #d4c3eb;
            font-size: 12px;
            overflow-wrap: anywhere;
        }

        .event-meta span:first-child {
            color: #d14cff;
            font-size: 15px;
        }

        .event-bottom {
            display: flex;
            justify-content: flex-end;
            margin-top: 13px;
        }

        .details-btn {
            padding: 9px 13px;
            border: 1px solid #c23cff;
            border-radius: 25px;
            color: white;
            font-size: 12px;
            font-weight: 600;
            transition: .3s;
        }

        .details-btn:hover {
            background: #8e24d9;
        }

        .empty-events {
            grid-column: 1 / -1;
            padding: 45px 20px;
            text-align: center;
            color: #d5c3ec;
            line-height: 1.8;
        }

        /* QUICK ACTIONS */

        .quick-panel {
            padding: 24px;
        }

        .quick-heading {
            display: flex;
            align-items: center;
            gap: 13px;
            margin-bottom: 25px;
        }

        .quick-heading span {
            font-size: 30px;
        }

        .quick-heading h2 {
            font-size: 24px;
        }

        .quick-links {
            display: flex;
            flex-direction: column;
            gap: 13px;
        }

        .quick-links a {
            min-height: 60px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 12px 17px;
            border-radius: 35px;
            background: rgba(124, 40, 180, .25);
            color: #f6eaff;
            font-size: 13px;
            font-weight: 600;
            transition: .3s;
        }

        .quick-links a:hover {
            background: linear-gradient(100deg, #6e1ac3, #a52bdb);
            transform: translateX(4px);
        }

        .quick-left {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .quick-icon {
            font-size: 20px;
            color: #e5a5ff;
        }

        .quick-arrow {
            color: #e6a5ff;
            font-size: 19px;
        }

        /* BOOKING MESSAGE */

        .booking-alert {
            padding: 14px 18px;
            margin-bottom: 25px;
            border: 1px solid rgba(160, 255, 200, .35);
            border-radius: 13px;
            background: rgba(40, 160, 100, .15);
            color: #baffd4;
        }

        /* FOOTER */

        .footer {
            display: flex;
            align-items: center;
            gap: 17px;
            margin-top: 48px;
            padding: 0 20px 10px;
            color: #e5b5ff;
            font-family: 'Playfair Display', serif;
            font-style: italic;
            font-size: 16px;
        }

        .footer-line {
            flex: 1;
            height: 1px;
            background: linear-gradient(90deg, #9d35d7, transparent);
        }

        /* RESPONSIVE */

        @media (max-width: 1050px) {

            .hero {
                grid-template-columns: 1fr 1fr;
                gap: 20px;
            }

            .hero-content {
                padding-left: 10px;
            }

            .content-grid {
                grid-template-columns: 1fr;
            }

            .quick-links {
                display: grid;
                grid-template-columns: repeat(3, 1fr);
            }

        }

        @media (max-width: 760px) {

            .navbar {
                padding: 13px 4%;
                flex-wrap: wrap;
                gap: 15px;
            }

            .brand span {
                font-size: 25px;
            }

            .nav-links {
                order: 3;
                width: 100%;
                justify-content: center;
                gap: 5px;
            }

            .nav-links a {
                padding: 10px;
                font-size: 12px;
            }

            .profile {
                font-size: 12px;
            }

            .profile-icon {
                width: 34px;
                height: 34px;
            }

            .main-container {
                padding-top: 25px;
            }

            .hero {
                grid-template-columns: 1fr;
            }

            .hero-content {
                padding: 10px;
            }

            .hero-visual,
            .hero-visual img {
                min-height: 250px;
            }

            .event-list {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

        }

        @media (max-width: 520px) {

            .nav-links a {
                gap: 5px;
                padding: 9px 7px;
                font-size: 11px;
            }

            .nav-icon {
                font-size: 15px;
            }

            .profile {
                gap: 6px;
            }

            .hero h1 {
                font-size: 42px;
            }

            .hero h1 span {
                font-size: 65px;
            }

            .section-heading h2 {
                font-size: 21px;
            }

            .section-heading {
                align-items: flex-start;
            }

            .event-list {
                grid-template-columns: 1fr;
            }

            .event-image {
                height: 165px;
            }

            .quick-links {
                grid-template-columns: 1fr;
            }

            .quick-panel {
                padding: 19px;
            }

            .footer {
                font-size: 13px;
                padding: 0;
            }

        }

    </style>

</head>

<body>

    <!-- NAVBAR -->

    <header class="navbar">

        <a href="../index.php" class="brand">

            <img
                src="../assets/evently_logo.png"
                alt="Evently Logo"
            >

            <span>Evently</span>

        </a>


        <nav class="nav-links">

            <a href="dashboard.php" class="active">
                <span class="nav-icon">⌂</span>
                Dashboard
            </a>

            <a href="my_bookings.php">
                <span class="nav-icon">▦</span>
                My Bookings
            </a>

            <a href="../logout.php">
                <span class="nav-icon">⇥</span>
                Logout
            </a>

        </nav>


        <div class="profile">

            <div class="profile-icon">●</div>

            <span>Hello, <?php echo e($user_name); ?>!</span>

        </div>

    </header>


    <main class="main-container">

        <?php if ($booking_message !== ""): ?>

            <div class="booking-alert">
                <?php echo e($booking_message); ?>
            </div>

        <?php endif; ?>


        <!-- HERO SECTION -->

        <section class="hero">

            <div class="hero-content">

                <div class="welcome-label">
                    ✦ &nbsp; Welcome to Evently
                </div>

                <h1>
                    Welcome back,
                    <span><?php echo e($user_name); ?>!</span>
                </h1>

                <p class="hero-description">
                    Discover amazing events, manage your bookings,
                    and make unforgettable memories.
                </p>

                <a href="../index.php" class="explore-btn">

                    Explore Events

                    <span class="explore-arrow">➜</span>

                </a>

            </div>


            <div class="hero-visual">

                <?php
                $hero_image = '';

                if (!empty($events) && !empty($events[0]['image'])) {
                    $hero_image = eventImagePath($events[0]['image']);
                }
                ?>

                <?php if ($hero_image !== ''): ?>

                    <img
                        src="<?php echo e($hero_image); ?>"
                        alt="Featured Event"
                    >

                <?php endif; ?>

                <div class="hero-visual-text">
                    Make Every
                    <span>Moment Special</span>
                </div>

            </div>

        </section>


        <!-- EVENTS AND QUICK ACTIONS -->

        <section class="content-grid">


            <!-- UPCOMING EVENTS -->

            <div class="events-panel">

                <div class="section-heading">

                    <h2>Upcoming Events</h2>

                    <a href="../index.php" class="view-all">
                        View All Events →
                    </a>

                </div>


                <div class="event-list">

                    <?php if (!empty($events)): ?>

                        <?php foreach ($events as $event): ?>

                            <article class="event-card">

                                <div class="event-image">

                                    <?php if (!empty($event['image'])): ?>

                                        <img
                                            src="<?php echo e(eventImagePath($event['image'])); ?>"
                                            alt="<?php echo e($event['title']); ?>"
                                        >

                                    <?php endif; ?>


                                    <div class="event-date">

                                        <small>
                                            <?php
                                            echo e(
                                                date(
                                                    'M',
                                                    strtotime($event['event_date'])
                                                )
                                            );
                                            ?>
                                        </small>

                                        <strong>
                                            <?php
                                            echo e(
                                                date(
                                                    'd',
                                                    strtotime($event['event_date'])
                                                )
                                            );
                                            ?>
                                        </strong>

                                    </div>

                                </div>


                                <div class="event-info">

                                    <h3>
                                        <?php echo e($event['title']); ?>
                                    </h3>


                                    <div class="event-meta">

                                        <span>⌖</span>

                                        <?php echo e($event['location']); ?>

                                    </div>


                                    <div class="event-meta">

                                        <span>◷</span>

                                        <?php
                                        echo e(
                                            date(
                                                'h:i A',
                                                strtotime($event['event_time'])
                                            )
                                        );
                                        ?>

                                    </div>
                                    <div class="event-meta">

    <span>⏳</span>

    <?php if (!empty($event['registration_deadline'])): ?>

        <?php
        $deadline = strtotime($event['registration_deadline']);
        ?>

        <?php if ($deadline > time()): ?>

            <span style="color: #baffd4;">
                Registration Deadline:
                <?php echo e(date('d M Y, h:i A', $deadline)); ?>
            </span>

        <?php else: ?>

            <span style="color: #ff8b9d;">
                Registration Closed
            </span>

        <?php endif; ?>

    <?php else: ?>

        <span style="color: #e5c5ff;">
            No Registration Deadline
        </span>

    <?php endif; ?>

</div>


                                    <div class="event-bottom">

                                        <a
                                            href="../event_details.php?id=<?php echo (int)$event['id']; ?>"
                                            class="details-btn"
                                        >
                                            View Details →
                                        </a>

                                    </div>

                                </div>

                            </article>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <div class="empty-events">

                            <h3>No Upcoming Events Yet</h3>

                            <p>
                                New experiences are on their way.
                                Check back soon!
                            </p>

                        </div>

                    <?php endif; ?>

                </div>

            </div>


            <!-- QUICK ACTIONS -->

            <aside class="quick-panel">

                <div class="quick-heading">

                    <span>⚡</span>

                    <h2>Quick Actions</h2>

                </div>


                <div class="quick-links">

                    <a href="../index.php">

                        <span class="quick-left">
                            <span class="quick-icon">▦</span>
                            Browse Events
                        </span>

                        <span class="quick-arrow">→</span>

                    </a>


                    <a href="my_bookings.php">

                        <span class="quick-left">
                            <span class="quick-icon">▣</span>
                            View My Bookings
                        </span>

                        <span class="quick-arrow">→</span>

                    </a>


                    <a href="../index.php">

                        <span class="quick-left">
                            <span class="quick-icon">⌂</span>
                            Visit Homepage
                        </span>

                        <span class="quick-arrow">→</span>

                    </a>

                </div>

            </aside>

        </section>


        <!-- FOOTER -->

        <footer class="footer">

            <span>♥ &nbsp; A little something for everyone</span>

            <span>✦</span>

            <div class="footer-line"></div>

        </footer>

    </main>

</body>

</html>
