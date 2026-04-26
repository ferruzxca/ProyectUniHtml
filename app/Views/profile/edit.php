<?php $profile = $profile ?? user(); ?>
<div class="dashboard">
    <aside class="sidebar">
        <?php require base_path('app/Views/components/dashboard_sidebar.php'); ?>
    </aside>
    <section class="dashboard-main">
        <div class="panel">
            <h1 class="section-title">Mi perfil</h1>
            <form class="form-grid cols-2" method="POST" action="<?= path_url('perfil') ?>" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <div class="field">
                    <label>Nombre</label>
                    <input name="first_name" value="<?= e(old('first_name', $profile['first_name'])) ?>" required>
                </div>
                <div class="field">
                    <label>Apellido</label>
                    <input name="last_name" value="<?= e(old('last_name', $profile['last_name'])) ?>" required>
                </div>
                <div class="field">
                    <label>Correo</label>
                    <input name="email" type="email" value="<?= e(old('email', $profile['email'])) ?>" required>
                </div>
                <div class="field">
                    <label>Teléfono</label>
                    <input name="phone" value="<?= e(old('phone', $profile['phone'])) ?>">
                </div>
                <div class="field" style="grid-column:1 / -1;">
                    <label>Biografía</label>
                    <textarea name="bio"><?= e(old('bio', $profile['bio'])) ?></textarea>
                </div>
                <div class="field">
                    <label>Avatar</label>
                    <input type="file" name="avatar" accept="image/png,image/jpeg,image/webp">
                </div>

                <?php if (($profile['role_slug'] ?? '') === 'student'): ?>
                    <div class="field"><label>Institución</label><input name="institution" value="<?= e(old('institution', $profile['institution'])) ?>"></div>
                    <div class="field"><label>Carrera</label><input name="career" value="<?= e(old('career', $profile['career'])) ?>"></div>
                    <div class="field"><label>Semestre</label><input name="semester" value="<?= e(old('semester', $profile['semester'])) ?>"></div>
                    <div class="field" style="grid-column:1 / -1;"><label>Intereses</label><textarea name="interests"><?= e(old('interests', $profile['interests'])) ?></textarea></div>
                <?php elseif (($profile['role_slug'] ?? '') === 'teacher'): ?>
                    <div class="field"><label>Título profesional</label><input name="professional_title" value="<?= e(old('professional_title', $profile['professional_title'])) ?>"></div>
                    <div class="field"><label>Años de experiencia</label><input name="experience_years" type="number" min="0" value="<?= e((string) old('experience_years', $profile['experience_years'])) ?>"></div>
                    <div class="field"><label>Especialidad</label><input name="expertise" value="<?= e(old('expertise', $profile['expertise'])) ?>"></div>
                    <div class="field"><label>Sitio web</label><input name="website" value="<?= e(old('website', $profile['website'])) ?>"></div>
                <?php elseif (($profile['role_slug'] ?? '') === 'admin'): ?>
                    <div class="field"><label>Departamento</label><input name="department" value="<?= e(old('department', $profile['department'])) ?>"></div>
                    <div class="field"><label>Nivel de acceso</label><input name="access_level" value="<?= e(old('access_level', $profile['access_level'])) ?>"></div>
                <?php endif; ?>

                <button class="btn btn-primary" type="submit" style="grid-column:1 / -1;">Guardar perfil</button>
            </form>
        </div>
    </section>
</div>

