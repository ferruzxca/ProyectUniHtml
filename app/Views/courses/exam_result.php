<div class="dashboard">
    <aside class="sidebar">
        <?php require base_path('app/Views/components/dashboard_sidebar.php'); ?>
    </aside>
    <section class="dashboard-main">
        <div class="panel">
            <span class="eyebrow"><?= e($course['title']) ?></span>
            <h1 class="section-title"><?= $result['passed'] ? 'Examen aprobado' : 'Examen no aprobado' ?></h1>
            <p class="lead">
                Obtuviste <strong><?= (float) $result['score'] ?>/10</strong> con <?= (int) $result['correct_answers'] ?> respuestas correctas.
            </p>
            <div class="toolbar">
                <span class="badge <?= $result['passed'] ? 'success' : 'danger' ?>">
                    <?= $result['passed'] ? 'Curso acreditado' : 'Curso pendiente de acreditación' ?>
                </span>
                <span class="pill">Intentos restantes: <?= (int) $result['remaining'] ?></span>
            </div>

            <?php if ($result['passed'] && $certificate): ?>
                <div class="card" style="margin-top:1.2rem;">
                    <strong>Certificado emitido</strong>
                    <p class="muted">Tu certificado PDF ya está disponible con folio <?= e($certificate['folio']) ?>.</p>
                    <a class="btn btn-primary" href="<?= path_url('certificados/' . $certificate['folio'] . '/descargar') ?>">Descargar certificado</a>
                </div>
            <?php endif; ?>

            <div class="toolbar" style="margin-top:1.5rem;">
                <a class="btn btn-secondary" href="<?= path_url('cursos/' . $course['slug'] . '/aprender') ?>">Volver al curso</a>
                <a class="btn btn-primary" href="<?= path_url('mis-certificados') ?>">Ver certificados</a>
            </div>
        </div>
    </section>
</div>

