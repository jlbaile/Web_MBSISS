<?php
/**
 * Violation Records — violations.php
 * List, search, filter, add (with student ID autocomplete), edit, delete.
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/config/database.php';

requireLogin();
if (isset($_GET['logout']))
    logout();

$conn = getDBConnection();

// ══════════════════════════════════════════════════════════════════════════════
// AJAX — student lookup (called by JS autocomplete)
// Returns JSON: { student_id, student_name, course } or { error }
// ══════════════════════════════════════════════════════════════════════════════
if (isset($_GET['ajax']) && $_GET['ajax'] === 'student_search') {
    header('Content-Type: application/json');
    $q = trim($_GET['q'] ?? '');
    $rows = [];
    if (strlen($q) >= 2) {
        $like = "%$q%";
        $stmt = $conn->prepare(
            "SELECT student_id, student_name, course
             FROM students
             WHERE student_id LIKE ? OR student_name LIKE ?
             ORDER BY student_id
             LIMIT 8"
        );
        $stmt->bind_param('ss', $like, $like);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    }
    echo json_encode($rows);
    $conn->close();
    exit;
}

// ══════════════════════════════════════════════════════════════════════════════
// HANDLE DELETE
// ══════════════════════════════════════════════════════════════════════════════
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $stmt = $conn->prepare("DELETE FROM violations WHERE id = ?");
    $stmt->bind_param('i', $_POST['delete_id']);
    $stmt->execute();
    $stmt->close();
    header('Location: violations.php?deleted=1');
    exit;
}

// ══════════════════════════════════════════════════════════════════════════════
// HANDLE ADD
// ══════════════════════════════════════════════════════════════════════════════
$addError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_violation'])) {
    $student_id = trim($_POST['student_id'] ?? '');
    $violation_type_id = (int) ($_POST['violation_type_id'] ?? 0);
    $notes = trim($_POST['notes'] ?? '');

    // Validate format
    if (!preg_match('/^\d{2}-\d{4}$/', $student_id)) {
        $addError = 'Student ID must follow the format YY-NNNN (e.g. 22-1920).';
    } elseif ($violation_type_id === 0) {
        $addError = 'Please select a violation type.';
    } else {
        // Verify student exists
        $check = $conn->prepare("SELECT id FROM students WHERE student_id = ?");
        $check->bind_param('s', $student_id);
        $check->execute();
        $check->store_result();

        if ($check->num_rows === 0) {
            $addError = "Student ID \"{$student_id}\" was not found in the system.";
        } else {
            $stmt = $conn->prepare("INSERT INTO violations (student_id, violation_type_id, notes) VALUES (?, ?, ?)");
            $stmt->bind_param('sis', $student_id, $violation_type_id, $notes);
            $stmt->execute();
            $stmt->close();
            header('Location: violations.php?added=1');
            exit;
        }
        $check->close();
    }
}

// ══════════════════════════════════════════════════════════════════════════════
// HANDLE EDIT / UPDATE
// ══════════════════════════════════════════════════════════════════════════════
$editError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_violation'])) {
    $edit_id = (int) ($_POST['edit_id'] ?? 0);
    $violation_type_id = (int) ($_POST['violation_type_id'] ?? 0);
    $notes = trim($_POST['edit_notes'] ?? '');

    if ($edit_id === 0 || $violation_type_id === 0) {
        $editError = 'Violation type is required.';
    } else {
        $stmt = $conn->prepare("UPDATE violations SET violation_type_id = ?, notes = ? WHERE id = ?");
        $stmt->bind_param('isi', $violation_type_id, $notes, $edit_id);
        $stmt->execute();
        $stmt->close();
        header('Location: violations.php?updated=1');
        exit;
    }
}

// ══════════════════════════════════════════════════════════════════════════════
// FILTERS & PAGINATION
// ══════════════════════════════════════════════════════════════════════════════
$search = trim($_GET['search'] ?? '');
$category = trim($_GET['category'] ?? '');
$severity = trim($_GET['severity'] ?? '');

$where = "WHERE 1=1";
$params = [];
$types = '';

if ($search !== '') {
    $where .= " AND (s.student_name LIKE ? OR v.student_id LIKE ?)";
    $like = "%$search%";
    $params[] = $like;
    $params[] = $like;
    $types .= 'ss';
}
if ($category !== '') {
    $where .= " AND vt.category = ?";
    $params[] = $category;
    $types .= 's';
}
if ($severity !== '') {
    $where .= " AND vt.severity = ?";
    $params[] = $severity;
    $types .= 's';
}

$perPage = 10;
$page = max(1, (int) ($_GET['page'] ?? 1));
$offset = ($page - 1) * $perPage;

$countSql = "SELECT COUNT(*) AS c FROM violations v
             LEFT JOIN students s  ON v.student_id        = s.student_id
             LEFT JOIN violation_types vt ON v.violation_type_id = vt.id
             $where";
$stmt = $conn->prepare($countSql);
if ($types)
    $stmt->bind_param($types, ...$params);
$stmt->execute();
$totalRows = (int) $stmt->get_result()->fetch_assoc()['c'];
$stmt->close();
$totalPages = max(1, (int) ceil($totalRows / $perPage));

$dataSql = "SELECT v.id, v.student_id, v.notes, v.recorded_at, v.violation_type_id,
                   s.student_name, s.course,
                   vt.name AS violation_name, vt.category, vt.severity
            FROM violations v
            LEFT JOIN students s  ON v.student_id        = s.student_id
            LEFT JOIN violation_types vt ON v.violation_type_id = vt.id
            $where
            ORDER BY v.recorded_at DESC
            LIMIT $perPage OFFSET $offset";
$stmt = $conn->prepare($dataSql);
if ($types)
    $stmt->bind_param($types, ...$params);
$stmt->execute();
$violations = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Violation types for select menus
$vtypes = $conn->query("SELECT id, category, name, severity FROM violation_types ORDER BY category, name")->fetch_all(MYSQLI_ASSOC);

// Categories for filter
$cats = $conn->query("SELECT DISTINCT category FROM violation_types ORDER BY category")->fetch_all(MYSQLI_ASSOC);

$conn->close();

// ── Helpers ────────────────────────────────────────────────────────────────────
function severityBadge(string $s): string
{
    return match ($s) {
        'Minor' => 'bg-secondary-container text-on-secondary-container',
        'Major' => 'bg-tertiary-fixed text-on-tertiary-fixed-variant',
        'Grave' => 'bg-error-container text-on-error-container',
        default => 'bg-surface-container text-on-surface-variant',
    };
}

// Build grouped <optgroup> HTML for violation type selects (reused in both modals)
function violationTypeOptions(array $vtypes, int $selected = 0): string
{
    $html = '<option value="">— Select Type —</option>';
    $currentCat = '';
    foreach ($vtypes as $vt) {
        if ($vt['category'] !== $currentCat) {
            if ($currentCat !== '')
                $html .= '</optgroup>';
            $html .= '<optgroup label="' . htmlspecialchars($vt['category']) . '">';
            $currentCat = $vt['category'];
        }
        $sel = ($selected === (int) $vt['id']) ? ' selected' : '';
        $html .= '<option value="' . $vt['id'] . '"' . $sel . '>'
            . '[' . $vt['severity'] . '] ' . htmlspecialchars($vt['name'])
            . '</option>';
    }
    if ($currentCat !== '')
        $html .= '</optgroup>';
    return $html;
}

$inputClass = "w-full bg-surface-container-low border border-outline-variant/15 rounded-lg px-4 py-2.5 text-sm
               focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary-fixed-dim transition-all";
$labelClass = "block text-[10px] uppercase tracking-widest text-on-surface-variant font-bold mb-1.5";

renderPageHead('Violation Records');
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

    <?php renderSidebar('violations'); ?>

    <main class="main-content flex-1 min-h-screen flex flex-col">
        <?php renderTopbar('Academic Curator', 'Violation Records'); ?>

        <div class="p-8 max-w-7xl mx-auto w-full space-y-8 flex-1">

            <!-- Page header -->
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                <div>
                    <h2 class="text-3xl font-extrabold text-primary tracking-tight font-headline">Violation Records</h2>
                    <p class="text-on-surface-variant font-medium mt-1 text-sm">Manage and review student disciplinary
                        entries.</p>
                </div>
                <button onclick="openAddModal()" class="bg-primary hover:bg-primary-container text-white px-6 py-2.5 rounded-lg font-semibold
                           text-sm transition-all flex items-center gap-2">
                    <span class="material-symbols-outlined text-sm">add_circle</span>
                    Log Violation
                </button>
            </div>

            <!-- Flash alerts -->
            <?php if (isset($_GET['added'])): ?>
                <div
                    class="flex items-center gap-2 p-3 bg-secondary-container/50 rounded-lg text-on-secondary-container text-sm font-medium">
                    <span class="material-symbols-outlined text-sm">check_circle</span> Violation logged successfully.
                </div>
            <?php elseif (isset($_GET['updated'])): ?>
                <div
                    class="flex items-center gap-2 p-3 bg-secondary-container/50 rounded-lg text-on-secondary-container text-sm font-medium">
                    <span class="material-symbols-outlined text-sm">edit</span> Violation updated successfully.
                </div>
            <?php elseif (isset($_GET['deleted'])): ?>
                <div
                    class="flex items-center gap-2 p-3 bg-error-container/40 rounded-lg text-on-error-container text-sm font-medium">
                    <span class="material-symbols-outlined text-sm">delete</span> Violation record deleted.
                </div>
            <?php endif; ?>

            <!-- Filters -->
            <form method="GET" class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="bg-surface-container-lowest p-4 rounded-xl ring-1 ring-outline-variant/15">
                    <label class="<?= $labelClass ?>">Search</label>
                    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
                        placeholder="Student name or ID…" class="<?= $inputClass ?>">
                </div>
                <div class="bg-surface-container-lowest p-4 rounded-xl ring-1 ring-outline-variant/15">
                    <label class="<?= $labelClass ?>">Category</label>
                    <select name="category" class="<?= $inputClass ?>">
                        <option value="">All Categories</option>
                        <?php foreach ($cats as $c): ?>
                            <option value="<?= htmlspecialchars($c['category']) ?>" <?= $category === $c['category'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($c['category']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="bg-surface-container-lowest p-4 rounded-xl ring-1 ring-outline-variant/15">
                    <label class="<?= $labelClass ?>">Severity</label>
                    <select name="severity" class="<?= $inputClass ?>">
                        <option value="">All Severities</option>
                        <option value="Minor" <?= $severity === 'Minor' ? 'selected' : '' ?>>Minor</option>
                        <option value="Major" <?= $severity === 'Major' ? 'selected' : '' ?>>Major</option>
                        <option value="Grave" <?= $severity === 'Grave' ? 'selected' : '' ?>>Grave</option>
                    </select>
                </div>
                <div class="sm:col-span-3 flex gap-3">
                    <button type="submit" class="bg-primary text-white px-5 py-2 rounded-lg text-sm font-semibold
                               hover:bg-primary-container transition-all">Apply Filters</button>
                    <a href="violations.php" class="px-5 py-2 rounded-lg text-sm font-semibold border border-outline-variant/30
                          hover:bg-surface-container-low transition-all">Clear</a>
                </div>
            </form>

            <!-- Table -->
            <div class="bg-surface-container-lowest rounded-xl ring-1 ring-outline-variant/15 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-left">
                        <thead>
                            <tr class="bg-surface-container-high">
                                <th
                                    class="px-6 py-4 text-[10px] font-black uppercase tracking-widest text-on-surface-variant">
                                    Student ID</th>
                                <th
                                    class="px-6 py-4 text-[10px] font-black uppercase tracking-widest text-on-surface-variant">
                                    Full Name</th>
                                <th
                                    class="px-6 py-4 text-[10px] font-black uppercase tracking-widest text-on-surface-variant">
                                    Violation</th>
                                <th
                                    class="px-6 py-4 text-[10px] font-black uppercase tracking-widest text-on-surface-variant">
                                    Severity</th>
                                <th
                                    class="px-6 py-4 text-[10px] font-black uppercase tracking-widest text-on-surface-variant">
                                    Date</th>
                                <th
                                    class="px-6 py-4 text-[10px] font-black uppercase tracking-widest text-on-surface-variant text-center">
                                    Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-outline-variant/10">
                            <?php if (empty($violations)): ?>
                                <tr>
                                    <td colspan="6" class="px-6 py-10 text-center text-sm text-on-surface-variant">
                                        No violation records found.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($violations as $v): ?>
                                    <tr class="hover:bg-surface-container-low/50 transition-colors">
                                        <td class="px-6 py-4 text-sm font-medium text-primary">
                                            <?= htmlspecialchars($v['student_id']) ?>
                                        </td>
                                        <td class="px-6 py-4">
                                            <p class="text-sm font-semibold text-on-surface">
                                                <?= htmlspecialchars($v['student_name'] ?? '—') ?>
                                            </p>
                                            <p class="text-[10px] text-on-surface-variant">
                                                <?= htmlspecialchars($v['course'] ?? '') ?>
                                            </p>
                                        </td>
                                        <td class="px-6 py-4">
                                            <p class="text-sm text-on-surface">
                                                <?= htmlspecialchars($v['violation_name'] ?? '—') ?>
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
                                        <td class="px-6 py-4">
                                            <div class="flex items-center justify-center gap-1">
                                                <!-- Edit button -->
                                                <button type="button" onclick="openEditModal(
                                                <?= $v['id'] ?>,
                                                '<?= addslashes(htmlspecialchars($v['student_id'])) ?>',
                                                '<?= addslashes(htmlspecialchars($v['student_name'] ?? '')) ?>',
                                                <?= (int) $v['violation_type_id'] ?>,
                                                '<?= addslashes(htmlspecialchars($v['notes'] ?? '')) ?>'
                                            )"
                                                    class="text-slate-400 hover:text-primary transition-colors p-1 rounded-lg hover:bg-primary-fixed/30"
                                                    title="Edit">
                                                    <span class="material-symbols-outlined text-lg">edit</span>
                                                </button>
                                                <!-- Delete button -->
                                                <form method="POST" onsubmit="return confirm('Delete this violation record?')">
                                                    <input type="hidden" name="delete_id" value="<?= $v['id'] ?>">
                                                    <button type="submit"
                                                        class="text-slate-400 hover:text-error transition-colors p-1 rounded-lg hover:bg-error-container/20"
                                                        title="Delete">
                                                        <span class="material-symbols-outlined text-lg">delete_outline</span>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div class="px-6 py-4 flex items-center justify-between border-t border-outline-variant/10">
                    <p class="text-[10px] uppercase tracking-widest text-on-surface-variant font-bold">
                        Showing <?= min($offset + 1, $totalRows) ?>–<?= min($offset + $perPage, $totalRows) ?> of
                        <?= $totalRows ?> records
                    </p>
                    <div class="flex gap-1">
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&category=<?= urlencode($category) ?>&severity=<?= urlencode($severity) ?>"
                                class="px-3 py-1.5 text-xs font-bold rounded
                              <?= $i === $page ? 'bg-primary text-white' : 'text-on-surface-variant hover:text-primary' ?>">
                                <?= $i ?>
                            </a>
                        <?php endfor; ?>
                    </div>
                </div>
            </div>
        </div>

        <?php renderFooter(); ?>
    </main>

    <!-- ══════════════════════════════════════════════════════════════════════════
     ADD VIOLATION MODAL
     ══════════════════════════════════════════════════════════════════════════ -->
    <div id="addModal" class="hidden fixed inset-0 bg-black/40 z-50 flex items-center justify-center p-4"
        onclick="if(event.target===this) closeAddModal()">

        <div
            class="bg-surface-container-lowest rounded-xl p-8 w-full max-w-md ring-1 ring-outline-variant/15 shadow-2xl">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-lg font-bold text-primary font-headline">Log New Violation</h3>
                <button onclick="closeAddModal()"
                    class="text-on-surface-variant hover:text-on-surface transition-colors">
                    <span class="material-symbols-outlined">close</span>
                </button>
            </div>

            <?php if ($addError): ?>
                <div
                    class="mb-4 p-3 bg-error-container/40 rounded-lg text-on-error-container text-xs font-medium flex items-start gap-2">
                    <span class="material-symbols-outlined text-sm mt-0.5">error</span>
                    <span><?= htmlspecialchars($addError) ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" id="addViolationForm" novalidate class="space-y-4">
                <input type="hidden" name="add_violation" value="1">

                <!-- Student ID with autocomplete -->
                <div class="relative">
                    <label for="add_student_id" class="<?= $labelClass ?>">
                        Student ID <span class="text-error normal-case font-normal">*</span>
                    </label>
                    <input type="text" id="add_student_id" name="student_id"
                        value="<?= htmlspecialchars($_POST['student_id'] ?? '') ?>" placeholder="e.g. 22-1920"
                        maxlength="7" autocomplete="off" class="<?= $inputClass ?> font-mono tracking-wider">
                    <p class="text-[10px] text-on-surface-variant mt-1">
                        Dash is inserted automatically after 2 digits. Type to search.
                    </p>
                    <!-- Autocomplete dropdown -->
                    <ul id="add_suggest_list" class="hidden absolute z-50 left-0 right-0 bg-surface-container-lowest
                           border border-outline-variant/20 rounded-lg shadow-lg mt-1 overflow-hidden
                           divide-y divide-outline-variant/10 max-h-48 overflow-y-auto">
                    </ul>
                </div>

                <!-- Student Name (auto-filled, read-only) -->
                <div>
                    <label for="add_student_name" class="<?= $labelClass ?>">
                        Student Name
                        <span class="normal-case font-normal text-on-surface-variant">(auto-filled)</span>
                    </label>
                    <input type="text" id="add_student_name" readonly
                        placeholder="Auto-filled when Student ID is selected"
                        class="<?= $inputClass ?> bg-surface-container-high cursor-not-allowed text-on-surface-variant">
                </div>

                <!-- Violation Type -->
                <div>
                    <label for="add_vtype" class="<?= $labelClass ?>">
                        Violation Type <span class="text-error normal-case font-normal">*</span>
                    </label>
                    <select id="add_vtype" name="violation_type_id" required class="<?= $inputClass ?>">
                        <?= violationTypeOptions($vtypes) ?>
                    </select>
                </div>

                <!-- Notes -->
                <div>
                    <label class="<?= $labelClass ?>">
                        Notes <span class="normal-case font-normal text-on-surface-variant">(optional)</span>
                    </label>
                    <textarea name="notes" rows="3" placeholder="Additional details…"
                        class="<?= $inputClass ?> resize-none"></textarea>
                </div>

                <!-- Client error -->
                <div id="addClientError"
                    class="hidden p-3 bg-error-container/40 rounded-lg text-on-error-container text-xs font-medium flex items-start gap-2">
                    <span class="material-symbols-outlined text-sm mt-0.5">error</span>
                    <span id="addClientErrorMsg"></span>
                </div>

                <div class="flex gap-3 pt-2">
                    <button type="submit" class="flex-1 bg-gradient-to-r from-primary to-primary-container text-white font-semibold
                               py-3 rounded-lg text-sm hover:opacity-90 active:scale-95 transition-all">
                        Save Violation
                    </button>
                    <button type="button" onclick="closeAddModal()" class="px-5 py-3 rounded-lg text-sm font-semibold border border-outline-variant/30
                               hover:bg-surface-container-low transition-all">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ══════════════════════════════════════════════════════════════════════════
     EDIT VIOLATION MODAL
     ══════════════════════════════════════════════════════════════════════════ -->
    <div id="editModal" class="hidden fixed inset-0 bg-black/40 z-50 flex items-center justify-center p-4"
        onclick="if(event.target===this) closeEditModal()">

        <div
            class="bg-surface-container-lowest rounded-xl p-8 w-full max-w-md ring-1 ring-outline-variant/15 shadow-2xl">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-lg font-bold text-primary font-headline">Edit Violation Record</h3>
                <button onclick="closeEditModal()"
                    class="text-on-surface-variant hover:text-on-surface transition-colors">
                    <span class="material-symbols-outlined">close</span>
                </button>
            </div>

            <?php if ($editError): ?>
                <div
                    class="mb-4 p-3 bg-error-container/40 rounded-lg text-on-error-container text-xs font-medium flex items-start gap-2">
                    <span class="material-symbols-outlined text-sm mt-0.5">error</span>
                    <span><?= htmlspecialchars($editError) ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-4">
                <input type="hidden" name="edit_violation" value="1">
                <input type="hidden" name="edit_id" id="edit_id">

                <!-- Student info (display-only) -->
                <div class="p-4 bg-surface-container-low rounded-lg border-l-4 border-primary-container">
                    <p class="text-[10px] font-bold text-on-surface-variant uppercase tracking-tighter mb-1">Student</p>
                    <p id="edit_student_display" class="text-sm font-semibold text-primary"></p>
                </div>

                <!-- Violation Type -->
                <div>
                    <label for="edit_vtype" class="<?= $labelClass ?>">
                        Violation Type <span class="text-error normal-case font-normal">*</span>
                    </label>
                    <select id="edit_vtype" name="violation_type_id" required class="<?= $inputClass ?>">
                        <?= violationTypeOptions($vtypes) ?>
                    </select>
                </div>

                <!-- Notes -->
                <div>
                    <label for="edit_notes" class="<?= $labelClass ?>">
                        Notes <span class="normal-case font-normal text-on-surface-variant">(optional)</span>
                    </label>
                    <textarea id="edit_notes" name="edit_notes" rows="3" placeholder="Additional details…"
                        class="<?= $inputClass ?> resize-none"></textarea>
                </div>

                <div class="flex gap-3 pt-2">
                    <button type="submit"
                        class="flex-1 bg-gradient-to-r from-primary to-primary-container text-white font-semibold
                               py-3 rounded-lg text-sm hover:opacity-90 active:scale-95 transition-all flex items-center justify-center gap-2">
                        <span class="material-symbols-outlined text-sm">save</span>
                        Update Violation
                    </button>
                    <button type="button" onclick="closeEditModal()" class="px-5 py-3 rounded-lg text-sm font-semibold border border-outline-variant/30
                               hover:bg-surface-container-low transition-all">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ══════════════════════════════════════════════════════════════════════════
     JAVASCRIPT
     ══════════════════════════════════════════════════════════════════════════ -->
    <script>
        // ── Modal helpers ─────────────────────────────────────────────────────────────
        function openAddModal() { document.getElementById('addModal').classList.remove('hidden'); }
        function closeAddModal() { document.getElementById('addModal').classList.add('hidden'); hideSuggest(); }
        function openEditModal(id, studentId, studentName, vtypeId, notes) {
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_student_display').textContent = studentId + ' — ' + studentName;
            document.getElementById('edit_vtype').value = vtypeId;
            document.getElementById('edit_notes').value = notes;
            document.getElementById('editModal').classList.remove('hidden');
        }
        function closeEditModal() { document.getElementById('editModal').classList.add('hidden'); }

        // ── Student ID: auto-dash, digits only, max 7 chars ───────────────────────────
        const addIdInput = document.getElementById('add_student_id');
        const addNameInput = document.getElementById('add_student_name');
        const suggestList = document.getElementById('add_suggest_list');

        addIdInput.addEventListener('keydown', function (e) {
            const nav = ['Backspace', 'Delete', 'ArrowLeft', 'ArrowRight', 'Tab', 'Home', 'End'];
            if (!nav.includes(e.key) && !/^\d$/.test(e.key)) e.preventDefault();
        });

        addIdInput.addEventListener('input', function () {
            // Auto-dash formatting
            let digits = this.value.replace(/\D/g, '').slice(0, 6);
            this.value = digits.length > 2 ? digits.slice(0, 2) + '-' + digits.slice(2) : digits;

            // Trigger autocomplete
            fetchSuggestions(this.value);
        });

        // ── Autocomplete fetch ────────────────────────────────────────────────────────
        let debounceTimer = null;

        function fetchSuggestions(q) {
            clearTimeout(debounceTimer);
            if (q.replace('-', '').length < 2) { hideSuggest(); addNameInput.value = ''; return; }

            debounceTimer = setTimeout(() => {
                fetch('violations.php?ajax=student_search&q=' + encodeURIComponent(q))
                    .then(r => r.json())
                    .then(rows => {
                        suggestList.innerHTML = '';
                        if (!rows.length) { hideSuggest(); return; }

                        rows.forEach(row => {
                            const li = document.createElement('li');
                            li.className = 'px-4 py-2.5 cursor-pointer hover:bg-surface-container-low transition-colors';
                            li.innerHTML = `<span class="font-mono font-bold text-primary text-sm">${row.student_id}</span>
                                    <span class="text-on-surface text-sm ml-2">${row.student_name}</span>
                                    <span class="block text-[10px] text-on-surface-variant">${row.course || ''}</span>`;
                            li.addEventListener('mousedown', function (e) {
                                e.preventDefault(); // prevent blur before click registers
                                selectStudent(row.student_id, row.student_name);
                            });
                            suggestList.appendChild(li);
                        });
                        suggestList.classList.remove('hidden');
                    })
                    .catch(() => hideSuggest());
            }, 250);
        }

        function selectStudent(id, name) {
            addIdInput.value = id;
            addNameInput.value = name;
            hideSuggest();
        }

        function hideSuggest() {
            suggestList.classList.add('hidden');
            suggestList.innerHTML = '';
        }

        // Hide dropdown when clicking outside
        document.addEventListener('click', function (e) {
            if (!addIdInput.contains(e.target) && !suggestList.contains(e.target)) hideSuggest();
        });

        // Clear name if user manually changes ID after selecting
        addIdInput.addEventListener('blur', function () {
            setTimeout(hideSuggest, 150); // small delay so mousedown on list fires first
        });

        // ── Client-side validation for Add form ───────────────────────────────────────
        document.getElementById('addViolationForm').addEventListener('submit', function (e) {
            const id = addIdInput.value.trim();
            const vtype = document.getElementById('add_vtype').value;
            let msg = '';

            if (!/^\d{2}-\d{4}$/.test(id)) {
                msg = 'Student ID must follow the format YY-NNNN (e.g. 22-1920).';
            } else if (!vtype) {
                msg = 'Please select a violation type.';
            }

            if (msg) {
                e.preventDefault();
                const box = document.getElementById('addClientError');
                document.getElementById('addClientErrorMsg').textContent = msg;
                box.classList.remove('hidden');
                box.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        });

        // Re-open add modal if server returned an error
        <?php if ($addError): ?>
            openAddModal();
        <?php endif; ?>

        // Re-open edit modal if server returned an error
        <?php if ($editError): ?>
            document.getElementById('editModal').classList.remove('hidden');
        <?php endif; ?>
    </script>

</body>

</html>