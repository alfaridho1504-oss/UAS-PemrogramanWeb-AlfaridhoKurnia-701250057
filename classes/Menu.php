
<?php

require_once __DIR__ . '/../config/Database.php';

class Menu {

    private $db;

    public function __construct() {
        $database = new Database();
        $this->db = $database->connect();
    }

    // 1. Menambahkan menu makanan
    public function addMenu($name, $description, $price, $image, $category) {

        if (
            trim($name) === '' ||
            trim($category) === '' ||
            !is_numeric($price) ||
            $price <= 0
        ) {
            return false;
        }

        $stmt = $this->db->prepare(
            "INSERT INTO menus
            (name, description, price, image, category)
            VALUES (?, ?, ?, ?, ?)"
        );

        return $stmt->execute([
            trim($name),
            trim($description),
            (float)$price,
            $image,
            trim($category)
        ]);
    }

    // 2. Mengambil seluruh menu
    public function getMenus() {

        $stmt = $this->db->query(
            "SELECT * FROM menus ORDER BY id DESC"
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // 3. Mengambil satu menu berdasarkan ID
    public function getMenuById($id) {

        $stmt = $this->db->prepare(
            "SELECT * FROM menus WHERE id = ?"
        );

        $stmt->execute([$id]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // 4. Mengubah menu
    public function updateMenu(
        $id,
        $name,
        $description,
        $price,
        $image,
        $category
    ) {

        if (
            trim($name) === '' ||
            trim($category) === '' ||
            !is_numeric($price) ||
            $price <= 0
        ) {
            return false;
        }

        $stmt = $this->db->prepare(
            "UPDATE menus SET
                name = ?,
                description = ?,
                price = ?,
                image = ?,
                category = ?
            WHERE id = ?"
        );

        return $stmt->execute([
            trim($name),
            trim($description),
            (float)$price,
            $image,
            trim($category),
            $id
        ]);
    }

    // 5. Menghapus menu
    public function deleteMenu($id) {

        $stmt = $this->db->prepare(
            "DELETE FROM menus WHERE id = ?"
        );

        return $stmt->execute([$id]);
    }

}
