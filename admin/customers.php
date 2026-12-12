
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

// Koneksi database
$database = new Database();
$db = $database->connect();

// Mengambil data pelanggan dan statistik pesanan
$sql = "
    SELECT
        u.id,
        u.name,
        u.email,
        u.phone,
        u.created_at,
        COUNT(o.id) AS total_orders,
        COALESCE(SUM(o.total), 0) AS total_spent
    FROM users u
    LEFT JOIN orders o ON u.id = o.user_id
    WHERE u.role = 'customer'
    GROUP BY
        u.id,
        u.name,
        u.email,
        u.phone,
        u.created_at
    ORDER BY u.created_at DESC
";

$stmt = $db->query($sql);
$customers = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalCustomers = count($customers);
$totalOrders = 0;
$totalRevenue = 0;

foreach ($customers as $customer) {
    $totalOrders += (int)$customer['total_orders'];
    $totalRevenue += (float)$customer['total_spent'];
}

$message = $_GET['message'] ?? '';

?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Data Pelanggan - ALFA FOOD</title>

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
}

.sidebar a:hover,
.sidebar a.active {
    background: var(--tosca);
    color: white;
}

.main-content {
    padding: 30px;
}

.customer-box {
    background: white;
    padding: 25px;
    border-radius: 18px;
    box-shadow: 0 4px 15px rgba(0,0,0,.04);
}

.stat-card {
    background: white;
    padding: 22px;
    border-radius: 15px;
    box-shadow: 0 4px 15px rgba(0,0,0,.04);
}

.stat-icon {
    width: 48px;
    height: 48px;
    border-radius: 12px;
    background: #e5f5f1;
    color: var(--tosca);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 23px;
}

.customer-avatar {
    width: 42px;
    height: 42px;
    background: #e5f5f1;
    color: var(--tosca);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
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

<p class="small text-white-50">ADMINISTRATOR</p>

<a href="index.php">
<i class="bi bi-speedometer2"></i> Dashboard
</a>

<a href="menus.php">
<i class="bi bi-grid"></i> Kelola Menu
</a>

<a href="orders.php">
<i class="bi bi-receipt"></i> Data Pesanan
</a>

<a href="customers.php" class="active">
<i class="bi bi-people"></i> Data Pelanggan
</a>

<hr>

<a href="../index.php">
<i class="bi bi-house"></i> Website
</a>

<a href="../logout.php">
<i class="bi bi-box-arrow-right"></i> Keluar
</a>

</div>

<!-- KONTEN -->
<div class="col-md-9 col-lg-10 main-content">

<div class="mb-4">

<h2 class="fw-bold" style="color:#075c57">
<i class="bi bi-people"></i>
Data Pelanggan
</h2>

<p class="text-secondary">
Lihat informasi dan aktivitas pelanggan ALFA FOOD.
</p>

</div>

<?php if ($message): ?>

<div class="alert alert-info">
<?= htmlspecialchars($message) ?>
</div>

<?php endif; ?>

<!-- STATISTIK -->
<div class="row g-3 mb-4">

<div class="col-md-4">

<div class="stat-card">

<div class="d-flex justify-content-between">

<div>
<p class="text-secondary mb-1">Total Pelanggan</p>

<h3 class="fw-bold">
<?= number_format($totalCustomers) ?>
</h3>
</div>

<div class="stat-icon">
<i class="bi bi-people"></i>
</div>

</div>

</div>

</div>

<div class="col-md-4">

<div class="stat-card">

<div class="d-flex justify-content-between">

<div>
<p class="text-secondary mb-1">Total Pesanan</p>

<h3 class="fw-bold">
<?= number_format($totalOrders) ?>
</h3>
</div>

<div class="stat-icon">
<i class="bi bi-receipt"></i>
</div>

</div>

</div>

</div>

<div class="col-md-4">

<div class="stat-card">

<div class="d-flex justify-content-between">

<div>
<p class="text-secondary mb-1">Total Transaksi</p>

<h3 class="fw-bold" style="font-size:21px">
Rp <?= number_format($totalRevenue, 0, ',', '.') ?>
</h3>
</div>

<div class="stat-icon">
<i class="bi bi-wallet2"></i>
</div>

</div>

</div>

</div>

</div>

<!-- DAFTAR PELANGGAN -->
<div class="customer-box">

<div class="d-flex justify-content-between align-items-center mb-4">

<h5 class="fw-bold mb-0">
<i class="bi bi-list-ul"></i>
Daftar Pelanggan
</h5>

<span class="badge text-bg-success">
<?= $totalCustomers ?> Pelanggan
</span>

</div>

<div class="table-responsive">

<table class="table table-hover align-middle">

<thead class="table-light">

<tr>
<th>No</th>
<th>Nama Pelanggan</th>
<th>Email</th>
<th>Telepon</th>
<th>Jumlah Pesanan</th>
<th>Total Transaksi</th>
<th>Tanggal Daftar</th>
</tr>

</thead>

<tbody>

<?php if (empty($customers)): ?>

<tr>

<td colspan="7" class="text-center py-5">

<i class="bi bi-person-x fs-1"
style="color:#087f78"></i>

<p class="text-secondary mt-2">
Belum ada pelanggan yang terdaftar.
</p>

</td>

</tr>

<?php else: ?>

<?php $no = 1; ?>

<?php foreach ($customers as $customer): ?>

<tr>

<td><?= $no++ ?></td>

<td>

<div class="d-flex align-items-center gap-2">

<div class="customer-avatar">

<?= strtoupper(substr($customer['name'], 0, 1)) ?>

</div>

<strong>
<?= htmlspecialchars($customer['name']) ?>
</strong>

</div>

</td>

<td>
<?= htmlspecialchars($customer['email']) ?>
</td>

<td>
<?= htmlspecialchars($customer['phone'] ?? '-') ?>
</td>

<td>

<span class="badge text-bg-info">
<?= (int)$customer['total_orders'] ?> Pesanan
</span>

</td>

<td class="price">

Rp <?= number_format(
    (float)$customer['total_spent'],
    0,
    ',',
    '.'
) ?>

</td>

<td>
<?= htmlspecialchars($customer['created_at']) ?>
</td>

</tr>

<?php endforeach; ?>

<?php endif; ?>

</tbody>

</table>

</div>

</div>

</div>
</div>
</div>

</body>
</html>
