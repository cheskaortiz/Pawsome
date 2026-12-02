<?php
require_once __DIR__ . '/../includes/auth.php';
auth_require_staff();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/activity_log.php';

$staffId = (int) $_SESSION['staff_id'];
$userId = (int) $_SESSION['user_id'];
$staffPageTitle = 'My Profile';
$activeStaffPage = 'profile';
$profile = null;
$profileValues = [
    'first_name' => (string) ($_SESSION['first_name'] ?? ''),
    'last_name' => (string) ($_SESSION['last_name'] ?? ''),
    'phone' => '',
];
$pageError = '';
$notice = auth_take_flash('staff_profile_notice');
$profileLoadError = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!auth_csrf_is_valid($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        exit('Your session expired. Reload the page and try again.');
    }

    $profileValues = [
        'first_name' => trim(auth_post_string('first_name')),
        'last_name' => trim(auth_post_string('last_name')),
        'phone' => trim(auth_post_string('phone')),
    ];
    if (
        $profileValues['first_name'] === ''
        || auth_string_length($profileValues['first_name']) > 100
        || $profileValues['last_name'] === ''
        || auth_string_length($profileValues['last_name']) > 100
        || auth_string_length($profileValues['phone']) > 20
    ) {
        $pageError = 'Enter a first name and last name, and keep the phone number within 20 characters.';
    } else {
        $phone = $profileValues['phone'] === '' ? null : $profileValues['phone'];
        $transactionStarted = false;
        try {
            $conn->begin_transaction();
            $transactionStarted = true;
            $statement = $conn->prepare(
                "SELECT u.first_name, u.last_name, u.email, u.username, u.phone,
                        s.position, s.experience, s.specialization
                 FROM users AS u
                 INNER JOIN staff AS s ON s.user_id = u.user_id
                 WHERE u.user_id = ? AND s.staff_id = ? AND u.role = 'staff'
                 FOR UPDATE"
            );
            $statement->bind_param('ii', $userId, $staffId);
            $statement->execute();
            $currentProfile = $statement->get_result()->fetch_assoc();
            $statement->close();
            if (!$currentProfile) {
                $conn->rollback();
                $transactionStarted = false;
                http_response_code(404);
                exit('Your staff profile could not be found.');
            }

            $changedFields = [];
            foreach (['first_name', 'last_name'] as $field) {
                if ((string) $currentProfile[$field] !== $profileValues[$field]) {
                    $changedFields[] = $field;
                }
            }
            if ((string) ($currentProfile['phone'] ?? '') !== (string) ($phone ?? '')) {
                $changedFields[] = 'phone';
            }

            if ($changedFields !== []) {
                $statement = $conn->prepare(
                    "UPDATE users
                     SET first_name = ?, last_name = ?, phone = ?
                     WHERE user_id = ? AND role = 'staff'"
                );
                $statement->bind_param(
                    'sssi',
                    $profileValues['first_name'],
                    $profileValues['last_name'],
                    $phone,
                    $userId
                );
                $statement->execute();
                $statement->close();

                $statement = $conn->prepare(
                    'UPDATE staff
                     SET first_name = ?, last_name = ?, contact_number = ?
                     WHERE staff_id = ? AND user_id = ?'
                );
                $statement->bind_param(
                    'sssii',
                    $profileValues['first_name'],
                    $profileValues['last_name'],
                    $phone,
                    $staffId,
                    $userId
                );
                $statement->execute();
                $statement->close();

                activity_log_current_user(
                    $conn,
                    'account.updated',
                    'Updated their staff profile.',
                    ['account_id' => $userId, 'changed_fields' => $changedFields]
                );
            }

            $conn->commit();
            $transactionStarted = false;
            $_SESSION['first_name'] = $profileValues['first_name'];
            $_SESSION['last_name'] = $profileValues['last_name'];
            auth_set_flash('staff_profile_notice', 'Your profile was saved.');
            header('Location: profile.php', true, 303);
            exit;
        } catch (mysqli_sql_exception $exception) {
            if ($transactionStarted) {
                $conn->rollback();
            }
            error_log('Pawsome staff profile update failed: ' . $exception->getMessage());
            $pageError = 'We could not save your profile right now. Please try again.';
        }
    }
}

