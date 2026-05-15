<?php
/**
 * CSV Export — export_csv.php
 * Exports filtered violation records as a downloadable .csv file.
 * Respects the same date/category/severity filters as reports.php.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

requireLogin();

$conn = getDBConnection();

$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';
$category = trim($_GET['category'] ?? '');
$severity = trim($_GET['severity'] ?? '');

// ── Build filter (mirrors reports.php) ────────────────────────────
$where = "WHERE 1=1";
$params = [];
$types = '';

if ($dateFrom) {
    $where .= " AND DATE(v.recorded_at) >= ?";
    $params[] = $dateFrom;
    $types .= 's';
}
if ($dateTo) {
    $where .= " AND DATE(v.recorded_at) <= ?";
    $params[] = $dateTo;
    $types .= 's';
}
if ($category) {
    $where .= " AND vt.category = ?";
    $params[] = $category;
    $types .= 's';
}
if ($severity) {
    $where .= " AND vt.severity = ?";
    $params[] = $severity;
    $types .= 's';
}

$stmt = $conn->prepare("
    SELECT v.id, v.recorded_at, v.student_id, v.notes,
           s.student_name, s.course, s.college,
           vt.name AS violation_name, vt.category, vt.severity
    FROM   violations v
    LEFT   JOIN students        s  ON v.student_id        = s.student_id
    LEFT   JOIN violation_types vt ON v.violation_type_id = vt.id
    $where
    ORDER  BY v.recorded_at DESC
");
if ($types)
    $stmt->bind_param($types, ...$params);
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$conn->close();

// ── Stream CSV ────────────────────────────────────────────────────
$filename = 'SVMS_Violations_' . date('Ymd_His') . '.csv';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$out = fopen('php://output', 'w');

// BOM for Excel UTF-8 compatibility
fputs($out, "\xEF\xBB\xBF");

// Header row
fputcsv($out, [
    'Record #',
    'Date',
    'Time',
    'Student ID',
    'Student Name',
    'Course',
    'College',
    'Violation',
    'Category',
    'Severity',
    'Notes',
]);

// Data rows
foreach ($rows as $r) {
    fputcsv($out, [
        str_pad($r['id'], 4, '0', STR_PAD_LEFT),
        date('Y-m-d', strtotime($r['recorded_at'])),
        date('H:i:s', strtotime($r['recorded_at'])),
        $r['student_id'],
        $r['student_name'] ?? '—',
        $r['course'] ?? '—',
        $r['college'] ?? '—',
        $r['violation_name'] ?? '—',
        $r['category'] ?? '—',
        $r['severity'] ?? '—',
        $r['notes'] ?: '',
    ]);
}

fclose($out);
exit;