<?php
require_once 'config.php';

class NoticeRepository {
    private mysqli $conn;

    public function __construct() {
        $this->conn = getConnection();
    }

    public function __destruct() {
        closeConnection($this->conn);
    }

    public function delete(int $id): bool {
        $stmt = $this->conn->prepare("DELETE FROM notices WHERE id = ?");
        $stmt->bind_param("i", $id);
        $result = $stmt->execute();
        $stmt->close();
        return $result;
    }

    public function findById(int $id): ?array {
        $stmt = $this->conn->prepare("SELECT * FROM notices WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $notice = $result->fetch_assoc() ?: null;
        $stmt->close();
        return $notice;
    }

    public function create(string $title, string $content, string $author, string $priority, string $status): bool {
        $stmt = $this->conn->prepare("INSERT INTO notices (title, content, author, priority, status) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $title, $content, $author, $priority, $status);
        $result = $stmt->execute();
        $stmt->close();
        return $result;
    }

    public function update(int $id, string $title, string $content, string $author, string $priority, string $status): bool {
        $stmt = $this->conn->prepare("UPDATE notices SET title=?, content=?, author=?, priority=?, status=? WHERE id=?");
        $stmt->bind_param("sssssi", $title, $content, $author, $priority, $status, $id);
        $result = $stmt->execute();
        $stmt->close();
        return $result;
    }

    public function search(string $searchTitle, string $searchAuthor, string $searchPriority, int $page, int $perPage): array {
        $offset = ($page - 1) * $perPage;

        [$whereSql, $params, $types] = $this->buildSearchConditions($searchTitle, $searchAuthor, $searchPriority);

        $totalRecords = $this->countSearchResults($whereSql, $params, $types);
        $totalPages = (int)ceil($totalRecords / $perPage);

        $sql = "SELECT * FROM notices $whereSql ORDER BY publish_date DESC LIMIT ? OFFSET ?";
        $params[] = $perPage;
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

        return [
            'notices' => $notices,
            'total_records' => $totalRecords,
            'total_pages' => $totalPages,
            'current_page' => $page,
            'per_page' => $perPage,
        ];
    }

    private function countSearchResults(string $whereSql, array $params, string $types): int {
        $countSql = "SELECT COUNT(*) as total FROM notices $whereSql";

        if (!empty($params)) {
            $countStmt = $this->conn->prepare($countSql);
            $countStmt->bind_param($types, ...$params);
            $countStmt->execute();
            $totalResult = $countStmt->get_result();
            $total = (int)($totalResult->fetch_assoc()['total'] ?? 0);
            $countStmt->close();
        } else {
            $totalResult = $this->conn->query($countSql);
            $total = (int)($totalResult->fetch_assoc()['total'] ?? 0);
        }

        return $total;
    }

    private function buildSearchConditions(string $searchTitle, string $searchAuthor, string $searchPriority): array {
        $whereClauses = [];
        $params = [];
        $types = '';

        if (!empty($searchTitle)) {
            $whereClauses[] = "title LIKE ?";
            $params[] = "%$searchTitle%";
            $types .= 's';
        }

        if (!empty($searchAuthor)) {
            $whereClauses[] = "author LIKE ?";
            $params[] = "%$searchAuthor%";
            $types .= 's';
        }

        if (!empty($searchPriority)) {
            $whereClauses[] = "priority = ?";
            $params[] = $searchPriority;
            $types .= 's';
        }

        $whereSql = !empty($whereClauses) ? "WHERE " . implode(" AND ", $whereClauses) : "";

        return [$whereSql, $params, $types];
    }

    public function getStats(): array {
        $totalResult = $this->conn->query("SELECT COUNT(*) as total FROM notices");
        $total = (int)($totalResult->fetch_assoc()['total'] ?? 0);

        $todayResult = $this->conn->query("SELECT COUNT(*) as today FROM notices WHERE DATE(publish_date) = CURDATE()");
        $today = (int)($todayResult->fetch_assoc()['today'] ?? 0);

        $viewsResult = $this->conn->query("SELECT SUM(views) as total_views FROM notices");
        $totalViews = (int)($viewsResult->fetch_assoc()['total_views'] ?? 0);

        return [
            'total' => $total,
            'today' => $today,
            'total_views' => $totalViews,
        ];
    }

    public function getRecentPublished(int $limit = 6): array {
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

    public function getError(): string {
        return $this->conn->error;
    }
}
