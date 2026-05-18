<?php
/**
 * Violation Type Management — violation_types.php
 * Add, Edit, Delete violation types used across the system.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/config/database.php';

requireLogin();
if (isset($_GET['logout']))
    logout();

$conn = getDBConnection();

$error = '';
$success = '';

// ═══════════════════════════════════════════════════════════════════
// HANDLE ADD
// ═══════════════════════════════════════════════════════════════════
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_type'])) {
    $name = trim($_POST['name'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $severity = trim($_POST['severity'] ?? '');

    $allowed_severities = ['Minor', 'Major', 'Grave'];

    if ($name === '') {
        $error = 'Violation name is required.';
    } elseif ($category === '') {
        $error = 'Category is required.';
    } elseif (!in_array($severity, $allowed_severities)) {
        $error = 'Please select a valid severity level.';
    } else {
        $stmt = $conn->prepare("INSERT INTO violation_types (name, category, severity) VALUES (?, ?, ?)");
        $stmt->bind_param('sss', $name, $category, $severity);
        if ($stmt->execute()) {
            $success = "Violation type \"{$name}\" added successfully.";
        } else {
            $error = 'Could not save. A violation type with that name may already exist.';
        }
        $stmt->close();
    }
}

// ═══════════════════════════════════════════════════════════════════
// HANDLE EDIT
// ═══════════════════════════════════════════════════════════════════
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_type'])) {
    $edit_id = (int) ($_POST['edit_id'] ?? 0);
    $name = trim($_POST['edit_name'] ?? '');
    $category = trim($_POST['edit_category'] ?? '');
    $severity = trim($_POST['edit_severity'] ?? '');

    $allowed_severities = ['Minor', 'Major', 'Grave'];

    if ($edit_id === 0) {
        $error = 'Invalid record.';
    } elseif ($name === '') {
        $error = 'Violation name is required.';
    } elseif ($category === '') {
        $error = 'Category is required.';
    } elseif (!in_array($severity, $allowed_severities)) {
        $error = 'Please select a valid severity level.';
    } else {
        $stmt = $conn->prepare("UPDATE violation_types SET name = ?, category = ?, severity = ? WHERE id = ?");
        $stmt->bind_param('sssi', $name, $category, $severity, $edit_id);
        if ($stmt->execute()) {
            $success = "Violation type updated successfully.";
        } else {
            $error = 'Could not update. The name may already be in use.';
        }
        $stmt->close();
    }
}

// ═══════════════════════════════════════════════════════════════════
// HANDLE DELETE
// ═══════════════════════════════════════════════════════════════════
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $del_id = (int) $_POST['delete_id'];

    // Check if any violations reference this type
    $check = $conn->prepare("SELECT COUNT(*) AS c FROM violations WHERE violation_type_id = ?");
    $check->bind_param('i', $del_id);
    $check->execute();
    $inUse = (int) $check->get_result()->fetch_assoc()['c'];
    $check->close();

    if ($inUse > 0) {
        $error = "Cannot delete — this violation type is linked to {$inUse} existing violation record(s). Remove those records first.";
    } else {
        $stmt = $conn->prepare("DELETE FROM violation_types WHERE id = ?");
        $stmt->bind_param('i', $del_id);
        $stmt->execute();
        $stmt->close();
        $success = 'Violation type deleted successfully.';
    }
}

// ═══════════════════════════════════════════════════════════════════
// FETCH — all types + usage count
// ═══════════════════════════════════════════════════════════════════
$search = trim($_GET['search'] ?? '');
$filterCat = trim($_GET['category'] ?? '');
$filterSev = trim($_GET['severity'] ?? '');

$where = "WHERE 1=1";
$params = [];
$types = '';

if ($search !== '') {
    $where .= " AND (vt.name LIKE ? OR vt.category LIKE ?)";
    $like = "%$search%";
    $params[] = $like;
    $params[] = $like;
    $types .= 'ss';
}
if ($filterCat !== '') {
    $where .= " AND vt.category = ?";
    $params[] = $filterCat;
    $types .= 's';
}
if ($filterSev !== '') {
    $where .= " AND vt.severity = ?";
    $params[] = $filterSev;
    $types .= 's';
}

$stmt = $conn->prepare("
    SELECT vt.id, vt.name, vt.category, vt.severity,
           COUNT(v.id) AS usage_count
    FROM   violation_types vt
    LEFT   JOIN violations v ON v.violation_type_id = vt.id
    $where
    GROUP  BY vt.id
    ORDER  BY vt.category, vt.name
");
if ($types)
    $stmt->bind_param($types, ...$params);
$stmt->execute();
$vtypes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Distinct categories for filter dropdown
$cats = $conn->query("SELECT DISTINCT category FROM violation_types ORDER BY category")->fetch_all(MYSQLI_ASSOC);

$conn->close();

// ── Helpers ────────────────────────────────────────────────────────
function severityBadge(string $s): string
{
    return match ($s) {
        'Minor' => 'bg-secondary-container text-on-secondary-container',
        'Major' => 'bg-tertiary-fixed text-on-tertiary-fixed-variant',
        'Grave' => 'bg-error-container text-on-error-container',
        default => 'bg-surface-container text-on-surface-variant',
    };
}

$inputClass = "w-full bg-surface-container-low border border-outline-variant/15 rounded-lg px-4 py-2.5 text-sm
               focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary-fixed-dim transition-all";
$labelClass = "block text-[10px] uppercase tracking-widest text-on-surface-variant font-bold mb-1.5";

renderPageHead('Violation Types');
?>

<body class="bg-surface text-on-surface flex min-h-screen">
    <?php renderSidebar('vtypes'); ?>

    <main class="main-content flex-1 min-h-screen flex flex-col">
        <?php renderTopbar('Violation Types', 'Management'); ?>

        <div class="p-4 md:p-8 max-w-7xl mx-auto w-full flex-1">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

                <!-- ── LEFT: Add Form ── -->
                <section class="lg:col-span-4 lg:sticky lg:top-24 space-y-6">
                    <div class="bg-surface-container-lowest rounded-xl p-6 ring-1 ring-outline-variant/15">
                        <div class="flex items-center gap-2 mb-5">
                            <span class="material-symbols-outlined text-primary">add_circle</span>
                            <h3 class="text-lg font-bold text-primary font-headline">Add Violation Type</h3>
                        </div>

                        <?php if ($error): ?>
                            <div
                                class="mb-4 p-3 bg-error-container/40 rounded-lg text-on-error-container text-xs font-medium flex items-start gap-2">
                                <span class="material-symbols-outlined text-sm mt-0.5">error</span>
                                <span><?= htmlspecialchars($error) ?></span>
                            </div>
                        <?php endif; ?>

                        <?php if ($success): ?>
                            <div
                                class="mb-4 p-3 bg-secondary-container/50 rounded-lg text-on-secondary-container text-xs font-medium flex items-center gap-2">
                                <span class="material-symbols-outlined text-sm">check_circle</span>
                                <span><?= htmlspecialchars($success) ?></span>
                            </div>
                        <?php endif; ?>

                        <form method="POST" class="space-y-4">
                            <input type="hidden" name="add_type" value="1">

                            <div>
                                <label class="<?= $labelClass ?>">Violation Name *</label>
                                <input type="text" name="name" placeholder="e.g. Wearing of Improper Uniform"
                                    class="<?= $inputClass ?>">
                            </div>

                            <div>
                                <label class="<?= $labelClass ?>">Category *</label>
                                <input type="text" name="category" placeholder="e.g. Dress Code, Attendance, Conduct"
                                    list="category_suggestions" class="<?= $inputClass ?>">
                                <!-- Suggest existing categories -->
                                <datalist id="category_suggestions">
                                    <?php foreach ($cats as $c): ?>
                                        <option value="<?= htmlspecialchars($c['category']) ?>">
                                        <?php endforeach; ?>
                                </datalist>
                                <p class="text-[10px] text-on-surface-variant mt-1">Type a new category or pick an
                                    existing one.</p>
                            </div>

                            <div>
                                <label class="<?= $labelClass ?>">Severity *</label>
                                <select name="severity" class="<?= $inputClass ?>">
                                    <option value="">— Select Severity —</option>
                                    <option value="Minor">Minor</option>
                                    <option value="Major">Major</option>
                                    <option value="Grave">Grave</option>
                                </select>
                            </div>

                            <button type="submit" class="w-full bg-gradient-to-r from-primary to-primary-container text-white font-semibold
                                   py-3 rounded-lg text-sm hover:opacity-90 active:scale-95 transition-all
                                   flex items-center justify-center gap-2">
                                <span class="material-symbols-outlined text-sm">add_circle</span>
                                Add Violation Type
                            </button>
                        </form>
                    </div>

                    <!-- Info box -->
                    <div class="p-4 bg-primary-fixed/30 rounded-xl border border-outline-variant/20">
                        <div class="flex gap-3">
                            <span class="material-symbols-outlined text-primary text-xl">info</span>
                            <div class="text-xs text-on-primary-fixed-variant leading-relaxed space-y-1">
                                <p><strong>Minor</strong> — minor infractions, first warnings.</p>
                                <p><strong>Major</strong> — serious offenses requiring formal action.</p>
                                <p><strong>Grave</strong> — severe violations, may warrant dismissal.</p>
                                <p class="pt-1 border-t border-outline-variant/20">Violation types in use cannot be
                                    deleted.</p>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- ── RIGHT: Table ── -->
                <section class="lg:col-span-8 space-y-4">

                    <!-- Filters -->
                    <form method="GET" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="relative">
                            <span
                                class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm">search</span>
                            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
                                placeholder="Search name or category…" class="w-full pl-10 pr-4 py-2.5 bg-surface-container-lowest ring-1 ring-outline-variant/15
                                      rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-primary-fixed-dim">
                        </div>
                        <select name="category"
                            class="<?= $inputClass ?> bg-surface-container-lowest ring-1 ring-outline-variant/15 border-0">
                            <option value="">All Categories</option>
                            <?php foreach ($cats as $c): ?>
                                <option value="<?= htmlspecialchars($c['category']) ?>" <?= $filterCat === $c['category'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($c['category']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <select name="severity"
                            class="<?= $inputClass ?> bg-surface-container-lowest ring-1 ring-outline-variant/15 border-0">
                            <option value="">All Severities</option>
                            <option value="Minor" <?= $filterSev === 'Minor' ? 'selected' : '' ?>>Minor</option>
                            <option value="Major" <?= $filterSev === 'Major' ? 'selected' : '' ?>>Major</option>
                            <option value="Grave" <?= $filterSev === 'Grave' ? 'selected' : '' ?>>Grave</option>
                        </select>
                        <div class="sm:col-span-3 flex gap-3">
                            <button type="submit"
                                class="bg-primary text-white px-5 py-2 rounded-lg text-sm font-semibold hover:bg-primary-container transition-all">
                                Apply Filters
                            </button>
                            <a href="violation_types.php"
                                class="px-5 py-2 rounded-lg text-sm font-semibold border border-outline-variant/30 hover:bg-surface-container-low transition-all">
                                Clear
                            </a>
                        </div>
                    </form>

                    <!-- Table -->
                    <div class="bg-surface-container-lowest rounded-xl ring-1 ring-outline-variant/15 overflow-hidden">
                        <div
                            class="px-6 py-4 bg-surface-container-high/50 border-b border-outline-variant/10 flex justify-between items-center">
                            <h3 class="text-sm font-bold uppercase tracking-widest text-primary font-headline">Violation
                                Types</h3>
                            <span
                                class="text-[10px] font-bold text-on-surface-variant bg-surface-container-highest px-2 py-1 rounded">
                                <?= count($vtypes) ?> TYPE(S)
                            </span>
                        </div>

                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-surface-container-low">
                                    <th
                                        class="px-6 py-4 text-[10px] font-bold uppercase tracking-widest text-on-surface-variant">
                                        Violation Name</th>
                                    <th
                                        class="px-6 py-4 text-[10px] font-bold uppercase tracking-widest text-on-surface-variant">
                                        Category</th>
                                    <th
                                        class="px-6 py-4 text-[10px] font-bold uppercase tracking-widest text-on-surface-variant">
                                        Severity</th>
                                    <th
                                        class="px-6 py-4 text-[10px] font-bold uppercase tracking-widest text-on-surface-variant text-center">
                                        In Use</th>
                                    <th
                                        class="px-6 py-4 text-[10px] font-bold uppercase tracking-widest text-on-surface-variant text-right">
                                        Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-outline-variant/10">
                                <?php if (empty($vtypes)): ?>
                                    <tr>
                                        <td colspan="5" class="px-6 py-10 text-center text-sm text-on-surface-variant">
                                            No violation types found. Add one using the form.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($vtypes as $vt): ?>
                                        <tr class="hover:bg-surface-container-low/50 transition-colors">
                                            <td class="px-6 py-4">
                                                <p class="text-sm font-semibold text-on-surface">
                                                    <?= htmlspecialchars($vt['name']) ?></p>
                                            </td>
                                            <td class="px-6 py-4 text-xs text-on-surface-variant">
                                                <?= htmlspecialchars($vt['category']) ?></td>
                                            <td class="px-6 py-4">
                                                <span
                                                    class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase <?= severityBadge($vt['severity']) ?>">
                                                    <?= htmlspecialchars($vt['severity']) ?>
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 text-center">
                                                <?php if ($vt['usage_count'] > 0): ?>
                                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full
                                                 bg-primary-fixed text-primary text-[10px] font-bold">
                                                        <?= $vt['usage_count'] ?> record(s)
                                                    </span>
                                                <?php else: ?>
                                                    <span class="text-[10px] text-on-surface-variant">—</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-6 py-4 text-right">
                                                <div class="flex items-center justify-end gap-1">
                                                    <!-- Edit button -->
                                                    <button type="button"
                                                        onclick="openEditModal(<?= $vt['id'] ?>, '<?= addslashes(htmlspecialchars($vt['name'])) ?>', '<?= addslashes(htmlspecialchars($vt['category'])) ?>', '<?= $vt['severity'] ?>')"
                                                        class="text-slate-400 hover:text-primary transition-colors p-1.5 rounded-lg hover:bg-primary-fixed/30"
                                                        title="Edit">
                                                        <span class="material-symbols-outlined text-lg">edit</span>
                                                    </button>
                                                    <!-- Delete button — disabled if in use -->
                                                    <?php if ($vt['usage_count'] > 0): ?>
                                                        <button type="button" disabled
                                                            title="Cannot delete — in use by <?= $vt['usage_count'] ?> record(s)"
                                                            class="text-slate-300 cursor-not-allowed p-1.5 rounded-lg">
                                                            <span class="material-symbols-outlined text-lg">delete_outline</span>
                                                        </button>
                                                    <?php else: ?>
                                                        <form method="POST"
                                                            onsubmit="return confirm('Delete violation type \'<?= addslashes(htmlspecialchars($vt['name'])) ?>\'? This cannot be undone.')">
                                                            <input type="hidden" name="delete_id" value="<?= $vt['id'] ?>">
                                                            <button type="submit"
                                                                class="text-slate-400 hover:text-error transition-colors p-1.5 rounded-lg hover:bg-error-container/20"
                                                                title="Delete">
                                                                <span
                                                                    class="material-symbols-outlined text-lg">delete_outline</span>
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </div>

        <?php renderFooter(); ?>
    </main>

    <!-- ═══════════════════════════════════════════════════════════════════
     EDIT MODAL
═══════════════════════════════════════════════════════════════════ -->
    <div id="editModal" class="hidden fixed inset-0 bg-black/40 z-50 flex items-center justify-center p-4"
        onclick="if(event.target===this) closeEditModal()">
        <div
            class="bg-surface-container-lowest rounded-xl p-8 w-full max-w-md ring-1 ring-outline-variant/15 shadow-2xl">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-lg font-bold text-primary font-headline">Edit Violation Type</h3>
                <button onclick="closeEditModal()"
                    class="text-on-surface-variant hover:text-on-surface transition-colors">
                    <span class="material-symbols-outlined">close</span>
                </button>
            </div>

            <form method="POST" class="space-y-4">
                <input type="hidden" name="edit_type" value="1">
                <input type="hidden" name="edit_id" id="edit_id">

                <div>
                    <label class="<?= $labelClass ?>">Violation Name *</label>
                    <input type="text" name="edit_name" id="edit_name" placeholder="e.g. Wearing of Improper Uniform"
                        class="<?= $inputClass ?>">
                </div>

                <div>
                    <label class="<?= $labelClass ?>">Category *</label>
                    <input type="text" name="edit_category" id="edit_category" placeholder="e.g. Dress Code"
                        list="category_suggestions" class="<?= $inputClass ?>">
                </div>

                <div>
                    <label class="<?= $labelClass ?>">Severity *</label>
                    <select name="edit_severity" id="edit_severity" class="<?= $inputClass ?>">
                        <option value="Minor">Minor</option>
                        <option value="Major">Major</option>
                        <option value="Grave">Grave</option>
                    </select>
                </div>

                <div class="flex gap-3 pt-2">
                    <button type="submit" class="flex-1 bg-gradient-to-r from-primary to-primary-container text-white font-semibold
                           py-3 rounded-lg text-sm hover:opacity-90 active:scale-95 transition-all
                           flex items-center justify-center gap-2">
                        <span class="material-symbols-outlined text-sm">save</span>
                        Save Changes
                    </button>
                    <button type="button" onclick="closeEditModal()" class="px-5 py-3 rounded-lg text-sm font-semibold border border-outline-variant/30
                           hover:bg-surface-container-low transition-all">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openEditModal(id, name, category, severity) {
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_name').value = name;
            document.getElementById('edit_category').value = category;
            document.getElementById('edit_severity').value = severity;
            document.getElementById('editModal').classList.remove('hidden');
        }
        function closeEditModal() {
            document.getElementById('editModal').classList.add('hidden');
        }
    </script>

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
        document.addEventListener('keydown', e => { if (e.key === 'Escape') closeSidebar(); });
    </script>
</body>

</html>