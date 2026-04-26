<div class="dashboard dashboard-admin">
    <aside class="sidebar">
        <?php require base_path('app/Views/components/dashboard_sidebar.php'); ?>
    </aside>
    <section class="dashboard-main dashboard-main-wide">
        <div class="grid grid-2 admin-grid-top">
            <div class="panel">
                <h1 class="section-title">Crear curso completo</h1>
                <p class="section-copy">Desde este formulario puedes dejar listo el alta completa del curso con portada, 6 videos principales, miniaturas y examen final.</p>
                <?php
                $formAction = path_url('profesor/cursos');
                $submitDraftLabel = 'Guardar curso';
                $submitPublishLabel = 'Guardar y publicar';
                require base_path('app/Views/components/course_creation_form.php');
                ?>
            </div>

            <div class="panel">
                <h2>Biblioteca institucional disponible</h2>
                <p class="section-copy">Usa estas guías y plantillas activas para estructurar cursos nuevos con el estándar definido por administración.</p>
                <?php if (empty($institutionalResources)): ?>
                    <div class="empty-state">Todavía no hay recursos institucionales activos para creación.</div>
                <?php else: ?>
                    <div class="list-clean">
                        <?php foreach ($institutionalResources as $resource): ?>
                            <div class="card resource-card">
                                <div class="split">
                                    <strong><?= e($resource['title']) ?></strong>
                                    <span class="badge neutral"><?= e(resource_type_label($resource['resource_type'])) ?></span>
                                </div>
                                <p class="muted"><?= e($resource['description']) ?></p>
                                <?php if ($resource['source_type'] === 'upload' && $resource['file_path']): ?>
                                    <a class="btn btn-soft" href="<?= file_url($resource['file_path']) ?>" target="_blank" rel="noopener">Abrir recurso</a>
                                <?php elseif ($resource['external_url']): ?>
                                    <a class="btn btn-soft" href="<?= e($resource['external_url']) ?>" target="_blank" rel="noopener">Abrir referencia</a>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
</div>
