SET NAMES utf8mb4;

INSERT INTO roles (id, slug, name, created_at, updated_at) VALUES
(1, 'student', 'Estudiante', NOW(), NOW()),
(2, 'teacher', 'Profesor', NOW(), NOW()),
(3, 'admin', 'Super Administrador', NOW(), NOW());

INSERT INTO users (id, role_id, first_name, last_name, email, password_hash, phone, bio, status, last_login_at, created_at, updated_at) VALUES
(1, 3, 'Raul', 'Ferruzca', 'admin@univnube.test', '$2y$12$VEjxhzHPDxbrnMSnQnyfCeg4Ecuq5513LC2ZLwhEhIHJwSDmLpHsS', '5551000001', 'Administrador global de la plataforma UniVNube.', 'active', NOW(), NOW(), NOW()),
(2, 2, 'Laura', 'Mendoza', 'profesor@univnube.test', '$2y$12$GPiEbfm1WsznH1WwPzv7Su.ZA69o9WKMoBRRx0QpXLhQHmQF2Aix6', '5551000002', 'Especialista en computo en la nube y arquitecturas escalables.', 'active', NOW(), NOW(), NOW()),
(3, 1, 'Diego', 'Ramirez', 'estudiante@univnube.test', '$2y$12$SGJz6ZSv72NAEBDHf8Q4XedkPN7lge.lWGUqkmahqcZd2qKdPTpsS', '5551000003', 'Estudiante de ingenieria en sistemas y servicios cloud.', 'active', NOW(), NOW(), NOW()),
(4, 2, 'Mariana', 'Soto', 'profesora2@univnube.test', '$2y$12$GPiEbfm1WsznH1WwPzv7Su.ZA69o9WKMoBRRx0QpXLhQHmQF2Aix6', '5551000004', 'Docente de automatizacion, DevOps y despliegue continuo.', 'active', NOW(), NOW(), NOW()),
(5, 1, 'Andrea', 'Lopez', 'estudiante2@univnube.test', '$2y$12$SGJz6ZSv72NAEBDHf8Q4XedkPN7lge.lWGUqkmahqcZd2qKdPTpsS', '5551000005', 'Alumna interesada en aplicaciones web y aprendizaje movil.', 'active', NOW(), NOW(), NOW());

INSERT INTO admin_profiles (user_id, department, access_level, created_at, updated_at) VALUES
(1, 'Tecnologia educativa', 'Super administrador', NOW(), NOW());

INSERT INTO teacher_profiles (user_id, professional_title, expertise, experience_years, website, created_at, updated_at) VALUES
(2, 'Mtra. en Arquitectura Cloud', 'AWS, Azure, seguridad y despliegue compartido', 9, 'https://ferruzca.pro', NOW(), NOW()),
(4, 'Ing. DevOps', 'CI/CD, observabilidad y rendimiento web', 7, 'https://ferruzca.pro', NOW(), NOW());

INSERT INTO student_profiles (user_id, institution, career, semester, interests, created_at, updated_at) VALUES
(3, 'Universidad Virtual', 'Ingenieria en Sistemas', '11', 'Cloud, backend PHP, movilidad', NOW(), NOW()),
(5, 'Universidad Virtual', 'Ingenieria en Software', '10', 'UX, frontend y plataformas educativas', NOW(), NOW());

INSERT INTO categories (id, name, slug, description, color, icon, created_at, updated_at) VALUES
(1, 'Computo en la Nube', 'computo-en-la-nube', 'Cursos orientados a infraestructura, despliegue y arquitectura cloud.', '#7c3aed', 'Nube', NOW(), NOW()),
(2, 'Desarrollo Web', 'desarrollo-web', 'Backend, frontend y experiencias premium para web.', '#2563eb', 'Web', NOW(), NOW()),
(3, 'Ciberseguridad', 'ciberseguridad', 'Buenas practicas de seguridad, hardening y proteccion de datos.', '#0ea5e9', 'Escudo', NOW(), NOW()),
(4, 'Movil y APK', 'movil-y-apk', 'Publicacion y distribucion de APK desde entornos educativos.', '#9333ea', 'Android', NOW(), NOW());

