<?php
declare(strict_types=1);

namespace App\Models;

final class Student extends Model
{
    public const STATUSES = ['Active', 'Suspended', 'Graduated'];
    public const GENDERS  = ['Male', 'Female'];

    private const SORTABLE = [
        'reg_number' => 's.reg_number',
        'name'       => 's.last_name',
        'department' => 'd.name',
        'year'       => 's.year_of_study',
        'status'     => 's.status',
        'created'    => 's.created_at',
    ];

    private const FIELDS = [
        'reg_number', 'first_name', 'last_name', 'email', 'phone',
        'gender', 'date_of_birth', 'department_id', 'year_of_study', 'status', 'photo',
    ];

    /** Build WHERE clause from filters. */
    private function where(array $f): array
    {
        $sql = [];
        $params = [];

        if (!empty($f['q'])) {
            $sql[] = "(s.reg_number LIKE :q1 OR s.email LIKE :q2 OR CONCAT(s.first_name, ' ', s.last_name) LIKE :q3)";
            $params['q1'] = $params['q2'] = $params['q3'] = '%' . $f['q'] . '%';
        }
        if (!empty($f['department'])) {
            $sql[] = 's.department_id = :dep';
            $params['dep'] = (int)$f['department'];
        }
        if (!empty($f['year'])) {
            $sql[] = 's.year_of_study = :year';
            $params['year'] = (int)$f['year'];
        }
        if (!empty($f['status']) && in_array($f['status'], self::STATUSES, true)) {
            $sql[] = 's.status = :status';
            $params['status'] = $f['status'];
        }

        return [$sql ? 'WHERE ' . implode(' AND ', $sql) : '', $params];
    }

    private function orderBy(array $f): string
    {
        $col = self::SORTABLE[$f['sort'] ?? ''] ?? 's.created_at';
        $dir = strtolower($f['dir'] ?? '') === 'asc' ? 'ASC' : 'DESC';
        return "ORDER BY $col $dir, s.id DESC";
    }

    /** Filtered, sorted, paginated list. Returns [rows, total]. */
    public function paginate(array $filters, int $page, int $perPage): array
    {
        [$where, $params] = $this->where($filters);
        $base = "FROM students s JOIN departments d ON d.id = s.department_id $where";

        $count = $this->db->prepare("SELECT COUNT(*) $base");
        $count->execute($params);
        $total = (int)$count->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);
        $stmt = $this->db->prepare(
            "SELECT s.*, d.code AS department_code, d.name AS department_name $base "
            . $this->orderBy($filters) . " LIMIT $perPage OFFSET $offset"
        );
        $stmt->execute($params);

        return [$stmt->fetchAll(), $total];
    }

    /** All rows matching filters (used for CSV export). */
    public function export(array $filters): array
    {
        [$where, $params] = $this->where($filters);
        $stmt = $this->db->prepare(
            "SELECT s.*, d.name AS department_name FROM students s
               JOIN departments d ON d.id = s.department_id $where " . $this->orderBy($filters)
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT s.*, d.code AS department_code, d.name AS department_name
               FROM students s JOIN departments d ON d.id = s.department_id
              WHERE s.id = ?'
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    private function values(array $d): array
    {
        $out = [];
        foreach (self::FIELDS as $field) {
            $v = trim((string)($d[$field] ?? ''));
            $out[$field] = $v === '' ? null : $v;
        }
        $out['email'] = strtolower((string)$out['email']);
        $out['first_name'] = ucwords(strtolower((string)$out['first_name']));
        $out['last_name'] = ucwords(strtolower((string)$out['last_name']));
        return $out;
    }

    public function create(array $d): int
    {
        $cols = implode(', ', self::FIELDS);
        $marks = ':' . implode(', :', self::FIELDS);
        $this->db->prepare("INSERT INTO students ($cols) VALUES ($marks)")->execute($this->values($d));
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $d): void
    {
        $set = implode(', ', array_map(fn($f) => "$f = :$f", self::FIELDS));
        $values = $this->values($d);
        $values['id'] = $id;
        $this->db->prepare("UPDATE students SET $set WHERE id = :id")->execute($values);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM students WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    }

    public function exists(string $column, string $value, ?int $exceptId = null): bool
    {
        $column = in_array($column, ['email', 'reg_number'], true) ? $column : 'email';
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM students WHERE $column = ? AND id <> ?");
        $stmt->execute([$value, $exceptId ?? 0]);
        return (int)$stmt->fetchColumn() > 0;
    }

    /** Numbers for the dashboard. */
    public function stats(): array
    {
        $totals = $this->db->query(
            "SELECT COUNT(*) AS total,
                    SUM(status = 'Active')    AS active,
                    SUM(status = 'Suspended') AS suspended,
                    SUM(status = 'Graduated') AS graduated,
                    SUM(gender = 'Female')    AS female,
                    SUM(gender = 'Male')      AS male
               FROM students"
        )->fetch();

        $byDepartment = $this->db->query(
            'SELECT d.id, d.code, d.name, COUNT(s.id) AS total
               FROM departments d LEFT JOIN students s ON s.department_id = d.id
           GROUP BY d.id ORDER BY total DESC, d.name'
        )->fetchAll();

        $byYear = $this->db->query(
            'SELECT year_of_study AS year, COUNT(*) AS total FROM students
           GROUP BY year_of_study ORDER BY year_of_study'
        )->fetchAll(\PDO::FETCH_KEY_PAIR);

        $recent = $this->db->query(
            'SELECT s.id, s.first_name, s.last_name, s.photo, s.reg_number, s.status, s.created_at, d.code AS department_code
               FROM students s JOIN departments d ON d.id = s.department_id
           ORDER BY s.created_at DESC, s.id DESC LIMIT 5'
        )->fetchAll();

        return [
            'totals'       => array_map('intval', $totals),
            'byDepartment' => $byDepartment,
            'byYear'       => $byYear,
            'recent'       => $recent,
        ];
    }
}
