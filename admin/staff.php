<?php
require_once __DIR__ . '/../includes/auth.php';
auth_require_admin();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/staff_uploads.php';

$adminFirstName = (string) ($_SESSION['first_name'] ?? 'admin');
$activeAdminPage = 'staff';
$csrfToken = auth_csrf_token();
$searchTerm = $_GET['search'] ?? '';
$staffFormValues = [
    'first_name' => '',
    'last_name' => '',
    'position' => '',
    'contact_number' => '',
    'email' => '',
    'experience' => '',
    'specialization' => '',
    'bio' => '',
    'employment_status' => 'Active',
];
$staffCredentialValues = [
    'username' => '',
];
$password = '';
$passwordConfirmation = '';
$formError = '';
$openAddDialog = false;

$postString = static function (string $key): string {
    return isset($_POST[$key]) && is_string($_POST[$key]) ? trim($_POST[$key]) : '';
};

if (!is_string($searchTerm) || auth_string_length(trim($searchTerm)) > 100) {
    http_response_code(400);
    exit('Enter a valid staff search.');
}
$searchTerm = trim($searchTerm);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!auth_csrf_is_valid($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        exit('Your session expired. Reload the page and try again.');
    }
    if ($postString('action') !== 'create') {
        http_response_code(400);
        exit('Choose a valid staff action.');
    }

    $openAddDialog = true;
    foreach ($staffFormValues as $key => $defaultValue) {
        $staffFormValues[$key] = $postString($key);
    }
    $staffCredentialValues['username'] = $postString('username');
    $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
    $passwordConfirmation = isset($_POST['password_confirmation']) && is_string($_POST['password_confirmation'])
        ? $_POST['password_confirmation']
        : '';

    $email = $staffFormValues['email'];
    $staffFormValues['employment_status'] = in_array($staffFormValues['employment_status'], ['Active', 'Inactive'], true)
        ? $staffFormValues['employment_status']
        : 'Active';

    if (
        $staffFormValues['first_name'] === ''
        || auth_string_length($staffFormValues['first_name']) > 100
        || $staffFormValues['last_name'] === ''
        || auth_string_length($staffFormValues['last_name']) > 100
        || $staffFormValues['position'] === ''
        || auth_string_length($staffFormValues['position']) > 100
        || auth_string_length($staffFormValues['contact_number']) > 20
        || $email === ''
        || auth_string_length($email) > 150
        || filter_var($email, FILTER_VALIDATE_EMAIL) === false
        || auth_string_length($staffFormValues['experience']) > 150
        || auth_string_length($staffFormValues['specialization']) > 255
        || auth_string_length($staffFormValues['bio']) > 2000
    ) {
        $formError = 'Check the required fields and make sure each value is within its allowed length.';
    } elseif (
        $staffCredentialValues['username'] === ''
        || auth_string_length($staffCredentialValues['username']) > 50
    ) {
        $formError = 'Enter a username no longer than 50 characters.';
    } elseif (auth_string_length($password) < 12 || strlen($password) > 72) {
        $formError = 'Choose a password of at least 12 characters and no more than 72 bytes.';
    } elseif ($password !== $passwordConfirmation) {
        $formError = 'The password and confirmation do not match.';
    } else {
        try {
            $statement = $conn->prepare(
                'SELECT user_id FROM users WHERE username = ? OR email = ? LIMIT 1'
            );
            $statement->bind_param('ss', $staffCredentialValues['username'], $email);
            $statement->execute();
            $duplicateAccount = $statement->get_result()->fetch_assoc();
            $statement->close();

            if ($duplicateAccount) {
                $formError = 'That username or email address is already in use.';
            } else {
                $statement = $conn->prepare('SELECT staff_id FROM staff WHERE email = ? LIMIT 1');
                $statement->bind_param('s', $email);
                $statement->execute();
                $duplicateStaffEmail = $statement->get_result()->fetch_assoc();
                $statement->close();
                if ($duplicateStaffEmail) {
                    $formError = 'That email address is already used by a staff profile.';
                }
            }
        } catch (mysqli_sql_exception $exception) {
            error_log('Pawsome admin staff duplicate check failed: ' . $exception->getMessage());
            $formError = 'We could not verify the username and email right now. Please try again.';
        }

        if ($formError === '') {
            $upload = staff_store_profile_photo($_FILES['profile_photo'] ?? null);
            if ($upload['error'] !== null) {
                $formError = $upload['error'];
            } else {
                $contactNumber = $staffFormValues['contact_number'] === '' ? null : $staffFormValues['contact_number'];
                $experience = $staffFormValues['experience'] === '' ? null : $staffFormValues['experience'];
                $specialization = $staffFormValues['specialization'] === '' ? null : $staffFormValues['specialization'];
                $bio = $staffFormValues['bio'] === '' ? null : $staffFormValues['bio'];
                $photoPath = $upload['filename'];
                $transactionStarted = false;

                try {
                    $conn->begin_transaction();
                    $transactionStarted = true;
                    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                    $staffRole = 'staff';
                    $statement = $conn->prepare(
                        'INSERT INTO users (first_name, last_name, email, username, password, phone, role)
                         VALUES (?, ?, ?, ?, ?, ?, ?)'
                    );
                    $statement->bind_param(
                        'sssssss',
                        $staffFormValues['first_name'],
                        $staffFormValues['last_name'],
                        $email,
                        $staffCredentialValues['username'],
                        $passwordHash,
                        $contactNumber,
                        $staffRole
                    );
                    $statement->execute();
                    $userId = (int) $statement->insert_id;
                    $statement->close();

                    $statement = $conn->prepare(
                        'INSERT INTO staff
                            (user_id, first_name, last_name, position, contact_number, email,
                             experience, specialization, bio, employment_status, profile_photo_path)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                    );
                    $statement->bind_param(
                        'issssssssss',
                        $userId,
                        $staffFormValues['first_name'],
                        $staffFormValues['last_name'],
                        $staffFormValues['position'],
                        $contactNumber,
                        $email,
                        $experience,
                        $specialization,
                        $bio,
                        $staffFormValues['employment_status'],
                        $photoPath
                    );
                    $statement->execute();
                    $staffId = (int) $statement->insert_id;
                    $statement->close();

                    $conn->commit();
                    $transactionStarted = false;
                    header('Location: staff-details.php?id=' . $staffId . '&created=1', true, 303);
                    exit;
                } catch (mysqli_sql_exception $exception) {
                    if ($transactionStarted) {
                        $conn->rollback();
                    }
                    error_log('Pawsome admin staff and account creation failed: ' . $exception->getMessage());
                    if ($photoPath !== null && !staff_remove_profile_photo($photoPath)) {
                        error_log('Pawsome admin staff photo cleanup failed after create error.');
                    }
                    $formError = (int) $exception->getCode() === 1062
                        ? 'That username or email address is already in use.'
                        : 'We could not save this staff profile and account right now. Please try again.';
                }
            }
        }
    }
}

