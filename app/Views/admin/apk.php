<?php $stats = $overview['stats']; ?>
<div class="dashboard dashboard-admin">
    <aside class="sidebar">
        <?php require base_path('app/Views/components/dashboard_sidebar.php'); ?>
    </aside>
    <section class="dashboard-main dashboard-main-wide">
        <div class="panel admin-hero-panel">
            <div class="split admin-hero-split">
                <div>
                    <span class="eyebrow">Distribución Android</span>
                    <h1 class="section-title">Centro APK y experiencia móvil</h1>
                    <p class="section-copy">Administra la versión pública, las notas de release y el acceso móvil visible desde Android con una presentación más clara y premium.</p>
                </div>
                <div class="hero-metrics admin-hero-metrics">
                    <div class="metric"><strong><?= e($apk['version'] ?? '0.0.0') ?></strong><span>Versión pública</span></div>
                    <div class="metric"><strong><?= count($history) ?></strong><span>Releases en historial</span></div>
                    <div class="metric"><strong><?= (int) ($stats['total_students'] ?? 0) ?></strong><span>Usuarios objetivo</span></div>
                    <div class="metric"><strong><?= (int) ($stats['total_active_resources'] ?? 0) ?></strong><span>Recursos activos</span></div>
                </div>
            </div>
        </div>

        <div class="grid grid-2 admin-grid-top" style="margin-top:1rem;">
            <div class="panel">
                <h2>Actualizar versión APK</h2>
                <form class="form-grid cols-2" method="POST" action="<?= path_url('admin/apk') ?>" enctype="multipart/form-data" style="margin-top:1rem;">
                    <?= csrf_field() ?>
                    <div class="field"><label>Versión</label><input name="version" value="<?= e($apk['version'] ?? '') ?>" required></div>
                    <div class="field"><label>Fecha de actualización</label><input name="released_at" type="date" value="<?= e($apk['released_at'] ?? date('Y-m-d')) ?>" required></div>
                    <div class="field">
                        <label>Tipo de descarga</label>
                        <select name="download_type">
                            <option value="link" <?= ($apk['download_type'] ?? 'link') === 'link' ? 'selected' : '' ?>>Enlace externo</option>
                            <option value="file" <?= ($apk['download_type'] ?? '') === 'file' ? 'selected' : '' ?>>Archivo APK subido</option>
                        </select>
                    </div>
                    <div class="field"><label>Enlace</label><input name="external_url" value="<?= e($apk['external_url'] ?? '') ?>" placeholder="https://..."></div>
                    <div class="field"><label>Archivo APK</label><input type="file" name="apk_file" accept=".apk,application/vnd.android.package-archive"></div>
                    <div class="field"><label>Tamaño actual</label><input value="<?= e(format_bytes(isset($apk['file_size']) ? (int) $apk['file_size'] : 0)) ?>" readonly></div>
                    <div class="field" style="grid-column:1 / -1;"><label>Notas de versión</label><textarea name="release_notes"><?= e($apk['release_notes'] ?? '') ?></textarea></div>
                    <button class="btn btn-primary" type="submit" style="grid-column:1 / -1;">Publicar versión actual</button>
                </form>
            </div>

            <div class="panel media-panel">
                <div class="media-visual media-visual-lg">
                    <img src="<?= asset('images/showcase-mobile.svg') ?>" alt="Vista móvil de UniVNube">
                </div>
                <div class="split">
                    <div>
                        <h2>Experiencia móvil actual</h2>
                        <p class="section-copy">Refuerza la descarga con instrucciones claras, notas visibles y un acceso limpio desde Android y Chrome.</p>
                    </div>
                    <a class="btn btn-primary" href="<?= path_url('apk') ?>">Ver página pública</a>
                </div>
                <?php if ($apk): ?>
                    <div class="card" style="margin-top:1rem;">
                        <span class="pill">Versión <?= e($apk['version']) ?></span>
                        <p class="muted">Actualizada el <?= format_date($apk['released_at']) ?></p>
                        <p class="section-copy"><?= nl2br(e($apk['release_notes'])) ?></p>
                        <?php if ($apk['download_type'] === 'link'): ?>
                            <a class="btn btn-soft" href="<?= e($apk['external_url']) ?>" target="_blank" rel="noopener">Abrir enlace</a>
                        <?php elseif ($apk['file_path']): ?>
                            <a class="btn btn-soft" href="<?= file_url($apk['file_path']) ?>" target="_blank" rel="noopener">Descargar archivo</a>
                        <?php endif; ?>
                        <?php if (($apk['download_type'] ?? '') === 'link' && str_contains((string) ($apk['external_url'] ?? ''), '/apk/app-univnube.apk')): ?>
                            <div class="alert info" style="margin-top:1rem;">
                                <span>La versión actual apunta a una URL antigua sin archivo real. Sube un APK desde este panel o reemplaza el enlace.</span>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="panel" style="margin-top:1rem;">
            <div class="split">
                <div>
                    <h2>Historial de publicaciones APK</h2>
                    <p class="muted">Control de versiones recientes para validar la distribución móvil.</p>
                </div>
                <span class="pill">Android listo</span>
            </div>
            <div class="table-wrap" style="margin-top:1rem;">
                <table class="table-compact table-admin">
                    <thead>
                        <tr>
                            <th>Versión</th>
                            <th>Tipo</th>
                            <th>Fecha</th>
                            <th>Tamaño</th>
                            <th>Notas</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($history as $version): ?>
                            <tr>
                                <td><strong>v<?= e($version['version']) ?></strong></td>
                                <td><?= e($version['download_type'] === 'file' ? 'Archivo' : 'Enlace') ?></td>
                                <td><?= e(format_date($version['released_at'])) ?></td>
                                <td><?= e(format_bytes(isset($version['file_size']) ? (int) $version['file_size'] : 0)) ?></td>
                                <td><?= e($version['release_notes']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</div>
