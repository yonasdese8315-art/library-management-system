<?php
require_once __DIR__ . '/../config/database.php';

class Transaction {
    private PDO $db;
    private float $finePerDay = 10.00; // 10 ETB per day overdue

    public function __construct() {
        $this->db = getDB();
    }

    public function getAll(string $status = '', int $limit = 0, int $offset = 0): array {
        $sql = "SELECT t.*, b.title as book_title, b.isbn, m.name as member_name, m.member_id as member_code,
                       u.name as issued_by_name
                FROM transactions t
                JOIN books b ON t.book_id = b.id
                JOIN members m ON t.member_id = m.id
                JOIN users u ON t.issued_by = u.id
                WHERE 1=1";
        $params = [];

        if (!empty($status)) {
            $sql .= " AND t.status = ?";
            $params[] = $status;
        }

        $sql .= " ORDER BY t.created_at DESC";

        if ($limit > 0) {
            $sql .= " LIMIT ? OFFSET ?";
            $params[] = $limit;
            $params[] = $offset;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function countAll(string $status = ''): int {
        $sql = "SELECT COUNT(*) FROM transactions WHERE 1=1";
        $params = [];
        if (!empty($status)) {
            $sql .= " AND status = ?";
            $params[] = $status;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    public function findById(int $id): ?array {
        $stmt = $this->db->prepare(
            "SELECT t.*, b.title as book_title, b.isbn, m.name as member_name, m.member_id as member_code
             FROM transactions t
             JOIN books b ON t.book_id = b.id
             JOIN members m ON t.member_id = m.id
             WHERE t.id = ?"
        );
        $stmt->execute([$id]);
        $tx = $stmt->fetch();
        return $tx ?: null;
    }

    public function issue(array $data): int|false {
        $stmt = $this->db->prepare(
            "INSERT INTO transactions (book_id, member_id, issued_by, issue_date, due_date, status, notes)
             VALUES (?, ?, ?, ?, ?, 'issued', ?)"
        );
        $stmt->execute([
            $data['book_id'],
            $data['member_id'],
            $data['issued_by'],
            $data['issue_date'],
            $data['due_date'],
            $data['notes'] ?? null,
        ]);
        return $this->db->lastInsertId();
    }

    public function returnBook(int $id, string $returnDate): array {
        $tx = $this->findById($id);
        if (!$tx) return ['success' => false, 'message' => 'Transaction not found.'];

        $due = new DateTime($tx['due_date']);
        $returned = new DateTime($returnDate);
        $fine = 0.0;

        if ($returned > $due) {
            $days = $due->diff($returned)->days;
            $fine = $days * $this->finePerDay;
        }

        $stmt = $this->db->prepare(
            "UPDATE transactions SET return_date=?, fine_amount=?, status='returned' WHERE id=?"
        );
        $stmt->execute([$returnDate, $fine, $id]);

        return ['success' => true, 'fine' => $fine];
    }

    public function getOverdueTransactions(): array {
        $stmt = $this->db->prepare(
            "SELECT t.*, b.title as book_title, m.name as member_name, m.member_id as member_code
             FROM transactions t
             JOIN books b ON t.book_id = b.id
             JOIN members m ON t.member_id = m.id
             WHERE t.status = 'issued' AND t.due_date < CURDATE()
             ORDER BY t.due_date ASC"
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function updateOverdueStatus(): void {
        $this->db->exec(
            "UPDATE transactions SET status = 'overdue'
             WHERE status = 'issued' AND due_date < CURDATE()"
        );
    }

    public function getIssuedCount(): int {
        return (int)$this->db->query("SELECT COUNT(*) FROM transactions WHERE status IN ('issued','overdue')")->fetchColumn();
    }

    public function getOverdueCount(): int {
        return (int)$this->db->query("SELECT COUNT(*) FROM transactions WHERE status = 'overdue' OR (status='issued' AND due_date < CURDATE())")->fetchColumn();
    }

    public function getTotalFines(): float {
        return (float)$this->db->query("SELECT COALESCE(SUM(fine_amount),0) FROM transactions WHERE fine_paid = 0 AND fine_amount > 0")->fetchColumn();
    }

    public function getRecentTransactions(int $limit = 10): array {
        $stmt = $this->db->prepare(
            "SELECT t.*, b.title as book_title, m.name as member_name
             FROM transactions t
             JOIN books b ON t.book_id = b.id
             JOIN members m ON t.member_id = m.id
             ORDER BY t.created_at DESC LIMIT ?"
        );
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }

    public function getMemberActiveBooks(int $memberId): array {
        $stmt = $this->db->prepare(
            "SELECT t.*, b.title as book_title FROM transactions t
             JOIN books b ON t.book_id = b.id
             WHERE t.member_id = ? AND t.status IN ('issued','overdue')"
        );
        $stmt->execute([$memberId]);
        return $stmt->fetchAll();
    }

    public function getMonthlyStats(): array {
        $stmt = $this->db->query(
            "SELECT DATE_FORMAT(issue_date, '%Y-%m') as month,
                    COUNT(*) as issued,
                    SUM(CASE WHEN status='returned' THEN 1 ELSE 0 END) as returned
             FROM transactions
             WHERE issue_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
             GROUP BY month ORDER BY month ASC"
        );
        return $stmt->fetchAll();
    }
}
