<?php
declare(strict_types=1);
require_once __DIR__ . '/common.php';

$pdo = db();
$search = trim((string)($_GET['search'] ?? ''));
$status = trim((string)($_GET['status'] ?? 'all'));
$incidentType = trim((string)($_GET['incident_type'] ?? 'all'));
$dateFrom = trim((string)($_GET['date_from'] ?? ''));
$dateTo = trim((string)($_GET['date_to'] ?? ''));
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;

$group=($_GET['group']??'active')==='closed'?'closed':'active';
$conditions = [$group==='closed'?"status IN ('Settled','Referred','Forwarded','Closed')":"status NOT IN ('Settled','Referred','Forwarded','Closed')"]; 
$params = [];

if ($search !== '') {
    // The record ID acts as the system's reference number.
    $conditions[] = "(CAST(id AS CHAR) = :reference OR complainant LIKE :complainant OR respondent LIKE :respondent OR incident_type LIKE :incident OR officer_assigned LIKE :officer)";
    $term = '%' . $search . '%';
    $params += [
        'reference' => $search,
        'complainant' => $term,
        'respondent' => $term,
        'incident' => $term,
        'officer' => $term,
    ];
}

if ($status !== '' && strtolower($status) !== 'all') {
    $conditions[] = 'status = :status';
    $params['status'] = $status;
}

if ($incidentType !== '' && strtolower($incidentType) !== 'all') {
    $conditions[] = 'incident_type = :incident_type';
    $params['incident_type'] = $incidentType;
}

if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
    $conditions[] = 'incident_date >= :date_from';
    $params['date_from'] = $dateFrom;
}
if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
    $conditions[] = 'incident_date <= :date_to';
    $params['date_to'] = $dateTo;
}

$whereSql = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
$statuses = ['Mediation Scheduled','Mediation Rescheduled','Ongoing','Settled','Referred','Closed'];
$typeStmt = $pdo->query("SELECT DISTINCT incident_type FROM blotter_records WHERE incident_type IS NOT NULL AND incident_type <> '' ORDER BY incident_type");
$incidentTypes = array_values(array_unique(array_merge(blotterIncidentTypes(), $typeStmt->fetchAll(PDO::FETCH_COLUMN))));

// Export the currently filtered records as CSV, without pagination.
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $exportStmt = $pdo->prepare("SELECT id, record_type, complainant, respondent, incident_type, incident_date, incident_time, incident_place, status, officer_assigned, created_at FROM blotter_records" . $whereSql . " ORDER BY id DESC");
    $exportStmt->execute($params);
    $exportRows = $exportStmt->fetchAll(PDO::FETCH_ASSOC);

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="blotter-records-' . date('Y-m-d') . '.csv"');
    $output = fopen('php://output', 'w');
    // UTF-8 BOM helps spreadsheet programs display Filipino names correctly.
    fwrite($output, "\xEF\xBB\xBF");
    fputcsv($output, ['Reference No.', 'Record Type', 'Complainant', 'People Involved', 'Incident Type', 'Incident Date', 'Incident Time', 'Incident Place', 'Status', 'Officer Assigned', 'Date Recorded']);
    foreach ($exportRows as $exportRow) {
        fputcsv($output, array_values($exportRow));
    }
    fclose($output);
    exit;
}

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM blotter_records" . $whereSql);
$countStmt->execute($params);
$totalRows = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalRows / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$listStmt = $pdo->prepare("SELECT * FROM blotter_records" . $whereSql . " ORDER BY id DESC LIMIT :limit OFFSET :offset");
foreach ($params as $key => $value) {
    $listStmt->bindValue(':' . $key, $value);
}
$listStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$listStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$listStmt->execute();
$rows = $listStmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    if (!verify_csrf($_POST['csrf'] ?? null)) {
        header('Location: index.php?error=security');
        exit;
    }
    $id = (int)$_POST['delete_id'];
    $deleteStmt = $pdo->prepare('DELETE FROM blotter_records WHERE id = :id AND NOT EXISTS (SELECT 1 FROM citizen_blotter_requests WHERE official_blotter_id=blotter_records.id)');
    $deleteStmt->execute(['id' => $id]);
    set_flash($deleteStmt->rowCount()?'Blotter record deleted successfully.':'Linked official cases cannot be deleted.', $deleteStmt->rowCount()?'success':'error');
    header('Location: index.php');
    exit;
}

function blotterFilterUrl(array $overrides = []): string {
    $values = [
        'group' => $GLOBALS['group'],
        'search' => (string)($_GET['search'] ?? ''),
        'status' => (string)($_GET['status'] ?? 'all'),
        'incident_type' => (string)($_GET['incident_type'] ?? 'all'),
        'date_from' => (string)($_GET['date_from'] ?? ''),
        'date_to' => (string)($_GET['date_to'] ?? ''),
        'page' => (string)($_GET['page'] ?? '1'),
    ];
    foreach ($overrides as $key => $value) {
        $values[$key] = (string)$value;
    }
    return '?' . http_build_query($values);
}

