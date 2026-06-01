<?php
/** @var string $title */
/** @var string $active */
/** @var callable $content */
use App\Core\Auth;
use App\Models\WithdrawalRequest;

$appName = env('APP_NAME', 'Wallet');
$isAdmin = Auth::isAdmin();
$me = Auth::user() ?? [];
$activeKey = $active ?? '';

try {
    $pendingWithdrawals = $isAdmin ? WithdrawalRequest::pendingCount() : 0;
} catch (\Throwable $e) {
    $pendingWithdrawals = 0;
}

$adminLinks = [
    ['key' => 'dashboard',    'href' => 'admin',              'label' => 'Dashboard',    'icon' => 'home'],
    ['key' => 'users',        'href' => 'admin/users',        'label' => 'Users',        'icon' => 'users'],
    ['key' => 'withdrawals',  'href' => 'admin/withdrawals',  'label' => 'Withdrawals',  'icon' => 'arrow-down', 'badge' => $pendingWithdrawals],
    ['key' => 'transactions', 'href' => 'admin/transactions', 'label' => 'Transactions', 'icon' => 'list'],
    ['key' => 'reports',      'href' => 'admin/reports',      'label' => 'Reports',      'icon' => 'chart'],
];
$userLinks = [
    ['key' => 'dashboard',   'href' => 'app',             'label' => 'Dashboard',   'icon' => 'home'],
    ['key' => 'wallets',     'href' => 'app/wallets',     'label' => 'Wallets',     'icon' => 'wallet'],
    ['key' => 'withdrawals', 'href' => 'app/withdrawals', 'label' => 'Withdrawals', 'icon' => 'arrow-down'],
    ['key' => 'reports',     'href' => 'app/reports',     'label' => 'Reports',     'icon' => 'chart'],
    ['key' => 'profile',     'href' => 'app/profile',     'label' => 'Profile',     'icon' => 'user'],
];
$links = $isAdmin ? $adminLinks : $userLinks;

