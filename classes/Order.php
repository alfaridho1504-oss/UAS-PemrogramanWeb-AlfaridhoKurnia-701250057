
<?php

require_once __DIR__ . '/../config/Database.php';

class Order {

    private $db;

    public function __construct() {
        $database = new Database();
        $this->db = $database->connect();
    }

    // Mengambil seluruh pesanan untuk admin
    public function getAllOrders() {

        $stmt = $this->db->query(
            "SELECT * FROM orders ORDER BY created_at DESC"
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Mengambil pesanan berdasarkan pelanggan
    public function getMyOrders($userId) {

        $stmt = $this->db->prepare(
            "SELECT * FROM orders
             WHERE user_id = ?
             ORDER BY created_at DESC"
        );

        $stmt->execute([(int)$userId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Mengubah status pesanan
    public function updateStatus($id, $status) {

        $allowed = [
            'pending',
            'processing',
            'shipped',
            'completed',
            'cancelled'
        ];

        if (!in_array($status, $allowed, true)) {
            return false;
        }

        $stmt = $this->db->prepare(
            "UPDATE orders
             SET status = ?
             WHERE id = ?"
        );

        $stmt->execute([$status, (int)$id]);

        return $stmt->rowCount() > 0;
    }

    // Memberikan rating pesanan
    public function giveRating($id, $userId, $rating) {

        if (
            !filter_var($rating, FILTER_VALIDATE_INT) ||
            $rating < 1 ||
            $rating > 5
        ) {
            return false;
        }

        $stmt = $this->db->prepare(
            "UPDATE orders
             SET rating = ?
             WHERE id = ?
             AND user_id = ?
             AND status = 'completed'
             AND rating IS NULL"
        );

        $stmt->execute([
            $rating,
            (int)$id,
            (int)$userId
        ]);

        return $stmt->rowCount() > 0;
    }
}
