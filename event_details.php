
<?php

session_start();

require_once "config/database.php";

// Generate CSRF token
if (
    !isset($_SESSION['csrf_token']) ||
    !is_string($_SESSION['csrf_token']) ||
    $_SESSION['csrf_token'] === ''
) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Validate Event ID
if (
    !isset($_GET['id']) ||
    !is_string($_GET['id']) ||
    !ctype_digit($_GET['id']) ||
    (int)$_GET['id'] <= 0
) {
    http_response_code(400);
    die("Invalid Event ID.");
}

$id = (int)$_GET['id'];

// Get Event Details
$sql = "SELECT id, title, description, event_date,
               event_time, location
        FROM events
        WHERE id = ?";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    error_log("Event details prepare failed: " . mysqli_error($conn));
    http_response_code(500);
    die("Unable to load event details.");
}

mysqli_stmt_bind_param($stmt, "i", $id);

if (!mysqli_stmt_execute($stmt)) {
    error_log("Event details query failed: " . mysqli_stmt_error($stmt));
    mysqli_stmt_close($stmt);
    http_response_code(500);
    die("Unable to load event details.");
}

$result = mysqli_stmt_get_result($stmt);

if (!$result) {
    mysqli_stmt_close($stmt);
    http_response_code(500);
    die("Unable to load event details.");
}

if (mysqli_num_rows($result) === 0) {
    mysqli_stmt_close($stmt);
    http_response_code(404);
    die("Event not found.");
}

$event = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

// Format event date and time
$formattedDate = date(
    "l, d F Y",
    strtotime($event['event_date'])
);

$formattedTime = date(
    "h:i A",
    strtotime($event['event_time'])
);

