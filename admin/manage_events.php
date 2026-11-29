
<?php

session_start();

require_once "../config/database.php";

// Check admin access
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['user_role']) ||
    $_SESSION['user_role'] !== 'admin'
) {
    header("Location: ../login.php");
    exit();
}

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Get messages
$success_message = $_SESSION['success_message'] ?? '';
$error_message = $_SESSION['error_message'] ?? '';

unset($_SESSION['success_message']);
unset($_SESSION['error_message']);

// Fetch events
$sql = "SELECT * FROM events ORDER BY event_date ASC";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die("Database error!");
}

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Events</title>

    <link rel="stylesheet" href="../assets/style.css">

    <style>

        /* Event Actions Layout */

        .event-actions {
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 12px 0;
        }

        /* Delete Form Fix */

        .event-delete-form {
            display: inline-flex !important;
            width: auto !important;
            max-width: none !important;
            margin: 0 !important;
            padding: 0 !important;
            background: transparent !important;
            border: none !important;
            box-shadow: none !important;
            border-radius: 0 !important;
        }

        /* Delete Button Fix */

        .event-delete-btn {
            display: inline-block !important;
            width: auto !important;
            min-width: 70px;
            padding: 9px 18px !important;
            margin: 0 !important;
            border-radius: 9px;
            cursor: pointer;
        }

    </style>

</head>

<body>

    <h1>Manage Events</h1>

    <?php if ($success_message !== '') { ?>

        <p style="color: green;">
            <?php echo htmlspecialchars($success_message, ENT_QUOTES, 'UTF-8'); ?>
        </p>

    <?php } ?>

    <?php if ($error_message !== '') { ?>

        <p style="color: red;">
            <?php echo htmlspecialchars($error_message, ENT_QUOTES, 'UTF-8'); ?>
        </p>

    <?php } ?>

    <a href="add_event.php">Add New Event</a>

    <hr>

    <?php if (mysqli_num_rows($result) > 0) { ?>

        <?php while ($event = mysqli_fetch_assoc($result)) { ?>

            <h3>
                <?php echo htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8'); ?>
            </h3>

            <p>
                <?php
                echo nl2br(
                    htmlspecialchars($event['description'], ENT_QUOTES, 'UTF-8')
                );
                ?>
            </p>

            <p>
                Date:
                <?php echo htmlspecialchars($event['event_date'], ENT_QUOTES, 'UTF-8'); ?>
            </p>

            <p>
                Time:
                <?php echo htmlspecialchars(substr($event['event_time'], 0, 5), ENT_QUOTES, 'UTF-8'); ?>
            </p>

            <p>
                Location:
                <?php echo htmlspecialchars($event['location'], ENT_QUOTES, 'UTF-8'); ?>
            </p>

            <div class="event-actions">

                <a href="edit_event.php?id=<?php echo (int) $event['id']; ?>">
                    Edit
                </a>

                <form
                    method="POST"
                    action="delete_event.php"
                    class="event-delete-form"
                    onsubmit="return confirm('Are you sure you want to delete this event?');"
                >

                    <input
                        type="hidden"
                        name="id"
                        value="<?php echo (int) $event['id']; ?>"
                    >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>"
                    >

                    <button
                        type="submit"
                        class="event-delete-btn"
                    >
                        Delete
                    </button>

                </form>

            </div>

            <hr>

        <?php } ?>

    <?php } else { ?>

        <p>No events found.</p>

    <?php } ?>

    <a href="dashboard.php">Back to Dashboard</a>

</body>

</html>

<?php

mysqli_stmt_close($stmt);

?>
