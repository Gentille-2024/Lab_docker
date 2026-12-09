<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Validator;
use App\Models\Course;
use App\Models\Department;
use App\Models\Mark;
use App\Models\Student;

final class StudentController
{
    private const PHOTO_DIR = APP_ROOT . '/public/uploads/students';
    private const PHOTO_MAX = 2 * 1024 * 1024; // 2 MB
    private const PHOTO_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    private Student $students;

    public function __construct()
    {
        require_auth();
        $this->students = new Student();
    }

    private function filters(): array
    {
        return [
            'q'          => trim((string)($_GET['q'] ?? '')),
            'department' => (string)($_GET['department'] ?? ''),
            'year'       => (string)($_GET['year'] ?? ''),
            'status'     => (string)($_GET['status'] ?? ''),
            'sort'       => (string)($_GET['sort'] ?? ''),
            'dir'        => (string)($_GET['dir'] ?? ''),
        ];
    }

    /** READ (list) */
    public function index(): void
    {
        $filters = $this->filters();
        $perPage = config('per_page');
        $page = max(1, (int)($_GET['page'] ?? 1));

        [$rows, $total] = $this->students->paginate($filters, $page, $perPage);
        $pages = max(1, (int)ceil($total / $perPage));

        view('students/index', [
            'title'       => __('nav.students'),
            'students'    => $rows,
            'total'       => $total,
            'page'        => min($page, $pages),
            'pages'       => $pages,
            'perPage'     => $perPage,
            'filters'     => $filters,
            'departments' => (new Department())->options(),
        ]);
    }

    /** READ (single profile with marks) */
    public function show(int $id): void
    {
        $student = $this->findOr404($id);
        $marks = (new Mark())->forStudent($id);

        view('students/show', [
            'title'   => $student['first_name'] . ' ' . $student['last_name'],
            'student' => $student,
            'marks'   => $marks,
            'summary' => Mark::summary($marks),
            'courses' => (new Course())->forStudent($student),
        ]);
        clear_input();
    }

    /** Printable student ID card with a QR verification code */
    public function card(int $id): void
    {
        $student = $this->findOr404($id);
        view('students/card', [
            'title'   => __('card.title') . ' · ' . $student['first_name'] . ' ' . $student['last_name'],
            'student' => $student,
        ], 'print');
    }

    /** Printable result slip for one academic year, with a QR verification code */
    public function slip(int $id): void
    {
        $student = $this->findOr404($id);
        $year = (string)($_GET['ay'] ?? '');
        $all = (new Mark())->forStudent($id);
        $years = array_values(array_unique(array_column($all, 'academic_year')));
        if (!in_array($year, $years, true)) {
            $year = $years[0] ?? current_academic_year();
        }
        $marks = array_values(array_filter($all, fn($m) => $m['academic_year'] === $year));

        view('students/slip', [
            'title'   => __('slip.title') . ' · ' . $student['first_name'] . ' ' . $student['last_name'],
            'student' => $student,
            'year'    => $year,
            'years'   => $years,
            'marks'   => $marks,
            'summary' => Mark::summary($marks),
        ], 'print');
    }

    /** CREATE - form */
    public function create(): void
    {
        view('students/form', [
            'title'       => __('students.add'),
            'student'     => null,
            'departments' => (new Department())->options(),
        ]);
        clear_input();
    }

    /** CREATE - save */
    public function store(): void
    {
        $data = $_POST;
        $errors = $this->validate($data) + $this->validatePhoto();
        if ($errors) {
            with_input($data, $errors);
            flash('danger', __('flash.fix_errors'));
            redirect('students/create');
        }

        $data['photo'] = $this->storePhoto();
        $id = $this->students->create($data);
        flash('success', __('flash.student_created'));
        redirect("students/$id");
    }

    /** UPDATE - form */
    public function edit(int $id): void
    {
        $student = $this->findOr404($id);
        view('students/form', [
            'title'       => __('students.edit'),
            'student'     => $student,
            'departments' => (new Department())->options(),
        ]);
        clear_input();
    }

    /** UPDATE - save */
    public function update(int $id): void
    {
        $student = $this->findOr404($id);
        $data = $_POST;
        $errors = $this->validate($data, $id) + $this->validatePhoto();
        if ($errors) {
            with_input($data, $errors);
            flash('danger', __('flash.fix_errors'));
            redirect("students/$id/edit");
        }

        // Photo: keep, replace or remove (never taken from the form directly)
        $data['photo'] = $student['photo'];
        $new = $this->storePhoto();
        if ($new || !empty($_POST['remove_photo'])) {
            $this->deletePhoto($student['photo']);
            $data['photo'] = $new;
        }

        $this->students->update($id, $data);
        flash('success', __('flash.student_updated'));
        redirect("students/$id");
    }

