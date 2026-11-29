
<?php

session_start();

require_once "config/database.php";

// Fetch upcoming events only
$sql = "SELECT id, title, description, event_date
        FROM events
        WHERE event_date >= CURDATE()
        ORDER BY event_date ASC";

$result = mysqli_query($conn, $sql);

if (!$result) {
    error_log("Index events query failed: " . mysqli_error($conn));
    http_response_code(500);
    die("Unable to load events. Please try again later.");
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Event Management System</title>

    <link rel="stylesheet" href="assets/style.css">

    <style>

        /* Navigation Bar */

        .navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: white;
            padding: 18px 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 5px 20px rgba(76, 29, 149, 0.10);
        }

        .navbar .logo {
            color: #6d28d9;
            font-size: 23px;
            font-weight: 800;
        }

        .navbar .nav-links {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .navbar .nav-links a {
            padding: 10px 20px;
            border-radius: 8px;
            color: #6d28d9;
            transition: 0.3s;
        }

        .navbar .nav-links a:hover {
            background: #f3e8ff;
        }

        .navbar .nav-links .register-btn {
            background: linear-gradient(135deg, #6d28d9, #9333ea);
            color: white;
        }

        .navbar .nav-links .register-btn:hover {
            background: #4c1d95;
            color: white;
        }

        /* Welcome Banner */

        .welcome-section {
            min-height: 380px;
            display: flex;
            justify-content: center;
            align-items: center;
            text-align: center;
            background: linear-gradient(135deg, #4c1d95, #7c3aed, #c084fc);
            border-radius: 25px;
            padding: 40px 20px;
            margin-bottom: 45px;
            box-shadow: 0 15px 35px rgba(109, 40, 217, 0.25);
        }

        .welcome-content h1 {
            color: white;
            font-size: 45px;
            font-weight: 800;
            animation: slideUp 1.2s ease, glow 2s infinite alternate;
        }

        .welcome-content p {
            color: #f3e8ff;
            font-size: 18px;
            margin-top: 18px;
            animation: fadeIn 2s ease;
        }

        .hero-button {
            display: inline-block;
            margin-top: 28px;
            background: white;
            color: #6d28d9;
            padding: 14px 30px;
            border-radius: 10px;
            font-weight: 700;
            transition: 0.3s;
        }

        .hero-button:hover {
            background: #ede9fe;
            transform: translateY(-4px);
        }

        /* Animations */

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(45px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
            }

            to {
                opacity: 1;
            }
        }

        @keyframes glow {
            from {
                text-shadow: 0 0 5px white;
            }

            to {
                text-shadow: 0 0 20px #e9d5ff, 0 0 35px #c084fc;
            }
        }

        /* Upcoming Events Heading */

        .events-heading {
            text-align: center;
            margin-top: 35px;
            margin-bottom: 40px;
        }

        .events-heading h2 {
            font-size: 32px;
            color: #1e1b4b;
        }

        .events-heading p {
            font-size: 18px;
            font-weight: 500;
            color: #7c3aed;
            margin-top: 12px;
            letter-spacing: 0.3px;
        }

        /* Premium Event Cards */

        .events-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 360px));
            justify-content: center;
            gap: 30px;
            padding: 0 10px 35px;
        }

        .event-card {
            position: relative;
            background: linear-gradient(145deg, #ffffff, #fcfaff);
            padding: 30px;
            border-radius: 22px;
            border: 1px solid #eee7ff;
            border-top: 5px solid #9333ea;
            box-shadow: 0 10px 30px rgba(76, 29, 149, 0.09);
            transition: all 0.35s ease;
            overflow: hidden;
        }

        .event-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(109, 40, 217, 0.17);
            border-color: #d8b4fe;
        }

        .card-icon {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }

        .card-icon span:first-child {
            font-size: 30px;
            background: #f3e8ff;
            width: 55px;
            height: 55px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 15px;
        }

        .event-label {
            background: linear-gradient(135deg, #f3e8ff, #e9d5ff);
            color: #7e22ce;
            padding: 8px 13px;
            border-radius: 30px;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 0.8px;
        }

        .event-card h3 {
            color: #4c1d95;
            font-size: 23px;
            margin-bottom: 13px;
        }

        .event-card p {
            color: #64748b;
            font-size: 15px;
            line-height: 1.8;
        }

        .event-date {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            background: #f3e8ff;
            color: #6d28d9;
            padding: 10px 16px;
            border-radius: 30px;
            font-size: 13px;
            font-weight: 700;
            margin-top: 18px;
        }

        .details-button {
            display: inline-block;
            margin-top: 22px;
            background: linear-gradient(135deg, #6d28d9, #9333ea);
            color: white;
            padding: 13px 23px;
            border-radius: 11px;
            font-weight: 700;
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(109, 40, 217, 0.18);
        }

        .details-button:hover {
            background: linear-gradient(135deg, #4c1d95, #7e22ce);
            color: white;
            transform: translateY(-3px);
            box-shadow: 0 9px 20px rgba(109, 40, 217, 0.28);
        }

        /* Mobile Responsive */

        @media (max-width: 600px) {

            body {
                padding: 15px;
            }

            .navbar {
                flex-direction: column;
                gap: 15px;
                padding: 18px;
            }

            .navbar .logo {
                font-size: 20px;
            }

            .navbar .nav-links {
                gap: 5px;
            }

            .navbar .nav-links a {
                padding: 9px 12px;
            }

            .welcome-section {
                min-height: 300px;
            }

            .welcome-content h1 {
                font-size: 29px;
            }

            .welcome-content p {
                font-size: 15px;
                line-height: 1.8;
            }

            .events-heading h2 {
                font-size: 25px;
            }

            .events-heading p {
                font-size: 15px;
                line-height: 1.8;
            }

            .events-container {
                grid-template-columns: 1fr;
            }
        }

    </style>

</head>

<body>

    <!-- Navigation Bar -->

    <nav class="navbar">

        <div class="logo">
            Event Management
        </div>

        <div class="nav-links">

            <a href="index.php">Home</a>

            <?php if (isset($_SESSION['user_id'], $_SESSION['user_name'], $_SESSION['user_role'])) { ?>

                <span>
                    Welcome,
                    <?php
                    echo htmlspecialchars(
                        $_SESSION['user_name'],
                        ENT_QUOTES,
                        'UTF-8'
                    );
                    ?>
                </span>

                <?php if ($_SESSION['user_role'] === 'admin') { ?>
                    <a href="admin/dashboard.php">Dashboard</a>
                <?php } elseif ($_SESSION['user_role'] === 'user') { ?>
                    <a href="user/dashboard.php">Dashboard</a>
                <?php } ?>

                <a href="logout.php" class="register-btn">Logout</a>

            <?php } else { ?>

                <a href="login.php">Login</a>

                <a href="register.php" class="register-btn">
                    Register
                </a>

            <?php } ?>

        </div>

    </nav>

    <!-- Welcome Banner -->

    <div class="welcome-section">

        <div class="welcome-content">

            <h1>Welcome to Event Management System!</h1>

            <p>
                Discover Amazing Events, Create Memories & Enjoy Every Moment.
            </p>

            <a href="#upcoming-events" class="hero-button">
                Explore Events
            </a>

        </div>

    </div>

    <!-- Upcoming Events -->

    <div id="upcoming-events">

        <div class="events-heading">

            <h2>Upcoming Events</h2>

            <p>
                Explore our latest events and find something exciting!
            </p>

        </div>

        <div class="events-container">

            <?php if (mysqli_num_rows($result) > 0) { ?>

                <?php while ($event = mysqli_fetch_assoc($result)) { ?>

                    <div class="event-card">

                        <div class="card-icon">

                            <span>🎉</span>

                            <span class="event-label">
                                UPCOMING EVENT
                            </span>

                        </div>

                        <h3>
                            <?php
                            echo htmlspecialchars(
                                $event['title'],
                                ENT_QUOTES,
                                'UTF-8'
                            );
                            ?>
                        </h3>

                        <p>
                            <?php
                            echo htmlspecialchars(
                                $event['description'],
                                ENT_QUOTES,
                                'UTF-8'
                            );
                            ?>
                        </p>

                        <div class="event-date">

                            <span>📅</span>

                            <?php
                            echo htmlspecialchars(
                                $event['event_date'],
                                ENT_QUOTES,
                                'UTF-8'
                            );
                            ?>

                        </div>

                        <a
                            class="details-button"
                            href="event_details.php?id=<?php echo (int)$event['id']; ?>"
                        >
                            View Details →
                        </a>

                    </div>

                <?php } ?>

            <?php } else { ?>

                <div class="empty-message">
                    No upcoming events available right now.
                </div>

            <?php } ?>

        </div>

    </div>

</body>

</html>

<?php

mysqli_free_result($result);

?>
