<?php
/**
 * Login Page — index.php
 * Default credentials: admin / admin123
 */

require_once __DIR__ . '/includes/auth.php';

// If already logged in, go straight to dashboard
if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Please enter both username and password.';
    } elseif (!attemptLogin($username, $password)) {
        $error = 'Invalid username or password. Please check your credentials.';
    } else {
        header('Location: dashboard.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en" class="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Camarines Norte State College — SVMS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Manrope:wght@700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com?plugins=forms"></script>
    <script>
    tailwind.config = {
        theme: {
            extend: {
                colors: {
                    'primary':                  '#00193c',
                    'primary-container':        '#002d62',
                    'primary-fixed':            '#d7e2ff',
                    'primary-fixed-dim':        '#abc7ff',
                    'on-primary':               '#ffffff',
                    'error':                    '#ba1a1a',
                    'error-container':          '#ffdad6',
                    'on-error-container':       '#93000a',
                    'surface-container-low':    '#f3f4f5',
                    'surface-container-lowest': '#ffffff',
                    'on-surface':               '#191c1d',
                    'on-surface-variant':       '#43474f',
                    'outline':                  '#747781',
                    'outline-variant':          '#c4c6d1',
                },
                borderRadius: { DEFAULT: '0.125rem', lg: '0.25rem', xl: '0.5rem', full: '0.75rem' },
                fontFamily:   { headline: ['Manrope'], body: ['Inter'] },
            }
        }
    };
    </script>
    <style>
        body { font-family: 'Inter', sans-serif; }
        h1, h2, h3 { font-family: 'Manrope', sans-serif; }
        .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; vertical-align: middle; }
        .ghost-border { border: 1px solid rgba(196, 198, 209, 0.2); }
    </style>
</head>
<body class="bg-surface-container-low min-h-screen flex flex-col selection:bg-primary-fixed">

<main class="flex-grow flex items-center justify-center p-6">
    <div class="w-full max-w-[440px] flex flex-col gap-8">

        <!-- Branding -->
        <div class="text-center">
            <div class="inline-flex items-center justify-center mb-5">
                <div class="w-16 h-16 bg-primary-container flex items-center justify-center rounded-xl shadow">
                    <span class="material-symbols-outlined text-white text-3xl">account_balance</span>
                </div>
            </div>
            <h1 class="text-2xl font-extrabold tracking-tight text-primary">Camarines Norte State College</h1>
            <p class="text-on-surface-variant font-medium mt-1 text-sm tracking-wide uppercase">Student Violation Monitoring System</p>
        </div>

        <!-- Card -->
        <div class="bg-surface-container-lowest p-8 rounded-xl ghost-border shadow-sm">
            <form method="POST" action="" class="space-y-5">

                <!-- Username -->
                <div>
                    <label for="username" class="block text-xs font-semibold text-on-surface-variant uppercase tracking-widest mb-2">
                        Username
                    </label>
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-outline">person</span>
                        <input type="text" id="username" name="username"
                               value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                               placeholder="Enter your username"
                               class="w-full pl-10 pr-4 py-3 bg-surface-container-lowest ghost-border rounded-lg
                                      text-on-surface text-sm focus:ring-2 focus:ring-primary-fixed-dim focus:border-primary
                                      outline-none transition-all placeholder:text-outline-variant">
                    </div>
                </div>

                <!-- Password -->
                <div>
                    <label for="password" class="block text-xs font-semibold text-on-surface-variant uppercase tracking-widest mb-2">
                        Password
                    </label>
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-outline">lock</span>
                        <input type="password" id="password" name="password"
                               placeholder="••••••••"
                               class="w-full pl-10 pr-4 py-3 bg-surface-container-lowest ghost-border rounded-lg
                                      text-on-surface text-sm focus:ring-2 focus:ring-primary-fixed-dim focus:border-primary
                                      outline-none transition-all placeholder:text-outline-variant">
                    </div>
                </div>

                <!-- Error message -->
                <?php if ($error): ?>
                <div class="flex items-start gap-2 bg-error-container/40 p-3 rounded-lg border border-error/20">
                    <span class="material-symbols-outlined text-error text-sm mt-0.5">error</span>
                    <p class="text-on-error-container text-xs font-medium leading-relaxed"><?= htmlspecialchars($error) ?></p>
                </div>
                <?php endif; ?>

                <!-- Submit -->
                <button type="submit"
                        class="w-full bg-gradient-to-r from-primary to-primary-container text-on-primary py-3.5 rounded-lg
                               font-bold text-sm tracking-wide hover:shadow-lg transition-all active:scale-[0.98]
                               focus:outline-none focus:ring-4 focus:ring-primary/20">
                    Sign In to Portal
                </button>
            </form>

            <div class="mt-6 pt-5 border-t border-outline-variant/10 flex justify-center">
                <a href="#" class="text-xs font-semibold text-primary hover:underline underline-offset-4">
                    Forgot your password?
                </a>
            </div>
        </div>

        <!-- Default credentials hint (remove in production) -->
        <div class="text-center p-3 bg-primary-fixed/30 rounded-xl border border-outline-variant/20">
            <p class="text-xs text-primary font-semibold">Default login — Username: <code>admin</code> &nbsp;/&nbsp; Password: <code>admin123</code></p>
        </div>

        <p class="text-center text-[10px] text-on-surface-variant/60 uppercase tracking-widest leading-relaxed">
            Access restricted to authorized school personnel only.<br>
            All activity is logged for security purposes.
        </p>
    </div>
</main>

<footer class="w-full py-6">
    <div class="max-w-7xl mx-auto px-8 flex flex-col md:flex-row justify-between items-center gap-3 border-t border-outline-variant/10 pt-6">
        <p class="text-[10px] uppercase tracking-widest font-medium text-slate-400">© <?= date('Y') ?> Student Violation Monitoring System v1.0.2</p>
        <div class="flex gap-6">
            <a href="#" class="text-[10px] uppercase tracking-widest font-medium text-slate-400 hover:text-blue-500 underline opacity-80 hover:opacity-100 transition-opacity">Privacy Policy</a>
            <a href="#" class="text-[10px] uppercase tracking-widest font-medium text-slate-400 hover:text-blue-500 underline opacity-80 hover:opacity-100 transition-opacity">System Status</a>
        </div>
    </div>
</footer>

</body>
</html>
