<?php
require_once __DIR__ . '/../includes/auth.php';
auth_require_staff();
require_once __DIR__ . '/../config/database.php';

$staffId = (int) $_SESSION['staff_id'];
$staffPageTitle = 'My Appointments';
$activeStaffPage = 'appointments';
$searchTerm = $_GET['search'] ?? '';
$statusFilter = $_GET['status'] ?? '';
$statuses = ['Pending', 'Confirmed', 'In Progress', 'Ready for Pickup', 'Completed', 'Cancelled', 'Rejected'];
$manilaTimezone = new DateTimeZone('Asia/Manila');
$appointments = [];
$loadError = false;

if (
    !is_string($searchTerm)
    || auth_string_length(trim($searchTerm)) > 100
    || !is_string($statusFilter)
    || ($statusFilter !== '' && !in_array($statusFilter, $statuses, true))
) {
    http_response_code(400);
    exit('Enter valid appointment search and filter values.');
}
$searchTerm = trim($searchTerm);

try {
    $sql =
        "SELECT a.appointment_id, a.appointment_date, a.appointment_time,
                a.pickup_date, a.pickup_time, a.status,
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
         WHERE a.assigned_staff_id = ?";
    $parameters = [$staffId];
    $parameterTypes = 'i';
    if ($searchTerm !== '') {
        $sql .= " AND (CAST(a.appointment_id AS CHAR) LIKE ?
                      OR p.pet_name LIKE ?
                      OR CONCAT_WS(' ', u.first_name, u.last_name) LIKE ?
                      OR s.service_name LIKE ?
                      OR s.category LIKE ?)";
        $pattern = '%' . $searchTerm . '%';
        array_push($parameters, $pattern, $pattern, $pattern, $pattern, $pattern);
        $parameterTypes .= 'sssss';
    }
    if ($statusFilter !== '') {
        $sql .= ' AND a.status = ?';
        $parameters[] = $statusFilter;
        $parameterTypes .= 's';
    }
    $sql .= ' ORDER BY a.appointment_date DESC, a.appointment_time DESC, a.appointment_id DESC';

    $statement = $conn->prepare($sql);
    $statement->bind_param($parameterTypes, ...$parameters);
    $statement->execute();
    $appointments = $statement->get_result()->fetch_all(MYSQLI_ASSOC);
    $statement->close();
} catch (mysqli_sql_exception $exception) {
    error_log('Pawsome staff appointments query failed: ' . $exception->getMessage());
    $loadError = true;
}

require __DIR__ . '/../includes/staff_header.php';
?>
<section class="staff-page-heading">
    <div>
        <span class="eyebrow">Assigned work</span>
        <h1>My <span>Appointments</span></h1>
        <p>Search and review appointments assigned to your staff profile.</p>
    </div>
</section>

<section class="staff-panel" aria-label="Assigned appointment directory">
    <form class="staff-filter-form" method="get" action="appointments.php" role="search">
        <label>
            Search appointments
            <input type="search" name="search" maxlength="100" value="<?= auth_escape($searchTerm) ?>" placeholder="Reference, customer, pet, or service">
        </label>
        <label>
            Status
            <select name="status">
                <option value="">All statuses</option>
                <?php foreach ($statuses as $status): ?>
                    <option value="<?= auth_escape($status) ?>"<?= $statusFilter === $status ? ' selected' : '' ?>><?= auth_escape($status) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <button class="staff-button" type="submit">Apply filters</button>
    </form>
</section>

<section class="staff-panel" aria-labelledby="staff-appointments-title">
    <div class="staff-panel-heading">
        <div>
            <span class="eyebrow">Only your assignments</span>
            <h2 id="staff-appointments-title">Appointment List</h2>
        </div>
    </div>
    <?php if ($loadError): ?>
        <p class="staff-feedback staff-feedback--error" role="alert">We couldn’t load your appointments. Please try again later.</p>
    <?php elseif (!$appointments): ?>
        <p class="staff-empty-state">No assigned appointments match these filters.</p>
    <?php else: ?>
        <div class="staff-table-scroll">
            <table class="staff-table">
                <thead>
                    <tr>
                        <th scope="col">Reference</th>
                        <th scope="col">Appointment Date &amp; Time</th>
                        <th scope="col">Customer</th>
                        <th scope="col">Pet</th>
                        <th scope="col">Grooming Service</th>
                        <th scope="col">Pickup Schedule</th>
                        <th scope="col">Status</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($appointments as $appointment): ?>
                        <?php
                        $appointmentDate = new DateTimeImmutable(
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
                        ?>
                        <tr>
                            <td class="staff-reference">#<?= (int) $appointment['appointment_id'] ?></td>
                            <td><?= auth_escape($appointmentDate->format('M j, Y · g:i A')) ?></td>
                            <td><?= auth_escape(trim((string) $appointment['customer_first_name'] . ' ' . (string) $appointment['customer_last_name'])) ?></td>
                            <td><strong><?= auth_escape((string) $appointment['pet_name']) ?></strong></td>
                            <td><?= auth_escape((string) $appointment['service_display_name']) ?></td>
                            <td><?= auth_escape($pickupSchedule) ?></td>
                            <td><span class="staff-status staff-status--<?= auth_escape($statusClass) ?>"><?= auth_escape((string) $appointment['status']) ?></span></td>
                            <td><a class="staff-link staff-link--button" href="appointment-details.php?id=<?= (int) $appointment['appointment_id'] ?>">View Details</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/staff_footer.php'; ?>
