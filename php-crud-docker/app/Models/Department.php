<?php
declare(strict_types=1);

namespace App\Models;

final class Department extends Model
{
    /** All departments with their number of students. */
    public function allWithCounts(): array
    {
        return $this->db->query(
            'SELECT d.*, COUNT(s.id) AS students_count,
                    (SELECT COUNT(*) FROM courses c WHERE c.department_id = d.id) AS courses_count
               FROM departments d
          LEFT JOIN students s ON s.department_id = d.id
           GROUP BY d.id
           ORDER BY d.name'
        )->fetchAll();
    }

    public function options(): array
    {
        return $this->db->query('SELECT id, code, name FROM departments ORDER BY name')->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM departments WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function create(array $d): int
    {
        $stmt = $this->db->prepare('INSERT INTO departments (code, name, description) VALUES (?, ?, ?)');
        $stmt->execute([strtoupper($d['code']), $d['name'], ($d['description'] ?? '') ?: null]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $d): void
    {
        $stmt = $this->db->prepare('UPDATE departments SET code = ?, name = ?, description = ? WHERE id = ?');
        $stmt->execute([strtoupper($d['code']), $d['name'], ($d['description'] ?? '') ?: null, $id]);
    }

    /**
     * Deletes the department together with its students, courses and all related marks,
     * in one transaction (all or nothing).
     * Returns counts and the photo file names of deleted students (to remove from disk).
     */
    public function delete(int $id): array
    {
        $this->db->beginTransaction();
        try {
            $photos = $this->db->prepare('SELECT photo FROM students WHERE department_id = ? AND photo IS NOT NULL');
            $photos->execute([$id]);
            $photos = $photos->fetchAll(\PDO::FETCH_COLUMN);

            $marks = $this->db->prepare(
                'DELETE m FROM marks m
                   LEFT JOIN students s ON s.id = m.student_id
                   LEFT JOIN courses c ON c.id = m.course_id
                  WHERE s.department_id = ? OR c.department_id = ?'
            );
            $marks->execute([$id, $id]);

            $students = $this->db->prepare('DELETE FROM students WHERE department_id = ?');
            $students->execute([$id]);

            $courses = $this->db->prepare('DELETE FROM courses WHERE department_id = ?');
            $courses->execute([$id]);

            $this->db->prepare('DELETE FROM departments WHERE id = ?')->execute([$id]);
            $this->db->commit();

            return [
                'students' => $students->rowCount(),
                'courses'  => $courses->rowCount(),
                'marks'    => $marks->rowCount(),
                'photos'   => $photos,
            ];
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function studentCount(int $id): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM students WHERE department_id = ?');
        $stmt->execute([$id]);
        return (int)$stmt->fetchColumn();
    }

    public function exists(string $column, string $value, ?int $exceptId = null): bool
    {
        $column = in_array($column, ['code', 'name'], true) ? $column : 'code';
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM departments WHERE $column = ? AND id <> ?");
        $stmt->execute([$value, $exceptId ?? 0]);
        return (int)$stmt->fetchColumn() > 0;
    }
}
