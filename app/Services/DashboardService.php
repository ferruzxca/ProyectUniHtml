<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\AdminResource;
use App\Models\BaseModel;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\User;
use DateInterval;
use DateTimeImmutable;

final class DashboardService extends BaseModel
{
    public function studentOverview(int $studentId): array
    {
        return [
            'stats' => $this->fetchOne(
                'SELECT
                    COUNT(*) AS enrolled_courses,
                    SUM(CASE WHEN status = "in_progress" THEN 1 ELSE 0 END) AS in_progress_courses,
                    SUM(CASE WHEN status = "passed" THEN 1 ELSE 0 END) AS passed_courses,
                    SUM(CASE WHEN status = "failed" THEN 1 ELSE 0 END) AS failed_courses,
                    COALESCE(ROUND(AVG(progress_percent), 0), 0) AS average_progress
                 FROM enrollments
                 WHERE student_id = :student_id',
                ['student_id' => $studentId]
            ),
            'courses' => (new Course())->studentCourses($studentId),
            'certificates' => (new Certificate())->studentCertificates($studentId),
            'activity' => (new ActivityLog())->recent(10, $studentId),
        ];
    }

    public function teacherOverview(int $teacherId): array
    {
        return [
            'stats' => $this->fetchOne(
                'SELECT
                    COUNT(DISTINCT c.id) AS total_courses,
                    SUM(CASE WHEN c.status = "published" THEN 1 ELSE 0 END) AS published_courses,
                    COUNT(DISTINCT e.id) AS total_students,
                    COALESCE(ROUND(AVG(e.progress_percent), 0), 0) AS average_progress,
                    COALESCE(ROUND(AVG(CASE WHEN e.status = "passed" THEN 10 WHEN e.status = "failed" THEN 5 ELSE NULL END), 1), 0) AS pass_average,
                    COUNT(DISTINCT ex.id) AS exams_created
                 FROM courses c
                 LEFT JOIN enrollments e ON e.course_id = c.id
                 LEFT JOIN exams ex ON ex.course_id = c.id
                 WHERE c.teacher_id = :teacher_id',
                ['teacher_id' => $teacherId]
            ),
            'courses' => (new Course())->teacherCourses($teacherId),
            'activity' => (new ActivityLog())->recent(10, $teacherId),
            'top_courses' => $this->fetchAll(
                'SELECT c.title, c.slug, COUNT(e.id) AS total_students, COALESCE(AVG(e.progress_percent), 0) AS average_progress
                 FROM courses c
                 LEFT JOIN enrollments e ON e.course_id = c.id
                 WHERE c.teacher_id = :teacher_id
                 GROUP BY c.id
                 ORDER BY total_students DESC, average_progress DESC
                 LIMIT 5',
                ['teacher_id' => $teacherId]
            ),
        ];
    }

