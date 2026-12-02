<?php
require_once __DIR__ . '/../includes/auth.php';
auth_require_staff();
require_once __DIR__ . '/../config/database.php';

$rawPetId = $_GET['id'] ?? '';
$petId = is_string($rawPetId)
    ? filter_var($rawPetId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
    : false;
if ($petId === false) {
    http_response_code(404);
    exit('Pet not found.');
}

$staffId = (int) $_SESSION['staff_id'];
try {
    $statement = $conn->prepare(
        "SELECT p.pet_id, p.user_id, p.pet_name, p.species, p.breed, p.gender,
                p.age, p.birthday, p.breed_size, p.weight_kg, p.color_markings,
                p.notes, p.photo_path, u.first_name AS customer_first_name,
                u.last_name AS customer_last_name, u.email AS customer_email,
                u.phone AS customer_phone
         FROM pets AS p
         INNER JOIN users AS u ON u.user_id = p.user_id AND u.role = 'customer'
         WHERE p.pet_id = ?
           AND (
               p.assigned_staff_id = ?
               OR EXISTS (
                   SELECT 1 FROM appointments AS a
                   WHERE a.pet_id = p.pet_id AND a.user_id = p.user_id AND a.assigned_staff_id = ?
               )
           )
         LIMIT 1"
    );
    $statement->bind_param('iii', $petId, $staffId, $staffId);
    $statement->execute();
    $pet = $statement->get_result()->fetch_assoc();
    $statement->close();
} catch (mysqli_sql_exception $exception) {
    error_log('Pawsome staff pet detail lookup failed: ' . $exception->getMessage());
    http_response_code(500);
    exit('We could not load this pet right now.');
}

if (!$pet) {
    http_response_code(404);
    exit('Pet not found.');
}

$staffPageTitle = 'Pet Details';
$activeStaffPage = 'pets';
require __DIR__ . '/../includes/staff_header.php';
?>
<section class="staff-page-heading">
    <div>
        <span class="eyebrow">Pet profile</span>
        <h1><?= auth_escape((string) $pet['pet_name']) ?></h1>
        <p>Profile details are available only for pets connected to your assignments.</p>
    </div>
    <div class="staff-actions">
        <a class="staff-button-secondary" href="customer-details.php?id=<?= (int) $pet['user_id'] ?>">View customer</a>
        <a class="staff-button-secondary" href="pets.php">Back to pets</a>
    </div>
</section>

<section class="staff-panel staff-pet-profile" aria-labelledby="staff-pet-profile-title">
    <div class="staff-pet-profile-photo">
        <?php if (!empty($pet['photo_path'])): ?>
            <img class="staff-pet-photo-large" src="pet-photo.php?pet_id=<?= (int) $pet['pet_id'] ?>" alt="<?= auth_escape((string) $pet['pet_name']) ?>">
        <?php else: ?>
            <div class="staff-pet-photo-large staff-pet-photo-placeholder" role="img" aria-label="No photo available">Pet photo unavailable</div>
        <?php endif; ?>
    </div>
    <div>
        <div class="staff-panel-heading">
            <div><span class="eyebrow">Pet information</span><h2 id="staff-pet-profile-title"><?= auth_escape((string) $pet['pet_name']) ?></h2></div>
        </div>
        <dl class="staff-detail-grid">
            <div class="staff-detail-item"><dt>Species</dt><dd><?= auth_escape((string) $pet['species']) ?></dd></div>
            <div class="staff-detail-item"><dt>Breed</dt><dd><?= auth_escape((string) ($pet['breed'] ?: 'Not provided')) ?></dd></div>
            <div class="staff-detail-item"><dt>Gender</dt><dd><?= auth_escape((string) $pet['gender']) ?></dd></div>
            <div class="staff-detail-item"><dt>Age</dt><dd><?= $pet['age'] === null ? 'Not provided' : auth_escape((string) $pet['age']) ?></dd></div>
            <div class="staff-detail-item"><dt>Birthday</dt><dd><?= auth_escape((string) ($pet['birthday'] ?: 'Not provided')) ?></dd></div>
            <div class="staff-detail-item"><dt>Size</dt><dd><?= auth_escape((string) ($pet['breed_size'] ?: 'Not provided')) ?></dd></div>
            <div class="staff-detail-item"><dt>Weight</dt><dd><?= $pet['weight_kg'] === null ? 'Not provided' : auth_escape((string) $pet['weight_kg'] . ' kg') ?></dd></div>
            <div class="staff-detail-item"><dt>Color / Markings</dt><dd><?= auth_escape((string) ($pet['color_markings'] ?: 'Not provided')) ?></dd></div>
        </dl>
    </div>
</section>

<section class="staff-panel" aria-labelledby="staff-pet-customer-title">
    <div class="staff-panel-heading"><div><span class="eyebrow">Pet owner</span><h2 id="staff-pet-customer-title">Customer</h2></div></div>
    <dl class="staff-detail-grid">
        <div class="staff-detail-item"><dt>Name</dt><dd><?= auth_escape(trim((string) $pet['customer_first_name'] . ' ' . (string) $pet['customer_last_name'])) ?></dd></div>
        <div class="staff-detail-item"><dt>Email</dt><dd><?= auth_escape((string) $pet['customer_email']) ?></dd></div>
        <div class="staff-detail-item"><dt>Phone</dt><dd><?= auth_escape((string) ($pet['customer_phone'] ?: 'Not provided')) ?></dd></div>
    </dl>
</section>

<section class="staff-panel" aria-labelledby="staff-pet-instructions-title">
    <div class="staff-panel-heading"><div><span class="eyebrow">Customer-provided information</span><h2 id="staff-pet-instructions-title">Grooming Instructions</h2></div></div>
    <p class="staff-pet-instructions"><?= auth_escape((string) ($pet['notes'] ?: 'No grooming instructions provided.')) ?></p>
</section>
<?php require __DIR__ . '/../includes/staff_footer.php'; ?>
