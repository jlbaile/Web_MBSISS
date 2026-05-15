<?php
/**
 * PDF Export — export_pdf.php
 * Renders a clean, print-ready HTML page of filtered violation records.
 * The browser's print dialog (Ctrl+P / Cmd+P) saves it as PDF.
 * Respects the same filters as reports.php.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';

requireLogin();

$conn = getDBConnection();

$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';
$category = trim($_GET['category'] ?? '');
$severity = trim($_GET['severity'] ?? '');

// ── Build filter ──────────────────────────────────────────────────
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

// Summary counts
$summary = ['total' => 0, 'Minor' => 0, 'Major' => 0, 'Grave' => 0];
$stmt = $conn->prepare("SELECT vt.severity, COUNT(*) AS c FROM violations v
    LEFT JOIN violation_types vt ON v.violation_type_id = vt.id $where GROUP BY vt.severity");
if ($types)
    $stmt->bind_param($types, ...$params);
$stmt->execute();
foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
    $summary[$row['severity']] = (int) $row['c'];
    $summary['total'] += (int) $row['c'];
}
$stmt->close();

// Detail rows
$stmt = $conn->prepare("
    SELECT v.id, v.recorded_at, v.student_id, v.notes,
           s.student_name, s.course,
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
$detail = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$conn->close();

// ── Build filter label for the report header ──────────────────────
$filterParts = [];
if ($dateFrom)
    $filterParts[] = 'From: ' . date('M d, Y', strtotime($dateFrom));
if ($dateTo)
    $filterParts[] = 'To: ' . date('M d, Y', strtotime($dateTo));
if ($category)
    $filterParts[] = 'Category: ' . $category;
if ($severity)
    $filterParts[] = 'Severity: ' . $severity;
$filterLabel = $filterParts ? implode('  ·  ', $filterParts) : 'All Records';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SVMS Violation Report — <?= date('Y-m-d') ?></title>
    <style>
        /* ── Reset & Base ── */
        *,
        *::before,
        *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            font-size: 11px;
            color: #1a1a2e;
            background: #fff;
            padding: 32px;
        }

        /* ── Header ── */
        .report-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #00193c;
            padding-bottom: 14px;
            margin-bottom: 18px;
        }

        .report-header .school-name {
            font-size: 15px;
            font-weight: 800;
            color: #00193c;
            letter-spacing: -0.3px;
        }

        .report-header .system-name {
            font-size: 10px;
            color: #555;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-top: 2px;
        }

        .report-header .meta {
            text-align: right;
            font-size: 10px;
            color: #555;
            line-height: 1.6;
        }

        .report-header .meta strong {
            color: #00193c;
        }

        /* ── Report title ── */
        .report-title {
            font-size: 13px;
            font-weight: 700;
            color: #00193c;
            margin-bottom: 4px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .report-filter {
            font-size: 10px;
            color: #666;
            margin-bottom: 16px;
        }

        /* ── KPI Cards ── */
        .kpi-row {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
            margin-bottom: 18px;
        }

        .kpi-card {
            border: 1px solid #e0e0e0;
            border-radius: 6px;
            padding: 10px 14px;
            text-align: center;
        }

        .kpi-card .kpi-value {
            font-size: 22px;
            font-weight: 800;
            color: #00193c;
            line-height: 1;
        }

        .kpi-card .kpi-label {
            font-size: 9px;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #777;
            margin-top: 4px;
        }

        .kpi-card.minor .kpi-value {
            color: #2e4d43;
        }

        .kpi-card.major .kpi-value {
            color: #743417;
        }

        .kpi-card.grave .kpi-value {
            color: #93000a;
        }

        /* ── Table ── */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 24px;
        }

        thead tr {
            background-color: #00193c;
            color: #fff;
        }

        thead th {
            padding: 8px 10px;
            text-align: left;
            font-size: 9px;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            font-weight: 700;
        }

        tbody tr:nth-child(even) {
            background-color: #f7f8fa;
        }

        tbody tr {
            border-bottom: 1px solid #e8e8e8;
        }

        tbody td {
            padding: 7px 10px;
            vertical-align: top;
            line-height: 1.4;
        }

        .td-id {
            font-family: monospace;
            color: #00193c;
            font-weight: 700;
            font-size: 10px;
        }

        .td-name {
            font-weight: 600;
        }

        .td-sub {
            font-size: 9.5px;
            color: #666;
        }

        .badge {
            display: inline-block;
            padding: 2px 7px;
            border-radius: 99px;
            font-size: 8.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .badge-minor {
            background: #c7eadc;
            color: #2e4d43;
        }

        .badge-major {
            background: #ffdbcd;
            color: #743417;
        }

        .badge-grave {
            background: #ffdad6;
            color: #93000a;
        }

        /* ── Footer ── */
        .report-footer {
            border-top: 1px solid #e0e0e0;
            padding-top: 10px;
            display: flex;
            justify-content: space-between;
            font-size: 9px;
            color: #999;
        }

        /* ── Print controls (hidden when printing) ── */
        .print-controls {
            position: fixed;
            top: 16px;
            right: 16px;
            display: flex;
            gap: 8px;
            z-index: 100;
        }

        .btn-print {
            background: #00193c;
            color: #fff;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .btn-print:hover {
            background: #002d62;
        }

        .btn-back {
            background: #f0f0f0;
            color: #333;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .btn-back:hover {
            background: #e0e0e0;
        }

        /* ── Print media ── */
        @media print {
            body {
                padding: 16px;
            }

            .print-controls {
                display: none !important;
            }

            thead tr {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            tbody tr:nth-child(even) {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .badge {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>

<body>

    <!-- Print controls -->
    <div class="print-controls">
        <a href="reports.php?date_from=<?= urlencode($dateFrom) ?>&date_to=<?= urlencode($dateTo) ?>&category=<?= urlencode($category) ?>&severity=<?= urlencode($severity) ?>"
            class="btn-back">
            ← Back to Reports
        </a>
        <button class="btn-print" onclick="window.print()">
            🖨 Save as PDF / Print
        </button>
    </div>

    <!-- Report Header -->
    <div class="report-header">
        <div>
            <div class="school-name">Camarines Norte State College</div>
            <div class="system-name">Student Violation Monitoring System</div>
        </div>
        <div class="meta">
            <div><strong>Generated:</strong> <?= date('F d, Y  h:i A') ?></div>
            <div><strong>Generated by:</strong> <?= htmlspecialchars($_SESSION['svms_fullname'] ?? 'Administrator') ?>
            </div>
            <div><strong>Total Records:</strong> <?= count($detail) ?></div>
        </div>
    </div>

    <!-- Report Title & Filter -->
    <div class="report-title">Violation Report</div>
    <div class="report-filter">Filter applied: <?= htmlspecialchars($filterLabel) ?></div>

    <!-- KPI Cards -->
    <div class="kpi-row">
        <div class="kpi-card">
            <div class="kpi-value"><?= $summary['total'] ?></div>
            <div class="kpi-label">Total</div>
        </div>
        <div class="kpi-card minor">
            <div class="kpi-value"><?= $summary['Minor'] ?></div>
            <div class="kpi-label">Minor</div>
        </div>
        <div class="kpi-card major">
            <div class="kpi-value"><?= $summary['Major'] ?></div>
            <div class="kpi-label">Major</div>
        </div>
        <div class="kpi-card grave">
            <div class="kpi-value"><?= $summary['Grave'] ?></div>
            <div class="kpi-label">Grave</div>
        </div>
    </div>

    <!-- Detail Table -->
    <?php if (empty($detail)): ?>
        <p style="text-align:center; color:#777; padding: 40px 0;">No records match the selected filters.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Date</th>
                    <th>Student</th>
                    <th>Violation</th>
                    <th>Category</th>
                    <th>Severity</th>
                    <th>Notes</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($detail as $d): ?>
                    <?php
                    $badgeClass = match ($d['severity'] ?? '') {
                        'Minor' => 'badge-minor',
                        'Major' => 'badge-major',
                        'Grave' => 'badge-grave',
                        default => '',
                    };
                    ?>
                    <tr>
                        <td class="td-id">#<?= str_pad($d['id'], 4, '0', STR_PAD_LEFT) ?></td>
                        <td><?= date('M d, Y', strtotime($d['recorded_at'])) ?><br>
                            <span class="td-sub"><?= date('h:i A', strtotime($d['recorded_at'])) ?></span>
                        </td>
                        <td>
                            <span class="td-name"><?= htmlspecialchars($d['student_name'] ?? '—') ?></span><br>
                            <span class="td-sub"><?= htmlspecialchars($d['student_id']) ?></span><br>
                            <span class="td-sub"><?= htmlspecialchars($d['course'] ?? '') ?></span>
                        </td>
                        <td><?= htmlspecialchars($d['violation_name'] ?? '—') ?></td>
                        <td class="td-sub"><?= htmlspecialchars($d['category'] ?? '—') ?></td>
                        <td>
                            <span class="badge <?= $badgeClass ?>">
                                <?= htmlspecialchars($d['severity'] ?? '—') ?>
                            </span>
                        </td>
                        <td class="td-sub"><?= htmlspecialchars($d['notes'] ?: '—') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <!-- Footer -->
    <div class="report-footer">
        <span>© <?= date('Y') ?> Student Violation Monitoring System v1.0.2 — CNSC</span>
        <span>Printed on <?= date('F d, Y') ?></span>
    </div>

</body>

</html>