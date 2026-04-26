<?php

declare(strict_types=1);

namespace App\Models;

use App\Support\FileStorage;

final class Course extends BaseModel
{
    public function featured(int $limit = 3): array
    {
        return $this->fetchAll(
            'SELECT c.*, cat.name AS category_name, cat.color AS category_color,
                    CONCAT(u.first_name, " ", u.last_name) AS teacher_name,
                    COUNT(DISTINCT e.id) AS total_students
             FROM courses c
             INNER JOIN categories cat ON cat.id = c.category_id
             INNER JOIN users u ON u.id = c.teacher_id
             LEFT JOIN enrollments e ON e.course_id = c.id
             WHERE c.status = "published"
             GROUP BY c.id, cat.name, cat.color, teacher_name
             ORDER BY c.featured DESC, c.published_at DESC, c.created_at DESC
             LIMIT ' . max(1, (int) $limit)
        );
    }

    public function catalog(array $filters = []): array
    {
        $where = ['c.status = "published"'];
        $params = [];

        if (!empty($filters['category'])) {
            $where[] = 'cat.slug = :category';
            $params['category'] = $filters['category'];
        }

        if (!empty($filters['search'])) {
            $where[] = '(c.title LIKE :search OR c.subtitle LIKE :search OR c.description LIKE :search)';
            $params['search'] = '%' . trim($filters['search']) . '%';
        }

        return $this->fetchAll(
            'SELECT c.*, cat.name AS category_name, cat.slug AS category_slug, cat.color AS category_color,
                    CONCAT(u.first_name, " ", u.last_name) AS teacher_name,
                    COUNT(DISTINCT e.id) AS total_students
             FROM courses c
             INNER JOIN categories cat ON cat.id = c.category_id
             INNER JOIN users u ON u.id = c.teacher_id
             LEFT JOIN enrollments e ON e.course_id = c.id
             WHERE ' . implode(' AND ', $where) . '
             GROUP BY c.id, cat.name, cat.slug, cat.color, teacher_name
             ORDER BY c.featured DESC, c.published_at DESC, c.created_at DESC',
            $params
        );
    }

    public function findBySlug(string $slug, ?int $studentId = null): ?array
    {
        $course = $this->fetchOne(
            'SELECT c.*, cat.name AS category_name, cat.slug AS category_slug, cat.color AS category_color,
                    CONCAT(u.first_name, " ", u.last_name) AS teacher_name, u.bio AS teacher_bio
             FROM courses c
             INNER JOIN categories cat ON cat.id = c.category_id
             INNER JOIN users u ON u.id = c.teacher_id
             WHERE c.slug = :slug
             LIMIT 1',
            ['slug' => $slug]
        );

        if (!$course) {
            return null;
        }

        $course['main_videos'] = $this->fetchAll(
            'SELECT * FROM course_videos
             WHERE course_id = :course_id AND video_type = "main"
             ORDER BY order_index ASC',
            ['course_id' => $course['id']]
        );

        $course['supplemental_videos'] = $this->fetchAll(
            'SELECT * FROM course_videos
             WHERE course_id = :course_id AND video_type = "supplemental"
             ORDER BY order_index ASC, created_at ASC',
            ['course_id' => $course['id']]
        );

        $course['materials'] = $this->materials((int) $course['id']);
        $course['exam'] = (new Exam())->examForCourse((int) $course['id']);

        if ($studentId) {
            $course['enrollment'] = $this->enrollmentFor((int) $course['id'], $studentId);
        }

        return $course;
    }

    public function findById(int $courseId): ?array
    {
        $course = $this->fetchOne(
            'SELECT c.*, cat.name AS category_name, cat.slug AS category_slug,
                    CONCAT(u.first_name, " ", u.last_name) AS teacher_name
             FROM courses c
             INNER JOIN users u ON u.id = c.teacher_id
             INNER JOIN categories cat ON cat.id = c.category_id
             WHERE c.id = :id
             LIMIT 1',
            ['id' => $courseId]
        );

        if (!$course) {
            return null;
        }

        $course['main_videos'] = $this->mainVideos($courseId);
        $course['supplemental_videos'] = $this->supplementalVideos($courseId);
        $course['materials'] = $this->materials($courseId);
        $course['exam'] = (new Exam())->examForCourse($courseId, true);
        $course['publish_check'] = $this->canPublish($courseId);
        $course['students'] = $this->fetchAll(
            'SELECT e.*, CONCAT(u.first_name, " ", u.last_name) AS student_name, u.email,
                    cert.folio AS certificate_folio
             FROM enrollments e
             INNER JOIN users u ON u.id = e.student_id
             LEFT JOIN certificates cert ON cert.enrollment_id = e.id
             WHERE e.course_id = :course_id
             ORDER BY e.updated_at DESC',
            ['course_id' => $courseId]
        );

        return $course;
    }

