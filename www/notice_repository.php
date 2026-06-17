<?php

class NoticeRepository
{
    private const VALID_PRIORITIES = ['high', 'medium', 'low'];

    public function __construct(
        private mysqli $connection
    ) {}

    public function delete(int $id): bool
    {
        $stmt = $this->connection->prepare('DELETE FROM notices WHERE id = ?');
        $stmt->bind_param('i', $id);
        $result = $stmt->execute();
        $stmt->close();

        return $result;
    }

    public function countByFilters(array $filters): int
    {
        [$whereSql, $types, $params] = $this->buildWhereClause($filters);

        $sql = 'SELECT COUNT(*) AS total FROM notices ' . $whereSql;
        $stmt = $this->connection->prepare($sql);

        if ($types !== '') {
            $stmt->bind_param($types, ...$params);
        }

        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return (int) ($row['total'] ?? 0);
    }

    public function search(array $filters, int $perPage, int $offset): array
    {
        [$whereSql, $types, $params] = $this->buildWhereClause($filters);

        $sql = 'SELECT * FROM notices ' . $whereSql
             . ' ORDER BY publish_date DESC LIMIT ? OFFSET ?';

        $types    .= 'ii';
        $params[]  = $perPage;
        $params[]  = $offset;

        $stmt = $this->connection->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();

        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $rows;
    }

    private function buildWhereClause(array $filters): array
    {
        $clauses = [];
        $types   = '';
        $params  = [];

        $title = trim((string) ($filters['title'] ?? ''));
        if ($title !== '') {
            $clauses[] = 'title LIKE ?';
            $params[]  = '%' . $title . '%';
            $types    .= 's';
        }

        $author = trim((string) ($filters['author'] ?? ''));
        if ($author !== '') {
            $clauses[] = 'author LIKE ?';
            $params[]  = '%' . $author . '%';
            $types    .= 's';
        }

        $priority = trim((string) ($filters['priority'] ?? ''));
        if ($priority !== '' && in_array($priority, self::VALID_PRIORITIES, true)) {
            $clauses[] = 'priority = ?';
            $params[]  = $priority;
            $types    .= 's';
        }

        $whereSql = $clauses === [] ? '' : 'WHERE ' . implode(' AND ', $clauses);

        return [$whereSql, $types, $params];
    }
}
