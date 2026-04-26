<div class="panel">
    <h1 class="section-title">Restablecer contraseña</h1>
    <p class="section-copy">Define una contraseña nueva y segura para tu cuenta.</p>
    <form class="form-grid" method="POST" action="<?= path_url('resetear/' . $token) ?>">
        <?= csrf_field() ?>
        <div class="field">
            <label for="password">Nueva contraseña</label>
            <input id="password" name="password" type="password" required>
        </div>
        <div class="field">
            <label for="password_confirmation">Confirmar contraseña</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required>
        </div>
        <button class="btn btn-primary" type="submit">Guardar nueva contraseña</button>
    </form>
</div>

