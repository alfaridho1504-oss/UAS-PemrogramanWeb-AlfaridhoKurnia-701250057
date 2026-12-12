
<?php

require_once __DIR__ . '/../config/Database.php';

class User {

    private $db;

    public function __construct() {
        $database = new Database();
        $this->db = $database->connect();
    }

    // Mendaftarkan pelanggan
    public function register($name, $email, $password) {

        $name = trim($name);
        $email = trim($email);

        if (
            $name === '' ||
            $email === '' ||
            $password === ''
        ) {
            return "Semua data wajib diisi!";
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return "Format email tidak valid!";
        }

        if (strlen($password) < 6) {
            return "Password minimal 6 karakter!";
        }

        if (strlen($name) > 100) {
            return "Nama maksimal 100 karakter!";
        }

        // Memeriksa email yang sudah terdaftar
        $check = $this->db->prepare(
            "SELECT id FROM users WHERE email = ?"
        );

        $check->execute([$email]);

        if ($check->fetch()) {
            return "Email sudah terdaftar!";
        }

        // Mengamankan password
        $hash = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

        // Pendaftaran selalu sebagai pelanggan
        $stmt = $this->db->prepare(
            "INSERT INTO users
            (name, email, password, role)
            VALUES (?, ?, ?, 'customer')"
        );

        return $stmt->execute([
            $name,
            $email,
            $hash
        ]);
    }

    // Mendaftarkan administrator
    // Pendaftaran admin harus menggunakan kode rahasia
    public function registerAdmin(
        $name,
        $email,
        $password,
        $adminCode
    ) {

        $configuredCode = getenv('ALFA_ADMIN_CODE');

        if (
            !$configuredCode ||
            !hash_equals($configuredCode, $adminCode)
        ) {
            return "Kode pendaftaran admin tidak valid!";
        }

        $name = trim($name);
        $email = trim($email);

        if (
            $name === '' ||
            $email === '' ||
            $password === ''
        ) {
            return "Semua data wajib diisi!";
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return "Format email tidak valid!";
        }

        if (strlen($password) < 6) {
            return "Password minimal 6 karakter!";
        }

        $check = $this->db->prepare(
            "SELECT id FROM users WHERE email = ?"
        );

        $check->execute([$email]);

        if ($check->fetch()) {
            return "Email sudah terdaftar!";
        }

        $hash = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

        $stmt = $this->db->prepare(
            "INSERT INTO users
            (name, email, password, role)
            VALUES (?, ?, ?, 'admin')"
        );

        return $stmt->execute([
            $name,
            $email,
            $hash
        ]);
    }

    // Login pengguna
    public function login($email, $password) {

        if (
            trim($email) === '' ||
            $password === ''
        ) {
            return false;
        }

        $stmt = $this->db->prepare(
            "SELECT * FROM users WHERE email = ?"
        );

        $stmt->execute([trim($email)]);

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            return false;
        }

        if (password_verify($password, $user['password'])) {
            return $user;
        }

        return false;
    }

    // Mengambil seluruh pelanggan
    public function getAllCustomers() {

        $stmt = $this->db->query(
            "SELECT
                id,
                name,
                email,
                phone,
                created_at
            FROM users
            WHERE role = 'customer'
            ORDER BY id DESC"
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Mengambil data pengguna berdasarkan ID
    public function getUserById($id) {

        $stmt = $this->db->prepare(
            "SELECT id, name, email, phone, role
            FROM users
            WHERE id = ?"
        );

        $stmt->execute([$id]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Memperbarui profil pengguna
    public function updateProfile(
        $id,
        $name,
        $phone
    ) {

        if (trim($name) === '') {
            return false;
        }

        if (strlen($name) > 100) {
            return false;
        }

        $stmt = $this->db->prepare(
            "UPDATE users
            SET name = ?, phone = ?
            WHERE id = ?"
        );

        return $stmt->execute([
            trim($name),
            trim($phone),
            $id
        ]);
    }

}
