<?php
/**
 * Layout Helpers — Responsive
 * renderSidebar($activePage) — renders the left navigation.
 * renderTopbar($title)       — renders the sticky top bar.
 * renderFooter()             — renders the page footer.
 *
 * Breakpoints:
 *   mobile  (<768px)  — sidebar hidden, slides in via hamburger
 *   tablet  (md)      — sidebar collapses to icon-only (w-16)
 *   desktop (lg+)     — full sidebar (w-64)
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

    <!-- ── Mobile overlay backdrop ── -->
    <div id="sidebarBackdrop" class="fixed inset-0 bg-black/40 z-40 hidden lg:hidden" onclick="closeSidebar()">
    </div>

    <!-- ── Sidebar ── -->
    <aside id="sidebar" class="fixed left-0 top-0 h-screen z-50 flex flex-col
                  bg-white border-r border-slate-200/60 shadow-xl
                  transition-all duration-300 ease-in-out
                  w-64
                  -translate-x-full
                  md:translate-x-0 md:w-16
                  lg:w-64 lg:translate-x-0
                  overflow-hidden">

        <!-- Brand -->
        <div class="flex items-center gap-3 px-4 py-5 mb-4 flex-shrink-0 min-w-0">
            <div class="w-10 h-10 rounded-lg bg-primary flex items-center justify-center flex-shrink-0">
                <span class="material-symbols-outlined text-white text-xl">school</span>
            </div>
            <div class="sidebar-label overflow-hidden transition-all duration-300">
                <h1 class="text-lg font-black text-blue-900 tracking-tight leading-none whitespace-nowrap">SVMS</h1>
                <p class="text-[9px] uppercase tracking-widest text-on-surface-variant font-semibold whitespace-nowrap">
                    Admin Portal</p>
            </div>
        </div>

        <!-- Navigation links -->
        <nav class="flex-1 space-y-1 px-2 overflow-y-auto overflow-x-hidden">
            <?php foreach ($nav as $key => $item): ?>
                <?php $isActive = ($activePage === $key); ?>
                <a href="<?= $item['href'] ?>" title="<?= $item['label'] ?>" class="flex items-center gap-3 py-2.5 px-3 rounded-lg text-sm font-medium
                          transition-all duration-200 group relative
                          <?= $isActive
                              ? 'bg-primary text-white shadow-sm'
                              : 'text-slate-600 hover:bg-slate-100 hover:text-blue-900' ?>">
                    <span class="material-symbols-outlined text-xl flex-shrink-0"><?= $item['icon'] ?></span>
                    <span class="sidebar-label whitespace-nowrap overflow-hidden transition-all duration-300">
                        <?= $item['label'] ?>
                    </span>
                    <!-- Tooltip for tablet icon-only mode -->
                    <span class="sidebar-tooltip absolute left-full ml-3 px-2 py-1 bg-slate-800 text-white text-xs
                                 rounded-md whitespace-nowrap opacity-0 pointer-events-none
                                 group-hover:opacity-100 transition-opacity duration-150 z-50
                                 hidden md:block lg:hidden">
                        <?= $item['label'] ?>
                    </span>
                </a>
            <?php endforeach; ?>
        </nav>

        <!-- Bottom: Logout -->
        <div class="px-2 py-4 border-t border-slate-100 flex-shrink-0">
            <a href="?logout=1" title="Logout" class="flex items-center gap-3 py-2.5 px-3 text-slate-600 hover:bg-slate-100
                      hover:text-blue-900 rounded-lg text-sm font-medium transition-all group relative">
                <span class="material-symbols-outlined text-xl flex-shrink-0">logout</span>
                <span class="sidebar-label whitespace-nowrap overflow-hidden transition-all duration-300">Logout</span>
                <span class="sidebar-tooltip absolute left-full ml-3 px-2 py-1 bg-slate-800 text-white text-xs
                             rounded-md whitespace-nowrap opacity-0 pointer-events-none
                             group-hover:opacity-100 transition-opacity duration-150 z-50
                             hidden md:block lg:hidden">
                    Logout
                </span>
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
    <header class="bg-white/90 backdrop-blur-xl sticky top-0 z-30
                   flex justify-between items-center w-full px-4 md:px-6 py-3
                   border-b border-slate-200/60 shadow-sm">

        <!-- Left: Hamburger (mobile) + Title -->
        <div class="flex items-center gap-3 min-w-0">
            <!-- Hamburger — mobile only -->
            <button onclick="openSidebar()" class="lg:hidden flex-shrink-0 p-1.5 rounded-lg text-slate-500
                           hover:bg-slate-100 transition-colors" aria-label="Open menu">
                <span class="material-symbols-outlined">menu</span>
            </button>

            <div class="flex items-center gap-2 min-w-0">
                <h2 class="text-base font-bold tracking-tight text-blue-900 font-headline truncate">
                    <?= htmlspecialchars($title) ?>
                </h2>
                <?php if ($subtitle): ?>
                    <div class="h-4 w-px bg-slate-200 flex-shrink-0 hidden sm:block"></div>
                    <span
                        class="text-[10px] uppercase tracking-widest text-slate-500 font-medium hidden sm:block whitespace-nowrap">
                        <?= htmlspecialchars($subtitle) ?>
                    </span>
                <?php endif; ?>
            </div>
        </div>

        <!-- Right: Search + User -->
        <div class="flex items-center gap-2 md:gap-4 flex-shrink-0">

            <!-- Search — hidden on mobile, shown sm+ -->
            <form method="GET" action="search.php" class="relative hidden sm:block">
                <span
                    class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm">search</span>
                <input type="text" name="q" placeholder="Search records..." class="bg-slate-100 border-none rounded-lg pl-9 pr-4 py-1.5 text-sm
                              w-36 md:w-48 lg:w-56
                              focus:ring-2 focus:ring-primary/20 outline-none transition-all">
            </form>

            <!-- Mobile search icon -->
            <a href="search.php" class="sm:hidden p-1.5 rounded-lg text-slate-500 hover:bg-slate-100 transition-colors">
                <span class="material-symbols-outlined">search</span>
            </a>

            <!-- User info -->
            <div class="flex items-center gap-2">
                <div class="text-right hidden md:block">
                    <p class="text-xs font-bold text-blue-900 leading-tight"><?= htmlspecialchars($fullname) ?></p>
                    <p class="text-[10px] text-slate-500 uppercase tracking-wider"><?= htmlspecialchars($role) ?></p>
                </div>
                <div class="w-8 h-8 md:w-9 md:h-9 rounded-full bg-primary flex items-center
                            justify-center text-white text-xs font-bold flex-shrink-0">
                    <?= htmlspecialchars($initials) ?>
                </div>
            </div>
        </div>
    </header>
    <?php
}

function renderFooter(): void
{ ?>
    <footer class="w-full py-5 mt-auto border-t border-slate-100">
        <div class="max-w-7xl mx-auto px-4 md:px-8 flex justify-center items-center">
            <p class="text-[10px] uppercase tracking-widest font-medium text-slate-400 text-center">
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

            /* Sidebar label: hide on tablet (icon-only), show on mobile drawer + desktop */
            @media (min-width: 768px) and (max-width: 1023px) {
                .sidebar-label {
                    width: 0;
                    opacity: 0;
                    overflow: hidden;
                }
            }

            /* Main content left offset per breakpoint */
            .main-content {
                margin-left: 0;
                transition: margin-left 0.3s ease;
            }

            @media (min-width: 768px) {
                .main-content {
                    margin-left: 4rem;
                }
            }

            @media (min-width: 1024px) {
                .main-content {
                    margin-left: 16rem;
                }
            }
        </style>
    </head>
    <?php
}