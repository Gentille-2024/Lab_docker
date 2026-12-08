<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Validator;
use App\Models\Course;
use App\Models\Department;
use App\Models\Mark;

final class CourseController
{
    private Course $courses;

    public function __construct()
    {
        require_auth();
        $this->courses = new Course();
    }

    public function index(): void
    {
        $filters = [
            'department' => (string)($_GET['department'] ?? ''),
            'year'       => (string)($_GET['year'] ?? ''),
        ];
        view('courses/index', [
            'title'       => __('nav.courses'),
            'courses'     => $this->courses->all($filters),
            'filters'     => $filters,
            'departments' => (new Department())->options(),
        ]);
    }

    /** Mark sheet: enter marks for every student of the course at once. */
    public function show(int $id): void
    {
        $course = $this->findOr404($id);
        $year = $this->academicYear($_GET['ay'] ?? '');
        $roster = $this->courses->roster($course, $year);
        $graded = array_filter($roster, fn($r) => $r['mark'] !== null);

        view('courses/show', [
            'title'        => $course['code'] . ' · ' . $course['name'],
            'course'       => $course,
            'academicYear' => $year,
            'roster'       => $roster,
            'stats'        => [
                'graded'  => count($graded),
                'average' => $graded ? round(array_sum(array_column($graded, 'mark')) / count($graded), 1) : null,
                'passed'  => count(array_filter($graded, fn($r) => (float)$r['mark'] >= 50)),
            ],
        ]);
    }

    /** Save the whole mark sheet. Empty box = remove that mark. */
    public function saveMarks(int $id): void
    {
        $course = $this->findOr404($id);
        $year = $this->academicYear($_POST['academic_year'] ?? '');
        $allowed = array_column($this->courses->roster($course, $year), null, 'id');
        $marks = new Mark();
        $saved = $removed = 0;
        $invalid = [];

        foreach ((array)($_POST['marks'] ?? []) as $studentId => $value) {
            $studentId = (int)$studentId;
            if (!isset($allowed[$studentId])) {
                continue;
            }
            $value = trim(str_replace(',', '.', (string)$value));
            $current = $allowed[$studentId]['mark'];

            if ($value === '') {
                if ($current !== null) {
                    $marks->remove($studentId, $id, $year);
                    $removed++;
                }
                continue;
            }
            if (!is_numeric($value) || $value < 0 || $value > 100) {
                $invalid[] = $allowed[$studentId]['first_name'] . ' ' . $allowed[$studentId]['last_name'];
                continue;
            }
            if ($current === null || (float)$current !== (float)$value) {
                $marks->save($studentId, $id, $year, (float)$value);
                $saved++;
            }
        }

        flash('success', __('marks.sheet_saved', ['saved' => $saved, 'removed' => $removed]));
        if ($invalid) {
            flash('danger', __('marks.sheet_invalid', ['names' => implode(', ', $invalid)]));
        }
        header('Location: ' . url("courses/$id", ['ay' => $year]));
        exit;
    }

    public function create(): void
    {
        view('courses/form', [
            'title'       => __('courses.add'),
            'course'      => null,
            'departments' => (new Department())->options(),
        ]);
        clear_input();
    }

    public function store(): void
    {
        $errors = $this->validate($_POST);
        if ($errors) {
            with_input($_POST, $errors);
            flash('danger', __('flash.fix_errors'));
            redirect('courses/create');
        }
        $id = $this->courses->create($_POST);
        flash('success', __('flash.course_created'));
        redirect("courses/$id");
    }

    public function edit(int $id): void
    {
        view('courses/form', [
            'title'       => __('courses.edit'),
            'course'      => $this->findOr404($id),
            'departments' => (new Department())->options(),
        ]);
        clear_input();
    }

    public function update(int $id): void
    {
        $this->findOr404($id);
        $errors = $this->validate($_POST, $id);
        if ($errors) {
            with_input($_POST, $errors);
            flash('danger', __('flash.fix_errors'));
            redirect("courses/$id/edit");
        }
        $this->courses->update($id, $_POST);
        flash('success', __('flash.course_updated'));
        redirect('courses');
    }

    public function destroy(int $id): void
    {
        $course = $this->findOr404($id);
        $count = $this->courses->marksCount($id);
        if ($count > 0) {
            flash('danger', __('flash.course_has_marks', ['name' => $course['name'], 'n' => $count]));
            redirect('courses');
        }
        $this->courses->delete($id);
        flash('success', __('flash.course_deleted'));
        redirect('courses');
    }

    private function validate(array $data, ?int $id = null): array
    {
        $v = new Validator($data, [
            'code'          => 'required|max:15|regex:/^[A-Za-z0-9]+$/',
            'name'          => 'required|max:120',
            'credits'       => 'required|between:1,30',
            'department_id' => 'required|digits',
            'year_of_study' => 'required|between:1,5',
            'semester'      => 'required|in:1,2',
            'description'   => 'max:255',
        ], [
            'code'          => __('field.code'),
            'name'          => __('field.name'),
            'credits'       => __('field.credits'),
            'department_id' => __('field.department'),
            'year_of_study' => __('field.year_of_study'),
            'semester'      => __('field.semester'),
            'description'   => __('field.description'),
        ]);
        $v->passes();
        $errors = $v->errors();

        if (!isset($errors['code']) && $this->courses->codeExists(trim($data['code']), $id)) {
            $errors['code'] = __('courses.code_taken');
        }
        if (!isset($errors['department_id']) && !(new Department())->find((int)$data['department_id'])) {
            $errors['department_id'] = __('students.bad_department');
        }
        return $errors;
    }

    private function academicYear(string $value): string
    {
        return in_array($value, academic_years(), true) ? $value : current_academic_year();
    }

    private function findOr404(int $id): array
    {
        $course = $this->courses->find($id);
        if (!$course) {
            flash('warning', __('flash.course_not_found'));
            redirect('courses');
        }
        return $course;
    }
}
