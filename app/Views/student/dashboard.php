<?php $stats = $overview['stats']; $courses = $overview['courses']; ?>
<div class="dashboard">
    <aside class="sidebar">
        <?php require base_path('app/Views/components/dashboard_sidebar.php'); ?>
    </aside>
    <section class="dashboard-main">
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">CE</div>
                <small>Cursos inscritos</small>
                <p class="stat-value"><?= (int) ($stats['enrolled_courses'] ?? 0) ?></p>
            </div>
            <div class="stat-card">
                <div class="stat-icon">PR</div>
                <small>En progreso</small>
                <p class="stat-value"><?= (int) ($stats['in_progress_courses'] ?? 0) ?></p>
            </div>
            <div class="stat-card">
                <div class="stat-icon">AP</div>
                <small>Aprobados</small>
                <p class="stat-value"><?= (int) ($stats['passed_courses'] ?? 0) ?></p>
            </div>
            <div class="stat-card">
                <div class="stat-icon">AV</div>
                <small>Avance promedio</small>
                <p class="stat-value"><?= (int) ($stats['average_progress'] ?? 0) ?>%</p>
            </div>
        </div>

        <div class="grid grid-2">
            <div class="panel">
                <div class="split">
                    <h2>Continuar formación</h2>
                    <a class="btn btn-soft" href="<?= path_url('mis-cursos') ?>">Ver todos</a>
                </div>
                <?php if (!$courses): ?>
                    <div class="empty-state">Aún no tienes cursos inscritos.</div>
                <?php else: ?>
                    <ul class="list-clean">
                        <?php foreach (array_slice($courses, 0, 4) as $course): ?>
                            <li class="card">
                                <div class="split">
                                    <div>
                                        <strong><?= e($course['title']) ?></strong>
                                        <div class="muted"><?= e($course['teacher_name']) ?></div>
                                    </div>
                                    <a class="btn btn-primary" href="<?= path_url('cursos/' . $course['slug'] . '/aprender') ?>">Abrir</a>
                                </div>
                                <div class="progress" style="margin-top:0.8rem;">
                                    <span style="width: <?= (int) $course['progress_percent'] ?>%"></span>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>

            <div class="panel">
                <h2>Actividad reciente</h2>
                <?php if (!$overview['activity']): ?>
                    <div class="empty-state">Todavía no hay actividad registrada.</div>
                <?php else: ?>
                    <ul class="list-clean">
                        <?php foreach ($overview['activity'] as $activity): ?>
                            <li class="card">
                                <strong><?= e($activity['description']) ?></strong>
                                <div class="muted"><?= format_datetime($activity['created_at']) ?></div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </section>
</div>

