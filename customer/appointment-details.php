<?php
require_once __DIR__ . '/../includes/auth.php';
auth_require_customer();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/appointment_price.php';

$pageTitle = 'Appointment Details';
$activeCustomerPage = 'appointments';
$customerId = (int) $_SESSION['user_id'];
$rawAppointmentId = isset($_GET['id']) && is_string($_GET['id']) ? $_GET['id'] : '';
$appointmentId = filter_var($rawAppointmentId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$appointment = null;
$loadError = false;

if ($appointmentId === false) {
    http_response_code(404);
} else {
    try {
        $statement = $conn->prepare(
            "SELECT a.appointment_id, a.appointment_date, a.appointment_time,
                    a.pickup_date, a.pickup_time, a.status, a.notes AS customer_notes,
                    p.pet_name,
                    CASE
                        WHEN s.category IN ('Basic Groom', 'Premium Groom')
                        THEN CONCAT_WS(' - ', s.category, s.service_name)
                        ELSE s.service_name
                    END AS service_display_name,
                    s.price AS current_service_price,
                    a.service_price_at_booking, a.service_price_snapshot_saved
             FROM appointments AS a
             INNER JOIN pets AS p ON p.pet_id = a.pet_id AND p.user_id = a.user_id
             INNER JOIN services AS s ON s.service_id = a.service_id
             WHERE a.appointment_id = ? AND a.user_id = ?
             LIMIT 1"
        );
        $statement->bind_param('ii', $appointmentId, $customerId);
        $statement->execute();
        $appointment = $statement->get_result()->fetch_assoc() ?: null;
        $statement->close();
    } catch (mysqli_sql_exception $exception) {
        error_log('Pawsome customer appointment details query failed: ' . $exception->getMessage());
        http_response_code(503);
        $loadError = true;
    }

    if (!$loadError && $appointment === null) {
        http_response_code(404);
    }
}

$status = (string) ($appointment['status'] ?? '');
$statusClasses = [
    'Pending' => 'pending',
    'Confirmed' => 'confirmed',
    'In Progress' => 'in-progress',
    'Ready for Pickup' => 'ready-for-pickup',
    'Completed' => 'completed',
    'Cancelled' => 'cancelled',
    'Rejected' => 'rejected',
];
$statusLabel = isset($statusClasses[$status]) ? $status : 'Status unavailable';
$statusClass = $statusClasses[$status] ?? 'unknown';
$pickupDate = (string) ($appointment['pickup_date'] ?? '');
$pickupTime = (string) ($appointment['pickup_time'] ?? '');
$customerNotes = trim((string) ($appointment['customer_notes'] ?? ''));

require __DIR__ . '/../includes/customer_header.php';
?>
<section class="customer-page-heading customer-appointment-detail-heading">
    <span class="eyebrow">Appointments</span>
    <h1>Appointment <span>#<?= $appointmentId !== false ? (int) $appointmentId : '—' ?></span></h1>
    <p>Review your appointment and find your pet's pickup schedule here.</p>
    <a class="customer-inline-link" href="appointments.php"><span aria-hidden="true">←</span> Back to appointments</a>
</section>

<?php if ($loadError): ?>
    <p class="customer-alert" role="alert">We couldn't load this appointment right now. Please try again later.</p>
<?php elseif ($appointment === null): ?>
    <p class="customer-alert" role="alert">This appointment could not be found.</p>
<?php else: ?>
    <?php
    $appointmentDate = new DateTimeImmutable((string) $appointment['appointment_date']);
    $appointmentTime = new DateTimeImmutable(
        (string) $appointment['appointment_date'] . ' ' . (string) $appointment['appointment_time']
    );
    $priceDisplay = appointment_price_display($appointment);
    ?>
    <section class="customer-data-card customer-appointment-detail-card" aria-labelledby="appointment-details-title">
        <span class="customer-card-kicker">Appointment #<?= (int) $appointment['appointment_id'] ?></span>
        <h2 id="appointment-details-title">Appointment details</h2>
        <dl class="customer-detail-list">
            <div><dt>Pet</dt><dd><?= auth_escape((string) $appointment['pet_name']) ?></dd></div>
            <div><dt>Service</dt><dd><?= auth_escape((string) $appointment['service_display_name']) ?></dd></div>
            <div><dt>Appointment date</dt><dd><?= auth_escape($appointmentDate->format('F j, Y')) ?></dd></div>
            <div><dt>Appointment time</dt><dd><?= auth_escape($appointmentTime->format('g:i A')) ?></dd></div>
            <div>
                <dt>Status</dt>
                <dd><span class="customer-status customer-status--<?= auth_escape($statusClass) ?>"><?= auth_escape($statusLabel) ?></span></dd>
            </div>
            <div><dt>Service price</dt><dd><?= auth_escape($priceDisplay['formatted']) ?></dd></div>
        </dl>

        <section class="customer-appointment-pickup" aria-labelledby="appointment-pickup-title">
            <h3 id="appointment-pickup-title">Pickup schedule</h3>
            <?php if ($pickupDate !== '' && $pickupTime !== ''): ?>
                <?php
                $formattedPickupDate = new DateTimeImmutable($pickupDate);
                $formattedPickupTime = new DateTimeImmutable($pickupDate . ' ' . $pickupTime);
                ?>
                <dl class="customer-detail-list">
                    <div><dt>Pickup date</dt><dd><?= auth_escape($formattedPickupDate->format('F j, Y')) ?></dd></div>
                    <div><dt>Pickup time</dt><dd><?= auth_escape($formattedPickupTime->format('g:i A')) ?></dd></div>
                </dl>
            <?php else: ?>
                <p>Pickup schedule will be announced soon.</p>
            <?php endif; ?>
        </section>

        <?php if ($customerNotes !== ''): ?>
            <section class="customer-appointment-notes" aria-labelledby="appointment-notes-title">
                <h3 id="appointment-notes-title">Your booking notes</h3>
                <p><?= nl2br(auth_escape($customerNotes)) ?></p>
            </section>
        <?php endif; ?>
    </section>
<?php endif; ?>
<?php require __DIR__ . '/../includes/customer_footer.php'; ?>