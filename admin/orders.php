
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

// Membuat koneksi database
$database = new Database();
$db = $database->connect();

// Token keamanan formulir
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';

// Daftar status pesanan
$statuses = [
    'pending' => 'Menunggu',
    'processing' => 'Diproses',
    'shipped' => 'Dikirim',
    'completed' => 'Selesai',
    'cancelled' => 'Dibatalkan'
];

// Memproses perubahan status atau penghapusan
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        die('Permintaan tidak valid. Silakan muat ulang halaman.');
    }

    $action = $_POST['action'] ?? '';
    $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);

    if (!$id || $id <= 0) {
        $error = 'ID pesanan tidak valid.';
    } else {

        try {

            if ($action === 'update') {

                $status = $_POST['status'] ?? '';

                if (!array_key_exists($status, $statuses)) {
                    $error = 'Status pesanan tidak valid.';
                } else {

                    $stmt = $db->prepare(
                        "UPDATE orders SET status = ? WHERE id = ?"
                    );

                    $stmt->execute([$status, $id]);

                    header("Location: orders.php?message=" .
                        urlencode("Status pesanan berhasil diperbarui."));
                    exit;
                }

            } elseif ($action === 'delete') {

                $stmt = $db->prepare(
                    "DELETE FROM orders WHERE id = ?"
                );

                $stmt->execute([$id]);

                if ($stmt->rowCount() > 0) {
                    header("Location: orders.php?message=" .
                        urlencode("Pesanan berhasil dihapus."));
                    exit;
                } else {
                    $error = 'Pesanan tidak ditemukan.';
                }

            } else {
                $error = 'Aksi tidak dikenal.';
            }

        } catch (PDOException $e) {
            $error = 'Terjadi kesalahan saat memproses pesanan.';
        }
    }
}

// Mengambil seluruh pesanan
$stmt = $db->query(
    "SELECT * FROM orders ORDER BY created_at DESC"
);

$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Mengambil detail makanan dari order_details
$detailStmt = $db->query(
    "SELECT
        od.order_id,
        od.quantity,
        od.price,
        m.name AS menu_name
     FROM order_details od
     LEFT JOIN menus m ON od.menu_id = m.id
     ORDER BY od.id ASC"
);

$details = [];

foreach ($detailStmt->fetchAll(PDO::FETCH_ASSOC) as $detail) {
    $details[$detail['order_id']][] = $detail;
}

$message = $_GET['message'] ?? '';

?>

<!DOCTYPE html>
<html lang="id">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Data Pesanan - ALFA FOOD</title>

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

