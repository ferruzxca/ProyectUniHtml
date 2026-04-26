<?php
$selectedSource = $selectedVideo['source_type'] ?? 'external';
$selectedUrl = $selectedSource === 'upload' ? file_url($selectedVideo['file_path'] ?? '') : ($selectedVideo['external_url'] ?? '');
$isEmbeddedFrame = str_contains((string) $selectedUrl, 'youtube') || str_contains((string) $selectedUrl, 'youtu.be') || str_contains((string) $selectedUrl, 'vimeo');
$selectedProgress = $selectedVideo ? ($course['progress_by_video'][$selectedVideo['id']] ?? null) : null;
$resumeAt = (int) ($selectedProgress['last_position_seconds'] ?? 0);
$maxWatchedSeconds = (int) max($selectedProgress['watched_seconds'] ?? 0, $resumeAt);
$currentVideoCompleted = !empty($selectedProgress['completed_at']);
$nextVideoUrl = $nextVideo ? path_url('cursos/' . $course['slug'] . '/aprender?video=' . $nextVideo['id'] . '&autoplay=1') : '';
$examUrl = !$nextVideo && $selectedVideo && ($selectedVideo['video_type'] ?? 'main') === 'main'
    ? path_url('cursos/' . $course['slug'] . '/examen')
    : '';
$mainVideoAccessible = static function (array $video) use ($course): bool {
    if (($video['video_type'] ?? 'main') !== 'main') {
        return true;
    }

    foreach ($course['main_videos'] as $previous) {
        if ((int) $previous['order_index'] >= (int) $video['order_index']) {
            break;
        }

        if (empty($course['progress_by_video'][$previous['id']]['completed_at'])) {
            return false;
        }
    }

    return true;
};