try {
    $statement = $conn->prepare(
        "SELECT u.first_name, u.last_name, u.email, u.username, u.phone,
                s.position, s.experience, s.specialization
         FROM users AS u
         INNER JOIN staff AS s ON s.user_id = u.user_id
         WHERE u.user_id = ? AND s.staff_id = ? AND u.role = 'staff'
         LIMIT 1"
    );
    $statement->bind_param('ii', $userId, $staffId);
    $statement->execute();
    $profile = $statement->get_result()->fetch_assoc();
    $statement->close();
} catch (mysqli_sql_exception $exception) {
    error_log('Pawsome staff profile query failed: ' . $exception->getMessage());
    $profileLoadError = true;
}

if (!$profile && !$profileLoadError) {
    http_response_code(404);
    exit('Your staff profile could not be found.');
}
if ($profile && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $profileValues = [
        'first_name' => (string) $profile['first_name'],
        'last_name' => (string) $profile['last_name'],
        'phone' => (string) ($profile['phone'] ?? ''),
    ];
}

require __DIR__ . '/../includes/staff_header.php';
?>
<section class="staff-page-heading">
    <div>
        <span class="eyebrow">Account</span>
        <h1>My <span>Profile</span></h1>
        <p>Update your own contact details. Your role and portal permissions are managed by Admin.</p>
    </div>
</section>

<?php if ($notice !== null): ?><p class="staff-feedback" role="status"><?= auth_escape($notice) ?></p><?php endif; ?>
<?php if ($pageError !== ''): ?><p class="staff-feedback staff-feedback--error" role="alert"><?= auth_escape($pageError) ?></p><?php endif; ?>
<?php if ($profileLoadError): ?>
    <p class="staff-feedback staff-feedback--error" role="alert">We couldn’t load your profile. Please try again later.</p>
<?php elseif ($profile): ?>
    <section class="staff-panel" aria-labelledby="staff-profile-form-title">
        <div class="staff-panel-heading">
            <div><span class="eyebrow">Personal information</span><h2 id="staff-profile-form-title">Profile Details</h2></div>
        </div>
        <form class="staff-form-grid" method="post" action="profile.php">
            <input type="hidden" name="csrf_token" value="<?= auth_escape(auth_csrf_token()) ?>">
            <label>
                First name
                <input type="text" name="first_name" maxlength="100" autocomplete="given-name" value="<?= auth_escape($profileValues['first_name']) ?>" required>
            </label>
            <label>
                Last name
                <input type="text" name="last_name" maxlength="100" autocomplete="family-name" value="<?= auth_escape($profileValues['last_name']) ?>" required>
            </label>
            <label>
                Email
                <input type="email" value="<?= auth_escape((string) $profile['email']) ?>" readonly>
            </label>
            <label>
                Username
                <input type="text" value="<?= auth_escape((string) $profile['username']) ?>" readonly>
            </label>
            <label>
                Phone
                <input type="tel" name="phone" maxlength="20" autocomplete="tel" value="<?= auth_escape($profileValues['phone']) ?>">
            </label>
            <label>
                Position
                <input type="text" value="<?= auth_escape((string) $profile['position']) ?>" readonly>
            </label>
            <label>
                Experience
                <input type="text" value="<?= auth_escape((string) ($profile['experience'] ?: 'Not provided')) ?>" readonly>
            </label>
            <label>
                Specialization
                <input type="text" value="<?= auth_escape((string) ($profile['specialization'] ?: 'Not provided')) ?>" readonly>
            </label>
            <div class="staff-actions"><button class="staff-button" type="submit">Save profile</button></div>
        </form>
    </section>
<?php endif; ?>
<?php require __DIR__ . '/../includes/staff_footer.php'; ?>