$summary = null;
$staffMembers = [];
$summaryLoadError = false;
$staffLoadError = false;

try {
    $statement = $conn->prepare(
        "SELECT COUNT(*) AS total_staff,
                COALESCE(SUM(employment_status = 'Active'), 0) AS active_staff,
                COALESCE(SUM(employment_status = 'Inactive'), 0) AS inactive_staff,
                COALESCE(SUM(LOWER(position) LIKE '%groomer%'), 0) AS total_groomers
         FROM staff"
    );
    $statement->execute();
    $summary = $statement->get_result()->fetch_assoc();
    $statement->close();
} catch (mysqli_sql_exception $exception) {
    error_log('Pawsome admin staff summary query failed: ' . $exception->getMessage());
    $summaryLoadError = true;
}

try {
    $sql =
        'SELECT staff_id, first_name, last_name, position, contact_number, email,
                employment_status, profile_photo_path,
                (SELECT COUNT(*) FROM pets AS p
                 WHERE p.assigned_staff_id = staff.staff_id) AS assigned_pet_count,
                (SELECT COUNT(DISTINCT p.user_id) FROM pets AS p
                 WHERE p.assigned_staff_id = staff.staff_id) AS assigned_customer_count
         FROM staff';
    $parameters = [];
    $parameterTypes = '';
    if ($searchTerm !== '') {
        $sql .= " WHERE CONCAT_WS(' ', first_name, last_name) LIKE ?
                  OR position LIKE ?
                  OR contact_number LIKE ?
                  OR email LIKE ?";
        $pattern = '%' . $searchTerm . '%';
        $parameters = [$pattern, $pattern, $pattern, $pattern];
        $parameterTypes = 'ssss';
    }
    $sql .= ' ORDER BY (employment_status = \'Active\') DESC, last_name, first_name, staff_id';
    $statement = $conn->prepare($sql);
    if ($parameters) {
        $statement->bind_param($parameterTypes, ...$parameters);
    }
    $statement->execute();
    $staffMembers = $statement->get_result()->fetch_all(MYSQLI_ASSOC);
    $statement->close();
} catch (mysqli_sql_exception $exception) {
    error_log('Pawsome admin staff directory query failed: ' . $exception->getMessage());
    $staffLoadError = true;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Manage Pawsome groomers and staff profiles.">
    <meta name="theme-color" content="#fbf8ff">
    <title>Groomers / Staff | Pawsome Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800;900&family=Nunito:wght@500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/shared/portal.css">
    <link rel="stylesheet" href="../assets/css/admin/dashboard.css">
    <link rel="stylesheet" href="../assets/css/admin/staff.css">
</head>
<body class="customer-app admin-app admin-staff-page">
    <a class="skip-link" href="#admin-main">Skip to content</a>
    <div class="customer-layout admin-layout">
        <?php require __DIR__ . '/../includes/admin_sidebar.php'; ?>
        <div class="customer-main-column">
            <header class="customer-topbar admin-topbar">
                <div>
                    <span class="customer-topbar-label">Pawsome administration</span>
                    <p class="customer-topbar-greeting">Hello, <?= auth_escape($adminFirstName) ?></p>
                </div>
                <form method="post" action="../customer/logout.php">
                    <input type="hidden" name="csrf_token" value="<?= auth_escape($csrfToken) ?>">
                    <button class="button button-primary button-small admin-logout" type="submit">Log out</button>
                </form>
            </header>

            <main class="customer-main admin-main admin-staff-main" id="admin-main">
                <section class="customer-page-heading admin-page-heading">
                    <div>
                        <span class="eyebrow">Admin area</span>
                        <h1>Groomers <span>/ Staff</span></h1>
                        <p>Manage staff profiles and employment status.</p>
                    </div>
                    <button class="button button-primary admin-staff-add" id="add-staff-button" type="button">+ Add Staff</button>
                </section>

                <section class="admin-overview-grid admin-staff-summary-grid" aria-label="Staff summary">
                    <?php
                    $summaryCards = [
                        ['Total Staff', 'total_staff', 'All staff profiles'],
                        ['Active Staff', 'active_staff', 'Currently active'],
                        ['Inactive Staff', 'inactive_staff', 'Not currently active'],
                        ['Total Groomers', 'total_groomers', 'Staff in groomer positions'],
                    ];
                    ?>
                    <?php foreach ($summaryCards as [$label, $key, $description]): ?>
                        <article class="admin-overview-card">
                            <span class="admin-overview-label"><?= auth_escape($label) ?></span>
                            <strong class="admin-overview-value">
                                <?= $summaryLoadError || $summary === null ? '—' : number_format((int) $summary[$key]) ?>
                            </strong>
                            <span class="admin-overview-description"><?= auth_escape($description) ?></span>
                        </article>
                    <?php endforeach; ?>
                </section>
                <?php if ($summaryLoadError): ?>
                    <p class="admin-alert" role="alert">We couldn't load the staff summary. Please try again later.</p>
                <?php endif; ?>

                <section class="admin-panel admin-staff-panel" aria-labelledby="staff-directory-title">
                    <div class="admin-panel-heading admin-staff-panel-heading">
                        <div>
                            <span class="eyebrow">Team directory</span>
                            <h2 id="staff-directory-title">Staff</h2>
                        </div>
                        <form class="admin-staff-search" role="search" method="get" action="staff.php">
                            <label for="staff-search">Search staff</label>
                            <input id="staff-search" name="search" type="search" maxlength="100" value="<?= auth_escape($searchTerm) ?>" placeholder="Name, position, phone, or email">
                            <button class="admin-staff-search-button" type="submit">Search</button>
                        </form>
                    </div>
                    <?php if ($staffLoadError): ?>
                        <p class="admin-panel-message" role="alert">We couldn't load staff right now. Please try again later.</p>
                    <?php elseif (!$staffMembers): ?>
                        <p class="admin-panel-message"><?= $searchTerm === '' ? 'No staff profiles have been added yet.' : 'No staff match your search.' ?></p>
                    <?php else: ?>
                        <div class="admin-table-scroll">
                            <table class="admin-table admin-staff-table">
                                <thead>
                                    <tr>
                                        <th scope="col">Staff Member</th>
                                        <th scope="col">Position</th>
                                        <th scope="col">Contact</th>
                                        <th scope="col">Email</th>
                                        <th scope="col">Employment Status</th>
                                        <th scope="col">Assignments</th>
                                        <th scope="col">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($staffMembers as $staff): ?>
                                        <tr>
                                            <td>
                                                <div class="admin-staff-table-person">
                                                    <?php if (!empty($staff['profile_photo_path'])): ?>
                                                        <img class="admin-staff-table-photo" src="staff-photo.php?id=<?= (int) $staff['staff_id'] ?>" alt="">
                                                    <?php else: ?>
                                                        <span class="admin-staff-table-photo admin-staff-photo-placeholder" aria-hidden="true"><?= auth_escape(strtoupper(substr((string) $staff['first_name'], 0, 1))) ?></span>
                                                    <?php endif; ?>
                                                    <strong><?= auth_escape(trim((string) $staff['first_name'] . ' ' . (string) $staff['last_name'])) ?></strong>
                                                </div>
                                            </td>
                                            <td><?= auth_escape((string) $staff['position']) ?></td>
                                            <td><?= auth_escape((string) ($staff['contact_number'] ?: 'Not provided')) ?></td>
                                            <td><?= auth_escape((string) $staff['email']) ?></td>
                                            <td>
                                                <span class="admin-staff-status <?= $staff['employment_status'] === 'Active' ? 'is-active' : 'is-inactive' ?>">
                                                    <?= auth_escape((string) $staff['employment_status']) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="admin-staff-assignment-summary" data-assignment-summary="<?= (int) $staff['staff_id'] ?>">
                                                    <?php if ((int) $staff['assigned_pet_count'] > 0): ?>
                                                        <?= number_format((int) $staff['assigned_pet_count']) ?> Pets · <?= number_format((int) $staff['assigned_customer_count']) ?> Customers
                                                    <?php else: ?>
                                                        No assignments
                                                    <?php endif; ?>
                                                </div>
                                                <button
                                                    class="admin-staff-assignment-button"
                                                    type="button"
                                                    data-manage-assignments
                                                    data-staff-id="<?= (int) $staff['staff_id'] ?>"
                                                    data-staff-name="<?= auth_escape(trim((string) $staff['first_name'] . ' ' . (string) $staff['last_name'])) ?>"
                                                >Manage Assignments</button>
                                            </td>
                                            <td><a class="admin-staff-details-button" href="staff-details.php?id=<?= (int) $staff['staff_id'] ?>">View Details</a></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </section>
            </main>
        </div>
    </div>

    <dialog class="admin-staff-dialog" id="staff-dialog" aria-labelledby="staff-dialog-title">
        <form class="admin-staff-dialog-form" method="post" action="staff.php" enctype="multipart/form-data">
            <header class="admin-staff-dialog-header">
                <div>
                    <span class="eyebrow">Team directory</span>
                    <h2 id="staff-dialog-title">Add Staff</h2>
                </div>
                <button class="admin-staff-dialog-close" id="close-staff-dialog" type="button" aria-label="Close staff form">&times;</button>
            </header>
            <?php if ($formError !== ''): ?>
                <p class="admin-staff-form-error" role="alert"><?= auth_escape($formError) ?></p>
            <?php endif; ?>
            <input type="hidden" name="csrf_token" value="<?= auth_escape($csrfToken) ?>">
            <input type="hidden" name="action" value="create">
            <div class="admin-staff-form-instructions">Fields marked required must be filled out.</div>
            <?php require __DIR__ . '/../includes/admin_staff_form_fields.php'; ?>
            <section class="admin-staff-credentials" aria-labelledby="staff-credentials-title">
                <div class="admin-staff-credentials-heading">
                    <span class="eyebrow">Staff Portal access</span>
                    <h3 id="staff-credentials-title">Login Credentials</h3>
                </div>
                <div class="admin-staff-form-grid">
                    <div class="admin-staff-form-field">
                        <label for="staff-username">Username</label>
                        <input id="staff-username" name="username" type="text" maxlength="50" autocomplete="username" required value="<?= auth_escape($staffCredentialValues['username']) ?>">
                    </div>
                    <div class="admin-staff-form-field">
                        <label for="staff-password">Password</label>
                        <input id="staff-password" name="password" type="password" minlength="12" maxlength="72" autocomplete="new-password" required>
                    </div>
                    <div class="admin-staff-form-field">
                        <label for="staff-password-confirmation">Confirm password</label>
                        <input id="staff-password-confirmation" name="password_confirmation" type="password" minlength="12" maxlength="72" autocomplete="new-password" required>
                    </div>
                </div>
                <p class="admin-staff-credentials-hint">Use at least 12 characters. Passwords are hashed before storage and are never displayed.</p>
            </section>
            <footer class="admin-staff-dialog-actions">
                <button class="admin-staff-cancel" id="cancel-staff-dialog" type="button">Cancel</button>
                <button class="button button-primary" type="submit">Save Staff</button>
            </footer>
        </form>
    </dialog>

    <dialog class="admin-staff-dialog admin-staff-assignment-dialog" id="assignments-dialog" aria-labelledby="assignments-dialog-title">
        <div class="admin-staff-dialog-form">
            <header class="admin-staff-dialog-header">
                <div>
                    <span class="eyebrow">Team directory</span>
                    <h2 id="assignments-dialog-title">Manage Assignments</h2>
                </div>
                <button class="admin-staff-dialog-close" id="close-assignments-dialog" type="button" aria-label="Close assignment manager">&times;</button>
            </header>
            <div class="admin-assignment-staff-field">
                <label for="assignment-staff-name">Selected staff</label>
                <input id="assignment-staff-name" type="text" readonly>
                <p id="assignment-staff-status"></p>
            </div>
            <p class="admin-assignment-feedback" id="assignment-feedback" role="alert" hidden></p>
            <div class="admin-assignment-layout">
                <section class="admin-assignment-section" aria-labelledby="assignment-customer-title">
                    <div class="admin-assignment-section-heading">
                        <span class="eyebrow">Add or reassign pets</span>
                        <h3 id="assignment-customer-title">Select Customer</h3>
                    </div>
                    <div class="admin-staff-form-field">
                        <label for="assignment-customer-search">Search customers</label>
                        <input id="assignment-customer-search" type="search" maxlength="100" placeholder="Search by name or email" autocomplete="off">
                    </div>
                    <div class="admin-staff-form-field">
                        <label for="assignment-customer">Customer</label>
                        <select id="assignment-customer">
                            <option value="">Search and select a customer</option>
                        </select>
                    </div>
                    <p class="admin-assignment-subtle" id="assignment-customer-feedback" aria-live="polite"></p>
                    <div class="admin-assignment-pets" id="assignment-pets" aria-live="polite">
                        <p class="admin-assignment-empty">Select a customer to see their pets.</p>
                    </div>
                    <p class="admin-assignment-subtle">Selecting a pet assigned to another staff member will reassign it. Other customers’ assignments are not changed.</p>
                </section>
                <section class="admin-assignment-section" aria-labelledby="assignment-current-title">
                    <div class="admin-assignment-section-heading">
                        <span class="eyebrow">Current staff member</span>
                        <h3 id="assignment-current-title">Pet Assignments</h3>
                    </div>
                    <p class="admin-assignment-subtle">Changes are saved together. Remove an assignment here or uncheck it in the customer’s pet list.</p>
                    <div class="admin-assignment-list" id="assignment-current-list" aria-live="polite">
                        <p class="admin-assignment-empty">Loading assignments…</p>
                    </div>
                </section>
            </div>
            <footer class="admin-staff-dialog-actions">
                <button class="admin-staff-cancel" id="cancel-assignments-dialog" type="button">Close</button>
                <button class="button button-primary" id="save-assignments-button" type="button" disabled>Save Assignments</button>
            </footer>
        </div>
    </dialog>

    <script>
    (() => {
        const dialog = document.getElementById('staff-dialog');
        document.getElementById('add-staff-button').addEventListener('click', () => dialog.showModal());
        document.getElementById('close-staff-dialog').addEventListener('click', () => dialog.close());
        document.getElementById('cancel-staff-dialog').addEventListener('click', () => dialog.close());
        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) dialog.close();
        });
        <?php if ($openAddDialog): ?>
        dialog.showModal();
        <?php endif; ?>
    })();
    </script>
    <script>
    (() => {
        const dialog = document.getElementById('assignments-dialog');
        const staffNameField = document.getElementById('assignment-staff-name');
        const staffStatus = document.getElementById('assignment-staff-status');
        const feedback = document.getElementById('assignment-feedback');
        const customerSearch = document.getElementById('assignment-customer-search');
        const customerSelect = document.getElementById('assignment-customer');
        const customerFeedback = document.getElementById('assignment-customer-feedback');
        const petsContainer = document.getElementById('assignment-pets');
        const assignmentsContainer = document.getElementById('assignment-current-list');
        const saveButton = document.getElementById('save-assignments-button');
        const csrfToken = <?= json_encode($csrfToken) ?>;
        const initialAssignments = new Map();
        const pendingAdd = new Set();
        const pendingRemove = new Set();
        const petMetadata = new Map();
        let activeStaffId = 0;
        let activeStaff = null;
        let dialogTrigger = null;
        let customerSearchTimer = null;
        let customerSearchController = null;
        let petRequestController = null;

        const setMessage = (element, message, isError) => {
            element.textContent = message;
            element.hidden = message === '';
            element.classList.toggle('is-error', Boolean(isError && message !== ''));
        };

        const requestJson = async (url, options) => {
            const response = await fetch(url, options);
            let payload;
            try {
                payload = await response.json();
            } catch (error) {
                throw new Error('The server returned an invalid response.');
            }
            if (!response.ok) {
                throw new Error(payload && payload.error ? payload.error : 'The request could not be completed.');
            }
            return payload;
        };

        const updateSaveButton = () => {
            saveButton.disabled = pendingAdd.size === 0 && pendingRemove.size === 0;
        };

        const updateDirectorySummary = () => {
            const summary = document.querySelector('[data-assignment-summary="' + activeStaffId + '"]');
            if (!summary) return;
            const customerIds = new Set();
            let petCount = 0;
            initialAssignments.forEach((assignment, petId) => {
                if (!pendingRemove.has(petId)) {
                    customerIds.add(assignment.customerId);
                    petCount += 1;
                }
            });
            pendingAdd.forEach((petId) => {
                const assignment = petMetadata.get(petId);
                if (assignment) {
                    customerIds.add(assignment.customerId);
                    petCount += 1;
                }
            });
            summary.textContent = petCount > 0
                ? petCount + ' Pets · ' + customerIds.size + ' Customers'
                : 'No assignments';
        };

        const syncPetCheckbox = (petId) => {
            const option = petsContainer.querySelector('[data-assignment-pet-id="' + petId + '"]');
            if (!option) return;
            const checkbox = option.querySelector('input[type="checkbox"]');
            if (!checkbox) return;
            checkbox.checked = pendingAdd.has(petId)
                || (initialAssignments.has(petId) && !pendingRemove.has(petId));
        };

        const renderAssignments = () => {
            assignmentsContainer.replaceChildren();
            if (initialAssignments.size === 0 && pendingAdd.size === 0) {
                const empty = document.createElement('p');
                empty.className = 'admin-assignment-empty';
                empty.textContent = 'No assignments';
                assignmentsContainer.appendChild(empty);
            }

            initialAssignments.forEach((assignment, petId) => {
                const row = document.createElement('div');
                row.className = 'admin-assignment-row';
                const copy = document.createElement('span');
                copy.className = 'admin-assignment-row-copy';
                copy.textContent = assignment.petName + ' · ' + assignment.customerName;
                const state = document.createElement('span');
                state.className = pendingRemove.has(petId) ? 'admin-assignment-state is-pending' : 'admin-assignment-state';
                state.textContent = pendingRemove.has(petId) ? 'Will be removed' : 'Assigned';
                const button = document.createElement('button');
                button.className = 'admin-assignment-remove';
                button.type = 'button';
                button.textContent = pendingRemove.has(petId) ? 'Undo' : 'Remove';
                button.addEventListener('click', () => {
                    if (pendingRemove.has(petId)) {
                        pendingRemove.delete(petId);
                    } else {
                        pendingRemove.add(petId);
                    }
                    syncPetCheckbox(petId);
                    renderAssignments();
                });
                row.append(copy, state, button);
                assignmentsContainer.appendChild(row);
            });

            pendingAdd.forEach((petId) => {
                const assignment = petMetadata.get(petId);
                if (!assignment) return;
                const row = document.createElement('div');
                row.className = 'admin-assignment-row';
                const copy = document.createElement('span');
                copy.className = 'admin-assignment-row-copy';
                copy.textContent = assignment.petName + ' · ' + assignment.customerName;
                const state = document.createElement('span');
                state.className = 'admin-assignment-state is-pending';
                state.textContent = assignment.currentStaffName ? 'Will be reassigned' : 'Will be assigned';
                const button = document.createElement('button');
                button.className = 'admin-assignment-remove';
                button.type = 'button';
                button.textContent = 'Undo';
                button.addEventListener('click', () => {
                    pendingAdd.delete(petId);
                    syncPetCheckbox(petId);
                    renderAssignments();
                });
                row.append(copy, state, button);
                assignmentsContainer.appendChild(row);
            });
            updateSaveButton();
            updateDirectorySummary();
        };

        const renderPets = (pets, customerId, customerName) => {
            petsContainer.replaceChildren();
            if (pets.length === 0) {
                const empty = document.createElement('p');
                empty.className = 'admin-assignment-empty';
                empty.textContent = 'This customer has no registered pets.';
                petsContainer.appendChild(empty);
                return;
            }

            pets.forEach((pet) => {
                const petId = Number(pet.pet_id);
                const assignedStaffId = pet.assigned_staff_id === null ? 0 : Number(pet.assigned_staff_id);
                let currentStaffName = '';
                if (assignedStaffId && assignedStaffId !== activeStaffId) {
                    currentStaffName = [pet.assigned_staff_first_name, pet.assigned_staff_last_name].filter(Boolean).join(' ');
                }
                const metadata = {
                    petId,
                    petName: String(pet.pet_name),
                    customerId: Number(customerId),
                    customerName,
                    currentStaffId: assignedStaffId,
                    currentStaffName
                };
                petMetadata.set(petId, metadata);

                if (assignedStaffId === activeStaffId && !initialAssignments.has(petId)) {
                    initialAssignments.set(petId, metadata);
                    pendingAdd.delete(petId);
                    pendingRemove.delete(petId);
                }

                const label = document.createElement('label');
                label.className = 'admin-assignment-pet-option';
                label.dataset.assignmentPetId = String(petId);
                const checkbox = document.createElement('input');
                checkbox.type = 'checkbox';
                checkbox.checked = pendingAdd.has(petId)
                    || (initialAssignments.has(petId) && !pendingRemove.has(petId));
                checkbox.disabled = !activeStaff.isActive && !initialAssignments.has(petId);
                checkbox.addEventListener('change', () => {
                    if (initialAssignments.has(petId)) {
                        if (checkbox.checked) {
                            pendingRemove.delete(petId);
                        } else {
                            pendingRemove.add(petId);
                        }
                        pendingAdd.delete(petId);
                    } else if (checkbox.checked) {
                        pendingAdd.add(petId);
                    } else {
                        pendingAdd.delete(petId);
                    }
                    renderAssignments();
                });

                const name = document.createElement('span');
                name.className = 'admin-assignment-pet-name';
                name.textContent = metadata.petName;
                label.append(checkbox, name);
                if (currentStaffName) {
                    const note = document.createElement('span');
                    note.className = 'admin-assignment-pet-note';
                    note.textContent = 'Currently assigned to ' + currentStaffName + '. Selecting will reassign.';
                    label.appendChild(note);
                } else if (assignedStaffId === activeStaffId) {
                    const note = document.createElement('span');
                    note.className = 'admin-assignment-pet-note';
                    note.textContent = 'Already assigned to this staff member.';
                    label.appendChild(note);
                }
                petsContainer.appendChild(label);
            });
            renderAssignments();
        };

        const loadCustomers = async (search) => {
            if (customerSearchController) customerSearchController.abort();
            customerSearchController = new AbortController();
            customerSelect.disabled = true;
            customerFeedback.textContent = 'Loading customers…';
            try {
                const url = new URL('staff-assignment-api.php', window.location.href);
                url.searchParams.set('action', 'customers');
                url.searchParams.set('search', search);
                const payload = await requestJson(url, {
                    headers: { Accept: 'application/json' },
                    cache: 'no-store',
                    signal: customerSearchController.signal
                });
                customerSelect.replaceChildren(new Option('Select a customer', ''));
                payload.customers.forEach((customer) => {
                    const name = [customer.first_name, customer.last_name].filter(Boolean).join(' ');
                    customerSelect.add(new Option(name + ' · ' + customer.email, customer.user_id));
                });
                customerFeedback.textContent = payload.customers.length > 0
                    ? 'Select a customer to load only their pets.'
                    : 'No customers matched that search.';
                customerSelect.disabled = false;
            } catch (error) {
                if (error.name !== 'AbortError') {
                    customerFeedback.textContent = error.message;
                    customerSelect.replaceChildren(new Option('Customers could not be loaded', ''));
                    customerSelect.disabled = true;
                }
            }
        };

        const loadCustomerPets = async () => {
            if (petRequestController) petRequestController.abort();
            const customerId = Number(customerSelect.value);
            petsContainer.replaceChildren();
            if (!customerId) {
                const empty = document.createElement('p');
                empty.className = 'admin-assignment-empty';
                empty.textContent = 'Select a customer to see their pets.';
                petsContainer.appendChild(empty);
                return;
            }

            petRequestController = new AbortController();
            petsContainer.setAttribute('aria-busy', 'true');
            const customerName = customerSelect.options[customerSelect.selectedIndex].text.split(' · ')[0];
            const loading = document.createElement('p');
            loading.className = 'admin-assignment-empty';
            loading.textContent = 'Loading pets…';
            petsContainer.appendChild(loading);
            try {
                const url = new URL('staff-assignment-api.php', window.location.href);
                url.searchParams.set('action', 'pets');
                url.searchParams.set('customer_id', String(customerId));
                const payload = await requestJson(url, {
                    headers: { Accept: 'application/json' },
                    cache: 'no-store',
                    signal: petRequestController.signal
                });
                renderPets(payload.pets, customerId, customerName);
            } catch (error) {
                if (error.name !== 'AbortError') {
                    petsContainer.replaceChildren();
                    const message = document.createElement('p');
                    message.className = 'admin-assignment-feedback is-error';
                    message.textContent = error.message;
                    petsContainer.appendChild(message);
                }
            } finally {
                petsContainer.removeAttribute('aria-busy');
            }
        };

        const loadAssignments = async () => {
            setMessage(feedback, '', false);
            initialAssignments.clear();
            pendingAdd.clear();
            pendingRemove.clear();
            petMetadata.clear();
            assignmentsContainer.setAttribute('aria-busy', 'true');
            assignmentsContainer.replaceChildren();
            const loading = document.createElement('p');
            loading.className = 'admin-assignment-empty';
            loading.textContent = 'Loading assignments…';
            assignmentsContainer.appendChild(loading);
            try {
                const url = new URL('staff-assignment-api.php', window.location.href);
                url.searchParams.set('action', 'assignments');
                url.searchParams.set('staff_id', String(activeStaffId));
                const payload = await requestJson(url, {
                    headers: { Accept: 'application/json' },
                    cache: 'no-store'
                });
                activeStaff = {
                    isActive: payload.staff.employment_status === 'Active',
                    name: [payload.staff.first_name, payload.staff.last_name].filter(Boolean).join(' ')
                };
                staffNameField.value = activeStaff.name;
                staffStatus.textContent = activeStaff.isActive
                    ? 'Active staff can receive permanent pet assignments.'
                    : 'Inactive staff cannot receive new assignments. Existing assignments can still be removed.';
                initialAssignments.clear();
                pendingAdd.clear();
                pendingRemove.clear();
                petMetadata.clear();
                payload.assignments.forEach((assignment) => {
                    const petId = Number(assignment.pet_id);
                    const metadata = {
                        petId,
                        petName: String(assignment.pet_name),
                        customerId: Number(assignment.customer_id),
                        customerName: [assignment.customer_first_name, assignment.customer_last_name].filter(Boolean).join(' '),
                        currentStaffId: activeStaffId,
                        currentStaffName: ''
                    };
                    initialAssignments.set(petId, metadata);
                    petMetadata.set(petId, metadata);
                });
                renderAssignments();
                return true;
            } catch (error) {
                setMessage(feedback, error.message, true);
                assignmentsContainer.replaceChildren();
                const message = document.createElement('p');
                message.className = 'admin-assignment-empty';
                message.textContent = 'Current assignments could not be loaded.';
                assignmentsContainer.appendChild(message);
                updateSaveButton();
                return false;
            } finally {
                assignmentsContainer.removeAttribute('aria-busy');
            }
        };

        document.querySelectorAll('[data-manage-assignments]').forEach((button) => {
            button.addEventListener('click', async () => {
                dialogTrigger = button;
                activeStaffId = Number(button.dataset.staffId);
                activeStaff = {
                    isActive: button.closest('tr').querySelector('.admin-staff-status').classList.contains('is-active'),
                    name: button.dataset.staffName
                };
                staffNameField.value = activeStaff.name;
                staffStatus.textContent = '';
                customerSearch.value = '';
                customerSelect.replaceChildren(new Option('Loading customers…', ''));
                customerSelect.disabled = true;
                petsContainer.replaceChildren();
                const empty = document.createElement('p');
                empty.className = 'admin-assignment-empty';
                empty.textContent = 'Select a customer to see their pets.';
                petsContainer.appendChild(empty);
                setMessage(feedback, '', false);
                dialog.showModal();
                await Promise.all([loadAssignments(), loadCustomers('')]);
            });
        });

        customerSearch.addEventListener('input', () => {
            window.clearTimeout(customerSearchTimer);
            customerSearchTimer = window.setTimeout(() => {
                customerSelect.replaceChildren(new Option('Search and select a customer', ''));
                loadCustomers(customerSearch.value.trim());
                loadCustomerPets();
            }, 250);
        });
        customerSelect.addEventListener('change', loadCustomerPets);

        const closeDialog = () => dialog.close();
        document.getElementById('close-assignments-dialog').addEventListener('click', closeDialog);
        document.getElementById('cancel-assignments-dialog').addEventListener('click', closeDialog);
        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) closeDialog();
        });
        dialog.addEventListener('close', () => {
            if (dialogTrigger && dialogTrigger.isConnected) dialogTrigger.focus();
        });

        saveButton.addEventListener('click', async () => {
            const reassignments = Array.from(pendingAdd)
                .map((petId) => petMetadata.get(petId))
                .filter((assignment) => assignment && assignment.currentStaffName);
            if (reassignments.length > 0) {
                const names = reassignments.map((assignment) => assignment.petName).join(', ');
                if (!window.confirm('Reassign ' + names + ' from another staff member?')) return;
            }

            saveButton.disabled = true;
            saveButton.textContent = 'Saving…';
            setMessage(feedback, '', false);
            try {
                const payload = await requestJson('staff-assignment-api.php', {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': csrfToken
                    },
                    body: JSON.stringify({
                        staff_id: activeStaffId,
                        add_pet_ids: Array.from(pendingAdd),
                        remove_pet_ids: Array.from(pendingRemove)
                    })
                });
                if (await loadAssignments()) {
                    setMessage(feedback, payload.message, false);
                    await loadCustomerPets();
                } else {
                    setMessage(feedback, 'Assignments were saved, but the updated list could not be loaded. Reload to verify the changes.', true);
                }
            } catch (error) {
                setMessage(feedback, error.message, true);
            } finally {
                saveButton.textContent = 'Save Assignments';
                updateSaveButton();
            }
        });
    })();
    </script>
</body>
</html>
