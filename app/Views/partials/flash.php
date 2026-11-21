<?php
$flashMessages = Flash::getAll();
if (!empty($flashMessages)):
    foreach ($flashMessages as $type => $message):
        $alertType = in_array($type, ['success', 'danger', 'warning', 'info'], true) ? $type : 'info';
        $iconName = $alertType === 'success' ? 'check' : 'alert';
?>
    <div class="alert alert-<?= e($alertType) ?> alert-dismissible fade show d-flex align-items-center gap-2" role="alert">
        <?= icon_svg($iconName, 18, 'flex-shrink-0') ?>
        <div><?= e($message) ?></div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close notification"></button>
    </div>
<?php
    endforeach;
endif;
?>

