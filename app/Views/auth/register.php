<div class="panel">
    <h1 class="section-title">Registro de estudiante</h1>
    <p class="section-copy">Crea tu cuenta y accede al catálogo, progreso, examen final y certificados.</p>
    <form class="form-grid cols-2" method="POST" action="<?= path_url('registro') ?>">
        <?= csrf_field() ?>
        <div class="field">
            <label for="first_name">Nombre</label>
            <input id="first_name" name="first_name" value="<?= e(old('first_name')) ?>" required>
        </div>
        <div class="field">
            <label for="last_name">Apellido</label>
            <input id="last_name" name="last_name" value="<?= e(old('last_name')) ?>" required>
        </div>
        <div class="field" style="grid-column:1 / -1;">
            <label for="email">Correo</label>
            <input id="email" name="email" type="email" value="<?= e(old('email')) ?>" required>
        </div>
        <div class="field">
            <label for="password">Contraseña</label>
            <input id="password" name="password" type="password" required>
        </div>
        <div class="field">
            <label for="password_confirmation">Confirmación</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required>
        </div>
        <button class="btn btn-primary" type="submit" style="grid-column:1 / -1;">Crear cuenta</button>
    </form>
</div>

