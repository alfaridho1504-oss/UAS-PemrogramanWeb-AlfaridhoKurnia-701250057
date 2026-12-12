
<?php
session_start();

// Memeriksa hak akses admin
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'admin'
) {
    header("Location: ../login.php");
    exit;
}

require_once __DIR__ . '/../config/Database.php';

$database = new Database();
$db = $database->connect();

// Menghitung statistik
$menuCount = $db->query(
    "SELECT COUNT(*) FROM menus"
)->fetchColumn();

$orderCount = $db->query(
    "SELECT COUNT(*) FROM orders"
)->fetchColumn();

$customerCount = $db->query(
    "SELECT COUNT(*) FROM users WHERE role = 'customer'"
)->fetchColumn();

// Menghitung pesanan menunggu
$waitingCount = $db->query(
    "SELECT COUNT(*) FROM orders WHERE status = 'pending'"
)->fetchColumn();

// Menghitung pesanan diproses
$processingCount = $db->query(
    "SELECT COUNT(*) FROM orders WHERE status = 'processing'"
)->fetchColumn();

// Menghitung pesanan selesai
$completedCount = $db->query(
    "SELECT COUNT(*) FROM orders WHERE status = 'completed'"
)->fetchColumn();

// Mengambil lima pesanan terbaru
$stmt = $db->query(
    "SELECT * FROM orders
     ORDER BY created_at DESC
     LIMIT 5"
);

