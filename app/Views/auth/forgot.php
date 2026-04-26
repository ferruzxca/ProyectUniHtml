<div class="panel">
    <h1 class="section-title">Recuperar contraseña</h1>
    <p class="section-copy">Generaremos un enlace seguro para que puedas restablecer tu acceso.</p>
    <form class="form-grid" method="POST" action="<?= path_url('recuperar') ?>">
        <?= csrf_field() ?>
        <div class="field">
            <label for="email">Correo de tu cuenta</label>
            <input id="email" name="email" type="email" value="<?= e(old('email')) ?>" required>
        </div>
        <button class="btn btn-primary" type="submit">Enviar enlace</button>
    </form>
</div>

