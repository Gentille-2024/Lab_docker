<?php
declare(strict_types=1);

namespace App\Models;

final class Department extends Model
{
    /** All departments with their number of students. */
    public function allWithCounts(): array
    {
        return $this->db->query(
            'SELECT d.*, COUNT(s.id) AS students_count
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

    public function delete(int $id): void
    {
        $this->db->prepare('DELETE FROM departments WHERE id = ?')->execute([$id]);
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
