<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\Course;
use App\Models\Mark;
use App\Models\Student;

/** Add, change or remove a single mark from a student's profile. */
final class MarkController
{
    public function __construct()
    {
        require_auth();
    }

    public function store(int $studentId): void
    {
        $student = (new Student())->find($studentId);
        if (!$student) {
            flash('warning', __('flash.student_not_found'));
            redirect('students');
        }

        $courseId = (int)($_POST['course_id'] ?? 0);
        $year = (string)($_POST['academic_year'] ?? '');
        $value = trim(str_replace(',', '.', (string)($_POST['mark'] ?? '')));

        $allowed = array_column((new Course())->forStudent($student), 'id');
        $errors = [];
        if (!in_array($courseId, $allowed, true)) {
            $errors['course_id'] = __('marks.bad_course');
        }
        if (!in_array($year, academic_years(), true)) {
            $errors['academic_year'] = __('marks.bad_year');
        }
        if ($value === '' || !is_numeric($value) || $value < 0 || $value > 100) {
            $errors['mark'] = __('validation.between', ['label' => __('field.mark'), 'lo' => 0, 'hi' => 100]);
        }

        if ($errors) {
            with_input($_POST, $errors);
            flash('danger', __('flash.fix_errors'));
        } else {
            (new Mark())->save($studentId, $courseId, $year, (float)$value);
            flash('success', __('marks.saved'));
        }
        header('Location: /students/' . $studentId . '#marks');
        exit;
    }

    public function destroy(int $studentId, int $markId): void
    {
        if ((new Mark())->deleteForStudent($markId, $studentId)) {
            flash('success', __('marks.deleted'));
        }
        header('Location: /students/' . $studentId . '#marks');
        exit;
    }
}