    public function teacherCourses(int $teacherId): array
    {
        return $this->fetchAll(
            'SELECT c.*,
                    cat.name AS category_name,
                    COUNT(DISTINCT e.id) AS total_students,
                    SUM(CASE WHEN e.status = "passed" THEN 1 ELSE 0 END) AS total_passed,
                    COALESCE(ROUND(AVG(e.progress_percent), 0), 0) AS average_progress
             FROM courses c
             INNER JOIN categories cat ON cat.id = c.category_id
             LEFT JOIN enrollments e ON e.course_id = c.id
             WHERE c.teacher_id = :teacher_id
             GROUP BY c.id, cat.name
             ORDER BY c.updated_at DESC',
            ['teacher_id' => $teacherId]
        );
    }

    public function adminCourses(array $filters = []): array
    {
        $where = ['1 = 1'];
        $params = [];

        if (!empty($filters['search'])) {
            $where[] = '(c.title LIKE :search OR c.subtitle LIKE :search OR CONCAT(u.first_name, " ", u.last_name) LIKE :search)';
            $params['search'] = '%' . trim((string) $filters['search']) . '%';
        }

        if (!empty($filters['status'])) {
            $where[] = 'c.status = :status';
            $params['status'] = $filters['status'];
        }

        if (!empty($filters['teacher_id'])) {
            $where[] = 'c.teacher_id = :teacher_id';
            $params['teacher_id'] = (int) $filters['teacher_id'];
        }

        if (!empty($filters['category_id'])) {
            $where[] = 'c.category_id = :category_id';
            $params['category_id'] = (int) $filters['category_id'];
        }

        return $this->fetchAll(
            'SELECT c.*, cat.name AS category_name, cat.slug AS category_slug,
                    CONCAT(u.first_name, " ", u.last_name) AS teacher_name,
                    COUNT(DISTINCT e.id) AS total_students,
                    SUM(CASE WHEN e.status = "passed" THEN 1 ELSE 0 END) AS total_passed,
                    SUM(CASE WHEN e.status = "failed" THEN 1 ELSE 0 END) AS total_failed,
                    COUNT(DISTINCT CASE WHEN cv.video_type = "main" THEN cv.id END) AS total_main_videos,
                    COUNT(DISTINCT cm.id) AS total_materials
             FROM courses c
             INNER JOIN categories cat ON cat.id = c.category_id
             INNER JOIN users u ON u.id = c.teacher_id
             LEFT JOIN enrollments e ON e.course_id = c.id
             LEFT JOIN course_videos cv ON cv.course_id = c.id
             LEFT JOIN course_materials cm ON cm.course_id = c.id
             WHERE ' . implode(' AND ', $where) . '
             GROUP BY c.id, cat.name, cat.slug, teacher_name
             ORDER BY c.updated_at DESC, c.id DESC',
            $params
        );
    }

    public function create(array $data, ?array $coverFile = null): int
    {
        $coverPath = null;

        if ($coverFile && ($coverFile['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $coverPath = FileStorage::store(
                $coverFile,
                'storage/uploads/course-covers',
                ['image/jpeg', 'image/jpg', 'image/pjpeg', 'image/png', 'image/webp'],
                10
            );
        }

        return $this->insert(
            'INSERT INTO courses (
                teacher_id, category_id, title, slug, subtitle, description, cover_path, objectives_text,
                status, estimated_duration, difficulty, featured, sequential_lock, attempts_allowed, created_at, updated_at
             ) VALUES (
                :teacher_id, :category_id, :title, :slug, :subtitle, :description, :cover_path, :objectives_text,
                :status, :estimated_duration, :difficulty, :featured, :sequential_lock, :attempts_allowed, NOW(), NOW()
             )',
            [
                'teacher_id' => (int) $data['teacher_id'],
                'category_id' => (int) $data['category_id'],
                'title' => trim($data['title']),
                'slug' => $this->generateUniqueSlug(trim($data['title'])),
                'subtitle' => trim($data['subtitle']),
                'description' => trim($data['description']),
                'cover_path' => $coverPath,
                'objectives_text' => trim((string) ($data['objectives_text'] ?? '')),
                'status' => trim((string) ($data['status'] ?? 'draft')),
                'estimated_duration' => trim((string) ($data['estimated_duration'] ?? '6 horas')),
                'difficulty' => trim((string) ($data['difficulty'] ?? 'Intermedio')),
                'featured' => !empty($data['featured']) ? 1 : 0,
                'sequential_lock' => !empty($data['sequential_lock']) ? 1 : 0,
                'attempts_allowed' => max(1, (int) ($data['attempts_allowed'] ?? 1)),
            ]
        );
    }

