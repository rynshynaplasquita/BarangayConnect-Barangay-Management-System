
<?php


require_once __DIR__.'/../../includes/portal_session.php'; bc_session('administrator');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    exit('Unauthorized');
}

require_once __DIR__ . '/../../includes/db.php';

function jsonResponse(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}

try {
    // Connect to the database inside the try block.
    $pdo = db();

    $search = trim((string)($_GET['search'] ?? ''));
    $purok = trim((string)($_GET['purok'] ?? 'All'));

    $sql = "SELECT
                r.id,
                r.first_name,
                r.middle_name,
                r.last_name,
                r.suffix,
                r.birthdate,
                r.age,
                r.gender,
                r.civil_status,
                r.purok,
                r.contact,
                r.email,
                r.occupation,
                r.religion,
                r.nationality,
                u.citizen_user_id
            FROM residents r
            LEFT JOIN (
                SELECT resident_id, MIN(id) AS citizen_user_id
                FROM users
                WHERE role = 'citizen'
                  AND resident_id IS NOT NULL
                GROUP BY resident_id
            ) u ON u.resident_id = r.id
            WHERE 1=1";

    $params = [];

    if ($search !== '') {
        $sql .= " AND (
            r.first_name LIKE :q_first
            OR r.middle_name LIKE :q_middle
            OR r.last_name LIKE :q_last
            OR r.contact LIKE :q_contact
            OR r.purok LIKE :q_purok
        )";

        $term = "%{$search}%";

        $params['q_first'] = $term;
        $params['q_middle'] = $term;
        $params['q_last'] = $term;
        $params['q_contact'] = $term;
        $params['q_purok'] = $term;
    }

    if ($purok !== '' && strtolower($purok) !== 'all') {
        $sql .= " AND r.purok = :purok";
        $params['purok'] = $purok;
    }

    $sql .= " ORDER BY r.id ASC";

    $st = $pdo->prepare($sql);
    $st->execute($params);

    jsonResponse([
        'success' => true,
        'residents' => $st->fetchAll(PDO::FETCH_ASSOC)
    ]);

} catch (Throwable $e) {
    // Save the actual error in the PHP/Apache error log.
    error_log('Residents list error: ' . $e->getMessage());

    jsonResponse([
        'success' => false,
        'message' => 'Unable to load resident records. Check the server error log.'
    ], 500);
}
