<div class="dashboard">
    <aside class="sidebar">
        <?php require base_path('app/Views/components/dashboard_sidebar.php'); ?>
    </aside>
    <section class="dashboard-main">
        <div class="panel">
            <div class="split">
                <div>
                    <h1 class="section-title">Historial de cursos</h1>
                    <p class="section-copy">Consulta cursos inscritos, en progreso, aprobados y reprobados.</p>
                </div>
                <a class="btn btn-primary" href="<?= path_url('catalogo') ?>">Explorar más cursos</a>
            </div>

            <?php if (!$courses): ?>
                <div class="empty-state" style="margin-top:1rem;">No hay cursos inscritos todavía.</div>
            <?php else: ?>
                <div class="table-wrap" style="margin-top:1rem;">
                    <table>
                        <thead>
                            <tr>
                                <th>Curso</th>
                                <th>Profesor</th>
                                <th>Estado</th>
                                <th>Avance</th>
                                <th>Certificado</th>
                                <th>Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($courses as $course): ?>
                                <tr>
                                    <td>
                                        <strong><?= e($course['title']) ?></strong>
                                        <div class="muted"><?= e($course['subtitle']) ?></div>
                                    </td>
                                    <td><?= e($course['teacher_name']) ?></td>
                                    <td><?= e(enrollment_status_label($course['status'])) ?></td>
                                    <td><?= (int) $course['progress_percent'] ?>%</td>
                                    <td>
                                        <?php if ($course['certificate_folio']): ?>
                                            <a href="<?= path_url('certificados/' . $course['certificate_folio'] . '/descargar') ?>">Descargar</a>
                                        <?php else: ?>
                                            <span class="muted">Pendiente</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><a class="btn btn-soft" href="<?= path_url('cursos/' . $course['slug'] . '/aprender') ?>">Abrir</a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>

