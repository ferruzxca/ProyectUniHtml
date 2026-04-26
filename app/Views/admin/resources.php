<?php
$countMap = [];
foreach ($counts as $count) {
    $countMap[$count['resource_type']] = (int) $count['total'];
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
                    <span class="eyebrow">Biblioteca institucional</span>
                    <h1 class="section-title">Guías, exámenes, certificados y kits para nuevos cursos</h1>
                    <p class="section-copy">Sube activos institucionales listos para reutilizar desde la operación académica y la creación de nuevos cursos.</p>
                </div>
                <div class="hero-metrics admin-hero-metrics">
                    <div class="metric"><strong><?= (int) ($countMap['guide'] ?? 0) ?></strong><span>Guías</span></div>
                    <div class="metric"><strong><?= (int) ($countMap['exam_template'] ?? 0) ?></strong><span>Exámenes</span></div>
                    <div class="metric"><strong><?= (int) ($countMap['certificate_template'] ?? 0) ?></strong><span>Certificados</span></div>
                    <div class="metric"><strong><?= (int) ($countMap['new_course_pack'] ?? 0) ?></strong><span>Kits</span></div>
                </div>
            </div>
        </div>

        <div class="grid grid-2 admin-grid-top" style="margin-top:1rem;">
            <div class="panel">
                <h2>Subir nuevo recurso</h2>
                <form class="form-grid cols-2" method="POST" action="<?= path_url('admin/recursos') ?>" enctype="multipart/form-data" style="margin-top:1rem;">
                    <?= csrf_field() ?>
                    <div class="field">
                        <label>Título</label>
                        <input name="title" required>
                    </div>
                    <div class="field">
                        <label>Tipo</label>
                        <select name="resource_type" required>
                            <option value="guide">Guía</option>
                            <option value="exam_template">Plantilla de examen</option>
                            <option value="certificate_template">Plantilla de certificado</option>
                            <option value="new_course_pack">Kit para curso nuevo</option>
                        </select>
                    </div>
                    <div class="field">
                        <label>Origen</label>
                        <select name="source_type">
                            <option value="upload">Archivo subido</option>
                            <option value="link">Enlace externo</option>
                        </select>
                    </div>
                    <div class="field">
                        <label>Archivo</label>
                        <input type="file" name="resource_file" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.zip,.png,.jpg,.jpeg,.webp">
                    </div>
                    <div class="field" style="grid-column:1 / -1;">
                        <label>Enlace externo</label>
                        <input name="external_url" placeholder="https://...">
                    </div>
                    <div class="field" style="grid-column:1 / -1;">
                        <label>Descripción</label>
                        <textarea name="description"></textarea>
                    </div>
                    <label class="card compact-card" style="grid-column:1 / -1;"><input type="checkbox" name="is_active" value="1" checked> Disponible para nuevos cursos</label>
                    <button class="btn btn-primary" type="submit" style="grid-column:1 / -1;">Guardar recurso institucional</button>
                </form>
            </div>

            <div class="panel">
                <h2>Filtrado rápido</h2>
                <form class="form-grid admin-filter-grid" method="GET" action="<?= path_url('admin/recursos') ?>" style="margin-top:1rem;">
                    <div class="field">
                        <label>Buscar</label>
                        <input name="search" value="<?= e($filters['search']) ?>" placeholder="Título o descripción">
                    </div>
                    <div class="field">
                        <label>Tipo</label>
                        <select name="type">
                            <option value="">Todos</option>
                            <option value="guide" <?= $filters['type'] === 'guide' ? 'selected' : '' ?>>Guía</option>
                            <option value="exam_template" <?= $filters['type'] === 'exam_template' ? 'selected' : '' ?>>Examen</option>
                            <option value="certificate_template" <?= $filters['type'] === 'certificate_template' ? 'selected' : '' ?>>Certificado</option>
                            <option value="new_course_pack" <?= $filters['type'] === 'new_course_pack' ? 'selected' : '' ?>>Kit</option>
                        </select>
                    </div>
                    <div class="field">
                        <label>Estado</label>
                        <select name="status">
                            <option value="">Todos</option>
                            <option value="active" <?= $filters['status'] === 'active' ? 'selected' : '' ?>>Activo</option>
                            <option value="inactive" <?= $filters['status'] === 'inactive' ? 'selected' : '' ?>>Inactivo</option>
                        </select>
                    </div>
                    <button class="btn btn-secondary" type="submit">Aplicar filtros</button>
                </form>
            </div>
        </div>

        <div class="grid grid-2" style="margin-top:1rem;">
            <?php if (!$resources): ?>
                <div class="panel" style="grid-column:1 / -1;">
                    <div class="empty-state">No hay recursos institucionales que coincidan con tu filtro actual.</div>
                </div>
            <?php endif; ?>
            <?php foreach ($resources as $resource): ?>
                <div class="panel resource-panel">
                    <div class="split">
                        <div>
                            <span class="badge neutral"><?= e(resource_type_label($resource['resource_type'])) ?></span>
                            <h2 style="margin-top:0.7rem;"><?= e($resource['title']) ?></h2>
                        </div>
                        <span class="badge <?= (int) $resource['is_active'] === 1 ? 'success' : 'warning' ?>"><?= e(resource_status_label($resource['is_active'])) ?></span>
                    </div>
                    <p class="section-copy"><?= e($resource['description']) ?></p>
                    <div class="meta-row">
                        <span class="pill"><?= $resource['source_type'] === 'upload' ? 'Archivo interno' : 'Referencia externa' ?></span>
                        <?php if ($resource['file_size']): ?>
                            <span class="pill"><?= e(format_bytes((int) $resource['file_size'])) ?></span>
                        <?php endif; ?>
                    </div>

                    <form class="form-grid cols-2" method="POST" action="<?= path_url('admin/recursos/' . $resource['id'] . '/actualizar') ?>" enctype="multipart/form-data" style="margin-top:1rem;">
                        <?= csrf_field() ?>
                        <div class="field">
                            <label>Título</label>
                            <input name="title" value="<?= e($resource['title']) ?>" required>
                        </div>
                        <div class="field">
                            <label>Tipo</label>
                            <select name="resource_type">
                                <?php foreach (['guide', 'exam_template', 'certificate_template', 'new_course_pack'] as $type): ?>
                                    <option value="<?= e($type) ?>" <?= $resource['resource_type'] === $type ? 'selected' : '' ?>><?= e(resource_type_label($type)) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="field">
                            <label>Origen</label>
                            <select name="source_type">
                                <option value="upload" <?= $resource['source_type'] === 'upload' ? 'selected' : '' ?>>Archivo subido</option>
                                <option value="link" <?= $resource['source_type'] === 'link' ? 'selected' : '' ?>>Enlace externo</option>
                            </select>
                        </div>
                        <div class="field">
                            <label>Nuevo archivo</label>
                            <input type="file" name="resource_file" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.zip,.png,.jpg,.jpeg,.webp">
                        </div>
                        <div class="field" style="grid-column:1 / -1;">
                            <label>Enlace externo</label>
                            <input name="external_url" value="<?= e($resource['external_url']) ?>" placeholder="https://...">
                        </div>
                        <div class="field" style="grid-column:1 / -1;">
                            <label>Descripción</label>
                            <textarea name="description"><?= e($resource['description']) ?></textarea>
                        </div>
                        <label class="card compact-card" style="grid-column:1 / -1;"><input type="checkbox" name="is_active" value="1" <?= (int) $resource['is_active'] === 1 ? 'checked' : '' ?>> Disponible para nuevos cursos</label>
                        <div class="inline-actions" style="grid-column:1 / -1;">
                            <button class="btn btn-primary" type="submit">Actualizar recurso</button>
                            <?php if ($resource['source_type'] === 'upload' && $resource['file_path']): ?>
                                <a class="btn btn-soft" href="<?= file_url($resource['file_path']) ?>" target="_blank" rel="noopener">Abrir archivo</a>
                            <?php elseif ($resource['external_url']): ?>
                                <a class="btn btn-soft" href="<?= e($resource['external_url']) ?>" target="_blank" rel="noopener">Abrir enlace</a>
                            <?php endif; ?>
                        </div>
                    </form>

                    <form method="POST" action="<?= path_url('admin/recursos/' . $resource['id'] . '/eliminar') ?>" style="margin-top:0.8rem;" onsubmit="return confirm('Se eliminará este recurso institucional.');">
                        <?= csrf_field() ?>
                        <button class="btn btn-danger" type="submit">Eliminar recurso</button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
</div>
