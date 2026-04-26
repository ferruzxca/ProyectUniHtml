<section class="hero">
    <div class="hero-grid">
        <div>
            <span class="eyebrow">Aprende, acredita y avanza</span>
            <h1>
                Formación en línea con una experiencia
                <span class="gradient-text">intensa, visual y memorable</span>
            </h1>
            <p class="lead">
                UniVNube reúne cursos inmersivos, avance vivo, exámenes finales, certificados elegantes y una experiencia móvil clara en una plataforma diseñada para verse poderosa desde el primer segundo.
            </p>
            <div class="hero-actions">
                <a class="btn btn-primary" href="<?= path_url('registro') ?>">Comenzar como estudiante</a>
                <a class="btn btn-secondary" href="<?= path_url('catalogo') ?>">Explorar catálogo</a>
            </div>
            <div class="hero-metrics">
                <div class="metric">
                    <strong><?= count($featuredCourses) ?></strong>
                    <span>Cursos destacados listos para acreditación</span>
                </div>
                <div class="metric">
                    <strong>3 roles</strong>
                    <span>Estudiante, profesor y super administrador</span>
                </div>
                <div class="metric">
                    <strong>10 preguntas</strong>
                    <span>Examen final exacto por curso</span>
                </div>
                <div class="metric">
                    <strong>6 videos</strong>
                    <span>Estructura principal obligatoria por curso</span>
                </div>
            </div>
        </div>

        <div class="hero-card hero-visual-card">
            <img class="hero-art" src="<?= asset('images/hero-neon-campus.svg') ?>" alt="Vista visual de la plataforma UniVNube">
            <div class="hero-floating-card hero-floating-top">
                <strong>Experiencia inmersiva</strong>
                <span>Seguimiento, logros y evaluación inmediata</span>
            </div>
            <div class="hero-floating-card hero-floating-bottom">
                <strong>Certificados premium</strong>
                <span>Descarga directa y folio único</span>
            </div>
            <div class="split">
                <span class="pill">Aprendizaje en tiempo real</span>
                <span class="badge success">Activa</span>
            </div>
            <div class="card" style="margin-top:1rem;">
                <h3>Ritmo, claridad y presencia</h3>
                <p class="muted">
                    Cada flujo fue pensado para sentirse directo: descubrir, inscribirse, avanzar, aprobar y descargar evidencia académica sin fricción.
                </p>
            </div>
            <div class="grid grid-2" style="margin-top:1rem;">
                <div class="card">
                    <strong>Catálogo vivo</strong>
                    <p class="muted">Filtros claros, portadas con carácter y detalle rico.</p>
                </div>
                <div class="card">
                    <strong>Paneles con pulso</strong>
                    <p class="muted">Actividad, avance y desempeño en un solo vistazo.</p>
                </div>
            </div>
            <?php if ($apk): ?>
                <div class="card" style="margin-top:1rem;">
                    <div class="split">
                        <div>
                            <strong>APK Android actual</strong>
                            <div class="muted">Versión <?= e($apk['version']) ?></div>
                        </div>
                        <a class="btn btn-primary" href="<?= path_url('apk') ?>">Ver app</a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="section">
    <div class="section-head">
        <div>
            <h2 class="section-title">Una plataforma con más presencia visual</h2>
            <p class="section-copy">Más color, más energía y más señales de progreso para que la experiencia se sienta viva en cada recorrido.</p>
        </div>
    </div>
    <div class="grid grid-2">
        <article class="panel media-panel">
            <div class="media-visual media-visual-lg">
                <img src="<?= asset('images/showcase-dashboard.svg') ?>" alt="Dashboard visual de UniVNube">
            </div>
            <h3>Paneles con lectura inmediata</h3>
            <p class="muted">Estadísticas, actividad y continuidad del aprendizaje con una presentación mucho más visual y contemporánea.</p>
        </article>
        <article class="panel media-panel">
            <div class="media-visual media-visual-lg">
                <img src="<?= asset('images/showcase-certificates.svg') ?>" alt="Vista de certificados de UniVNube">
            </div>
            <h3>Certificados más presentables</h3>
            <p class="muted">Documentos con personalidad visual, bloques de información claros y una identidad más fuerte para la práctica.</p>
        </article>
    </div>
</section>

