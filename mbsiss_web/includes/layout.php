<?php
/**
 * Layout Helpers
 * renderSidebar($activePage) — renders the left navigation.
 * renderTopbar($title)       — renders the sticky top bar.
 * renderFooter()             — renders the page footer.
 */

function renderSidebar(string $activePage = 'dashboard'): void
{
    $nav = [
        'dashboard' => ['icon' => 'dashboard', 'label' => 'Dashboard', 'href' => 'dashboard.php'],
        'violations' => ['icon' => 'assignment_late', 'label' => 'Violation Records', 'href' => 'violations.php'],
        'students' => ['icon' => 'person_search', 'label' => 'Student Profile', 'href' => 'students.php'],
        'vtypes' => ['icon' => 'rule', 'label' => 'Violation Types', 'href' => 'violation_types.php'],
        'reports' => ['icon' => 'analytics', 'label' => 'Reports', 'href' => 'reports.php'],
        'users' => ['icon' => 'manage_accounts', 'label' => 'User Management', 'href' => 'users.php'],
    ];
    ?>
    <aside class="fixed left-0 top-0 h-screen w-72 bg-slate-50/50 backdrop-blur-2xl
                  flex flex-col p-4 border-r border-slate-200/10 z-50">

        <!-- Brand -->
        <div class="flex items-center gap-3 px-4 py-6 mb-6">
            <div class="w-10 h-10 rounded-lg bg-primary flex items-center justify-center">
                <span class="material-symbols-outlined text-white">school</span>
            </div>
            <div>
                <h1 class="text-xl font-black text-blue-900 tracking-tight leading-none">SVMS</h1>
                <p class="text-[10px] uppercase tracking-widest text-on-surface-variant font-semibold">Admin Portal</p>
            </div>
        </div>

        <!-- Navigation links -->
        <nav class="flex-1 space-y-1">
            <?php foreach ($nav as $key => $item): ?>
                <?php $isActive = ($activePage === $key); ?>
                <a href="<?= $item['href'] ?>" class="flex items-center gap-3 py-3 px-4 mb-1 rounded-lg text-sm font-medium transition-all duration-200
                          <?= $isActive
                              ? 'bg-blue-100/50 text-blue-900 font-bold translate-x-1'
                              : 'text-slate-600 hover:bg-slate-200/50' ?>">
                    <span class="material-symbols-outlined"><?= $item['icon'] ?></span>
                    <span><?= $item['label'] ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <!-- Bottom links -->
        <div class="pt-4 border-t border-slate-200/20 space-y-1">
            <a href="?logout=1"
                class="flex items-center gap-3 py-3 px-4 text-slate-600 hover:bg-slate-200/50 rounded-lg text-sm font-medium transition-all">
                <span class="material-symbols-outlined">logout</span>
                <span>Logout</span>
            </a>
        </div>
    </aside>
    <?php
}

function renderTopbar(string $title = 'Academic Curator', string $subtitle = ''): void
{
    $fullname = $_SESSION['svms_fullname'] ?? 'Administrator';
    $role = $_SESSION['svms_role'] ?? 'Admin';
    $initials = implode('', array_map(fn($w) => strtoupper($w[0]), array_slice(explode(' ', $fullname), 0, 2)));
    ?>
    <header class="bg-white/80 backdrop-blur-xl sticky top-0 z-40
                   flex justify-between items-center w-full px-8 py-3 border-b border-slate-200/10">
        <div class="flex items-center gap-3">
            <h2 class="text-lg font-bold tracking-tight text-blue-900 font-headline"><?= htmlspecialchars($title) ?></h2>
            <?php if ($subtitle): ?>
                <div class="h-4 w-px bg-slate-200"></div>
                <span
                    class="text-[10px] uppercase tracking-widest text-slate-500 font-medium"><?= htmlspecialchars($subtitle) ?></span>
            <?php endif; ?>
        </div>
        <div class="flex items-center gap-4">

            <!-- ── Global Search ── -->
            <form method="GET" action="search.php" class="relative">
                <span
                    class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm">search</span>
                <input type="text" name="q" placeholder="Search records..." class="bg-surface-container-low border-none rounded-lg pl-10 pr-4 py-1.5 text-sm w-56
                           focus:ring-2 focus:ring-primary/20 outline-none transition-all">
            </form>

            <div class="flex items-center gap-3">
                <div class="text-right">
                    <p class="text-xs font-bold text-blue-900 leading-tight"><?= htmlspecialchars($fullname) ?></p>
                    <p class="text-[10px] text-slate-500 uppercase tracking-wider"><?= htmlspecialchars($role) ?></p>
                </div>
                <div
                    class="w-9 h-9 rounded-full bg-primary-container flex items-center justify-center text-white text-xs font-bold">
                    <?= htmlspecialchars($initials) ?>
                </div>
            </div>
        </div>
    </header>
    <?php
}

