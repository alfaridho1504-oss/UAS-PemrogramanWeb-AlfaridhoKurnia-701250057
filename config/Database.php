
<?php

class Database {

    // Property (Encapsulation)
    private $host = "localhost";
    private $dbname = "alfa_food";
    private $username = "root";
    private $password = "";

    private $conn;

    // Method untuk menghubungkan database
    public function connect() {

        try {

            $this->conn = new PDO(
                "mysql:host=" . $this->host .
                ";dbname=" . $this->dbname .
                ";charset=utf8mb4",
                $this->username,
                $this->password
            );

            $this->conn->setAttribute(
                PDO::ATTR_ERRMODE,
                PDO::ERRMODE_EXCEPTION
            );

            return $this->conn;

        } catch (PDOException $e) {

            die("Koneksi database gagal: " . $e->getMessage());

        }
    }
}