if ($autoplay && $isEmbeddedFrame && $selectedUrl) {
    $separator = str_contains($selectedUrl, '?') ? '&' : '?';
    if (str_contains((string) $selectedUrl, 'vimeo')) {
        $selectedUrl .= $separator . 'autoplay=1';
    } else {
        $selectedUrl .= $separator . 'autoplay=1&rel=0';
    }
}
?>
<div class="dashboard">
    <aside class="sidebar">
        <?php require base_path('app/Views/components/dashboard_sidebar.php'); ?>
    </aside>

    <section class="dashboard-main">
        <div class="split" style="margin-bottom:1rem;">
            <div>
                <h1 class="section-title"><?= e($course['title']) ?></h1>
                <p class="muted"><?= e($course['subtitle']) ?></p>
            </div>
            <a class="btn btn-secondary" href="<?= path_url('cursos/' . $course['slug'] . '/examen') ?>">Ir al examen final</a>
        </div>

        <div class="panel">
            <div class="split">
                <div>
                    <strong>Avance del curso</strong>
                    <div class="muted" data-course-progress-label><?= (int) $course['enrollment']['progress_percent'] ?>% completado</div>
                </div>
                <span class="badge <?= $course['enrollment']['status'] === 'passed' ? 'success' : ($course['enrollment']['status'] === 'failed' ? 'danger' : 'neutral') ?>">
                    <?= e(enrollment_status_label($course['enrollment']['status'])) ?>
                </span>
            </div>
            <div class="progress" style="margin-top:1rem;">
                <span style="width: <?= (int) $course['enrollment']['progress_percent'] ?>%" data-course-progress-bar></span>
            </div>
        </div>

        <div class="grid grid-2" style="margin-top:1rem;">
            <div class="panel">
                <h2><?= e($selectedVideo['title'] ?? 'Selecciona un video') ?></h2>
                <p class="muted"><?= e($selectedVideo['short_description'] ?? '') ?></p>
                <?php if ($selectedVideo): ?>
                    <?php if ($isEmbeddedFrame): ?>
                        <iframe class="embed-frame" src="<?= e($selectedUrl) ?>" allowfullscreen></iframe>
                    <?php else: ?>
                        <video
                            class="video-player"
                            controls
                            controlsList="nodownload noplaybackrate"
                            disablePictureInPicture
                            data-video-player
                            data-resume-seconds="<?= $resumeAt ?>"
                            data-max-watched-seconds="<?= $maxWatchedSeconds ?>"
                            data-autoplay="<?= $autoplay ? '1' : '0' ?>"
                            data-locked-playback="1"
                            <?= $autoplay ? 'autoplay' : '' ?>
                        >
                            <source src="<?= e($selectedUrl) ?>">
                        </video>
                    <?php endif; ?>

                    <form
                        class="hidden"
                        data-progress-form
                        data-auto-progress-form
                        data-next-video-url="<?= e($nextVideoUrl) ?>"
                        data-current-video-id="<?= (int) $selectedVideo['id'] ?>"
                        method="POST"
                        action="<?= path_url('cursos/' . $course['slug'] . '/progreso') ?>"
                    >
                        <?= csrf_field() ?>
                        <input type="hidden" name="video_id" value="<?= (int) $selectedVideo['id'] ?>">
                        <input type="hidden" name="last_position_seconds" value="<?= $resumeAt ?>">
                        <input type="hidden" name="duration_seconds" value="0">
                        <input type="hidden" name="completed" value="0">
                    </form>
                    <div class="alert info" style="margin-top:1rem;">
                        <div>
                            <strong>Avance automático protegido.</strong>
                            <div class="muted">
                                <?= $isEmbeddedFrame
                                    ? 'En videos embebidos el avance se conserva, pero el control estricto anti-adelanto aplica en videos alojados directamente en la plataforma.'
                                    : 'No puedes adelantar el video. El sistema valida el progreso y solo al terminar se habilita el botón para continuar.' ?>
                            </div>
                        </div>
                    </div>
                    <div class="alert warning hidden" style="margin-top:1rem;" data-video-guard-alert>
                        <div>
                            <strong>Adelanto bloqueado.</strong>
                            <div class="muted" data-video-guard-text>Debes reproducir el video en orden para desbloquear el siguiente paso.</div>
                        </div>
                    </div>
                    <?php if ($nextVideoUrl || $examUrl): ?>
                        <div class="video-continue-panel <?= $currentVideoCompleted ? '' : 'hidden' ?>" data-video-continue-panel>
                            <div>
                                <strong><?= $nextVideoUrl ? 'Siguiente video disponible' : 'Curso completado' ?></strong>
                                <div class="muted" data-video-continue-copy>
                                    <?= $currentVideoCompleted
                                        ? ($nextVideoUrl ? 'Ya puedes continuar con el siguiente contenido.' : 'Ya puedes continuar al examen final.')
                                        : 'Este botón se activará cuando llegues al final del video.' ?>
                                </div>
                            </div>
                            <a
                                class="btn btn-primary"
                                href="<?= e($nextVideoUrl ?: $examUrl) ?>"
                                data-video-continue-button
                            >
                                <?= $nextVideoUrl ? 'Continuar al siguiente video' : 'Ir al examen final' ?>
                            </a>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

            <div class="panel">
                <h2>Temario</h2>
                <ul class="list-clean">
                    <?php foreach ($course['main_videos'] as $video): ?>
                        <?php $progress = $course['progress_by_video'][$video['id']] ?? null; ?>
                        <?php $canOpenVideo = $mainVideoAccessible($video); ?>
                        <li class="card course-outline-item <?= (int) ($selectedVideo['id'] ?? 0) === (int) $video['id'] ? 'active' : '' ?>" data-outline-video-id="<?= (int) $video['id'] ?>">
                            <div class="split">
                                <div>
                                    <strong><?= (int) $video['order_index'] ?>. <?= e($video['title']) ?></strong>
                                    <div class="muted"><?= e($video['short_description']) ?></div>
                                </div>
                                <div data-outline-slot="<?= (int) $video['id'] ?>">
                                    <?php if (!empty($progress['completed_at'])): ?>
                                        <span class="badge success" data-outline-status="<?= (int) $video['id'] ?>">Completado</span>
                                    <?php elseif (!$canOpenVideo): ?>
                                        <span class="badge warning" data-outline-status="<?= (int) $video['id'] ?>">Bloqueado</span>
                                    <?php else: ?>
                                        <a class="btn btn-soft" href="<?= path_url('cursos/' . $course['slug'] . '/aprender?video=' . $video['id']) ?>"><?= (int) ($selectedVideo['id'] ?? 0) === (int) $video['id'] ? 'Reproduciendo' : 'Abrir' ?></a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <?php if ($course['supplemental_videos']): ?>
                    <h3 style="margin-top:1.5rem;">Videos adicionales</h3>
                    <ul class="list-clean">
                        <?php foreach ($course['supplemental_videos'] as $video): ?>
                            <li class="card split">
                                <div>
                                    <strong><?= e($video['title']) ?></strong>
                                    <div class="muted"><?= e($video['short_description']) ?></div>
                                </div>
                                <a class="btn btn-soft" href="<?= path_url('cursos/' . $course['slug'] . '/aprender?video=' . $video['id']) ?>">Abrir</a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>

        <div class="grid grid-2" style="margin-top:1rem;">
            <div class="panel">
                <h2>Materiales</h2>
                <?php if (!$course['materials']): ?>
                    <div class="empty-state">Todavía no hay materiales cargados.</div>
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
            </div>
            <div class="panel">
                <h2>Evaluación final</h2>
                <p class="section-copy">Debes completar el 100% de los 6 videos principales y obtener 8/10 o más para acreditar el curso y desbloquear tu certificado PDF.</p>
                <a class="btn btn-primary" href="<?= path_url('cursos/' . $course['slug'] . '/examen') ?>">Presentar examen</a>
            </div>
        </div>
    </section>
</div>
