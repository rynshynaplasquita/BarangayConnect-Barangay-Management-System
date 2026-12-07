<?php
declare(strict_types=1);
require_once __DIR__ . '/common.php';
require_once __DIR__.'/manual_case_data.php';
$manualInput=trim((string)($_POST['manual_hearing_date']??''));

$pdo = db();
$residents = loadResidentOptions($pdo);
$error = '';

$officers = [];
try {
    $officerStmt = $pdo->query("SELECT id, full_name, username FROM users WHERE role = 'administrator' AND (is_active = 1 OR is_active IS NULL) ORDER BY full_name, username");
    $officers = $officerStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    error_log('Unable to load blotter officers: ' . $e->getMessage());
}

$actionChoices = [
    'No action taken yet',
    'Complainant and people involved advised',
    'Parties called for clarification',
    'Referred to the Barangay Chairperson',
    'Referred to the proper office or authority',
    'Emergency assistance requested',
    'Other'
];

$data = [
    'record_type' => 'Complaint',
    'incident_location' => 'Inside Barangay Agbanga',
    'complainant_contact' => '',
    'complainant_purok' => '',
    'complainant_address' => '',
    'respondent_contact' => '',
    'respondent_purok' => '',
    'respondent_address' => '',
    'incident_type' => '',
    'incident_date' => date('Y-m-d'),
    'incident_time' => '',
    'incident_place' => '',
    'incident_description' => '',
    'action_taken' => '',
    'officer_assigned' => ''
];

$complainantStatus = (string)($_POST['complainant_status'] ?? 'resident');
$complainantResidentId = (string)($_POST['complainant_resident_id'] ?? '');
$complainantFirst = trim((string)($_POST['complainant_first_name'] ?? ''));
$complainantMiddle = trim((string)($_POST['complainant_middle_name'] ?? ''));
$complainantLast = trim((string)($_POST['complainant_last_name'] ?? ''));

$respondentStatus = (string)($_POST['respondent_status'] ?? 'resident');
$respondentResidentIds = $_POST['respondent_resident_ids'] ?? [];

if (!is_array($respondentResidentIds)) {
    $respondentResidentIds = [];
}

$selectedRespondentIds = array_map('strval', $respondentResidentIds);

$respondentFirst = trim((string)($_POST['respondent_first_name'] ?? ''));
$respondentMiddle = trim((string)($_POST['respondent_middle_name'] ?? ''));
$respondentLast = trim((string)($_POST['respondent_last_name'] ?? ''));

$incidentTypeOther = trim((string)($_POST['incident_type_other'] ?? ''));
$actionChoice = trim((string)($_POST['action_taken_choice'] ?? 'No action taken yet'));
$scheduleNow = (string)($_POST['schedule_now'] ?? 'no');
$actionDetails = trim((string)($_POST['action_taken_details'] ?? ''));
$officerOther = trim((string)($_POST['officer_assigned_other'] ?? ''));

