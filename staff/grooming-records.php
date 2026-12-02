<?php
require_once __DIR__ . '/../includes/auth.php';
auth_require_staff();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/activity_log.php';

$staffId = (int) $_SESSION['staff_id'];
$userId = (int) $_SESSION['user_id'];
$staffPageTitle = 'Grooming Records';
$activeStaffPage = 'records';
$manilaTimezone = new DateTimeZone('Asia/Manila');
$today = (new DateTimeImmutable('now', $manilaTimezone))->format('Y-m-d');
$editRecordId = 0;
$selectedAppointmentId = 0;
$editRecord = null;
$records = [];
$eligibleAppointments = [];
$loadError = false;
$pageError = '';
$notice = auth_take_flash('staff_record_notice');
$errorNotice = auth_take_flash('staff_record_error');
$recordFormValues = ['grooming_date' => $today, 'grooming_notes' => ''];

$isValidDate = static function (string $date) use ($manilaTimezone): bool {
    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date, $manilaTimezone);
    $errors = DateTimeImmutable::getLastErrors();
    return $parsed !== false
        && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))
        && $parsed->format('Y-m-d') === $date;
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!auth_csrf_is_valid($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        exit('Your session expired. Reload the page and try again.');
    }

    $action = auth_post_string('action');
    $recordFormValues['grooming_date'] = trim(auth_post_string('grooming_date'));
    $recordFormValues['grooming_notes'] = trim(auth_post_string('grooming_notes'));
    $selectedAppointmentId = filter_var(
        auth_post_string('appointment_id'),
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    ) ?: 0;
    $editRecordId = filter_var(
        auth_post_string('record_id'),
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    ) ?: 0;
    $servicePerformed = auth_post_string('service_performed') === 'yes';

    if (
        !in_array($action, ['create_record', 'update_record'], true)
        || ($action === 'update_record' && $editRecordId < 1)
        || ($action === 'create_record' && $selectedAppointmentId < 1)
        || !$isValidDate($recordFormValues['grooming_date'])
        || $recordFormValues['grooming_date'] > $today
        || auth_string_length($recordFormValues['grooming_notes']) > 10000
        || ($action === 'create_record' && !$servicePerformed)
    ) {
        $pageError = 'Choose an assigned appointment, confirm the service when creating a record, and enter a valid grooming date and notes.';
    } else {
        $transactionStarted = false;
        try {
            $conn->begin_transaction();
            $transactionStarted = true;

            if ($action === 'create_record') {
                $statement = $conn->prepare(
                    "SELECT a.appointment_id, a.pet_id, a.status
                     FROM appointments AS a
                     INNER JOIN pets AS p ON p.pet_id = a.pet_id AND p.user_id = a.user_id
                     INNER JOIN users AS u ON u.user_id = a.user_id AND u.role = 'customer'
                     WHERE a.appointment_id = ? AND a.assigned_staff_id = ?
                       AND a.status IN ('In Progress', 'Ready for Pickup', 'Completed')
                     FOR UPDATE"
                );
                $statement->bind_param('ii', $selectedAppointmentId, $staffId);
                $statement->execute();
                $eligibleAppointment = $statement->get_result()->fetch_assoc();
                $statement->close();
                if (!$eligibleAppointment) {
                    $conn->rollback();
                    $transactionStarted = false;
                    $pageError = 'That appointment is not assigned to you or is not eligible for a grooming record.';
                } else {
                    $statement = $conn->prepare(
                        'SELECT record_id FROM grooming_records WHERE appointment_id = ? LIMIT 1 FOR UPDATE'
                    );
                    $statement->bind_param('i', $selectedAppointmentId);
                    $statement->execute();
                    $existingRecord = $statement->get_result()->fetch_assoc();
                    $statement->close();
                    if ($existingRecord) {
                        $conn->rollback();
                        $transactionStarted = false;
                        $pageError = 'A grooming record already exists for this appointment.';
                    } else {
                        $notesValue = $recordFormValues['grooming_notes'] === '' ? null : $recordFormValues['grooming_notes'];
                        $petId = (int) $eligibleAppointment['pet_id'];
                        $statement = $conn->prepare(
                            'INSERT INTO grooming_records
                                (appointment_id, pet_id, groomer_id, grooming_date, grooming_notes)
                             VALUES (?, ?, ?, ?, ?)'
                        );
                        $statement->bind_param(
                            'iiiss',
                            $selectedAppointmentId,
                            $petId,
                            $userId,
                            $recordFormValues['grooming_date'],
                            $notesValue
                        );
                        $statement->execute();
                        $newRecordId = (int) $conn->insert_id;
                        $statement->close();
                        activity_log_current_user(
                            $conn,
                            'grooming_record.created',
                            'Created grooming record #' . $newRecordId . ' for appointment #' . $selectedAppointmentId . '.',
                            [
                                'record_id' => $newRecordId,
                                'appointment_id' => $selectedAppointmentId,
                                'pet_id' => $petId,
                                'grooming_date' => $recordFormValues['grooming_date'],
                            ]
                        );
                        $conn->commit();
                        $transactionStarted = false;
                        auth_set_flash('staff_record_notice', 'The grooming record was created.');
                        header('Location: grooming-records.php', true, 303);
                        exit;
                    }
                }
            } else {
                $statement = $conn->prepare(
                    "SELECT gr.record_id, gr.appointment_id, gr.pet_id
                     FROM grooming_records AS gr
                     INNER JOIN appointments AS a ON a.appointment_id = gr.appointment_id
                     WHERE gr.record_id = ? AND a.assigned_staff_id = ?
                     FOR UPDATE"
                );
                $statement->bind_param('ii', $editRecordId, $staffId);
                $statement->execute();
                $ownedRecord = $statement->get_result()->fetch_assoc();
                $statement->close();
                if (!$ownedRecord) {
                    $conn->rollback();
                    $transactionStarted = false;
                    http_response_code(404);
                    exit('Grooming record not found.');
                }

                $notesValue = $recordFormValues['grooming_notes'] === '' ? null : $recordFormValues['grooming_notes'];
                $statement = $conn->prepare(
                    'UPDATE grooming_records
                     SET grooming_date = ?, grooming_notes = ?
                     WHERE record_id = ? AND appointment_id = ?'
                );
                $statement->bind_param(
                    'ssii',
                    $recordFormValues['grooming_date'],
                    $notesValue,
                    $editRecordId,
                    $ownedRecord['appointment_id']
                );
                $statement->execute();
                $statement->close();
                activity_log_current_user(
                    $conn,
                    'grooming_record.updated',
                    'Updated grooming record #' . $editRecordId . '.',
                    [
                        'record_id' => $editRecordId,
                        'appointment_id' => (int) $ownedRecord['appointment_id'],
                        'grooming_date' => $recordFormValues['grooming_date'],
                    ]
                );
                $conn->commit();
                $transactionStarted = false;
                auth_set_flash('staff_record_notice', 'The grooming record was updated.');
                header('Location: grooming-records.php', true, 303);
                exit;
            }
        } catch (mysqli_sql_exception $exception) {
            if ($transactionStarted) {
                $conn->rollback();
            }
            error_log('Pawsome staff grooming record save failed: ' . $exception->getMessage());
            $pageError = (int) $exception->getCode() === 1062
                ? 'A grooming record already exists for this appointment.'
                : 'We could not save the grooming record right now. Please try again.';
        }
    }
}

