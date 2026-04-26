<section class="hero" style="padding-top:1rem;">
    <div class="hero-grid">
        <div>
            <span class="eyebrow"><?= e($course['category_name']) ?></span>
            <h1><?= e($course['title']) ?></h1>
            <p class="lead"><?= e($course['subtitle']) ?></p>
            <div class="meta-row">
                <span class="pill"><?= e($course['estimated_duration']) ?></span>
                <span class="pill">Profesor: <?= e($course['teacher_name']) ?></span>
                <span class="pill">Intentos examen: <?= (int) ($course['exam']['attempts_allowed'] ?? $course['attempts_allowed']) ?></span>
            </div>
            <div class="hero-actions" style="margin-top:1.2rem;">
                <?php if (has_role('student') && !empty($course['enrollment'])): ?>
                    <a class="btn btn-primary" href="<?= path_url('cursos/' . $course['slug'] . '/aprender') ?>">Continuar curso</a>
                <?php elseif (has_role('student')): ?>
                    <form method="POST" action="<?= path_url('cursos/' . $course['slug'] . '/inscribirse') ?>">
                        <?= csrf_field() ?>
                        <button class="btn btn-primary" type="submit">Inscribirme ahora</button>
                    </form>
                <?php else: ?>
                    <a class="btn btn-primary" href="<?= path_url('login') ?>">Ingresar para inscribirte</a>
                <?php endif; ?>
                <a class="btn btn-secondary" href="<?= path_url('catalogo') ?>">Volver al catálogo</a>
            </div>
        </div>
        <div class="hero-card hero-visual-card">
            <div class="course-cover course-cover-lg">
                <img src="<?= e(course_cover_url($course)) ?>" alt="<?= e($course['title']) ?>">
            </div>
            <div class="grid grid-2" style="margin-top:1rem;">
                <div class="card">
                    <strong>Videos principales</strong>
                    <p class="muted"><?= count($course['main_videos']) ?> de 6 configurados</p>
                </div>
                <div class="card">
                    <strong>Materiales</strong>
                    <p class="muted"><?= count($course['materials']) ?> descargables</p>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="grid grid-2">
    <div class="panel">
        <h2>Descripción</h2>
        <p class="section-copy"><?= nl2br(e($course['description'])) ?></p>
        <h3>Objetivos del curso</h3>
        <p class="muted"><?= nl2br(e($course['objectives_text'])) ?></p>
    </div>

    <div class="panel">
        <h2>Ruta de aprendizaje</h2>
        <ol class="list-clean">
            <?php foreach ($course['main_videos'] as $video): ?>
                <li class="card">
                    <div class="split">
                        <div>
                            <strong><?= (int) $video['order_index'] ?>. <?= e($video['title']) ?></strong>
                            <div class="muted"><?= e($video['short_description']) ?></div>
                        </div>
                        <span class="badge neutral"><?= (int) $video['duration_minutes'] ?> min</span>
                    </div>
                </li>
            <?php endforeach; ?>
        </ol>
    </div>
</section>

<?php if ($course['supplemental_videos']): ?>
    <section class="panel" style="margin-top:1.5rem;">
        <h2>Contenido adicional</h2>
        <div class="grid grid-2">
            <?php foreach ($course['supplemental_videos'] as $video): ?>
                <div class="card">
                    <strong><?= e($video['title']) ?></strong>
                    <p class="muted"><?= e($video['short_description']) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<section class="panel" style="margin-top:1.5rem;">
    <h2>Materiales descargables</h2>
    <?php if (!$course['materials']): ?>
        <div class="empty-state">Este curso aún no tiene materiales descargables.</div>
    <?php else: ?>
        <ul class="list-clean">
            <?php foreach ($course['materials'] as $material): ?>
                <li class="card split">
                    <div>
                        <strong><?= e($material['title']) ?></strong>
                        <div class="muted"><?= format_datetime($material['created_at']) ?></div>
                    </div>
                    <a class="btn btn-soft" href="<?= file_url($material['file_path']) ?>" target="_blank" rel="noopener">Descargar</a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
