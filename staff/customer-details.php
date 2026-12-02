<?php
require_once __DIR__ . '/../includes/auth.php';
auth_require_staff();
require_once __DIR__ . '/../config/database.php';

$rawCustomerId = $_GET['id'] ?? '';
$customerId = is_string($rawCustomerId)
    ? filter_var($rawCustomerId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
    : false;
if ($customerId === false) {
    http_response_code(404);
    exit('Customer not found.');
}

$staffId = (int) $_SESSION['staff_id'];
$customer = null;
$appointments = [];
$assignedPets = [];
try {
    $statement = $conn->prepare(
        "SELECT u.user_id, u.first_name, u.last_name, u.email, u.phone
         FROM users AS u
         WHERE u.user_id = ? AND u.role = 'customer'
           AND (
               EXISTS (
                   SELECT 1 FROM appointments AS a
                   WHERE a.user_id = u.user_id AND a.assigned_staff_id = ?
               )
               OR EXISTS (
                   SELECT 1 FROM pets AS p
                   WHERE p.user_id = u.user_id AND p.assigned_staff_id = ?
               )
           )
         LIMIT 1"
    );
    $statement->bind_param('iii', $customerId, $staffId, $staffId);
    $statement->execute();
    $customer = $statement->get_result()->fetch_assoc();
    $statement->close();
    if ($customer) {
        $statement = $conn->prepare(
            "SELECT a.appointment_id, a.appointment_date, a.appointment_time,
                    a.pickup_date, a.pickup_time, a.status, p.pet_name,
                    CASE
                        WHEN s.category IN ('Basic Groom', 'Premium Groom')
                        THEN CONCAT_WS(' - ', s.category, s.service_name)
                        ELSE s.service_name
                    END AS service_display_name
             FROM appointments AS a
             INNER JOIN pets AS p ON p.pet_id = a.pet_id AND p.user_id = a.user_id
             INNER JOIN services AS s ON s.service_id = a.service_id
             WHERE a.user_id = ? AND a.assigned_staff_id = ?
             ORDER BY a.appointment_date DESC, a.appointment_time DESC"
        );
        $statement->bind_param('ii', $customerId, $staffId);
        $statement->execute();
        $appointments = $statement->get_result()->fetch_all(MYSQLI_ASSOC);
        $statement->close();

        $statement = $conn->prepare(
            'SELECT pet_id, pet_name, species, breed, breed_size, weight_kg,
                    notes, photo_path
             FROM pets
             WHERE user_id = ? AND assigned_staff_id = ?
             ORDER BY pet_name, pet_id'
        );
        $statement->bind_param('ii', $customerId, $staffId);
        $statement->execute();
        $assignedPets = $statement->get_result()->fetch_all(MYSQLI_ASSOC);
        $statement->close();
    }
} catch (mysqli_sql_exception $exception) {
    error_log('Pawsome staff customer detail query failed: ' . $exception->getMessage());
    http_response_code(500);
    exit('We could not load this customer right now.');
}
if (!$customer) {
    http_response_code(404);
    exit('Customer not found.');
}

$staffPageTitle = 'Customer Details';
$activeStaffPage = 'customers';
$manilaTimezone = new DateTimeZone('Asia/Manila');
require __DIR__ . '/../includes/staff_header.php';
?>
<section class="staff-page-heading">
    <div>
        <span class="eyebrow">Customer profile</span>
        <h1><?= auth_escape(trim((string) $customer['first_name'] . ' ' . (string) $customer['last_name'])) ?></h1>
        <p>Only contact information, permanently assigned pets, and appointments assigned to you are shown here.</p>
    </div>
    <a class="staff-button-secondary" href="customers.php">Back to customers</a>
</section>

<section class="staff-panel" aria-labelledby="staff-customer-contact">
    <div class="staff-panel-heading"><div><span class="eyebrow">Contact information</span><h2 id="staff-customer-contact">Customer</h2></div></div>
    <dl class="staff-detail-grid">
        <div class="staff-detail-item"><dt>Email</dt><dd><?= auth_escape((string) $customer['email']) ?></dd></div>
        <div class="staff-detail-item"><dt>Phone</dt><dd><?= auth_escape((string) ($customer['phone'] ?: 'Not provided')) ?></dd></div>
    </dl>
</section>

<section class="staff-panel" aria-labelledby="staff-customer-pets">
    <div class="staff-panel-heading"><div><span class="eyebrow">Permanent assignments</span><h2 id="staff-customer-pets">Pets Assigned to You</h2></div></div>
    <?php if (!$assignedPets): ?>
        <p class="staff-empty-state">No pets are permanently assigned to you for this customer.</p>
    <?php else: ?>
        <div class="staff-table-scroll">
            <table class="staff-table">
                <thead><tr><th scope="col">Pet</th><th scope="col">Breed</th><th scope="col">Size</th><th scope="col">Weight</th><th scope="col">Grooming Instructions</th><th scope="col">Action</th></tr></thead>
                <tbody>
                    <?php foreach ($assignedPets as $pet): ?>
                        <tr>
                            <td><strong><?= auth_escape((string) $pet['pet_name']) ?></strong></td>
                            <td><?= auth_escape((string) ($pet['breed'] ?: 'Not provided')) ?></td>
                            <td><?= auth_escape((string) ($pet['breed_size'] ?: 'Not provided')) ?></td>
                            <td><?= $pet['weight_kg'] === null ? 'Not provided' : auth_escape((string) $pet['weight_kg'] . ' kg') ?></td>
                            <td><?= auth_escape((string) ($pet['notes'] ?: 'None provided')) ?></td>
                            <td><a class="staff-link" href="pet-details.php?id=<?= (int) $pet['pet_id'] ?>">View pet</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<section class="staff-panel" aria-labelledby="staff-customer-appointments">
    <div class="staff-panel-heading"><div><span class="eyebrow">Scoped to your assignments</span><h2 id="staff-customer-appointments">Appointments</h2></div></div>
    <?php if (!$appointments): ?>
        <p class="staff-empty-state">No assigned appointments are currently listed for this customer.</p>
    <?php else: ?>
        <div class="staff-table-scroll">
            <table class="staff-table">
                <thead><tr><th scope="col">Reference</th><th scope="col">Date &amp; Time</th><th scope="col">Pet</th><th scope="col">Service</th><th scope="col">Status</th><th scope="col">Action</th></tr></thead>
                <tbody>
                    <?php foreach ($appointments as $appointment): ?>
                        <?php
                        $dateTime = new DateTimeImmutable((string) $appointment['appointment_date'] . ' ' . (string) $appointment['appointment_time'], $manilaTimezone);
                        $statusClass = strtolower(str_replace(' ', '-', (string) $appointment['status']));
                        ?>
                        <tr>
                            <td class="staff-reference">#<?= (int) $appointment['appointment_id'] ?></td>
                            <td><?= auth_escape($dateTime->format('M j, Y · g:i A')) ?></td>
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
<?php require __DIR__ . '/../includes/staff_footer.php'; ?>
