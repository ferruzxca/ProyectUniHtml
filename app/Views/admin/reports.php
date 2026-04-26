<div class="dashboard">
    <aside class="sidebar">
        <?php require base_path('app/Views/components/dashboard_sidebar.php'); ?>
    </aside>
    <section class="dashboard-main">
        <div class="panel">
            <h1 class="section-title">Reportes globales</h1>
            <p class="section-copy">Exporta datos operativos en CSV y consulta certificados emitidos.</p>
            <div class="toolbar" style="margin-top:1rem;">
                <a class="btn btn-primary" href="<?= path_url('admin/reportes/exportar/usuarios') ?>">Exportar usuarios</a>
                <a class="btn btn-primary" href="<?= path_url('admin/reportes/exportar/cursos') ?>">Exportar cursos</a>
                <a class="btn btn-primary" href="<?= path_url('admin/reportes/exportar/progreso') ?>">Exportar progreso</a>
                <a class="btn btn-primary" href="<?= path_url('admin/reportes/exportar/certificados') ?>">Exportar certificados</a>
            </div>
        </div>

        <div class="panel" style="margin-top:1rem;">
            <h2>Certificados emitidos</h2>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Folio</th>
                            <th>Estudiante</th>
                            <th>Curso</th>
                            <th>Profesor</th>
                            <th>Fecha</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($certificates as $certificate): ?>
                            <tr>
                                <td><?= e($certificate['folio']) ?></td>
                                <td><?= e($certificate['student_name']) ?></td>
                                <td><?= e($certificate['course_title']) ?></td>
                                <td><?= e($certificate['teacher_name']) ?></td>
                                <td><?= format_datetime($certificate['issued_at']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</div>

