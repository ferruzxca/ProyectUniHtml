<?php $stats = $overview['stats']; ?>
<div class="dashboard">
    <aside class="sidebar">
        <?php require base_path('app/Views/components/dashboard_sidebar.php'); ?>
    </aside>
    <section class="dashboard-main">
        <div class="stats-grid">
            <div class="stat-card"><div class="stat-icon">CU</div><small>Cursos creados</small><p class="stat-value"><?= (int) ($stats['total_courses'] ?? 0) ?></p></div>
            <div class="stat-card"><div class="stat-icon">PB</div><small>Publicados</small><p class="stat-value"><?= (int) ($stats['published_courses'] ?? 0) ?></p></div>
            <div class="stat-card"><div class="stat-icon">AL</div><small>Alumnos inscritos</small><p class="stat-value"><?= (int) ($stats['total_students'] ?? 0) ?></p></div>
            <div class="stat-card"><div class="stat-icon">AV</div><small>Avance promedio</small><p class="stat-value"><?= (int) ($stats['average_progress'] ?? 0) ?>%</p></div>
            <div class="stat-card"><div class="stat-icon">EX</div><small>Exámenes creados</small><p class="stat-value"><?= (int) ($stats['exams_created'] ?? 0) ?></p></div>
        </div>

        <div class="grid grid-2">
            <div class="panel">
                <div class="split">
                    <h2>Mis cursos</h2>
                    <a class="btn btn-primary" href="<?= path_url('profesor/cursos/nuevo') ?>">Crear curso</a>
                </div>
                <div class="table-wrap" style="margin-top:1rem;">
                    <table>
                        <thead>
                            <tr>
                                <th>Curso</th>
                                <th>Estado</th>
                                <th>Alumnos</th>
                                <th>Avance promedio</th>
                                <th>Aprobados</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($overview['courses'] as $course): ?>
                                <tr>
                                    <td><?= e($course['title']) ?></td>
                                    <td><?= e(course_status_label($course['status'])) ?></td>
                                    <td><?= (int) $course['total_students'] ?></td>
                                    <td>
                                        <div class="progress-cell">
                                            <strong><?= (int) $course['average_progress'] ?>%</strong>
                                            <div class="progress progress-tinted">
                                                <span style="width: <?= (int) $course['average_progress'] ?>%"></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?= (int) $course['total_passed'] ?></td>
                                    <td><a class="btn btn-soft" href="<?= path_url('profesor/cursos/' . $course['id'] . '/editar') ?>">Gestionar</a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="panel">
                <h2>Actividad reciente</h2>
                <ul class="list-clean">
                    <?php foreach ($overview['activity'] as $activity): ?>
                        <li class="card">
                            <strong><?= e($activity['description']) ?></strong>
                            <div class="muted"><?= format_datetime($activity['created_at']) ?></div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>

        <div class="panel" style="margin-top:1rem;">
            <div class="split">
                <div>
                    <h2>Progreso por curso</h2>
                    <p class="section-copy">Vista rápida del avance promedio de tus alumnos por cada curso activo.</p>
                </div>
                <span class="badge neutral"><?= count($overview['top_courses']) ?> cursos</span>
            </div>
            <?php if (!$overview['top_courses']): ?>
                <div class="empty-state" style="margin-top:1rem;">Todavía no hay inscripciones suficientes para calcular progreso.</div>
            <?php else: ?>
                <div class="metric-bars" style="margin-top:1rem;">
                    <?php foreach ($overview['top_courses'] as $course): ?>
                        <div class="metric-bar">
                            <div class="split">
                                <div>
                                    <strong><?= e($course['title']) ?></strong>
                                    <div class="muted"><?= (int) $course['total_students'] ?> alumnos inscritos</div>
                                </div>
                                <strong><?= (int) round((float) $course['average_progress']) ?>%</strong>
                            </div>
                            <div class="progress progress-lg progress-tinted" data-meter-fill>
                                <span style="width: <?= (int) round((float) $course['average_progress']) ?>%"></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>