$rawEditRecordId = $_GET['edit'] ?? '';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && is_string($rawEditRecordId) && $rawEditRecordId !== '') {
    $editRecordId = filter_var($rawEditRecordId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
    if ($editRecordId < 1) {
        http_response_code(404);
        exit('Grooming record not found.');
    }
}
if ($editRecordId > 0) {
    try {
        $statement = $conn->prepare(
            "SELECT gr.record_id, gr.appointment_id, gr.grooming_date, gr.grooming_notes,
                    p.pet_name, u.first_name AS customer_first_name, u.last_name AS customer_last_name
             FROM grooming_records AS gr
             INNER JOIN appointments AS a ON a.appointment_id = gr.appointment_id
             INNER JOIN pets AS p ON p.pet_id = gr.pet_id AND p.user_id = a.user_id
             INNER JOIN users AS u ON u.user_id = a.user_id AND u.role = 'customer'
             WHERE gr.record_id = ? AND a.assigned_staff_id = ?
             LIMIT 1"
        );
        $statement->bind_param('ii', $editRecordId, $staffId);
        $statement->execute();
        $editRecord = $statement->get_result()->fetch_assoc();
        $statement->close();
    } catch (mysqli_sql_exception $exception) {
        error_log('Pawsome staff grooming record detail query failed: ' . $exception->getMessage());
        $loadError = true;
    }
    if (!$editRecord && !$loadError) {
        http_response_code(404);
        exit('Grooming record not found.');
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $editRecord) {
        $recordFormValues['grooming_date'] = (string) $editRecord['grooming_date'];
        $recordFormValues['grooming_notes'] = (string) ($editRecord['grooming_notes'] ?? '');
    }
}

try {
    $statement = $conn->prepare(
        "SELECT a.appointment_id, a.appointment_date, a.appointment_time,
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
           AND a.status IN ('In Progress', 'Ready for Pickup', 'Completed')
           AND NOT EXISTS (
               SELECT 1 FROM grooming_records AS gr WHERE gr.appointment_id = a.appointment_id
           )
         ORDER BY a.appointment_date ASC, a.appointment_time ASC, a.appointment_id ASC"
    );
    $statement->bind_param('i', $staffId);
    $statement->execute();
    $eligibleAppointments = $statement->get_result()->fetch_all(MYSQLI_ASSOC);
    $statement->close();

    $statement = $conn->prepare(
        "SELECT gr.record_id, gr.appointment_id, gr.grooming_date, gr.grooming_notes,
                p.pet_name, u.first_name AS customer_first_name, u.last_name AS customer_last_name,
                CASE
                    WHEN s.category IN ('Basic Groom', 'Premium Groom')
                    THEN CONCAT_WS(' - ', s.category, s.service_name)
                    ELSE s.service_name
                END AS service_display_name
         FROM grooming_records AS gr
         INNER JOIN appointments AS a ON a.appointment_id = gr.appointment_id
         INNER JOIN pets AS p ON p.pet_id = gr.pet_id AND p.user_id = a.user_id
         INNER JOIN users AS u ON u.user_id = a.user_id AND u.role = 'customer'
         INNER JOIN services AS s ON s.service_id = a.service_id
         WHERE a.assigned_staff_id = ?
         ORDER BY gr.grooming_date DESC, gr.record_id DESC"
    );
    $statement->bind_param('i', $staffId);
    $statement->execute();
    $records = $statement->get_result()->fetch_all(MYSQLI_ASSOC);
    $statement->close();
} catch (mysqli_sql_exception $exception) {
    error_log('Pawsome staff grooming records query failed: ' . $exception->getMessage());
    $loadError = true;
}

if ($selectedAppointmentId === 0 && isset($_GET['appointment_id']) && is_string($_GET['appointment_id'])) {
    $selectedAppointmentId = filter_var($_GET['appointment_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
}

require __DIR__ . '/../includes/staff_header.php';
?>
<section class="staff-page-heading">
    <div>
        <span class="eyebrow">Assigned appointments</span>
        <h1>Grooming <span>Records</span></h1>
        <p>Create or update grooming records only for appointments assigned to you.</p>
    </div>
</section>

<?php if ($notice !== null): ?><p class="staff-feedback" role="status"><?= auth_escape($notice) ?></p><?php endif; ?>
<?php if ($errorNotice !== null): ?><p class="staff-feedback staff-feedback--error" role="alert"><?= auth_escape($errorNotice) ?></p><?php endif; ?>
<?php if ($pageError !== ''): ?><p class="staff-feedback staff-feedback--error" role="alert"><?= auth_escape($pageError) ?></p><?php endif; ?>

<?php if ($editRecord): ?>
    <section class="staff-panel" aria-labelledby="edit-record-title">
        <div class="staff-panel-heading">
            <div><span class="eyebrow">Appointment #<?= (int) $editRecord['appointment_id'] ?></span><h2 id="edit-record-title">Update Grooming Record</h2></div>
            <a class="staff-button-secondary" href="grooming-records.php">Cancel</a>
        </div>
        <p class="staff-empty-state"><?= auth_escape((string) $editRecord['pet_name']) ?> · <?= auth_escape(trim((string) $editRecord['customer_first_name'] . ' ' . (string) $editRecord['customer_last_name'])) ?></p>
        <form class="staff-form-grid" method="post" action="grooming-records.php">
            <input type="hidden" name="csrf_token" value="<?= auth_escape(auth_csrf_token()) ?>">
            <input type="hidden" name="action" value="update_record">
            <input type="hidden" name="record_id" value="<?= (int) $editRecord['record_id'] ?>">
            <label>
                Grooming date
                <input type="date" name="grooming_date" value="<?= auth_escape($recordFormValues['grooming_date']) ?>" max="<?= auth_escape($today) ?>" required>
            </label>
            <label>
                Grooming notes and observations
                <textarea name="grooming_notes" maxlength="10000"><?= auth_escape($recordFormValues['grooming_notes']) ?></textarea>
            </label>
            <div class="staff-actions"><button class="staff-button" type="submit">Save record</button></div>
        </form>
    </section>
<?php elseif ($eligibleAppointments): ?>
    <section class="staff-panel" aria-labelledby="create-record-title">
        <div class="staff-panel-heading">
            <div><span class="eyebrow">Service completed</span><h2 id="create-record-title">Create Grooming Record</h2></div>
        </div>
        <form class="staff-form-grid" method="post" action="grooming-records.php">
            <input type="hidden" name="csrf_token" value="<?= auth_escape(auth_csrf_token()) ?>">
            <input type="hidden" name="action" value="create_record">
            <label>
                Assigned appointment
                <select name="appointment_id" required>
                    <option value="">Choose an appointment</option>
                    <?php foreach ($eligibleAppointments as $appointment): ?>
                        <?php
                        $appointmentDate = new DateTimeImmutable(
                            (string) $appointment['appointment_date'] . ' ' . (string) $appointment['appointment_time'],
                            $manilaTimezone
                        );
                        $customerName = trim((string) $appointment['customer_first_name'] . ' ' . (string) $appointment['customer_last_name']);
                        ?>
                        <option value="<?= (int) $appointment['appointment_id'] ?>"<?= $selectedAppointmentId === (int) $appointment['appointment_id'] ? ' selected' : '' ?>>
                            #<?= (int) $appointment['appointment_id'] ?> · <?= auth_escape((string) $appointment['pet_name']) ?> · <?= auth_escape($customerName) ?> · <?= auth_escape($appointmentDate->format('M j, Y g:i A')) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                Grooming date
                <input type="date" name="grooming_date" value="<?= auth_escape($recordFormValues['grooming_date']) ?>" max="<?= auth_escape($today) ?>" required>
            </label>
            <label>
                Grooming notes and observations
                <textarea name="grooming_notes" maxlength="10000"><?= auth_escape($recordFormValues['grooming_notes']) ?></textarea>
            </label>
            <label class="staff-record-confirm">
                <input type="checkbox" name="service_performed" value="yes" required>
                I confirm the grooming service has actually been performed.
            </label>
            <div class="staff-actions"><button class="staff-button" type="submit">Create record</button></div>
        </form>
    </section>
<?php else: ?>
    <p class="staff-empty-state">No assigned In Progress, Ready for Pickup, or Completed appointments are currently eligible for a new grooming record.</p>
<?php endif; ?>

<section class="staff-panel" aria-labelledby="staff-record-list-title">
    <div class="staff-panel-heading"><div><span class="eyebrow">Your assigned appointments</span><h2 id="staff-record-list-title">Existing Records</h2></div></div>
    <?php if ($loadError): ?>
        <p class="staff-feedback staff-feedback--error" role="alert">We couldn’t load grooming records. Please try again later.</p>
    <?php elseif (!$records): ?>
        <p class="staff-empty-state">No grooming records are associated with your assigned appointments yet.</p>
    <?php else: ?>
        <div class="staff-table-scroll">
            <table class="staff-table">
                <thead><tr><th scope="col">Record</th><th scope="col">Grooming Date</th><th scope="col">Pet</th><th scope="col">Customer</th><th scope="col">Service</th><th scope="col">Notes</th><th scope="col">Action</th></tr></thead>
                <tbody>
                    <?php foreach ($records as $record): ?>
                        <tr>
                            <td class="staff-reference">#<?= (int) $record['record_id'] ?></td>
                            <td><?= auth_escape((new DateTimeImmutable((string) $record['grooming_date'], $manilaTimezone))->format('M j, Y')) ?></td>
                            <td><strong><?= auth_escape((string) $record['pet_name']) ?></strong></td>
                            <td><?= auth_escape(trim((string) $record['customer_first_name'] . ' ' . (string) $record['customer_last_name'])) ?></td>
                            <td><?= auth_escape((string) $record['service_display_name']) ?></td>
                            <td><?= auth_escape((string) ($record['grooming_notes'] ?: '—')) ?></td>
                            <td><a class="staff-link" href="grooming-records.php?edit=<?= (int) $record['record_id'] ?>">Edit</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/staff_footer.php'; ?>