foreach ($data as $key => $default) {
    $data[$key] = trim((string)($_POST[$key] ?? $default));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf'] ?? null)) {
        $error = 'Security validation failed. Please refresh the page and try again.';
    }

    $complainant = '';
    $respondent = '';

    /*
     * COMPLAINANT
     */
    if (!$error && $complainantStatus === 'resident') {
        if ($complainantResidentId === '' || !ctype_digit($complainantResidentId)) {
            $error = 'Please select the resident complainant.';
        } else {
            $stmt = $pdo->prepare(
                'SELECT first_name, middle_name, last_name, suffix, purok, contact
                 FROM residents WHERE id = :id LIMIT 1'
            );

            $stmt->execute(['id' => (int)$complainantResidentId]);
            $person = $stmt->fetch();

            if (!$person) {
                $error = 'The selected complainant resident was not found.';
            } else {
                $complainant = residentFullName($person);
                $data['complainant_contact'] = (string)($person['contact'] ?? '');
                $data['complainant_purok'] = (string)($person['purok'] ?? '');
                $data['complainant_address'] = '';
            }
        }
    } elseif (!$error && $complainantStatus === 'nonresident') {
        $complainant = trim(implode(' ', array_filter([
            $complainantFirst,
            $complainantMiddle,
            $complainantLast
        ], fn($v) => $v !== '')));

        if ($complainantFirst === '' || $complainantLast === '') {
            $error = 'For a non-resident complainant, first name and last name are required.';
        } elseif ($data['complainant_address'] === '') {
            $error = 'Please enter the non-resident complainant address.';
        } elseif (!preg_match('/^09\d{9}$/', $data['complainant_contact'])) {
            $error = 'The non-resident complainant contact number must start with 09 and contain exactly 11 digits.';
        }

        $data['complainant_purok'] = '';
    } elseif (!$error) {
        $error = 'Please choose a valid complainant resident status.';
    }

    /*
     * RESPONDENTS
     * Residents can select multiple people using checkboxes.
     */
    if (!$error && $respondentStatus === 'resident') {
        $ids = array_values(array_unique(array_filter(
            array_map(
                static fn($id) => is_scalar($id) && ctype_digit((string)$id)
                    ? (int)$id
                    : 0,
                $respondentResidentIds
            ),
            static fn($id) => $id > 0
        )));

        if ($complainantStatus === 'resident' && in_array((int)$complainantResidentId, $ids, true)) {
            $error = 'The complainant cannot also be a person involved.';
        } elseif (!$ids) {
            $error = 'Please select at least one resident involved in the incident.';
        } else {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));

            $stmt = $pdo->prepare(
                "SELECT id, first_name, middle_name, last_name, suffix, purok, contact
                 FROM residents
                 WHERE id IN ($placeholders)
                 ORDER BY last_name, first_name"
            );

            $stmt->execute($ids);
            $selectedPeople = $stmt->fetchAll();

            if (count($selectedPeople) !== count($ids)) {
                $error = 'One or more selected residents could not be found.';
            } else {
                $respondent = implode(
                    ', ',
                    array_map('residentFullName', $selectedPeople)
                );

                $data['respondent_contact'] = implode(
                    ', ',
                    array_filter(array_map(
                        static fn($p) => (string)($p['contact'] ?? ''),
                        $selectedPeople
                    ))
                );

                $data['respondent_purok'] = implode(
                    ', ',
                    array_values(array_unique(array_filter(array_map(
                        static fn($p) => (string)($p['purok'] ?? ''),
                        $selectedPeople
                    )))
                ));

                $data['respondent_address'] = '';
            }
        }
    } elseif (!$error && $respondentStatus === 'nonresident') {
        $respondent = trim(implode(' ', array_filter([
            $respondentFirst,
            $respondentMiddle,
            $respondentLast
        ], fn($v) => $v !== '')));

        if ($respondentFirst === '' || $respondentLast === '') {
            $error = 'For a non-resident person, first name and last name are required.';
        } elseif ($data['respondent_address'] === '') {
            $error = "Please enter the non-resident person's address.";
        } elseif (!preg_match('/^09\d{9}$/', $data['respondent_contact'])) {
            $error = "The non-resident person's contact number must start with 09 and contain exactly 11 digits.";
        }

        $data['respondent_purok'] = '';
    } elseif (!$error) {
        $error = 'Please choose whether the person involved is a barangay resident or non-resident.';
    }

    /*
     * INCIDENT AND ACTION DETAILS
     */
    $data['incident_type'] = trim((string)($_POST['incident_type_select'] ?? ''));

    if (!in_array($actionChoice, $actionChoices, true)) {
        $actionChoice = 'No action taken yet';
    }

    $data['action_taken'] = $actionChoice === 'Other'
        ? trim($actionDetails)
        : ($actionDetails !== ''
            ? $actionChoice . ' — ' . $actionDetails
            : $actionChoice);

    if ($data['incident_type'] === 'Other') {
        $data['incident_type'] = $incidentTypeOther;
    }

    if (
        !$error &&
        (
            $data['incident_type'] === '' ||
            $data['incident_date'] === '' ||
            $data['incident_place'] === '' ||
            $data['incident_description'] === ''
        )
    ) {
        $error = 'Please complete all required incident details.';
    }

    /*
     * OFFICER ASSIGNED
     */
    if ($data['officer_assigned'] === '__other__') {
        $data['officer_assigned'] = $officerOther;

        if ($data['officer_assigned'] === '') {
            $error = 'Please enter the officer name when Other is selected.';
        }
    }

    /*
     * CONTACT VALIDATION
     */
    if (
        !$error &&
        $complainantStatus === 'resident' &&
        !validContact($data['complainant_contact'])
    ) {
        $error = 'The selected resident complainant has an invalid contact number in the resident record. Please correct the resident record first.';
    }

    if (
        !$error &&
        $respondentStatus === 'resident' &&
        $data['respondent_contact'] !== '' &&
        !preg_match('/^(09\d{9})(\s*,\s*09\d{9})*$/', $data['respondent_contact'])
    ) {
        $error = 'One or more selected residents have invalid contact numbers. Please correct the resident records first.';
    }

    /*
     * SAVE RECORD
     */
    if (!$error) {
        $locked=false;
        try {
            $status=$actionChoice==='No action taken yet'?'Pending':'Ongoing';
            $schedule=null;
            if($scheduleNow==='yes'){ manual_lock($pdo); $locked=true; $schedule=manual_check($pdo,$manualInput); $status='Mediation Scheduled'; }
            $sql = "INSERT INTO blotter_records
                (
                    record_type,
                    incident_location,
                    complainant,
                    complainant_contact,
                    complainant_purok,
                    complainant_address,
                    respondent,
                    respondent_contact,
                    respondent_purok,
                    respondent_address,
                    incident_type,
                    incident_date,
                    incident_time,
                    incident_place,
                    incident_description,
                    action_taken,
                    officer_assigned,
                    status, manual_hearing_date
                )
                VALUES
                (
                    :record_type,
                    :incident_location,
                    :complainant,
                    :complainant_contact,
                    :complainant_purok,
                    :complainant_address,
                    :respondent,
                    :respondent_contact,
                    :respondent_purok,
                    :respondent_address,
                    :incident_type,
                    :incident_date,
                    :incident_time,
                    :incident_place,
                    :incident_description,
                    :action_taken,
                    :officer_assigned,
                    :status, :manual_hearing_date
                )";

            $pdo->beginTransaction();
            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                'record_type' => $data['record_type'],
                'incident_location' => $data['incident_location'],
                'complainant' => $complainant,
                'complainant_contact' => $data['complainant_contact'],
                'complainant_purok' => $data['complainant_purok'],
                'complainant_address' => $data['complainant_address'],
                'respondent' => $respondent,
                'respondent_contact' => $data['respondent_contact'],
                'respondent_purok' => $data['respondent_purok'],
                'respondent_address' => $data['respondent_address'],
                'incident_type' => $data['incident_type'],
                'incident_date' => $data['incident_date'],
                'incident_time' => $data['incident_time'] !== ''
                    ? $data['incident_time']
                    : null,
                'incident_place' => $data['incident_place'],
                'incident_description' => $data['incident_description'],
                'action_taken' => $data['action_taken'],
                'officer_assigned' => $data['officer_assigned'], 'status'=>$status, 'manual_hearing_date'=>$schedule
            ]);

            $recordId=(int)$pdo->lastInsertId();
            $state=['contacts'=>[], 'history'=>[], 'mail'=>[]];
            $emailLookup=$pdo->prepare('SELECT email FROM residents WHERE id=?');
            $email='';if($complainantStatus==='resident'){$emailLookup->execute([(int)$complainantResidentId]);$email=(string)$emailLookup->fetchColumn();}
            $state['contacts'][]=['role'=>'Complainant','name'=>$complainant,'resident_id'=>$complainantStatus==='resident'?(int)$complainantResidentId:null,'email'=>$email];
            if($respondentStatus==='resident'){foreach($selectedPeople as $person){$emailLookup->execute([$person['id']]);$state['contacts'][]=['role'=>'Person involved','name'=>residentFullName($person),'resident_id'=>(int)$person['id'],'email'=>(string)$emailLookup->fetchColumn()];}}else{$state['contacts'][]=['role'=>'Person involved','name'=>$respondent,'resident_id'=>null,'email'=>''];}
            if($schedule)$state['history'][]=['date'=>$schedule,'outcome'=>'Scheduled','notes'=>''];
            mc_save($pdo,$recordId,$state);$pdo->commit();
            if($schedule){try{mc_send($pdo,$recordId,$state,$schedule);}catch(Throwable $mailError){error_log('Manual notice: '.$mailError->getMessage());}}
            if($locked){manual_unlock($pdo);$locked=false;}
            set_flash('Blotter record created successfully.', 'success');
            header('Location: index.php');
            exit;
        } catch (Throwable $e) {
            if($pdo->inTransaction())$pdo->rollBack();
            error_log('Blotter record save failed: ' . $e->getMessage());
            if($locked) manual_unlock($pdo);
            $error = $e instanceof RuntimeException && !($e instanceof PDOException) ? $e->getMessage() : 'Unable to save the blotter record. Please check the information and try again.';
        }
    }
}

