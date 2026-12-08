<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\Course;
use App\Models\Department;
use App\Models\Mark;
use App\Models\Student;

/** Marks report, plus adding/removing a single mark from a student's profile. */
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

    /** Filters for the report, with sensible defaults (CSE, Year 4, current academic year). */
    private function reportFilters(array $departments): array
    {
        $ids = array_map('intval', array_column($departments, 'id'));
        $dept = (int)($_GET['department'] ?? 0);
        if (!in_array($dept, $ids, true)) {
            $cse = array_values(array_filter($departments, fn($d) => $d['code'] === 'CSE'));
            $dept = $cse ? (int)$cse[0]['id'] : ($ids[0] ?? 0);
        }
        $year = (int)($_GET['year'] ?? 4);
        $ay = (string)($_GET['ay'] ?? '');

        return [
            'department' => $dept,
            'year'       => $year >= 1 && $year <= 5 ? $year : 4,
            'ay'         => in_array($ay, academic_years(), true) ? $ay : current_academic_year(),
        ];
    }

    /** Marks report: students x courses, in percentages. */
    public function report(): void
    {
        $departments = (new Department())->options();
        $f = $this->reportFilters($departments);
        [$courses, $students] = (new Mark())->matrix($f['department'], $f['year'], $f['ay']);

        view('marks/report', [
            'title'       => __('report.title'),
            'filters'     => $f,
            'departments' => $departments,
            'department'  => current(array_filter($departments, fn($d) => (int)$d['id'] === $f['department'])) ?: null,
            'courses'     => $courses,
            'students'    => $students,
        ]);
    }

    /** Same report as a CSV file (opens in Excel). */
    public function export(): void
    {
        $departments = (new Department())->options();
        $f = $this->reportFilters($departments);
        [$courses, $students] = (new Mark())->matrix($f['department'], $f['year'], $f['ay']);
        $dept = current(array_filter($departments, fn($d) => (int)$d['id'] === $f['department']));
        $pct = fn($v) => $v === null ? '' : fmt_mark($v) . '%';

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="marks-' . ($dept['code'] ?? 'all') . '-year' . $f['year'] . '-' . $f['ay'] . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Marks report: ' . ($dept['name'] ?? '') . ', Year ' . $f['year'] . ', ' . $f['ay']]);
        fputcsv($out, array_merge(['No.', 'Reg Number', 'Student', 'Status'],
            array_map(fn($c) => $c['code'] . ' ' . $c['name'] . ' (' . $c['credits'] . ' cr)', $courses), ['Overall %', 'Grade']));
        foreach ($students as $i => $s) {
            $row = [$i + 1, $s['reg_number'], $s['first_name'] . ' ' . $s['last_name'], $s['status']];
            foreach ($courses as $c) {
                $row[] = $pct($s['marks'][$c['id']] ?? null);
            }
            $row[] = $pct($s['overall']);
            $row[] = $s['overall'] === null ? '' : Mark::grade($s['overall'])[0];
            fputcsv($out, $row);
        }
        fputcsv($out, array_merge(['', '', 'Course average', ''], array_map(fn($c) => $pct($c['average']), $courses)));
        fclose($out);
    }
}
