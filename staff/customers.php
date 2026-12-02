<?php
require_once __DIR__ . '/../includes/auth.php';
auth_require_staff();
require_once __DIR__ . '/../config/database.php';

$staffId = (int) $_SESSION['staff_id'];
$staffPageTitle = 'Customers';
$activeStaffPage = 'customers';
$searchTerm = $_GET['search'] ?? '';
$customers = [];
$loadError = false;
if (!is_string($searchTerm) || auth_string_length(trim($searchTerm)) > 100) {
    http_response_code(400);
    exit('Enter a valid customer search.');
}
$searchTerm = trim($searchTerm);

try {
    $sql =
        "SELECT u.user_id, u.first_name, u.last_name, u.email, u.phone,
                COUNT(DISTINCT a.appointment_id) AS assigned_appointment_count,
                COUNT(DISTINCT p.pet_id) AS permanently_assigned_pet_count
         FROM users AS u
         LEFT JOIN appointments AS a
            ON a.user_id = u.user_id AND a.assigned_staff_id = ?
         LEFT JOIN pets AS p
            ON p.user_id = u.user_id AND p.assigned_staff_id = ?
         WHERE u.role = 'customer'
           AND (a.appointment_id IS NOT NULL OR p.pet_id IS NOT NULL)";
    $parameters = [$staffId, $staffId];
    $parameterTypes = 'ii';
    if ($searchTerm !== '') {
        $sql .= " AND (CONCAT_WS(' ', u.first_name, u.last_name) LIKE ?
                      OR u.email LIKE ? OR u.phone LIKE ?)";
        $pattern = '%' . $searchTerm . '%';
        array_push($parameters, $pattern, $pattern, $pattern);
        $parameterTypes .= 'sss';
    }
    $sql .= ' GROUP BY u.user_id, u.first_name, u.last_name, u.email, u.phone ORDER BY u.last_name, u.first_name';
    $statement = $conn->prepare($sql);
    $statement->bind_param($parameterTypes, ...$parameters);
    $statement->execute();
    $customers = $statement->get_result()->fetch_all(MYSQLI_ASSOC);
    $statement->close();
} catch (mysqli_sql_exception $exception) {
    error_log('Pawsome staff customers query failed: ' . $exception->getMessage());
    $loadError = true;
}

require __DIR__ . '/../includes/staff_header.php';
?>
<section class="staff-page-heading">
    <div>
        <span class="eyebrow">Your permanent pet and appointment assignments</span>
        <h1>My <span>Customers</span></h1>
        <p>Only customers with pets or appointments assigned to you are shown.</p>
    </div>
</section>

<section class="staff-panel" aria-label="Customer directory">
    <form class="staff-filter-form" method="get" action="customers.php" role="search">
        <label>
            Search customers
            <input type="search" name="search" maxlength="100" value="<?= auth_escape($searchTerm) ?>" placeholder="Name, email, or phone">
        </label>
        <span></span>
        <button class="staff-button" type="submit">Search</button>
    </form>
</section>

<section class="staff-panel" aria-labelledby="staff-customers-title">
    <div class="staff-panel-heading">
        <div><span class="eyebrow">Customer directory</span><h2 id="staff-customers-title">Customers</h2></div>
    </div>
    <?php if ($loadError): ?>
        <p class="staff-feedback staff-feedback--error" role="alert">We couldn’t load customer details. Please try again later.</p>
    <?php elseif (!$customers): ?>
        <p class="staff-empty-state">No customers with pets or appointments assigned to you match your search.</p>
    <?php else: ?>
        <div class="staff-table-scroll">
            <table class="staff-table">
                <thead><tr><th scope="col">Customer</th><th scope="col">Email</th><th scope="col">Phone</th><th scope="col">Assigned Pets</th><th scope="col">Your Appointments</th><th scope="col">Action</th></tr></thead>
                <tbody>
                    <?php foreach ($customers as $customer): ?>
                        <tr>
                            <td><strong><?= auth_escape(trim((string) $customer['first_name'] . ' ' . (string) $customer['last_name'])) ?></strong></td>
                            <td><?= auth_escape((string) $customer['email']) ?></td>
                            <td><?= auth_escape((string) ($customer['phone'] ?: 'Not provided')) ?></td>
                            <td><?= (int) $customer['permanently_assigned_pet_count'] ?></td>
                            <td><?= (int) $customer['assigned_appointment_count'] ?></td>
                            <td><a class="staff-link" href="customer-details.php?id=<?= (int) $customer['user_id'] ?>">View details</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/staff_footer.php'; ?>