$basePath = '../';
$pageTitle = 'Blotter Records';
$pageHeading = 'Blotter Records';
$activePage = 'blotter';
$moduleCss = 'blotter.css';
require __DIR__ . '/../includes/admin_header.php';
require __DIR__ . '/../includes/admin_sidebar.php';
?>
<div class="admin-main">
<?php require __DIR__ . '/../includes/admin_topbar.php'; ?>
<main class="content-container">
    <?php if (($_GET['error'] ?? '') === 'security'): ?>
        <div class="alert error">Security validation failed. Please try again.</div>
    <?php endif; ?>

    <div class="module-header">
        <div class="module-title">
            <h2>Blotter Records</h2>
            <p>Manage official complaints and incident records.</p>
        </div>
        <a class="primary-btn" href="add.php">＋ Add Blotter</a>
    </div>

    <div class="form-card blotter-filters blotter-compact-filters">
        <nav class="br-tabs"><a class="<?= $group==='active'?'br-primary':'br-secondary' ?>" href="?group=active">Active Cases</a><a class="<?= $group==='closed'?'br-primary':'br-secondary' ?>" href="?group=closed">Closed Cases</a></nav><form method="get" action="index.php"><input type="hidden" name="group" value="<?=e($group)?>">
            <div class="form-grid">
                <div class="form-group full">
                    <label for="search">Search by reference number, complainant, person involved, incident type, or officer</label>
                    <input id="search" name="search" value="<?= e($search) ?>" placeholder="Example: 12 or Juan Dela Cruz">
                </div>
                <div class="form-group"><label for="status">Status</label><select id="status" name="status" class="filter-select" onchange="this.form.submit()"><option value="all">All statuses</option><?php foreach($group==='closed'?['Settled','Referred','Closed','Forwarded']:['Mediation Scheduled','Mediation Rescheduled','Ongoing','Pending'] as $v):?><option value="<?=e($v)?>" <?=$status===$v?'selected':''?>><?=e($v)?></option><?php endforeach;?></select></div>
            </div>
            <div class="form-actions">
                <button class="primary-btn" type="submit">Search</button>
                <a class="secondary-btn" href="?group=<?=e($group)?>">Clear search</a>
                <a class="secondary-btn" href="<?= e(blotterFilterUrl(['export' => 'csv', 'page' => '1'])) ?>">Export CSV</a>
            </div>
        </form>
    </div>

    <p class="form-help">
        Showing <?= $totalRows === 0 ? 0 : $offset + 1 ?>–<?= min($offset + count($rows), $totalRows) ?>
        of <?= $totalRows ?> record(s). Incident Date is when the incident happened;
        Date Recorded is when the record was entered into BarangayConnect.
    </p>

    <div class="table-card">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Reference No.</th>
                    <th>Complainant</th>
                    <th>People Involved</th>
                    <th>Incident Type</th>
                    <th>Incident Date</th>
                    <th>Date Recorded</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$rows): ?>
                <tr><td class="table-empty" colspan="8">No blotter records match these filters.</td></tr>
            <?php else: foreach ($rows as $row): ?>
                <tr>
                    <td>#<?= e($row['id']) ?></td>
                    <td><strong><?= e($row['complainant']) ?></strong></td>
                    <td><?= e($row['respondent']) ?></td>
                    <td><?= e($row['incident_type']) ?></td>
                    <td><?= !empty($row['incident_date']) ? e(date('M d, Y', strtotime((string)$row['incident_date']))) : '—' ?></td>
                    <td><?= !empty($row['created_at']) ? e(date('M d, Y', strtotime((string)$row['created_at']))) : '—' ?></td>
                    <td><span class="status-pill <?= e(blotterStatusClass((string)$row['status'])) ?>"><?= e($row['status']) ?></span></td>
                    <td>
                        <div class="actions">
                            <a class="icon-action view" href="view.php?id=<?= e($row['id']) ?>" title="View details" aria-label="View details">●</a>
                            <a class="icon-action edit" href="edit.php?id=<?= e($row['id']) ?>" title="Manage or edit case" aria-label="Manage or edit case">✎</a>
                            <form method="post" onsubmit="return confirm('Delete this blotter record?');">
                                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="delete_id" value="<?= e($row['id']) ?>">
                                <button class="icon-action delete" title="Delete record" aria-label="Delete record" type="submit">×</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
        <nav class="pagination" aria-label="Blotter records pages">
            <?php if ($page > 1): ?>
                <a class="secondary-btn" href="<?= e(blotterFilterUrl(['page' => $page - 1])) ?>">← Previous</a>
            <?php endif; ?>
            <span>Page <?= $page ?> of <?= $totalPages ?></span>
            <?php if ($page < $totalPages): ?>
                <a class="secondary-btn" href="<?= e(blotterFilterUrl(['page' => $page + 1])) ?>">Next →</a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
</main>
</div>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