function renderFooter(): void
{ ?>
    <footer class="w-full py-6 mt-auto border-t border-slate-100/10">
        <div class="max-w-7xl mx-auto px-8 flex justify-center items-center">
            <p class="text-[10px] uppercase tracking-widest font-medium text-slate-400">
                © <?= date('Y') ?> Camarines Norte State College — Student Violation Monitoring System v1.0.2
            </p>
        </div>
    </footer>
    <?php
}

function renderPageHead(string $title = 'SVMS'): void
{ ?>
    <!DOCTYPE html>
    <html lang="en" class="light">

    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= htmlspecialchars($title) ?> | CNSC — SVMS</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link
            href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Manrope:wght@700;800&display=swap"
            rel="stylesheet">
        <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap"
            rel="stylesheet">

        <!-- Tailwind -->
        <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
        <script>
            tailwind.config = {
                darkMode: 'class',
                theme: {
                    extend: {
                        colors: {
                            'primary': '#00193c',
                            'primary-container': '#002d62',
                            'primary-fixed': '#d7e2ff',
                            'primary-fixed-dim': '#abc7ff',
                            'on-primary': '#ffffff',
                            'on-primary-container': '#7796d1',
                            'on-primary-fixed': '#001b3f',
                            'on-primary-fixed-variant': '#24467c',
                            'secondary': '#45655a',
                            'secondary-container': '#c7eadc',
                            'secondary-fixed': '#c7eadc',
                            'secondary-fixed-dim': '#accec1',
                            'on-secondary': '#ffffff',
                            'on-secondary-container': '#4b6b60',
                            'on-secondary-fixed': '#002018',
                            'on-secondary-fixed-variant': '#2e4d43',
                            'tertiary': '#330e00',
                            'tertiary-container': '#541d02',
                            'tertiary-fixed': '#ffdbcd',
                            'tertiary-fixed-dim': '#ffb597',
                            'on-tertiary': '#ffffff',
                            'on-tertiary-container': '#d4815d',
                            'on-tertiary-fixed': '#360f00',
                            'on-tertiary-fixed-variant': '#743417',
                            'error': '#ba1a1a',
                            'error-container': '#ffdad6',
                            'on-error': '#ffffff',
                            'on-error-container': '#93000a',
                            'background': '#f8f9fa',
                            'on-background': '#191c1d',
                            'surface': '#f8f9fa',
                            'surface-bright': '#f8f9fa',
                            'surface-dim': '#d9dadb',
                            'surface-variant': '#e1e3e4',
                            'surface-container-lowest': '#ffffff',
                            'surface-container-low': '#f3f4f5',
                            'surface-container': '#edeeef',
                            'surface-container-high': '#e7e8e9',
                            'surface-container-highest': '#e1e3e4',
                            'surface-tint': '#3e5e95',
                            'on-surface': '#191c1d',
                            'on-surface-variant': '#43474f',
                            'outline': '#747781',
                            'outline-variant': '#c4c6d1',
                            'inverse-surface': '#2e3132',
                            'inverse-on-surface': '#f0f1f2',
                            'inverse-primary': '#abc7ff',
                        },
                        borderRadius: { DEFAULT: '0.125rem', lg: '0.25rem', xl: '0.5rem', full: '0.75rem' },
                        fontFamily: { headline: ['Manrope'], body: ['Inter'], label: ['Inter'] },
                    }
                }
            };
        </script>

        <style>
            body {
                font-family: 'Inter', sans-serif;
            }

            h1,
            h2,
            h3,
            .font-headline {
                font-family: 'Manrope', sans-serif;
            }

            .material-symbols-outlined {
                font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
                vertical-align: middle;
            }
        </style>
    </head>
    <?php
}