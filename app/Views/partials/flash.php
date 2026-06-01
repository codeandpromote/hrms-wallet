<?php
$success = flash_get('success');
$error   = flash_get('error');
$info    = flash_get('info');
$formErrors = $_SESSION['_errors'] ?? [];
unset($_SESSION['_errors']);
$GLOBALS['__form_errors'] = $formErrors;
?>
<?php if ($success): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
<?php if ($error):   ?><div class="alert alert-error"><?= e($error)   ?></div><?php endif; ?>
<?php if ($info):    ?><div class="alert alert-info"><?= e($info)    ?></div><?php endif; ?>
<?php if (!empty($formErrors) && empty($success) && empty($error)): ?>
    <div class="alert alert-error">
        Please fix the errors below.
    </div>
<?php endif; ?>
<?php
// Make field-level error helper available to subsequent views
if (!function_exists('field_error')) {
    function field_error(string $name): ?string {
        $errs = $GLOBALS['__form_errors'] ?? [];
        return $errs[$name] ?? null;
    }
}
?>
