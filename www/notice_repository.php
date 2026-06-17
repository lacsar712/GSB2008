<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';

function deleteNotice(int $id): bool
{
    $conn = getConnection();
    $stmt = $conn->prepare('DELETE FROM notices WHERE id = ?');
    $stmt->bind_param('i', $id);
    $success = $stmt->execute();
    $stmt->close();
    closeConnection($conn);
    return $success;
}

function getNoticeById(int $id): ?array
{
    $conn = getConnection();
    $stmt = $conn->prepare('SELECT * FROM notices WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $notice = $result->fetch_assoc() ?: null;
    $stmt->close();
    closeConnection($conn);
    return $notice;
}

function searchNotices(
    string $searchTitle = '',
    string $searchAuthor = '',
    string $searchPriority = '',
    int $page = 1,
    int $perPage = 8
): array {
    $conn = getConnection();

    $whereClauses = [];
    $params = [];
    $types = '';

    if ($searchTitle !== '') {
        $whereClauses[] = 'title LIKE ?';
        $params[] = '%' . $searchTitle . '%';
        $types .= 's';
    }

    if ($searchAuthor !== '') {
        $whereClauses[] = 'author LIKE ?';
        $params[] = '%' . $searchAuthor . '%';
        $types .= 's';
    }

    if ($searchPriority !== '') {
        $whereClauses[] = 'priority = ?';
        $params[] = $searchPriority;
        $types .= 's';
    }

    $whereSql = $whereClauses !== []
        ? 'WHERE ' . implode(' AND ', $whereClauses)
        : '';

    $countSql = 'SELECT COUNT(*) as total FROM notices ' . $whereSql;
    $countStmt = $conn->prepare($countSql);
    if ($types !== '') {
        $countStmt->bind_param($types, ...$params);
    }
    $countStmt->execute();
    $totalResult = $countStmt->get_result();
    $totalRecords = (int) $totalResult->fetch_assoc()['total'];
    $countStmt->close();

    $totalPages = (int) ceil($totalRecords / $perPage);
    $offset = ($page - 1) * $perPage;

    $sql = 'SELECT * FROM notices ' . $whereSql . ' ORDER BY publish_date DESC LIMIT ? OFFSET ?';
    $params[] = $perPage;
    $params[] = $offset;
    $types .= 'ii';

    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();

    $notices = [];
    while ($row = $result->fetch_assoc()) {
        $notices[] = $row;
    }

    $stmt->close();
    closeConnection($conn);

    return [
        'notices' => $notices,
        'total_records' => $totalRecords,
        'total_pages' => $totalPages,
        'current_page' => $page,
        'per_page' => $perPage,
    ];
}

function getNoticeStats(): array
{
    $conn = getConnection();

    $totalResult = $conn->query('SELECT COUNT(*) as total FROM notices');
    $total = (int) $totalResult->fetch_assoc()['total'];

    $todayResult = $conn->query("SELECT COUNT(*) as today FROM notices WHERE DATE(publish_date) = CURDATE()");
    $today = (int) $todayResult->fetch_assoc()['today'];

    $viewsResult = $conn->query('SELECT SUM(views) as total_views FROM notices');
    $totalViews = (int) ($viewsResult->fetch_assoc()['total_views'] ?? 0);

    closeConnection($conn);

    return [
        'total' => $total,
        'today' => $today,
        'total_views' => $totalViews,
    ];
}

function getRecentNotices(int $limit = 6): array
{
    $conn = getConnection();
    $sql = "SELECT * FROM notices WHERE status = 'published' ORDER BY publish_date DESC LIMIT ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $limit);
    $stmt->execute();
    $result = $stmt->get_result();

    $notices = [];
    while ($row = $result->fetch_assoc()) {
        $notices[] = $row;
    }

    $stmt->close();
    closeConnection($conn);

    return $notices;
}

function saveNotice(
    string $title,
    string $content,
    string $author,
    string $priority,
    string $status,
    ?int $id = null
): bool {
    $conn = getConnection();

    if ($id !== null) {
        $stmt = $conn->prepare('UPDATE notices SET title=?, content=?, author=?, priority=?, status=? WHERE id=?');
        $stmt->bind_param('sssssi', $title, $content, $author, $priority, $status, $id);
    } else {
        $stmt = $conn->prepare('INSERT INTO notices (title, content, author, priority, status) VALUES (?, ?, ?, ?, ?)');
        $stmt->bind_param('sssss', $title, $content, $author, $priority, $status);
    }

    $success = $stmt->execute();
    $stmt->close();
    closeConnection($conn);

    return $success;
}
