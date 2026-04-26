<?php
$alert = flash('alert');
$errors = flash('errors', []);
?>
<?php if ($alert): ?>
    <div class="alert <?= e($alert['type']) ?>">
        <span><?= e($alert['message']) ?></span>
        <button type="button" class="btn btn-secondary" data-dismiss-alert>Cerrar</button>
    </div>
<?php endif; ?>

<?php if ($errors): ?>
    <div class="alert error">
        <div>
            <strong>Hay campos que requieren revisión.</strong>
            <ul class="list-clean" style="margin-top:0.5rem;">
                <?php foreach ($errors as $fieldErrors): ?>
                    <?php foreach ((array) $fieldErrors as $message): ?>
                        <li><?= e($message) ?></li>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            </ul>
        </div>
        <button type="button" class="btn btn-secondary" data-dismiss-alert>Cerrar</button>
    </div>
<?php endif; ?>

<?php if ($debugResetUrl = flash('debug_reset_url')): ?>
    <div class="alert info">
        <div>
            <strong>Modo debug:</strong> enlace de recuperación generado.
            <div><a href="<?= e($debugResetUrl) ?>"><?= e($debugResetUrl) ?></a></div>
        </div>
        <button type="button" class="btn btn-secondary" data-dismiss-alert>Cerrar</button>
    </div>
<?php endif; ?>