    public function updateCourse(int $courseId, int $teacherId, array $data, ?array $coverFile = null): void
    {
        $course = $this->fetchOwnedCourse($courseId, $teacherId);
        $coverPath = $course['cover_path'];

        if ($coverFile && ($coverFile['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $coverPath = FileStorage::store(
                $coverFile,
                'storage/uploads/course-covers',
                ['image/jpeg', 'image/jpg', 'image/pjpeg', 'image/png', 'image/webp'],
                10
            );
            FileStorage::delete($course['cover_path']);
        }

        $this->execute(
            'UPDATE courses
             SET category_id = :category_id,
                 title = :title,
                 subtitle = :subtitle,
                 description = :description,
                 cover_path = :cover_path,
                 objectives_text = :objectives_text,
                 estimated_duration = :estimated_duration,
                 difficulty = :difficulty,
                 featured = :featured,
                 sequential_lock = :sequential_lock,
                 attempts_allowed = :attempts_allowed,
                 updated_at = NOW()
             WHERE id = :id AND teacher_id = :teacher_id',
            [
                'category_id' => (int) $data['category_id'],
                'title' => trim($data['title']),
                'subtitle' => trim($data['subtitle']),
                'description' => trim($data['description']),
                'cover_path' => $coverPath,
                'objectives_text' => trim((string) ($data['objectives_text'] ?? '')),
                'estimated_duration' => trim((string) ($data['estimated_duration'] ?? '6 horas')),
                'difficulty' => trim((string) ($data['difficulty'] ?? 'Intermedio')),
                'featured' => !empty($data['featured']) ? 1 : 0,
                'sequential_lock' => !empty($data['sequential_lock']) ? 1 : 0,
                'attempts_allowed' => max(1, (int) ($data['attempts_allowed'] ?? 1)),
                'id' => $courseId,
                'teacher_id' => $teacherId,
            ]
        );

        if (trim($data['title']) !== $course['title']) {
            $this->execute(
                'UPDATE courses SET slug = :slug WHERE id = :id',
                ['slug' => $this->generateUniqueSlug(trim($data['title']), $courseId), 'id' => $courseId]
            );
        }
    }

    public function updateCourseAsAdmin(int $courseId, array $data, ?array $coverFile = null): void
    {
        $course = $this->fetchAnyCourse($courseId);
        $coverPath = $course['cover_path'];

        if ($coverFile && ($coverFile['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $coverPath = FileStorage::store(
                $coverFile,
                'storage/uploads/course-covers',
                ['image/jpeg', 'image/jpg', 'image/pjpeg', 'image/png', 'image/webp'],
                10
            );
            FileStorage::delete($course['cover_path']);
        }

        $this->execute(
            'UPDATE courses
             SET teacher_id = :teacher_id,
                 category_id = :category_id,
                 title = :title,
                 subtitle = :subtitle,
                 description = :description,
                 cover_path = :cover_path,
                 objectives_text = :objectives_text,
                 estimated_duration = :estimated_duration,
                 difficulty = :difficulty,
                 featured = :featured,
                 sequential_lock = :sequential_lock,
                 attempts_allowed = :attempts_allowed,
                 updated_at = NOW()
             WHERE id = :id',
            [
                'teacher_id' => (int) $data['teacher_id'],
                'category_id' => (int) $data['category_id'],
                'title' => trim((string) $data['title']),
                'subtitle' => trim((string) $data['subtitle']),
                'description' => trim((string) $data['description']),
                'cover_path' => $coverPath,
                'objectives_text' => trim((string) ($data['objectives_text'] ?? '')),
                'estimated_duration' => trim((string) ($data['estimated_duration'] ?? '6 horas')),
                'difficulty' => trim((string) ($data['difficulty'] ?? 'Intermedio')),
                'featured' => !empty($data['featured']) ? 1 : 0,
                'sequential_lock' => !empty($data['sequential_lock']) ? 1 : 0,
                'attempts_allowed' => max(1, (int) ($data['attempts_allowed'] ?? 1)),
                'id' => $courseId,
            ]
        );

        if (trim((string) $data['title']) !== $course['title']) {
            $this->execute(
                'UPDATE courses SET slug = :slug WHERE id = :id',
                ['slug' => $this->generateUniqueSlug(trim((string) $data['title']), $courseId), 'id' => $courseId]
            );
        }
    }

    public function deleteCourseAsAdmin(int $courseId): void
    {
        $course = $this->findById($courseId);

        if (!$course) {
            throw new \RuntimeException('Curso no encontrado.', 404);
        }

        $this->transaction(function () use ($course): void {
            FileStorage::delete($course['cover_path'] ?? null);

            foreach ($course['main_videos'] as $video) {
                FileStorage::delete($video['file_path'] ?? null);
                FileStorage::delete($video['thumbnail_path'] ?? null);
            }

            foreach ($course['supplemental_videos'] as $video) {
                FileStorage::delete($video['file_path'] ?? null);
                FileStorage::delete($video['thumbnail_path'] ?? null);
            }

            foreach ($course['materials'] as $material) {
                FileStorage::delete($material['file_path'] ?? null);
            }

            $certificates = $this->fetchAll(
                'SELECT file_path FROM certificates WHERE course_id = :course_id',
                ['course_id' => (int) $course['id']]
            );

            foreach ($certificates as $certificate) {
                FileStorage::delete($certificate['file_path'] ?? null);
            }

            $this->execute('DELETE FROM courses WHERE id = :id', ['id' => (int) $course['id']]);
        });
    }

    public function saveMainVideos(int $courseId, int $teacherId, array $payload, array $files): void
    {
        $course = $this->fetchOwnedCourse($courseId, $teacherId);

        $this->transaction(function () use ($course, $payload, $files): void {
            $existingVideos = $this->mainVideos((int) $course['id']);
            $indexed = [];

            foreach ($existingVideos as $video) {
                $indexed[(int) $video['order_index']] = $video;
            }

            foreach (config('app.course_video_slots', []) as $order => $slotName) {
                $existing = $indexed[$order] ?? null;
                $file = $files['video_file_' . $order] ?? null;
                $thumb = $files['thumbnail_' . $order] ?? null;

                $filePath = $existing['file_path'] ?? null;
                $thumbnailPath = $existing['thumbnail_path'] ?? null;
                $sourceType = trim((string) ($payload['source_type_' . $order] ?? ($existing['source_type'] ?? 'external')));
                $externalUrl = trim((string) ($payload['external_url_' . $order] ?? ($existing['external_url'] ?? '')));

                if ($file && ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                    $filePath = FileStorage::store(
                        $file,
                        'storage/uploads/course-videos',
                        ['video/mp4', 'application/mp4', 'video/webm', 'video/quicktime', 'video/x-m4v'],
                        (int) config('app.uploads.video_max_mb', 512)
                    );
                    $sourceType = 'upload';
                    $externalUrl = '';

                    if ($existing && $existing['file_path']) {
                        FileStorage::delete($existing['file_path']);
                    }
                }

                if ($thumb && ($thumb['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                    $thumbnailPath = FileStorage::store(
                        $thumb,
                        'storage/uploads/course-thumbs',
                        ['image/jpeg', 'image/jpg', 'image/pjpeg', 'image/png', 'image/webp'],
                        10
                    );

                    if ($existing && $existing['thumbnail_path']) {
                        FileStorage::delete($existing['thumbnail_path']);
                    }
                }

                if ($sourceType === 'external' && !empty($existing['file_path']) && $filePath === $existing['file_path']) {
                    FileStorage::delete($existing['file_path']);
                    $filePath = null;
                }

                if ($sourceType === 'upload' && empty($filePath)) {
                    throw new \RuntimeException('Debes subir un archivo válido para el video principal ' . $order . '.');
                }

                $this->execute(
                    'INSERT INTO course_videos (
                        course_id, title, short_description, order_index, slot_key, video_type, duration_minutes,
                        source_type, file_path, external_url, thumbnail_path, is_active, created_at, updated_at
                     ) VALUES (
                        :course_id, :title, :short_description, :order_index, :slot_key, "main", :duration_minutes,
                        :source_type, :file_path, :external_url, :thumbnail_path, 1, NOW(), NOW()
                     )
                     ON DUPLICATE KEY UPDATE
                        title = VALUES(title),
                        short_description = VALUES(short_description),
                        duration_minutes = VALUES(duration_minutes),
                        source_type = VALUES(source_type),
                        file_path = VALUES(file_path),
                        external_url = VALUES(external_url),
                        thumbnail_path = VALUES(thumbnail_path),
                        updated_at = VALUES(updated_at)',
                    [
                        'course_id' => (int) $course['id'],
                        'title' => trim((string) ($payload['title_' . $order] ?? $slotName)),
                        'short_description' => trim((string) ($payload['short_description_' . $order] ?? '')),
                        'order_index' => $order,
                        'slot_key' => slugify($slotName),
                        'duration_minutes' => max(1, (int) ($payload['duration_minutes_' . $order] ?? 10)),
                        'source_type' => $sourceType,
                        'file_path' => $sourceType === 'upload' ? $filePath : null,
                        'external_url' => $sourceType === 'external' ? $externalUrl : null,
                        'thumbnail_path' => $thumbnailPath,
                    ]
                );
            }
        });
    }

    public function mainVideos(int $courseId): array
    {
        return $this->fetchAll(
            'SELECT * FROM course_videos
             WHERE course_id = :course_id AND video_type = "main"
             ORDER BY order_index ASC',
            ['course_id' => $courseId]
        );
    }

    public function supplementalVideos(int $courseId): array
    {
        return $this->fetchAll(
            'SELECT * FROM course_videos
             WHERE course_id = :course_id AND video_type = "supplemental"
             ORDER BY order_index ASC, created_at ASC',
            ['course_id' => $courseId]
        );
    }

    public function storeSupplementalVideo(int $courseId, int $teacherId, array $data, array $files): int
    {
        $this->fetchOwnedCourse($courseId, $teacherId);

        $sourceType = trim((string) ($data['source_type'] ?? 'external'));
        $filePath = null;
        $thumbnailPath = null;

        if (($files['video_file']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $filePath = FileStorage::store(
                $files['video_file'],
                'storage/uploads/course-videos',
                ['video/mp4', 'application/mp4', 'video/webm', 'video/quicktime', 'video/x-m4v'],
                (int) config('app.uploads.video_max_mb', 512)
            );
            $sourceType = 'upload';
        }

        if (($files['thumbnail']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $thumbnailPath = FileStorage::store(
                $files['thumbnail'],
                'storage/uploads/course-thumbs',
                ['image/jpeg', 'image/jpg', 'image/pjpeg', 'image/png', 'image/webp'],
                10
            );
        }

        if ($sourceType === 'upload' && empty($filePath)) {
            throw new \RuntimeException('Debes subir un archivo válido para el video adicional.');
        }

        $nextOrder = (int) $this->fetchValue(
            'SELECT COALESCE(MAX(order_index), 99) + 1
             FROM course_videos
             WHERE course_id = :course_id AND video_type = "supplemental"',
            ['course_id' => $courseId]
        );

        return $this->insert(
            'INSERT INTO course_videos (
                course_id, title, short_description, order_index, slot_key, video_type, duration_minutes,
                source_type, file_path, external_url, thumbnail_path, is_active, created_at, updated_at
             ) VALUES (
                :course_id, :title, :short_description, :order_index, :slot_key, "supplemental", :duration_minutes,
                :source_type, :file_path, :external_url, :thumbnail_path, 1, NOW(), NOW()
             )',
            [
                'course_id' => $courseId,
                'title' => trim($data['title']),
                'short_description' => trim((string) ($data['short_description'] ?? '')),
                'order_index' => max(100, $nextOrder),
                'slot_key' => 'extra-' . bin2hex(random_bytes(3)),
                'duration_minutes' => max(1, (int) ($data['duration_minutes'] ?? 10)),
                'source_type' => $sourceType,
                'file_path' => $sourceType === 'upload' ? $filePath : null,
                'external_url' => $sourceType === 'external' ? trim((string) ($data['external_url'] ?? '')) : null,
                'thumbnail_path' => $thumbnailPath,
            ]
        );
    }

    public function updateSupplementalVideo(int $courseId, int $teacherId, int $videoId, array $data, array $files): void
    {
        $this->fetchOwnedCourse($courseId, $teacherId);
        $video = $this->fetchOne(
            'SELECT * FROM course_videos
             WHERE id = :id AND course_id = :course_id AND video_type = "supplemental"
             LIMIT 1',
            ['id' => $videoId, 'course_id' => $courseId]
        );

        if (!$video) {
            throw new \RuntimeException('Video adicional no encontrado.', 404);
        }

        $filePath = $video['file_path'];
        $thumbnailPath = $video['thumbnail_path'];
        $sourceType = trim((string) ($data['source_type'] ?? $video['source_type']));

        if (($files['video_file']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $filePath = FileStorage::store(
                $files['video_file'],
                'storage/uploads/course-videos',
                ['video/mp4', 'application/mp4', 'video/webm', 'video/quicktime', 'video/x-m4v'],
                (int) config('app.uploads.video_max_mb', 512)
            );
            $sourceType = 'upload';
            FileStorage::delete($video['file_path']);
        }

        if (($files['thumbnail']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $thumbnailPath = FileStorage::store(
                $files['thumbnail'],
                'storage/uploads/course-thumbs',
                ['image/jpeg', 'image/jpg', 'image/pjpeg', 'image/png', 'image/webp'],
                10
            );
            FileStorage::delete($video['thumbnail_path']);
        }

        if ($sourceType === 'external' && !empty($video['file_path']) && $filePath === $video['file_path']) {
            FileStorage::delete($video['file_path']);
            $filePath = null;
        }

        if ($sourceType === 'upload' && empty($filePath)) {
            throw new \RuntimeException('Debes subir un archivo válido para conservar este video adicional como carga interna.');
        }

        $this->execute(
            'UPDATE course_videos
             SET title = :title,
                 short_description = :short_description,
                 duration_minutes = :duration_minutes,
                 source_type = :source_type,
                 file_path = :file_path,
                 external_url = :external_url,
                 thumbnail_path = :thumbnail_path,
                 updated_at = NOW()
             WHERE id = :id',
            [
                'title' => trim($data['title']),
                'short_description' => trim((string) ($data['short_description'] ?? '')),
                'duration_minutes' => max(1, (int) ($data['duration_minutes'] ?? 10)),
                'source_type' => $sourceType,
                'file_path' => $sourceType === 'upload' ? $filePath : null,
                'external_url' => $sourceType === 'external' ? trim((string) ($data['external_url'] ?? '')) : null,
                'thumbnail_path' => $thumbnailPath,
                'id' => $videoId,
            ]
        );
    }

    public function deleteSupplementalVideo(int $courseId, int $teacherId, int $videoId): void
    {
        $this->fetchOwnedCourse($courseId, $teacherId);
        $video = $this->fetchOne(
            'SELECT * FROM course_videos
             WHERE id = :id AND course_id = :course_id AND video_type = "supplemental"
             LIMIT 1',
            ['id' => $videoId, 'course_id' => $courseId]
        );

        if (!$video) {
            throw new \RuntimeException('Video adicional no encontrado.', 404);
        }

        FileStorage::delete($video['file_path']);
        FileStorage::delete($video['thumbnail_path']);
        $this->execute('DELETE FROM course_videos WHERE id = :id', ['id' => $videoId]);
    }

    public function reorderSupplementalVideos(int $courseId, int $teacherId, array $orderedIds): void
    {
        $this->fetchOwnedCourse($courseId, $teacherId);

        $this->transaction(function () use ($courseId, $orderedIds): void {
            $position = 100;

            foreach ($orderedIds as $videoId) {
                $this->execute(
                    'UPDATE course_videos
                     SET order_index = :order_index, updated_at = NOW()
                     WHERE id = :id AND course_id = :course_id AND video_type = "supplemental"',
                    [
                        'order_index' => $position++,
                        'id' => (int) $videoId,
                        'course_id' => $courseId,
                    ]
                );
            }
        });
    }

    public function materials(int $courseId): array
    {
        return $this->fetchAll(
            'SELECT * FROM course_materials
             WHERE course_id = :course_id
             ORDER BY created_at DESC',
            ['course_id' => $courseId]
        );
    }

    public function storeMaterial(int $courseId, int $teacherId, string $title, array $file): int
    {
        $this->fetchOwnedCourse($courseId, $teacherId);
        $storedPath = FileStorage::store(
            $file,
            'storage/uploads/course-materials',
            [
                'application/pdf',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'application/vnd.ms-powerpoint',
                'application/vnd.openxmlformats-officedocument.presentationml.presentation',
                'application/zip',
            ],
            25
        );

        return $this->insert(
            'INSERT INTO course_materials (course_id, title, file_path, file_size, created_at, updated_at)
             VALUES (:course_id, :title, :file_path, :file_size, NOW(), NOW())',
            [
                'course_id' => $courseId,
                'title' => $title,
                'file_path' => $storedPath,
                'file_size' => filesize(public_path($storedPath)),
            ]
        );
    }

    public function deleteMaterial(int $courseId, int $teacherId, int $materialId): void
    {
        $this->fetchOwnedCourse($courseId, $teacherId);
        $material = $this->fetchOne(
            'SELECT * FROM course_materials WHERE id = :id AND course_id = :course_id LIMIT 1',
            ['id' => $materialId, 'course_id' => $courseId]
        );

        if (!$material) {
            throw new \RuntimeException('Material no encontrado.', 404);
        }

        FileStorage::delete($material['file_path']);
        $this->execute('DELETE FROM course_materials WHERE id = :id', ['id' => $materialId]);
    }

    public function changeStatus(int $courseId, int $teacherId, string $status): array
    {
        $course = $this->fetchOwnedCourse($courseId, $teacherId);

        if ($status === 'published') {
            $check = $this->canPublish($courseId);

            if (!$check['ok']) {
                throw new \RuntimeException('No puedes publicar el curso: ' . implode(' ', $check['errors']));
            }
        }

        $sql = 'UPDATE courses
                SET status = :status,';

        if ($status === 'published') {
            $sql .= ' published_at = COALESCE(published_at, NOW()),';
        }

        $sql .= ' updated_at = NOW()
                  WHERE id = :id AND teacher_id = :teacher_id';

        $this->execute($sql, [
            'status' => $status,
            'id' => $courseId,
            'teacher_id' => $teacherId,
        ]);

        $course['status'] = $status;

        return $course;
    }

    public function canPublish(int $courseId): array
    {
        $errors = [];
        $hasCover = (int) $this->fetchValue(
            'SELECT COUNT(*)
             FROM courses
             WHERE id = :course_id
               AND cover_path IS NOT NULL
               AND cover_path <> ""',
            ['course_id' => $courseId]
        );

        if ($hasCover !== 1) {
            $errors[] = 'Debes cargar una portada del curso.';
        }

        $mainCount = (int) $this->fetchValue(
            'SELECT COUNT(*)
             FROM course_videos
             WHERE course_id = :course_id
               AND video_type = "main"
               AND is_active = 1
               AND (
                    (source_type = "upload" AND file_path IS NOT NULL AND file_path <> "")
                    OR
                    (source_type = "external" AND external_url IS NOT NULL AND external_url <> "")
               )',
            ['course_id' => $courseId]
        );

        if ($mainCount !== 6) {
            $errors[] = 'Debes cargar exactamente los 6 videos principales.';
        }

        $exam = (new Exam())->examForCourse($courseId, true);
        $questionCount = count($exam['questions'] ?? []);

        if ($questionCount !== 10) {
            $errors[] = 'El examen final debe tener exactamente 10 preguntas.';
        }

        return ['ok' => $errors === [], 'errors' => $errors];
    }

    public function enroll(int $courseId, int $studentId): void
    {
        $exists = (int) $this->fetchValue(
            'SELECT COUNT(*) FROM enrollments WHERE course_id = :course_id AND student_id = :student_id',
            ['course_id' => $courseId, 'student_id' => $studentId]
        );

        if ($exists > 0) {
            return;
        }

        $this->insert(
            'INSERT INTO enrollments (course_id, student_id, status, progress_percent, enrolled_at, created_at, updated_at)
             VALUES (:course_id, :student_id, "enrolled", 0, NOW(), NOW(), NOW())',
            ['course_id' => $courseId, 'student_id' => $studentId]
        );
    }

    public function enrollmentFor(int $courseId, int $studentId): ?array
    {
        $enrollment = $this->fetchOne(
            'SELECT e.*, c.title AS course_title
             FROM enrollments e
             INNER JOIN courses c ON c.id = e.course_id
             WHERE e.course_id = :course_id AND e.student_id = :student_id
             LIMIT 1',
            ['course_id' => $courseId, 'student_id' => $studentId]
        );

        if (!$enrollment) {
            return null;
        }

        $enrollment['lesson_progress'] = $this->fetchAll(
            'SELECT lp.*, cv.title AS video_title, cv.order_index
             FROM lesson_progress lp
             INNER JOIN course_videos cv ON cv.id = lp.course_video_id
             WHERE lp.enrollment_id = :enrollment_id
             ORDER BY cv.order_index ASC',
            ['enrollment_id' => $enrollment['id']]
        );

        return $enrollment;
    }

    public function studentCourses(int $studentId): array
    {
        return $this->fetchAll(
            'SELECT e.*, c.title, c.slug, c.subtitle, c.cover_path, c.estimated_duration, c.status AS course_status,
                    cat.name AS category_name, CONCAT(u.first_name, " ", u.last_name) AS teacher_name,
                    cert.folio AS certificate_folio
             FROM enrollments e
             INNER JOIN courses c ON c.id = e.course_id
             INNER JOIN categories cat ON cat.id = c.category_id
             INNER JOIN users u ON u.id = c.teacher_id
             LEFT JOIN certificates cert ON cert.enrollment_id = e.id
             WHERE e.student_id = :student_id
             ORDER BY e.updated_at DESC',
            ['student_id' => $studentId]
        );
    }

    public function learnPayload(string $slug, int $studentId): ?array
    {
        $course = $this->findBySlug($slug, $studentId);

        if (!$course || empty($course['enrollment'])) {
            return null;
        }

        $progressByVideo = [];
        foreach ($course['enrollment']['lesson_progress'] as $progress) {
            $progressByVideo[(int) $progress['course_video_id']] = $progress;
        }

        $course['progress_by_video'] = $progressByVideo;
        $course['all_videos'] = array_merge($course['main_videos'], $course['supplemental_videos']);

        return $course;
    }

    public function updateProgress(int $courseId, int $studentId, int $videoId, int $lastPositionSeconds, bool $completed, int $durationSeconds = 0): array
    {
        $enrollment = $this->enrollmentFor($courseId, $studentId);

        if (!$enrollment) {
            throw new \RuntimeException('Debes inscribirte antes de registrar avance.', 403);
        }

        $video = $this->fetchOne(
            'SELECT * FROM course_videos WHERE id = :id AND course_id = :course_id LIMIT 1',
            ['id' => $videoId, 'course_id' => $courseId]
        );

        if (!$video) {
            throw new \RuntimeException('Video no encontrado.', 404);
        }

        $this->guardMainVideoSequence($courseId, (int) $enrollment['id'], $video);

        $existing = $this->fetchOne(
            'SELECT * FROM lesson_progress WHERE enrollment_id = :enrollment_id AND course_video_id = :course_video_id LIMIT 1',
            ['enrollment_id' => $enrollment['id'], 'course_video_id' => $videoId]
        );

        $lastPositionSeconds = max(0, $lastPositionSeconds);
        $durationSeconds = max(0, $durationSeconds);
        $existingWatchedSeconds = max(
            (int) ($existing['watched_seconds'] ?? 0),
            (int) ($existing['last_position_seconds'] ?? 0)
        );

        $this->guardProgressIntegrity($video, $existingWatchedSeconds, $lastPositionSeconds, $completed, $durationSeconds);
        $watchedSeconds = max($existingWatchedSeconds, $lastPositionSeconds);

        if ($existing) {
            $this->execute(
                'UPDATE lesson_progress
                 SET last_position_seconds = :last_position_seconds,
                     watched_seconds = GREATEST(watched_seconds, :watched_seconds),
                     completed_at = CASE WHEN :completed = 1 THEN NOW() ELSE completed_at END,
                     updated_at = NOW()
                 WHERE id = :id',
                [
                    'last_position_seconds' => $lastPositionSeconds,
                    'watched_seconds' => $watchedSeconds,
                    'completed' => $completed ? 1 : 0,
                    'id' => $existing['id'],
                ]
            );
        } else {
            $this->insert(
                'INSERT INTO lesson_progress (
                    enrollment_id, course_video_id, watched_seconds, last_position_seconds, completed_at, created_at, updated_at
                 ) VALUES (
                    :enrollment_id, :course_video_id, :watched_seconds, :last_position_seconds,
                    :completed_at, NOW(), NOW()
                 )',
                [
                    'enrollment_id' => $enrollment['id'],
                    'course_video_id' => $videoId,
                    'watched_seconds' => $watchedSeconds,
                    'last_position_seconds' => $lastPositionSeconds,
                    'completed_at' => $completed ? date('Y-m-d H:i:s') : null,
                ]
            );
        }

        $completedMain = (int) $this->fetchValue(
            'SELECT COUNT(*)
             FROM lesson_progress lp
             INNER JOIN course_videos cv ON cv.id = lp.course_video_id
             WHERE lp.enrollment_id = :enrollment_id
               AND cv.video_type = "main"
               AND lp.completed_at IS NOT NULL',
            ['enrollment_id' => $enrollment['id']]
        );

        $progress = min(100, (int) round(($completedMain / 6) * 100));

        $nextVideo = $completed
            ? $this->fetchOne(
                'SELECT id, order_index
                 FROM course_videos
                 WHERE course_id = :course_id
                   AND video_type = "main"
                   AND order_index = :next_order
                 LIMIT 1',
                [
                    'course_id' => $courseId,
                    'next_order' => (int) $video['order_index'] + 1,
                ]
            )
            : null;

        $this->execute(
            'UPDATE enrollments
             SET progress_percent = :progress_percent,
                 last_video_id = :last_video_id,
                 status = CASE WHEN :status_progress_percent > 0 THEN "in_progress" ELSE status END,
                 updated_at = NOW()
             WHERE id = :id',
            [
                'progress_percent' => $progress,
                'status_progress_percent' => $progress,
                'last_video_id' => $videoId,
                'id' => $enrollment['id'],
            ]
        );

        return [
            'progress' => $progress,
            'completed' => $completed,
            'video_id' => $videoId,
            'next_video_id' => $nextVideo ? (int) $nextVideo['id'] : null,
        ];
    }

    public function markOutcomeFromExam(int $enrollmentId, bool $passed, bool $noMoreAttempts = false): void
    {
        $status = $passed ? 'passed' : ($noMoreAttempts ? 'failed' : 'in_progress');

        $this->execute(
            'UPDATE enrollments
             SET status = :status,
                 completed_at = CASE WHEN :status = "passed" THEN NOW() ELSE completed_at END,
                 updated_at = NOW()
             WHERE id = :id',
            ['status' => $status, 'id' => $enrollmentId]
        );
    }

    private function fetchAnyCourse(int $courseId): array
    {
        $course = $this->fetchOne(
            'SELECT * FROM courses WHERE id = :id LIMIT 1',
            ['id' => $courseId]
        );

        if (!$course) {
            throw new \RuntimeException('Curso no encontrado.', 404);
        }

        return $course;
    }

    private function guardMainVideoSequence(int $courseId, int $enrollmentId, array $video): void
    {
        if (($video['video_type'] ?? 'main') !== 'main') {
            return;
        }

        $pendingPrevious = (int) $this->fetchValue(
            'SELECT COUNT(*)
             FROM course_videos cv
             LEFT JOIN lesson_progress lp
                ON lp.course_video_id = cv.id
               AND lp.enrollment_id = :enrollment_id
             WHERE cv.course_id = :course_id
               AND cv.video_type = "main"
               AND cv.order_index < :order_index
               AND lp.completed_at IS NULL',
            [
                'enrollment_id' => $enrollmentId,
                'course_id' => $courseId,
                'order_index' => (int) $video['order_index'],
            ]
        );

        if ($pendingPrevious > 0) {
            throw new \RuntimeException('Debes completar el video anterior antes de continuar con este contenido.', 422);
        }
    }

    private function guardProgressIntegrity(array $video, int $existingWatchedSeconds, int $lastPositionSeconds, bool $completed, int $durationSeconds): void
    {
        $graceWindowSeconds = 15;
        $maxAllowedJump = max($graceWindowSeconds, $existingWatchedSeconds + $graceWindowSeconds);

        if ($lastPositionSeconds > $maxAllowedJump) {
            throw new \RuntimeException('El avance enviado no es válido. Reproduce el video en orden y sin adelantarlo.', 422);
        }

        if (!$completed) {
            return;
        }

        $completionThreshold = $this->completionThresholdSeconds($video, $durationSeconds);

        if ($completionThreshold > 0 && max($existingWatchedSeconds, $lastPositionSeconds) < $completionThreshold) {
            throw new \RuntimeException('Debes terminar el video completo antes de continuar.', 422);
        }
    }

    private function completionThresholdSeconds(array $video, int $durationSeconds): int
    {
        if ($durationSeconds > 0) {
            return max(1, $durationSeconds - 3);
        }

        $configuredSeconds = max(0, ((int) ($video['duration_minutes'] ?? 0) * 60) - 5);

        return $configuredSeconds > 0 ? $configuredSeconds : 0;
    }

    private function fetchOwnedCourse(int $courseId, int $teacherId): array
    {
        $course = $this->fetchOne(
            'SELECT * FROM courses WHERE id = :id AND teacher_id = :teacher_id LIMIT 1',
            ['id' => $courseId, 'teacher_id' => $teacherId]
        );

        if (!$course) {
            throw new \RuntimeException('Curso no encontrado.', 404);
        }

        return $course;
    }

    private function generateUniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = slugify($title);
        $slug = $base;
        $suffix = 2;

        while (true) {
            $sql = 'SELECT COUNT(*) FROM courses WHERE slug = :slug';
            $params = ['slug' => $slug];

            if ($ignoreId) {
                $sql .= ' AND id <> :id';
                $params['id'] = $ignoreId;
            }

            $exists = (int) $this->fetchValue($sql, $params);

            if ($exists === 0) {
                return $slug;
            }

            $slug = $base . '-' . $suffix++;
        }
    }
}