    public function adminOverview(): array
    {
        $stats = $this->fetchOne(
            'SELECT
                (SELECT COUNT(*) FROM users) AS total_users,
                (SELECT COUNT(*) FROM users u INNER JOIN roles r ON r.id = u.role_id WHERE r.slug = "student") AS total_students,
                (SELECT COUNT(*) FROM users u INNER JOIN roles r ON r.id = u.role_id WHERE r.slug = "teacher") AS total_teachers,
                (SELECT COUNT(*) FROM users WHERE status = "active") AS active_users,
                (SELECT COUNT(*) FROM users WHERE status = "inactive") AS inactive_users,
                (SELECT COUNT(*) FROM courses) AS total_courses,
                (SELECT COUNT(*) FROM courses WHERE status = "published") AS total_published_courses,
                (SELECT COUNT(*) FROM courses WHERE status = "draft") AS total_draft_courses,
                (SELECT COUNT(*) FROM courses WHERE status = "archived") AS total_archived_courses,
                (SELECT COUNT(*) FROM certificates) AS total_certificates,
                (SELECT COUNT(*) FROM enrollments WHERE status = "passed") AS total_passed,
                (SELECT COUNT(*) FROM enrollments WHERE status = "failed") AS total_failed,
                (SELECT COALESCE(ROUND(AVG(progress_percent), 0), 0) FROM enrollments) AS average_progress,
                (SELECT COUNT(*) FROM admin_resources WHERE is_active = 1) AS total_active_resources'
        ) ?? [];

        $passed = (int) ($stats['total_passed'] ?? 0);
        $failed = (int) ($stats['total_failed'] ?? 0);
        $completed = max(1, $passed + $failed);

        $stats['pass_rate'] = (int) round(($passed / $completed) * 100);
        $stats['completion_total'] = $passed + $failed;

        return [
            'stats' => $stats,
            'users' => (new User())->allForAdmin(),
            'recent_activity' => (new ActivityLog())->recent(14),
            'recent_certificates' => (new Certificate())->recent(8),
            'courses' => $this->fetchAll(
                'SELECT c.title, c.slug, c.status, CONCAT(u.first_name, " ", u.last_name) AS teacher_name,
                        COUNT(e.id) AS total_students
                 FROM courses c
                 INNER JOIN users u ON u.id = c.teacher_id
                 LEFT JOIN enrollments e ON e.course_id = c.id
                 GROUP BY c.id
                 ORDER BY total_students DESC, c.updated_at DESC
                 LIMIT 8'
            ),
            'teachers' => $this->fetchAll(
                'SELECT CONCAT(u.first_name, " ", u.last_name) AS teacher_name,
                        COUNT(c.id) AS total_courses,
                        COUNT(e.id) AS total_students
                 FROM users u
                 INNER JOIN roles r ON r.id = u.role_id AND r.slug = "teacher"
                 LEFT JOIN courses c ON c.teacher_id = u.id
                 LEFT JOIN enrollments e ON e.course_id = c.id
                 GROUP BY u.id
                 ORDER BY total_courses DESC, total_students DESC
                 LIMIT 6'
            ),
            'student_progress' => $this->fetchAll(
                'SELECT CONCAT(u.first_name, " ", u.last_name) AS student_name,
                        c.title AS course_title,
                        e.progress_percent,
                        e.status
                 FROM enrollments e
                 INNER JOIN users u ON u.id = e.student_id
                 INNER JOIN courses c ON c.id = e.course_id
                 ORDER BY e.updated_at DESC
                 LIMIT 10'
            ),
            'course_status_breakdown' => $this->fetchAll(
                'SELECT status, COUNT(*) AS total
                 FROM courses
                 GROUP BY status
                 ORDER BY FIELD(status, "published", "draft", "archived")'
            ),
            'enrollment_breakdown' => $this->fetchAll(
                'SELECT status, COUNT(*) AS total
                 FROM enrollments
                 GROUP BY status
                 ORDER BY FIELD(status, "passed", "in_progress", "enrolled", "failed")'
            ),
            'category_breakdown' => $this->fetchAll(
                'SELECT cat.name, cat.color,
                        COUNT(DISTINCT c.id) AS total_courses,
                        COUNT(DISTINCT e.id) AS total_students
                 FROM categories cat
                 LEFT JOIN courses c ON c.category_id = cat.id
                 LEFT JOIN enrollments e ON e.course_id = c.id
                 GROUP BY cat.id, cat.name, cat.color
                 ORDER BY total_students DESC, total_courses DESC, cat.name ASC
                 LIMIT 6'
            ),
            'resource_breakdown' => (new AdminResource())->countsByType(),
            'recent_resources' => (new AdminResource())->active(6),
            'quality_snapshot' => $this->fetchAll(
                'SELECT c.id, c.title, c.status, CONCAT(u.first_name, " ", u.last_name) AS teacher_name,
                        COUNT(DISTINCT CASE
                            WHEN cv.video_type = "main"
                             AND (
                                 (cv.source_type = "upload" AND cv.file_path IS NOT NULL AND cv.file_path <> "")
                                 OR
                                 (cv.source_type = "external" AND cv.external_url IS NOT NULL AND cv.external_url <> "")
                             )
                            THEN cv.id
                        END) AS main_videos_ready,
                        COUNT(DISTINCT eq.id) AS exam_questions,
                        COUNT(DISTINCT cm.id) AS total_materials
                 FROM courses c
                 INNER JOIN users u ON u.id = c.teacher_id
                 LEFT JOIN course_videos cv ON cv.course_id = c.id
                 LEFT JOIN exams ex ON ex.course_id = c.id
                 LEFT JOIN exam_questions eq ON eq.exam_id = ex.id
                 LEFT JOIN course_materials cm ON cm.course_id = c.id
                 GROUP BY c.id, teacher_name
                 ORDER BY c.updated_at DESC
                 LIMIT 8'
            ),
            'growth' => [
                'months' => $this->growthMonths(),
                'users' => $this->normalizeMonthlySeries($this->monthlyCount('users')),
                'courses' => $this->normalizeMonthlySeries($this->monthlyCount('courses')),
                'enrollments' => $this->normalizeMonthlySeries($this->monthlyCount('enrollments', 'enrolled_at')),
                'certificates' => $this->normalizeMonthlySeries($this->monthlyCount('certificates', 'issued_at')),
            ],
        ];
    }

    private function monthlyCount(string $table, string $column = 'created_at'): array
    {
        return $this->fetchAll(
            'SELECT DATE_FORMAT(' . $column . ', "%Y-%m") AS bucket, COUNT(*) AS total
             FROM ' . $table . '
             WHERE ' . $column . ' >= DATE_SUB(DATE_FORMAT(CURDATE(), "%Y-%m-01"), INTERVAL 5 MONTH)
             GROUP BY DATE_FORMAT(' . $column . ', "%Y-%m")
             ORDER BY bucket ASC'
        );
    }

    private function growthMonths(): array
    {
        $months = [];
        $cursor = new DateTimeImmutable('first day of this month');

        for ($i = 5; $i >= 0; $i--) {
            $month = $cursor->sub(new DateInterval('P' . $i . 'M'));
            $months[] = [
                'key' => $month->format('Y-m'),
                'label' => ucfirst($month->format('M y')),
            ];
        }

        return $months;
    }

    private function normalizeMonthlySeries(array $rows): array
    {
        $indexed = [];

        foreach ($rows as $row) {
            $indexed[$row['bucket']] = (int) $row['total'];
        }

        $series = [];
        foreach ($this->growthMonths() as $month) {
            $series[] = [
                'label' => $month['label'],
                'value' => $indexed[$month['key']] ?? 0,
            ];
        }

        return $series;
    }
}
