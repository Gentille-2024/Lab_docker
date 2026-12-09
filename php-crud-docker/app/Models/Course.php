<?php
declare(strict_types=1);

namespace App\Models;

final class Course extends Model
{
    /** Courses with how many marks are recorded and the average mark. */
    public function all(array $f = []): array
    {
        $where = [];
        $params = [];
        if (!empty($f['department'])) {
            $where[] = 'c.department_id = ?';
            $params[] = (int)$f['department'];
        }
        if (!empty($f['year'])) {
            $where[] = 'c.year_of_study = ?';
            $params[] = (int)$f['year'];
        }
        $sql = 'SELECT c.*, d.code AS department_code, d.name AS department_name,
                       COUNT(m.id) AS marks_count, AVG(m.mark) AS average
                  FROM courses c
                  JOIN departments d ON d.id = c.department_id
             LEFT JOIN marks m ON m.course_id = c.id
                 ' . ($where ? 'WHERE ' . implode(' AND ', $where) : '') . '
              GROUP BY c.id
              ORDER BY d.code, c.year_of_study, c.semester, c.code';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT c.*, d.code AS department_code, d.name AS department_name
               FROM courses c JOIN departments d ON d.id = c.department_id WHERE c.id = ?'
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /** Courses a student can take: same department, any year up to theirs. */
    public function forStudent(array $student): array
    {
        $stmt = $this->db->prepare(
            'SELECT id, code, name, credits, year_of_study, semester FROM courses
              WHERE department_id = ? AND year_of_study <= ?
           ORDER BY year_of_study DESC, semester, code'
        );
        $stmt->execute([$student['department_id'], $student['year_of_study']]);
        return $stmt->fetchAll();
    }

    /** Students in the course's department and year, with their mark for an academic year. */
    public function roster(array $course, string $academicYear): array
    {
        $stmt = $this->db->prepare(
            "SELECT s.id, s.reg_number, s.first_name, s.last_name, s.photo, s.status, m.mark
               FROM students s
          LEFT JOIN marks m ON m.student_id = s.id AND m.course_id = ? AND m.academic_year = ?
              WHERE (s.department_id = ? AND s.year_of_study = ? AND s.status <> 'Graduated')
                 OR m.id IS NOT NULL
           ORDER BY s.last_name, s.first_name"
        );
        $stmt->execute([$course['id'], $academicYear, $course['department_id'], $course['year_of_study']]);
        return $stmt->fetchAll();
    }

    private function values(array $d): array
    {
        return [
            strtoupper(trim($d['code'])), trim($d['name']), (int)$d['credits'], (int)$d['department_id'],
            (int)$d['year_of_study'], (int)$d['semester'], trim($d['description'] ?? '') ?: null,
        ];
    }

    public function create(array $d): int
    {
        $this->db->prepare(
            'INSERT INTO courses (code, name, credits, department_id, year_of_study, semester, description)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        )->execute($this->values($d));
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $d): void
    {
        $this->db->prepare(
            'UPDATE courses SET code = ?, name = ?, credits = ?, department_id = ?, year_of_study = ?,
                    semester = ?, description = ? WHERE id = ?'
        )->execute([...$this->values($d), $id]);
    }

    /** Deletes the course and all its marks together (all or nothing). Returns how many marks were removed. */
    public function delete(int $id): int
    {
        $this->db->beginTransaction();
        try {
            $marks = $this->db->prepare('DELETE FROM marks WHERE course_id = ?');
            $marks->execute([$id]);
            $this->db->prepare('DELETE FROM courses WHERE id = ?')->execute([$id]);
            $this->db->commit();
            return $marks->rowCount();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function marksCount(int $id): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM marks WHERE course_id = ?');
        $stmt->execute([$id]);
        return (int)$stmt->fetchColumn();
    }

    public function codeExists(string $code, ?int $exceptId = null): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM courses WHERE code = ? AND id <> ?');
        $stmt->execute([strtoupper($code), $exceptId ?? 0]);
        return (int)$stmt->fetchColumn() > 0;
    }

    public function count(): int
    {
        return (int)$this->db->query('SELECT COUNT(*) FROM courses')->fetchColumn();
    }
}
