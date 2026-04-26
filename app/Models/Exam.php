<?php

declare(strict_types=1);

namespace App\Models;

final class Exam extends BaseModel
{
    public function examForCourse(int $courseId, bool $withQuestions = false): ?array
    {
        $exam = $this->fetchOne(
            'SELECT * FROM exams WHERE course_id = :course_id LIMIT 1',
            ['course_id' => $courseId]
        );

        if (!$exam) {
            return null;
        }

        if ($withQuestions) {
            $exam['questions'] = $this->questions((int) $exam['id']);
        }

        return $exam;
    }

    public function questions(int $examId): array
    {
        $questions = $this->fetchAll(
            'SELECT * FROM exam_questions WHERE exam_id = :exam_id ORDER BY order_index ASC',
            ['exam_id' => $examId]
        );

        foreach ($questions as &$question) {
            $question['options'] = $this->fetchAll(
                'SELECT * FROM exam_options WHERE question_id = :question_id ORDER BY option_label ASC',
                ['question_id' => $question['id']]
            );
        }

        return $questions;
    }

    public function saveExam(int $courseId, int $teacherId, array $data): void
    {
        $course = (new Course())->findById($courseId);

        if (!$course || (int) $course['teacher_id'] !== $teacherId) {
            throw new \RuntimeException('Curso no encontrado.', 404);
        }

        $questions = $data['questions'] ?? [];

        if (count($questions) !== 10) {
            throw new \RuntimeException('Debes definir exactamente 10 preguntas.');
        }

        foreach ($questions as $index => $questionData) {
            $questionText = trim((string) ($questionData['text'] ?? ''));
            $options = $questionData['options'] ?? [];
            $correct = strtolower((string) ($questionData['correct_option'] ?? ''));

            if ($questionText === '') {
                throw new \RuntimeException('La pregunta ' . ((int) $index + 1) . ' no puede quedar vacía.');
            }

            if (count($options) !== 4) {
                throw new \RuntimeException('Cada pregunta debe contener 4 opciones.');
            }

            foreach (['a', 'b', 'c', 'd'] as $label) {
                if (trim((string) ($options[$label] ?? '')) === '') {
                    throw new \RuntimeException('La opción ' . strtoupper($label) . ' de la pregunta ' . ((int) $index + 1) . ' es obligatoria.');
                }
            }

            if (!in_array($correct, ['a', 'b', 'c', 'd'], true)) {
                throw new \RuntimeException('La respuesta correcta de la pregunta ' . ((int) $index + 1) . ' no es válida.');
            }
        }

        $this->transaction(function () use ($courseId, $data, $questions): void {
            $exam = $this->examForCourse($courseId);

            if ($exam) {
                $examId = (int) $exam['id'];
                $this->execute(
                    'UPDATE exams
                     SET title = :title,
                         description = :description,
                         passing_score = 8,
                         attempts_allowed = :attempts_allowed,
                         updated_at = NOW()
                     WHERE id = :id',
                    [
                        'title' => trim((string) ($data['title'] ?? 'Examen final')),
                        'description' => trim((string) ($data['description'] ?? 'Evaluación final del curso')),
                        'attempts_allowed' => max(1, (int) ($data['attempts_allowed'] ?? 1)),
                        'id' => $examId,
                    ]
                );

                $this->execute(
                    'DELETE eo FROM exam_options eo
                     INNER JOIN exam_questions eq ON eq.id = eo.question_id
                     WHERE eq.exam_id = :exam_id',
                    ['exam_id' => $examId]
                );
                $this->execute('DELETE FROM exam_questions WHERE exam_id = :exam_id', ['exam_id' => $examId]);
            } else {
                $examId = $this->insert(
                    'INSERT INTO exams (course_id, title, description, passing_score, attempts_allowed, created_at, updated_at)
                     VALUES (:course_id, :title, :description, 8, :attempts_allowed, NOW(), NOW())',
                    [
                        'course_id' => $courseId,
                        'title' => trim((string) ($data['title'] ?? 'Examen final')),
                        'description' => trim((string) ($data['description'] ?? 'Evaluación final del curso')),
                        'attempts_allowed' => max(1, (int) ($data['attempts_allowed'] ?? 1)),
                    ]
                );
            }

            foreach ($questions as $index => $questionData) {
                $options = $questionData['options'] ?? [];
                $correct = strtolower((string) ($questionData['correct_option'] ?? 'a'));

                $questionId = $this->insert(
                    'INSERT INTO exam_questions (exam_id, question_text, order_index, created_at, updated_at)
                     VALUES (:exam_id, :question_text, :order_index, NOW(), NOW())',
                    [
                        'exam_id' => $examId,
                        'question_text' => trim((string) ($questionData['text'] ?? '')),
                        'order_index' => (int) $index + 1,
                    ]
                );

                foreach ($options as $label => $optionText) {
                    $this->insert(
                        'INSERT INTO exam_options (question_id, option_label, option_text, is_correct, created_at, updated_at)
                         VALUES (:question_id, :option_label, :option_text, :is_correct, NOW(), NOW())',
                        [
                            'question_id' => $questionId,
                            'option_label' => strtolower((string) $label),
                            'option_text' => trim((string) $optionText),
                            'is_correct' => strtolower((string) $label) === $correct ? 1 : 0,
                        ]
                    );
                }
            }

            $this->execute(
                'UPDATE courses
                 SET attempts_allowed = :attempts_allowed,
                     updated_at = NOW()
                 WHERE id = :course_id',
                [
                    'attempts_allowed' => max(1, (int) ($data['attempts_allowed'] ?? 1)),
                    'course_id' => $courseId,
                ]
            );
        });
    }

