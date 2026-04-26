START TRANSACTION;

UPDATE apk_versions
SET is_current = 0
WHERE is_current = 1;

INSERT INTO apk_versions (
    version,
    download_type,
    file_path,
    external_url,
    release_notes,
    file_size,
    is_current,
    released_at,
    created_at,
    updated_at
) VALUES (
    '1.5.0',
    'file',
    'storage/uploads/apk/UniVNube-v1.5.0.apk',
    NULL,
    'App Android nativa de UniVNube con navegacion movil premium, acceso directo a cursos, dashboard, descargas y soporte de carga de archivos.',
    4724290,
    1,
    CURDATE(),
    NOW(),
    NOW()
);

COMMIT;

SELECT id, version, download_type, file_path, file_size, is_current, released_at
FROM apk_versions
ORDER BY id DESC
LIMIT 5;
