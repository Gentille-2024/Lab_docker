<?php
declare(strict_types=1);

namespace App\Models;

final class Mark extends Model
{
    /**
     * Grading scale: [minimum mark, letter, grade points].
     * Pass mark is 50. Adjust here if your university uses a different scale.
     */
    public const SCALE = [
        [70, 'A', 4.0],
        [60, 'B', 3.0],
        [50, 'C', 2.0],
        [0,  'F', 0.0],
    ];

    /** @return array{0:string,1:float} letter and grade points */
    public static function grade(float $mark): array
    {
        foreach (self::SCALE as [$min, $letter, $points]) {
            if ($mark >= $min) {
                return [$letter, $points];
            }
        }
        return ['F', 0.0];
    }

    public function forStudent(int $studentId): array
    {
        $stmt = $this->db->prepare(
            'SELECT m.*, c.code, c.name, c.credits, c.year_of_study, c.semester
               FROM marks m JOIN courses c ON c.id = m.course_id
              WHERE m.student_id = ?
           ORDER BY m.academic_year DESC, c.year_of_study DESC, c.semester, c.code'
        );
        $stmt->execute([$studentId]);
        return $stmt->fetchAll();
    }

    /** Credit-weighted average mark, GPA (4.0 scale), credits earned. */
    public static function summary(array $marks): array
    {
        $credits = $weighted = $points = $earned = 0;
        foreach ($marks as $m) {
            $c = (int)$m['credits'];
            $credits += $c;
            $weighted += (float)$m['mark'] * $c;
            $points += self::grade((float)$m['mark'])[1] * $c;
            if ((float)$m['mark'] >= 50) {
                $earned += $c;
            }
        }
        return [
            'courses' => count($marks),
            'credits' => $credits,
            'earned'  => $earned,
            'average' => $credits ? round($weighted / $credits, 1) : null,
            'gpa'     => $credits ? round($points / $credits, 2) : null,
        ];
    }

    /** Insert or update one mark. */
    public function save(int $studentId, int $courseId, string $academicYear, float $mark): void
    {
        $this->db->prepare(
            'INSERT INTO marks (student_id, course_id, academic_year, mark) VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE mark = VALUES(mark)'
        )->execute([$studentId, $courseId, $academicYear, $mark]);
    }

    public function remove(int $studentId, int $courseId, string $academicYear): void
    {
        $this->db->prepare('DELETE FROM marks WHERE student_id = ? AND course_id = ? AND academic_year = ?')
            ->execute([$studentId, $courseId, $academicYear]);
    }

    public function deleteForStudent(int $markId, int $studentId): bool
    {
        $stmt = $this->db->prepare('DELETE FROM marks WHERE id = ? AND student_id = ?');
        $stmt->execute([$markId, $studentId]);
        return $stmt->rowCount() > 0;
    }

    /** Best students by credit-weighted average (dashboard). */
    public function topStudents(int $limit = 5): array
    {
        return $this->db->query(
            "SELECT s.id, s.first_name, s.last_name, s.photo, s.year_of_study, d.code AS department_code,
                    SUM(m.mark * c.credits) / SUM(c.credits) AS average, COUNT(m.id) AS courses
               FROM marks m
               JOIN courses c ON c.id = m.course_id
               JOIN students s ON s.id = m.student_id
               JOIN departments d ON d.id = s.department_id
           GROUP BY s.id
           ORDER BY average DESC
              LIMIT " . (int)$limit
        )->fetchAll();
    }

    /**
     * Marks report: every student (rows) x every course (columns) for one
     * department, year of study and academic year.
     */
    public function matrix(int $departmentId, int $year, string $academicYear): array
    {
        $courses = $this->db->prepare(
            'SELECT id, code, name, credits, semester FROM courses
              WHERE department_id = ? AND year_of_study = ?
           ORDER BY semester, code'
        );
        $courses->execute([$departmentId, $year]);
        $courses = $courses->fetchAll();

        $students = $this->db->prepare(
            'SELECT id, reg_number, first_name, last_name, photo, status FROM students
              WHERE department_id = ? AND year_of_study = ?
           ORDER BY last_name, first_name'
        );
        $students->execute([$departmentId, $year]);
        $students = $students->fetchAll();

        $marks = [];
        if ($courses) {
            $ids = implode(',', array_map('intval', array_column($courses, 'id')));
            $stmt = $this->db->prepare(
                "SELECT student_id, course_id, mark FROM marks
                  WHERE academic_year = ? AND course_id IN ($ids)"
            );
            $stmt->execute([$academicYear]);
            foreach ($stmt->fetchAll() as $m) {
                $marks[$m['student_id']][$m['course_id']] = (float)$m['mark'];
            }
        }

        // Overall % per student (weighted by credits) and average % per course
        $credits = array_column($courses, 'credits', 'id');
        foreach ($students as &$s) {
            $own = $marks[$s['id']] ?? [];
            $s['marks'] = $own;
            $w = 0;
            $total = 0;
            foreach ($own as $courseId => $mark) {
                $w += $credits[$courseId];
                $total += $mark * $credits[$courseId];
            }
            $s['overall'] = $w ? round($total / $w, 1) : null;
        }
        unset($s);

        foreach ($courses as &$c) {
            $col = array_filter(array_map(fn($s) => $s['marks'][$c['id']] ?? null, $students), fn($v) => $v !== null);
            $c['average'] = $col ? round(array_sum($col) / count($col), 1) : null;
            $c['graded'] = count($col);
        }
        unset($c);

        return [$courses, $students];
    }

    /**
     * Marks report for "All departments" and/or "All years": one row per student
     * with every course mark they have in the academic year (as a list) and their overall %.
     */
    public function overview(?int $departmentId, ?int $year, string $academicYear): array
    {
        $where = [];
        $params = [];
        if ($departmentId) {
            $where[] = 's.department_id = ?';
            $params[] = $departmentId;
        }
        if ($year) {
            $where[] = 's.year_of_study = ?';
            $params[] = $year;
        }
        $stmt = $this->db->prepare(
            'SELECT s.id, s.reg_number, s.first_name, s.last_name, s.photo, s.status, s.year_of_study,
                    d.code AS department_code, d.name AS department_name
               FROM students s JOIN departments d ON d.id = s.department_id
             ' . ($where ? 'WHERE ' . implode(' AND ', $where) : '') . '
           ORDER BY d.code, s.year_of_study, s.last_name, s.first_name'
        );
        $stmt->execute($params);
        $students = $stmt->fetchAll();
        if (!$students) {
            return [];
        }

        $ids = implode(',', array_map('intval', array_column($students, 'id')));
        $stmt = $this->db->prepare(
            "SELECT m.student_id, c.id AS course_id, c.code, c.name, c.credits, m.mark
               FROM marks m JOIN courses c ON c.id = m.course_id
              WHERE m.academic_year = ? AND m.student_id IN ($ids)
           ORDER BY c.semester, c.code"
        );
        $stmt->execute([$academicYear]);
        $byStudent = [];
        foreach ($stmt->fetchAll() as $m) {
            $byStudent[$m['student_id']][] = $m;
        }

        foreach ($students as &$s) {
            $s['marks'] = $byStudent[$s['id']] ?? [];
            $sum = self::summary($s['marks']);
            $s['overall'] = $sum['average'];
            $s['credits'] = $sum['credits'];
        }
        unset($s);
        return $students;
    }
}
