<?php
$editorBasePath = trim((string) ($editorBasePath ?? 'profesor/cursos'), '/');
$isAdminEditor = str_starts_with($editorBasePath, 'admin/');
$dashboardTitle = $dashboardTitle ?? 'Gestiona configuración general, videos, materiales y examen final del curso.';
$publishCheck = $course['publish_check'];
$mainVideosIndexed = [];
foreach ($course['main_videos'] as $video) {
    $mainVideosIndexed[(int) $video['order_index']] = $video;
}
?>
<div class="dashboard dashboard-admin">
    <aside class="sidebar">
        <?php require base_path('app/Views/components/dashboard_sidebar.php'); ?>
    </aside>
    <section class="dashboard-main dashboard-main-wide">
        <div class="panel">
            <div class="split">
                <div>
                    <h1 class="section-title"><?= e($course['title']) ?></h1>
                    <p class="section-copy"><?= e($dashboardTitle) ?></p>
                </div>
                <div class="toolbar">
                    <form method="POST" action="<?= path_url($editorBasePath . '/' . $course['id'] . '/estado') ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="status" value="draft">
                        <button class="btn btn-secondary" type="submit">Guardar borrador</button>
                    </form>
                    <form method="POST" action="<?= path_url($editorBasePath . '/' . $course['id'] . '/estado') ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="status" value="archived">
                        <button class="btn btn-secondary" type="submit">Archivar</button>
                    </form>
                    <form method="POST" action="<?= path_url($editorBasePath . '/' . $course['id'] . '/estado') ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="status" value="published">
                        <button class="btn btn-primary" type="submit">Publicar</button>
                    </form>
                </div>
            </div>

            <div class="alert <?= $publishCheck['ok'] ? 'success' : 'info' ?>" style="margin-top:1rem;">
                <div>
                    <strong><?= $publishCheck['ok'] ? 'Curso listo para publicar.' : 'Validación previa de publicación.' ?></strong>
                    <?php if (!$publishCheck['ok']): ?>
                        <ul class="list-clean" style="margin-top:0.5rem;">
                            <?php foreach ($publishCheck['errors'] as $error): ?>
                                <li><?= e($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="panel" style="margin-top:1rem;">
            <h2>Datos generales</h2>
            <form class="form-grid cols-2" method="POST" action="<?= path_url($editorBasePath . '/' . $course['id'] . '/actualizar') ?>" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <?php if ($isAdminEditor && !empty($teacherOptions)): ?>
                    <div class="field">
                        <label>Profesor responsable</label>
                        <select name="teacher_id" required>
                            <?php foreach ($teacherOptions as $teacher): ?>
                                <option value="<?= (int) $teacher['id'] ?>" <?= (int) $teacher['id'] === (int) $course['teacher_id'] ? 'selected' : '' ?>>
                                    <?= e($teacher['full_name']) ?> | <?= e($teacher['email']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>
                <div class="field">
                    <label>Categoría</label>
                    <select name="category_id" required>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= (int) $category['id'] ?>" <?= (int) $category['id'] === (int) $course['category_id'] ? 'selected' : '' ?>>
                                <?= e($category['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label>Duración estimada</label>
                    <input name="estimated_duration" value="<?= e($course['estimated_duration']) ?>" required>
                </div>
                <div class="field" style="grid-column:1 / -1;">
                    <label>Título</label>
                    <input name="title" value="<?= e($course['title']) ?>" required>
                </div>
                <div class="field" style="grid-column:1 / -1;">
                    <label>Subtítulo</label>
                    <input name="subtitle" value="<?= e($course['subtitle']) ?>" required>
                </div>
                <div class="field" style="grid-column:1 / -1;">
                    <label>Descripción</label>
                    <textarea name="description" required><?= e($course['description']) ?></textarea>
                </div>
                <div class="field" style="grid-column:1 / -1;">
                    <label>Objetivos</label>
                    <textarea name="objectives_text"><?= e($course['objectives_text']) ?></textarea>
                </div>
                <div class="field">
                    <label>Dificultad</label>
                    <select name="difficulty">
                        <?php foreach (['Basico', 'Intermedio', 'Avanzado'] as $difficulty): ?>
                            <option value="<?= e($difficulty) ?>" <?= $course['difficulty'] === $difficulty ? 'selected' : '' ?>><?= e($difficulty) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label>Portada</label>
                    <input type="file" name="cover" accept=".jpg,.jpeg,.png,.webp,image/png,image/jpeg,image/webp">
                </div>
                <label class="card"><input type="checkbox" name="featured" value="1" <?= (int) $course['featured'] === 1 ? 'checked' : '' ?>> Destacado</label>
                <label class="card"><input type="checkbox" name="sequential_lock" value="1" <?= (int) $course['sequential_lock'] === 1 ? 'checked' : '' ?>> Bloqueo secuencial</label>
                <button class="btn btn-primary" type="submit" style="grid-column:1 / -1;">Guardar cambios</button>
            </form>
        </div>

        <?php if (!empty($institutionalResources)): ?>
            <div class="panel" style="margin-top:1rem;">
                <div class="split">
                    <div>
                        <h2>Biblioteca institucional activa</h2>
                        <p class="section-copy">Guías, exámenes, certificados y kits disponibles para mantener consistencia en este curso.</p>
                    </div>
                    <?php if ($isAdminEditor): ?>
                        <a class="btn btn-secondary" href="<?= path_url('admin/recursos') ?>">Administrar recursos</a>
                    <?php endif; ?>
                </div>
                <div class="grid grid-2" style="margin-top:1rem;">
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
            </div>
        <?php endif; ?>

        <div class="panel" style="margin-top:1rem;">
            <h2>6 videos principales obligatorios</h2>
            <p class="section-copy">Cada curso debe incluir exactamente estos seis slots: Introducción, Módulo 1, Módulo 2, Módulo 3, Módulo 4 y Cierre.</p>
            <form class="form-grid" method="POST" action="<?= path_url($editorBasePath . '/' . $course['id'] . '/videos-principales') ?>" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <?php foreach (config('app.course_video_slots') as $slot => $label): ?>
                    <?php $video = $mainVideosIndexed[$slot] ?? []; ?>
                    <div class="card">
                        <div class="split">
                            <strong><?= (int) $slot ?>. <?= e($label) ?></strong>
                            <span class="badge neutral"><?= !empty($video['id']) ? 'Configurado' : 'Pendiente' ?></span>
                        </div>
                        <div class="form-grid cols-2" style="margin-top:1rem;">
                            <div class="field">
                                <label>Título</label>
                                <input name="title_<?= (int) $slot ?>" value="<?= e($video['title'] ?? $label) ?>" required>
                            </div>
                            <div class="field">
                                <label>Duración en minutos</label>
                                <input name="duration_minutes_<?= (int) $slot ?>" type="number" min="1" value="<?= e((string) ($video['duration_minutes'] ?? 10)) ?>" required>
                            </div>
                            <div class="field" style="grid-column:1 / -1;">
                                <label>Descripción corta</label>
                                <input name="short_description_<?= (int) $slot ?>" value="<?= e($video['short_description'] ?? '') ?>">
                            </div>
                            <div class="field">
                                <label>Origen</label>
                                <select name="source_type_<?= (int) $slot ?>">
                                    <option value="external" <?= ($video['source_type'] ?? 'external') === 'external' ? 'selected' : '' ?>>URL externa segura</option>
                                    <option value="upload" <?= ($video['source_type'] ?? '') === 'upload' ? 'selected' : '' ?>>Archivo subido</option>
                                </select>
                            </div>
                            <div class="field">
                                <label>URL externa</label>
                                <input name="external_url_<?= (int) $slot ?>" value="<?= e($video['external_url'] ?? '') ?>" placeholder="https://...">
                            </div>
                            <div class="field">
                                <label>Archivo de video</label>
                                <input type="file" name="video_file_<?= (int) $slot ?>" accept=".mp4,.m4v,.mov,.webm,video/mp4,video/webm,video/quicktime">
                            </div>
                            <div class="field">
                                <label>Miniatura opcional</label>
                                <input type="file" name="thumbnail_<?= (int) $slot ?>" accept=".jpg,.jpeg,.png,.webp,image/png,image/jpeg,image/webp">
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
                <button class="btn btn-primary" type="submit">Guardar videos principales</button>
            </form>
        </div>

        <div class="grid grid-2" style="margin-top:1rem;">
            <div class="panel">
                <h2>Videos adicionales</h2>
                <form class="form-grid" method="POST" action="<?= path_url($editorBasePath . '/' . $course['id'] . '/videos-extra') ?>" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <div class="field"><label>Título</label><input name="title" required></div>
                    <div class="field"><label>Descripción corta</label><input name="short_description"></div>
                    <div class="field"><label>Duración en minutos</label><input name="duration_minutes" type="number" min="1" value="10" required></div>
                    <div class="field">
                        <label>Origen</label>
                        <select name="source_type">
                            <option value="external">URL externa</option>
                            <option value="upload">Archivo subido</option>
                        </select>
                    </div>
                    <div class="field"><label>URL externa</label><input name="external_url" placeholder="https://..."></div>
                    <div class="field"><label>Archivo de video</label><input type="file" name="video_file" accept=".mp4,.m4v,.mov,.webm,video/mp4,video/webm,video/quicktime"></div>
                    <div class="field"><label>Miniatura</label><input type="file" name="thumbnail" accept=".jpg,.jpeg,.png,.webp,image/png,image/jpeg,image/webp"></div>
                    <button class="btn btn-primary" type="submit">Agregar video adicional</button>
                </form>

                <?php if ($course['supplemental_videos']): ?>
                    <ul class="list-clean" style="margin-top:1rem;">
                        <?php foreach ($course['supplemental_videos'] as $video): ?>
                            <li class="card">
                                <div class="split">
                                    <div>
                                        <strong><?= e($video['title']) ?></strong>
                                        <div class="muted"><?= e($video['short_description']) ?></div>
                                    </div>
                                    <span class="badge neutral">Orden <?= (int) $video['order_index'] ?></span>
                                </div>

                                <form class="form-grid cols-2" method="POST" action="<?= path_url($editorBasePath . '/' . $course['id'] . '/videos-extra/' . $video['id'] . '/actualizar') ?>" enctype="multipart/form-data" style="margin-top:1rem;">
                                    <?= csrf_field() ?>
                                    <div class="field">
                                        <label>Título</label>
                                        <input name="title" value="<?= e($video['title']) ?>" required>
                                    </div>
                                    <div class="field">
                                        <label>Duración</label>
                                        <input name="duration_minutes" type="number" min="1" value="<?= (int) $video['duration_minutes'] ?>" required>
                                    </div>
                                    <div class="field" style="grid-column:1 / -1;">
                                        <label>Descripción</label>
                                        <input name="short_description" value="<?= e($video['short_description']) ?>">
                                    </div>
                                    <div class="field">
                                        <label>Origen</label>
                                        <select name="source_type">
                                            <option value="external" <?= $video['source_type'] === 'external' ? 'selected' : '' ?>>URL externa</option>
                                            <option value="upload" <?= $video['source_type'] === 'upload' ? 'selected' : '' ?>>Archivo</option>
                                        </select>
                                    </div>
                                    <div class="field">
                                        <label>URL externa</label>
                                        <input name="external_url" value="<?= e($video['external_url']) ?>">
                                    </div>
                                    <div class="field">
                                        <label>Nuevo video</label>
                                        <input type="file" name="video_file" accept=".mp4,.m4v,.mov,.webm,video/mp4,video/webm,video/quicktime">
                                    </div>
                                    <div class="field">
                                        <label>Nueva miniatura</label>
                                        <input type="file" name="thumbnail" accept=".jpg,.jpeg,.png,.webp,image/png,image/jpeg,image/webp">
                                    </div>
                                    <div class="toolbar" style="grid-column:1 / -1;">
                                        <button class="btn btn-soft" type="submit">Actualizar video</button>
                                    </div>
                                </form>

                                <form method="POST" action="<?= path_url($editorBasePath . '/' . $course['id'] . '/videos-extra/' . $video['id'] . '/eliminar') ?>" style="margin-top:0.8rem;">
                                    <?= csrf_field() ?>
                                    <button class="btn btn-danger" type="submit">Eliminar</button>
                                </form>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <form data-reorder-form method="POST" action="<?= path_url($editorBasePath . '/' . $course['id'] . '/videos-extra/reordenar') ?>" style="margin-top:1rem;">
                        <?= csrf_field() ?>
                        <div class="form-grid cols-2">
                            <?php foreach ($course['supplemental_videos'] as $video): ?>
                                <div class="field">
                                    <label><?= e($video['title']) ?> | Orden</label>
                                    <input type="number" name="video_positions[<?= (int) $video['id'] ?>]" value="<?= (int) $video['order_index'] ?>" min="100">
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <button class="btn btn-secondary" type="submit">Reordenar videos adicionales</button>
                    </form>
                <?php endif; ?>
            </div>

            <div class="panel">
                <h2>Materiales descargables</h2>
                <form class="form-grid" method="POST" action="<?= path_url($editorBasePath . '/' . $course['id'] . '/materiales') ?>" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <div class="field"><label>Título del material</label><input name="title" required></div>
                    <div class="field"><label>Archivo</label><input type="file" name="material_file" required></div>
                    <button class="btn btn-primary" type="submit">Subir material</button>
                </form>
                <?php if ($course['materials']): ?>
                    <ul class="list-clean" style="margin-top:1rem;">
                        <?php foreach ($course['materials'] as $material): ?>
                            <li class="card split">
                                <div>
                                    <strong><?= e($material['title']) ?></strong>
                                    <div class="muted"><?= file_url($material['file_path']) ?></div>
                                </div>
                                <form method="POST" action="<?= path_url($editorBasePath . '/' . $course['id'] . '/materiales/' . $material['id'] . '/eliminar') ?>">
                                    <?= csrf_field() ?>
                                    <button class="btn btn-danger" type="submit">Eliminar</button>
                                </form>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>

        <div class="panel" style="margin-top:1rem;">
            <h2>Examen final de 10 preguntas</h2>
            <form class="form-grid" method="POST" action="<?= path_url($editorBasePath . '/' . $course['id'] . '/examen') ?>">
                <?= csrf_field() ?>
                <div class="form-grid cols-2">
                    <div class="field"><label>Título</label><input name="title" value="<?= e($course['exam']['title'] ?? 'Examen final') ?>"></div>
                    <div class="field"><label>Intentos permitidos</label><input name="attempts_allowed" type="number" min="1" value="<?= e((string) ($course['exam']['attempts_allowed'] ?? $course['attempts_allowed'])) ?>"></div>
                </div>
                <div class="field">
                    <label>Descripción</label>
                    <textarea name="description"><?= e($course['exam']['description'] ?? 'Evaluación final del curso') ?></textarea>
                </div>
                <?php
                $existingQuestions = $course['exam']['questions'] ?? [];
                for ($i = 1; $i <= 10; $i++):
                    $question = $existingQuestions[$i - 1] ?? null;
                    $optionsMap = ['a' => '', 'b' => '', 'c' => '', 'd' => ''];
                    $correctOption = 'a';
                    if ($question) {
                        foreach ($question['options'] as $option) {
                            $optionsMap[$option['option_label']] = $option['option_text'];
                            if ((int) $option['is_correct'] === 1) {
                                $correctOption = $option['option_label'];
                            }
                        }
                    }
                ?>
                    <div class="card">
                        <strong>Pregunta <?= $i ?></strong>
                        <div class="form-grid">
                            <div class="field">
                                <label>Texto de la pregunta</label>
                                <input name="questions[<?= $i ?>][text]" value="<?= e($question['question_text'] ?? '') ?>" required>
                            </div>
                            <div class="form-grid cols-2">
                                <?php foreach (['a', 'b', 'c', 'd'] as $label): ?>
                                    <div class="field">
                                        <label>Opción <?= strtoupper($label) ?></label>
                                        <input name="questions[<?= $i ?>][options][<?= $label ?>]" value="<?= e($optionsMap[$label]) ?>" required>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <div class="field">
                                <label>Respuesta correcta</label>
                                <select name="questions[<?= $i ?>][correct_option]">
                                    <?php foreach (['a', 'b', 'c', 'd'] as $label): ?>
                                        <option value="<?= $label ?>" <?= $correctOption === $label ? 'selected' : '' ?>><?= strtoupper($label) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                <?php endfor; ?>
                <button class="btn btn-primary" type="submit">Guardar examen final</button>
            </form>
        </div>

        <div class="panel" style="margin-top:1rem;">
            <h2>Alumnos inscritos y desempeño</h2>
            <?php if (!$course['students']): ?>
                <div class="empty-state">Este curso aún no tiene alumnos inscritos.</div>
            <?php else: ?>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Alumno</th>
                                <th>Correo</th>
                                <th>Estado</th>
                                <th>Avance</th>
                                <th>Certificado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($course['students'] as $student): ?>
                                <tr>
                                    <td><?= e($student['student_name']) ?></td>
                                    <td><?= e($student['email']) ?></td>
                                    <td><?= e(enrollment_status_label($student['status'])) ?></td>
                                    <td>
                                        <div class="progress-cell">
                                            <strong><?= (int) $student['progress_percent'] ?>%</strong>
                                            <div class="progress progress-tinted">
                                                <span style="width: <?= (int) $student['progress_percent'] ?>%"></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?= $student['certificate_folio'] ? e($student['certificate_folio']) : 'Pendiente' ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>