INSERT INTO courses (
    id, teacher_id, category_id, title, slug, subtitle, description, cover_path, objectives_text, status,
    estimated_duration, difficulty, featured, sequential_lock, attempts_allowed, published_at, created_at, updated_at
) VALUES
(1, 2, 1, 'Fundamentos de Computo en la Nube', 'fundamentos-de-computo-en-la-nube', 'Dominio operativo de conceptos cloud para despliegue real', 'Aprende los conceptos clave de computo en la nube, infraestructura, elasticidad, despliegue compatible con hosting compartido y buenas practicas de operacion.', NULL, 'Comprender IaaS, PaaS, SaaS\nEvaluar despliegues compatibles con hosting compartido\nDiseñar soluciones seguras y eficientes', 'published', '6 horas', 'Intermedio', 1, 1, 1, NOW(), NOW(), NOW()),
(2, 2, 2, 'PHP y MySQL para Plataformas Educativas', 'php-y-mysql-para-plataformas-educativas', 'Construye productos LMS robustos con stack compatible con Hostinger', 'Curso enfocado en arquitectura MVC, autenticacion segura, dashboards por rol, examenes y certificados PDF.', NULL, 'Modelar base de datos\nAplicar PDO seguro\nConstruir paneles por rol', 'draft', '8 horas', 'Intermedio', 0, 0, 1, NULL, NOW(), NOW()),
(3, 4, 4, 'Distribucion de APK en Plataformas Web', 'distribucion-de-apk-en-plataformas-web', 'Publica APK Android de forma clara y segura desde tu portal', 'Aprende a publicar versiones APK, notas de release, instrucciones de instalacion y controles administrativos.', NULL, 'Gestionar versiones\nDiseñar area de descarga premium\nAdministrar actualizaciones', 'published', '4 horas', 'Basico', 1, 0, 2, NOW(), NOW(), NOW());

INSERT INTO course_videos (
    id, course_id, title, short_description, order_index, slot_key, video_type, duration_minutes, source_type,
    file_path, external_url, thumbnail_path, is_active, created_at, updated_at
) VALUES
(1, 1, 'Introduccion a la nube', 'Panorama general y objetivos del curso.', 1, 'introduccion', 'main', 12, 'external', NULL, 'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/BigBuckBunny.mp4', NULL, 1, NOW(), NOW()),
(2, 1, 'Modulo 1: Modelos de servicio', 'IaaS, PaaS y SaaS en escenarios reales.', 2, 'modulo-1', 'main', 18, 'external', NULL, 'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/ElephantsDream.mp4', NULL, 1, NOW(), NOW()),
(3, 1, 'Modulo 2: Despliegue compatible', 'Buenas practicas para Hostinger y hosting compartido.', 3, 'modulo-2', 'main', 20, 'external', NULL, 'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/Sintel.mp4', NULL, 1, NOW(), NOW()),
(4, 1, 'Modulo 3: Seguridad operativa', 'Sesiones, uploads y endurecimiento basico.', 4, 'modulo-3', 'main', 17, 'external', NULL, 'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/TearsOfSteel.mp4', NULL, 1, NOW(), NOW()),
(5, 1, 'Modulo 4: Monitoreo y escalado', 'Metrica, logs y evolucion tecnica.', 5, 'modulo-4', 'main', 15, 'external', NULL, 'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/ForBiggerJoyrides.mp4', NULL, 1, NOW(), NOW()),
(6, 1, 'Cierre del curso', 'Sintesis y siguientes pasos.', 6, 'cierre', 'main', 10, 'external', NULL, 'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/ForBiggerEscapes.mp4', NULL, 1, NOW(), NOW()),
(7, 1, 'Sesion especial: checklist de despliegue', 'Contenido extra para consolidar el proyecto.', 100, 'extra-a1', 'supplemental', 11, 'external', NULL, 'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/ForBiggerFun.mp4', NULL, 1, NOW(), NOW()),
(8, 3, 'Introduccion a APK', 'Visibilidad y distribucion desde web.', 1, 'introduccion', 'main', 8, 'external', NULL, 'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/BigBuckBunny.mp4', NULL, 1, NOW(), NOW()),
(9, 3, 'Modulo 1: Versionado', 'Control de versiones y notas de release.', 2, 'modulo-1', 'main', 10, 'external', NULL, 'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/ElephantsDream.mp4', NULL, 1, NOW(), NOW()),
(10, 3, 'Modulo 2: Hosting', 'Almacenamiento y seguridad del APK.', 3, 'modulo-2', 'main', 9, 'external', NULL, 'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/Sintel.mp4', NULL, 1, NOW(), NOW()),
(11, 3, 'Modulo 3: UX movil', 'Instalacion desde Android y navegadores.', 4, 'modulo-3', 'main', 12, 'external', NULL, 'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/TearsOfSteel.mp4', NULL, 1, NOW(), NOW()),
(12, 3, 'Modulo 4: Administracion', 'Actualizacion desde panel del super admin.', 5, 'modulo-4', 'main', 9, 'external', NULL, 'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/ForBiggerJoyrides.mp4', NULL, 1, NOW(), NOW()),
(13, 3, 'Cierre y mejores practicas', 'Resumen y checklist de calidad.', 6, 'cierre', 'main', 7, 'external', NULL, 'https://commondatastorage.googleapis.com/gtv-videos-bucket/sample/ForBiggerEscapes.mp4', NULL, 1, NOW(), NOW());

