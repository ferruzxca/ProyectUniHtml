<div class="panel">
    <h1 class="section-title">Iniciar sesión</h1>
    <p class="section-copy">Accede como estudiante, profesor o super administrador.</p>
    <form class="form-grid" method="POST" action="<?= path_url('login') ?>">
        <?= csrf_field() ?>
        <div class="field">
            <label for="email">Correo electrónico</label>
            <input id="email" name="email" type="email" value="<?= e(old('email')) ?>" required>
        </div>
        <div class="field">
            <label for="password">Contraseña</label>
            <input id="password" name="password" type="password" required>
        </div>
        <button class="btn btn-primary" type="submit">Entrar al sistema</button>
    </form>
    <div class="toolbar" style="margin-top:1rem;">
        <a href="<?= path_url('recuperar') ?>">¿Olvidaste tu contraseña?</a>
        <a href="<?= path_url('registro') ?>">Crear cuenta de estudiante</a>
    </div>
</div>

