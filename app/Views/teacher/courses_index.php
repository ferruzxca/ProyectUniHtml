<div class="dashboard">
    <aside class="sidebar">
        <?php require base_path('app/Views/components/dashboard_sidebar.php'); ?>
    </aside>
    <section class="dashboard-main">
        <div class="panel">
            <div class="split">
                <div>
                    <h1 class="section-title">Gestión de cursos</h1>
                    <p class="section-copy">Administra borradores, cursos publicados, videos, materiales y evaluación final.</p>
                </div>
                <a class="btn btn-primary" href="<?= path_url('profesor/cursos/nuevo') ?>">Nuevo curso</a>
            </div>

            <?php if (!$courses): ?>
                <div class="empty-state" style="margin-top:1rem;">Todavía no has creado cursos.</div>
            <?php else: ?>
                <div class="grid grid-2" style="margin-top:1rem;">
                    <?php foreach ($courses as $course): ?>
                        <article class="card">
                            <div class="split">
                                <div>
                                    <span class="pill"><?= e($course['category_name']) ?></span>
                                    <h3><?= e($course['title']) ?></h3>
                                    <p class="muted"><?= e($course['subtitle']) ?></p>
                                </div>
                                <span class="badge <?= $course['status'] === 'published' ? 'success' : ($course['status'] === 'archived' ? 'warning' : 'neutral') ?>">
                                    <?= e(course_status_label($course['status'])) ?>
                                </span>
                            </div>
                            <div class="meta-row" style="margin-top:1rem;">
                                <span>Alumnos: <?= (int) $course['total_students'] ?></span>
                                <span>Aprobados: <?= (int) $course['total_passed'] ?></span>
                            </div>
                            <a class="btn btn-primary" href="<?= path_url('profesor/cursos/' . $course['id'] . '/editar') ?>" style="margin-top:1rem;">Abrir editor</a>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>