INSERT INTO course_materials (id, course_id, title, file_path, file_size, created_at, updated_at) VALUES
(1, 1, 'Guia de arquitectura cloud.pdf', 'storage/uploads/course-materials/demo-arquitectura-cloud.pdf', 245760, NOW(), NOW()),
(2, 3, 'Checklist de publicacion APK.pdf', 'storage/uploads/course-materials/demo-checklist-apk.pdf', 196608, NOW(), NOW());

INSERT INTO exams (id, course_id, title, description, passing_score, attempts_allowed, created_at, updated_at) VALUES
(1, 1, 'Examen final de nube', 'Evaluacion de 10 preguntas sobre conceptos y despliegue compatible.', 8.00, 1, NOW(), NOW()),
(2, 3, 'Examen final de APK', 'Evaluacion sobre publicacion, seguridad y administracion de APK.', 8.00, 2, NOW(), NOW());

INSERT INTO exam_questions (id, exam_id, question_text, order_index, created_at, updated_at) VALUES
(1, 1, '¿Que modelo de servicio ofrece maquinas virtuales y red configurable?', 1, NOW(), NOW()),
(2, 1, '¿Que practica mejora la seguridad en PHP?', 2, NOW(), NOW()),
(3, 1, '¿Cual es la interfaz recomendada para MySQL en PHP?', 3, NOW(), NOW()),
(4, 1, '¿Que requisito impone este LMS para publicar un curso?', 4, NOW(), NOW()),
(5, 1, '¿Con cuantos aciertos se aprueba el examen final?', 5, NOW(), NOW()),
(6, 1, '¿Que hosting objetivo considera el proyecto?', 6, NOW(), NOW()),
(7, 1, '¿Que tabla guarda el avance por video?', 7, NOW(), NOW()),
(8, 1, '¿Que practica es correcta para contraseñas?', 8, NOW(), NOW()),
(9, 1, '¿Que modulo genera archivos PDF de certificados?', 9, NOW(), NOW()),
(10, 1, '¿Que rol puede administrar la seccion APK?', 10, NOW(), NOW()),
(11, 2, '¿Que dato debe mostrarse en la descarga APK?', 1, NOW(), NOW()),
(12, 2, '¿Que tipo de archivo distribuye Android?', 2, NOW(), NOW()),
(13, 2, '¿Quien administra la version actual del APK?', 3, NOW(), NOW()),
(14, 2, '¿Que se recomienda incluir junto al boton de descarga?', 4, NOW(), NOW()),
(15, 2, '¿Que tecnologia backend usa esta plataforma?', 5, NOW(), NOW()),
(16, 2, '¿Que enfoque de UI se busca?', 6, NOW(), NOW()),
(17, 2, '¿Donde puede vivir el archivo APK?', 7, NOW(), NOW()),
(18, 2, '¿Que practica protege formularios sensibles?', 8, NOW(), NOW()),
(19, 2, '¿Que tipo de despliegue NO es obligatorio?', 9, NOW(), NOW()),
(20, 2, '¿Que panel ve reportes globales?', 10, NOW(), NOW());

