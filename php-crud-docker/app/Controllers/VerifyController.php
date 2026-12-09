<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\Mark;
use App\Models\Student;

/**
 * Public page opened by scanning the QR code on an ID card or result slip.
 * No sign-in needed. The link only works if its signed code matches,
 * so nobody can guess other students' pages or edit the link.
 */
final class VerifyController
{
    public function show(int $id, string $token): void
    {
        $student = (new Student())->find($id);
        $valid = $student && hash_equals(verify_token($student), $token);

        $results = null;
        if ($valid) {
            $all = (new Mark())->forStudent($id);
            $year = $all[0]['academic_year'] ?? null;
            if ($year) {
                $marks = array_values(array_filter($all, fn($m) => $m['academic_year'] === $year));
                $results = ['year' => $year, 'marks' => $marks, 'summary' => Mark::summary($marks)];
            }
        }

        if (!$valid) {
            http_response_code(404);
        }
        view('verify', [
            'title'   => __('verify.title'),
            'valid'   => $valid,
            'student' => $valid ? $student : null,
            'results' => $results,
        ], 'guest');
    }
}