$basePath = '../';
$pageTitle = 'Add Blotter';
$pageHeading = 'Create Blotter Record';
$activePage = 'blotter';
$moduleCss = 'blotter.css';

require __DIR__ . '/../includes/admin_header.php';
require __DIR__ . '/../includes/admin_sidebar.php';
?>

<style>
[hidden] {
    display: none !important;
}

.person-auto-note {
    grid-column: 1 / -1;
    background: #eff6ff;
    color: #1e40af;
    border: 1px solid #bfdbfe;
    border-radius: 8px;
    padding: 10px 12px;
    font-size: 13px;
}

.form-help {
    display: block;
    color: #64748b;
    font-size: 12px;
    margin-top: 5px;
}

.respondent-picker {
    margin-top: 8px;
    max-height: 300px;
    overflow-y: auto;
    border: 1px solid #cbd5e1;
    border-radius: 10px;
    background: #fff;
    padding: 6px;
}

.respondent-option {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 12px;
    border-radius: 7px;
    cursor: pointer;
    border-bottom: 1px solid #eef2f7;
    min-height: 44px;
}

.respondent-option:last-child {
    border-bottom: 0;
}

.respondent-option:hover {
    background: #f1f5f9;
}

.respondent-option input {
    width: 18px;
    height: 18px;
    flex: 0 0 auto;
    accent-color: #1d4ed8;
}