INSERT INTO exam_options (question_id, option_label, option_text, is_correct, created_at, updated_at) VALUES
(1, 'a', 'SaaS', 0, NOW(), NOW()), (1, 'b', 'IaaS', 1, NOW(), NOW()), (1, 'c', 'CDN', 0, NOW(), NOW()), (1, 'd', 'DNS', 0, NOW(), NOW()),
(2, 'a', 'Usar consultas preparadas', 1, NOW(), NOW()), (2, 'b', 'Guardar contraseñas en texto plano', 0, NOW(), NOW()), (2, 'c', 'Abrir permisos 777 a todo', 0, NOW(), NOW()), (2, 'd', 'Desactivar validación', 0, NOW(), NOW()),
(3, 'a', 'PDO', 1, NOW(), NOW()), (3, 'b', 'FTP', 0, NOW(), NOW()), (3, 'c', 'SOAP', 0, NOW(), NOW()), (3, 'd', 'jQuery UI', 0, NOW(), NOW()),
(4, 'a', 'Tener exactamente 6 videos principales', 1, NOW(), NOW()), (4, 'b', 'Tener 2 portadas', 0, NOW(), NOW()), (4, 'c', 'Tener 30 preguntas', 0, NOW(), NOW()), (4, 'd', 'Tener Docker activo', 0, NOW(), NOW()),
(5, 'a', '5/10', 0, NOW(), NOW()), (5, 'b', '6/10', 0, NOW(), NOW()), (5, 'c', '8/10', 1, NOW(), NOW()), (5, 'd', '10/10 exacto', 0, NOW(), NOW()),
(6, 'a', 'Hostinger Web Hosting Business', 1, NOW(), NOW()), (6, 'b', 'Solo VPS con root', 0, NOW(), NOW()), (6, 'c', 'Kubernetes', 0, NOW(), NOW()), (6, 'd', 'PostgreSQL administrado', 0, NOW(), NOW()),
(7, 'a', 'settings', 0, NOW(), NOW()), (7, 'b', 'lesson_progress', 1, NOW(), NOW()), (7, 'c', 'roles', 0, NOW(), NOW()), (7, 'd', 'apk_versions', 0, NOW(), NOW()),
(8, 'a', 'md5 sin sal', 0, NOW(), NOW()), (8, 'b', 'password_hash', 1, NOW(), NOW()), (8, 'c', 'base64', 0, NOW(), NOW()), (8, 'd', 'sha1 fijo', 0, NOW(), NOW()),
(9, 'a', 'CertificateService', 1, NOW(), NOW()), (9, 'b', 'CategoryModel', 0, NOW(), NOW()), (9, 'c', 'FTPService', 0, NOW(), NOW()), (9, 'd', 'CronDaemon', 0, NOW(), NOW()),
(10, 'a', 'Estudiante', 0, NOW(), NOW()), (10, 'b', 'Profesor', 0, NOW(), NOW()), (10, 'c', 'Super administrador', 1, NOW(), NOW()), (10, 'd', 'Invitado', 0, NOW(), NOW()),
(11, 'a', 'Version actual y notas', 1, NOW(), NOW()), (11, 'b', 'Solo un color de fondo', 0, NOW(), NOW()), (11, 'c', 'Nada de instrucciones', 0, NOW(), NOW()), (11, 'd', 'Solo el nombre del archivo', 0, NOW(), NOW()),
(12, 'a', 'CSV', 0, NOW(), NOW()), (12, 'b', 'APK', 1, NOW(), NOW()), (12, 'c', 'PSD', 0, NOW(), NOW()), (12, 'd', 'AI', 0, NOW(), NOW()),
(13, 'a', 'Cualquier visitante', 0, NOW(), NOW()), (13, 'b', 'Solo el super administrador', 1, NOW(), NOW()), (13, 'c', 'Solo la base de datos', 0, NOW(), NOW()), (13, 'd', 'El navegador', 0, NOW(), NOW()),
(14, 'a', 'Instrucciones de instalacion', 1, NOW(), NOW()), (14, 'b', 'Codigo QR obligatorio', 0, NOW(), NOW()), (14, 'c', 'Clave root', 0, NOW(), NOW()), (14, 'd', 'Acceso FTP publico', 0, NOW(), NOW()),
(15, 'a', 'PHP', 1, NOW(), NOW()), (15, 'b', 'Node.js obligatorio', 0, NOW(), NOW()), (15, 'c', 'NestJS', 0, NOW(), NOW()), (15, 'd', 'Rust', 0, NOW(), NOW()),
(16, 'a', 'Premium, tecnológica y seria', 1, NOW(), NOW()), (16, 'b', 'Escolar e improvisada', 0, NOW(), NOW()), (16, 'c', 'Sin responsive', 0, NOW(), NOW()), (16, 'd', 'Solo dark genérico', 0, NOW(), NOW()),
(17, 'a', 'En archivo subido o enlace externo', 1, NOW(), NOW()), (17, 'b', 'Solo en RAM', 0, NOW(), NOW()), (17, 'c', 'Solo en root del sistema', 0, NOW(), NOW()), (17, 'd', 'Solo en Docker', 0, NOW(), NOW()),
(18, 'a', 'CSRF token', 1, NOW(), NOW()), (18, 'b', 'Desactivar sesiones', 0, NOW(), NOW()), (18, 'c', 'Ocultar botones', 0, NOW(), NOW()), (18, 'd', 'No validar nada', 0, NOW(), NOW()),
(19, 'a', 'VPS con root', 1, NOW(), NOW()), (19, 'b', 'Hosting compartido', 0, NOW(), NOW()), (19, 'c', 'MySQL', 0, NOW(), NOW()), (19, 'd', 'SSH/SFTP', 0, NOW(), NOW()),
(20, 'a', 'Dashboard del estudiante', 0, NOW(), NOW()), (20, 'b', 'Dashboard del profesor', 0, NOW(), NOW()), (20, 'c', 'Dashboard del super administrador', 1, NOW(), NOW()), (20, 'd', 'Landing publica', 0, NOW(), NOW());

