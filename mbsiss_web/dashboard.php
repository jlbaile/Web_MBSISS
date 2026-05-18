<?php
/**
 * Dashboard — dashboard.php
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/config/database.php';

requireLogin();
if (isset($_GET['logout']))
    logout();

// ── Data queries ───────────────────────────────────────────────────────────────
$conn = getDBConnection();

// Violations today
$todayCount = 0;
$r = $conn->query("SELECT COUNT(*) AS c FROM violations WHERE DATE(recorded_at) = CURDATE()");
if ($r)
    $todayCount = (int) $r->fetch_assoc()['c'];

// Violations this week
$weekCount = 0;
$r = $conn->query("SELECT COUNT(*) AS c FROM violations WHERE recorded_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
if ($r)
    $weekCount = (int) $r->fetch_assoc()['c'];

// Most common violation type (all time)
$mostCommon = '—';
$r = $conn->query("
    SELECT vt.name, COUNT(*) AS c
    FROM violations v
    JOIN violation_types vt ON v.violation_type_id = vt.id
    GROUP BY vt.name ORDER BY c DESC LIMIT 1
");
if ($r && $row = $r->fetch_assoc())
    $mostCommon = $row['name'];

// Total students
$totalStudents = 0;
$r = $conn->query("SELECT COUNT(*) AS c FROM students WHERE student_id != '' AND student_id NOT LIKE 'Birthdate:%'");
if ($r)
    $totalStudents = (int) $r->fetch_assoc()['c'];

// Recent 5 violations
$recent = [];
$r = $conn->query("
    SELECT v.id, v.recorded_at, v.student_id,
           s.student_name, s.course,
           vt.name AS violation_name, vt.severity
    FROM violations v
    LEFT JOIN students s ON v.student_id = s.student_id
    LEFT JOIN violation_types vt ON v.violation_type_id = vt.id
    ORDER BY v.recorded_at DESC
    LIMIT 5
");
if ($r)
    while ($row = $r->fetch_assoc())
        $recent[] = $row;

// ── CHART 1: Daily violations — last 30 days ───────────────────────────────────
// Build a full 30-day date spine so days with 0 violations still appear
$dateSpine = [];
for ($i = 29; $i >= 0; $i--) {
    $dateSpine[date('Y-m-d', strtotime("-{$i} days"))] = 0;
}
$r = $conn->query("
    SELECT DATE(recorded_at) AS day, COUNT(*) AS c
    FROM   violations
    WHERE  recorded_at >= DATE_SUB(CURDATE(), INTERVAL 29 DAY)
    GROUP  BY day
    ORDER  BY day
");
if ($r) {
    while ($row = $r->fetch_assoc()) {
        if (isset($dateSpine[$row['day']])) {
            $dateSpine[$row['day']] = (int) $row['c'];
        }
    }
}
$chartLabels = array_map(fn($d) => date('M d', strtotime($d)), array_keys($dateSpine));
$chartData = array_values($dateSpine);

// ── CHART 2: Severity breakdown (doughnut) ─────────────────────────────────────
$severityCounts = ['Minor' => 0, 'Major' => 0, 'Grave' => 0];
$r = $conn->query("
    SELECT vt.severity, COUNT(*) AS c
    FROM   violations v
    JOIN   violation_types vt ON v.violation_type_id = vt.id
    GROUP  BY vt.severity
");
if ($r) {
    while ($row = $r->fetch_assoc()) {
        if (isset($severityCounts[$row['severity']])) {
            $severityCounts[$row['severity']] = (int) $row['c'];
        }
    }
}
$totalViolations = array_sum($severityCounts);

$conn->close();

// ── Severity badge helper ──────────────────────────────────────────────────────
function severityBadge(string $severity): string
{
    return match ($severity) {
        'Minor' => 'bg-secondary-container text-on-secondary-container',
        'Major' => 'bg-tertiary-fixed text-on-tertiary-fixed-variant',
        'Grave' => 'bg-error-container text-on-error-container',
        default => 'bg-surface-container text-on-surface-variant',
    };
}

renderPageHead('Dashboard');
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



<body class="bg-surface text-on-surface flex min-h-screen">
    <?php renderSidebar('dashboard'); ?>



    <main class="main-content flex-1 min-h-screen flex flex-col">
        <?php renderTopbar('Academic Curator', 'Dashboard'); ?>

        <section class="p-8 flex-1 space-y-10">

            <!-- ── KPI Cards ── -->
            <div>
                <p class="text-xs font-bold uppercase tracking-widest text-on-surface-variant mb-4">Institutional Pulse
                </p>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">

                    <!-- Violations Today -->
                    <div
                        class="bg-surface-container-lowest p-6 rounded-xl ring-1 ring-outline-variant/15 flex flex-col gap-2">
                        <span class="material-symbols-outlined text-primary">today</span>
                        <p class="text-xs font-semibold text-on-surface-variant uppercase tracking-wider">Violations
                            Today</p>
                        <p class="text-4xl font-extrabold text-primary font-headline"><?= $todayCount ?></p>
                    </div>

                    <!-- This Week -->
                    <div
                        class="bg-surface-container-lowest p-6 rounded-xl ring-1 ring-outline-variant/15 flex flex-col gap-2">
                        <span class="material-symbols-outlined text-primary">date_range</span>
                        <p class="text-xs font-semibold text-on-surface-variant uppercase tracking-wider">This Week</p>
                        <p class="text-4xl font-extrabold text-primary font-headline"><?= $weekCount ?></p>
                    </div>

                    <!-- Most Common -->
                    <div
                        class="bg-surface-container-lowest p-6 rounded-xl ring-1 ring-outline-variant/15 flex flex-col gap-2">
                        <span class="material-symbols-outlined text-primary">bar_chart</span>
                        <p class="text-xs font-semibold text-on-surface-variant uppercase tracking-wider">Most Common
                        </p>
                        <p class="text-base font-bold text-primary leading-tight"><?= htmlspecialchars($mostCommon) ?>
                        </p>
                    </div>

                    <!-- Total Students -->
                    <div
                        class="bg-surface-container-lowest p-6 rounded-xl ring-1 ring-outline-variant/15 flex flex-col gap-2">
                        <span class="material-symbols-outlined text-primary">group</span>
                        <p class="text-xs font-semibold text-on-surface-variant uppercase tracking-wider">Registered
                            Students</p>
                        <p class="text-4xl font-extrabold text-primary font-headline"><?= $totalStudents ?></p>
                    </div>
                </div>
            </div>

            <!-- ── Charts Row ── -->
            <div>
                <p class="text-xs font-bold uppercase tracking-widest text-on-surface-variant mb-4">Violation Analytics
                </p>
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

                    <!-- Line Chart — Daily Trend (spans 2/3) -->
                    <div
                        class="lg:col-span-2 bg-surface-container-lowest p-6 rounded-xl ring-1 ring-outline-variant/15">
                        <div class="flex items-center justify-between mb-4">
                            <div>
                                <h3 class="text-sm font-bold text-primary font-headline uppercase tracking-widest">
                                    Daily Violations
                                </h3>
                                <p class="text-[10px] text-on-surface-variant mt-0.5">Last 30 days</p>
                            </div>
                            <span class="px-2 py-1 rounded-full bg-primary-fixed text-primary text-[10px] font-bold">
                                <?= array_sum($chartData) ?> total
                            </span>
                        </div>
                        <div class="relative h-52">
                            <canvas id="trendChart"></canvas>
                        </div>
                    </div>

                    <!-- Doughnut Chart — Severity Breakdown (spans 1/3) -->
                    <div class="bg-surface-container-lowest p-6 rounded-xl ring-1 ring-outline-variant/15">
                        <div class="mb-4">
                            <h3 class="text-sm font-bold text-primary font-headline uppercase tracking-widest">
                                By Severity
                            </h3>
                            <p class="text-[10px] text-on-surface-variant mt-0.5">All time</p>
                        </div>

                        <?php if ($totalViolations === 0): ?>
                            <!-- Empty state -->
                            <div class="flex flex-col items-center justify-center h-52 text-on-surface-variant/50">
                                <span class="material-symbols-outlined text-4xl mb-2">donut_large</span>
                                <p class="text-xs">No violations recorded yet.</p>
                            </div>
                        <?php else: ?>
                            <div class="relative h-40 mb-4">
                                <canvas id="severityChart"></canvas>
                                <!-- Centre label -->
                                <div class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none">
                                    <p class="text-2xl font-extrabold text-primary font-headline"><?= $totalViolations ?>
                                    </p>
                                    <p class="text-[10px] uppercase tracking-widest text-on-surface-variant">Total</p>
                                </div>
                            </div>
                            <!-- Legend -->
                            <div class="space-y-2">
                                <?php
                                $legendItems = [
                                    ['label' => 'Minor', 'color' => 'bg-[#accec1]', 'text' => 'text-on-secondary-container', 'count' => $severityCounts['Minor']],
                                    ['label' => 'Major', 'color' => 'bg-[#ffb597]', 'text' => 'text-on-tertiary-fixed-variant', 'count' => $severityCounts['Major']],
                                    ['label' => 'Grave', 'color' => 'bg-[#ff897d]', 'text' => 'text-on-error-container', 'count' => $severityCounts['Grave']],
                                ];
                                foreach ($legendItems as $item):
                                    $pct = $totalViolations > 0 ? round($item['count'] / $totalViolations * 100) : 0;
                                    ?>
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center gap-2">
                                            <span class="w-2.5 h-2.5 rounded-full <?= $item['color'] ?> flex-shrink-0"></span>
                                            <span class="text-xs font-medium text-on-surface"><?= $item['label'] ?></span>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <span class="text-xs font-bold text-on-surface"><?= $item['count'] ?></span>
                                            <span class="text-[10px] text-on-surface-variant w-8 text-right"><?= $pct ?>%</span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- ── Recent Incident Log ── -->
            <div class="bg-surface-container-lowest rounded-xl ring-1 ring-outline-variant/15 overflow-hidden">
                <div class="px-8 py-5 flex items-center justify-between bg-surface-container-high/30">
                    <h3 class="text-sm font-bold text-primary font-headline uppercase tracking-widest">Recent Incident
                        Log</h3>
                    <a href="violations.php"
                        class="text-primary text-xs font-bold hover:underline underline-offset-4">View Full Registry
                        →</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse">
                        <thead>
                            <tr class="bg-surface-container-high text-left">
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
                                    class="px-6 py-3 text-[10px] font-black uppercase tracking-widest text-on-surface-variant text-right">
                                    Date & Time</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-outline-variant/10">
                            <?php if (empty($recent)): ?>
                                <tr>
                                    <td colspan="4" class="px-6 py-8 text-center text-sm text-on-surface-variant">No
                                        violations recorded yet.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($recent as $v): ?>
                                    <tr class="hover:bg-surface-container-low transition-colors">
                                        <td class="px-6 py-4">
                                            <p class="text-sm font-semibold text-on-surface">
                                                <?= htmlspecialchars($v['student_name'] ?? 'Unknown') ?>
                                            </p>
                                            <p class="text-[10px] text-on-surface-variant">
                                                <?= htmlspecialchars($v['student_id']) ?>
                                            </p>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-on-surface-variant">
                                            <?= htmlspecialchars($v['violation_name'] ?? '—') ?>
                                        </td>
                                        <td class="px-6 py-4">
                                            <span
                                                class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase <?= severityBadge($v['severity'] ?? '') ?>">
                                                <?= htmlspecialchars($v['severity'] ?? '—') ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-on-surface-variant text-right font-mono">
                                            <?= date('M d, Y', strtotime($v['recorded_at'])) ?><br>
                                            <span class="text-[10px]"><?= date('h:i A', strtotime($v['recorded_at'])) ?></span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- ── Quick Actions ── -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <a href="violations.php?action=add"
                    class="bg-primary text-on-primary p-5 rounded-xl flex items-center gap-3 hover:bg-primary-container transition-all">
                    <span class="material-symbols-outlined">add_circle</span>
                    <span class="font-semibold text-sm">Log New Violation</span>
                </a>
                <a href="students.php"
                    class="bg-surface-container-lowest ring-1 ring-outline-variant/15 p-5 rounded-xl flex items-center gap-3 hover:bg-surface-container-low transition-all">
                    <span class="material-symbols-outlined text-primary">person_search</span>
                    <span class="font-semibold text-sm text-on-surface">Search Student</span>
                </a>
                <a href="reports.php"
                    class="bg-surface-container-lowest ring-1 ring-outline-variant/15 p-5 rounded-xl flex items-center gap-3 hover:bg-surface-container-low transition-all">
                    <span class="material-symbols-outlined text-primary">analytics</span>
                    <span class="font-semibold text-sm text-on-surface">Generate Report</span>
                </a>
            </div>

        </section>
        <?php renderFooter(); ?>
    </main>

    <!-- ── Chart.js CDN ── -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <script>
        // ── Shared defaults ────────────────────────────────────────────────
        Chart.defaults.font.family = "'Inter', sans-serif";
        Chart.defaults.color = '#43474f';

        // ── LINE CHART — Daily trend ───────────────────────────────────────
        const trendCtx = document.getElementById('trendChart').getContext('2d');

        // Gradient fill
        const gradient = trendCtx.createLinearGradient(0, 0, 0, 200);
        gradient.addColorStop(0, 'rgba(0, 25, 60, 0.15)');
        gradient.addColorStop(1, 'rgba(0, 25, 60, 0)');

        new Chart(trendCtx, {
            type: 'line',
            data: {
                labels: <?= json_encode($chartLabels) ?>,
                datasets: [{
                    label: 'Violations',
                    data: <?= json_encode($chartData) ?>,
                    borderColor: '#00193c',
                    backgroundColor: gradient,
                    borderWidth: 2,
                    pointRadius: 3,
                    pointHoverRadius: 5,
                    pointBackgroundColor: '#00193c',
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 2,
                    tension: 0.4,
                    fill: true,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#00193c',
                        titleColor: '#abc7ff',
                        bodyColor: '#ffffff',
                        padding: 10,
                        cornerRadius: 8,
                        callbacks: {
                            title: ctx => ctx[0].label,
                            label: ctx => ` ${ctx.parsed.y} violation${ctx.parsed.y !== 1 ? 's' : ''}`,
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: {
                            font: { size: 9 },
                            maxTicksLimit: 10,
                            maxRotation: 0,
                        }
                    },
                    y: {
                        beginAtZero: true,
                        grid: { color: 'rgba(196,198,209,0.2)' },
                        ticks: {
                            font: { size: 9 },
                            stepSize: 1,
                            precision: 0,
                        }
                    }
                }
            }
        });

        // ── DOUGHNUT CHART — Severity breakdown ───────────────────────────
        <?php if ($totalViolations > 0): ?>
            const severityCtx = document.getElementById('severityChart').getContext('2d');
            new Chart(severityCtx, {
                type: 'doughnut',
                data: {
                    labels: ['Minor', 'Major', 'Grave'],
                    datasets: [{
                        data: [
                            <?= $severityCounts['Minor'] ?>,
                            <?= $severityCounts['Major'] ?>,
                            <?= $severityCounts['Grave'] ?>,
                        ],
                        backgroundColor: ['#accec1', '#ffb597', '#ff897d'],
                        borderColor: ['#ffffff', '#ffffff', '#ffffff'],
                        borderWidth: 3,
                        hoverOffset: 6,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '72%',
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#00193c',
                            titleColor: '#abc7ff',
                            bodyColor: '#ffffff',
                            padding: 10,
                            cornerRadius: 8,
                            callbacks: {
                                label: ctx => ` ${ctx.label}: ${ctx.parsed} (${Math.round(ctx.parsed / <?= $totalViolations ?> * 100)}%)`,
                            }
                        }
                    }
                }
            });
        <?php endif; ?>
    </script>

</body>

</html>