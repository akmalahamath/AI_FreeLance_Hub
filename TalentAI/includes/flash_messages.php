<?php
/**
 * Flash Message Renderer
 */
$flashes = consume_flashes();
if (!empty($flashes)): ?>
<div class="flash-container" role="status" aria-live="polite">
    <?php foreach ($flashes as $flash):
        $type = in_array($flash['type'], ['success', 'error', 'warning', 'info'], true) ? $flash['type'] : 'info';
    ?>
        <div class="alert alert-<?= e($type) ?>">
            <span class="alert-text"><?= e($flash['message']) ?></span>
            <button type="button" class="alert-close" aria-label="Dismiss notification">&times;</button>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>
