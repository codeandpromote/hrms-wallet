<?php
/** @var string $title */
/** @var callable $content */
$appName = env('APP_NAME', 'Wallet');
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'Sign in') ?> · <?= e($appName) ?></title>
<link href="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4" rel="preload" as="script">
<script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="<?= asset('css/app.css') ?>" rel="stylesheet">
</head>
<body class="min-h-screen flex items-center justify-center p-4">
<div class="w-full max-w-md">
    <div class="flex items-center justify-center gap-2 mb-8">
        <div class="w-9 h-9 rounded-lg bg-gradient-to-br from-blue-500 to-cyan-400 flex items-center justify-center text-white font-bold">W</div>
        <div class="text-xl font-semibold tracking-tight"><?= e($appName) ?></div>
    </div>
    <?php partial('partials.flash'); ?>
    <div class="card p-7">
        <?php $content(); ?>
    </div>
    <p class="text-center text-xs mt-6" style="color: var(--c-text-dim)">
        &copy; <?= date('Y') ?> <?= e($appName) ?>
    </p>
</div>
</body>
</html>
