<?php
require_once __DIR__ . '/auth.php';

$staffPageTitle = isset($staffPageTitle) && is_string($staffPageTitle) ? $staffPageTitle : 'Staff Portal';
$activeStaffPage = isset($activeStaffPage) && is_string($activeStaffPage) ? $activeStaffPage : '';
$staffFirstName = trim((string) ($_SESSION['first_name'] ?? ''));
$staffLastName = trim((string) ($_SESSION['last_name'] ?? ''));
$staffDisplayName = trim($staffFirstName . ' ' . $staffLastName);
$staffNavigation = [
    'dashboard' => ['Dashboard', 'dashboard.php', '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>'],
    'appointments' => ['My Appointments', 'appointments.php', '<rect x="3" y="5" width="18" height="16" rx="3"/><path d="M7 3v4M17 3v4M3 10h18"/>'],
    'customers' => ['Customers', 'customers.php', '<circle cx="9" cy="8" r="3"/><path d="M3 20v-1a6 6 0 0 1 12 0v1M16 5a3 3 0 0 1 0 6m2 3a5 5 0 0 1 3 5v1"/>'],
    'pets' => ['Pets', 'pets.php', '<path d="M12 15.5c-3.2 0-6.3 2.1-6.3 4.4 0 1.4 1.4 2.1 3 1.5 1.2-.5 2.1-.8 3.3-.8s2.1.3 3.3.8c1.6.6 3-.1 3-1.5 0-2.3-3.1-4.4-6.3-4.4Z"/><ellipse cx="5.5" cy="10" rx="2.4" ry="3.2"/><ellipse cx="9.5" cy="5.7" rx="2.3" ry="3.1"/><ellipse cx="14.5" cy="5.7" rx="2.3" ry="3.1"/><ellipse cx="18.5" cy="10" rx="2.4" ry="3.2"/>'],
    'records' => ['Grooming Records', 'grooming-records.php', '<path d="M8 3h8l2 2h3v16H3V5h3l2-2Z"/><path d="M8 10h8M8 14h8M8 18h5"/>'],
    'schedule' => ['My Schedule', 'schedule.php', '<rect x="3" y="5" width="18" height="16" rx="3"/><path d="M7 3v4M17 3v4M3 10h18M8 14h3m2 0h3m-8 4h3"/>'],
];
$staffCurrentScript = basename((string) ($_SERVER['SCRIPT_NAME'] ?? 'dashboard.php'));
$staffCurrentQuery = $_SERVER['QUERY_STRING'] ?? '';
$staffCurrentHref = $staffCurrentScript
    . (is_string($staffCurrentQuery) && $staffCurrentQuery !== '' ? '?' . $staffCurrentQuery : '');
