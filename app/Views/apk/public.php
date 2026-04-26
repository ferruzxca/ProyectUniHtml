<section class="hero" style="padding-top:1rem;">
    <div class="hero-grid">
        <div>
            <span class="eyebrow">App Android oficial</span>
            <h1>Descarga la <span class="gradient-text">APK de UniVNube</span></h1>
            <p class="lead">Acceso móvil más claro, visual y premium para estudiantes y profesores desde Android. Esta descarga está optimizada para instalarse desde Chrome en Android.</p>
            <?php if ($apk): ?>
                <div class="hero-actions">
                    <?php if (!empty($apk['download_ready']) && !empty($apk['download_url']) && !empty($isAndroidChrome)): ?>
                        <a class="btn btn-primary" href="<?= e($apk['download_url']) ?>">Descargar APK</a>
                    <?php elseif (!empty($apk['download_ready']) && !empty($apk['download_url'])): ?>
                        <span class="btn btn-secondary" aria-disabled="true">Abre esta página en Chrome para Android</span>
                    <?php else: ?>
                        <span class="btn btn-secondary" aria-disabled="true">APK pendiente de carga</span>
                    <?php endif; ?>
                    <span class="pill">Versión <?= e($apk['version']) ?></span>
                    <span class="pill">Actualizada <?= e(format_date($apk['released_at'])) ?></span>
                </div>
                <?php if (empty($isAndroidChrome)): ?>
                    <p class="muted" style="margin-top:0.8rem;">Para descargar e instalar la APK nueva, abre esta página desde Chrome en un dispositivo Android.</p>
                <?php endif; ?>
                <?php if (!empty($apk['download_issue'])): ?>
                    <p class="muted" style="margin-top:0.8rem;"><?= e($apk['download_issue']) ?></p>
                <?php endif; ?>
                <div class="hero-metrics">
                    <div class="metric">
                        <strong><?= e($apk['version']) ?></strong>
                        <span>Release activa</span>
                    </div>
                    <div class="metric">
                        <strong><?= e(format_bytes(isset($apk['file_size']) ? (int) $apk['file_size'] : 0)) ?></strong>
                        <span>Peso reportado</span>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        <div class="hero-card hero-visual-card">
            <img class="hero-art" src="<?= asset('images/showcase-mobile.svg') ?>" alt="Vista móvil de UniVNube en Android">
            <div class="hero-floating-card hero-floating-top">
                <strong>Instalación guiada</strong>
                <span>Paso a paso claro desde Android y Chrome.</span>
            </div>
            <div class="hero-floating-card hero-floating-bottom">
                <strong>Notas visibles</strong>
                <span>Versión, mejoras y cambios antes de descargar.</span>
            </div>
        </div>
    </div>
</section>

<section class="grid grid-2">
    <div class="panel">
        <h2>Cómo instalar en Android</h2>
        <div class="list-clean" style="margin-top:1rem;">
            <div class="card">1. Abre esta página desde Chrome en tu dispositivo Android.</div>
            <div class="card">2. Abre el archivo desde Chrome o el gestor de descargas.</div>
            <div class="card">3. Autoriza la instalación desde fuentes externas si Android lo solicita.</div>
            <div class="card">4. Finaliza la instalación y abre UniVNube.</div>
        </div>
    </div>
    <div class="panel media-panel">
        <div class="media-visual media-visual-lg">
            <img src="<?= asset('images/showcase-dashboard.svg') ?>" alt="Panel móvil y dashboard de UniVNube">
        </div>
        <h2>Experiencia móvil mejorada</h2>
        <p class="section-copy">Botones más visibles, áreas táctiles más cómodas, información resumida y una experiencia consistente entre escritorio, tablet y celular.</p>
    </div>
</section>

<section class="panel" style="margin-top:1rem;">
    <div class="split">
        <div>
            <h2>Historial de versiones</h2>
            <p class="muted">Trazabilidad reciente de la APK pública.</p>
        </div>
        <span class="pill">Android / Chrome</span>
    </div>
    <div class="grid grid-2" style="margin-top:1rem;">
        <?php foreach ($history as $version): ?>
            <div class="card">
                <div class="split">
                    <strong>v<?= e($version['version']) ?></strong>
                    <span class="badge neutral"><?= e(format_date($version['released_at'])) ?></span>
                </div>
                <p class="muted"><?= e($version['release_notes']) ?></p>
                <div class="meta-row">
                    <span class="pill"><?= e($version['download_type'] === 'file' ? 'Archivo' : 'Enlace') ?></span>
                    <span class="pill"><?= e(format_bytes(isset($version['file_size']) ? (int) $version['file_size'] : 0)) ?></span>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>
