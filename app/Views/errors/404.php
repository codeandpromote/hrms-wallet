<?php $title = 'Not found'; ?>
<!doctype html><html><head><meta charset="utf-8"><title>404</title>
<link href="<?= asset('css/app.css') ?>" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head><body class="min-h-screen flex items-center justify-center p-6">
<div class="text-center">
    <div class="text-6xl font-bold mb-2">404</div>
    <div class="mb-6" style="color: var(--c-text-soft)">We couldn't find that page.</div>
    <a href="<?= url('') ?>" class="btn btn-primary">Go home</a>
</div></body></html>
