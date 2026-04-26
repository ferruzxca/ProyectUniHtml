<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Course;
use App\Models\Exam;

final class CourseSetupService
{
    public function requestedStatus(array $input): string
    {
        return trim((string) ($input['course_status'] ?? 'draft')) === 'published' ? 'published' : 'draft';
    }

    public function validateCreationPayload(array $input, array $files, bool $publishing): array
    {
        $errors = [];

        if ($publishing && (($files['cover']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK)) {
            $errors['cover'][] = 'Debes subir una portada para publicar el curso.';
        }

        $attempts = $input['exam_attempts_allowed'] ?? 1;
        if ($attempts !== '' && filter_var($attempts, FILTER_VALIDATE_INT) === false) {
            $errors['exam_attempts_allowed'][] = 'Debes indicar un número entero de intentos.';
        }

        foreach (config('app.course_video_slots', []) as $slot => $label) {
            if ($publishing || $this->slotTouched($slot, $label, $input, $files)) {
                $errors = array_merge_recursive($errors, $this->validateVideoSlot($slot, $label, $input, $files));
            }
        }

        if ($publishing || $this->hasExamContent($input)) {
            $errors = array_merge_recursive($errors, $this->validateExamPayload($input));
        }

        return $errors;
    }

    public function applyCreationContent(int $courseId, int $teacherId, array $input, array $files): void
    {
        if ($this->shouldPersistVideos($input, $files)) {
            (new Course())->saveMainVideos($courseId, $teacherId, $this->videoPayload($input), $files);
        }

        if ($this->hasExamContent($input)) {
            (new Exam())->saveExam($courseId, $teacherId, $this->examPayload($input));
        }

        if ($this->requestedStatus($input) === 'published') {
            (new Course())->changeStatus($courseId, $teacherId, 'published');
        }
    }

    public function courseAttemptsAllowed(array $input): int
    {
        return max(1, (int) ($input['exam_attempts_allowed'] ?? 1));
    }

    private function videoPayload(array $input): array
    {
        $payload = [];

        foreach (config('app.course_video_slots', []) as $slot => $label) {
            $payload['title_' . $slot] = trim((string) ($input['title_' . $slot] ?? $label));
            $payload['short_description_' . $slot] = trim((string) ($input['short_description_' . $slot] ?? ''));
            $payload['duration_minutes_' . $slot] = max(1, (int) ($input['duration_minutes_' . $slot] ?? 10));
            $payload['source_type_' . $slot] = trim((string) ($input['source_type_' . $slot] ?? 'external'));
            $payload['external_url_' . $slot] = trim((string) ($input['external_url_' . $slot] ?? ''));
        }

        return $payload;
    }

    private function examPayload(array $input): array
    {
        return [
            'title' => trim((string) ($input['exam_title'] ?? 'Examen final')),
            'description' => trim((string) ($input['exam_description'] ?? 'Evaluación final del curso')),
            'attempts_allowed' => $this->courseAttemptsAllowed($input),
            'questions' => array_values((array) ($input['exam_questions'] ?? [])),
        ];
    }

    private function validateVideoSlot(int $slot, string $label, array $input, array $files): array
    {
        $errors = [];
        $sourceType = trim((string) ($input['source_type_' . $slot] ?? 'external'));
        $title = trim((string) ($input['title_' . $slot] ?? $label));
        $duration = (int) ($input['duration_minutes_' . $slot] ?? 10);
        $externalUrl = trim((string) ($input['external_url_' . $slot] ?? ''));
        $fileUploaded = $this->hasFileUpload($files['video_file_' . $slot] ?? null);

        if ($fileUploaded) {
            $sourceType = 'upload';
        }

        if (mb_strlen($title) < 3) {
            $errors['title_' . $slot][] = 'El título del video debe tener al menos 3 caracteres.';
        }

        if ($duration < 1) {
            $errors['duration_minutes_' . $slot][] = 'La duración del video debe ser mayor a 0.';
        }

        if ($sourceType === 'upload' && !$fileUploaded) {
            $errors['video_file_' . $slot][] = 'Debes subir un archivo para el video ' . $slot . '.';
        }

        if ($sourceType === 'external' && !filter_var($externalUrl, FILTER_VALIDATE_URL)) {
            $errors['external_url_' . $slot][] = 'Debes indicar una URL válida para el video ' . $slot . '.';
        }

        return $errors;
    }

    private function validateExamPayload(array $input): array
    {
        $errors = [];
        $questions = (array) ($input['exam_questions'] ?? []);

        if (count($questions) !== 10) {
            $errors['exam_questions'][] = 'Debes capturar exactamente 10 preguntas para el examen final.';

            return $errors;
        }

        for ($i = 1; $i <= 10; $i++) {
            $question = (array) ($questions[$i] ?? $questions[(string) $i] ?? []);
            $text = trim((string) ($question['text'] ?? ''));
            $options = (array) ($question['options'] ?? []);
            $correct = strtolower((string) ($question['correct_option'] ?? ''));

            if ($text === '') {
                $errors['exam_questions_' . $i][] = 'La pregunta ' . $i . ' no puede quedar vacía.';
            }

            foreach (['a', 'b', 'c', 'd'] as $label) {
                if (trim((string) ($options[$label] ?? '')) === '') {
                    $errors['exam_questions_' . $i][] = 'La opción ' . strtoupper($label) . ' de la pregunta ' . $i . ' es obligatoria.';
                }
            }

            if (!in_array($correct, ['a', 'b', 'c', 'd'], true)) {
                $errors['exam_questions_' . $i][] = 'Debes elegir una respuesta correcta válida en la pregunta ' . $i . '.';
            }
        }

        return $errors;
    }

    private function shouldPersistVideos(array $input, array $files): bool
    {
        foreach (config('app.course_video_slots', []) as $slot => $label) {
            if ($this->slotTouched($slot, $label, $input, $files)) {
                return true;
            }
        }

        return $this->requestedStatus($input) === 'published';
    }

    private function hasExamContent(array $input): bool
    {
        $defaultTitle = 'Examen final';
        $defaultDescription = 'Evaluación final del curso';

        if (trim((string) ($input['exam_title'] ?? $defaultTitle)) !== $defaultTitle) {
            return true;
        }

        if (trim((string) ($input['exam_description'] ?? $defaultDescription)) !== $defaultDescription) {
            return true;
        }

        $questions = (array) ($input['exam_questions'] ?? []);
        foreach ($questions as $question) {
            $question = (array) $question;

            if (trim((string) ($question['text'] ?? '')) !== '') {
                return true;
            }

            foreach ((array) ($question['options'] ?? []) as $option) {
                if (trim((string) $option) !== '') {
                    return true;
                }
            }
        }

        return $this->requestedStatus($input) === 'published';
    }

    private function slotTouched(int $slot, string $label, array $input, array $files): bool
    {
        if ($this->hasFileUpload($files['video_file_' . $slot] ?? null) || $this->hasFileUpload($files['thumbnail_' . $slot] ?? null)) {
            return true;
        }

        if (trim((string) ($input['external_url_' . $slot] ?? '')) !== '') {
            return true;
        }

        if (trim((string) ($input['short_description_' . $slot] ?? '')) !== '') {
            return true;
        }

        if (trim((string) ($input['source_type_' . $slot] ?? 'external')) !== 'external') {
            return true;
        }

        if (trim((string) ($input['title_' . $slot] ?? $label)) !== $label) {
            return true;
        }

        return (int) ($input['duration_minutes_' . $slot] ?? 10) !== 10;
    }

    private function hasFileUpload(?array $file): bool
    {
        return $file !== null && (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK);
    }
}
