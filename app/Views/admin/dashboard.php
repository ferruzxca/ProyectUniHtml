<?php
$stats = $overview['stats'];
$courseStatusMax = max(1, ...array_map(static fn (array $item): int => (int) $item['total'], $overview['course_status_breakdown'] ?: [['total' => 0]]));
$enrollmentMax = max(1, ...array_map(static fn (array $item): int => (int) $item['total'], $overview['enrollment_breakdown'] ?: [['total' => 0]]));
$categoryMax = max(1, ...array_map(static fn (array $item): int => (int) $item['total_students'], $overview['category_breakdown'] ?: [['total_students' => 0]]));
$growthMax = 1;
foreach (['users', 'courses', 'enrollments', 'certificates'] as $seriesKey) {
    foreach ($overview['growth'][$seriesKey] as $point) {
        $growthMax = max($growthMax, (int) $point['value']);
    }
}
?>
<div class="dashboard dashboard-admin">
    <aside class="sidebar">
        <?php require base_path('app/Views/components/dashboard_sidebar.php'); ?>
    </aside>
    <section class="dashboard-main dashboard-main-wide">
        <div class="panel admin-hero-panel">
            <div class="split admin-hero-split">
                <div>
                    <span class="eyebrow">Centro de comando</span>
                    <h1 class="section-title">Dashboard ejecutivo del super administrador</h1>
                    <p class="section-copy">Vista operativa con métricas, barras, estados de calidad y actividad reciente para dirigir usuarios, cursos, biblioteca institucional y despliegue móvil.</p>
                </div>
                <div class="hero-metrics admin-hero-metrics">
                    <div class="metric">
                        <strong><?= (int) ($stats['total_users'] ?? 0) ?></strong>
                        <span>Usuarios totales</span>
                    </div>
                    <div class="metric">
                        <strong><?= (int) ($stats['pass_rate'] ?? 0) ?>%</strong>
                        <span>Tasa de aprobación</span>
                    </div>
                    <div class="metric">
                        <strong><?= (int) ($stats['average_progress'] ?? 0) ?>%</strong>
                        <span>Avance promedio</span>
                    </div>
                    <div class="metric">
                        <strong><?= (int) ($stats['total_active_resources'] ?? 0) ?></strong>
                        <span>Recursos activos</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="stats-grid stats-grid-admin" style="margin-top:1rem;">
            <div class="stat-card"><div class="stat-icon">US</div><small>Usuarios</small><p class="stat-value"><?= (int) $stats['total_users'] ?></p><div class="muted"><?= (int) ($stats['active_users'] ?? 0) ?> activos</div></div>
            <div class="stat-card"><div class="stat-icon">ES</div><small>Estudiantes</small><p class="stat-value"><?= (int) $stats['total_students'] ?></p><div class="muted">Base académica</div></div>
            <div class="stat-card"><div class="stat-icon">PR</div><small>Profesores</small><p class="stat-value"><?= (int) $stats['total_teachers'] ?></p><div class="muted">Operando cursos</div></div>
            <div class="stat-card"><div class="stat-icon">CU</div><small>Cursos</small><p class="stat-value"><?= (int) $stats['total_courses'] ?></p><div class="muted"><?= (int) $stats['total_published_courses'] ?> publicados</div></div>
            <div class="stat-card"><div class="stat-icon">CF</div><small>Certificados</small><p class="stat-value"><?= (int) $stats['total_certificates'] ?></p><div class="muted"><?= (int) ($stats['completion_total'] ?? 0) ?> acreditaciones cerradas</div></div>
        </div>

        <div class="grid grid-2" style="margin-top:1rem;">
            <div class="panel">
                <div class="split">
                    <div>
                        <h2>Salud de cursos</h2>
                        <p class="muted">Distribución del portafolio por estado.</p>
                    </div>
                    <a class="btn btn-secondary" href="<?= path_url('admin/cursos') ?>">Ir a cursos</a>
                </div>
                <div class="metric-bars" style="margin-top:1rem;">
                    <?php foreach ($overview['course_status_breakdown'] as $item): ?>
                        <div class="metric-bar">
                            <div class="split">
                                <strong><?= e(course_status_label($item['status'])) ?></strong>
                                <span><?= (int) $item['total'] ?></span>
                            </div>
                            <div class="progress progress-lg" data-meter-fill>
                                <span style="width: <?= (int) round(((int) $item['total'] / $courseStatusMax) * 100) ?>%"></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="panel">
                <div class="split">
                    <div>
                        <h2>Resultado académico</h2>
                        <p class="muted">Estado agregado de inscripciones y acreditaciones.</p>
                    </div>
                    <span class="pill">Aprobados <?= (int) $stats['total_passed'] ?> / Reprobados <?= (int) $stats['total_failed'] ?></span>
                </div>
                <div class="metric-bars" style="margin-top:1rem;">
                    <?php foreach ($overview['enrollment_breakdown'] as $item): ?>
                        <div class="metric-bar">
                            <div class="split">
                                <strong><?= e(enrollment_status_label($item['status'])) ?></strong>
                                <span><?= (int) $item['total'] ?></span>
                            </div>
                            <div class="progress progress-lg" data-meter-fill>
                                <span style="width: <?= (int) round(((int) $item['total'] / $enrollmentMax) * 100) ?>%"></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="grid grid-2" style="margin-top:1rem;">
            <div class="panel">
                <div class="split">
                    <div>
                        <h2>Crecimiento del sistema</h2>
                        <p class="muted">Últimos 6 meses de operación.</p>
                    </div>
                    <span class="pill">Tendencia viva</span>
                </div>
                <div class="growth-grid" style="margin-top:1rem;">
                    <?php foreach ($overview['growth']['months'] as $index => $month): ?>
                        <div class="growth-col">
                            <div class="growth-bars">
                                <?php foreach (['users' => 'U', 'courses' => 'C', 'enrollments' => 'I', 'certificates' => 'F'] as $seriesKey => $label): ?>
                                    <?php $point = $overview['growth'][$seriesKey][$index] ?? ['value' => 0]; ?>
                                    <div class="growth-bar growth-bar-<?= e($seriesKey) ?>" title="<?= e($label . ': ' . $point['value']) ?>" style="height: <?= max(12, (int) round(($point['value'] / $growthMax) * 140)) ?>px;"></div>
                                <?php endforeach; ?>
                            </div>
                            <small><?= e($month['label']) ?></small>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="inline-actions legend-row">
                    <span class="legend-dot users">Usuarios</span>
                    <span class="legend-dot courses">Cursos</span>
                    <span class="legend-dot enrollments">Inscripciones</span>
                    <span class="legend-dot certificates">Certificados</span>
                </div>
            </div>

            <div class="panel">
                <div class="split">
                    <div>
                        <h2>Demanda por categoría</h2>
                        <p class="muted">Cursos y estudiantes moviéndose por vertical.</p>
                    </div>
                    <a class="btn btn-secondary" href="<?= path_url('admin/categorias') ?>">Categorías</a>
                </div>
                <div class="metric-bars" style="margin-top:1rem;">
                    <?php foreach ($overview['category_breakdown'] as $category): ?>
                        <div class="metric-bar">
                            <div class="split">
                                <strong><?= e($category['name']) ?></strong>
                                <span><?= (int) $category['total_students'] ?> alumnos</span>
                            </div>
                            <div class="progress progress-lg progress-tinted" data-meter-fill>
                                <span style="width: <?= (int) round(((int) $category['total_students'] / $categoryMax) * 100) ?>%; background: linear-gradient(90deg, <?= e($category['color']) ?>, var(--accent));"></span>
                            </div>
                            <div class="muted"><?= (int) $category['total_courses'] ?> cursos</div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="grid grid-2" style="margin-top:1rem;">
            <div class="panel">
                <div class="split">
                    <div>
                        <h2>Profesores más activos</h2>
                        <p class="muted">Carga, alcance y volumen de cursos.</p>
                    </div>
                    <a class="btn btn-secondary" href="<?= path_url('admin/usuarios') ?>">Ver usuarios</a>
                </div>
                <ul class="list-clean" style="margin-top:1rem;">
                    <?php foreach ($overview['teachers'] as $teacher): ?>
                        <li class="card">
                            <div class="split">
                                <div>
                                    <strong><?= e($teacher['teacher_name']) ?></strong>
                                    <div class="muted"><?= (int) $teacher['total_courses'] ?> cursos | <?= (int) $teacher['total_students'] ?> alumnos</div>
                                </div>
                                <span class="badge neutral">Activo</span>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <div class="panel">
                <div class="split">
                    <div>
                        <h2>Biblioteca institucional</h2>
                        <p class="muted">Activos listos para cursos nuevos.</p>
                    </div>
                    <a class="btn btn-secondary" href="<?= path_url('admin/recursos') ?>">Administrar</a>
                </div>
                <ul class="list-clean" style="margin-top:1rem;">
                    <?php foreach ($overview['recent_resources'] as $resource): ?>
                        <li class="card">
                            <div class="split">
                                <div>
                                    <strong><?= e($resource['title']) ?></strong>
                                    <div class="muted"><?= e(resource_type_label($resource['resource_type'])) ?></div>
                                </div>
                                <span class="badge success"><?= (int) $resource['is_active'] === 1 ? 'Disponible' : 'Inactivo' ?></span>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>

        <div class="panel" style="margin-top:1rem;">
            <div class="split">
                <div>
                    <h2>Control de calidad de cursos</h2>
                    <p class="muted">Revisión rápida de videos principales, examen y materiales.</p>
                </div>
                <a class="btn btn-primary" href="<?= path_url('admin/cursos') ?>">Entrar al CRUD global</a>
            </div>
            <div class="table-wrap table-wrap-xl" style="margin-top:1rem;">
                <table class="table-compact table-admin">
                    <thead>
                        <tr>
                            <th>Curso</th>
                            <th>Profesor</th>
                            <th>Estado</th>
                            <th>Videos listos</th>
                            <th>Preguntas</th>
                            <th>Materiales</th>
                            <th>Workspace</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($overview['quality_snapshot'] as $course): ?>
                            <tr>
                                <td><?= e($course['title']) ?></td>
                                <td><?= e($course['teacher_name']) ?></td>
                                <td><span class="badge <?= $course['status'] === 'published' ? 'success' : ($course['status'] === 'archived' ? 'warning' : 'neutral') ?>"><?= e(course_status_label($course['status'])) ?></span></td>
                                <td><?= (int) $course['main_videos_ready'] ?>/6</td>
                                <td><?= (int) $course['exam_questions'] ?>/10</td>
                                <td><?= (int) $course['total_materials'] ?></td>
                                <td><a class="btn btn-soft" href="<?= path_url('admin/cursos/' . $course['id'] . '/editar') ?>">Abrir</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="grid grid-2" style="margin-top:1rem;">
            <div class="panel">
                <h2>Actividad reciente</h2>
                <ul class="list-clean">
                    <?php foreach ($overview['recent_activity'] as $activity): ?>
                        <li class="card">
                            <strong><?= e($activity['description']) ?></strong>
                            <div class="muted"><?= e($activity['actor_name'] ?: 'Sistema') ?> | <?= format_datetime($activity['created_at']) ?></div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <div class="panel">
                <h2>Certificados recientes</h2>
                <ul class="list-clean">
                    <?php foreach ($overview['recent_certificates'] as $certificate): ?>
                        <li class="card">
                            <strong><?= e($certificate['student_name']) ?></strong>
                            <div class="muted"><?= e($certificate['course_title']) ?> | <?= e($certificate['folio']) ?></div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </section>
</div>
