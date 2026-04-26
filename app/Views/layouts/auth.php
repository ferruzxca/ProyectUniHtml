<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e(($title ?? 'Acceso') . ' | ' . config('app.name')) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&family=Space+Grotesk:wght@500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body>
    <div class="auth-shell">
        <div class="auth-card">
            <div class="stack" style="justify-content:space-between; align-items:center; margin-bottom:1rem;">
                <a class="brand" href="<?= path_url('') ?>">
                    <span class="brand-mark">UV</span>
                    <span><?= e(config('app.name')) ?></span>
                </a>
                <a class="btn btn-secondary" href="<?= path_url('') ?>">Volver</a>
            </div>
            <?php require base_path('app/Views/components/flash.php'); ?>
            <?= $content ?>
        </div>
    </div>
    <script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>