INSERT INTO enrollments (id, course_id, student_id, status, progress_percent, last_video_id, enrolled_at, completed_at, created_at, updated_at) VALUES
(1, 1, 3, 'passed', 100, 6, NOW(), NOW(), NOW(), NOW()),
(2, 3, 3, 'in_progress', 50, 10, NOW(), NULL, NOW(), NOW()),
(3, 1, 5, 'in_progress', 33, 2, NOW(), NULL, NOW(), NOW());

INSERT INTO lesson_progress (enrollment_id, course_video_id, watched_seconds, last_position_seconds, completed_at, created_at, updated_at) VALUES
(1, 1, 720, 720, NOW(), NOW(), NOW()),
(1, 2, 1080, 1080, NOW(), NOW(), NOW()),
(1, 3, 1200, 1200, NOW(), NOW(), NOW()),
(1, 4, 1020, 1020, NOW(), NOW(), NOW()),
(1, 5, 900, 900, NOW(), NOW(), NOW()),
(1, 6, 600, 600, NOW(), NOW(), NOW()),
(2, 8, 480, 480, NOW(), NOW(), NOW()),
(2, 9, 600, 600, NOW(), NOW(), NOW()),
(2, 10, 240, 240, NULL, NOW(), NOW()),
(3, 1, 720, 720, NOW(), NOW(), NOW()),
(3, 2, 540, 540, NULL, NOW(), NOW());

