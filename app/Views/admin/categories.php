<div class="dashboard">
    <aside class="sidebar">
        <?php require base_path('app/Views/components/dashboard_sidebar.php'); ?>
    </aside>
    <section class="dashboard-main">
        <div class="grid grid-2">
            <div class="panel">
                <h1 class="section-title">Nueva categoría</h1>
                <form class="form-grid" method="POST" action="<?= path_url('admin/categorias') ?>">
                    <?= csrf_field() ?>
                    <div class="field"><label>Nombre</label><input name="name" required></div>
                    <div class="field"><label>Descripción</label><textarea name="description"></textarea></div>
                    <div class="field"><label>Color</label><input name="color" value="#7c3aed"></div>
                    <div class="field"><label>Icono</label><input name="icon" value="Nube"></div>
                    <button class="btn btn-primary" type="submit">Crear categoría</button>
                </form>
            </div>

            <div class="panel">
                <h2>Categorías existentes</h2>
                <ul class="list-clean">
                    <?php foreach ($categories as $category): ?>
                        <li class="card">
                            <form class="form-grid" method="POST" action="<?= path_url('admin/categorias/' . $category['id'] . '/actualizar') ?>">
                                <?= csrf_field() ?>
                                <div class="field"><label>Nombre</label><input name="name" value="<?= e($category['name']) ?>" required></div>
                                <div class="field"><label>Descripción</label><textarea name="description"><?= e($category['description']) ?></textarea></div>
                                <div class="form-grid cols-2">
                                    <div class="field"><label>Color</label><input name="color" value="<?= e($category['color']) ?>"></div>
                                    <div class="field"><label>Icono</label><input name="icon" value="<?= e($category['icon']) ?>"></div>
                                </div>
                                <div class="toolbar">
                                    <button class="btn btn-primary" type="submit">Actualizar</button>
                                </div>
                            </form>
                            <form method="POST" action="<?= path_url('admin/categorias/' . $category['id'] . '/eliminar') ?>" style="margin-top:0.8rem;">
                                <?= csrf_field() ?>
                                <button class="btn btn-danger" type="submit">Eliminar</button>
                            </form>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </section>
</div>