    public function attemptsSummary(int $courseId, int $studentId): array
    {
        $exam = $this->examForCourse($courseId);
        $attempts = $this->fetchAll(
            'SELECT * FROM exam_attempts
             WHERE course_id = :course_id AND student_id = :student_id
             ORDER BY attempted_at DESC',
            ['course_id' => $courseId, 'student_id' => $studentId]
        );

        $allowed = (int) ($exam['attempts_allowed'] ?? 1);

        return [
            'attempts' => $attempts,
            'total' => count($attempts),
            'allowed' => $allowed,
            'remaining' => max(0, $allowed - count($attempts)),
            'latest' => $attempts[0] ?? null,
        ];
    }

    public function submit(int $courseId, int $studentId, array $answers): array
    {
        $exam = $this->examForCourse($courseId, true);

        if (!$exam) {
            throw new \RuntimeException('Este curso aún no tiene examen configurado.');
        }

        $courseModel = new Course();
        $enrollment = $courseModel->enrollmentFor($courseId, $studentId);

        if (!$enrollment) {
            throw new \RuntimeException('Debes estar inscrito para presentar el examen.', 403);
        }

        $summary = $this->attemptsSummary($courseId, $studentId);
        if ($summary['remaining'] <= 0) {
            throw new \RuntimeException('Ya no tienes intentos disponibles para este examen.');
        }

        $correctAnswers = 0;
        foreach ($exam['questions'] as $question) {
            $selected = strtolower((string) ($answers[$question['id']] ?? ''));
            $correct = '';

            foreach ($question['options'] as $option) {
                if ((int) $option['is_correct'] === 1) {
                    $correct = strtolower((string) $option['option_label']);
                    break;
                }
            }

            if ($selected !== '' && $selected === $correct) {
                $correctAnswers++;
            }
        }

        $score = (float) $correctAnswers;
        $passed = $score >= 8;

        $attemptId = $this->insert(
            'INSERT INTO exam_attempts (
                exam_id, course_id, student_id, enrollment_id, score, correct_answers, result, answers_json, attempted_at, created_at, updated_at
             ) VALUES (
                :exam_id, :course_id, :student_id, :enrollment_id, :score, :correct_answers, :result, :answers_json, NOW(), NOW(), NOW()
             )',
            [
                'exam_id' => $exam['id'],
                'course_id' => $courseId,
                'student_id' => $studentId,
                'enrollment_id' => $enrollment['id'],
                'score' => $score,
                'correct_answers' => $correctAnswers,
                'result' => $passed ? 'passed' : 'failed',
                'answers_json' => json_encode($answers, JSON_UNESCAPED_UNICODE),
            ]
        );

        $newSummary = $this->attemptsSummary($courseId, $studentId);
        $courseModel->markOutcomeFromExam($enrollment['id'], $passed, !$passed && $newSummary['remaining'] === 0);

        return [
            'attempt_id' => $attemptId,
            'score' => $score,
            'correct_answers' => $correctAnswers,
            'passed' => $passed,
            'remaining' => $newSummary['remaining'],
            'exam' => $exam,
            'enrollment' => $enrollment,
        ];
    }
}