    /** DELETE */
    public function destroy(int $id): void
    {
        $student = $this->findOr404($id);
        $this->students->delete($id); // marks are removed automatically (ON DELETE CASCADE)
        $this->deletePhoto($student['photo']);
        flash('success', __('flash.student_deleted', ['name' => $student['first_name'] . ' ' . $student['last_name']]));
        redirect('students');
    }

    /** Export filtered list as CSV (opens in Excel) */
    public function export(): void
    {
        $rows = $this->students->export($this->filters());

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="students-' . date('Y-m-d') . '.csv"');

        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel
        fputcsv($out, ['Reg Number', 'First Name', 'Last Name', 'Email', 'Phone', 'Gender', 'Date of Birth', 'Department', 'Year', 'Status', 'Registered On']);
        foreach ($rows as $r) {
            fputcsv($out, [
                $r['reg_number'], $r['first_name'], $r['last_name'], $r['email'], $r['phone'], $r['gender'],
                $r['date_of_birth'], $r['department_name'], $r['year_of_study'], $r['status'], $r['created_at'],
            ]);
        }
        fclose($out);
    }

    /* ---------------- Photos ---------------- */

    private function validatePhoto(): array
    {
        $file = $_FILES['photo'] ?? null;
        if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) {
            return [];
        }
        if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > self::PHOTO_MAX) {
            return ['photo' => __('photo.too_big')];
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if (!isset(self::PHOTO_TYPES[$mime]) || !@getimagesize($file['tmp_name'])) {
            return ['photo' => __('photo.bad_type')];
        }
        return [];
    }

    /** Saves the uploaded photo with a random name; returns the file name or null. */
    private function storePhoto(): ?string
    {
        $file = $_FILES['photo'] ?? null;
        if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
            return null;
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $name = bin2hex(random_bytes(16)) . '.' . self::PHOTO_TYPES[$mime];

        if (!is_dir(self::PHOTO_DIR)) {
            mkdir(self::PHOTO_DIR, 0775, true);
        }
        if (!move_uploaded_file($file['tmp_name'], self::PHOTO_DIR . '/' . $name)) {
            return null;
        }
        return $name;
    }

    private function deletePhoto(?string $name): void
    {
        if ($name && preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $name)) {
            @unlink(self::PHOTO_DIR . '/' . $name);
        }
    }

    /* ---------------- Validation ---------------- */

    private function validate(array $data, ?int $id = null): array
    {
        $v = new Validator($data, [
            'reg_number'    => 'required|digits|min:6|max:20',
            'first_name'    => 'required|max:50|regex:/^[\pL\s\'-]+$/u',
            'last_name'     => 'required|max:50|regex:/^[\pL\s\'-]+$/u',
            'email'         => 'required|email|max:100',
            'phone'         => 'phone',
            'gender'        => 'required|in:' . implode(',', Student::GENDERS),
            'date_of_birth' => 'date',
            'department_id' => 'required|digits',
            'year_of_study' => 'required|between:1,5',
            'status'        => 'required|in:' . implode(',', Student::STATUSES),
        ], [
            'reg_number'    => __('field.reg_number'),
            'first_name'    => __('field.first_name'),
            'last_name'     => __('field.last_name'),
            'email'         => __('field.email'),
            'phone'         => __('field.phone'),
            'gender'        => __('field.gender'),
            'date_of_birth' => __('field.date_of_birth'),
            'department_id' => __('field.department'),
            'year_of_study' => __('field.year_of_study'),
            'status'        => __('field.status'),
        ]);

        $v->passes();
        $errors = $v->errors();

        if (!isset($errors['email']) && $this->students->exists('email', strtolower(trim($data['email'])), $id)) {
            $errors['email'] = __('students.email_taken');
        }
        if (!isset($errors['reg_number']) && $this->students->exists('reg_number', trim($data['reg_number']), $id)) {
            $errors['reg_number'] = __('students.reg_taken');
        }
        if (!isset($errors['department_id']) && !(new Department())->find((int)$data['department_id'])) {
            $errors['department_id'] = __('students.bad_department');
        }
        return $errors;
    }

    private function findOr404(int $id): array
    {
        $student = $this->students->find($id);
        if (!$student) {
            flash('warning', __('flash.student_not_found'));
            redirect('students');
        }
        return $student;
    }
}
