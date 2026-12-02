<?php
/**
 * NexAI Reusable Flash Alerts Partial (for Dashboard Content Panes)
 */
$flashes = get_flash_messages();
if (!empty($flashes)): ?>
    <div class="flash-stack">
        <?php foreach ($flashes as $flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>" role="alert">
                <span><?= e($flash['message']) ?></span>
                <button type="button" class="alert-close" aria-label="Dismiss">&times;</button>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
