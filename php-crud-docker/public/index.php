<?php
declare(strict_types=1);

/*
 | Front controller: every request enters here (see public/.htaccess).
 */
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Controllers\AuthController;
use App\Controllers\CourseController;
use App\Controllers\DashboardController;
use App\Controllers\DepartmentController;
use App\Controllers\MarkController;
use App\Controllers\StudentController;
use App\Controllers\SystemController;
use App\Controllers\VerifyController;
use App\Core\Migrator;
use App\Core\Router;

$router = new Router();

// Authentication
$router->get('/login',   [AuthController::class, 'showLogin']);
$router->post('/login',  [AuthController::class, 'login']);
$router->post('/logout', [AuthController::class, 'logout']);

// Public: QR code verification of ID cards and result slips
$router->get('/verify/{id}/{token}', [VerifyController::class, 'show']);

// System status (containers, database, Redis, backups)
$router->get('/system', [SystemController::class, 'index']);

// Dashboard
$router->get('/', [DashboardController::class, 'index']);

// Students (CRUD)
$router->get('/students',              [StudentController::class, 'index']);
$router->get('/students/export',       [StudentController::class, 'export']);
$router->get('/students/create',       [StudentController::class, 'create']);
$router->post('/students',             [StudentController::class, 'store']);
$router->get('/students/{id}',         [StudentController::class, 'show']);
$router->get('/students/{id}/edit',    [StudentController::class, 'edit']);
$router->get('/students/{id}/card',    [StudentController::class, 'card']);
$router->get('/students/{id}/slip',    [StudentController::class, 'slip']);
$router->post('/students/{id}/update', [StudentController::class, 'update']);
$router->post('/students/{id}/delete', [StudentController::class, 'destroy']);

// Marks report (percentages) + marks on a student's profile
$router->get('/marks',        [MarkController::class, 'report']);
$router->get('/marks/export', [MarkController::class, 'export']);
$router->post('/students/{id}/marks',               [MarkController::class, 'store']);
$router->post('/students/{id}/marks/{mark}/delete', [MarkController::class, 'destroy']);

// Courses (CRUD) + mark sheet
$router->get('/courses',              [CourseController::class, 'index']);
$router->get('/courses/create',       [CourseController::class, 'create']);
$router->post('/courses',             [CourseController::class, 'store']);
$router->get('/courses/{id}',         [CourseController::class, 'show']);
$router->post('/courses/{id}/marks',  [CourseController::class, 'saveMarks']);
$router->get('/courses/{id}/edit',    [CourseController::class, 'edit']);
$router->post('/courses/{id}/update', [CourseController::class, 'update']);
$router->post('/courses/{id}/delete', [CourseController::class, 'destroy']);

// Departments (CRUD)
$router->get('/departments',              [DepartmentController::class, 'index']);
$router->get('/departments/create',       [DepartmentController::class, 'create']);
$router->post('/departments',             [DepartmentController::class, 'store']);
$router->get('/departments/{id}/edit',    [DepartmentController::class, 'edit']);
$router->post('/departments/{id}/update', [DepartmentController::class, 'update']);
$router->post('/departments/{id}/delete', [DepartmentController::class, 'destroy']);

try {
    Migrator::run(); // upgrades the database automatically when new features are added
    $router->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    view('errors/500', [
        'title'   => __('errors.500_title'),
        'message' => config('debug') ? $e->getMessage() : __('errors.db'),
    ], 'guest');
}