.order-box {
    background: white;
    padding: 25px;
    border-radius: 18px;
    box-shadow: 0 4px 15px rgba(0,0,0,.04);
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

.order-detail {
    min-width: 180px;
}

.status-form {
    min-width: 145px;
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

<a href="orders.php" class="active">
<i class="bi bi-receipt"></i> Data Pesanan
</a>

<a href="customers.php">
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
<i class="bi bi-receipt"></i>
Data Pesanan
</h2>

<p class="text-secondary">
Kelola dan pantau seluruh pesanan pelanggan ALFA FOOD.
</p>

</div>

<?php if ($message): ?>
<div class="alert alert-success">
<?= htmlspecialchars($message) ?>
</div>
<?php endif; ?>

<?php if ($error): ?>
<div class="alert alert-danger">
<?= htmlspecialchars($error) ?>
</div>
<?php endif; ?>

<div class="order-box">

<div class="d-flex justify-content-between align-items-center mb-4">

<h5 class="fw-bold">
<i class="bi bi-list-ul"></i>
Daftar Pesanan
</h5>

<span class="badge text-bg-success">
<?= count($orders) ?> Pesanan
</span>

</div>

<div class="table-responsive">

<table class="table table-hover align-middle">

<thead class="table-light">
<tr>
<th>No.</th>
<th>Pesanan</th>
<th>Pelanggan</th>
<th>Kontak & Alamat</th>
<th>Pembayaran</th>
<th>Total</th>
<th>Status</th>
<th>Aksi</th>
</tr>
</thead>

<tbody>

<?php if (empty($orders)): ?>

<tr>
<td colspan="8" class="text-center py-5">

<i class="bi bi-receipt fs-1"
style="color:#087f78"></i>

<p class="text-secondary mt-2">
Belum ada pesanan pelanggan.
</p>

</td>
</tr>

<?php else: ?>

<?php $no = 1; ?>

<?php foreach ($orders as $order): ?>

<tr>

<td><?= $no++ ?></td>

<td>
<strong>#<?= (int)$order['id'] ?></strong>
<br>
<small class="text-secondary">
<?= htmlspecialchars($order['created_at']) ?>
</small>
</td>

<td>
<strong>
<?= htmlspecialchars($order['customer_name']) ?>
</strong>
</td>

<td>
<?= htmlspecialchars($order['phone']) ?>
<br>
<small class="text-secondary">
<?= htmlspecialchars($order['address']) ?>
</small>
</td>

<td>
<?= htmlspecialchars($order['payment_method']) ?>
</td>

<td class="fw-bold" style="color:#087f78">
Rp <?= number_format((float)$order['total'], 0, ',', '.') ?>
</td>

<td>

<?php
$currentStatus = $order['status'];
$statusColors = [
    'pending' => 'warning',
    'processing' => 'info',
    'shipped' => 'primary',
    'completed' => 'success',
    'cancelled' => 'danger'
];
?>

<span class="badge text-bg-<?= $statusColors[$currentStatus] ?? 'secondary' ?>">
<?= htmlspecialchars($statuses[$currentStatus] ?? $currentStatus) ?>
</span>

</td>

<td>

<button
class="btn btn-sm btn-alfa mb-2"
type="button"
data-bs-toggle="collapse"
data-bs-target="#detail<?= (int)$order['id'] ?>">

<i class="bi bi-eye"></i> Detail

</button>

</td>

</tr>

<!-- DETAIL PESANAN -->
<tr class="collapse" id="detail<?= (int)$order['id'] ?>">

<td colspan="8">

<div class="p-3 bg-light rounded">

<h6 class="fw-bold">Detail Pesanan #<?= (int)$order['id'] ?></h6>

<div class="order-detail mb-3">

<?php if (!empty($details[$order['id']])): ?>

<?php foreach ($details[$order['id']] as $item): ?>

<div class="d-flex justify-content-between border-bottom py-2 gap-3">

<span>
<?= htmlspecialchars($item['menu_name'] ?? 'Menu tidak tersedia') ?>
× <?= (int)$item['quantity'] ?>
</span>

<strong>
Rp <?= number_format(
    (float)$item['price'] * (int)$item['quantity'],
    0,
    ',',
    '.'
) ?>
</strong>

</div>

<?php endforeach; ?>

<?php else: ?>

<p class="text-secondary">
Tidak ada detail makanan.
</p>

<?php endif; ?>

</div>

<p>
<strong>Catatan:</strong>
<?= htmlspecialchars($order['note'] ?? '-') ?>
</p>

<p>
<strong>Rating:</strong>
<?= htmlspecialchars((string)($order['rating'] ?? '-')) ?>
</p>

<hr>

<div class="row g-3">

<div class="col-lg-6">

<form method="POST" class="d-flex flex-wrap gap-2 align-items-center">

<input type="hidden" name="csrf_token"
value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

<input type="hidden" name="action" value="update">

<input type="hidden" name="id"
value="<?= (int)$order['id'] ?>">

<select name="status" class="form-select form-select-sm" style="max-width:180px">

<?php foreach ($statuses as $key => $label): ?>

<option value="<?= htmlspecialchars($key) ?>"
<?= $currentStatus === $key ? 'selected' : '' ?>>

<?= htmlspecialchars($label) ?>

</option>

<?php endforeach; ?>

</select>

<button type="submit" class="btn btn-sm btn-alfa">
<i class="bi bi-save"></i> Simpan Status
</button>

</form>

</div>

<div class="col-lg-6">

<form method="POST"
onsubmit="return confirm('Yakin ingin menghapus pesanan ini?')">

<input type="hidden" name="csrf_token"
value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

<input type="hidden" name="action" value="delete">

<input type="hidden" name="id"
value="<?= (int)$order['id'] ?>">

<button type="submit" class="btn btn-sm btn-danger">
<i class="bi bi-trash"></i> Hapus Pesanan
</button>

</form>

</div>

</div>

</div>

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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