$staffBreadcrumbLabel = $staffPageTitle;
if ($staffCurrentScript === 'appointment-details.php') {
    $staffBreadcrumbLabel = 'Appointment Details';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Pawsome staff portal for assigned grooming appointments.">
    <meta name="theme-color" content="#fbf8ff">
    <title><?= auth_escape($staffPageTitle) ?> | Pawsome Staff</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800;900&family=Fredoka:wght@500;600;700&family=Nunito:wght@500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/shared/portal.css">
    <link rel="stylesheet" href="../assets/css/customer/customer.css">
    <link rel="stylesheet" href="../assets/css/staff/staff.css">
</head>
<body class="customer-app staff-app" data-staff-id="<?= (int) ($_SESSION['staff_id'] ?? 0) ?>">
    <a class="skip-link" href="#staff-main">Skip to content</a>
    <div class="customer-layout">
        <aside class="customer-sidebar staff-sidebar" aria-label="Staff portal navigation">
            <a class="brand customer-brand" href="dashboard.php" aria-label="Pawsome staff dashboard">
                <span class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 40 40" focusable="false">
                        <path d="M20 31.3c-1.6 0-3.1-1.1-5.4-1.1-2.1 0-3.6 1-5.3.2-2.4-1.2-2.1-4.7.6-7.5 2.4-2.5 6-4.4 10.1-4.4s7.7 1.9 10.1 4.4c2.7 2.8 3 6.3.6 7.5-1.7.8-3.2-.2-5.3-.2-2.3 0-3.8 1.1-5.4 1.1Z" fill="currentColor"/>
                        <ellipse cx="9.8" cy="15.3" rx="3.3" ry="4.3" transform="rotate(-27 9.8 15.3)" fill="currentColor"/>
                        <ellipse cx="17.1" cy="10.6" rx="3.2" ry="4.2" transform="rotate(-10 17.1 10.6)" fill="currentColor"/>
                        <ellipse cx="24.9" cy="10.6" rx="3.2" ry="4.2" transform="rotate(10 24.9 10.6)" fill="currentColor"/>
                        <ellipse cx="32.2" cy="15.3" rx="3.3" ry="4.3" transform="rotate(27 32.2 15.3)" fill="currentColor"/>
                    </svg>
                </span>
                <span class="brand-name">Paw<span>some</span></span>
            </a>
            <span class="staff-nav-heading">Main Navigation</span>
            <nav class="customer-navigation" aria-label="Main navigation">
                <?php foreach ($staffNavigation as $key => [$label, $href, $icon]): ?>
                    <a class="customer-nav-link<?= $activeStaffPage === $key ? ' is-active' : '' ?>" href="<?= auth_escape($href) ?>"<?= $activeStaffPage === $key ? ' aria-current="page"' : '' ?>>
                        <span class="customer-nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><?= $icon ?></svg></span>
                        <span><?= auth_escape($label) ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>
            <div class="customer-sidebar-bottom staff-sidebar-account">
                <span class="staff-nav-heading">Account</span>
                <a class="customer-nav-link<?= $activeStaffPage === 'profile' ? ' is-active' : '' ?>" href="profile.php"<?= $activeStaffPage === 'profile' ? ' aria-current="page"' : '' ?>>
                    <span class="customer-nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21v-1a8 8 0 0 1 16 0v1"/></svg></span>
                    <span>My Profile</span>
                </a>
                <form class="customer-sidebar-logout-form" method="post" action="../customer/logout.php">
                    <input type="hidden" name="csrf_token" value="<?= auth_escape(auth_csrf_token()) ?>">
                    <button class="customer-nav-link customer-sidebar-logout" type="submit">
                        <span class="customer-nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M10 17 15 12 10 7m5 5H3m9-9h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"/></svg></span>
                        <span>Logout</span>
                    </button>
                </form>
            </div>
        </aside>
        <div class="customer-main-column">
            <header class="customer-topbar staff-topbar">
                <nav class="customer-breadcrumb-header" aria-label="Breadcrumb">
                    <ol class="customer-breadcrumb-list">
                        <li><a href="dashboard.php">Dashboard</a></li>
                        <?php if ($activeStaffPage !== 'dashboard'): ?>
                            <li class="customer-breadcrumb-separator" aria-hidden="true">›</li>
                            <li><a href="<?= auth_escape($staffCurrentHref) ?>" aria-current="page"><?= auth_escape($staffBreadcrumbLabel) ?></a></li>
                        <?php endif; ?>
                    </ol>
                </nav>
                <div class="customer-header-actions staff-header-actions">
                    <button class="customer-header-icon-button customer-theme-toggle" type="button" data-staff-theme-toggle aria-label="Switch to dark mode" title="Switch to dark mode">
                        <svg viewBox="0 0 24 24" aria-hidden="true" data-theme-icon="moon"><path d="M20.2 15.1A8.5 8.5 0 0 1 8.9 3.8 8.7 8.7 0 1 0 20.2 15.1Z"></path></svg>
                        <svg viewBox="0 0 24 24" aria-hidden="true" data-theme-icon="sun" hidden><circle cx="12" cy="12" r="4"></circle><path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"></path></svg>
                    </button>
                    <a class="customer-profile-chip staff-profile-chip" href="profile.php">
                        <span class="customer-profile-chip-avatar" aria-hidden="true"><svg viewBox="0 0 32 32"><circle cx="16" cy="16" r="15" fill="currentColor"/><circle cx="16" cy="12" r="5" fill="#fff"/><path d="M6.5 27c1-5.1 4.5-8 9.5-8s8.5 2.9 9.5 8" fill="#fff"/></svg></span>
                        <span class="customer-profile-chip-copy"><small>Staff Portal</small><strong><?= auth_escape($staffDisplayName !== '' ? $staffDisplayName : 'My Profile') ?></strong></span>
                    </a>
                </div>
            </header>
            <main class="customer-main staff-main" id="staff-main">
