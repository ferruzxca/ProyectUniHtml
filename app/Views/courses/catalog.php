<section class="section-head">
    <div>
        <h1 class="section-title">Catálogo de cursos</h1>
        <p class="section-copy">Explora cursos con enfoque técnico, exámenes finales y acreditación automática.</p>
    </div>
</section>

<section class="panel" style="margin-bottom:1.5rem;">
    <form class="form-grid cols-2" method="GET" action="<?= path_url('catalogo') ?>">
        <div class="field">
            <label for="search">Buscar curso</label>
            <input id="search" name="search" value="<?= e($filters['search'] ?? '') ?>" placeholder="PHP, nube, APK, seguridad...">
        </div>
        <div class="field">
            <label for="category">Categoría</label>
            <select id="category" name="category">
                <option value="">Todas</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= e($category['slug']) ?>" <?= ($filters['category'] ?? '') === $category['slug'] ? 'selected' : '' ?>>
                        <?= e($category['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <button class="btn btn-primary" type="submit">Aplicar filtros</button>
    </form>
</section>

<?php if (!$courses): ?>
    <div class="empty-state">
        <h2>No hay cursos para ese criterio</h2>
        <p class="section-copy">Prueba con otra categoría o un término de búsqueda diferente.</p>
    </div>
<?php else: ?>
    <div class="grid grid-3">
        <?php foreach ($courses as $course): ?>
            <article class="card course-card">
                <div class="course-cover">
                    <img src="<?= e(course_cover_url($course)) ?>" alt="<?= e($course['title']) ?>">
                </div>
                <div class="course-meta">
                    <span class="pill"><?= e($course['category_name']) ?></span>
                    <span class="badge neutral"><?= e($course['estimated_duration']) ?></span>
                </div>
                <div>
                    <h3><?= e($course['title']) ?></h3>
                    <p class="muted"><?= e($course['subtitle']) ?></p>
                </div>
                <div class="meta-row">
                    <span><?= e($course['teacher_name']) ?></span>
                    <span><?= (int) $course['total_students'] ?> inscritos</span>
                </div>
                <a class="btn btn-primary" href="<?= path_url('cursos/' . $course['slug']) ?>">Ver detalle</a>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