// Escape output
function eventEscape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?php echo eventEscape($event['title']); ?> | Evently</title>

    <link rel="stylesheet" href="assets/style.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>

        /* =====================================
           EVENTLY PREMIUM EVENT DETAILS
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
                radial-gradient(ellipse at 15% 5%, rgba(137, 91, 255, 0.19), transparent 35%),
                radial-gradient(ellipse at 90% 75%, rgba(160, 94, 255, 0.12), transparent 35%),
                #100d19 !important;
            color: #f8f4ff !important;
            font-family: 'DM Sans', sans-serif !important;
        }

        /* Navigation */

        .event-page {
            width: min(1160px, calc(100% - 48px));
            margin: auto;
            padding: 35px 0 70px;
        }

        .event-navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 75px;
        }

        .event-logo {
            color: #ffffff;
            text-decoration: none;
            font-family: 'Manrope', sans-serif;
            font-size: 27px;
            font-weight: 800;
            letter-spacing: -1.5px;
        }

        .event-logo span {
            color: #ad8aff;
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 12px 19px;
            color: #e9ddff;
            background: rgba(255,255,255,0.045);
            border: 1px solid rgba(190, 166, 255, 0.2);
            border-radius: 30px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 700;
            transition: 0.3s;
        }

        .back-link:hover {
            background: rgba(167, 122, 255, 0.15);
            border-color: #a77aff;
            transform: translateY(-2px);
        }

        /* Hero */

        .event-hero {
            position: relative;
            overflow: hidden;
            padding: 65px 60px;
            min-height: 350px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            border: 1px solid rgba(190, 166, 255, 0.18);
            border-radius: 30px;
            background:
                radial-gradient(circle at 85% 20%, rgba(168, 121, 255, 0.30), transparent 32%),
                radial-gradient(circle at 15% 100%, rgba(110, 73, 190, 0.24), transparent 35%),
                linear-gradient(125deg, #302344, #191326 70%);
            box-shadow: 0 25px 70px rgba(0,0,0,0.22);
            animation: heroAppear 0.7s ease both;
        }

        .event-hero::before {
            content: "✦";
            position: absolute;
            right: 8%;
            top: 50%;
            transform: translateY(-50%);
            font-size: 190px;
            line-height: 1;
            color: rgba(210, 185, 255, 0.08);
            pointer-events: none;
        }

        .hero-label {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            color: #c3a5ff;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 3px;
            text-transform: uppercase;
            margin-bottom: 23px;
        }

        .hero-label::before {
            content: "";
            width: 25px;
            height: 1px;
            background: #b58aff;
        }

        .event-hero h1 {
            position: relative;
            z-index: 1;
            max-width: 800px;
            margin: 0;
            color: #ffffff;
            font-family: 'Manrope', sans-serif;
            font-size: clamp(38px, 6vw, 68px);
            font-weight: 800;
            line-height: 1.12;
            letter-spacing: -3px;
            overflow-wrap: anywhere;
        }

        .hero-bottom {
            position: relative;
            z-index: 1;
            display: flex;
            align-items: center;
            gap: 12px;
            margin-top: 30px;
            color: #c2b5d8;
            font-size: 13px;
        }

        .hero-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: #b58aff;
            box-shadow: 0 0 12px #b58aff;
        }

        /* Main content */

        .event-content {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 350px;
            gap: 28px;
            align-items: start;
            margin-top: 35px;
        }

        /* Details */

        .details-column {
            min-width: 0;
        }

        .section-eyebrow {
            color: #ae8aff;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 2.5px;
            text-transform: uppercase;
            margin-bottom: 14px;
        }

        .description-section {
            padding: 35px;
            border: 1px solid rgba(190, 166, 255, 0.14);
            border-radius: 22px;
            background: linear-gradient(145deg, rgba(43, 33, 62, 0.85), rgba(25, 20, 37, 0.92));
        }

        .description-section h2 {
            margin: 0 0 20px;
            color: #ffffff;
            font-family: 'Manrope', sans-serif;
            font-size: 29px;
            font-weight: 800;
            letter-spacing: -1px;
        }

        .event-description {
            margin: 0;
            color: #b8aec8;
            font-size: 14px;
            line-height: 2;
            overflow-wrap: anywhere;
        }

        /* Event facts */

        .facts-section {
            margin-top: 27px;
        }

        .facts-heading {
            margin: 0 0 18px;
            color: #ffffff;
            font-family: 'Manrope', sans-serif;
            font-size: 21px;
            font-weight: 800;
        }

        .event-facts {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px;
        }

        .fact-card {
            display: flex;
            align-items: flex-start;
            gap: 15px;
            min-width: 0;
            padding: 22px 19px;
            border: 1px solid rgba(190, 166, 255, 0.13);
            border-radius: 17px;
            background: rgba(39, 30, 56, 0.66);
            transition: 0.3s;
        }

        .fact-card:hover {
            transform: translateY(-4px);
            border-color: rgba(176, 137, 255, 0.42);
        }

        .fact-icon {
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 43px;
            height: 43px;
            border-radius: 13px;
            color: #c8aaff;
            background: rgba(167, 122, 255, 0.13);
            font-size: 20px;
        }

        .fact-label {
            display: block;
            margin-bottom: 7px;
            color: #958aa7;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 1.3px;
            text-transform: uppercase;
        }

        .fact-value {
            display: block;
            color: #f0eaff;
            font-size: 13px;
            font-weight: 700;
            line-height: 1.65;
            overflow-wrap: anywhere;
        }

        /* Booking panel */

        .booking-panel {
            position: sticky;
            top: 25px;
            overflow: hidden;
            border: 1px solid rgba(190, 166, 255, 0.2);
            border-radius: 23px;
            background: linear-gradient(155deg, #302441, #1b1528 75%);
            box-shadow: 0 20px 55px rgba(0,0,0,0.22);
        }

        .booking-panel-top {
            padding: 29px 27px 25px;
            border-bottom: 1px solid rgba(190, 166, 255, 0.13);
        }

        .booking-kicker {
            color: #b99aff;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 2.2px;
            text-transform: uppercase;
        }

        .booking-panel h2 {
            margin: 13px 0 9px;
            color: #ffffff;
            font-family: 'Manrope', sans-serif;
            font-size: 27px;
            font-weight: 800;
            letter-spacing: -1px;
        }

        .booking-panel-top p {
            margin: 0;
            color: #aa9fba;
            font-size: 13px;
            line-height: 1.8;
        }

        .booking-panel-body {
            padding: 25px 27px 29px;
        }

        .booking-benefit {
            display: flex;
            align-items: center;
            gap: 11px;
            margin-bottom: 16px;
            color: #d8cde9;
            font-size: 12px;
            font-weight: 600;
        }

        .benefit-check {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 21px;
            height: 21px;
            flex-shrink: 0;
            border-radius: 50%;
            background: rgba(93, 219, 168, 0.13);
            color: #68e2b2;
            font-size: 12px;
        }

        /* Form conflict protection */

        .booking-panel form {
            display: block !important;
            width: 100% !important;
            max-width: none !important;
            padding: 0 !important;
            margin: 25px 0 0 !important;
            background: transparent !important;
            border: none !important;
            border-radius: 0 !important;
            box-shadow: none !important;
        }

        .booking-button {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            width: 100%;
            min-height: 54px;
            padding: 14px 18px;
            border: none;
            border-radius: 13px;
            background: linear-gradient(110deg, #b18aff, #8053ed);
            color: #ffffff;
            font-family: 'DM Sans', sans-serif;
            font-size: 14px;
            font-weight: 800;
            cursor: pointer;
            box-shadow: 0 9px 25px rgba(133, 84, 239, 0.26);
            transition: 0.3s ease;
        }

        .booking-button:hover {
            transform: translateY(-3px);
            background: linear-gradient(110deg, #c09fff, #956dff);
            box-shadow: 0 14px 32px rgba(133, 84, 239, 0.4);
        }

        .login-button {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            min-height: 54px;
            margin-top: 24px;
            border-radius: 13px;
            background: linear-gradient(110deg, #b18aff, #8053ed);
            color: #ffffff !important;
            text-decoration: none !important;
            font-size: 14px;
            font-weight: 800;
            transition: 0.3s;
        }

        .login-button:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 30px rgba(133, 84, 239, 0.35);
        }

        .admin-message {
            margin-top: 23px;
            padding: 15px;
            border-radius: 12px;
            background: rgba(244, 190, 95, 0.08);
            border: 1px solid rgba(244, 190, 95, 0.18);
            color: #e9c887;
            font-size: 12px;
            line-height: 1.7;
        }

        .booking-footnote {
            margin-top: 17px;
            color: #897e9b;
            font-size: 10px;
            line-height: 1.7;
            text-align: center;
        }

        /* Footer */

        .event-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-top: 60px;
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

        @keyframes heroAppear {
            from {
                opacity: 0;
                transform: translateY(18px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Responsive */

        @media (max-width: 900px) {

            .event-content {
                grid-template-columns: 1fr;
            }

            .booking-panel {
                position: relative;
                top: auto;
            }

        }

        @media (max-width: 600px) {

            .event-page {
                width: calc(100% - 30px);
                padding-top: 25px;
            }

            .event-navbar {
                margin-bottom: 45px;
            }

            .event-logo {
                font-size: 23px;
            }

            .back-link {
                padding: 10px 13px;
                font-size: 11px;
            }

            .event-hero {
                min-height: 290px;
                padding: 35px 24px;
                border-radius: 22px;
            }

            .event-hero h1 {
                letter-spacing: -2px;
            }

            .event-hero::before {
                right: 2%;
                font-size: 115px;
            }

            .description-section {
                padding: 25px 21px;
            }

            .description-section h2 {
                font-size: 24px;
            }

            .event-facts {
                grid-template-columns: 1fr;
            }

            .booking-panel-top,
            .booking-panel-body {
                padding-left: 22px;
                padding-right: 22px;
            }

            .event-footer {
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
            }

        }

    </style>

</head>

<body>

<div class="event-page">

    <!-- Navigation -->

    <nav class="event-navbar">

        <a href="index.php" class="event-logo">
            event<span>ly.</span>
        </a>

        <a href="index.php" class="back-link">
            <span>←</span>
            Explore Events
        </a>

    </nav>


    <!-- Event Hero -->

    <header class="event-hero">

        <div class="hero-label">
            THE EVENT EXPERIENCE
        </div>

        <h1>
            <?php echo eventEscape($event['title']); ?>
        </h1>

        <div class="hero-bottom">

            <span class="hero-dot"></span>

            <span>
                Discover something worth remembering.
            </span>

        </div>

    </header>


    <!-- Main Content -->

    <main class="event-content">


        <!-- Left Column -->

        <div class="details-column">


            <!-- Description -->

            <section class="description-section">

                <div class="section-eyebrow">
                    GET TO KNOW THE EVENT
                </div>

                <h2>
                    An experience to remember.
                </h2>

                <p class="event-description">
                    <?php
                    echo nl2br(
                        eventEscape($event['description'])
                    );
                    ?>
                </p>

            </section>


            <!-- Event Information -->

            <section class="facts-section">

                <h2 class="facts-heading">
                    Event Information
                </h2>

                <div class="event-facts">


                    <div class="fact-card">

                        <div class="fact-icon">
                            ◷
                        </div>

                        <div>

                            <span class="fact-label">
                                Event Date
                            </span>

                            <span class="fact-value">
                                <?php echo eventEscape($formattedDate); ?>
                            </span>

                        </div>

                    </div>


                    <div class="fact-card">

                        <div class="fact-icon">
                            ◷
                        </div>

                        <div>

                            <span class="fact-label">
                                Starting Time
                            </span>

                            <span class="fact-value">
                                <?php echo eventEscape($formattedTime); ?>
                            </span>

                        </div>

                    </div>


                    <div class="fact-card">

                        <div class="fact-icon">
                            ◎
                        </div>

                        <div>

                            <span class="fact-label">
                                Event Location
                            </span>

                            <span class="fact-value">
                                <?php echo eventEscape($event['location']); ?>
                            </span>

                        </div>

                    </div>


                    <div class="fact-card">

                        <div class="fact-icon">
                            ✦
                        </div>

                        <div>

                            <span class="fact-label">
                                Experience
                            </span>

                            <span class="fact-value">
                                A memorable event awaits.
                            </span>

                        </div>

                    </div>


                </div>

            </section>

        </div>


        <!-- Booking Panel -->

        <aside class="booking-panel">

            <div class="booking-panel-top">

                <div class="booking-kicker">
                    YOUR NEXT EXPERIENCE
                </div>

                <h2>
                    Be part of it.
                </h2>

                <p>
                    Make your reservation and get ready
                    for an experience worth remembering.
                </p>

            </div>


            <div class="booking-panel-body">


                <div class="booking-benefit">

                    <span class="benefit-check">✓</span>

                    Easy event reservation

                </div>


                <div class="booking-benefit">

                    <span class="benefit-check">✓</span>

                    Booking status tracking

                </div>


                <div class="booking-benefit">

                    <span class="benefit-check">✓</span>

                    Digital ticket after approval

                </div>


                <?php if (
                    isset($_SESSION['user_id'], $_SESSION['user_role']) &&
                    $_SESSION['user_role'] === 'user'
                ) { ?>


                    <form action="user/book_event.php" method="POST">

                        <input
                            type="hidden"
                            name="event_id"
                            value="<?php echo (int)$event['id']; ?>"
                        >

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?php
                            echo eventEscape($_SESSION['csrf_token']);
                            ?>"
                        >

                        <button
                            type="submit"
                            name="book"
                            class="booking-button"
                        >
                            Book This Event
                            <span>→</span>
                        </button>

                    </form>


                <?php } elseif (!isset($_SESSION['user_id'])) { ?>


                    <a href="login.php" class="login-button">
                        Login to Book
                        <span style="margin-left: 9px;">→</span>
                    </a>

                    <p class="booking-footnote">
                        Please log in to your Evently account
                        before booking this event.
                    </p>


                <?php } else { ?>


                    <div class="admin-message">
                        Admin accounts cannot book events.
                        Please use a regular user account.
                    </div>


                <?php } ?>


                <p class="booking-footnote">
                    Your booking will be processed securely.
                </p>

            </div>

        </aside>


    </main>


    <!-- Footer -->

    <footer class="event-footer">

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