$icon = function (string $name): string {
    $icons = [
        'home'   => '<path d="M3 12L12 4l9 8"/><path d="M5 10v10h14V10"/>',
        'users'  => '<path d="M16 11a4 4 0 1 0-8 0 4 4 0 0 0 8 0Z"/><path d="M2 21a8 8 0 0 1 16 0"/><path d="M22 21a6 6 0 0 0-8-5.65"/>',
        'list'   => '<path d="M8 6h13"/><path d="M8 12h13"/><path d="M8 18h13"/><circle cx="3" cy="6" r="1"/><circle cx="3" cy="12" r="1"/><circle cx="3" cy="18" r="1"/>',
        'wallet' => '<path d="M3 7V6a2 2 0 0 1 2-2h13v4"/><path d="M3 7h17a1 1 0 0 1 1 1v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7Z"/><circle cx="16" cy="13" r="1.5"/>',
        'user'   => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'arrow-down' => '<path d="M12 5v14"/><path d="m19 12-7 7-7-7"/>',
        'chart'  => '<path d="M3 3v18h18"/><path d="M7 16l4-4 3 3 5-5"/>',
    ];
    return '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">'
         . ($icons[$name] ?? '') . '</svg>';
};
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? '') ?> · <?= e($appName) ?></title>
<script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="<?= asset('css/app.css') ?>" rel="stylesheet">
</head>
<body class="min-h-screen">
<div class="flex min-h-screen" x-data="{ sidebarOpen: false }">

    <!-- Sidebar -->
    <aside class="hidden lg:flex w-64 shrink-0 flex-col border-r" style="background: var(--c-bg-soft); border-color: var(--c-border)">
        <div class="px-5 py-5 flex items-center gap-2">
            <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-blue-500 to-cyan-400 flex items-center justify-center text-white font-bold">W</div>
            <div>
                <div class="text-base font-semibold"><?= e($appName) ?></div>
                <div class="text-[11px]" style="color: var(--c-text-dim)"><?= $isAdmin ? 'Admin console' : 'User portal' ?></div>
            </div>
        </div>
        <nav class="px-3 mt-2 space-y-1 flex-1">
            <?php foreach ($links as $l): ?>
                <a href="<?= url($l['href']) ?>" class="sidebar-link <?= $l['key'] === $activeKey ? 'active' : '' ?>">
                    <?= $icon($l['icon']) ?>
                    <span class="flex-1"><?= e($l['label']) ?></span>
                    <?php if (!empty($l['badge'])): ?>
                        <span class="text-[10px] font-bold px-1.5 py-0.5 rounded-full" style="background: var(--c-danger); color: #fff"><?= (int) $l['badge'] ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="px-3 pb-4 mt-4 pt-4 border-t" style="border-color: var(--c-border)">
            <div class="px-2 py-2 flex items-center gap-3">
                <?php if (!empty($me['avatar_path'])): ?>
                    <img src="<?= e(url($me['avatar_path'])) ?>" class="w-9 h-9 rounded-full object-cover" alt="">
                <?php else: ?>
                    <div class="w-9 h-9 rounded-full flex items-center justify-center text-sm font-semibold" style="background: var(--c-surface-2); color: var(--c-text)">
                        <?= e(strtoupper(substr($me['name'] ?? '?', 0, 1))) ?>
                    </div>
                <?php endif; ?>
                <div class="min-w-0">
                    <div class="text-sm font-medium truncate"><?= e($me['name'] ?? '') ?></div>
                    <div class="text-[11px] truncate" style="color: var(--c-text-dim)"><?= e($me['email'] ?? '') ?></div>
                </div>
            </div>
            <form method="post" action="<?= url('logout') ?>" class="mt-2">
                <?= csrf_field() ?>
                <button class="btn btn-ghost w-full justify-center">Sign out</button>
            </form>
        </div>
    </aside>

    <!-- Mobile drawer -->
    <div x-show="sidebarOpen" x-cloak class="lg:hidden fixed inset-0 z-40 flex" @click.self="sidebarOpen = false" style="background: rgba(7,12,20,.6); backdrop-filter: blur(4px)">
        <aside class="w-64 flex flex-col" style="background: var(--c-bg-soft)">
            <div class="px-5 py-5 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-blue-500 to-cyan-400 flex items-center justify-center text-white font-bold">W</div>
                    <div class="text-base font-semibold"><?= e($appName) ?></div>
                </div>
                <button @click="sidebarOpen = false" class="btn-ghost p-1">&times;</button>
            </div>
            <nav class="px-3 space-y-1 flex-1">
                <?php foreach ($links as $l): ?>
                    <a href="<?= url($l['href']) ?>" class="sidebar-link <?= $l['key'] === $activeKey ? 'active' : '' ?>">
                        <?= $icon($l['icon']) ?><span class="flex-1"><?= e($l['label']) ?></span>
                        <?php if (!empty($l['badge'])): ?>
                            <span class="text-[10px] font-bold px-1.5 py-0.5 rounded-full" style="background: var(--c-danger); color: #fff"><?= (int) $l['badge'] ?></span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </nav>
        </aside>
    </div>

    <!-- Main -->
    <main class="flex-1 min-w-0 flex flex-col">
        <header class="h-16 flex items-center justify-between px-5 lg:px-8 border-b" style="border-color: var(--c-border); background: rgba(15,22,32,0.7); backdrop-filter: blur(8px)">
            <button @click="sidebarOpen = true" class="lg:hidden btn-ghost p-2">☰</button>
            <h1 class="text-lg font-semibold"><?= e($title ?? '') ?></h1>
            <div class="flex items-center gap-3">
                <span class="badge <?= $isAdmin ? 'badge-admin' : 'badge-user' ?>"><?= $isAdmin ? 'Admin' : 'User' ?></span>
            </div>
        </header>
        <div class="p-5 lg:p-8 flex-1 scrollarea">
            <?php partial('partials.flash'); ?>
            <?php $content(); ?>
        </div>
    </main>
</div>
</body>
</html>
