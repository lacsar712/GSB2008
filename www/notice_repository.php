<?php

require_once __DIR__ . '/config.php';

class NoticeRepository
{
    private mysqli $conn;

    public function __construct()
    {
        $this->conn = getConnection();
    }

    public function __destruct()
    {
        closeConnection($this->conn);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->conn->prepare("DELETE FROM notices WHERE id = ?");
        $stmt->bind_param("i", $id);
        $result = $stmt->execute();
        $stmt->close();
        return $result;
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->conn->prepare("SELECT * FROM notices WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $notice = $result->fetch_assoc() ?: null;
        $stmt->close();
        return $notice;
    }

    public function create(string $title, string $content, string $author, string $priority, string $status): bool
    {
        $stmt = $this->conn->prepare("INSERT INTO notices (title, content, author, priority, status) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $title, $content, $author, $priority, $status);
        $result = $stmt->execute();
        $stmt->close();
        return $result;
    }

    public function update(int $id, string $title, string $content, string $author, string $priority, string $status): bool
    {
        $stmt = $this->conn->prepare("UPDATE notices SET title=?, content=?, author=?, priority=?, status=? WHERE id=?");
        $stmt->bind_param("sssssi", $title, $content, $author, $priority, $status, $id);
        $result = $stmt->execute();
        $stmt->close();
        return $result;
    }

    public function count(array $filters = []): int
    {
        [$where_sql, $params, $types] = $this->buildWhereClause($filters);
        $count_sql = "SELECT COUNT(*) as total FROM notices $where_sql";

        if (!empty($params)) {
            $stmt = $this->conn->prepare($count_sql);
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $result = $stmt->get_result();
            $total = (int) $result->fetch_assoc()['total'];
            $stmt->close();
        } else {
            $result = $this->conn->query($count_sql);
            $total = (int) $result->fetch_assoc()['total'];
        }

        return $total;
    }

    public function search(array $filters = [], int $page = 1, int $per_page = 8): array
    {
        [$where_sql, $params, $types] = $this->buildWhereClause($filters);
        $offset = ($page - 1) * $per_page;

        $sql = "SELECT * FROM notices $where_sql ORDER BY publish_date DESC LIMIT ? OFFSET ?";
        $params[] = $per_page;
        $params[] = $offset;
        $types .= 'ii';

        $stmt = $this->conn->prepare($sql);
        if (!empty($types)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        $notices = [];
        while ($row = $result->fetch_assoc()) {
            $notices[] = $row;
        }
        $stmt->close();

        return $notices;
    }

    public function getStats(): array
    {
        $total_result = $this->conn->query("SELECT COUNT(*) as total FROM notices");
        $total = (int) $total_result->fetch_assoc()['total'];

        $today_result = $this->conn->query("SELECT COUNT(*) as today FROM notices WHERE DATE(publish_date) = CURDATE()");
        $today = (int) $today_result->fetch_assoc()['today'];

        $views_result = $this->conn->query("SELECT SUM(views) as total_views FROM notices");
        $total_views = (int) ($views_result->fetch_assoc()['total_views'] ?? 0);

        return [
            'total' => $total,
            'today' => $today,
            'total_views' => $total_views,
        ];
    }

    public function getRecent(int $limit = 6): array
    {
        $sql = "SELECT * FROM notices WHERE status = 'published' ORDER BY publish_date DESC LIMIT ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $limit);
        $stmt->execute();
        $result = $stmt->get_result();
        $notices = [];
        while ($row = $result->fetch_assoc()) {
            $notices[] = $row;
        }
        $stmt->close();

        return $notices;
    }

    public function getError(): string
    {
        return $this->conn->error;
    }

    private function buildWhereClause(array $filters): array
    {
        $where_clauses = [];
        $params = [];
        $types = '';

        if (!empty($filters['title'])) {
            $where_clauses[] = "title LIKE ?";
            $params[] = "%{$filters['title']}%";
            $types .= 's';
        }

        if (!empty($filters['author'])) {
            $where_clauses[] = "author LIKE ?";
            $params[] = "%{$filters['author']}%";
            $types .= 's';
        }

        if (!empty($filters['priority'])) {
            $where_clauses[] = "priority = ?";
            $params[] = $filters['priority'];
            $types .= 's';
        }

        $where_sql = !empty($where_clauses) ? "WHERE " . implode(" AND ", $where_clauses) : "";

        return [$where_sql, $params, $types];
    }
}