.respondent-option-name {
    font-weight: 500;
    flex: 1;
    color: #0f172a;
}

.respondent-option-purok {
    font-size: 12px;
    color: #475569;
    white-space: nowrap;
}

.respondent-picker-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    margin-top: 8px;
    color: #334155;
    font-size: 13px;
}

.small-secondary-btn {
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    padding: 6px 10px;
    background: #fff;
    color: #334155;
    cursor: pointer;
}

.small-secondary-btn:hover {
    background: #f1f5f9;
}

#respondent_search {
    width: 100%;
    box-sizing: border-box;
}
</style>

<div class="admin-main">
    <?php require __DIR__ . '/../includes/admin_topbar.php'; ?>

    <main class="content-container">
        <a class="back-link" href="index.php">← Back to Blotter Records</a>

        <?php if ($error): ?>
            <div class="alert error"><?= e($error) ?></div>
        <?php endif; ?>

        <form class="form-card" method="post" id="blotterForm">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

            <section class="form-section">
                <h3>Record Information</h3>

                <div class="form-grid">
                    <div class="form-group">
                        <label for="record_type">Type of Record *</label>
                        <select name="record_type" id="record_type" required>
                            <option value="Complaint" <?= $data['record_type'] === 'Complaint' ? 'selected' : '' ?>>Complaint</option>
                            <option value="Incident Report" <?= $data['record_type'] === 'Incident Report' ? 'selected' : '' ?>>Incident Report</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="incident_location">Incident Location *</label>
                        <select name="incident_location" id="incident_location" required>
                            <option value="Inside Barangay Agbanga" <?= $data['incident_location'] === 'Inside Barangay Agbanga' ? 'selected' : '' ?>>Inside Barangay Agbanga</option>
                            <option value="Outside Barangay Agbanga" <?= $data['incident_location'] === 'Outside Barangay Agbanga' ? 'selected' : '' ?>>Outside Barangay Agbanga</option>
                        </select>
                        <span class="form-help">Use this to record where the incident happened. If outside the barangay, it may need referral to the proper office.</span>
                    </div>
                </div>
            </section>

            <section class="form-section">
                <h3>Complainant Information</h3>

                <div class="form-grid">
                    <div class="form-group">
                        <label for="complainant_status">Complainant Type *</label>
                        <select name="complainant_status" id="complainant_status" required>
                            <option value="resident" <?= $complainantStatus === 'resident' ? 'selected' : '' ?>>Resident of Barangay Agbanga</option>
                            <option value="nonresident" <?= $complainantStatus === 'nonresident' ? 'selected' : '' ?>>Non-Resident</option>
                        </select>
                    </div>

                    <div class="form-group" id="complainant_resident_group">
                        <label for="complainant_filter_purok">Filter by purok</label><select id="complainant_filter_purok"><option value="">All puroks</option><?php foreach(array_unique(array_column($residents,'purok')) as $filterPurok): if(trim((string)$filterPurok)==='') continue; ?><option value="<?=e($filterPurok)?>"><?=e($filterPurok)?></option><?php endforeach; ?></select>
                        <label for="complainant_resident_id">Resident Name *</label>
                        <select name="complainant_resident_id" id="complainant_resident_id">
                            <option value="">Select resident</option>
                            <?php foreach ($residents as $r): ?>
                                <option
                                    value="<?= e($r['id']) ?>"
                                    data-contact="<?= e($r['contact'] ?? '') ?>"
                                    data-purok="<?= e($r['purok'] ?? '') ?>"
                                    <?= $complainantResidentId == (string)$r['id'] ? 'selected' : '' ?>
                                >
                                    <?= e(residentFullName($r)) ?> — <?= e($r['purok'] ?? '') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group" id="complainant_nonresident_group" hidden>
                        <label for="complainant_first_name">First Name *</label>
                        <input name="complainant_first_name" id="complainant_first_name" value="<?= e($complainantFirst) ?>" maxlength="50" autocomplete="off">
                    </div>

                    <div class="form-group" id="complainant_middle_group" hidden>
                        <label for="complainant_middle_name">Middle Name</label>
                        <input name="complainant_middle_name" id="complainant_middle_name" value="<?= e($complainantMiddle) ?>" maxlength="50" autocomplete="off">
                    </div>

                    <div class="form-group" id="complainant_last_group" hidden>
                        <label for="complainant_last_name">Last Name *</label>
                        <input name="complainant_last_name" id="complainant_last_name" value="<?= e($complainantLast) ?>" maxlength="50" autocomplete="off">
                    </div>

                    <div class="form-group" id="complainant_contact_group">
                        <label for="complainant_contact">Contact Number</label>
                        <input name="complainant_contact" id="complainant_contact" value="<?= e($data['complainant_contact']) ?>" placeholder="09XXXXXXXXX" maxlength="11" minlength="11" pattern="09[0-9]{9}" inputmode="numeric" autocomplete="tel">
                        <span class="form-help">For a non-resident, enter 11 digits starting with 09.</span>
                    </div>

                    <div class="form-group" id="complainant_purok_group">
                        <label for="complainant_purok">Purok</label>
                        <input name="complainant_purok" id="complainant_purok" value="<?= e($data['complainant_purok']) ?>" readonly>
                    </div>

                    <div class="form-group full" id="complainant_address_group" hidden>
                        <label for="complainant_address">Address *</label>
                        <input name="complainant_address" id="complainant_address" value="<?= e($data['complainant_address']) ?>" placeholder="House number/street, barangay, city/municipality">
                    </div>

                    <div class="person-auto-note" id="complainant_auto_note">
                        Select a resident. Their registered name, contact number, and purok will be filled automatically. No separate address is needed.
                    </div>
                </div>
            </section>

            <section class="form-section">
                <h3>People Involved</h3>

                <div class="form-grid">
                    <div class="form-group">
                        <label for="respondent_status">Person Type *</label>
                        <select name="respondent_status" id="respondent_status" required>
                            <option value="resident" <?= $respondentStatus === 'resident' ? 'selected' : '' ?>>Resident of Barangay Agbanga</option>
                            <option value="nonresident" <?= $respondentStatus === 'nonresident' ? 'selected' : '' ?>>Non-Resident</option>
                        </select>
                    </div>

                    <div class="form-group full" id="respondent_resident_group">
                        <label for="respondent_filter_purok">Filter by purok</label><select id="respondent_filter_purok"><option value="">All puroks</option><?php foreach(array_unique(array_column($residents,'purok')) as $filterPurok): if(trim((string)$filterPurok)==='') continue; ?><option value="<?=e($filterPurok)?>"><?=e($filterPurok)?></option><?php endforeach; ?></select>
                        <label for="respondent_search">Resident(s) Involved *</label>
                        <div class="respondent-dropdown" id="respondent_dropdown">
                            <input type="search" id="respondent_search" placeholder="Select resident(s) involved..." autocomplete="off" aria-controls="respondent_picker" aria-expanded="false">

                            <div class="respondent-picker" id="respondent_picker" role="group" aria-label="Choose one or more residents involved" hidden>
                            <?php foreach ($residents as $r):
                                $rid = (string)$r['id'];
                                $rname = residentFullName($r);
                                $rpurok = (string)($r['purok'] ?? '');
                            ?>
                                <label class="respondent-option" data-search="<?= e(strtolower($rname . ' ' . $rpurok)) ?>">
                                    <input
                                        type="checkbox"
                                        name="respondent_resident_ids[]"
                                        value="<?= e($rid) ?>"
                                        data-contact="<?= e($r['contact'] ?? '') ?>"
                                        data-purok="<?= e($rpurok) ?>"
                                        <?= in_array($rid, $selectedRespondentIds, true) ? 'checked' : '' ?>
                                    >
                                    <span class="respondent-option-name"><?= e($rname) ?></span>
                                    <span class="respondent-option-purok"><?= e($rpurok) ?></span>
                                </label>
                            <?php endforeach; ?>

                                <?php if (!$residents): ?>
                                    <p class="form-help">No residents are available. Add residents first or choose Non-Resident.</p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="respondent-picker-footer">
                            <span id="respondent_selected_count">0 selected</span>
                            <button type="button" class="small-secondary-btn" id="clear_respondents">Clear selection</button>
                        </div>

                        <span class="form-help">Tick every resident involved. You can select two or more people without holding Ctrl.</span>
                    </div>

                    <div class="form-group" id="respondent_first_group" hidden>
                        <label for="respondent_first_name">First Name *</label>
                        <input name="respondent_first_name" id="respondent_first_name" value="<?= e($respondentFirst) ?>" maxlength="50" autocomplete="off">
                    </div>

                    <div class="form-group" id="respondent_middle_group" hidden>
                        <label for="respondent_middle_name">Middle Name</label>
                        <input name="respondent_middle_name" id="respondent_middle_name" value="<?= e($respondentMiddle) ?>" maxlength="50" autocomplete="off">
                    </div>

                    <div class="form-group" id="respondent_last_group" hidden>
                        <label for="respondent_last_name">Last Name *</label>
                        <input name="respondent_last_name" id="respondent_last_name" value="<?= e($respondentLast) ?>" maxlength="50" autocomplete="off">
                    </div>

                    <div class="form-group" id="respondent_contact_group">
                        <label for="respondent_contact">Contact Number(s)</label>
                        <input name="respondent_contact" id="respondent_contact" value="<?= e($data['respondent_contact']) ?>" placeholder="09XXXXXXXXX" maxlength="11" minlength="11" pattern="09[0-9]{9}" inputmode="numeric" autocomplete="tel">
                        <span class="form-help">For a non-resident, enter 11 digits starting with 09.</span>
                    </div>

                    <div class="form-group" id="respondent_purok_group">
                        <label for="respondent_purok">Purok</label>
                        <input name="respondent_purok" id="respondent_purok" value="<?= e($data['respondent_purok']) ?>" readonly>
                    </div>

                    <div class="form-group full" id="respondent_address_group" hidden>
                        <label for="respondent_address">Address *</label>
                        <input name="respondent_address" id="respondent_address" value="<?= e($data['respondent_address']) ?>" placeholder="House number/street, barangay, city/municipality">
                    </div>

                    <div class="person-auto-note" id="respondent_auto_note">
                        Select resident(s) involved. Their registered names, contact numbers, and purok will be filled automatically. No separate address is needed.
                    </div>
                </div>
            </section>

            <section class="form-section">
                <h3>Incident Details</h3>

                <div class="form-grid">
                    <div class="form-group">
                        <label for="incident_type_select">Incident Type *</label>
                        <select id="incident_type_select" name="incident_type_select" required>
                            <option value="">Select incident type</option>
                            <?php foreach ([
                                'Noise Disturbance',
                                'Physical Injury / Physical Assault',
                                'Threats or Harassment',
                                'Theft / Lost Property',
                                'Property Damage',
                                'Neighbor Dispute',
                                'Domestic Dispute',
                                'Public Disturbance',
                                'Trespassing',
                                'Animal-Related Complaint',
                                'Road / Parking Dispute',
                                'Other'
                            ] as $type): ?>
                                <option value="<?= e($type) ?>" <?= ($data['incident_type'] === $type || ($data['incident_type'] === 'Other' && $type === 'Other')) ? 'selected' : '' ?>>
                                    <?= e($type) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group" id="incident_type_other_group" hidden>
                        <label for="incident_type_other">Specify Incident Type *</label>
                        <input name="incident_type_other" id="incident_type_other" value="<?= e($incidentTypeOther) ?>" placeholder="Enter incident type">
                    </div>

                    <div class="form-group">
                        <label for="incident_date">Incident Date *</label>
                        <input type="date" name="incident_date" id="incident_date" value="<?= e($data['incident_date']) ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="incident_time">Incident Time</label>
                        <input type="time" name="incident_time" id="incident_time" value="<?= e($data['incident_time']) ?>">
                    </div>

                    <div class="form-group full">
                        <label for="incident_place">Specific Incident Place *</label>
                        <input name="incident_place" id="incident_place" value="<?= e($data['incident_place']) ?>" placeholder="e.g. near the barangay hall, street, purok, or landmark" required>
                    </div>

                    <div class="form-group full">
                        <label for="incident_description">What happened? *</label>
                        <textarea name="incident_description" id="incident_description" rows="5" required placeholder="Describe what happened in order. Include relevant facts, actions, and people involved. Avoid guesses or insulting language."><?= e($data['incident_description']) ?></textarea>
                        <span class="form-help">Write facts as clearly as possible. Do not include unrelated personal information.</span>
                    </div>

                    <div class="form-group">
                        <label for="action_taken_choice">Initial Action Taken</label>
                        <select name="action_taken_choice" id="action_taken_choice">
                            <?php foreach ($actionChoices as $choice): ?>
                                <option value="<?= e($choice) ?>" <?= $actionChoice === $choice ? 'selected' : '' ?>><?= e($choice) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <span class="form-help">Choose what has actually been done so far. Do not select a future action as completed.</span>
                    </div>

                    <div class="form-group"><label for="schedule_now">Schedule mediation now? *</label><select id="schedule_now" name="schedule_now" required><option value="no" <?=$scheduleNow==='no'?'selected':''?>>No — schedule later</option><option value="yes" <?=$scheduleNow==='yes'?'selected':''?>>Yes — choose a schedule</option></select><span class="form-help">If no action has been taken and you schedule later, the case remains Pending.</span></div><div class="form-group" id="manual_schedule_group" hidden><label for="manual_hearing_date">Mediation date and time</label><input type="datetime-local" data-mc-slot id="manual_hearing_date" name="manual_hearing_date" value="<?=e($manualInput)?>" disabled><span class="form-help">Available hours: 8, 9, 10, 11 AM and 1, 2, 3, 4 PM. Booked times are rejected.</span></div>
                    <script>document.addEventListener('DOMContentLoaded',()=>{const a=document.getElementById('schedule_now'),g=document.getElementById('manual_schedule_group'),d=document.getElementById('manual_hearing_date');function sync(){const on=a.value==='yes';g.hidden=!on;d.disabled=!on;d.required=on;if(!on)d.value='';}a.addEventListener('change',sync);sync();});</script>
                    <div class="form-group" id="action_details_group">
                        <label for="action_taken_details">Action Details (Optional)</label>
                        <textarea name="action_taken_details" id="action_taken_details" rows="2" placeholder="Add details, date, referral office, or next steps"><?= e($actionDetails) ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="officer_assigned">Officer Assigned</label>
                        <select name="officer_assigned" id="officer_assigned">
                            <option value="" disabled <?= $data['officer_assigned'] === '' ? 'selected' : '' ?>>Choose an officer (optional)</option>

                            <?php foreach ($officers as $officer):
                                $officerName = trim((string)($officer['full_name'] ?? ''));
                                if ($officerName === '') {
                                    $officerName = (string)($officer['username'] ?? '');
                                }
                            ?>
                                <option value="<?= e($officerName) ?>" <?= $data['officer_assigned'] === $officerName ? 'selected' : '' ?>>
                                    <?= e($officerName) ?>
                                </option>
                            <?php endforeach; ?>

                            <option value="__other__" <?= $data['officer_assigned'] === '__other__' ? 'selected' : '' ?>>Other (enter name)</option>
                        </select>

                        <div class="form-group" id="officer_other_group" hidden>
                            <label for="officer_assigned_other">Officer Name *</label>
                            <input name="officer_assigned_other" id="officer_assigned_other" value="<?= e($officerOther) ?>" placeholder="Enter assigned officer's name" autocomplete="off">
                        </div>

                        <span class="form-help">Choose an available account or select Other to enter an officer's name. Leave unselected if no officer has been assigned yet.</span>
                    </div>
                </div>
            </section>

            <div class="form-actions">
                <a class="secondary-btn" href="index.php">Cancel</a>
                <button class="primary-btn" type="submit">Save Blotter Record</button>
            </div>
        </form>
    </main>
