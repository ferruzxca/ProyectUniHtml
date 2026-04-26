<?php
$currentPath = request()->path();
$items = match (user()['role_slug'] ?? 'student') {
    'student' => [
        ['href' => '/dashboard', 'label' => 'Resumen'],
        ['href' => '/mis-cursos', 'label' => 'Mis cursos'],
        ['href' => '/mis-certificados', 'label' => 'Certificados'],
        ['href' => '/perfil', 'label' => 'Perfil'],
    ],
    'teacher' => [
        ['href' => '/dashboard', 'label' => 'Resumen'],
        ['href' => '/profesor/cursos', 'label' => 'Cursos'],
        ['href' => '/perfil', 'label' => 'Perfil'],
    ],
    default => [
        ['href' => '/admin', 'label' => 'Dashboard'],
        ['href' => '/admin/usuarios', 'label' => 'Usuarios'],
        ['href' => '/admin/cursos', 'label' => 'Cursos'],
        ['href' => '/admin/categorias', 'label' => 'Categorías'],
        ['href' => '/admin/recursos', 'label' => 'Recursos'],
        ['href' => '/admin/apk', 'label' => 'APK'],
        ['href' => '/admin/reportes', 'label' => 'Reportes'],
        ['href' => '/perfil', 'label' => 'Perfil'],
    ],
};
?>
<div class="brand">
    <span class="brand-mark"><?= strtoupper(substr(user()['role_slug'], 0, 1)) ?></span>
    <span><?= e(match (user()['role_slug']) {
        'student' => 'Panel del estudiante',
        'teacher' => 'Panel del profesor',
        default => 'Panel administrativo',
    }) ?></span>
</div>
<p class="muted" style="margin-top:0.75rem;">
    <?= e(user()['first_name'] . ' ' . user()['last_name']) ?>
</p>
<nav class="sidebar-nav">
    <?php foreach ($items as $item): ?>
        <?php $active = str_starts_with('/' . trim($currentPath, '/'), $item['href']); ?>
        <a class="sidebar-link <?= $active ? 'active' : '' ?>" href="<?= path_url(ltrim($item['href'], '/')) ?>">
            <?= e($item['label']) ?>
        </a>
    <?php endforeach; ?>
</nav>
