<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Validator;
use App\Models\Department;

final class DepartmentController
{
    private Department $departments;

    public function __construct()
    {
        require_auth();
        $this->departments = new Department();
    }

    public function index(): void
    {
        view('departments/index', [
            'title'       => __('nav.departments'),
            'departments' => $this->departments->allWithCounts(),
        ]);
    }

    public function create(): void
    {
        view('departments/form', ['title' => __('departments.add'), 'department' => null]);
        clear_input();
    }

    public function store(): void
    {
        $errors = $this->validate($_POST);
        if ($errors) {
            with_input($_POST, $errors);
            flash('danger', __('flash.fix_errors'));
            redirect('departments/create');
        }
        $this->departments->create($_POST);
        flash('success', __('flash.department_created'));
        redirect('departments');
    }

    public function edit(int $id): void
    {
        $department = $this->findOr404($id);
        view('departments/form', ['title' => __('departments.edit'), 'department' => $department]);
        clear_input();
    }

    public function update(int $id): void
    {
        $this->findOr404($id);
        $errors = $this->validate($_POST, $id);
        if ($errors) {
            with_input($_POST, $errors);
            flash('danger', __('flash.fix_errors'));
            redirect("departments/$id/edit");
        }
        $this->departments->update($id, $_POST);
        flash('success', __('flash.department_updated'));
        redirect('departments');
    }

    public function destroy(int $id): void
    {
        $department = $this->findOr404($id);
        $removed = $this->departments->delete($id); // also removes its students, courses and marks

        // Remove deleted students' photos from disk
        foreach ($removed['photos'] as $photo) {
            if (preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $photo)) {
                @unlink(APP_ROOT . '/public/uploads/students/' . $photo);
            }
        }

        flash('success', ($removed['students'] || $removed['courses'])
            ? __('flash.department_deleted_all', [
                'name' => $department['name'], 'students' => $removed['students'],
                'courses' => $removed['courses'], 'marks' => $removed['marks'],
            ])
            : __('flash.department_deleted'));
        redirect('departments');
    }

    private function validate(array $data, ?int $id = null): array
    {
        $v = new Validator($data, [
            'code'        => 'required|max:10|regex:/^[A-Za-z0-9]+$/',
            'name'        => 'required|max:100',
            'description' => 'max:255',
        ], [
            'code' => __('field.code'), 'name' => __('field.name'), 'description' => __('field.description'),
        ]);
        $v->passes();
        $errors = $v->errors();

        if (!isset($errors['code']) && $this->departments->exists('code', strtoupper(trim($data['code'])), $id)) {
            $errors['code'] = __('departments.code_taken');
        }
        if (!isset($errors['name']) && $this->departments->exists('name', trim($data['name']), $id)) {
            $errors['name'] = __('departments.name_taken');
        }
        return $errors;
    }

    private function findOr404(int $id): array
    {
        $department = $this->departments->find($id);
        if (!$department) {
            flash('warning', __('flash.department_not_found'));
            redirect('departments');
        }
        return $department;
    }
}
