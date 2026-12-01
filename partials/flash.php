<?php
declare(strict_types=1);
foreach (consume_flashes() as $flash):
    $allowedTypes = ['success', 'danger', 'warning', 'info'];
    $alertType = in_array($flash['type'], $allowedTypes, true) ? $flash['type'] : 'info';
?>
    <div class="alert alert-<?= e($alertType) ?> alert-dismissible fade show shadow-sm" role="alert">
        <?= e($flash['message']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
    </div>
<?php endforeach; ?>
