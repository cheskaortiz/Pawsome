<?php
require_once __DIR__ . '/../includes/auth.php';
auth_require_staff();
require_once __DIR__ . '/../config/database.php';

$rawAppointmentId = $_GET['id'] ?? '';
$appointmentId = is_string($rawAppointmentId)
    ? filter_var($rawAppointmentId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
    : false;
if ($appointmentId === false) {
    http_response_code(404);
    exit('Appointment not found.');
}

$staffId = (int) $_SESSION['staff_id'];
$manilaTimezone = new DateTimeZone('Asia/Manila');
$appointment = null;
try {
    $statement = $conn->prepare(
        "SELECT a.appointment_id, a.appointment_date, a.appointment_time,
                a.pickup_date, a.pickup_time, a.status, a.notes,
                p.pet_id, p.pet_name, p.species, p.breed, p.breed_size,
                p.weight_kg, p.notes AS pet_notes, p.photo_path,
                u.first_name AS customer_first_name, u.last_name AS customer_last_name,
                u.email AS customer_email, u.phone AS customer_phone,
                CASE
                    WHEN s.category IN ('Basic Groom', 'Premium Groom')
                    THEN CONCAT_WS(' - ', s.category, s.service_name)
                    ELSE s.service_name
                END AS service_display_name,
                gr.record_id
         FROM appointments AS a
         INNER JOIN pets AS p ON p.pet_id = a.pet_id AND p.user_id = a.user_id
         INNER JOIN users AS u ON u.user_id = a.user_id AND u.role = 'customer'
         INNER JOIN services AS s ON s.service_id = a.service_id
         LEFT JOIN grooming_records AS gr ON gr.appointment_id = a.appointment_id
         WHERE a.appointment_id = ? AND a.assigned_staff_id = ?
         LIMIT 1"
    );
    $statement->bind_param('ii', $appointmentId, $staffId);
    $statement->execute();
    $appointment = $statement->get_result()->fetch_assoc();
    $statement->close();
} catch (mysqli_sql_exception $exception) {
    error_log('Pawsome staff appointment detail query failed: ' . $exception->getMessage());
    http_response_code(500);
    exit('We could not load this appointment right now.');
}
if (!$appointment) {
    http_response_code(404);
    exit('Appointment not found.');
}

$staffPageTitle = 'Appointment Details';
$activeStaffPage = 'appointments';
$notice = auth_take_flash('staff_appointment_notice');
$error = auth_take_flash('staff_appointment_error');
$workflow = require __DIR__ . '/../includes/admin_appointment_workflow.php';
$staffAllowedActions = ['start', 'ready', 'complete'];
$availableAction = null;
foreach ($staffAllowedActions as $action) {
    if (isset($workflow[$action]) && in_array($appointment['status'], $workflow[$action]['from'], true)) {
        $availableAction = $workflow[$action] + ['action' => $action];
        break;
    }
}
$appointmentDateTime = new DateTimeImmutable(
    (string) $appointment['appointment_date'] . ' ' . (string) $appointment['appointment_time'],
    $manilaTimezone
);
$pickupSchedule = 'To be announced';
if ($appointment['pickup_date'] !== null && $appointment['pickup_time'] !== null) {
    $pickupDateTime = new DateTimeImmutable(
        (string) $appointment['pickup_date'] . ' ' . (string) $appointment['pickup_time'],
        $manilaTimezone
    );
    $pickupSchedule = $pickupDateTime->format('M j, Y · g:i A');
}
$statusClass = strtolower(str_replace(' ', '-', (string) $appointment['status']));

require __DIR__ . '/../includes/staff_header.php';
?>
<section class="staff-page-heading">
    <div>
        <span class="eyebrow">Appointment #<?= (int) $appointment['appointment_id'] ?></span>
        <h1>Appointment <span>Details</span></h1>
        <p>Customer, pet, schedule, and grooming information for your assigned appointment.</p>
    </div>
    <a class="staff-button-secondary" href="appointments.php">Back to appointments</a>
</section>

<?php if ($notice !== null): ?><p class="staff-feedback" role="status"><?= auth_escape($notice) ?></p><?php endif; ?>
<?php if ($error !== null): ?><p class="staff-feedback staff-feedback--error" role="alert"><?= auth_escape($error) ?></p><?php endif; ?>

<section class="staff-panel" aria-labelledby="appointment-overview-title">
    <div class="staff-panel-heading">
        <div>
            <span class="eyebrow">Appointment overview</span>
            <h2 id="appointment-overview-title"><?= auth_escape((string) $appointment['service_display_name']) ?></h2>
        </div>
        <span class="staff-status staff-status--<?= auth_escape($statusClass) ?>"><?= auth_escape((string) $appointment['status']) ?></span>
    </div>
    <dl class="staff-detail-grid">
        <div class="staff-detail-item"><dt>Appointment date &amp; time</dt><dd><?= auth_escape($appointmentDateTime->format('M j, Y · g:i A')) ?></dd></div>
        <div class="staff-detail-item"><dt>Pickup schedule</dt><dd><?= auth_escape($pickupSchedule) ?></dd></div>
        <div class="staff-detail-item"><dt>Customer</dt><dd><?= auth_escape(trim((string) $appointment['customer_first_name'] . ' ' . (string) $appointment['customer_last_name'])) ?></dd></div>
        <div class="staff-detail-item"><dt>Customer email</dt><dd><?= auth_escape((string) $appointment['customer_email']) ?></dd></div>
        <div class="staff-detail-item"><dt>Customer phone</dt><dd><?= auth_escape((string) ($appointment['customer_phone'] ?: 'Not provided')) ?></dd></div>
        <div class="staff-detail-item"><dt>Pet</dt><dd><?= auth_escape((string) $appointment['pet_name']) ?> · <?= auth_escape((string) $appointment['species']) ?></dd></div>
    </dl>
</section>

<section class="staff-panel" aria-labelledby="pet-instructions-title">
    <div class="staff-panel-heading">
        <div>
            <span class="eyebrow">Pet profile</span>
            <h2 id="pet-instructions-title">Grooming Instructions</h2>
        </div>
        <?php if (!empty($appointment['photo_path'])): ?>
            <img class="staff-pet-photo" src="pet-photo.php?pet_id=<?= (int) $appointment['pet_id'] ?>" alt="<?= auth_escape((string) $appointment['pet_name']) ?>">
        <?php endif; ?>
    </div>
    <dl class="staff-detail-grid">
        <div class="staff-detail-item"><dt>Breed</dt><dd><?= auth_escape((string) ($appointment['breed'] ?: 'Not provided')) ?></dd></div>
        <div class="staff-detail-item"><dt>Size</dt><dd><?= auth_escape((string) ($appointment['breed_size'] ?: 'Not provided')) ?></dd></div>
        <div class="staff-detail-item"><dt>Weight</dt><dd><?= $appointment['weight_kg'] === null ? 'Not provided' : auth_escape((string) $appointment['weight_kg'] . ' kg') ?></dd></div>
    </dl>
    <div class="staff-detail-item">
        <dt>Pet grooming instructions</dt>
        <dd><?= nl2br(auth_escape((string) ($appointment['pet_notes'] ?: 'No pet-specific instructions provided.'))) ?></dd>
    </div>
    <div class="staff-detail-item">
        <dt>Customer appointment notes</dt>
        <dd><?= nl2br(auth_escape((string) ($appointment['notes'] ?: 'No additional customer notes.'))) ?></dd>
    </div>
</section>

<section class="staff-panel" aria-labelledby="appointment-actions-title">
    <div class="staff-panel-heading">
        <div>
            <span class="eyebrow">Next steps</span>
            <h2 id="appointment-actions-title">Appointment Actions</h2>
        </div>
    </div>
    <div class="staff-actions">
        <?php if ($availableAction): ?>
            <form method="post" action="appointment-status.php">
                <input type="hidden" name="csrf_token" value="<?= auth_escape(auth_csrf_token()) ?>">
                <input type="hidden" name="appointment_id" value="<?= (int) $appointment['appointment_id'] ?>">
                <input type="hidden" name="action" value="<?= auth_escape($availableAction['action']) ?>">
                <button class="staff-button" type="submit"><?= auth_escape($availableAction['label']) ?></button>
            </form>
        <?php endif; ?>
        <?php if (!empty($appointment['record_id'])): ?>
            <a class="staff-button-secondary" href="grooming-records.php?edit=<?= (int) $appointment['record_id'] ?>">View or edit grooming record</a>
        <?php else: ?>
            <a class="staff-button-secondary" href="grooming-records.php?appointment_id=<?= (int) $appointment['appointment_id'] ?>">Open grooming records</a>
        <?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/../includes/staff_footer.php'; ?>
