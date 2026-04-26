<div class="dashboard dashboard-admin">
    <aside class="sidebar">
        <?php require base_path('app/Views/components/dashboard_sidebar.php'); ?>
    </aside>
    <section class="dashboard-main dashboard-main-wide">
        <div class="panel admin-hero-panel">
            <div class="split admin-hero-split">
                <div>
                    <span class="eyebrow">Administración de identidades</span>
                    <h1 class="section-title">CRUD de usuarios con más espacio operativo</h1>
                    <p class="section-copy">Vista extendida y compacta para administrar cuentas, roles, estado y actividad sin que la tabla se rompa ni obligue a bajar por contenido inflado.</p>
                </div>
                <div class="hero-metrics admin-hero-metrics">
                    <div class="metric"><strong><?= (int) ($summary['total'] ?? 0) ?></strong><span>Total</span></div>
                    <div class="metric"><strong><?= (int) ($summary['active'] ?? 0) ?></strong><span>Activos</span></div>
                    <div class="metric"><strong><?= (int) ($summary['teachers'] ?? 0) ?></strong><span>Profesores</span></div>
                    <div class="metric"><strong><?= (int) ($summary['students'] ?? 0) ?></strong><span>Estudiantes</span></div>
                </div>
            </div>
        </div>

        <div class="panel" style="margin-top:1rem;">
            <form class="form-grid admin-filter-grid" method="GET" action="<?= path_url('admin/usuarios') ?>">
                <div class="field">
                    <label>Buscar</label>
                    <input name="search" value="<?= e($filters['search']) ?>" placeholder="Nombre o correo">
                </div>
                <div class="field">
                    <label>Rol</label>
                    <select name="role">
                        <option value="">Todos</option>
                        <?php foreach ($roles as $role): ?>
                            <option value="<?= e($role['slug']) ?>" <?= $filters['role'] === $role['slug'] ? 'selected' : '' ?>><?= e($role['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label>Estado</label>
                    <select name="status">
                        <option value="">Todos</option>
                        <option value="active" <?= $filters['status'] === 'active' ? 'selected' : '' ?>>Activo</option>
                        <option value="inactive" <?= $filters['status'] === 'inactive' ? 'selected' : '' ?>>Inactivo</option>
                    </select>
                </div>
                <button class="btn btn-primary" type="submit">Filtrar</button>
            </form>

            <div class="table-wrap table-wrap-xl" style="margin-top:1rem;">
                <table class="table-compact table-admin">
                    <thead>
                        <tr>
                            <th>Usuario</th>
                            <th>Rol actual</th>
                            <th>Estado</th>
                            <th>Cursos</th>
                            <th>Inscripciones</th>
                            <th>Último acceso</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$users): ?>
                            <tr>
                                <td colspan="7">
                                    <div class="empty-state">No hay usuarios que coincidan con los filtros actuales.</div>
                                </td>
                            </tr>
                        <?php endif; ?>
                        <?php foreach ($users as $userItem): ?>
                            <tr>
                                <td>
                                    <strong><?= e($userItem['first_name'] . ' ' . $userItem['last_name']) ?></strong>
                                    <div class="muted"><?= e($userItem['email']) ?></div>
                                </td>
                                <td>
                                    <form method="POST" action="<?= path_url('admin/usuarios/' . $userItem['id'] . '/rol') ?>" class="table-action-grid">
                                        <?= csrf_field() ?>
                                        <select name="role">
                                            <?php foreach ($roles as $role): ?>
                                                <option value="<?= e($role['slug']) ?>" <?= $userItem['role_slug'] === $role['slug'] ? 'selected' : '' ?>><?= e($role['name']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button class="btn btn-soft" type="submit">Guardar rol</button>
                                    </form>
                                </td>
                                <td>
                                    <span class="badge <?= $userItem['status'] === 'active' ? 'success' : 'warning' ?>">
                                        <?= e($userItem['status'] === 'active' ? 'Activo' : 'Inactivo') ?>
                                    </span>
                                </td>
                                <td><?= (int) $userItem['total_courses'] ?></td>
                                <td><?= (int) $userItem['total_enrollments'] ?></td>
                                <td><?= $userItem['last_login_at'] ? e(format_datetime($userItem['last_login_at'])) : 'Sin acceso' ?></td>
                                <td>
                                    <form method="POST" action="<?= path_url('admin/usuarios/' . $userItem['id'] . '/estado') ?>">
                                        <?= csrf_field() ?>
                                        <button class="btn <?= $userItem['status'] === 'active' ? 'btn-danger' : 'btn-primary' ?>" type="submit">
                                            <?= $userItem['status'] === 'active' ? 'Desactivar' : 'Activar' ?>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</div>