<section class="section">
    <div class="section-head">
        <div>
            <h2 class="section-title">Cursos destacados</h2>
            <p class="section-copy">Contenido profesional con estructura clara, materiales descargables, examen final y certificado automático al aprobar.</p>
        </div>
        <a class="btn btn-secondary" href="<?= path_url('catalogo') ?>">Ver catálogo completo</a>
    </div>
    <div class="grid grid-3">
        <?php foreach ($featuredCourses as $course): ?>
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
                    <span>Profesor: <?= e($course['teacher_name']) ?></span>
                    <span>Alumnos: <?= (int) $course['total_students'] ?></span>
                </div>
                <a class="btn btn-primary" href="<?= path_url('cursos/' . $course['slug']) ?>">Ver detalle</a>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<section class="section">
    <div class="section-head">
        <div>
            <h2 class="section-title">Beneficios del sistema</h2>
            <p class="section-copy">La plataforma fue diseñada para verse premium, operar con estabilidad real y sostener una experiencia consistente en cada recorrido.</p>
        </div>
    </div>
    <div class="grid grid-4">
        <div class="feature-card">
            <div class="feature-icon">01</div>
            <h3>Aprendizaje con intensidad</h3>
            <p class="muted">Interfaz más contrastada, visualmente más rica y preparada para mantener la atención.</p>
        </div>
        <div class="feature-card">
            <div class="feature-icon">02</div>
            <h3>Control por roles</h3>
            <p class="muted">Experiencias especializadas para estudiantes, profesores y administración central.</p>
        </div>
        <div class="feature-card">
            <div class="feature-icon">03</div>
            <h3>Certificación automática</h3>
            <p class="muted">PDF profesional emitido al aprobar con folio único, estética mejorada y descarga inmediata.</p>
        </div>
        <div class="feature-card">
            <div class="feature-icon">04</div>
            <h3>Experiencia móvil</h3>
            <p class="muted">Zona de APK visible, instrucciones claras y una lectura cómoda también desde Android.</p>
        </div>
    </div>
</section>

<section class="section">
    <div class="grid grid-2">
        <div class="panel media-panel">
            <div class="media-visual">
                <img src="<?= asset('images/showcase-mobile.svg') ?>" alt="Experiencia móvil de UniVNube">
            </div>
            <h2 class="section-title">Para profesores</h2>
            <p class="section-copy">Crea cursos, carga portadas, define objetivos, ordena los 6 videos principales, agrega contenido adicional y configura el examen final completo desde una sola interfaz.</p>
            <ul class="list-clean">
                <li>CRUD de videos con orden consistente</li>
                <li>Materiales descargables por curso</li>
                <li>Publicación, borrador y archivo</li>
                <li>Estadísticas de avance y aprobación</li>
            </ul>
        </div>
        <div class="panel">
            <h2 class="section-title">Para estudiantes que quieren ritmo</h2>
            <p class="section-copy">Inscripción simple, continuidad del avance, examen final con resultado inmediato y acceso posterior a constancias y evidencias.</p>
            <ul class="list-clean">
                <li>Continuar justo donde se quedó</li>
                <li>Progreso claro por curso</li>
                <li>Certificados descargables al aprobar</li>
                <li>Acceso cómodo desde móvil</li>
            </ul>
        </div>
    </div>
</section>

<section class="section">
    <div class="section-head">
        <div>
            <h2 class="section-title">Preguntas frecuentes</h2>
        </div>
    </div>
    <div class="grid grid-2">
        <div class="card">
            <strong>¿Cómo se acredita un curso?</strong>
            <p class="muted">El estudiante completa los 6 videos principales, presenta el examen final de 10 preguntas y aprueba con 8/10 o más.</p>
        </div>
        <div class="card">
            <strong>¿Puedo usarla desde el celular?</strong>
            <p class="muted">Sí. La interfaz está adaptada para móvil, tablet y escritorio, incluyendo acceso a la APK Android.</p>
        </div>
        <div class="card">
            <strong>¿Los profesores pueden reemplazar videos?</strong>
            <p class="muted">Sí. Los 6 slots principales mantienen su orden obligatorio y permiten reemplazo sin romper la estructura.</p>
        </div>
        <div class="card">
            <strong>¿Se guarda mi avance?</strong>
            <p class="muted">Sí. El sistema registra avance, intento de examen, resultado y disponibilidad del certificado correspondiente.</p>
        </div>
    </div>
</section>
