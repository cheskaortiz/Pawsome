<?php
require_once __DIR__ . '/../includes/auth.php';
auth_require_staff();
require_once __DIR__ . '/../config/database.php';

$staffId = (int) $_SESSION['staff_id'];
$staffPageTitle = 'My Schedule';
$activeStaffPage = 'schedule';
$manilaTimezone = new DateTimeZone('Asia/Manila');
$today = new DateTimeImmutable('today', $manilaTimezone);
$fromDate = $_GET['from_date'] ?? $today->format('Y-m-d');
$toDate = $_GET['to_date'] ?? $today->modify('+30 days')->format('Y-m-d');
$schedule = [];
$loadError = false;
$validDate = static function (string $date) use ($manilaTimezone): bool {
    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date, $manilaTimezone);
    $errors = DateTimeImmutable::getLastErrors();
    return $parsed !== false
        && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))
        && $parsed->format('Y-m-d') === $date;
};
if (
    !is_string($fromDate)
    || !is_string($toDate)
    || !$validDate($fromDate)
    || !$validDate($toDate)
    || $fromDate > $toDate
) {
    http_response_code(400);
    exit('Choose a valid schedule date range.');
}

try {
    $statement = $conn->prepare(
        "SELECT a.appointment_id, a.appointment_date, a.appointment_time,
                a.pickup_date, a.pickup_time, a.status, p.pet_name,
                u.first_name AS customer_first_name, u.last_name AS customer_last_name,
                CASE
                    WHEN s.category IN ('Basic Groom', 'Premium Groom')
                    THEN CONCAT_WS(' - ', s.category, s.service_name)
                    ELSE s.service_name
                END AS service_display_name
         FROM appointments AS a
         INNER JOIN pets AS p ON p.pet_id = a.pet_id AND p.user_id = a.user_id
         INNER JOIN users AS u ON u.user_id = a.user_id AND u.role = 'customer'
         INNER JOIN services AS s ON s.service_id = a.service_id
         WHERE a.assigned_staff_id = ?
           AND a.appointment_date BETWEEN ? AND ?
           AND a.status NOT IN ('Cancelled', 'Rejected')
         ORDER BY a.appointment_date ASC, a.appointment_time ASC, a.appointment_id ASC"
    );
    $statement->bind_param('iss', $staffId, $fromDate, $toDate);
    $statement->execute();
    $rows = $statement->get_result()->fetch_all(MYSQLI_ASSOC);
    $statement->close();
    foreach ($rows as $appointment) {
        $schedule[$appointment['appointment_date']][] = $appointment;
    }
} catch (mysqli_sql_exception $exception) {
    error_log('Pawsome staff schedule query failed: ' . $exception->getMessage());
    $loadError = true;
}

require __DIR__ . '/../includes/staff_header.php';
?>
<section class="staff-page-heading">
    <div>
        <span class="eyebrow">Your assigned appointments</span>
        <h1>My <span>Schedule</span></h1>
        <p>Review your appointment agenda by date. Only your assigned work is shown.</p>
    </div>
</section>

<section class="staff-panel" aria-label="Schedule date range">
    <form class="staff-filter-form" method="get" action="schedule.php">
        <label>
            From
            <input type="date" name="from_date" value="<?= auth_escape($fromDate) ?>" required>
        </label>
        <label>
            Through
            <input type="date" name="to_date" value="<?= auth_escape($toDate) ?>" required>
        </label>
        <button class="staff-button" type="submit">Update schedule</button>
    </form>
</section>

<section class="staff-panel" aria-labelledby="staff-schedule-title">
    <div class="staff-panel-heading"><div><span class="eyebrow"><?= auth_escape($fromDate) ?> to <?= auth_escape($toDate) ?></span><h2 id="staff-schedule-title">Appointment Agenda</h2></div></div>
    <?php if ($loadError): ?>
        <p class="staff-feedback staff-feedback--error" role="alert">We couldn’t load your schedule. Please try again later.</p>
    <?php elseif (!$schedule): ?>
        <p class="staff-empty-state">There are no assigned appointments in this date range.</p>
    <?php else: ?>
        <?php foreach ($schedule as $date => $dayAppointments): ?>
            <?php $dayLabel = new DateTimeImmutable((string) $date, $manilaTimezone); ?>
            <section class="staff-schedule-day" aria-label="<?= auth_escape($dayLabel->format('l, F j, Y')) ?>">
                <h3><?= auth_escape($dayLabel->format('l, F j, Y')) ?></h3>
                <?php foreach ($dayAppointments as $appointment): ?>
                    <?php
                    $dateTime = new DateTimeImmutable((string) $appointment['appointment_date'] . ' ' . (string) $appointment['appointment_time'], $manilaTimezone);
                    $statusClass = strtolower(str_replace(' ', '-', (string) $appointment['status']));
                    ?>
                    <div class="staff-schedule-item">
                        <span class="staff-schedule-time"><?= auth_escape($dateTime->format('g:i A')) ?></span>
                        <span class="staff-schedule-copy">
                            <strong><?= auth_escape((string) $appointment['pet_name']) ?> · <?= auth_escape((string) $appointment['service_display_name']) ?></strong>
                            <?= auth_escape(trim((string) $appointment['customer_first_name'] . ' ' . (string) $appointment['customer_last_name'])) ?>
                        </span>
                        <span class="staff-status staff-status--<?= auth_escape($statusClass) ?>"><?= auth_escape((string) $appointment['status']) ?></span>
                        <a class="staff-link staff-link--button" href="appointment-details.php?id=<?= (int) $appointment['appointment_id'] ?>">View Details</a>
                    </div>
                <?php endforeach; ?>
            </section>
        <?php endforeach; ?>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/staff_footer.php'; ?>
