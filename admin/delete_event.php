
<?php

session_start();

require_once "../config/database.php";

// Admin access check
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['user_role']) ||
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
    !isset($_POST['csrf_token']) ||
    !isset($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
) {
    die("Invalid request!");
}

// Validate Event ID
if (!isset($_POST['id']) || !ctype_digit($_POST['id'])) {
    die("Invalid Event ID!");
}

$id = (int) $_POST['id'];

try {

    $sql = "DELETE FROM events WHERE id = ?";

    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        throw new Exception("Database error!");
    }

    mysqli_stmt_bind_param($stmt, "i", $id);

    mysqli_stmt_execute($stmt);

    if (mysqli_stmt_affected_rows($stmt) > 0) {
        $_SESSION['success_message'] = "Event Deleted Successfully!";
    } else {
        $_SESSION['error_message'] = "Event Not Found!";
    }

    mysqli_stmt_close($stmt);

} catch (mysqli_sql_exception $e) {

    $_SESSION['error_message'] =
        "This event cannot be deleted because it has existing bookings.";

} catch (Exception $e) {

    $_SESSION['error_message'] = "Event Delete Failed!";

}

header("Location: manage_events.php");
exit();

?>
