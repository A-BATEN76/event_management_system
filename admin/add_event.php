
<?php

session_start();

require_once "../config/database.php";

// Check admin access
if (
    !isset($_SESSION['user_id'], $_SESSION['user_role']) ||
    $_SESSION['user_role'] !== 'admin'
) {
    header("Location: ../login.php");
    exit();
}

// CSRF token
if (empty($_SESSION['event_csrf_token'])) {
    $_SESSION['event_csrf_token'] = bin2hex(random_bytes(32));
}

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_event'])) {

    if (
        !isset($_POST['csrf_token'], $_SESSION['event_csrf_token']) ||
        !is_string($_POST['csrf_token']) ||
        !hash_equals($_SESSION['event_csrf_token'], $_POST['csrf_token'])
    ) {
        $message = "Invalid request. Please refresh the page.";

    } else {

        $title = $_POST['title'] ?? '';
        $description = $_POST['description'] ?? '';
        $event_date = $_POST['event_date'] ?? '';
        $event_time = $_POST['event_time'] ?? '';
        $registration_deadline = $_POST['registration_deadline'] ?? '';
        $location = $_POST['location'] ?? '';

        if (
            !is_string($title) ||
            !is_string($description) ||
            !is_string($event_date) ||
            !is_string($event_time) ||
            !is_string($registration_deadline) ||
            !is_string($location)
        ) {
            $message = "Invalid input!";

        } else {

            $title = trim($title);
            $description = trim($description);
            $event_date = trim($event_date);
            $event_time = trim($event_time);
            $registration_deadline = trim($registration_deadline);
            $location = trim($location);

            $created_by = (int) $_SESSION['user_id'];

            if (
                $title === '' ||
                (function_exists('mb_strlen')
                    ? mb_strlen($title, 'UTF-8')
                    : strlen($title)) > 150
            ) {
                $message = "Event title must be between 1 and 150 characters.";

            } elseif ($description === '') {
                $message = "Description is required.";

            } elseif ($event_date === '') {
                $message = "Event date is required.";

            } elseif ($event_time === '') {
                $message = "Event time is required.";

            } elseif ($registration_deadline === '') {
                $message = "Registration deadline is required.";

            } else {

                $date_object = DateTime::createFromFormat('!Y-m-d', $event_date);
                $date_errors = DateTime::getLastErrors();

                if (
                    !$date_object ||
                    $date_object->format('Y-m-d') !== $event_date ||
                    ($date_errors !== false &&
                        ($date_errors['warning_count'] > 0 ||
                         $date_errors['error_count'] > 0))
                ) {
                    $message = "Please enter a valid event date.";

                } elseif (
                    !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $event_time)
                ) {
                    $message = "Please enter a valid event time.";

                } else {

                    $deadline_object = DateTime::createFromFormat(
                        '!Y-m-d\TH:i',
                        $registration_deadline
                    );

                    $deadline_errors = DateTime::getLastErrors();

                    if (
                        !$deadline_object ||
                        $deadline_object->format('Y-m-d\TH:i') !== $registration_deadline ||
                        ($deadline_errors !== false &&
                            ($deadline_errors['warning_count'] > 0 ||
                             $deadline_errors['error_count'] > 0))
                    ) {
                        $message = "Please enter a valid registration deadline.";

                    } else {

                        $event_datetime = DateTime::createFromFormat(
                            '!Y-m-d H:i',
                            $event_date . ' ' . $event_time
                        );

                        if ($deadline_object >= $event_datetime) {
                            $message = "Registration deadline must be before the event date and time.";

                        } elseif (
                            $location === '' ||
                            (function_exists('mb_strlen')
                                ? mb_strlen($location, 'UTF-8')
                                : strlen($location)) > 255
                        ) {
                            $message = "Location must be between 1 and 255 characters.";

                        } else {

                            $registration_deadline_db = $deadline_object->format(
                                'Y-m-d H:i:s'
                            );

                            $sql = "INSERT INTO events
                                    (
                                        title,
                                        description,
                                        event_date,
                                        event_time,
                                        location,
                                        registration_deadline,
                                        created_by
                                    )
                                    VALUES (?, ?, ?, ?, ?, ?, ?)";

                            $stmt = mysqli_prepare($conn, $sql);

                            if ($stmt) {

                                mysqli_stmt_bind_param(
                                    $stmt,
                                    "ssssssi",
                                    $title,
                                    $description,
                                    $event_date,
                                    $event_time,
                                    $location,
                                    $registration_deadline_db,
                                    $created_by
                                );

                                if (mysqli_stmt_execute($stmt)) {

                                    mysqli_stmt_close($stmt);

                                    $_SESSION['success_message'] =
                                        "Event Added Successfully!";

                                    unset($_SESSION['event_csrf_token']);

                                    header("Location: dashboard.php");
                                    exit();

                                } else {

                                    error_log(
                                        "Add Event Error: " .
                                        mysqli_stmt_error($stmt)
                                    );

                                    $message = "Event Adding Failed! Please try again.";
                                }

                                mysqli_stmt_close($stmt);

                            } else {

                                error_log(
                                    "Add Event Prepare Error: " .
                                    mysqli_error($conn)
                                );

                                $message = "Could not prepare event information.";
                            }
                        }
                    }
                }
            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Create Event | Evently Admin</title>

    <link rel="stylesheet" href="../assets/style.css">

    <style>
        body {
            min-height: 100vh;
            margin: 0;
            padding: 45px 20px;
            background:
                radial-gradient(ellipse at 15% 10%, rgba(126, 87, 255, 0.17), transparent 38%),
                radial-gradient(ellipse at 90% 85%, rgba(173, 91, 255, 0.12), transparent 35%),
                #100d1b;
            color: #f5f0ff;
            font-family: 'DM Sans', Arial, sans-serif;
        }

        .create-wrapper {
            width: 100%;
            max-width: 850px;
            margin: 0 auto;
        }

        .top-navigation {
            margin-bottom: 35px;
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            color: #bba8ed;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            transition: 0.25s;
        }

        .back-link:hover {
            color: #ffffff;
            transform: translateX(-4px);
        }

        .page-heading {
            margin-bottom: 30px;
        }

        .eyebrow {
            display: inline-block;
            color: #c2a5ff;
            background: rgba(145, 102, 255, 0.12);
            border: 1px solid rgba(173, 140, 255, 0.23);
            padding: 8px 14px;
            border-radius: 30px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 2px;
            text-transform: uppercase;
            margin-bottom: 18px;
        }

        .page-heading h1 {
            margin: 0 0 12px;
            font-family: 'Playfair Display', Georgia, serif;
            font-size: clamp(34px, 5vw, 49px);
            font-weight: 700;
            letter-spacing: -1px;
            color: #ffffff;
        }

        .page-heading h1 span {
            color: #b99aff;
        }

        .page-heading p {
            color: #a49ab8;
            font-size: 15px;
            line-height: 1.7;
            margin: 0;
        }

        .form-container {
            background: linear-gradient(
                145deg,
                rgba(39, 30, 60, 0.92),
                rgba(25, 20, 40, 0.96)
            );
            border: 1px solid rgba(180, 147, 255, 0.18);
            border-radius: 22px;
            padding: 38px;
            box-shadow: 0 25px 70px rgba(0, 0, 0, 0.28);
        }

        .form-header {
            padding-bottom: 24px;
            margin-bottom: 28px;
            border-bottom: 1px solid rgba(190, 165, 255, 0.13);
        }

        .form-header h2 {
            font-size: 19px;
            color: #f5efff;
            margin: 0 0 7px;
        }

        .form-header p {
            color: #a69bb9;
            font-size: 13px;
            margin: 0;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 23px 20px;
        }

        .form-group {
            min-width: 0;
        }

        .full-width {
            grid-column: 1 / -1;
        }

        .form-group label {
            display: block;
            color: #e6dcfa;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 10px;
        }

        .required {
            color: #c39cff;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            box-sizing: border-box;
            background: rgba(15, 12, 26, 0.72);
            color: #ffffff;
            border: 1px solid rgba(177, 151, 226, 0.22);
            border-radius: 11px;
            padding: 14px 15px;
            font-family: inherit;
            font-size: 14px;
            outline: none;
            transition: border-color 0.25s, box-shadow 0.25s, background 0.25s;
            color-scheme: dark;
        }

        .form-group input {
            min-height: 49px;
        }

        .form-group textarea {
            min-height: 135px;
            resize: vertical;
            line-height: 1.7;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            border-color: #a77aff;
            background: rgba(25, 18, 43, 0.95);
            box-shadow: 0 0 0 3px rgba(153, 107, 255, 0.13);
        }

        .form-group input::placeholder,
        .form-group textarea::placeholder {
            color: #716780;
        }

        .form-hint {
            display: block;
            color: #897f9d;
            font-size: 11px;
            margin-top: 8px;
        }

        .error-message {
            padding: 14px 16px;
            margin-bottom: 24px;
            border-radius: 10px;
            background: rgba(255, 76, 108, 0.10);
            border: 1px solid rgba(255, 76, 108, 0.25);
            color: #ff9bab;
            font-size: 13px;
        }

        .form-actions {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            margin-top: 32px;
            padding-top: 25px;
            border-top: 1px solid rgba(190, 165, 255, 0.13);
        }

        .form-note {
            color: #968ba9;
            font-size: 12px;
            line-height: 1.6;
        }

        .submit-button {
            border: none;
            border-radius: 11px;
            padding: 15px 25px;
            background: linear-gradient(110deg, #8655ed, #b06cff);
            color: #ffffff;
            font-size: 14px;
            font-weight: 700;
            font-family: inherit;
            cursor: pointer;
            box-shadow: 0 8px 25px rgba(139, 84, 235, 0.25);
            transition: transform 0.25s, box-shadow 0.25s;
        }

        .submit-button:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 30px rgba(139, 84, 235, 0.4);
        }

        @media (max-width: 650px) {
            body {
                padding: 28px 15px;
            }

            .form-container {
                padding: 24px 19px;
                border-radius: 17px;
            }

            .form-grid {
                grid-template-columns: 1fr;
                gap: 19px;
            }

            .full-width {
                grid-column: auto;
            }

            .form-actions {
                align-items: stretch;
                flex-direction: column;
            }

            .submit-button {
                width: 100%;
            }
        }
        html,
body {
    background-color: #100d1b !important;
    background-image:
        radial-gradient(ellipse at 15% 10%, rgba(126, 87, 255, 0.17), transparent 38%),
        radial-gradient(ellipse at 90% 85%, rgba(173, 91, 255, 0.12), transparent 35%) !important;
    color: #f5f0ff !important;
}

.form-container {
    background: linear-gradient(145deg, #271e3c, #191428) !important;
}

.form-group input,
.form-group textarea {
    background-color: #0f0c1a !important;
    color: #ffffff !important;
}

/* FINAL CREATE EVENT PAGE FIX */

html,
body {
    background-color: #100d1b !important;
    background-image:
        radial-gradient(ellipse at 15% 10%, rgba(126, 87, 255, 0.17), transparent 38%),
        radial-gradient(ellipse at 90% 85%, rgba(173, 91, 255, 0.12), transparent 35%) !important;
    color: #f5f0ff !important;
}

.create-wrapper .form-container {
    background: linear-gradient(145deg, #271e3c, #191428) !important;
}

.create-wrapper .form-container form {
    background: transparent !important;
    background-color: transparent !important;
    max-width: 100% !important;
    width: 100% !important;
    padding: 0 !important;
    margin: 0 !important;
    border: none !important;
    box-shadow: none !important;
    border-radius: 0 !important;
}

.create-wrapper .form-group label {
    color: #e6dcfa !important;
}

.create-wrapper .form-group input,
.create-wrapper .form-group textarea {
    background: #0f0c1a !important;
    background-color: #0f0c1a !important;
    color: #ffffff !important;
    border: 1px solid rgba(177, 151, 226, 0.35) !important;
    margin: 0 !important;
}

.create-wrapper .form-group input:focus,
.create-wrapper .form-group textarea:focus {
    background: #19122b !important;
    border-color: #a77aff !important;
}

    </style>
</head>

<body>

    <main class="create-wrapper">

        <div class="top-navigation">
            <a href="dashboard.php" class="back-link">
                <span>←</span> Back to Dashboard
            </a>
        </div>

        <header class="page-heading">
            <span class="eyebrow">✦ EVENTLY ADMIN STUDIO</span>

            <h1>Create Your <span>Next Event.</span></h1>

            <p>
                Bring people together. Add the details and create
                an experience worth remembering.
            </p>
        </header>

        <section class="form-container">

            <div class="form-header">
                <h2>Event Information</h2>
                <p>Fill in the details below to publish your event.</p>
            </div>

            <?php if ($message !== ''): ?>
                <div class="error-message">
                    <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>

            <form method="POST">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?php
                        echo htmlspecialchars(
                            $_SESSION['event_csrf_token'],
                            ENT_QUOTES,
                            'UTF-8'
                        );
                    ?>"
                >

                <div class="form-grid">

                    <div class="form-group full-width">
                        <label>Event Title <span class="required">*</span></label>

                        <input
                            type="text"
                            name="title"
                            maxlength="150"
                            placeholder="Give your event a memorable name"
                            required
                        >
                    </div>

                    <div class="form-group full-width">
                        <label>Description <span class="required">*</span></label>

                        <textarea
                            name="description"
                            placeholder="Tell people what makes this event special..."
                            required
                        ></textarea>
                    </div>

                    <div class="form-group">
                        <label>Event Date <span class="required">*</span></label>

                        <input
                            type="date"
                            name="event_date"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label>Event Time <span class="required">*</span></label>

                        <input
                            type="time"
                            name="event_time"
                            required
                        >
                    </div>

                    <div class="form-group full-width">
                        <label>Registration Deadline <span class="required">*</span></label>

                        <input
                            type="datetime-local"
                            name="registration_deadline"
                            required
                        >

                        <span class="form-hint">
                            Registration must close before the event begins.
                        </span>
                    </div>

                    <div class="form-group full-width">
                        <label>Event Location <span class="required">*</span></label>

                        <input
                            type="text"
                            name="location"
                            maxlength="255"
                            placeholder="Enter venue name or full address"
                            required
                        >
                    </div>

                </div>

                <div class="form-actions">

                    <span class="form-note">
                        * Required fields<br>
                        Review your details before publishing.
                    </span>

                    <button
                        type="submit"
                        name="add_event"
                        class="submit-button"
                    >
                        Create Event &nbsp; →
                    </button>

                </div>

            </form>

        </section>

    </main>

</body>
</html>