INSERT INTO exam_attempts (exam_id, course_id, student_id, enrollment_id, score, correct_answers, result, answers_json, attempted_at, created_at, updated_at) VALUES
(1, 1, 3, 1, 9.00, 9, 'passed', '{"1":"b","2":"a","3":"a","4":"a","5":"c","6":"a","7":"b","8":"b","9":"a","10":"c"}', NOW(), NOW(), NOW()),
(2, 3, 3, 2, 6.00, 6, 'failed', '{"11":"a","12":"b","13":"b","14":"a","15":"a","16":"a","17":"a","18":"a","19":"a","20":"a"}', NOW(), NOW(), NOW());

INSERT INTO certificates (course_id, student_id, teacher_id, enrollment_id, folio, file_path, issued_at, created_at, updated_at) VALUES
(1, 3, 2, 1, 'UNV-20260422-SEED01', 'storage/certificates/certificado_demo.pdf', NOW(), NOW(), NOW());

INSERT INTO apk_versions (version, download_type, file_path, external_url, release_notes, file_size, is_current, released_at, created_at, updated_at) VALUES
('1.4.0', 'link', NULL, 'https://univ.ferruzca.pro/apk/app-univnube.apk', 'Nuevo módulo de certificados, panel admin refinado y mejoras móviles para Android.', NULL, 1, CURDATE(), NOW(), NOW());

INSERT INTO admin_resources (title, resource_type, description, source_type, file_path, external_url, file_size, is_active, created_at, updated_at) VALUES
('Guía base para nuevos cursos', 'guide', 'Documento institucional con estructura recomendada, narrativa y checklist visual para lanzar cursos con estándar premium.', 'upload', 'storage/uploads/course-materials/demo-arquitectura-cloud.pdf', NULL, 245760, 1, NOW(), NOW()),
('Plantilla de examen final 10x10', 'exam_template', 'Plantilla de preguntas y criterios de evaluación para cursos con examen final de 10 reactivos.', 'upload', 'storage/uploads/course-materials/demo-checklist-apk.pdf', NULL, 196608, 1, NOW(), NOW()),
('Certificado institucional de práctica', 'certificate_template', 'Ejemplo institucional disponible para revisión y armado de nuevas emisiones PDF.', 'upload', 'storage/certificates/certificado_demo.pdf', NULL, 2938, 1, NOW(), NOW()),
('Kit de arranque para curso nuevo', 'new_course_pack', 'Paquete con guía, estructura mínima, validaciones y elementos de calidad para nuevos cursos.', 'link', NULL, 'https://univ.ferruzca.pro/catalogo', NULL, 1, NOW(), NOW());

INSERT INTO settings (setting_key, setting_value, created_at, updated_at) VALUES
('platform_name', 'UniVNube', NOW(), NOW()),
('support_email', 'soporte@ferruzca.pro', NOW(), NOW()),
('certificate_signatory', 'Coordinación Académica UniVNube', NOW(), NOW()),
('landing_contact_phone', '+52 55 5100 0000', NOW(), NOW());

INSERT INTO activity_logs (user_id, action, entity_type, entity_id, description, ip_address, created_at, updated_at) VALUES
(1, 'seeded', 'system', 1, 'Sistema inicializado con datos de ejemplo.', '127.0.0.1', NOW(), NOW()),
(2, 'course_published', 'course', 1, 'Publicó el curso Fundamentos de Computo en la Nube.', '127.0.0.1', NOW(), NOW()),
(3, 'exam_passed', 'exam_attempt', 1, 'Aprobó el examen final del curso Fundamentos de Computo en la Nube.', '127.0.0.1', NOW(), NOW()),
(1, 'apk_updated', 'apk_version', 1, 'Actualizó la versión pública del APK Android.', '127.0.0.1', NOW(), NOW());
