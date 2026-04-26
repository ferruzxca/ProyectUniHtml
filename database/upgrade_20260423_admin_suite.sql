CREATE TABLE IF NOT EXISTS admin_resources (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(180) NOT NULL,
    resource_type ENUM('guide', 'exam_template', 'certificate_template', 'new_course_pack') NOT NULL,
    description TEXT NULL,
    source_type ENUM('upload', 'link') NOT NULL DEFAULT 'upload',
    file_path VARCHAR(255) NULL,
    external_url VARCHAR(500) NULL,
    file_size BIGINT UNSIGNED NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    KEY idx_admin_resources_type (resource_type),
    KEY idx_admin_resources_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO admin_resources (title, resource_type, description, source_type, file_path, external_url, file_size, is_active, created_at, updated_at)
SELECT 'Guía base para nuevos cursos', 'guide', 'Documento institucional con estructura recomendada, narrativa y checklist visual para lanzar cursos con estándar premium.', 'upload', 'storage/uploads/course-materials/demo-arquitectura-cloud.pdf', NULL, 245760, 1, NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM admin_resources WHERE title = 'Guía base para nuevos cursos');

INSERT INTO admin_resources (title, resource_type, description, source_type, file_path, external_url, file_size, is_active, created_at, updated_at)
SELECT 'Plantilla de examen final 10x10', 'exam_template', 'Plantilla de preguntas y criterios de evaluación para cursos con examen final de 10 reactivos.', 'upload', 'storage/uploads/course-materials/demo-checklist-apk.pdf', NULL, 196608, 1, NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM admin_resources WHERE title = 'Plantilla de examen final 10x10');

INSERT INTO admin_resources (title, resource_type, description, source_type, file_path, external_url, file_size, is_active, created_at, updated_at)
SELECT 'Certificado institucional de práctica', 'certificate_template', 'Ejemplo institucional disponible para revisión y armado de nuevas emisiones PDF.', 'upload', 'storage/certificates/certificado_demo.pdf', NULL, 2938, 1, NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM admin_resources WHERE title = 'Certificado institucional de práctica');

INSERT INTO admin_resources (title, resource_type, description, source_type, file_path, external_url, file_size, is_active, created_at, updated_at)
SELECT 'Kit de arranque para curso nuevo', 'new_course_pack', 'Paquete con guía, estructura mínima, validaciones y elementos de calidad para nuevos cursos.', 'link', NULL, 'https://univ.ferruzca.pro/catalogo', NULL, 1, NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM admin_resources WHERE title = 'Kit de arranque para curso nuevo');
