<?php

session_start();

require_once "../config/database.php";

// Admin access check
if (
    !isset($_SESSION['user_id'], $_SESSION['user_role']) ||
    $_SESSION['user_role'] !== 'admin'
) {
    header("Location: ../login.php");
    exit();
}

// POST request only
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: manage_events.php");
    exit();
}

// CSRF validation
if (
    !isset($_POST['csrf_token'], $_SESSION['manage_events_csrf_token']) ||
    !is_string($_POST['csrf_token']) ||
    !hash_equals(
        $_SESSION['manage_events_csrf_token'],
        $_POST['csrf_token']
    )
) {
    $_SESSION['error_message'] = "Invalid request! Please try again.";
    header("Location: manage_events.php");
    exit();
}

// Validate Event ID
if (
    !isset($_POST['id']) ||
    !is_string($_POST['id']) ||
    !ctype_digit($_POST['id']) ||
    (int) $_POST['id'] <= 0
) {
    $_SESSION['error_message'] = "Invalid Event ID!";
    header("Location: manage_events.php");
    exit();
}

$id = (int) $_POST['id'];

try {

    $sql = "DELETE FROM events WHERE id = ?";

    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        throw new Exception("Database prepare failed.");
    }

    mysqli_stmt_bind_param($stmt, "i", $id);

    if (!mysqli_stmt_execute($stmt)) {

        $error_code = mysqli_stmt_errno($stmt);

        error_log(
            "Delete Event Error: " . mysqli_stmt_error($stmt)
        );

        mysqli_stmt_close($stmt);

        if ($error_code === 1451) {

            $_SESSION['error_message'] =
                "This event cannot be deleted because it has existing bookings.";

        } else {

            $_SESSION['error_message'] =
                "Event Delete Failed! Please try again.";

        }

        header("Location: manage_events.php");
        exit();
    }

    if (mysqli_stmt_affected_rows($stmt) > 0) {

        $_SESSION['success_message'] =
            "Event Deleted Successfully!";

    } else {

        $_SESSION['error_message'] =
            "Event Not Found!";

    }

    mysqli_stmt_close($stmt);

} catch (mysqli_sql_exception $e) {

    error_log("Delete Event Database Error: " . $e->getMessage());

    if ((int) $e->getCode() === 1451) {

        $_SESSION['error_message'] =
            "This event cannot be deleted because it has existing bookings.";

    } else {

        $_SESSION['error_message'] =
            "Event Delete Failed! Please try again.";

    }

} catch (Exception $e) {

    error_log("Delete Event Error: " . $e->getMessage());

    $_SESSION['error_message'] =
        "Event Delete Failed! Please try again.";

}

// Redirect to Manage Events
header("Location: manage_events.php");
exit();

?>