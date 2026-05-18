<?php
/**
 * Global Search — search.php
 * Searches across students and violations from the topbar input.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/config/database.php';

requireLogin();
if (isset($_GET['logout']))
    logout();

$q = trim($_GET['q'] ?? '');

$students = [];
$violations = [];

if ($q !== '') {
    $conn = getDBConnection();
    $like = "%$q%";

    // ── Students: match on student_id or student_name ──────────────
    $stmt = $conn->prepare("
        SELECT student_id, student_name, course, college, contact_number
        FROM   students
        WHERE  student_id   LIKE ?
            OR student_name LIKE ?
        ORDER  BY student_name
        LIMIT  20
    ");
    $stmt->bind_param('ss', $like, $like);
    $stmt->execute();
    $students = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    // ── Violations: match on student name, student ID, or violation type ──
    $stmt = $conn->prepare("
        SELECT v.id, v.student_id, v.recorded_at, v.notes,
               s.student_name, s.course,
               vt.name AS violation_name, vt.category, vt.severity
        FROM   violations v
        LEFT   JOIN students       s  ON v.student_id       = s.student_id
        LEFT   JOIN violation_types vt ON v.violation_type_id = vt.id
        WHERE  s.student_name LIKE ?
            OR v.student_id   LIKE ?
            OR vt.name        LIKE ?
        ORDER  BY v.recorded_at DESC
        LIMIT  30
    ");
    $stmt->bind_param('sss', $like, $like, $like);
    $stmt->execute();
    $violations = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $conn->close();
}

// ── Severity badge helper ──────────────────────────────────────────
function severityBadge(string $s): string
{
    return match ($s) {
        'Minor' => 'bg-secondary-container text-on-secondary-container',
        'Major' => 'bg-tertiary-fixed text-on-tertiary-fixed-variant',
        'Grave' => 'bg-error-container text-on-error-container',
        default => 'bg-surface-container text-on-surface-variant',
    };
}

// ── Highlight matched keyword in a string ─────────────────────────
function highlight(string $text, string $q): string
{
    if ($q === '')
        return htmlspecialchars($text);
    $escaped = htmlspecialchars($text);
    $safe_q = preg_quote(htmlspecialchars($q), '/');
    return preg_replace(
        "/($safe_q)/i",
        '<mark class="bg-primary-fixed text-primary rounded px-0.5">$1</mark>',
        $escaped
    );
}

renderPageHead('Search Results');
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
    <?php renderSidebar(''); ?>

    <main class="main-content flex-1 min-h-screen flex flex-col">
        <?php renderTopbar('Global Search', 'Results'); ?>

        <div class="p-8 max-w-7xl mx-auto w-full space-y-10 flex-1">

            <!-- ── Search bar ── -->
            <form method="GET" action="search.php" class="flex gap-3">
                <div class="relative flex-1">
                    <span
                        class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400">search</span>
                    <input type="text" name="q" value="<?= htmlspecialchars($q) ?>"
                        placeholder="Search students, violations…" autofocus class="w-full pl-10 pr-4 py-3 bg-surface-container-lowest ring-1 ring-outline-variant/15
                           rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-primary-fixed-dim">
                </div>
                <button type="submit"
                    class="bg-primary text-white px-6 py-3 rounded-xl font-semibold text-sm hover:bg-primary-container transition-all">
                    Search
                </button>
                <?php if ($q !== ''): ?>
                    <a href="search.php" class="px-5 py-3 rounded-xl text-sm font-semibold border border-outline-variant/30
                      hover:bg-surface-container-low transition-all flex items-center">
                        Clear
                    </a>
                <?php endif; ?>
            </form>

            <?php if ($q === ''): ?>
                <!-- ── Empty state ── -->
                <div class="text-center py-20">
                    <span class="material-symbols-outlined text-6xl text-on-surface-variant/30">manage_search</span>
                    <p class="mt-4 text-on-surface-variant font-medium">
                        Type a student name, ID, or violation type above to search.
                    </p>
                </div>

            <?php elseif (empty($students) && empty($violations)): ?>
                <!-- ── No results ── -->
                <div class="text-center py-20">
                    <span class="material-symbols-outlined text-6xl text-on-surface-variant/30">search_off</span>
                    <p class="mt-4 text-on-surface-variant font-medium">
                        No results found for <strong>"<?= htmlspecialchars($q) ?>"</strong>.
                    </p>
                    <p class="text-sm text-on-surface-variant/70 mt-1">Try a different name, student ID, or violation type.
                    </p>
                </div>

            <?php else: ?>
                <!-- ── Result summary ── -->
                <div class="flex items-center gap-3">
                    <span class="material-symbols-outlined text-primary">info</span>
                    <p class="text-sm text-on-surface-variant">
                        Showing results for <strong class="text-primary">"<?= htmlspecialchars($q) ?>"</strong>
                        — <?= count($students) ?> student(s) &nbsp;·&nbsp; <?= count($violations) ?> violation record(s)
                    </p>
                </div>

                <!-- ── Students section ── -->
                <?php if (!empty($students)): ?>
                    <section>
                        <div class="flex items-center gap-2 mb-4">
                            <span class="material-symbols-outlined text-primary">person_search</span>
                            <h2 class="text-sm font-bold text-primary uppercase tracking-widest font-headline">
                                Students
                                <span class="ml-2 px-2 py-0.5 rounded-full bg-primary-fixed text-primary text-[10px]">
                                    <?= count($students) ?>
                                </span>
                            </h2>
                        </div>

                        <div class="bg-surface-container-lowest rounded-xl ring-1 ring-outline-variant/15 overflow-hidden">
                            <table class="w-full border-collapse text-left">
                                <thead>
                                    <tr class="bg-surface-container-high">
                                        <th
                                            class="px-6 py-3 text-[10px] font-black uppercase tracking-widest text-on-surface-variant">
                                            Student</th>
                                        <th
                                            class="px-6 py-3 text-[10px] font-black uppercase tracking-widest text-on-surface-variant">
                                            Course</th>
                                        <th
                                            class="px-6 py-3 text-[10px] font-black uppercase tracking-widest text-on-surface-variant">
                                            College</th>
                                        <th
                                            class="px-6 py-3 text-[10px] font-black uppercase tracking-widest text-on-surface-variant">
                                            Contact</th>
                                        <th
                                            class="px-6 py-3 text-[10px] font-black uppercase tracking-widest text-on-surface-variant text-right">
                                            Action</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-outline-variant/10">
                                    <?php foreach ($students as $s): ?>
                                        <tr class="hover:bg-surface-container-low transition-colors">
                                            <td class="px-6 py-4">
                                                <p class="text-sm font-semibold text-on-surface">
                                                    <?= highlight($s['student_name'] ?? '—', $q) ?>
                                                </p>
                                                <p class="text-[10px] text-on-surface-variant font-mono">
                                                    <?= highlight($s['student_id'], $q) ?>
                                                </p>
                                            </td>
                                            <td class="px-6 py-4 text-xs text-on-surface-variant">
                                                <?= htmlspecialchars($s['course'] ?: '—') ?>
                                            </td>
                                            <td class="px-6 py-4 text-xs text-on-surface-variant">
                                                <?= htmlspecialchars($s['college'] ?: '—') ?>
                                            </td>
                                            <td class="px-6 py-4 text-xs text-on-surface-variant">
                                                <?= htmlspecialchars($s['contact_number'] ?: '—') ?>
                                            </td>
                                            <td class="px-6 py-4 text-right">
                                                <a href="students.php?search=<?= urlencode($s['student_id']) ?>" class="inline-flex items-center gap-1 text-xs font-semibold text-primary
                                          hover:underline underline-offset-4">
                                                    <span class="material-symbols-outlined text-sm">open_in_new</span>
                                                    View Profile
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </section>
                <?php endif; ?>

                <!-- ── Violations section ── -->
                <?php if (!empty($violations)): ?>
                    <section>
                        <div class="flex items-center gap-2 mb-4">
                            <span class="material-symbols-outlined text-primary">assignment_late</span>
                            <h2 class="text-sm font-bold text-primary uppercase tracking-widest font-headline">
                                Violation Records
                                <span class="ml-2 px-2 py-0.5 rounded-full bg-primary-fixed text-primary text-[10px]">
                                    <?= count($violations) ?>
                                </span>
                            </h2>
                        </div>

                        <div class="bg-surface-container-lowest rounded-xl ring-1 ring-outline-variant/15 overflow-hidden">
                            <table class="w-full border-collapse text-left">
                                <thead>
                                    <tr class="bg-surface-container-high">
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
                                        <th
                                            class="px-6 py-3 text-[10px] font-black uppercase tracking-widest text-on-surface-variant text-right">
                                            Action</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-outline-variant/10">
                                    <?php foreach ($violations as $v): ?>
                                        <tr class="hover:bg-surface-container-low transition-colors">
                                            <td class="px-6 py-4">
                                                <p class="text-sm font-semibold text-on-surface">
                                                    <?= highlight($v['student_name'] ?? '—', $q) ?>
                                                </p>
                                                <p class="text-[10px] text-on-surface-variant font-mono">
                                                    <?= highlight($v['student_id'], $q) ?>
                                                </p>
                                            </td>
                                            <td class="px-6 py-4">
                                                <p class="text-sm text-on-surface">
                                                    <?= highlight($v['violation_name'] ?? '—', $q) ?>
                                                </p>
                                                <p class="text-[10px] text-on-surface-variant">
                                                    <?= htmlspecialchars($v['category'] ?? '') ?>
                                                </p>
                                            </td>
                                            <td class="px-6 py-4">
                                                <span
                                                    class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase <?= severityBadge($v['severity'] ?? '') ?>">
                                                    <?= htmlspecialchars($v['severity'] ?? '—') ?>
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 text-sm text-on-surface-variant">
                                                <?= date('M d, Y', strtotime($v['recorded_at'])) ?>
                                            </td>
                                            <td class="px-6 py-4 text-xs text-on-surface-variant italic">
                                                <?= htmlspecialchars($v['notes'] ?: '—') ?>
                                            </td>
                                            <td class="px-6 py-4 text-right">
                                                <a href="students.php?search=<?= urlencode($v['student_id']) ?>" class="inline-flex items-center gap-1 text-xs font-semibold text-primary
                                          hover:underline underline-offset-4">
                                                    <span class="material-symbols-outlined text-sm">open_in_new</span>
                                                    View Student
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </section>
                <?php endif; ?>

            <?php endif; ?>
        </div>

        <?php renderFooter(); ?>
    </main>
</body>

</html>