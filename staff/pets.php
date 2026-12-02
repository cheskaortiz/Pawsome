<?php
require_once __DIR__ . '/../includes/auth.php';
auth_require_staff();
require_once __DIR__ . '/../config/database.php';

$staffId = (int) $_SESSION['staff_id'];
$staffPageTitle = 'Pets';
$activeStaffPage = 'pets';
$searchTerm = $_GET['search'] ?? '';
$pets = [];
$loadError = false;
if (!is_string($searchTerm) || auth_string_length(trim($searchTerm)) > 100) {
    http_response_code(400);
    exit('Enter a valid pet search.');
}
$searchTerm = trim($searchTerm);

try {
    $sql =
        "SELECT p.pet_id, p.pet_name, p.species, p.breed, p.breed_size,
                p.weight_kg, p.notes, p.photo_path,
                u.first_name AS customer_first_name, u.last_name AS customer_last_name
         FROM pets AS p
         INNER JOIN users AS u ON u.user_id = p.user_id AND u.role = 'customer'
         WHERE (p.assigned_staff_id = ?
            OR EXISTS (
                SELECT 1 FROM appointments AS a
                WHERE a.pet_id = p.pet_id AND a.user_id = p.user_id AND a.assigned_staff_id = ?
            ))";
    $parameters = [$staffId, $staffId];
    $parameterTypes = 'ii';
    if ($searchTerm !== '') {
        $sql .= " AND (p.pet_name LIKE ? OR p.species LIKE ? OR p.breed LIKE ?
                      OR CONCAT_WS(' ', u.first_name, u.last_name) LIKE ?)";
        $pattern = '%' . $searchTerm . '%';
        array_push($parameters, $pattern, $pattern, $pattern, $pattern);
        $parameterTypes .= 'ssss';
    }
    $sql .= ' ORDER BY p.pet_name, p.pet_id';
    $statement = $conn->prepare($sql);
    $statement->bind_param($parameterTypes, ...$parameters);
    $statement->execute();
    $pets = $statement->get_result()->fetch_all(MYSQLI_ASSOC);
    $statement->close();
} catch (mysqli_sql_exception $exception) {
    error_log('Pawsome staff pets query failed: ' . $exception->getMessage());
    $loadError = true;
}

require __DIR__ . '/../includes/staff_header.php';
?>
<section class="staff-page-heading">
    <div>
        <span class="eyebrow">Pet profiles connected to your assignments</span>
        <h1>Assigned <span>Pets</span></h1>
        <p>View pets permanently assigned to you or connected to your assigned appointments.</p>
    </div>
</section>

<section class="staff-panel" aria-label="Pet search">
    <form class="staff-filter-form" method="get" action="pets.php" role="search">
        <label>
            Search pets
            <input type="search" name="search" maxlength="100" value="<?= auth_escape($searchTerm) ?>" placeholder="Pet, breed, species, or customer">
        </label>
        <span></span>
        <button class="staff-button" type="submit">Search</button>
    </form>
</section>

<section class="staff-panel" aria-labelledby="staff-pets-title">
    <div class="staff-panel-heading"><div><span class="eyebrow">Permanent and appointment assignments</span><h2 id="staff-pets-title">Pet Profiles</h2></div></div>
    <?php if ($loadError): ?>
        <p class="staff-feedback staff-feedback--error" role="alert">We couldn’t load pet profiles. Please try again later.</p>
    <?php elseif (!$pets): ?>
        <p class="staff-empty-state">No assigned pets match your search.</p>
    <?php else: ?>
        <div class="staff-table-scroll">
            <table class="staff-table">
                <thead><tr><th scope="col">Pet</th><th scope="col">Breed</th><th scope="col">Size</th><th scope="col">Weight</th><th scope="col">Customer</th><th scope="col">Grooming Instructions</th></tr></thead>
                <tbody>
                    <?php foreach ($pets as $pet): ?>
                        <tr>
                            <td>
                                <div class="staff-actions">
                                    <?php if (!empty($pet['photo_path'])): ?><img class="staff-pet-photo" src="pet-photo.php?pet_id=<?= (int) $pet['pet_id'] ?>" alt=""><?php endif; ?>
                                    <div><a class="staff-link" href="pet-details.php?id=<?= (int) $pet['pet_id'] ?>"><?= auth_escape((string) $pet['pet_name']) ?></a><br><span><?= auth_escape((string) $pet['species']) ?></span></div>
                                </div>
                            </td>
                            <td><?= auth_escape((string) ($pet['breed'] ?: 'Not provided')) ?></td>
                            <td><?= auth_escape((string) ($pet['breed_size'] ?: 'Not provided')) ?></td>
                            <td><?= $pet['weight_kg'] === null ? 'Not provided' : auth_escape((string) $pet['weight_kg'] . ' kg') ?></td>
                            <td><?= auth_escape(trim((string) $pet['customer_first_name'] . ' ' . (string) $pet['customer_last_name'])) ?></td>
                            <td><?= auth_escape((string) ($pet['notes'] ?: 'None provided')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/staff_footer.php'; ?>
