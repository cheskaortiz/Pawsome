<?php
require_once __DIR__ . '/../includes/auth.php';
auth_require_staff();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/activity_log.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Method not allowed.');
}
if (!auth_csrf_is_valid($_POST['csrf_token'] ?? null)) {
    http_response_code(400);
    exit('Your session expired. Reload the page and try again.');
}

$appointmentId = filter_var(
    auth_post_string('appointment_id'),
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);
$action = auth_post_string('action');
$staffId = (int) $_SESSION['staff_id'];
$workflow = require __DIR__ . '/../includes/admin_appointment_workflow.php';
$staffAllowedActions = ['start', 'ready', 'complete'];

if ($appointmentId === false || !in_array($action, $staffAllowedActions, true) || !isset($workflow[$action])) {
    http_response_code(400);
    exit('Choose a valid appointment status action.');
}

$transactionStarted = false;
try {
    $conn->begin_transaction();
    $transactionStarted = true;
    $statement = $conn->prepare(
        'SELECT appointment_id, status
         FROM appointments
         WHERE appointment_id = ? AND assigned_staff_id = ?
         FOR UPDATE'
    );
    $statement->bind_param('ii', $appointmentId, $staffId);
    $statement->execute();
    $appointment = $statement->get_result()->fetch_assoc();
    $statement->close();

    if (!$appointment) {
        $conn->rollback();
        $transactionStarted = false;
        http_response_code(404);
        exit('Appointment not found.');
    }

    $transition = $workflow[$action];
    if (!in_array($appointment['status'], $transition['from'], true)) {
        $conn->rollback();
        $transactionStarted = false;
        auth_set_flash('staff_appointment_error', 'That status change is not available for this appointment.');
        header('Location: appointment-details.php?id=' . (int) $appointmentId, true, 303);
        exit;
    }

    $targetStatus = (string) $transition['target'];
    $statement = $conn->prepare(
        'UPDATE appointments
         SET status = ?
         WHERE appointment_id = ? AND assigned_staff_id = ? AND status = ?'
    );
    $statement->bind_param('siis', $targetStatus, $appointmentId, $staffId, $appointment['status']);
    $statement->execute();
    $updated = $statement->affected_rows;
    $statement->close();
    if ($updated !== 1) {
        $conn->rollback();
        $transactionStarted = false;
        auth_set_flash('staff_appointment_error', 'The appointment status changed elsewhere. Reload and try again.');
        header('Location: appointment-details.php?id=' . (int) $appointmentId, true, 303);
        exit;
    }

    activity_log_current_user(
        $conn,
        'appointment.staff_status_changed',
        'Updated appointment #' . (int) $appointmentId . ' to ' . $targetStatus . '.',
        ['appointment_id' => (int) $appointmentId, 'to_status' => $targetStatus]
    );
    $conn->commit();
    $transactionStarted = false;
    auth_set_flash('staff_appointment_notice', 'The appointment status was updated.');
    header('Location: appointment-details.php?id=' . (int) $appointmentId, true, 303);
    exit;
} catch (mysqli_sql_exception $exception) {
    if ($transactionStarted) {
        $conn->rollback();
    }
    error_log('Pawsome staff appointment status update failed: ' . $exception->getMessage());
    http_response_code(500);
    exit('We could not update this appointment right now. Please try again.');
}
