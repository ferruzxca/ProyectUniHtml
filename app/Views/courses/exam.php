<div class="dashboard">
    <aside class="sidebar">
        <?php require base_path('app/Views/components/dashboard_sidebar.php'); ?>
    </aside>
    <section class="dashboard-main">
        <div class="panel">
            <div class="split">
                <div>
                    <h1 class="section-title"><?= e($exam['title']) ?></h1>
                    <p class="section-copy"><?= e($course['title']) ?> | <?= e($exam['description']) ?></p>
                </div>
                <div class="meta-row">
                    <span class="pill">Intentos usados: <?= (int) $summary['total'] ?>/<?= (int) $summary['allowed'] ?></span>
                    <span class="pill">Restantes: <?= (int) $summary['remaining'] ?></span>
                </div>
            </div>

            <?php if ($summary['latest'] && $summary['latest']['result'] === 'passed'): ?>
                <div class="alert success" style="margin-top:1rem;">
                    <span>Ya aprobaste este examen con <?= (float) $summary['latest']['score'] ?>/10.</span>
                </div>
            <?php elseif ($summary['remaining'] <= 0): ?>
                <div class="alert error" style="margin-top:1rem;">
                    <span>Ya no tienes intentos disponibles para este curso.</span>
                </div>
            <?php else: ?>
                <form class="form-grid" method="POST" action="<?= path_url('cursos/' . $course['slug'] . '/examen') ?>" style="margin-top:1.5rem;">
                    <?= csrf_field() ?>
                    <?php foreach ($exam['questions'] as $question): ?>
                        <div class="card">
                            <strong><?= (int) $question['order_index'] ?>. <?= e($question['question_text']) ?></strong>
                            <div class="form-grid" style="margin-top:1rem;">
                                <?php foreach ($question['options'] as $option): ?>
                                    <label class="card" style="padding:0.9rem;">
                                        <input type="radio" name="answers[<?= (int) $question['id'] ?>]" value="<?= e($option['option_label']) ?>" required>
                                        <?= strtoupper($option['option_label']) ?>. <?= e($option['option_text']) ?>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <button class="btn btn-primary" type="submit">Enviar examen</button>
                </form>
            <?php endif; ?>
        </div>
    </section>
</div>

