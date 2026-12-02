<?php
require_once __DIR__ . '/../includes/auth.php';
auth_require_admin();
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$respond = static function (int $status, array $payload): void {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
};

$parseId = static function ($value): ?int {
    if (!is_int($value) && !is_string($value)) {
        return null;
    }
    $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $id === false ? null : (int) $id;
};

$parseIdList = static function ($value) use ($parseId): ?array {
    if (!is_array($value) || count($value) > 500) {
        return null;
    }
    $ids = [];
    foreach ($value as $item) {
        $id = $parseId($item);
        if ($id === null || isset($ids[$id])) {
            return null;
        }
        $ids[$id] = $id;
    }
    return array_values($ids);
};

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? '';
    try {
        if ($action === 'customers') {
            $search = $_GET['search'] ?? '';
            if (!is_string($search) || auth_string_length(trim($search)) > 100) {
                $respond(400, ['error' => 'Enter a valid customer search.']);
            }
            $pattern = '%' . trim($search) . '%';
            $statement = $conn->prepare(
                "SELECT user_id, first_name, last_name, email
                 FROM users
                 WHERE role = 'customer'
                   AND (CONCAT_WS(' ', first_name, last_name) LIKE ? OR email LIKE ?)
                 ORDER BY last_name, first_name, user_id
                 LIMIT 25"
            );
            $statement->bind_param('ss', $pattern, $pattern);
            $statement->execute();
            $customers = $statement->get_result()->fetch_all(MYSQLI_ASSOC);
            $statement->close();
            $respond(200, ['customers' => $customers]);
        }

        if ($action === 'pets') {
            $customerId = $parseId($_GET['customer_id'] ?? null);
            if ($customerId === null) {
                $respond(400, ['error' => 'Choose a valid customer.']);
            }
            $statement = $conn->prepare(
                "SELECT user_id FROM users WHERE user_id = ? AND role = 'customer' LIMIT 1"
            );
            $statement->bind_param('i', $customerId);
            $statement->execute();
            $customerExists = $statement->get_result()->fetch_assoc() !== null;
            $statement->close();
            if (!$customerExists) {
                $respond(404, ['error' => 'Customer not found.']);
            }

            $statement = $conn->prepare(
                'SELECT p.pet_id, p.pet_name, p.assigned_staff_id,
                        s.first_name AS assigned_staff_first_name,
                        s.last_name AS assigned_staff_last_name
                 FROM pets AS p
                 LEFT JOIN staff AS s ON s.staff_id = p.assigned_staff_id
                 WHERE p.user_id = ?
                 ORDER BY p.pet_name, p.pet_id'
            );
            $statement->bind_param('i', $customerId);
            $statement->execute();
            $pets = $statement->get_result()->fetch_all(MYSQLI_ASSOC);
            $statement->close();
            $respond(200, ['pets' => $pets]);
        }

        if ($action === 'assignments') {
            $staffId = $parseId($_GET['staff_id'] ?? null);
            if ($staffId === null) {
                $respond(400, ['error' => 'Choose a valid staff member.']);
            }
            $statement = $conn->prepare(
                'SELECT staff_id, first_name, last_name, employment_status
                 FROM staff WHERE staff_id = ? LIMIT 1'
            );
            $statement->bind_param('i', $staffId);
            $statement->execute();
            $staff = $statement->get_result()->fetch_assoc();
            $statement->close();
            if (!$staff) {
                $respond(404, ['error' => 'Staff member not found.']);
            }

            $statement = $conn->prepare(
                "SELECT p.pet_id, p.pet_name, u.user_id AS customer_id,
                        u.first_name AS customer_first_name, u.last_name AS customer_last_name
                 FROM pets AS p
                 INNER JOIN users AS u ON u.user_id = p.user_id AND u.role = 'customer'
                 WHERE p.assigned_staff_id = ?
                 ORDER BY u.last_name, u.first_name, p.pet_name, p.pet_id"
            );
            $statement->bind_param('i', $staffId);
            $statement->execute();
            $assignments = $statement->get_result()->fetch_all(MYSQLI_ASSOC);
            $statement->close();
            $respond(200, ['staff' => $staff, 'assignments' => $assignments]);
        }

        $respond(400, ['error' => 'Choose a valid assignment action.']);
    } catch (mysqli_sql_exception $exception) {
        error_log('Pawsome staff assignment lookup failed: ' . $exception->getMessage());
        $respond(500, ['error' => 'Assignments could not be loaded. Please try again.']);
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: GET, POST');
    $respond(405, ['error' => 'This request method is not supported.']);
}

