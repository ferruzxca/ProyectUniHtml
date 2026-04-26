<div class="dashboard">
    <aside class="sidebar">
        <?php require base_path('app/Views/components/dashboard_sidebar.php'); ?>
    </aside>
    <section class="dashboard-main">
        <div class="panel">
            <h1 class="section-title">Certificados emitidos</h1>
            <p class="section-copy">Tus acreditaciones están disponibles para descarga en cualquier momento.</p>
            <?php if (!$certificates): ?>
                <div class="empty-state" style="margin-top:1rem;">Todavía no has aprobado cursos con certificado.</div>
            <?php else: ?>
                <div class="grid grid-2" style="margin-top:1rem;">
                    <?php foreach ($certificates as $certificate): ?>
                        <article class="card">
                            <span class="pill"><?= e($certificate['folio']) ?></span>
                            <h3><?= e($certificate['course_title']) ?></h3>
                            <p class="muted">Profesor: <?= e($certificate['teacher_name']) ?></p>
                            <p class="muted">Emitido: <?= format_datetime($certificate['issued_at']) ?></p>
                            <a class="btn btn-primary" href="<?= path_url('certificados/' . $certificate['folio'] . '/descargar') ?>">Descargar PDF</a>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>

