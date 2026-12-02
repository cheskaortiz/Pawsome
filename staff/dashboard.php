<?php
require_once __DIR__ . '/../includes/auth.php';
auth_require_staff();
require_once __DIR__ . '/../config/database.php';

$staffId = (int) $_SESSION['staff_id'];
$staffPageTitle = 'Dashboard';
$activeStaffPage = 'dashboard';
$manilaTimezone = new DateTimeZone('Asia/Manila');
$today = (new DateTimeImmutable('now', $manilaTimezone))->format('Y-m-d');
$summary = null;
$appointments = [];
$loadError = false;

try {
    $statement = $conn->prepare(
        "SELECT COUNT(CASE WHEN appointment_date = ? AND status NOT IN ('Cancelled', 'Rejected') THEN 1 END) AS today_appointments,
                COUNT(CASE WHEN appointment_date >= ? AND status IN ('Pending', 'Confirmed') THEN 1 END) AS upcoming_appointments,
                COUNT(CASE WHEN status = 'In Progress' THEN 1 END) AS in_progress,
                COUNT(CASE WHEN appointment_date = ? AND status = 'Completed' THEN 1 END) AS completed_today
         FROM appointments
         WHERE assigned_staff_id = ?"
    );
    $statement->bind_param('sssi', $today, $today, $today, $staffId);
    $statement->execute();
    $summary = $statement->get_result()->fetch_assoc();
    $statement->close();

    $statement = $conn->prepare(
        "SELECT a.appointment_id, a.appointment_date, a.appointment_time, a.status,
                p.pet_name, u.first_name AS customer_first_name, u.last_name AS customer_last_name,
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
           AND a.appointment_date >= ?
           AND a.status NOT IN ('Cancelled', 'Rejected')
         ORDER BY a.appointment_date ASC, a.appointment_time ASC, a.appointment_id ASC
         LIMIT 8"
    );
    $statement->bind_param('is', $staffId, $today);
    $statement->execute();
    $appointments = $statement->get_result()->fetch_all(MYSQLI_ASSOC);
    $statement->close();
} catch (mysqli_sql_exception $exception) {
    error_log('Pawsome staff dashboard query failed: ' . $exception->getMessage());
    $loadError = true;
}

require __DIR__ . '/../includes/staff_header.php';
?>
<section class="staff-page-heading">
    <div>
        <span class="eyebrow">Grooming workspace</span>
        <h1>Welcome, <span><?= auth_escape($staffFirstName !== '' ? $staffFirstName : 'Team') ?></span></h1>
        <p>Your assigned appointments and today’s grooming workload.</p>
    </div>
    <a class="staff-button" href="appointments.php">View My Appointments</a>
</section>

<?php if ($loadError): ?>
    <p class="staff-feedback staff-feedback--error" role="alert">We couldn’t load your assigned appointments right now. Please try again later.</p>
<?php else: ?>
    <section class="staff-summary-grid" aria-label="Appointment summary">
        <?php
        $summaryCards = [
            ['Today’s Appointments', 'today_appointments', 'Assigned for today'],
            ['Upcoming Appointments', 'upcoming_appointments', 'Pending or confirmed'],
            ['In Progress', 'in_progress', 'Currently being groomed'],
            ['Completed Today', 'completed_today', 'Finished today'],
        ];
        ?>
        <?php foreach ($summaryCards as [$label, $key, $note]): ?>
            <article class="staff-summary-card">
                <span class="staff-summary-label"><?= auth_escape($label) ?></span>
                <strong><?= number_format((int) ($summary[$key] ?? 0)) ?></strong>
                <span class="staff-summary-note"><?= auth_escape($note) ?></span>
            </article>
        <?php endforeach; ?>
    </section>

    <section class="staff-panel" aria-labelledby="staff-dashboard-appointments">
        <div class="staff-panel-heading">
            <div>
                <span class="eyebrow">Your workload</span>
                <h2 id="staff-dashboard-appointments">Assigned Appointments</h2>
            </div>
            <a class="staff-link" href="appointments.php">All appointments</a>
        </div>
        <?php if (!$appointments): ?>
            <p class="staff-empty-state">No upcoming appointments are assigned to you yet.</p>
        <?php else: ?>
            <div class="staff-table-scroll">
                <table class="staff-table">
                    <thead>
                        <tr>
                            <th scope="col">Reference</th>
                            <th scope="col">Appointment</th>
                            <th scope="col">Customer</th>
                            <th scope="col">Pet</th>
                            <th scope="col">Grooming Service</th>
                            <th scope="col">Status</th>
                            <th scope="col">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($appointments as $appointment): ?>
                            <?php
                            $appointmentDate = new DateTimeImmutable(
                                (string) $appointment['appointment_date'] . ' ' . (string) $appointment['appointment_time'],
                                $manilaTimezone
                            );
                            $statusClass = strtolower(str_replace(' ', '-', (string) $appointment['status']));
                            ?>
                            <tr>
                                <td class="staff-reference">#<?= (int) $appointment['appointment_id'] ?></td>
                                <td><?= auth_escape($appointmentDate->format('M j, Y · g:i A')) ?></td>
                                <td><?= auth_escape(trim((string) $appointment['customer_first_name'] . ' ' . (string) $appointment['customer_last_name'])) ?></td>
                                <td><strong><?= auth_escape((string) $appointment['pet_name']) ?></strong></td>
                                <td><?= auth_escape((string) $appointment['service_display_name']) ?></td>
                                <td><span class="staff-status staff-status--<?= auth_escape($statusClass) ?>"><?= auth_escape((string) $appointment['status']) ?></span></td>
                                <td><a class="staff-link staff-link--button" href="appointment-details.php?id=<?= (int) $appointment['appointment_id'] ?>">View Details</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>
<?php require __DIR__ . '/../includes/staff_footer.php'; ?>