$latestOrders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Format rupiah
function rupiah($angka) {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

// Nama admin
$adminName = $_SESSION['name'] ?? 'Administrator';

?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Dashboard Admin - ALFA FOOD</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

<style>

:root {
    --tosca: #087f78;
    --dark: #075c57;
}

body {
    background: #f4f8f6;
    font-family: Arial, sans-serif;
}

/* SIDEBAR */

.sidebar {
    background: var(--dark);
    min-height: 100vh;
    padding: 25px 18px;
}

.sidebar h3 {
    color: white;
    font-weight: 800;
    margin-bottom: 35px;
}

.sidebar a {
    display: block;
    color: #d8efea;
    padding: 13px;
    margin-bottom: 8px;
    text-decoration: none;
    border-radius: 10px;
    transition: .3s;
}

.sidebar a:hover,
.sidebar a.active {
    background: var(--tosca);
    color: white;
}

/* KONTEN */

.main-content {
    padding: 30px;
}

.welcome-box {
    background: linear-gradient(135deg, #087f78, #075c57);
    color: white;
    padding: 28px;
    border-radius: 18px;
    margin-bottom: 25px;
}

.welcome-box h2 {
    font-weight: 800;
}

/* STATISTIK */

.stat-card {
    background: white;
    padding: 24px;
    border-radius: 18px;
    box-shadow: 0 4px 15px rgba(0,0,0,.04);
    height: 100%;
    transition: .3s;
}

.stat-card:hover {
    transform: translateY(-4px);
}

.stat-icon {
    font-size: 30px;
    color: var(--tosca);
}

.stat-number {
    font-size: 30px;
    font-weight: 800;
    color: var(--dark);
}

/* MENU CEPAT */

.quick-card {
    background: white;
    padding: 25px;
    border-radius: 18px;
    box-shadow: 0 4px 15px rgba(0,0,0,.04);
    height: 100%;
}

.btn-alfa {
    background: var(--tosca);
    color: white;
    border: none;
}

.btn-alfa:hover {
    background: var(--dark);
    color: white;
}

/* TABEL */

.table-box {
    background: white;
    border-radius: 18px;
    padding: 25px;
    box-shadow: 0 4px 15px rgba(0,0,0,.04);
}

.price {
    color: var(--tosca);
    font-weight: bold;
}

@media(max-width:767px) {

    .sidebar {
        min-height: auto;
    }

    .main-content {
        padding: 18px 12px;
    }

    .welcome-box {
        padding: 20px;
    }

}

</style>

</head>

<body>

<div class="container-fluid">
<div class="row">

<!-- SIDEBAR -->

<div class="col-md-3 col-lg-2 sidebar">

<h3>
<i class="bi bi-egg-fried"></i> ALFA
</h3>

<p class="small text-white-50">
ADMINISTRATOR
</p>

<a href="index.php" class="active">
<i class="bi bi-speedometer2"></i>
Dashboard
</a>

<a href="menus.php">
<i class="bi bi-grid"></i>
Kelola Menu
</a>

<a href="orders.php">
<i class="bi bi-receipt"></i>
Data Pesanan
</a>

<a href="customers.php">
<i class="bi bi-people"></i>
Data Pelanggan
</a>

<hr>

<a href="../index.php">
<i class="bi bi-house"></i>
Lihat Website
</a>

<a href="../logout.php">
<i class="bi bi-box-arrow-right"></i>
Keluar
</a>

</div>

<!-- KONTEN UTAMA -->

<div class="col-md-9 col-lg-10 main-content">

<!-- SAMBUTAN -->

<div class="welcome-box">

<h2>
<i class="bi bi-person-circle"></i>
Selamat Datang, <?= htmlspecialchars($adminName) ?>!
</h2>

<p class="mb-0">
Selamat bekerja di halaman administrator ALFA FOOD.
Kelola menu makanan dan pantau pesanan pelanggan di sini.
</p>

</div>

<!-- JUDUL -->

<div class="mb-4">

<h3 class="fw-bold" style="color:#075c57">
Dashboard Admin
</h3>

<p class="text-secondary">
Ringkasan informasi aplikasi ALFA FOOD.
</p>

</div>

<!-- STATISTIK -->

<div class="row g-3 mb-4">

<div class="col-6 col-lg-3">

<div class="stat-card">

<i class="bi bi-egg-fried stat-icon"></i>

<p class="text-secondary mt-3 mb-1">
Total Menu
</p>

<div class="stat-number">
<?= (int)$menuCount ?>
</div>

<a href="menus.php"
class="small text-success text-decoration-none">
Lihat Menu
</a>

</div>

</div>

<div class="col-6 col-lg-3">

<div class="stat-card">

<i class="bi bi-receipt stat-icon"></i>

<p class="text-secondary mt-3 mb-1">
Total Pesanan
</p>

<div class="stat-number">
<?= (int)$orderCount ?>
</div>

<a href="orders.php"
class="small text-success text-decoration-none">
Lihat Pesanan
</a>

</div>

</div>

<div class="col-6 col-lg-3">

<div class="stat-card">

<i class="bi bi-people stat-icon"></i>

<p class="text-secondary mt-3 mb-1">
Total Pelanggan
</p>

<div class="stat-number">
<?= (int)$customerCount ?>
</div>

<a href="customers.php"
class="small text-success text-decoration-none">
Lihat Pelanggan
</a>

</div>

</div>

<div class="col-6 col-lg-3">

<div class="stat-card">

<i class="bi bi-hourglass-split stat-icon"></i>

<p class="text-secondary mt-3 mb-1">
Pesanan Menunggu
</p>

<div class="stat-number">
<?= (int)$waitingCount ?>
</div>

<a href="orders.php"
class="small text-success text-decoration-none">
Periksa Pesanan
</a>

</div>

</div>

</div>

<!-- STATUS PESANAN -->

<div class="row g-3 mb-4">

<div class="col-md-6">

<div class="stat-card">

<h5 class="fw-bold">
<i class="bi bi-arrow-repeat text-info"></i>
Pesanan Diproses
</h5>

<div class="stat-number">
<?= (int)$processingCount ?>
</div>

<p class="text-secondary mb-0">
Jumlah pesanan yang sedang diproses.
</p>

</div>

</div>

<div class="col-md-6">

<div class="stat-card">

<h5 class="fw-bold">
<i class="bi bi-check-circle text-success"></i>
Pesanan Selesai
</h5>

<div class="stat-number">
<?= (int)$completedCount ?>
</div>

<p class="text-secondary mb-0">
Jumlah pesanan yang sudah selesai.
</p>

</div>

</div>

</div>

<!-- MENU CEPAT -->

<div class="row g-3 mb-4">

<div class="col-md-6">

<div class="quick-card">

<h5 class="fw-bold">
<i class="bi bi-grid text-success"></i>
Kelola Makanan
</h5>

<p class="text-secondary">
Tambahkan makanan baru, ubah harga,
kategori, dan foto makanan.
</p>

<a href="menus.php" class="btn btn-alfa">
Kelola Menu
<i class="bi bi-arrow-right"></i>
</a>

</div>

</div>

<div class="col-md-6">

<div class="quick-card">

<h5 class="fw-bold">
<i class="bi bi-receipt text-success"></i>
Kelola Pesanan
</h5>

<p class="text-secondary">
Periksa pesanan pelanggan dan
perbarui status pemesanan.
</p>

<a href="orders.php" class="btn btn-alfa">
Lihat Pesanan
<i class="bi bi-arrow-right"></i>
</a>

</div>

</div>

</div>

<!-- PESANAN TERBARU -->

<div class="table-box">

<h5 class="fw-bold mb-4">

<i class="bi bi-clock-history"></i>
Pesanan Terbaru

</h5>

<div class="table-responsive">

<table class="table table-hover align-middle">

<thead class="table-light">

<tr>
<th>ID</th>
<th>Nama Pemesan</th>
<th>Telepon</th>
<th>Total</th>
<th>Pembayaran</th>
<th>Status</th>
</tr>

</thead>

<tbody>

<?php if (empty($latestOrders)): ?>

<tr>

<td colspan="6"
class="text-center py-5 text-secondary">

<i class="bi bi-receipt fs-1"></i>

<p class="mt-2">
Belum ada pesanan.
</p>

</td>

</tr>

<?php else: ?>

<?php foreach ($latestOrders as $order): ?>

<tr>

<td>
<strong>
#<?= (int)$order['id'] ?>
</strong>
</td>

<td>
<?= htmlspecialchars($order['customer_name']) ?>
</td>

<td>
<?= htmlspecialchars($order['phone']) ?>
</td>

<td class="price">
<?= rupiah($order['total']) ?>
</td>

<td>
<?= htmlspecialchars($order['payment_method']) ?>
</td>

<td>

<?php if ($order['status'] === 'pending'): ?>

<span class="badge text-bg-warning">
Menunggu
</span>

<?php elseif ($order['status'] === 'processing'): ?>

<span class="badge text-bg-info">
Diproses
</span>

<?php elseif ($order['status'] === 'completed'): ?>

<span class="badge text-bg-success">
Selesai
</span>

<?php elseif ($order['status'] === 'cancelled'): ?>

<span class="badge text-bg-danger">
Dibatalkan
</span>

<?php else: ?>

<span class="badge text-bg-secondary">
<?= htmlspecialchars($order['status']) ?>
</span>

<?php endif; ?>

</td>

</tr>

<?php endforeach; ?>

<?php endif; ?>

</tbody>

</table>

</div>

<div class="text-end">

<a href="orders.php"
class="btn btn-outline-success">

Lihat Semua Pesanan
<i class="bi bi-arrow-right"></i>

</a>

</div>

</div>

</div>
</div>
</div>

</body>
</html>
