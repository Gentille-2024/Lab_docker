<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\Course;
use App\Models\Mark;
use App\Models\Student;

final class DashboardController
{
    public function index(): void
    {
        require_auth();
        view('dashboard', [
            'title'   => __('nav.dashboard'),
            'stats'   => (new Student())->stats(),
            'top'     => (new Mark())->topStudents(5),
            'courses' => (new Course())->count(),
        ]);
    }
}
