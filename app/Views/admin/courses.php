<?php
$statusClass = static function (string $status): string {
    return match ($status) {
        'published' => 'success',
        'archived' => 'warning',
        default => 'neutral',
    };
};
?>
<div class="dashboard dashboard-admin">
    <aside class="sidebar">
        <?php require base_path('app/Views/components/dashboard_sidebar.php'); ?>
    </aside>
    <section class="dashboard-main dashboard-main-wide">
        <div class="panel admin-hero-panel">
            <div class="split admin-hero-split">
                <div>
                    <span class="eyebrow">Gestión global de contenidos</span>
                    <h1 class="section-title">CRUD total de cursos y asignación por profesor</h1>
                    <p class="section-copy">Crea cursos, reasigna responsables, entra a la edición integral de videos/materiales/examen y supervisa el estado operativo de toda la oferta.</p>
                </div>
                <div class="hero-metrics admin-hero-metrics">
                    <div class="metric">
                        <strong><?= (int) ($stats['total'] ?? 0) ?></strong>
                        <span>Total visibles</span>
                    </div>
                    <div class="metric">
                        <strong><?= (int) ($stats['published'] ?? 0) ?></strong>
                        <span>Publicados</span>
                    </div>
                    <div class="metric">
                        <strong><?= (int) ($stats['draft'] ?? 0) ?></strong>
                        <span>Borrador</span>
                    </div>
                    <div class="metric">
                        <strong><?= (int) ($stats['archived'] ?? 0) ?></strong>
                        <span>Archivados</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-2 admin-grid-top" style="margin-top:1rem;">
            <div class="panel">
                <div class="split">
                    <div>
                        <h2>Crear curso global</h2>
                        <p class="muted">El super administrador puede crear cursos completos desde el inicio, con portada, 6 videos principales y examen final.</p>
                    </div>
                    <span class="pill">Alta rápida</span>
                </div>
                <?php
                $formAction = path_url('admin/cursos');
                $teacherOptions = $teachers;
                $submitDraftLabel = 'Crear curso';
                $submitPublishLabel = 'Crear y publicar';
                require base_path('app/Views/components/course_creation_form.php');
                ?>
            </div>

            <div class="panel">
                <h2>Biblioteca para cursos nuevos</h2>
                <p class="section-copy">Estos recursos institucionales están activos y sirven como base para nuevas guías, evaluaciones, certificados y paquetes iniciales.</p>
                <?php if (!$institutionalResources): ?>
                    <div class="empty-state">Aún no hay recursos cargados en la biblioteca institucional.</div>
                <?php else: ?>
                    <div class="list-clean">
                        <?php foreach ($institutionalResources as $resource): ?>
                            <div class="card resource-card">
                                <div class="split">
                                    <strong><?= e($resource['title']) ?></strong>
                                    <span class="badge neutral"><?= e(resource_type_label($resource['resource_type'])) ?></span>
                                </div>
                                <p class="muted"><?= e($resource['description']) ?></p>
                                <div class="inline-actions">
                                    <?php if ($resource['source_type'] === 'upload' && $resource['file_path']): ?>
                                        <a class="btn btn-soft" href="<?= file_url($resource['file_path']) ?>" target="_blank" rel="noopener">Abrir recurso</a>
                                    <?php elseif ($resource['external_url']): ?>
                                        <a class="btn btn-soft" href="<?= e($resource['external_url']) ?>" target="_blank" rel="noopener">Abrir referencia</a>
                                    <?php endif; ?>
                                    <a class="btn btn-secondary" href="<?= path_url('admin/recursos') ?>">Administrar biblioteca</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="panel" style="margin-top:1rem;">
            <div class="split">
                <div>
                    <h2>Todos los cursos de todos los profesores</h2>
                    <p class="muted">Filtra, revisa desempeño, entra al workspace completo y elimina cursos si es necesario.</p>
                </div>
                <span class="pill">Panel ampliado</span>
            </div>

            <form class="form-grid admin-filter-grid" method="GET" action="<?= path_url('admin/cursos') ?>" style="margin-top:1rem;">
                <div class="field">
                    <label>Buscar</label>
                    <input name="search" value="<?= e($filters['search']) ?>" placeholder="Título, subtítulo o profesor">
                </div>
                <div class="field">
                    <label>Estado</label>
                    <select name="status">
                        <option value="">Todos</option>
                        <option value="published" <?= $filters['status'] === 'published' ? 'selected' : '' ?>>Publicado</option>
                        <option value="draft" <?= $filters['status'] === 'draft' ? 'selected' : '' ?>>Borrador</option>
                        <option value="archived" <?= $filters['status'] === 'archived' ? 'selected' : '' ?>>Archivado</option>
                    </select>
                </div>
                <div class="field">
                    <label>Profesor</label>
                    <select name="teacher_id">
                        <option value="">Todos</option>
                        <?php foreach ($teachers as $teacher): ?>
                            <option value="<?= (int) $teacher['id'] ?>" <?= $filters['teacher_id'] == $teacher['id'] ? 'selected' : '' ?>>
                                <?= e($teacher['full_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label>Categoría</label>
                    <select name="category_id">
                        <option value="">Todas</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= (int) $category['id'] ?>" <?= $filters['category_id'] == $category['id'] ? 'selected' : '' ?>><?= e($category['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button class="btn btn-primary" type="submit">Filtrar cursos</button>
            </form>

            <div class="table-wrap table-wrap-xl" style="margin-top:1rem;">
                <table class="table-compact table-admin">
                    <thead>
                        <tr>
                            <th>Curso</th>
                            <th>Profesor</th>
                            <th>Estado</th>
                            <th>Videos</th>
                            <th>Materiales</th>
                            <th>Alumnos</th>
                            <th>Aprobados</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$courses): ?>
                            <tr>
                                <td colspan="8">
                                    <div class="empty-state">No hay cursos que coincidan con los filtros aplicados.</div>
                                </td>
                            </tr>
                        <?php endif; ?>
                        <?php foreach ($courses as $course): ?>
                            <tr>
                                <td>
                                    <div class="table-media">
                                        <div class="table-media-cover">
                                            <img src="<?= course_cover_url($course) ?>" alt="<?= e($course['title']) ?>">
                                        </div>
                                        <div>
                                            <strong><?= e($course['title']) ?></strong>
                                            <div class="muted"><?= e($course['subtitle']) ?></div>
                                            <div class="muted"><?= e($course['category_name']) ?> | <?= e($course['estimated_duration']) ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td><?= e($course['teacher_name']) ?></td>
                                <td><span class="badge <?= $statusClass($course['status']) ?>"><?= e(course_status_label($course['status'])) ?></span></td>
                                <td><?= (int) $course['total_main_videos'] ?>/6</td>
                                <td><?= (int) $course['total_materials'] ?></td>
                                <td><?= (int) $course['total_students'] ?></td>
                                <td><?= (int) $course['total_passed'] ?></td>
                                <td>
                                    <div class="stack">
                                        <a class="btn btn-soft" href="<?= path_url('admin/cursos/' . $course['id'] . '/editar') ?>">Workspace</a>
                                        <form method="POST" action="<?= path_url('admin/cursos/' . $course['id'] . '/eliminar') ?>" onsubmit="return confirm('Se eliminará el curso y sus recursos asociados.');">
                                            <?= csrf_field() ?>
                                            <button class="btn btn-danger" type="submit">Eliminar</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</div>
