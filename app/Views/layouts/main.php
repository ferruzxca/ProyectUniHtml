<?php
$currentUser = user();
$path = request()->path();
$isWorkspace = $currentUser && (
    str_starts_with($path, 'dashboard')
    || str_starts_with($path, 'profesor')
    || str_starts_with($path, 'admin')
    || str_starts_with($path, 'perfil')
    || str_starts_with($path, 'mis-cursos')
    || str_starts_with($path, 'mis-certificados')
);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e(($title ?? config('app.name')) . ' | ' . config('app.name')) ?></title>
    <meta name="description" content="Plataforma educativa premium con cursos, evaluaciones, certificados y experiencia inmersiva.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&family=Space+Grotesk:wght@500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body>
    <div class="page-shell">
        <header class="topbar">
            <div class="container topbar-inner">
                <a class="brand" href="<?= path_url('') ?>">
                    <span class="brand-mark">UV</span>
                    <span><?= e(config('app.name')) ?></span>
                </a>

                <button class="btn btn-secondary mobile-menu-toggle" type="button" data-mobile-menu-toggle>
                    Menú
                </button>

                <nav class="nav-links" data-mobile-menu>
                    <a class="nav-link <?= $path === '/' ? 'active' : '' ?>" href="<?= path_url('') ?>">Inicio</a>
                    <a class="nav-link <?= str_starts_with($path, 'catalogo') || str_starts_with($path, 'cursos') ? 'active' : '' ?>" href="<?= path_url('catalogo') ?>">Cursos</a>
                    <a class="nav-link <?= str_starts_with($path, 'apk') ? 'active' : '' ?>" href="<?= path_url('apk') ?>">APK Android</a>
                    <?php if ($currentUser): ?>
                        <a class="nav-link <?= str_starts_with($path, 'dashboard') ? 'active' : '' ?>" href="<?= path_url('dashboard') ?>">Dashboard</a>
                    <?php endif; ?>
                </nav>

                <div class="nav-actions">
                    <?php if ($currentUser): ?>
                        <a class="btn btn-soft" href="<?= path_url('perfil') ?>">
                            <?= e($currentUser['first_name']) ?>
                        </a>
                        <form method="POST" action="<?= path_url('logout') ?>">
                            <?= csrf_field() ?>
                            <button class="btn btn-secondary" type="submit">Cerrar sesión</button>
                        </form>
                    <?php else: ?>
                        <a class="btn btn-secondary" href="<?= path_url('login') ?>">Ingresar</a>
                        <a class="btn btn-primary" href="<?= path_url('registro') ?>">Crear cuenta</a>
                    <?php endif; ?>
                </div>
            </div>
        </header>

        <main class="<?= $isWorkspace ? 'workspace-shell' : 'container section' ?>">
            <?php require base_path('app/Views/components/flash.php'); ?>
            <?= $content ?>
        </main>

        <footer class="footer">
            <div class="container footer-grid">
                <div>
                    <div class="brand">
                        <span class="brand-mark">UV</span>
                        <span><?= e(config('app.name')) ?></span>
                    </div>
                    <p class="section-copy">
                        Formación visual, intensa y profesional para estudiantes, profesores y operación académica.
                    </p>
                </div>
                <div>
                    <strong>Accesos</strong>
                    <ul class="list-clean">
                        <li><a href="<?= path_url('catalogo') ?>">Catálogo</a></li>
                        <li><a href="<?= path_url('apk') ?>">Descarga APK</a></li>
                        <li><a href="<?= path_url('login') ?>">Iniciar sesión</a></li>
                    </ul>
                </div>
                <div>
                    <strong>Experiencia</strong>
                    <ul class="list-clean">
                        <li>Rutas de aprendizaje dinámicas</li>
                        <li>Certificados descargables</li>
                        <li>Contenido móvil y APK</li>
                    </ul>
                </div>
            </div>
        </footer>
    </div>

    <script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>
