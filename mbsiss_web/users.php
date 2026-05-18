<?php
/**
 * User Management — users.php
 * Create and delete system users stored in the `users` table.
 * The default admin account (admin/admin123) is always available
 * regardless of this table.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/config/database.php';

requireLogin();
if (isset($_GET['logout']))
    logout();

// Only admin role can access this page
if ($_SESSION['svms_role'] !== 'Admin') {
    header('Location: dashboard.php');
    exit;
}

$conn = getDBConnection();

// Ensure users table exists
$conn->query("CREATE TABLE IF NOT EXISTS `users` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `username` varchar(60) NOT NULL,
    `password` varchar(255) NOT NULL,
    `full_name` varchar(100) DEFAULT NULL,
    `role` enum('Admin','Staff') NOT NULL DEFAULT 'Staff',
    `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`id`),
    UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$error = $success = '';

// ── Handle ADD ─────────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_user'])) {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $confirm_password = trim($_POST['confirm_password'] ?? '');
    $full_name = trim($_POST['full_name'] ?? '');
    $role = in_array($_POST['role'] ?? '', ['Admin', 'Staff']) ? $_POST['role'] : 'Staff';

    if ($username === '' || $password === '') {
        $error = 'Username and password are required.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match. Please re-enter.';
    } else {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users (username, password, full_name, role) VALUES (?,?,?,?)");
        $stmt->bind_param('ssss', $username, $hashed, $full_name, $role);
        if ($stmt->execute()) {
            $success = "User \"{$username}\" created successfully.";
        } else {
            $error = 'Username already exists or could not be saved.';
        }
        $stmt->close();
    }
}

// ── Handle DELETE ──────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
    $stmt->bind_param('i', $_POST['delete_id']);
    $stmt->execute();
    $stmt->close();
    $success = 'User account deleted.';
}

// Fetch all users
$users = $conn->query("SELECT id, username, full_name, role, created_at FROM users ORDER BY created_at DESC")->fetch_all(MYSQLI_ASSOC);
$conn->close();

renderPageHead('User Management');
?>

<body class="bg-surface text-on-surface flex min-h-screen">
    <?php renderSidebar('users'); ?>
    <main class="main-content flex-1 min-h-screen flex flex-col">
        <?php renderTopbar('User Management'); ?>
        <div class="p-4 md:p-8 max-w-7xl mx-auto w-full flex-1">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

                <!-- ── Left: Add User Form ── -->
                <section class="lg:col-span-4 lg:sticky lg:top-24 space-y-6">
                    <div class="bg-surface-container-lowest rounded-xl p-6 ring-1 ring-outline-variant/15">
                        <div class="flex items-center gap-2 mb-5">
                            <span class="material-symbols-outlined text-primary">person_add</span>
                            <h3 class="text-lg font-bold text-primary font-headline">Add New User</h3>
                        </div>

                        <?php if ($error): ?>
                            <div
                                class="mb-4 p-3 bg-error-container/40 rounded-lg text-on-error-container text-xs font-medium flex items-center gap-2">
                                <span class="material-symbols-outlined text-sm">error</span>
                                <?= htmlspecialchars($error) ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($success): ?>
                            <div
                                class="mb-4 p-3 bg-secondary-container/50 rounded-lg text-on-secondary-container text-xs font-medium flex items-center gap-2">
                                <span class="material-symbols-outlined text-sm">check_circle</span>
                                <?= htmlspecialchars($success) ?>
                            </div>
                        <?php endif; ?>

                        <form method="POST" id="addUserForm" novalidate class="space-y-4">
                            <input type="hidden" name="add_user" value="1">

                            <!-- Full Name -->
                            <div>
                                <label
                                    class="block text-[10px] uppercase tracking-widest text-on-surface-variant font-bold mb-1.5">
                                    Full Name
                                </label>
                                <input type="text" name="full_name" placeholder="e.g. Maria Santos"
                                    class="w-full bg-surface-container-low border border-outline-variant/15 rounded-lg px-4 py-2.5 text-sm
                                       focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary-fixed-dim">
                            </div>

                            <!-- Username -->
                            <div>
                                <label
                                    class="block text-[10px] uppercase tracking-widest text-on-surface-variant font-bold mb-1.5">
                                    Username *
                                </label>
                                <input type="text" name="username" required placeholder="e.g. m_santos_staff"
                                    class="w-full bg-surface-container-low border border-outline-variant/15 rounded-lg px-4 py-2.5 text-sm
                                       focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary-fixed-dim">
                            </div>

                            <!-- Password with show/hide toggle -->
                            <div>
                                <label
                                    class="block text-[10px] uppercase tracking-widest text-on-surface-variant font-bold mb-1.5">
                                    Password *
                                </label>
                                <div class="relative">
                                    <input type="password" name="password" id="password" required
                                        placeholder="Min. 6 characters"
                                        class="w-full bg-surface-container-low border border-outline-variant/15 rounded-lg px-4 py-2.5 pr-11 text-sm
                                           focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary-fixed-dim">
                                    <button type="button" onclick="togglePassword('password', 'eyeIcon1')"
                                        class="absolute right-3 top-1/2 -translate-y-1/2 text-on-surface-variant hover:text-primary transition-colors"
                                        title="Show / Hide password">
                                        <span class="material-symbols-outlined text-lg" id="eyeIcon1">visibility</span>
                                    </button>
                                </div>
                                <p class="text-[10px] text-on-surface-variant mt-1">At least 6 characters.</p>
                            </div>

                            <!-- Confirm Password with show/hide toggle -->
                            <div>
                                <label
                                    class="block text-[10px] uppercase tracking-widest text-on-surface-variant font-bold mb-1.5">
                                    Confirm Password *
                                </label>
                                <div class="relative">
                                    <input type="password" name="confirm_password" id="confirm_password" required
                                        placeholder="Re-enter password"
                                        class="w-full bg-surface-container-low border border-outline-variant/15 rounded-lg px-4 py-2.5 pr-11 text-sm
                                           focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary-fixed-dim">
                                    <button type="button" onclick="togglePassword('confirm_password', 'eyeIcon2')"
                                        class="absolute right-3 top-1/2 -translate-y-1/2 text-on-surface-variant hover:text-primary transition-colors"
                                        title="Show / Hide password">
                                        <span class="material-symbols-outlined text-lg" id="eyeIcon2">visibility</span>
                                    </button>
                                </div>
                                <!-- Live match indicator -->
                                <p id="matchMsg" class="text-[10px] mt-1 hidden"></p>
                            </div>

                            <!-- Role -->
                            <div>
                                <label
                                    class="block text-[10px] uppercase tracking-widest text-on-surface-variant font-bold mb-1.5">
                                    Role
                                </label>
                                <select name="role"
                                    class="w-full bg-surface-container-low border border-outline-variant/15 rounded-lg px-4 py-2.5 text-sm
                                       focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary-fixed-dim">
                                    <option value="Staff">Staff</option>
                                    <option value="Admin">Admin</option>
                                </select>
                            </div>

                            <!-- Client-side error -->
                            <div id="clientError"
                                class="hidden p-3 bg-error-container/40 rounded-lg text-on-error-container text-xs font-medium flex items-start gap-2">
                                <span class="material-symbols-outlined text-sm mt-0.5">error</span>
                                <span id="clientErrorMsg"></span>
                            </div>

                            <button type="submit" class="w-full bg-gradient-to-r from-primary to-primary-container text-white font-semibold
                                   py-3 rounded-lg text-sm hover:opacity-90 active:scale-95 transition-all
                                   flex items-center justify-center gap-2">
                                <span class="material-symbols-outlined text-sm">check_circle</span>
                                Register Account
                            </button>
                        </form>
                    </div>

                    <!-- Info box -->
                    <div class="p-4 bg-primary-fixed/30 rounded-xl border border-outline-variant/20">
                        <div class="flex gap-3">
                            <span class="material-symbols-outlined text-primary text-xl">info</span>
                            <div class="text-xs text-on-primary-fixed-variant leading-relaxed space-y-1">
                                <p><strong>Admin</strong> users can manage accounts and access all features.</p>
                                <p><strong>Staff</strong> users are limited to logging and viewing violations.</p>
                                <p class="pt-1 border-t border-outline-variant/20">Default built-in account:
                                    <code>admin / admin123</code></p>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- ── Right: User Table ── -->
                <section class="lg:col-span-8">
                    <div class="bg-surface-container-lowest rounded-xl ring-1 ring-outline-variant/15 overflow-hidden">
                        <div
                            class="px-6 py-4 bg-surface-container-high/50 border-b border-outline-variant/10 flex justify-between items-center">
                            <h3 class="text-sm font-bold uppercase tracking-widest text-primary font-headline">System
                                User List</h3>
                            <span
                                class="text-[10px] font-bold text-on-surface-variant bg-surface-container-highest px-2 py-1 rounded">
                                <?= count($users) + 1 ?> TOTAL (incl. default)
                            </span>
                        </div>
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-surface-container-low">
                                    <th
                                        class="px-6 py-4 text-[10px] font-bold uppercase tracking-widest text-on-surface-variant">
                                        User Profile</th>
                                    <th
                                        class="px-6 py-4 text-[10px] font-bold uppercase tracking-widest text-on-surface-variant">
                                        Access Role</th>
                                    <th
                                        class="px-6 py-4 text-[10px] font-bold uppercase tracking-widest text-on-surface-variant">
                                        Created</th>
                                    <th
                                        class="px-6 py-4 text-[10px] font-bold uppercase tracking-widest text-on-surface-variant text-right">
                                        Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-outline-variant/10">
                                <!-- Built-in default row -->
                                <tr class="bg-primary-fixed/10">
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-3">
                                            <div
                                                class="w-9 h-9 rounded-full bg-primary-container flex items-center justify-center text-white font-bold text-xs">
                                                AD</div>
                                            <div>
                                                <p class="text-sm font-semibold text-on-surface">admin</p>
                                                <p class="text-[10px] text-on-surface-variant">School Administrator
                                                    <span class="italic">(built-in)</span></p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span
                                            class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-primary-container text-on-primary-container">ADMIN</span>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-on-surface-variant">System Default</td>
                                    <td class="px-6 py-4 text-right">
                                        <span class="text-[10px] text-on-surface-variant italic">Cannot delete</span>
                                    </td>
                                </tr>

                                <?php if (empty($users)): ?>
                                    <tr>
                                        <td colspan="4" class="px-6 py-8 text-center text-sm text-on-surface-variant">
                                            No additional users yet. Use the form to add one.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($users as $u):
                                        $initials = implode('', array_map(
                                            fn($w) => strtoupper($w[0]),
                                            array_filter(explode(' ', $u['full_name'] ?: $u['username']))
                                        ));
                                        $initials = substr($initials, 0, 2);
                                        $roleBg = $u['role'] === 'Admin'
                                            ? 'bg-primary-container text-on-primary-container'
                                            : 'bg-secondary-container text-on-secondary-container';
                                        ?>
                                        <tr class="hover:bg-surface-container-low/50 transition-colors">
                                            <td class="px-6 py-4">
                                                <div class="flex items-center gap-3">
                                                    <div
                                                        class="w-9 h-9 rounded-full bg-primary-fixed flex items-center justify-center text-primary font-bold text-xs">
                                                        <?= htmlspecialchars($initials) ?>
                                                    </div>
                                                    <div>
                                                        <p class="text-sm font-semibold text-on-surface">
                                                            <?= htmlspecialchars($u['username']) ?></p>
                                                        <p class="text-[10px] text-on-surface-variant">
                                                            <?= htmlspecialchars($u['full_name'] ?: '—') ?></p>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4">
                                                <span
                                                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold <?= $roleBg ?>">
                                                    <?= strtoupper($u['role']) ?>
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 text-sm text-on-surface-variant">
                                                <?= date('M d, Y', strtotime($u['created_at'])) ?></td>
                                            <td class="px-6 py-4 text-right">
                                                <form method="POST"
                                                    onsubmit="return confirm('Delete user <?= htmlspecialchars($u['username']) ?>?')">
                                                    <input type="hidden" name="delete_id" value="<?= $u['id'] ?>">
                                                    <button type="submit"
                                                        class="text-slate-400 hover:text-error transition-colors p-2 rounded-lg hover:bg-error-container/20">
                                                        <span class="material-symbols-outlined text-lg">delete_outline</span>
                                                    </button>
                                                </form>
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

    <script>
        // ── Show / Hide password toggle ────────────────────────────────────
        function togglePassword(inputId, iconId) {
            const input = document.getElementById(inputId);
            const icon = document.getElementById(iconId);
            if (input.type === 'password') {
                input.type = 'text';
                icon.textContent = 'visibility_off';
            } else {
                input.type = 'password';
                icon.textContent = 'visibility';
            }
        }

        // ── Live password match indicator ──────────────────────────────────
        const pwdInput = document.getElementById('password');
        const confirmInput = document.getElementById('confirm_password');
        const matchMsg = document.getElementById('matchMsg');

        function checkMatch() {
            const pwd = pwdInput.value;
            const confirm = confirmInput.value;

            if (confirm === '') {
                matchMsg.classList.add('hidden');
                return;
            }
            matchMsg.classList.remove('hidden');
            if (pwd === confirm) {
                matchMsg.textContent = '✓ Passwords match';
                matchMsg.className = 'text-[10px] mt-1 text-on-secondary-container font-semibold';
            } else {
                matchMsg.textContent = '✗ Passwords do not match';
                matchMsg.className = 'text-[10px] mt-1 text-error font-semibold';
            }
        }

        pwdInput.addEventListener('input', checkMatch);
        confirmInput.addEventListener('input', checkMatch);

        // ── Client-side validation ─────────────────────────────────────────
        document.getElementById('addUserForm').addEventListener('submit', function (e) {
            const username = this.querySelector('[name="username"]').value.trim();
            const pwd = pwdInput.value;
            const confirm = confirmInput.value;
            let msg = '';

            if (username === '') msg = 'Username is required.';
            else if (pwd === '') msg = 'Password is required.';
            else if (pwd.length < 6) msg = 'Password must be at least 6 characters.';
            else if (pwd !== confirm) msg = 'Passwords do not match.';

            if (msg) {
                e.preventDefault();
                const box = document.getElementById('clientError');
                document.getElementById('clientErrorMsg').textContent = msg;
                box.classList.remove('hidden');
                box.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        });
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