</div>

<script>
(() => {
    const $ = id => document.getElementById(id);

    const cStatus = $('complainant_status');
    const cResident = $('complainant_resident_id');
    const cResidentGroup = $('complainant_resident_group');
    const cContact = $('complainant_contact');
    const cPurok = $('complainant_purok');
    const cAddressGroup = $('complainant_address_group');
    const cAddress = $('complainant_address');

    const cNameGroups = [
        'complainant_nonresident_group',
        'complainant_middle_group',
        'complainant_last_group'
    ];

    const rStatus = $('respondent_status');
    const respondentPicker = $('respondent_picker');

    const respondentCheckboxes = () =>
        [...document.querySelectorAll('input[name="respondent_resident_ids[]"]')];

    const selectedRespondents = () =>
        respondentCheckboxes().filter(box => box.checked);

    const rResidentGroup = $('respondent_resident_group');
    const rContact = $('respondent_contact');
    const rPurok = $('respondent_purok');
    const rAddressGroup = $('respondent_address_group');
    const rAddress = $('respondent_address');

    const rNameGroups = [
        'respondent_first_group',
        'respondent_middle_group',
        'respondent_last_group'
    ];

    const incidentSelect = $('incident_type_select');
    const otherGroup = $('incident_type_other_group');
    const otherInput = $('incident_type_other');

    const actionChoiceSelect = $('action_taken_choice');
    const actionDetailsGroup = $('action_details_group');
    const actionDetailsInput = $('action_taken_details');

    function filterComplainants() {
        const purok = $('complainant_filter_purok').value;
        for (const opt of cResident.options) {
            const hide = !!opt.value && !!purok && opt.dataset.purok !== purok;
            opt.hidden = hide; opt.disabled = hide;
        }
        if (cResident.selectedOptions[0]?.disabled) cResident.value = '';
        toggleComplainant();
    }
    function toggleComplainant() {
        const isResident = cStatus.value === 'resident';

        cResidentGroup.hidden = !isResident;
        cNameGroups.forEach(id => $(id).hidden = isResident);
        cAddressGroup.hidden = isResident;

        $('complainant_purok_group').hidden = !isResident;
        $('complainant_auto_note').hidden = !isResident;

        cAddress.required = !isResident;
        $('complainant_first_name').required = !isResident;
        $('complainant_last_name').required = !isResident;

        cResident.required = isResident;
        cContact.readOnly = isResident;
        cContact.required = !isResident;
        cContact.pattern = '09[0-9]{9}';
        cPurok.readOnly = true;

        if (isResident) {
            const opt = cResident.selectedOptions[0];
            cContact.value = opt?.dataset.contact || '';
            cPurok.value = opt?.dataset.purok || '';
            cAddress.value = '';
        } else {
            cContact.readOnly = false;
            cPurok.value = '';
        }
        filterRespondents();
        toggleRespondent();
        updateRespondentPlaceholder();
    }

    function toggleRespondent() {
        const isResident = rStatus.value === 'resident';

        rResidentGroup.hidden = !isResident;
        rNameGroups.forEach(id => $(id).hidden = isResident);
        rAddressGroup.hidden = isResident;

        $('respondent_purok_group').hidden = !isResident;
        $('respondent_auto_note').hidden = !isResident;

        rAddress.required = !isResident;
        $('respondent_first_name').required = !isResident;
        $('respondent_last_name').required = !isResident;

        respondentCheckboxes().forEach(box => box.required = false);

        rContact.readOnly = isResident;
        rContact.required = !isResident;
        rContact.pattern = '09[0-9]{9}';
        rPurok.readOnly = true;

        if (isResident) {
            const selected = selectedRespondents();

            rContact.value = selected
                .map(box => box.dataset.contact)
                .filter(Boolean)
                .join(', ');

            rPurok.value = [...new Set(
                selected.map(box => box.dataset.purok).filter(Boolean)
            )].join(', ');

            $('respondent_selected_count').textContent =
                selected.length + ' selected';

            rAddress.value = '';
        } else {
            rContact.readOnly = false;
            rPurok.value = '';
        }
    }

    function filterRespondents() {
        const query = $('respondent_search').value.trim().toLowerCase();
        document.querySelectorAll('.respondent-option').forEach(option => {
            const box = option.querySelector('input');
            const self = cStatus.value === 'resident' && box.value === cResident.value;
            box.disabled = self;
            if (self) box.checked = false;
            const purok = $('respondent_filter_purok').value;
            option.hidden = self || (!box.checked && (!!purok && box.dataset.purok !== purok || !option.dataset.search.includes(query)));
        });
    }

    function openRespondentDropdown() {
        if (rStatus.value !== 'resident') return;
        respondentPicker.hidden = false;
        $('respondent_search').setAttribute('aria-expanded', 'true');
    }

    function closeRespondentDropdown() {
        respondentPicker.hidden = true;
        $('respondent_search').setAttribute('aria-expanded', 'false');
        $('respondent_search').value = '';
        filterRespondents();
        updateRespondentPlaceholder();
    }

    function updateRespondentPlaceholder() {
        const selected = selectedRespondents();
        const input = $('respondent_search');
        input.placeholder = selected.length
            ? selected.length + ' resident(s) selected — click to change'
            : 'Select resident(s) involved...';
    }

    function toggleOfficerOther() {
        const isOther = $('officer_assigned').value === '__other__';

        $('officer_other_group').hidden = !isOther;
        $('officer_assigned_other').required = isOther;
    }

    function toggleIncidentOther() {
        const isOther = incidentSelect.value === 'Other';

        otherGroup.hidden = !isOther;
        otherInput.required = isOther;
    }

    function toggleActionDetails() {
        const isOther = actionChoiceSelect.value === 'Other';

        actionDetailsGroup.hidden = isOther;
        actionDetailsInput.required = isOther;

        if (isOther) {
            actionDetailsInput.placeholder = 'Describe the action taken';
        } else {
            actionDetailsInput.placeholder = 'Add details, date, referral office, or next steps';
        }
    }

    $('complainant_filter_purok').addEventListener('change', filterComplainants);
    $('respondent_filter_purok').addEventListener('change', filterRespondents);
    cStatus.addEventListener('change', toggleComplainant);
    cResident.addEventListener('change', toggleComplainant);

    rStatus.addEventListener('change', () => {
        toggleRespondent();
        if (rStatus.value !== 'resident') closeRespondentDropdown();
    });
    respondentPicker.addEventListener('change', () => {
        toggleRespondent();
        updateRespondentPlaceholder();
    });

    $('respondent_search').addEventListener('focus', () => {
        openRespondentDropdown();
        $('respondent_search').placeholder = 'Search by resident name or purok...';
    });
    $('respondent_search').addEventListener('click', openRespondentDropdown);
    $('respondent_search').addEventListener('input', () => {
        openRespondentDropdown();
        filterRespondents();
    });
    document.addEventListener('click', event => {
        if (!$('respondent_dropdown').contains(event.target)) closeRespondentDropdown();
    });

    $('clear_respondents').addEventListener('click', () => {
        respondentCheckboxes().forEach(box => box.checked = false);
        toggleRespondent();
        updateRespondentPlaceholder();
        openRespondentDropdown();
    });

    $('officer_assigned').addEventListener('change', toggleOfficerOther);
    incidentSelect.addEventListener('change', toggleIncidentOther);
    actionChoiceSelect.addEventListener('change', toggleActionDetails);

    $('blotterForm').addEventListener('submit', event => {
        toggleComplainant();
        toggleRespondent();
        toggleIncidentOther();
        toggleActionDetails();
        toggleOfficerOther();

        if (cStatus.value === 'resident' && !cResident.value) {
            event.preventDefault();
            alert('Please select the resident complainant.');
            return;
        }

        if (rStatus.value === 'resident' && selectedRespondents().length === 0) {
            event.preventDefault();
            alert('Please select at least one resident involved in the incident.');
            return;
        }
    });

    toggleComplainant();
    toggleRespondent();
    toggleIncidentOther();
    toggleActionDetails();
    toggleOfficerOther();
    filterRespondents();
    closeRespondentDropdown();
})();
</script>

<?php mc_picker($pdo); require __DIR__ . '/../includes/admin_footer.php'; ?>