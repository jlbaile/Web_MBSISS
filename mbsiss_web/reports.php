<?php
/**
 * Reports — reports.php
 * Filterable, printable violation summary with category/severity breakdown.
 * Export to CSV and PDF supported.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/config/database.php';

requireLogin();
if (isset($_GET['logout']))
    logout();

$conn = getDBConnection();

$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';
$category = trim($_GET['category'] ?? '');
$severity = trim($_GET['severity'] ?? '');

// Build filter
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
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
foreach ($rows as $row) {
    $summary[$row['severity']] = (int) $row['c'];
    $summary['total'] += (int) $row['c'];
}
$stmt->close();

// By category
$catBreakdown = [];
$stmt = $conn->prepare("SELECT vt.category, COUNT(*) AS c FROM violations v
    LEFT JOIN violation_types vt ON v.violation_type_id = vt.id $where GROUP BY vt.category ORDER BY c DESC");
if ($types)
    $stmt->bind_param($types, ...$params);
$stmt->execute();
$catBreakdown = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Detail rows
$stmt = $conn->prepare("SELECT v.id, v.recorded_at, v.student_id, v.notes,
    s.student_name, s.course,
    vt.name AS violation_name, vt.category, vt.severity
    FROM violations v
    LEFT JOIN students s ON v.student_id = s.student_id
    LEFT JOIN violation_types vt ON v.violation_type_id = vt.id
    $where ORDER BY v.recorded_at DESC");
if ($types)
    $stmt->bind_param($types, ...$params);
$stmt->execute();
$detail = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$cats = $conn->query("SELECT DISTINCT category FROM violation_types ORDER BY category")->fetch_all(MYSQLI_ASSOC);
$conn->close();

// ── Build export query string (passes active filters to export scripts) ────────
$exportParams = http_build_query([
    'date_from' => $dateFrom,
    'date_to' => $dateTo,
    'category' => $category,
    'severity' => $severity,
]);

function severityBadge(string $s): string
{
    return match ($s) {
        'Minor' => 'bg-secondary-container text-on-secondary-container',
        'Major' => 'bg-tertiary-fixed text-on-tertiary-fixed-variant',
        'Grave' => 'bg-error-container text-on-error-container',
        default => 'bg-surface-container text-on-surface-variant',
    };
}

renderPageHead('Reports');
?>

<script>
    function openSidebar() {
        document.getElementById('sidebar').classList.remove('-translate-x-full');
        document.getElementById('sidebarBackdrop').classList.remove('hidden');
        document.body.style.overflow = 'hidden';
    }
    function closeSidebar() {
        document.getElementById('sidebar').classList.add('-translate-x-full');
        document.getElementById('sidebarBackdrop').classList.add('hidden');
        document.body.style.overflow = '';
    }
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeSidebar();
    });
</script>

<body class="bg-background text-on-surface flex min-h-screen">
    <?php renderSidebar('reports'); ?>
    <main class="main-content flex-1 min-h-screen flex flex-col">
        <?php renderTopbar('Academic Curator', 'Reports'); ?>
        <div class="p-8 max-w-7xl mx-auto w-full space-y-8 flex-1">

            <!-- Page header + action buttons -->
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                <div>
                    <h2 class="text-3xl font-extrabold text-primary tracking-tight font-headline">Violation Reports</h2>
                    <p class="text-on-surface-variant font-medium mt-1 text-sm">Filter, review, and export system
                        reports.</p>
                </div>
                <!-- Action buttons -->
                <div class="flex flex-wrap items-center gap-2 no-print">
                    <!-- Print -->
                    <button onclick="window.print()"
                        class="flex items-center gap-2 bg-surface-container-lowest ring-1 ring-outline-variant/20
                           text-on-surface px-4 py-2.5 rounded-lg font-semibold text-sm hover:bg-surface-container-low transition-all">
                        <span class="material-symbols-outlined text-sm">print</span> Print
                    </button>
                    <!-- Export CSV -->
                    <a href="export_csv.php?<?= $exportParams ?>" class="flex items-center gap-2 bg-secondary-container text-on-secondary-container
                          px-4 py-2.5 rounded-lg font-semibold text-sm hover:opacity-90 transition-all">
                        <span class="material-symbols-outlined text-sm">table_view</span> Export CSV
                    </a>
                    <!-- Export PDF -->
                    <a href="export_pdf.php?<?= $exportParams ?>" target="_blank" class="flex items-center gap-2 bg-primary text-white
                          px-4 py-2.5 rounded-lg font-semibold text-sm hover:bg-primary-container transition-all">
                        <span class="material-symbols-outlined text-sm">picture_as_pdf</span> Export PDF
                    </a>
                </div>
            </div>

            <!-- Filters -->
            <form method="GET" class="no-print grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4
                                   bg-surface-container-lowest p-6 rounded-xl ring-1 ring-outline-variant/15">
                <div>
                    <label
                        class="block text-[10px] uppercase tracking-widest text-on-surface-variant font-bold mb-2">Date
                        From</label>
                    <input type="date" name="date_from" value="<?= htmlspecialchars($dateFrom) ?>"
                        class="w-full bg-surface-container-low border border-outline-variant/15 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:border-primary">
                </div>
                <div>
                    <label
                        class="block text-[10px] uppercase tracking-widest text-on-surface-variant font-bold mb-2">Date
                        To</label>
                    <input type="date" name="date_to" value="<?= htmlspecialchars($dateTo) ?>"
                        class="w-full bg-surface-container-low border border-outline-variant/15 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:border-primary">
                </div>
                <div>
                    <label
                        class="block text-[10px] uppercase tracking-widest text-on-surface-variant font-bold mb-2">Category</label>
                    <select name="category"
                        class="w-full bg-surface-container-low border border-outline-variant/15 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:border-primary">
                        <option value="">All Categories</option>
                        <?php foreach ($cats as $c): ?>
                            <option value="<?= htmlspecialchars($c['category']) ?>" <?= $category === $c['category'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($c['category']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label
                        class="block text-[10px] uppercase tracking-widest text-on-surface-variant font-bold mb-2">Severity</label>
                    <select name="severity"
                        class="w-full bg-surface-container-low border border-outline-variant/15 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:border-primary">
                        <option value="">All Severities</option>
                        <option value="Minor" <?= $severity === 'Minor' ? 'selected' : '' ?>>Minor</option>
                        <option value="Major" <?= $severity === 'Major' ? 'selected' : '' ?>>Major</option>
                        <option value="Grave" <?= $severity === 'Grave' ? 'selected' : '' ?>>Grave</option>
                    </select>
                </div>
                <div class="sm:col-span-2 lg:col-span-4 flex gap-3">
                    <button type="submit"
                        class="bg-primary text-white px-6 py-2 rounded-lg text-sm font-semibold hover:bg-primary-container transition-all">
                        Apply Filters
                    </button>
                    <a href="reports.php"
                        class="px-6 py-2 rounded-lg text-sm font-semibold border border-outline-variant/30 hover:bg-surface-container-low transition-all">
                        Clear
                    </a>
                </div>
            </form>

            <!-- KPI summary -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                <?php
                $kpis = [
                    ['label' => 'Total', 'value' => $summary['total'], 'color' => 'text-primary'],
                    ['label' => 'Minor', 'value' => $summary['Minor'], 'color' => 'text-on-secondary-container'],
                    ['label' => 'Major', 'value' => $summary['Major'], 'color' => 'text-on-tertiary-fixed-variant'],
                    ['label' => 'Grave', 'value' => $summary['Grave'], 'color' => 'text-on-error-container'],
                ];
                foreach ($kpis as $k): ?>
                    <div class="bg-surface-container-lowest p-5 rounded-xl ring-1 ring-outline-variant/15 text-center">
                        <p class="text-3xl font-extrabold font-headline <?= $k['color'] ?>"><?= $k['value'] ?></p>
                        <p class="text-xs font-semibold text-on-surface-variant uppercase tracking-widest mt-1">
                            <?= $k['label'] ?>
                        </p>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Category breakdown -->
            <?php if (!empty($catBreakdown)): ?>
                <div class="bg-surface-container-lowest p-6 rounded-xl ring-1 ring-outline-variant/15">
                    <h3 class="text-sm font-bold text-primary uppercase tracking-widest font-headline mb-4">By Category</h3>
                    <div class="space-y-3">
                        <?php foreach ($catBreakdown as $cb):
                            $pct = $summary['total'] > 0 ? round($cb['c'] / $summary['total'] * 100) : 0;
                            ?>
                            <div class="flex items-center gap-3">
                                <p class="text-xs font-semibold text-on-surface w-48 flex-shrink-0">
                                    <?= htmlspecialchars($cb['category']) ?>
                                </p>
                                <div class="flex-1 h-2 bg-surface-container-high rounded-full overflow-hidden">
                                    <div class="h-full bg-primary rounded-full" style="width:<?= $pct ?>%"></div>
                                </div>
                                <p class="text-xs font-bold text-primary w-8 text-right"><?= $cb['c'] ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Detail table -->
            <div class="bg-surface-container-lowest rounded-xl ring-1 ring-outline-variant/15 overflow-hidden">
                <div class="px-6 py-4 bg-surface-container-high/30 flex items-center justify-between no-print">
                    <h3 class="text-sm font-bold text-primary font-headline uppercase tracking-widest">Detail Records
                    </h3>
                    <span class="text-xs text-on-surface-variant"><?= count($detail) ?> record(s)</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-left">
                        <thead>
                            <tr class="bg-surface-container-high">
                                <th
                                    class="px-6 py-3 text-[10px] font-black uppercase tracking-widest text-on-surface-variant">
                                    #</th>
                                <th
                                    class="px-6 py-3 text-[10px] font-black uppercase tracking-widest text-on-surface-variant">
                                    Student</th>
                                <th
                                    class="px-6 py-3 text-[10px] font-black uppercase tracking-widest text-on-surface-variant">
                                    Violation</th>
                                <th
                                    class="px-6 py-3 text-[10px] font-black uppercase tracking-widest text-on-surface-variant">
                                    Severity</th>
                                <th
                                    class="px-6 py-3 text-[10px] font-black uppercase tracking-widest text-on-surface-variant">
                                    Date</th>
                                <th
                                    class="px-6 py-3 text-[10px] font-black uppercase tracking-widest text-on-surface-variant">
                                    Notes</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-outline-variant/10">
                            <?php if (empty($detail)): ?>
                                <tr>
                                    <td colspan="6" class="px-6 py-8 text-center text-sm text-on-surface-variant">No records
                                        match your filter.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($detail as $i => $d): ?>
                                    <tr class="hover:bg-surface-container-low/30 transition-colors">
                                        <td class="px-6 py-4 text-xs font-mono text-primary">
                                            #<?= str_pad($d['id'], 4, '0', STR_PAD_LEFT) ?></td>
                                        <td class="px-6 py-4">
                                            <p class="text-sm font-medium text-on-surface">
                                                <?= htmlspecialchars($d['student_name'] ?? '—') ?>
                                            </p>
                                            <p class="text-[10px] text-on-surface-variant">
                                                <?= htmlspecialchars($d['student_id']) ?>
                                            </p>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-on-surface">
                                            <?= htmlspecialchars($d['violation_name'] ?? '—') ?>
                                        </td>
                                        <td class="px-6 py-4">
                                            <span
                                                class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase <?= severityBadge($d['severity'] ?? '') ?>">
                                                <?= htmlspecialchars($d['severity'] ?? '—') ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-on-surface-variant">
                                            <?= date('M d, Y', strtotime($d['recorded_at'])) ?>
                                        </td>
                                        <td class="px-6 py-4 text-xs text-on-surface-variant italic">
                                            <?= htmlspecialchars($d['notes'] ?: '—') ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
        <?php renderFooter(); ?>
    </main>

    <style>
        @media print {
            .no-print {
                display: none !important;
            }

            aside,
            header {
                display: none !important;
            }

            main {
                margin-left: 0 !important;
            }
        }
    </style>
</body>

</html>