<?php
$teacherOptions = $teacherOptions ?? [];
$formAction = $formAction ?? path_url('profesor/cursos');
$submitDraftLabel = $submitDraftLabel ?? 'Guardar como borrador';
$submitPublishLabel = $submitPublishLabel ?? 'Crear y publicar';
$oldExamQuestions = (array) old('exam_questions', []);
$defaultExamTitle = 'Examen final';
$defaultExamDescription = 'Evaluación final del curso';
?>
<form class="form-grid cols-2" method="POST" action="<?= $formAction ?>" enctype="multipart/form-data" style="margin-top:1rem;">
    <?= csrf_field() ?>

    <?php if ($teacherOptions): ?>
        <div class="field">
            <label>Profesor responsable</label>
            <select name="teacher_id" required>
                <option value="">Selecciona un profesor</option>
                <?php foreach ($teacherOptions as $teacher): ?>
                    <option value="<?= (int) $teacher['id'] ?>" <?= old('teacher_id') == $teacher['id'] ? 'selected' : '' ?>>
                        <?= e($teacher['full_name']) ?> | <?= e($teacher['email']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    <?php endif; ?>

    <div class="field">
        <label>Categoría</label>
        <select name="category_id" required>
            <option value="">Selecciona una categoría</option>
            <?php foreach ($categories as $category): ?>
                <option value="<?= (int) $category['id'] ?>" <?= old('category_id') == $category['id'] ? 'selected' : '' ?>>
                    <?= e($category['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label>Duración estimada</label>
        <input name="estimated_duration" value="<?= e(old('estimated_duration', '6 horas')) ?>" required>
    </div>
    <div class="field" style="grid-column:1 / -1;">
        <label>Título del curso</label>
        <input name="title" value="<?= e(old('title')) ?>" required>
    </div>
    <div class="field" style="grid-column:1 / -1;">
        <label>Subtítulo</label>
        <input name="subtitle" value="<?= e(old('subtitle')) ?>" required>
    </div>
    <div class="field" style="grid-column:1 / -1;">
        <label>Descripción</label>
        <textarea name="description" required><?= e(old('description')) ?></textarea>
    </div>
    <div class="field" style="grid-column:1 / -1;">
        <label>Objetivos</label>
        <textarea name="objectives_text"><?= e(old('objectives_text')) ?></textarea>
    </div>
    <div class="field">
        <label>Dificultad</label>
        <select name="difficulty">
            <?php foreach (['Basico', 'Intermedio', 'Avanzado'] as $difficulty): ?>
                <option value="<?= e($difficulty) ?>" <?= old('difficulty', 'Intermedio') === $difficulty ? 'selected' : '' ?>><?= e($difficulty) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="field">
        <label>Portada</label>
        <input type="file" name="cover" accept=".jpg,.jpeg,.png,.webp,image/png,image/jpeg,image/webp">
    </div>
    <label class="card compact-card"><input type="checkbox" name="featured" value="1" <?= old('featured') ? 'checked' : '' ?>> Marcar como destacado</label>
    <label class="card compact-card"><input type="checkbox" name="sequential_lock" value="1" <?= old('sequential_lock') ? 'checked' : '' ?>> Activar bloqueo secuencial</label>

    <div class="panel" style="grid-column:1 / -1;">
        <div class="split">
            <div>
                <h2>6 videos principales obligatorios</h2>
                <p class="section-copy">Puedes subir MP4/MOV/WEBM o usar URL externa segura. Para publicar, los 6 slots deben quedar completos.</p>
            </div>
            <span class="pill">Carga inicial</span>
        </div>

        <div class="form-grid" style="margin-top:1rem;">
            <?php foreach (config('app.course_video_slots', []) as $slot => $label): ?>
                <div class="card">
                    <div class="split">
                        <strong><?= (int) $slot ?>. <?= e($label) ?></strong>
                        <span class="badge neutral">Slot obligatorio</span>
                    </div>
                    <div class="form-grid cols-2" style="margin-top:1rem;">
                        <div class="field">
                            <label>Título del video</label>
                            <input name="title_<?= (int) $slot ?>" value="<?= e(old('title_' . $slot, $label)) ?>" required>
                        </div>
                        <div class="field">
                            <label>Duración en minutos</label>
                            <input name="duration_minutes_<?= (int) $slot ?>" type="number" min="1" value="<?= e((string) old('duration_minutes_' . $slot, '10')) ?>" required>
                        </div>
                        <div class="field" style="grid-column:1 / -1;">
                            <label>Descripción corta</label>
                            <input name="short_description_<?= (int) $slot ?>" value="<?= e(old('short_description_' . $slot)) ?>">
                        </div>
                        <div class="field">
                            <label>Origen</label>
                            <select name="source_type_<?= (int) $slot ?>">
                                <option value="external" <?= old('source_type_' . $slot, 'external') === 'external' ? 'selected' : '' ?>>URL externa segura</option>
                                <option value="upload" <?= old('source_type_' . $slot) === 'upload' ? 'selected' : '' ?>>Archivo subido</option>
                            </select>
                        </div>
                        <div class="field">
                            <label>URL externa</label>
                            <input name="external_url_<?= (int) $slot ?>" value="<?= e(old('external_url_' . $slot)) ?>" placeholder="https://...">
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
        </div>
    </div>

    <div class="panel" style="grid-column:1 / -1;">
        <div class="split">
            <div>
                <h2>Examen final de 10 preguntas</h2>
                <p class="section-copy">Para publicar el curso, deja configuradas las 10 preguntas con 4 opciones y una respuesta correcta cada una.</p>
            </div>
            <span class="pill">Evaluación final</span>
        </div>

        <div class="form-grid cols-2" style="margin-top:1rem;">
            <div class="field">
                <label>Título del examen</label>
                <input name="exam_title" value="<?= e(old('exam_title', $defaultExamTitle)) ?>">
            </div>
            <div class="field">
                <label>Intentos permitidos</label>
                <input name="exam_attempts_allowed" type="number" min="1" value="<?= e((string) old('exam_attempts_allowed', '1')) ?>">
            </div>
        </div>
        <div class="field">
            <label>Descripción del examen</label>
            <textarea name="exam_description"><?= e(old('exam_description', $defaultExamDescription)) ?></textarea>
        </div>

        <?php for ($i = 1; $i <= 10; $i++): ?>
            <?php
            $question = (array) ($oldExamQuestions[$i] ?? $oldExamQuestions[(string) $i] ?? []);
            $options = (array) ($question['options'] ?? []);
            $correctOption = (string) ($question['correct_option'] ?? 'a');
            ?>
            <div class="card" style="margin-top:1rem;">
                <strong>Pregunta <?= $i ?></strong>
                <div class="form-grid" style="margin-top:1rem;">
                    <div class="field">
                        <label>Texto de la pregunta</label>
                        <input name="exam_questions[<?= $i ?>][text]" value="<?= e((string) ($question['text'] ?? '')) ?>">
                    </div>
                    <div class="form-grid cols-2">
                        <?php foreach (['a', 'b', 'c', 'd'] as $optionLabel): ?>
                            <div class="field">
                                <label>Opción <?= strtoupper($optionLabel) ?></label>
                                <input name="exam_questions[<?= $i ?>][options][<?= $optionLabel ?>]" value="<?= e((string) ($options[$optionLabel] ?? '')) ?>">
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="field">
                        <label>Respuesta correcta</label>
                        <select name="exam_questions[<?= $i ?>][correct_option]">
                            <?php foreach (['a', 'b', 'c', 'd'] as $optionLabel): ?>
                                <option value="<?= $optionLabel ?>" <?= $correctOption === $optionLabel ? 'selected' : '' ?>><?= strtoupper($optionLabel) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
        <?php endfor; ?>
    </div>

    <div class="toolbar" style="grid-column:1 / -1; justify-content:space-between; align-items:flex-start; gap:1rem;">
        <p class="muted" style="max-width:40rem;">Si guardas como borrador, puedes terminar videos, materiales y examen después. Si eliges publicar, se validará portada, 6 videos completos y examen final listo para alumnos.</p>
        <div class="toolbar">
            <button class="btn btn-secondary" type="submit" name="course_status" value="draft"><?= e($submitDraftLabel) ?></button>
            <button class="btn btn-primary" type="submit" name="course_status" value="published"><?= e($submitPublishLabel) ?></button>
        </div>
    </div>
</form>
