<?php
/** @var string $content */
use App\Models\Setting;
use App\Services\NotificationService;

$appName    = Setting::get('app.name', 'S&I IT Partners');
$tagline    = Setting::get('app.tagline', 'SIWES Training Management System');
$user       = $_SESSION['user'] ?? [];
$notifications = NotificationService::forUser((int) ($user['id'] ?? 0), 8);
$unreadCount   = NotificationService::unreadCount((int) ($user['id'] ?? 0));
$currentPath   = '/' . trim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');

function nav_active(string $needle, string $currentPath): string
{
    return str_starts_with($currentPath, $needle) ? 'nav-active' : '';
}
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e(($pageTitle ?? 'Dashboard') . ' | ' . $appName) ?></title>
<link rel="icon" type="image/jpeg" href="<?= e(asset_setting('app.logo', BASE_URL . '/assets/images/logo.jpg')) ?>">
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<script src="<?= e(BASE_URL) ?>/assets/vendor/chart/chart.umd.min.js"></script>
<link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/vendor/fontawesome/all.min.css">
<link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/tailwind.css">
<link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/loading.css">
<script defer src="<?= e(BASE_URL) ?>/assets/js/loading.js"></script>
<style>
    html { font-family: 'Inter', ui-sans-serif, system-ui, sans-serif; }
    ::-webkit-scrollbar { width: 8px; height: 8px; }
    ::-webkit-scrollbar-thumb { background: rgba(2,125,195,.35); border-radius: 8px; }
    ::-webkit-scrollbar-track { background: transparent; }
    body { background: #f1f5f9; }
    .dark body { background: #0b1727; }
    .sidebar-bg { background: linear-gradient(180deg, #081826 0%, #0b1f33 60%, #0e2740 100%); }
    body { background: #f1f5f9; }
    .dark body { background: #0b1727; }
</style>
</head>
<body class="h-full antialiased">
<div class="flex min-h-screen">

    <!-- ==================== SIDEBAR ==================== -->
    <aside id="sidebar" class="sidebar-bg fixed inset-y-0 left-0 z-50 flex w-72 -translate-x-full flex-col transition-transform duration-300 lg:translate-x-0">
        <!-- Brand -->
        <div class="flex h-16 shrink-0 items-center gap-3 border-b border-white/10 px-5">
            <img src="<?= e(BASE_URL . '/assets/images/logo.jpg') ?>" alt="<?= e($appName) ?>"
                 class="h-10 w-10 shrink-0 rounded-xl bg-white object-contain p-0.5">
            <div class="min-w-0">
                <p class="truncate text-sm font-extrabold tracking-tight text-white"><?= e($appName) ?></p>
                <p class="truncate text-[11px] text-slate-400"><?= e($tagline) ?></p>
            </div>
            <button type="button" data-close-sidebar class="ml-auto rounded-lg p-2 text-slate-400 hover:bg-white/10 hover:text-white lg:hidden" aria-label="Close menu">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <!-- Nav -->
        <nav class="flex-1 overflow-y-auto px-3 pb-6">
            <p class="nav-group-label">Main</p>
            <a href="<?= e(url('dashboard')) ?>" class="nav-link <?= nav_active('/dashboard', $currentPath) ?>">
                <i class="fa-solid fa-gauge-high w-5 text-center"></i> Dashboard
            </a>

            <?php if (can('students.view') || can('students.applications.view') || can('managers.view') || can('instructors.view') || can('batches.view') || can('curriculum.view') || can('timetable.view')) { ?>
            <p class="nav-group-label">Training</p>
            <?php if (can('students.view')) { ?>
            <a href="<?= e(url('students')) ?>" class="nav-link <?= nav_active('/students', $currentPath) ?>">
                <i class="fa-solid fa-user-graduate w-5 text-center"></i> Students
            </a>
            <?php } ?>
            <?php if (can('students.applications.view')) { ?>
            <a href="<?= e(url('admin/applications')) ?>" class="nav-link <?= nav_active('/admin/applications', $currentPath) ?>">
                <i class="fa-solid fa-file-signature w-5 text-center"></i> Applications
                <?php
                $awaitingReview = (int) \App\Database::scalar('SELECT COUNT(*) FROM student_applications WHERE status IN ("pending", "under_review") AND deleted_at IS NULL');
                if ($awaitingReview > 0) { ?>
                <span class="ml-auto inline-flex items-center justify-center px-2 py-0.5 text-[10px] font-bold text-white bg-brand rounded-full"><?= $awaitingReview ?></span>
                <?php } ?>
            </a>
            <?php } ?>
            <?php if (can('managers.view')) { ?>
            <a href="<?= e(url('managers')) ?>" class="nav-link <?= nav_active('/managers', $currentPath) ?>">
                <i class="fa-solid fa-chalkboard-user w-5 text-center"></i> Managers
            </a>
            <?php } ?>
            <?php if (can('instructors.view')) { ?>
            <a href="<?= e(url('instructors')) ?>" class="nav-link <?= nav_active('/instructors', $currentPath) ?>">
                <i class="fa-solid fa-user-tie w-5 text-center"></i> Instructors
            </a>
            <?php } ?>
            <?php if (can('batches.view')) { ?>
            <a href="<?= e(url('batches')) ?>" class="nav-link <?= nav_active('/batches', $currentPath) ?>">
                <i class="fa-solid fa-layer-group w-5 text-center"></i> Batches
            </a>
            <?php } ?>
            <?php if (can('curriculum.view')) { ?>
            <a href="<?= e(url('curriculum')) ?>" class="nav-link <?= nav_active('/curriculum', $currentPath) ?>">
                <i class="fa-solid fa-book-open w-5 text-center"></i> Curriculum
            </a>
            <?php } ?>
            <?php if (can('timetable.view')) { ?>
            <a href="<?= e(url('timetable')) ?>" class="nav-link <?= nav_active('/timetable', $currentPath) ?>">
                <i class="fa-solid fa-calendar-days w-5 text-center"></i> Timetable
            </a>
            <?php } ?>
            <?php } ?>

            <?php if (can('attendance.view') || can('progress.view') || can('assessments.view') || can('comments.view')) { ?>
            <p class="nav-group-label">Monitoring</p>
            <?php if (can('attendance.view')) { ?>
            <a href="<?= e(url('attendance')) ?>" class="nav-link <?= nav_active('/attendance', $currentPath) ?>">
                <i class="fa-solid fa-clipboard-check w-5 text-center"></i> Attendance
            </a>
            <?php } ?>
            <?php if (can('progress.view')) { ?>
            <a href="<?= e(url('progress')) ?>" class="nav-link <?= nav_active('/progress', $currentPath) ?>">
                <i class="fa-solid fa-chart-line w-5 text-center"></i> Progress
            </a>
            <?php } ?>
            <?php if (can('assessments.view')) { ?>
            <a href="<?= e(url('assessments')) ?>" class="nav-link <?= nav_active('/assessments', $currentPath) ?>">
                <i class="fa-solid fa-file-pen w-5 text-center"></i> Assessments
            </a>
            <?php } ?>
            <?php if (can('comments.view')) { ?>
            <a href="<?= e(url('comments')) ?>" class="nav-link <?= nav_active('/comments', $currentPath) ?>">
                <i class="fa-solid fa-comments w-5 text-center"></i> Comments
            </a>
            <?php } ?>
            <?php } ?>

            <?php if (can('chat.view')) { ?>
            <p class="nav-group-label">Communication</p>
            <a href="<?= e(url('chat')) ?>" class="nav-link <?= nav_active('/chat', $currentPath) ?>">
                <i class="fa-solid fa-message w-5 text-center"></i> Messages
                <?php
                $chatUnread = \App\Models\Conversation::getTotalUnreadCount((int) ($user['id'] ?? 0));
                if ($chatUnread > 0) { ?>
                <span class="ml-auto inline-flex items-center justify-center px-2 py-0.5 text-[10px] font-bold text-white bg-brand rounded-full"><?= e((string)$chatUnread) ?></span>
                <?php } ?>
            </a>
            <?php } ?>

            <?php if (can('reports.view')) { ?>
            <p class="nav-group-label">Reporting</p>
            <a href="<?= e(url('reports')) ?>" class="nav-link <?= nav_active('/reports', $currentPath) ?>">
                <i class="fa-solid fa-chart-pie w-5 text-center"></i> Reports
            </a>
            <?php } ?>

            <?php if (is_admin() || can('users.view') || can('roles.view') || can('audit.view') || can('settings.view') || can('certificates.view') || can('backup.view')) { ?>
            <p class="nav-group-label">Administration</p>
            <?php if (can('users.view')) { ?>
            <a href="<?= e(url('users')) ?>" class="nav-link <?= nav_active('/users', $currentPath) ?>">
                <i class="fa-solid fa-users-gear w-5 text-center"></i> Users
            </a>
            <?php } ?>
            <?php if (can('roles.view')) { ?>
            <a href="<?= e(url('roles')) ?>" class="nav-link <?= nav_active('/roles', $currentPath) ?>">
                <i class="fa-solid fa-shield-halved w-5 text-center"></i> Roles & Permissions
            </a>
            <?php } ?>
            <?php if (can('certificates.view')) { ?>
            <a href="<?= e(url('certificates')) ?>" class="nav-link <?= nav_active('/certificates', $currentPath) ?>">
                <i class="fa-solid fa-award w-5 text-center"></i> Certificates
            </a>
            <?php } ?>
            <?php if (can('certificates.template.manage')) { ?>
            <a href="<?= e(url('certificates/template')) ?>" class="nav-link <?= nav_active('/certificates/template', $currentPath) ?>">
                <i class="fa-solid fa-image w-5 text-center"></i> Certificate Template
            </a>
            <?php } ?>
            <?php if (can('notifications.view')) { ?>
            <a href="<?= e(url('notifications')) ?>" class="nav-link <?= nav_active('/notifications', $currentPath) ?>">
                <i class="fa-solid fa-bell w-5 text-center"></i> Notifications
            </a>
            <?php } ?>
            <?php if (can('audit.view')) { ?>
            <a href="<?= e(url('audit-logs')) ?>" class="nav-link <?= nav_active('/audit-logs', $currentPath) ?>">
                <i class="fa-solid fa-clock-rotate-left w-5 text-center"></i> Audit Logs
            </a>
            <?php } ?>
            <?php if (can('backup.view')) { ?>
            <a href="<?= e(url('backups')) ?>" class="nav-link <?= nav_active('/backups', $currentPath) ?>">
                <i class="fa-solid fa-database w-5 text-center"></i> Backups
            </a>
            <?php } ?>
            <?php if (can('settings.view')) { ?>
            <a href="<?= e(url('settings')) ?>" class="nav-link <?= nav_active('/settings', $currentPath) ?>">
                <i class="fa-solid fa-gear w-5 text-center"></i> Settings
            </a>
            <?php } ?>
            <?php } ?>

            <p class="nav-group-label">Account</p>
            <a href="<?= e(url('profile')) ?>" class="nav-link <?= nav_active('/profile', $currentPath) ?>">
                <i class="fa-solid fa-user w-5 text-center"></i> My Profile
            </a>
            <a href="<?= e(url('change-password')) ?>" class="nav-link <?= nav_active('/change-password', $currentPath) ?>">
                <i class="fa-solid fa-key w-5 text-center"></i> Change Password
            </a>
        </nav>

        <!-- Sidebar footer user card -->
        <div class="shrink-0 border-t border-white/10 p-4">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-brand text-sm font-bold text-white">
                    <?= e(strtoupper(substr($user['name'] ?? 'U', 0, 2))) ?>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold text-white"><?= e($user['name'] ?? '') ?></p>
                    <p class="truncate text-xs capitalize text-slate-400"><?= e(primary_role()) ?></p>
                </div>
                <form method="POST" action="<?= e(url('logout')) ?>" data-confirm="logout">
                    <?= csrf_field() ?>
                    <button type="submit" class="rounded-lg p-2 text-slate-400 hover:bg-white/10 hover:text-white" title="Logout">
                        <i class="fa-solid fa-right-from-bracket"></i>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <!-- Mobile overlay -->
    <div id="sidebar-overlay" class="fixed inset-0 z-40 hidden bg-navy/50 backdrop-blur-sm lg:hidden"></div>

    <!-- ==================== MAIN ==================== -->
    <div class="flex min-h-screen w-full flex-col lg:pl-72">
        <!-- Topbar -->
        <header class="sticky top-0 z-30 flex h-16 items-center gap-3 border-b border-slate-200 bg-white/90 px-4 backdrop-blur sm:px-6">
            <button type="button" data-open-sidebar class="rounded-lg p-2 text-slate-500 hover:bg-slate-100 lg:hidden" aria-label="Open menu">
                <i class="fa-solid fa-bars"></i>
            </button>

            <div class="hidden items-center gap-2 text-sm text-slate-400 md:flex">
                <a href="<?= e(url('dashboard')) ?>" class="hover:text-brand">Home</a>
                <i class="fa-solid fa-chevron-right text-[10px]"></i>
                <span class="font-semibold text-navy"><?= e($pageTitle ?? '') ?></span>
            </div>

            <!-- Search -->
            <div class="relative ml-auto hidden w-64 sm:block">
                <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-sm text-slate-400"></i>
                <input type="search" id="global-search-input" placeholder="Search students, managers..." autocomplete="off"
                       class="w-full rounded-xl border border-slate-200 bg-slate-50 py-2 pl-10 pr-4 text-sm outline-none transition focus:border-brand focus:bg-white focus:ring-4 focus:ring-brand/10">
                <div id="global-search-results" class="absolute right-0 top-full mt-2 hidden w-96 overflow-hidden rounded-2xl bg-white shadow-card-hover ring-1 ring-slate-200"></div>
            </div>

            <!-- Theme toggle -->
            <button type="button" id="theme-toggle" class="rounded-lg p-2 text-slate-500 hover:bg-slate-100" title="Toggle theme">
                <i class="fa-solid fa-moon"></i>
            </button>

            <!-- Notifications -->
            <div class="relative">
                <button type="button" id="notif-toggle" class="relative rounded-lg p-2 text-slate-500 hover:bg-slate-100" title="Notifications">
                    <i class="fa-solid fa-bell"></i>
                    <?php if ($unreadCount > 0) { ?>
                    <span class="absolute -right-0.5 -top-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-red-500 px-1 text-[10px] font-bold text-white"><?= e((string)$unreadCount) ?></span>
                    <?php } ?>
                </button>
                <div id="notif-dropdown" class="absolute right-0 top-full mt-2 hidden w-80 overflow-hidden rounded-2xl bg-white shadow-card-hover ring-1 ring-slate-200">
                    <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
                        <p class="text-sm font-bold text-navy">Notifications</p>
                        <?php if ($unreadCount) { ?>
                        <form method="POST" action="<?= e(url('notifications/read-all')) ?>">
                            <?= csrf_field() ?>
                            <button type="submit" class="text-xs font-semibold text-brand hover:underline">Mark all read</button>
                        </form>
                        <?php } ?>
                    </div>
                    <div class="max-h-96 overflow-y-auto">
                        <?php if (!$notifications) { ?>
                        <p class="px-4 py-10 text-center text-sm text-slate-400">No notifications yet.</p>
                        <?php } ?>
                        <?php foreach ($notifications as $n) { ?>
                        <a href="<?= e($n['link'] ?: url('notifications')) ?>" class="flex gap-3 border-b border-slate-50 px-4 py-3 transition hover:bg-slate-50">
                            <span class="mt-1 h-2 w-2 shrink-0 rounded-full <?= $n['is_read'] ? 'bg-slate-200' : 'bg-brand' ?>"></span>
                            <span>
                                <span class="block text-sm font-semibold text-navy"><?= e($n['title']) ?></span>
                                <span class="block text-xs text-slate-500"><?= e($n['message']) ?></span>
                                <span class="mt-1 block text-[10px] text-slate-400"><?= e(time_ago($n['created_at'])) ?></span>
                            </span>
                        </a>
                        <?php } ?>
                    </div>
                    <a href="<?= e(url('notifications')) ?>" class="block border-t border-slate-100 px-4 py-2.5 text-center text-xs font-semibold text-brand hover:bg-slate-50">View all notifications</a>
                </div>
            </div>

            <!-- User dropdown -->
            <div class="relative">
                <button type="button" id="user-dropdown-btn" class="flex items-center gap-2 rounded-xl p-1.5 hover:bg-slate-100">
                    <div class="flex h-9 w-9 items-center justify-center rounded-full bg-brand text-sm font-bold text-white">
                        <?= e(strtoupper(substr($user['name'] ?? 'U', 0, 2))) ?>
                    </div>
                    <span class="hidden text-sm font-semibold text-navy md:block"><?= e($user['name'] ?? '') ?></span>
                    <i class="fa-solid fa-chevron-down hidden text-xs text-slate-400 md:block"></i>
                </button>
                <div id="user-dropdown" class="absolute right-0 top-full mt-2 hidden w-56 overflow-hidden rounded-2xl bg-white py-1 shadow-card-hover ring-1 ring-slate-200">
                    <div class="border-b border-slate-100 px-4 py-3">
                        <p class="text-sm font-bold text-navy"><?= e($user['name'] ?? '') ?></p>
                        <p class="truncate text-xs text-slate-400"><?= e($user['email'] ?? '') ?></p>
                    </div>
                    <a href="<?= e(url('profile')) ?>" class="flex items-center gap-2 px-4 py-2.5 text-sm text-slate-600 hover:bg-slate-50">
                        <i class="fa-solid fa-user w-4"></i> My Profile
                    </a>
                    <a href="<?= e(url('change-password')) ?>" class="flex items-center gap-2 px-4 py-2.5 text-sm text-slate-600 hover:bg-slate-50">
                        <i class="fa-solid fa-key w-4"></i> Change Password
                    </a>
                    <form method="POST" action="<?= e(url('logout')) ?>" data-confirm="logout">
                        <?= csrf_field() ?>
                        <button type="submit" class="flex w-full items-center gap-2 px-4 py-2.5 text-left text-sm text-red-600 hover:bg-red-50">
                            <i class="fa-solid fa-right-from-bracket w-4"></i> Logout
                        </button>
                    </form>
                </div>
            </div>
        </header>

        <!-- Main content -->
        <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8">
            <div id="pageSkeleton" role="status" aria-label="Loading page">
                <span class="skeleton" style="width:35%;height:2rem"></span>
                <div class="summary-stubs"><?php for ($i=0; $i<3; $i++) { ?><span class="skeleton"></span><?php } ?></div>
                <div class="row-stubs"><?php for ($i=0; $i<7; $i++) { ?><span class="skeleton"></span><?php } ?></div>
            </div>
            <?= $content ?>
        </main>

        <footer class="border-t border-slate-200 px-6 py-4 text-center text-xs text-slate-400">
            © <?= date('Y') ?> <?= e($appName) ?> — <?= e($tagline) ?>
        </footer>
    </div>
</div>

<?php $flashes = take_flashes(); if ($flashes) { ?>
<div id="flash-container" class="hidden">
    <?php foreach ($flashes as $f) { ?>
    <div data-flash="<?= e($f['type']) ?>" data-message="<?= e($f['message']) ?>"></div>
    <?php } ?>
</div>
<?php } ?>

<?php if (can('chat.view') && isset($_SESSION['user'])): ?>
<?php
$chatUnread = \App\Models\Conversation::getTotalUnreadCount((int) $_SESSION['user']['id']);
?>
<!-- Floating Chat Widget -->
<div id="chat-widget" class="fixed bottom-6 right-6 z-50" data-user-id="<?= (int) $_SESSION['user']['id'] ?>">
    <!-- Chat Toggle Button -->
    <button type="button" id="chat-widget-toggle"
            class="w-14 h-14 rounded-full bg-brand text-white shadow-xl flex items-center justify-center
                   hover:bg-brand-600 hover:scale-105 transition-all duration-200
                   focus:outline-none focus:ring-4 focus:ring-brand/30"
            aria-label="Messages" aria-expanded="false">
        <i class="fa-solid fa-comments text-xl"></i>
        <span id="chat-widget-badge"
              class="absolute -top-1 -right-1 w-5 h-5 min-w-[20px] flex items-center justify-center
                     bg-red-500 text-white text-[10px] font-bold rounded-full border-2 border-white <?= $chatUnread > 0 ? '' : 'hidden' ?>">
            <?= $chatUnread > 99 ? '99+' : $chatUnread ?>
        </span>
    </button>

    <!-- Chat Panel (Compact) -->
    <div id="chat-widget-panel"
         class="absolute bottom-16 right-0 w-96 lg:w-[420px] max-h-[500px] bg-white rounded-2xl shadow-2xl
                ring-1 ring-slate-200 overflow-hidden hidden flex flex-col
                transform transition-all duration-200 opacity-0 scale-95 origin-bottom-right">
        <!-- Panel Header -->
        <div class="flex items-center justify-between p-3 border-b border-slate-100 bg-slate-50 sticky top-0 z-10 rounded-t-2xl">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-brand/10 flex items-center justify-center">
                    <i class="fa-solid fa-comments text-brand text-lg"></i>
                </div>
                <div>
                    <h3 class="font-bold text-navy">Messages</h3>
                    <p id="chat-widget-unread-text" class="text-xs text-slate-500 hidden">No unread messages</p>
                </div>
            </div>
            <div class="flex items-center gap-1">
                <button type="button" id="chat-widget-minimize"
                        class="p-2 rounded-lg text-slate-400 hover:bg-slate-100 hover:text-navy transition"
                        aria-label="Minimize" title="Minimize">
                    <i class="fa-solid fa-chevron-down"></i>
                </button>
                <button type="button" id="chat-widget-close"
                        class="p-2 rounded-lg text-slate-400 hover:bg-slate-100 hover:text-navy transition"
                        aria-label="Close" title="Close">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        </div>

        <!-- Search -->
        <div class="p-3 border-b border-slate-100 bg-white">
            <div class="relative">
                <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input type="search" id="chat-widget-search" placeholder="Search conversations..."
                       class="w-full rounded-xl border border-slate-200 bg-slate-50 py-2 pl-10 pr-4 text-sm outline-none transition focus:border-brand focus:ring-2 focus:ring-brand/20 focus:bg-white">
            </div>
        </div>

        <!-- Conversation List -->
        <div id="chat-widget-conversations"
             class="flex-1 overflow-y-auto divide-y divide-slate-100 bg-white">
            <div class="p-4 text-center text-slate-500">
                <div class="flex items-center justify-center py-4">
                    <i class="fa-solid fa-spinner fa-spin text-brand text-2xl"></i>
                </div>
                <p class="text-sm">Loading conversations...</p>
            </div>
        </div>

        <!-- Panel Footer -->
        <div class="p-3 border-t border-slate-100 bg-slate-50 rounded-b-2xl">
            <a href="<?= e(url('chat')) ?>" class="btn btn-primary w-full justify-center" id="chat-widget-view-all">
                <i class="fa-solid fa-expand mr-2"></i> View All Messages
            </a>
        </div>
    </div>
</div>
<?php endif; ?>

<script>window.SIWESMS = Object.assign(window.SIWESMS || {}, { baseUrl: <?= json_encode(BASE_URL) ?>, csrfToken: <?= json_encode(csrf_token()) ?> });</script>
<script src="<?= e(BASE_URL) ?>/assets/vendor/sweetalert2/sweetalert2.min.js"></script>
<script src="<?= e(BASE_URL) ?>/assets/js/app.js"></script>
<script src="<?= e(BASE_URL) ?>/assets/js/chat.js"></script>
<script src="<?= e(BASE_URL) ?>/assets/js/chat-widget.js"></script>
</body>
</html>