if (!auth_csrf_is_valid($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    $respond(400, ['error' => 'Your session expired. Reload the page and try again.']);
}

$requestBody = file_get_contents('php://input');
$payload = is_string($requestBody) ? json_decode($requestBody, true) : null;
if (!is_array($payload)) {
    $respond(400, ['error' => 'Submit valid assignment changes.']);
}

$staffId = $parseId($payload['staff_id'] ?? null);
$addPetIds = $parseIdList($payload['add_pet_ids'] ?? null);
$removePetIds = $parseIdList($payload['remove_pet_ids'] ?? null);
if ($staffId === null || $addPetIds === null || $removePetIds === null) {
    $respond(400, ['error' => 'Submit valid staff and pet selections.']);
}
if (array_intersect($addPetIds, $removePetIds)) {
    $respond(400, ['error' => 'A pet cannot be added and removed in the same request.']);
}

$transactionStarted = false;
try {
    $conn->begin_transaction();
    $transactionStarted = true;

    $statement = $conn->prepare(
        'SELECT employment_status FROM staff WHERE staff_id = ? FOR UPDATE'
    );
    $statement->bind_param('i', $staffId);
    $statement->execute();
    $staff = $statement->get_result()->fetch_assoc();
    $statement->close();
    if (!$staff) {
        $conn->rollback();
        $transactionStarted = false;
        $respond(404, ['error' => 'Staff member not found.']);
    }

    $petIds = array_values(array_unique(array_merge($addPetIds, $removePetIds)));
    $petRows = [];
    if ($petIds) {
        $placeholders = implode(',', array_fill(0, count($petIds), '?'));
        $types = str_repeat('i', count($petIds));
        $statement = $conn->prepare(
            "SELECT p.pet_id, p.assigned_staff_id, u.role
             FROM pets AS p
             INNER JOIN users AS u ON u.user_id = p.user_id
             WHERE p.pet_id IN ($placeholders)
             FOR UPDATE"
        );
        $statement->bind_param($types, ...$petIds);
        $statement->execute();
        $rows = $statement->get_result()->fetch_all(MYSQLI_ASSOC);
        $statement->close();
        foreach ($rows as $row) {
            $petRows[(int) $row['pet_id']] = $row;
        }
        if (count($petRows) !== count($petIds)) {
            $conn->rollback();
            $transactionStarted = false;
            $respond(404, ['error' => 'One or more selected pets could not be found.']);
        }
    }

    foreach ($addPetIds as $petId) {
        if ($petRows[$petId]['role'] !== 'customer') {
            $conn->rollback();
            $transactionStarted = false;
            $respond(400, ['error' => 'Only customer pets can be assigned.']);
        }
        if (
            $staff['employment_status'] !== 'Active'
            && (int) ($petRows[$petId]['assigned_staff_id'] ?? 0) !== $staffId
        ) {
            $conn->rollback();
            $transactionStarted = false;
            $respond(409, ['error' => 'Inactive staff cannot receive new or reassigned pets.']);
        }
    }

    if ($removePetIds) {
        $placeholders = implode(',', array_fill(0, count($removePetIds), '?'));
        $types = 'i' . str_repeat('i', count($removePetIds));
        $parameters = array_merge([$staffId], $removePetIds);
        $statement = $conn->prepare(
            "UPDATE pets SET assigned_staff_id = NULL
             WHERE assigned_staff_id = ? AND pet_id IN ($placeholders)"
        );
        $statement->bind_param($types, ...$parameters);
        $statement->execute();
        $statement->close();
    }

    if ($addPetIds) {
        $statement = $conn->prepare(
            'UPDATE pets SET assigned_staff_id = ? WHERE pet_id = ?'
        );
        foreach ($addPetIds as $petId) {
            $statement->bind_param('ii', $staffId, $petId);
            $statement->execute();
        }
        $statement->close();
    }

    $conn->commit();
    $transactionStarted = false;
    $respond(200, ['message' => 'Staff assignments saved.']);
} catch (mysqli_sql_exception $exception) {
    if ($transactionStarted) {
        $conn->rollback();
    }
    error_log('Pawsome staff assignment save failed: ' . $exception->getMessage());
    $respond(500, ['error' => 'Assignments could not be saved. Please try again.']);
}
