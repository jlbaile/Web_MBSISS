<?php
/**
 * Student Profile — students.php
 * Search, Add, Edit, Delete student records + view violation history.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/config/database.php';

requireLogin();
if (isset($_GET['logout']))
    logout();

$conn = getDBConnection();

// ── Course → College mapping ───────────────────────────────────────────────────
$courseCollegeMap = [
    'Bachelor in Public Administration' => 'College of Public Administration and Governance',
    'Bachelor of Arts in English Language Studies' => 'College of Arts and Sciences',
    'Bachelor of Arts in History' => 'College of Arts and Sciences',
    'Bachelor of Arts in Sociology' => 'College of Arts and Sciences',
    'Bachelor of Science in Accountancy' => 'College of Business and Management',
    'Bachelor of Science in Applied Mathematics' => 'College of Arts and Sciences',
    'Bachelor of Science in Biology' => 'College of Arts and Sciences',
    'Bachelor of Science in Business Administration major in Business Economics' => 'College of Business and Management',
    'Bachelor of Science in Business Administration major in Financial Management' => 'College of Business and Management',
    'Bachelor of Science in Business Administration major in Human Resource Management' => 'College of Business and Management',
    'Bachelor of Science in Business Administration major in Marketing Management' => 'College of Business and Management',
    'Bachelor of Science in Civil Engineering' => 'College of Engineering',
    'Bachelor of Science in Development Communication' => 'College of Arts and Sciences',
    'Bachelor of Science in Electrical Engineering' => 'College of Engineering',
    'Bachelor of Science in Entrepreneurship (Main Campus)' => 'College of Business and Management',
    'Bachelor of Science in Hospitality Management' => 'College of Hospitality and Tourism Management',
    'Bachelor of Science in Information Systems' => 'College of Information and Communications Technology',
    'Bachelor of Science in Information Technology' => 'College of Information and Communications Technology',
    'Bachelor of Science in Mechanical Engineering' => 'College of Engineering',
    'Bachelor of Science in Office Administration' => 'College of Business and Management',
    'Bachelor of Science in Psychology' => 'College of Arts and Sciences',
];

// ═══════════════════════════════════════════════════════════════════════════════
// HANDLE DELETE STUDENT (cascade: violations deleted first)
// ═══════════════════════════════════════════════════════════════════════════════
$deleteError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_student'])) {
    $del_id = (int) ($_POST['delete_db_id'] ?? 0);
    $del_studentid = trim($_POST['delete_student_id'] ?? '');

    if ($del_id === 0 || $del_studentid === '') {
        $deleteError = 'Invalid request.';
    } else {
        // 1. Delete all violation records for this student
        $stmt = $conn->prepare("DELETE FROM violations WHERE student_id = ?");
        $stmt->bind_param('s', $del_studentid);
        $stmt->execute();
        $stmt->close();

        // 2. Delete the student record
        $stmt = $conn->prepare("DELETE FROM students WHERE id = ?");
        $stmt->bind_param('i', $del_id);
        if ($stmt->execute()) {
            $stmt->close();
            $conn->close();
            header('Location: students.php?deleted=1');
            exit;
        } else {
            $deleteError = 'Could not delete student record. Please try again.';
            $stmt->close();
        }
    }
}

// ═══════════════════════════════════════════════════════════════════════════════
// HANDLE ADD STUDENT
// ═══════════════════════════════════════════════════════════════════════════════
$addError = $addSuccess = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_student'])) {
    $student_id = trim($_POST['student_id'] ?? '');
    $student_name = strtoupper(trim($_POST['student_name'] ?? ''));
    $course = trim($_POST['course'] ?? '');
    $address = strtoupper(trim($_POST['address'] ?? ''));
    $contact_number = trim($_POST['contact_number'] ?? '');
    $emergency_contact = strtoupper(trim($_POST['emergency_contact'] ?? ''));
    $emergency_address = strtoupper(trim($_POST['emergency_address'] ?? ''));
    $emergency_contact_number = trim($_POST['emergency_contact_number'] ?? '');
    $college = $courseCollegeMap[$course] ?? '';

    $errors = [];
    if (!preg_match('/^\d{2}-\d{4}$/', $student_id))
        $errors[] = 'Student ID must follow the format YY-NNNN (e.g. 22-1920).';
    if ($student_name === '')
        $errors[] = 'Full Name is required.';
    elseif (!preg_match('/^[A-Z\s.]+$/', $student_name))
        $errors[] = 'Full Name may only contain letters and periods.';
    if ($course !== '' && !array_key_exists($course, $courseCollegeMap))
        $errors[] = 'Please select a valid course from the list.';
    if ($contact_number !== '' && !preg_match('/^\d+$/', $contact_number))
        $errors[] = 'Contact Number must contain digits only.';
    if ($emergency_contact_number !== '' && !preg_match('/^\d+$/', $emergency_contact_number))
        $errors[] = 'Emergency Contact Phone must contain digits only.';

    if ($errors) {
        $addError = implode(' ', $errors);
    } else {
        $stmt = $conn->prepare("INSERT INTO students
            (student_id, student_name, course, college, address, contact_number,
             emergency_contact, emergency_address, emergency_contact_number)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param(
            'sssssssss',
            $student_id,
            $student_name,
            $course,
            $college,
            $address,
            $contact_number,
            $emergency_contact,
            $emergency_address,
            $emergency_contact_number
        );
        if ($stmt->execute()) {
            $addSuccess = "Student {$student_id} — {$student_name} registered successfully.";
        } else {
            $addError = 'Could not save student. The Student ID may already exist.';
        }
        $stmt->close();
    }
}

// ═══════════════════════════════════════════════════════════════════════════════
// HANDLE EDIT STUDENT
// ═══════════════════════════════════════════════════════════════════════════════
$editError = $editSuccess = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_student'])) {
    $edit_id = (int) ($_POST['edit_db_id'] ?? 0);
    $student_name = strtoupper(trim($_POST['edit_student_name'] ?? ''));
    $course = trim($_POST['edit_course'] ?? '');
    $address = strtoupper(trim($_POST['edit_address'] ?? ''));
    $contact_number = trim($_POST['edit_contact_number'] ?? '');
    $emergency_contact = strtoupper(trim($_POST['edit_emergency_contact'] ?? ''));
    $emergency_address = strtoupper(trim($_POST['edit_emergency_address'] ?? ''));
    $emergency_contact_number = trim($_POST['edit_emergency_contact_number'] ?? '');
    $college = $courseCollegeMap[$course] ?? '';
    $student_id_ref = trim($_POST['edit_student_id_ref'] ?? '');

    $errors = [];
    if ($edit_id === 0)
        $errors[] = 'Invalid student record.';
    if ($student_name === '')
        $errors[] = 'Full Name is required.';
    elseif (!preg_match('/^[A-Z\s.]+$/', $student_name))
        $errors[] = 'Full Name may only contain letters and periods.';
    if ($course !== '' && !array_key_exists($course, $courseCollegeMap))
        $errors[] = 'Please select a valid course from the list.';
    if ($contact_number !== '' && !preg_match('/^\d+$/', $contact_number))
        $errors[] = 'Contact Number must contain digits only.';
    if ($emergency_contact_number !== '' && !preg_match('/^\d+$/', $emergency_contact_number))
        $errors[] = 'Emergency Contact Phone must contain digits only.';

    if ($errors) {
        $editError = implode(' ', $errors);
    } else {
        $stmt = $conn->prepare("UPDATE students SET
            student_name = ?, course = ?, college = ?, address = ?,
            contact_number = ?, emergency_contact = ?,
            emergency_address = ?, emergency_contact_number = ?
            WHERE id = ?");
        $stmt->bind_param(
            'ssssssssi',
            $student_name,
            $course,
            $college,
            $address,
            $contact_number,
            $emergency_contact,
            $emergency_address,
            $emergency_contact_number,
            $edit_id
        );
        if ($stmt->execute()) {
            header("Location: students.php?search=" . urlencode($student_id_ref) . "&updated=1");
            exit;
        } else {
            $editError = 'Could not update student record. Please try again.';
        }
        $stmt->close();
    }
}

// ═══════════════════════════════════════════════════════════════════════════════
// SEARCH
// ═══════════════════════════════════════════════════════════════════════════════
$search = trim($_GET['search'] ?? '');
$student = null;
$history = [];

if ($search !== '') {
    $stmt = $conn->prepare("SELECT * FROM students WHERE student_id = ? OR student_name LIKE ? LIMIT 1");
    $like = "%$search%";
    $stmt->bind_param('ss', $search, $like);
    $stmt->execute();
    $student = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($student) {
        $stmt = $conn->prepare("
            SELECT v.id, v.recorded_at, v.notes,
                   vt.name AS violation_name, vt.category, vt.severity
            FROM   violations v
            JOIN   violation_types vt ON v.violation_type_id = vt.id
            WHERE  v.student_id = ?
            ORDER  BY v.recorded_at DESC
        ");
        $stmt->bind_param('s', $student['student_id']);
        $stmt->execute();
        $history = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    }
}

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

$inputClass = "w-full bg-surface-container-low border border-outline-variant/15 rounded-lg px-4 py-2.5 text-sm
               focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary-fixed-dim transition-all";
$labelClass = "block text-[10px] uppercase tracking-widest text-on-surface-variant font-bold mb-1.5";

renderPageHead('Student Profile');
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
    <?php renderSidebar('students'); ?>
    <main class="main-content flex-1 min-h-screen flex flex-col">
        <?php renderTopbar('Academic Curator', 'Student Profile'); ?>
        <div class="p-8 max-w-7xl mx-auto w-full space-y-8 flex-1">

            <!-- Page header -->
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                <div>
                    <h2 class="text-3xl font-extrabold text-primary tracking-tight font-headline">Student Profile</h2>
                    <p class="text-on-surface-variant font-medium mt-1 text-sm">Look up a student record by ID or name.
                    </p>
                </div>
                <button onclick="openAddModal()" class="bg-primary hover:bg-primary-container text-white px-6 py-2.5 rounded-lg font-semibold
                           text-sm transition-all flex items-center gap-2">
                    <span class="material-symbols-outlined text-sm">person_add</span>
                    Add Student
                </button>
            </div>

            <!-- Flash alerts -->
            <?php if ($addSuccess): ?>
                <div
                    class="p-3 bg-secondary-container/50 rounded-lg text-on-secondary-container text-sm font-medium flex items-center gap-2">
                    <span class="material-symbols-outlined text-sm">check_circle</span>
                    <?= htmlspecialchars($addSuccess) ?>
                </div>
            <?php elseif (isset($_GET['updated'])): ?>
                <div
                    class="p-3 bg-secondary-container/50 rounded-lg text-on-secondary-container text-sm font-medium flex items-center gap-2">
                    <span class="material-symbols-outlined text-sm">edit</span>
                    Student record updated successfully.
                </div>
            <?php elseif (isset($_GET['deleted'])): ?>
                <div
                    class="p-3 bg-error-container/40 rounded-lg text-on-error-container text-sm font-medium flex items-center gap-2">
                    <span class="material-symbols-outlined text-sm">delete</span>
                    Student record and all associated violation records have been deleted.
                </div>
            <?php endif; ?>

            <?php if ($deleteError): ?>
                <div
                    class="p-3 bg-error-container/40 rounded-lg text-on-error-container text-sm font-medium flex items-center gap-2">
                    <span class="material-symbols-outlined text-sm">error</span>
                    <?= htmlspecialchars($deleteError) ?>
                </div>
            <?php endif; ?>

            <!-- Search bar -->
            <form method="GET" class="flex gap-3">
                <div class="relative flex-1">
                    <span
                        class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm">search</span>
                    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
                        placeholder="Enter Student ID or Name…" class="w-full pl-10 pr-4 py-3 bg-surface-container-lowest ring-1 ring-outline-variant/15
                                  rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-primary-fixed-dim">
                </div>
                <button type="submit"
                    class="bg-primary text-white px-6 py-3 rounded-xl font-semibold text-sm hover:bg-primary-container transition-all">
                    Search
                </button>
            </form>

            <!-- ── Student not found ── -->
            <?php if ($search !== '' && $student === null): ?>
                <div class="bg-surface-container-lowest rounded-xl ring-1 ring-outline-variant/15 p-10 text-center">
                    <span class="material-symbols-outlined text-4xl text-on-surface-variant mb-3">person_off</span>
                    <p class="text-on-surface-variant font-medium">
                        No student found for <strong>"<?= htmlspecialchars($search) ?>"</strong>.
                    </p>
                </div>

                <!-- ── Student found ── -->
            <?php elseif ($student): ?>

                <!-- Identity card -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                    <section class="lg:col-span-8 bg-surface-container-lowest p-8 rounded-xl ring-1 ring-outline-variant/15
                                flex gap-8 items-start relative overflow-hidden">

                        <!-- Action buttons: Edit + Delete -->
                        <div class="absolute top-4 right-4 flex items-center gap-2">
                            <span class="px-3 py-1 rounded-full bg-secondary-container text-on-secondary-container
                                     text-[10px] font-bold uppercase tracking-widest">Active</span>
                            <button onclick="openEditModal()" class="flex items-center gap-1 px-3 py-1 rounded-full bg-primary-fixed/40
                                   text-primary text-[10px] font-bold uppercase tracking-widest
                                   hover:bg-primary-fixed transition-all">
                                <span class="material-symbols-outlined text-sm">edit</span>
                                Edit
                            </button>
                            <button onclick="openDeleteModal()" class="flex items-center gap-1 px-3 py-1 rounded-full bg-error-container/60
                                   text-on-error-container text-[10px] font-bold uppercase tracking-widest
                                   hover:bg-error-container transition-all">
                                <span class="material-symbols-outlined text-sm">delete</span>
                                Delete
                            </button>
                        </div>

                        <div
                            class="w-24 h-24 bg-surface-container-high rounded-xl flex items-center justify-center flex-shrink-0">
                            <span class="material-symbols-outlined text-5xl text-on-surface-variant">person</span>
                        </div>

                        <div class="flex-1 space-y-4 min-w-0">
                            <div>
                                <p class="text-xs text-on-surface-variant/70 uppercase tracking-tighter mb-1">Student ID</p>
                                <h2 class="text-3xl font-extrabold text-primary font-headline">
                                    <?= htmlspecialchars($student['student_id']) ?>
                                </h2>
                            </div>

                            <div class="grid grid-cols-2 gap-x-8 gap-y-3">
                                <div class="col-span-2">
                                    <label
                                        class="text-[10px] font-bold text-on-surface-variant uppercase tracking-widest block mb-0.5">Full
                                        Name</label>
                                    <p class="text-base font-medium text-on-surface">
                                        <?= htmlspecialchars($student['student_name']) ?>
                                    </p>
                                </div>
                                <div>
                                    <label
                                        class="text-[10px] font-bold text-on-surface-variant uppercase tracking-widest block mb-0.5">Contact</label>
                                    <p class="text-sm font-medium text-on-surface">
                                        <?= htmlspecialchars($student['contact_number'] ?: '—') ?>
                                    </p>
                                </div>
                                <div>
                                    <label
                                        class="text-[10px] font-bold text-on-surface-variant uppercase tracking-widest block mb-0.5">Address</label>
                                    <p class="text-sm font-medium text-on-surface">
                                        <?= htmlspecialchars($student['address'] ?: '—') ?>
                                    </p>
                                </div>
                                <div class="col-span-2">
                                    <label
                                        class="text-[10px] font-bold text-on-surface-variant uppercase tracking-widest block mb-0.5">Course</label>
                                    <p class="text-sm font-medium text-on-surface">
                                        <?= htmlspecialchars($student['course'] ?: '—') ?>
                                    </p>
                                    <p class="text-xs text-on-surface-variant">
                                        <?= htmlspecialchars($student['college'] ?: '') ?>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- Emergency contact -->
                    <section
                        class="lg:col-span-4 bg-surface-container-lowest p-8 rounded-xl ring-1 ring-outline-variant/15 space-y-4">
                        <h3
                            class="text-sm font-bold text-primary font-headline uppercase tracking-widest border-b border-outline-variant/15 pb-2">
                            Emergency Contact
                        </h3>
                        <div class="p-3 bg-surface-container-low rounded-lg border-l-4 border-primary-container">
                            <p class="text-xs font-bold text-on-surface-variant uppercase tracking-tighter mb-1">Contact
                                Person</p>
                            <p class="text-sm font-semibold text-primary">
                                <?= htmlspecialchars($student['emergency_contact'] ?: '—') ?>
                            </p>
                        </div>
                        <div>
                            <p class="text-[10px] font-bold text-on-surface-variant uppercase tracking-tighter mb-1">Phone
                            </p>
                            <p class="text-sm text-on-surface">
                                <?= htmlspecialchars($student['emergency_contact_number'] ?: '—') ?>
                            </p>
                        </div>
                        <div>
                            <p class="text-[10px] font-bold text-on-surface-variant uppercase tracking-tighter mb-1">Address
                            </p>
                            <p class="text-xs text-on-surface leading-relaxed">
                                <?= htmlspecialchars($student['emergency_address'] ?: '—') ?>
                            </p>
                        </div>
                    </section>
                </div>

                <!-- Violation summary bar -->
                <?php
                $grave = count(array_filter($history, fn($h) => $h['severity'] === 'Grave'));
                $major = count(array_filter($history, fn($h) => $h['severity'] === 'Major'));
                $minor = count(array_filter($history, fn($h) => $h['severity'] === 'Minor'));
                ?>
                <div class="bg-surface-container-lowest p-6 rounded-xl ring-1 ring-outline-variant/15
                        flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <p class="text-xs font-bold text-on-surface-variant uppercase tracking-widest mb-1">Total Violations
                        </p>
                        <p class="text-3xl font-extrabold text-primary font-headline"><?= count($history) ?></p>
                    </div>
                    <div class="flex gap-6">
                        <div class="text-center">
                            <p class="text-2xl font-bold text-on-error-container"><?= $grave ?></p>
                            <p class="text-[10px] text-on-surface-variant uppercase">Grave</p>
                        </div>
                        <div class="text-center">
                            <p class="text-2xl font-bold text-on-tertiary-fixed-variant"><?= $major ?></p>
                            <p class="text-[10px] text-on-surface-variant uppercase">Major</p>
                        </div>
                        <div class="text-center">
                            <p class="text-2xl font-bold text-on-secondary-container"><?= $minor ?></p>
                            <p class="text-[10px] text-on-surface-variant uppercase">Minor</p>
                        </div>
                    </div>
                </div>

                <!-- Violation history table -->
                <section class="bg-surface-container-lowest rounded-xl ring-1 ring-outline-variant/15 overflow-hidden">
                    <div class="px-8 py-5 bg-surface-container-high/30 flex items-center justify-between">
                        <h3 class="text-sm font-bold text-primary font-headline uppercase tracking-widest">Violation History
                        </h3>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full border-collapse">
                            <thead>
                                <tr class="bg-surface-container-high text-left">
                                    <th
                                        class="px-6 py-3 text-[10px] font-black uppercase tracking-widest text-on-surface-variant">
                                        Date</th>
                                    <th
                                        class="px-6 py-3 text-[10px] font-black uppercase tracking-widest text-on-surface-variant">
                                        Violation</th>
                                    <th
                                        class="px-6 py-3 text-[10px] font-black uppercase tracking-widest text-on-surface-variant">
                                        Category</th>
                                    <th
                                        class="px-6 py-3 text-[10px] font-black uppercase tracking-widest text-on-surface-variant">
                                        Severity</th>
                                    <th
                                        class="px-6 py-3 text-[10px] font-black uppercase tracking-widest text-on-surface-variant">
                                        Notes</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-outline-variant/10">
                                <?php if (empty($history)): ?>
                                    <tr>
                                        <td colspan="5" class="px-6 py-8 text-center text-sm text-on-surface-variant">No
                                            violations on record.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($history as $h): ?>
                                        <tr class="hover:bg-surface-container-low transition-colors">
                                            <td class="px-6 py-4 text-sm text-on-surface font-medium">
                                                <?= date('M d, Y', strtotime($h['recorded_at'])) ?>
                                            </td>
                                            <td class="px-6 py-4 text-sm text-on-surface">
                                                <?= htmlspecialchars($h['violation_name']) ?>
                                            </td>
                                            <td class="px-6 py-4 text-xs text-on-surface-variant">
                                                <?= htmlspecialchars($h['category']) ?>
                                            </td>
                                            <td class="px-6 py-4">
                                                <span
                                                    class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase <?= severityBadge($h['severity']) ?>">
                                                    <?= htmlspecialchars($h['severity']) ?>
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 text-xs text-on-surface-variant italic">
                                                <?= htmlspecialchars($h['notes'] ?: '—') ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

            <?php endif; ?>
        </div>
        <?php renderFooter(); ?>
    </main>

    <!-- ═══════════════════════════════════════════════════════════════════════
         ADD STUDENT MODAL
    ═══════════════════════════════════════════════════════════════════════ -->
    <div id="addStudentModal" class="hidden fixed inset-0 bg-black/40 z-50 flex items-center justify-center p-4"
        onclick="if(event.target===this) closeAddModal()">
        <div class="bg-surface-container-lowest rounded-xl p-8 w-full max-w-lg ring-1 ring-outline-variant/15
                    shadow-2xl overflow-y-auto max-h-[90vh]">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-lg font-bold text-primary font-headline">Register New Student</h3>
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
            <form method="POST" id="addStudentForm" novalidate class="space-y-4">
                <input type="hidden" name="add_student" value="1">
                <div>
                    <label for="f_student_id" class="<?= $labelClass ?>">Student ID <span
                            class="text-error normal-case font-normal">*</span></label>
                    <input type="text" id="f_student_id" name="student_id"
                        value="<?= htmlspecialchars($_POST['student_id'] ?? '') ?>" placeholder="e.g. 22-1920"
                        maxlength="7" autocomplete="off" class="<?= $inputClass ?> font-mono tracking-wider">
                    <p class="text-[10px] text-on-surface-variant mt-1">Format: YY-NNNN — dash inserted automatically
                        after 2 digits.</p>
                </div>
                <div>
                    <label for="f_student_name" class="<?= $labelClass ?>">Full Name <span
                            class="text-error normal-case font-normal">*</span></label>
                    <input type="text" id="f_student_name" name="student_name"
                        value="<?= htmlspecialchars($_POST['student_name'] ?? '') ?>"
                        placeholder="e.g. MARK ANTHONY D. LAGMAN" class="<?= $inputClass ?> uppercase">
                    <p class="text-[10px] text-on-surface-variant mt-1">Letters and periods only. Auto-capitalized.</p>
                </div>
                <div>
                    <label for="f_course" class="<?= $labelClass ?>">Course / Program</label>
                    <select id="f_course" name="course" class="<?= $inputClass ?>">
                        <option value="">— Select Course —</option>
                        <?php foreach (array_keys($courseCollegeMap) as $c): ?>
                            <option value="<?= htmlspecialchars($c) ?>" <?= (($_POST['course'] ?? '') === $c) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($c) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="f_college" class="<?= $labelClass ?>">College <span
                            class="normal-case font-normal text-on-surface-variant">(auto-filled)</span></label>
                    <input type="text" id="f_college" name="college" readonly
                        value="<?= htmlspecialchars($_POST['college'] ?? '') ?>"
                        placeholder="Automatically filled when a course is selected"
                        class="<?= $inputClass ?> bg-surface-container-high cursor-not-allowed text-on-surface-variant">
                </div>
                <div>
                    <label for="f_address" class="<?= $labelClass ?>">Home Address</label>
                    <input type="text" id="f_address" name="address"
                        value="<?= htmlspecialchars($_POST['address'] ?? '') ?>"
                        placeholder="e.g. PUROK 2, SAN ROQUE, MERCEDES" class="<?= $inputClass ?> uppercase">
                </div>
                <div>
                    <label for="f_contact" class="<?= $labelClass ?>">Contact Number</label>
                    <input type="text" id="f_contact" name="contact_number"
                        value="<?= htmlspecialchars($_POST['contact_number'] ?? '') ?>" placeholder="e.g. 09171234567"
                        maxlength="15" inputmode="numeric" class="<?= $inputClass ?>">
                    <p class="text-[10px] text-on-surface-variant mt-1">Numbers only.</p>
                </div>
                <div>
                    <label for="f_emg_name" class="<?= $labelClass ?>">Emergency Contact Name</label>
                    <input type="text" id="f_emg_name" name="emergency_contact"
                        value="<?= htmlspecialchars($_POST['emergency_contact'] ?? '') ?>"
                        placeholder="e.g. JUAN DELA CRUZ" class="<?= $inputClass ?> uppercase">
                </div>
                <div>
                    <label for="f_emg_address" class="<?= $labelClass ?>">Emergency Contact Address</label>
                    <input type="text" id="f_emg_address" name="emergency_address"
                        value="<?= htmlspecialchars($_POST['emergency_address'] ?? '') ?>"
                        placeholder="e.g. BRGY. SAN ANTONIO, DASMARIÑAS, CAVITE" class="<?= $inputClass ?> uppercase">
                </div>
                <div>
                    <label for="f_emg_phone" class="<?= $labelClass ?>">Emergency Contact Phone</label>
                    <input type="text" id="f_emg_phone" name="emergency_contact_number"
                        value="<?= htmlspecialchars($_POST['emergency_contact_number'] ?? '') ?>"
                        placeholder="e.g. 09181234567" maxlength="15" inputmode="numeric" class="<?= $inputClass ?>">
                    <p class="text-[10px] text-on-surface-variant mt-1">Numbers only.</p>
                </div>
                <div id="clientError" class="hidden p-3 bg-error-container/40 rounded-lg text-on-error-container
                                              text-xs font-medium flex items-start gap-2">
                    <span class="material-symbols-outlined text-sm mt-0.5">error</span>
                    <span id="clientErrorMsg"></span>
                </div>
                <div class="flex gap-3 pt-2">
                    <button type="submit"
                        class="flex-1 bg-gradient-to-r from-primary to-primary-container text-white font-semibold
                                                  py-3 rounded-lg text-sm hover:opacity-90 active:scale-95 transition-all">
                        Register Student
                    </button>
                    <button type="button" onclick="closeAddModal()"
                        class="px-5 py-3 rounded-lg text-sm font-semibold border border-outline-variant/30 hover:bg-surface-container-low transition-all">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════════════════════════
         EDIT STUDENT MODAL
    ═══════════════════════════════════════════════════════════════════════ -->
    <?php if ($student): ?>
        <div id="editStudentModal" class="hidden fixed inset-0 bg-black/40 z-50 flex items-center justify-center p-4"
            onclick="if(event.target===this) closeEditModal()">
            <div class="bg-surface-container-lowest rounded-xl p-8 w-full max-w-lg ring-1 ring-outline-variant/15
                    shadow-2xl overflow-y-auto max-h-[90vh]">
                <div class="flex items-center justify-between mb-6">
                    <div>
                        <h3 class="text-lg font-bold text-primary font-headline">Edit Student Record</h3>
                        <p class="text-xs text-on-surface-variant mt-0.5">ID:
                            <strong><?= htmlspecialchars($student['student_id']) ?></strong> — cannot be changed
                        </p>
                    </div>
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
                <form method="POST" id="editStudentForm" novalidate class="space-y-4">
                    <input type="hidden" name="edit_student" value="1">
                    <input type="hidden" name="edit_db_id" value="<?= (int) $student['id'] ?>">
                    <input type="hidden" name="edit_student_id_ref" value="<?= htmlspecialchars($student['student_id']) ?>">
                    <div>
                        <label for="e_student_name" class="<?= $labelClass ?>">Full Name <span
                                class="text-error normal-case font-normal">*</span></label>
                        <input type="text" id="e_student_name" name="edit_student_name"
                            value="<?= htmlspecialchars($student['student_name']) ?>"
                            placeholder="e.g. MARK ANTHONY D. LAGMAN" class="<?= $inputClass ?> uppercase">
                        <p class="text-[10px] text-on-surface-variant mt-1">Letters and periods only. Auto-capitalized.</p>
                    </div>
                    <div>
                        <label for="e_course" class="<?= $labelClass ?>">Course / Program</label>
                        <select id="e_course" name="edit_course" class="<?= $inputClass ?>">
                            <option value="">— Select Course —</option>
                            <?php foreach (array_keys($courseCollegeMap) as $c): ?>
                                <option value="<?= htmlspecialchars($c) ?>" <?= $student['course'] === $c ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($c) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="e_college" class="<?= $labelClass ?>">College <span
                                class="normal-case font-normal text-on-surface-variant">(auto-filled)</span></label>
                        <input type="text" id="e_college" name="edit_college" readonly
                            value="<?= htmlspecialchars($student['college']) ?>"
                            placeholder="Automatically filled when a course is selected"
                            class="<?= $inputClass ?> bg-surface-container-high cursor-not-allowed text-on-surface-variant">
                    </div>
                    <div>
                        <label for="e_address" class="<?= $labelClass ?>">Home Address</label>
                        <input type="text" id="e_address" name="edit_address"
                            value="<?= htmlspecialchars($student['address']) ?>"
                            placeholder="e.g. PUROK 2, SAN ROQUE, MERCEDES" class="<?= $inputClass ?> uppercase">
                    </div>
                    <div>
                        <label for="e_contact" class="<?= $labelClass ?>">Contact Number</label>
                        <input type="text" id="e_contact" name="edit_contact_number"
                            value="<?= htmlspecialchars($student['contact_number']) ?>" placeholder="e.g. 09171234567"
                            maxlength="15" inputmode="numeric" class="<?= $inputClass ?>">
                        <p class="text-[10px] text-on-surface-variant mt-1">Numbers only.</p>
                    </div>
                    <div>
                        <label for="e_emg_name" class="<?= $labelClass ?>">Emergency Contact Name</label>
                        <input type="text" id="e_emg_name" name="edit_emergency_contact"
                            value="<?= htmlspecialchars($student['emergency_contact']) ?>" placeholder="e.g. JUAN DELA CRUZ"
                            class="<?= $inputClass ?> uppercase">
                    </div>
                    <div>
                        <label for="e_emg_address" class="<?= $labelClass ?>">Emergency Contact Address</label>
                        <input type="text" id="e_emg_address" name="edit_emergency_address"
                            value="<?= htmlspecialchars($student['emergency_address']) ?>"
                            placeholder="e.g. BRGY. SAN ANTONIO, DASMARIÑAS, CAVITE" class="<?= $inputClass ?> uppercase">
                    </div>
                    <div>
                        <label for="e_emg_phone" class="<?= $labelClass ?>">Emergency Contact Phone</label>
                        <input type="text" id="e_emg_phone" name="edit_emergency_contact_number"
                            value="<?= htmlspecialchars($student['emergency_contact_number']) ?>"
                            placeholder="e.g. 09181234567" maxlength="15" inputmode="numeric" class="<?= $inputClass ?>">
                        <p class="text-[10px] text-on-surface-variant mt-1">Numbers only.</p>
                    </div>
                    <div id="editClientError" class="hidden p-3 bg-error-container/40 rounded-lg text-on-error-container
                                                   text-xs font-medium flex items-start gap-2">
                        <span class="material-symbols-outlined text-sm mt-0.5">error</span>
                        <span id="editClientErrorMsg"></span>
                    </div>
                    <div class="flex gap-3 pt-2">
                        <button type="submit" class="flex-1 bg-gradient-to-r from-primary to-primary-container text-white font-semibold
                                                  py-3 rounded-lg text-sm hover:opacity-90 active:scale-95 transition-all
                                                  flex items-center justify-center gap-2">
                            <span class="material-symbols-outlined text-sm">save</span>
                            Save Changes
                        </button>
                        <button type="button" onclick="closeEditModal()"
                            class="px-5 py-3 rounded-lg text-sm font-semibold border border-outline-variant/30 hover:bg-surface-container-low transition-all">
                            Cancel
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ═══════════════════════════════════════════════════════════════════════
         DELETE CONFIRMATION MODAL
    ═══════════════════════════════════════════════════════════════════════ -->
        <div id="deleteStudentModal" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4"
            onclick="if(event.target===this) closeDeleteModal()">
            <div
                class="bg-surface-container-lowest rounded-xl p-8 w-full max-w-md ring-1 ring-outline-variant/15 shadow-2xl">

                <!-- Warning icon -->
                <div class="flex flex-col items-center text-center mb-6">
                    <div class="w-14 h-14 rounded-full bg-error-container flex items-center justify-center mb-4">
                        <span class="material-symbols-outlined text-error text-3xl">warning</span>
                    </div>
                    <h3 class="text-lg font-bold text-primary font-headline">Delete Student Record?</h3>
                    <p class="text-sm text-on-surface-variant mt-2">
                        You are about to permanently delete:
                    </p>
                    <div class="mt-3 p-3 bg-surface-container-low rounded-lg w-full text-left">
                        <p class="text-sm font-bold text-on-surface"><?= htmlspecialchars($student['student_name']) ?></p>
                        <p class="text-xs text-on-surface-variant font-mono"><?= htmlspecialchars($student['student_id']) ?>
                        </p>
                    </div>
                    <!-- Violation count warning -->
                    <?php if (count($history) > 0): ?>
                        <div class="mt-3 p-3 bg-error-container/30 rounded-lg w-full flex items-start gap-2 text-left">
                            <span class="material-symbols-outlined text-error text-sm mt-0.5">info</span>
                            <p class="text-xs text-on-error-container">
                                This will also permanently delete <strong><?= count($history) ?> violation record(s)</strong>
                                linked to this student.
                            </p>
                        </div>
                    <?php endif; ?>
                    <p class="text-xs text-on-surface-variant/70 mt-3">This action cannot be undone.</p>
                </div>

                <form method="POST" class="flex gap-3">
                    <input type="hidden" name="delete_student" value="1">
                    <input type="hidden" name="delete_db_id" value="<?= (int) $student['id'] ?>">
                    <input type="hidden" name="delete_student_id" value="<?= htmlspecialchars($student['student_id']) ?>">
                    <button type="submit" class="flex-1 bg-error text-white font-semibold py-3 rounded-lg text-sm
                           hover:opacity-90 active:scale-95 transition-all flex items-center justify-center gap-2">
                        <span class="material-symbols-outlined text-sm">delete_forever</span>
                        Yes, Delete Permanently
                    </button>
                    <button type="button" onclick="closeDeleteModal()" class="px-5 py-3 rounded-lg text-sm font-semibold border border-outline-variant/30
                           hover:bg-surface-container-low transition-all">
                        Cancel
                    </button>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <!-- ═══════════════════════════════════════════════════════════════════════
         JAVASCRIPT
    ═══════════════════════════════════════════════════════════════════════ -->
    <script>
        const courseCollegeMap = <?= json_encode($courseCollegeMap, JSON_UNESCAPED_UNICODE) ?>;

        // ── Modal helpers ─────────────────────────────────────────────────────────
        function openAddModal() { document.getElementById('addStudentModal').classList.remove('hidden'); }
        function closeAddModal() { document.getElementById('addStudentModal').classList.add('hidden'); }
        function openEditModal() { document.getElementById('editStudentModal').classList.remove('hidden'); }
        function closeEditModal() { document.getElementById('editStudentModal').classList.add('hidden'); }
        function openDeleteModal() { document.getElementById('deleteStudentModal').classList.remove('hidden'); }
        function closeDeleteModal() { document.getElementById('deleteStudentModal').classList.add('hidden'); }

        // ── ADD: Student ID — auto-dash, digits only ───────────────────────────────
        const idInput = document.getElementById('f_student_id');
        idInput.addEventListener('keydown', function (e) {
            const nav = ['Backspace', 'Delete', 'ArrowLeft', 'ArrowRight', 'Tab', 'Home', 'End'];
            if (!nav.includes(e.key) && !/^\d$/.test(e.key)) e.preventDefault();
        });
        idInput.addEventListener('input', function () {
            let digits = this.value.replace(/\D/g, '').slice(0, 6);
            this.value = digits.length > 2 ? digits.slice(0, 2) + '-' + digits.slice(2) : digits;
        });

        // ── ADD: Full Name — letters & dots, force UPPERCASE ──────────────────────
        const nameInput = document.getElementById('f_student_name');
        nameInput.addEventListener('keydown', function (e) {
            const nav = ['Backspace', 'Delete', 'ArrowLeft', 'ArrowRight', 'Tab', 'Home', 'End', ' ', '.'];
            if (!nav.includes(e.key) && !/^[A-Za-z]$/.test(e.key)) e.preventDefault();
        });
        nameInput.addEventListener('input', function () {
            const pos = this.selectionStart;
            this.value = this.value.replace(/[^A-Za-z\s.]/g, '').toUpperCase();
            this.setSelectionRange(pos, pos);
        });

        // ── ADD: Address fields — UPPERCASE ───────────────────────────────────────
        ['f_address', 'f_emg_name', 'f_emg_address'].forEach(id => {
            const el = document.getElementById(id);
            el.addEventListener('input', function () {
                const pos = this.selectionStart;
                this.value = this.value.toUpperCase();
                this.setSelectionRange(pos, pos);
            });
        });

        // ── ADD: Phone fields — digits only ───────────────────────────────────────
        ['f_contact', 'f_emg_phone'].forEach(id => {
            const el = document.getElementById(id);
            el.addEventListener('keydown', function (e) {
                const nav = ['Backspace', 'Delete', 'ArrowLeft', 'ArrowRight', 'Tab', 'Home', 'End'];
                if (!nav.includes(e.key) && !/^\d$/.test(e.key)) e.preventDefault();
            });
            el.addEventListener('input', function () { this.value = this.value.replace(/\D/g, ''); });
        });

        // ── ADD: Course → College auto-fill ───────────────────────────────────────
        const courseSelect = document.getElementById('f_course');
        const collegeInput = document.getElementById('f_college');
        function syncCollege() { collegeInput.value = courseCollegeMap[courseSelect.value] || ''; }
        courseSelect.addEventListener('change', syncCollege);
        syncCollege();

        // ── ADD: Client-side validation ───────────────────────────────────────────
        document.getElementById('addStudentForm').addEventListener('submit', function (e) {
            const id = idInput.value.trim();
            const name = nameInput.value.trim();
            let msg = '';
            if (!/^\d{2}-\d{4}$/.test(id)) msg = 'Student ID must be in the format YY-NNNN (e.g. 22-1920).';
            else if (name === '') msg = 'Full Name is required.';
            else if (!/^[A-Z\s.]+$/.test(name)) msg = 'Full Name may only contain letters and periods.';
            if (msg) {
                e.preventDefault();
                const box = document.getElementById('clientError');
                document.getElementById('clientErrorMsg').textContent = msg;
                box.classList.remove('hidden');
                box.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        });

        // ── EDIT: Full Name ───────────────────────────────────────────────────────
        const eNameInput = document.getElementById('e_student_name');
        if (eNameInput) {
            eNameInput.addEventListener('keydown', function (e) {
                const nav = ['Backspace', 'Delete', 'ArrowLeft', 'ArrowRight', 'Tab', 'Home', 'End', ' ', '.'];
                if (!nav.includes(e.key) && !/^[A-Za-z]$/.test(e.key)) e.preventDefault();
            });
            eNameInput.addEventListener('input', function () {
                const pos = this.selectionStart;
                this.value = this.value.replace(/[^A-Za-z\s.]/g, '').toUpperCase();
                this.setSelectionRange(pos, pos);
            });
        }

        // ── EDIT: Address fields — UPPERCASE ──────────────────────────────────────
        ['e_address', 'e_emg_name', 'e_emg_address'].forEach(id => {
            const el = document.getElementById(id);
            if (!el) return;
            el.addEventListener('input', function () {
                const pos = this.selectionStart;
                this.value = this.value.toUpperCase();
                this.setSelectionRange(pos, pos);
            });
        });

        // ── EDIT: Phone fields — digits only ──────────────────────────────────────
        ['e_contact', 'e_emg_phone'].forEach(id => {
            const el = document.getElementById(id);
            if (!el) return;
            el.addEventListener('keydown', function (e) {
                const nav = ['Backspace', 'Delete', 'ArrowLeft', 'ArrowRight', 'Tab', 'Home', 'End'];
                if (!nav.includes(e.key) && !/^\d$/.test(e.key)) e.preventDefault();
            });
            el.addEventListener('input', function () { this.value = this.value.replace(/\D/g, ''); });
        });

        // ── EDIT: Course → College auto-fill ──────────────────────────────────────
        const eCourseSelect = document.getElementById('e_course');
        const eCollegeInput = document.getElementById('e_college');
        if (eCourseSelect) {
            function syncEditCollege() { eCollegeInput.value = courseCollegeMap[eCourseSelect.value] || ''; }
            eCourseSelect.addEventListener('change', syncEditCollege);
            syncEditCollege();
        }

        // ── EDIT: Client-side validation ──────────────────────────────────────────
        const editForm = document.getElementById('editStudentForm');
        if (editForm) {
            editForm.addEventListener('submit', function (e) {
                const name = eNameInput.value.trim();
                let msg = '';
                if (name === '') msg = 'Full Name is required.';
                else if (!/^[A-Z\s.]+$/.test(name)) msg = 'Full Name may only contain letters and periods.';
                if (msg) {
                    e.preventDefault();
                    const box = document.getElementById('editClientError');
                    document.getElementById('editClientErrorMsg').textContent = msg;
                    box.classList.remove('hidden');
                    box.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                }
            });
        }

    // ── Re-open modals on server-side error ───────────────────────────────────
    <?php if ($addError): ?> openAddModal(); <?php endif; ?>
    <?php if ($editError): ?> openEditModal(); <?php endif; ?>
    <?php if ($deleteError): ?> openDeleteModal(); <?php endif; ?>
    </script>
</body>

</html>