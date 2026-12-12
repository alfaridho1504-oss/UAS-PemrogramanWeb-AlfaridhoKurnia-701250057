
<?php
session_start();

// =====================================
// KEAMANAN LOGIN CUSTOMER
// =====================================
if (
    !isset($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'customer'
) {
    header("Location: ../login.php");
    exit;
}

// =====================================
// MEMANGGIL CLASS ORDER
// =====================================
require_once __DIR__ . '/../classes/Order.php';

$orderClass = new Order();

$userId = (int) $_SESSION['user_id'];

$error = '';
$message = $_GET['message'] ?? '';

// =====================================
// PROSES RATING
// =====================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $orderId = filter_input(
        INPUT_POST,
        'order_id',
        FILTER_VALIDATE_INT
    );

    $rating = filter_input(
        INPUT_POST,
        'rating',
        FILTER_VALIDATE_INT
    );

    if (!$orderId || !$rating || $rating < 1 || $rating > 5) {

        $error = "Data rating tidak valid.";

    } else {

        try {

            $result = $orderClass->giveRating(
                $orderId,
                $userId,
                $rating
            );

            if ($result) {

                header(
                    "Location: history.php?message=" .
                    urlencode("Terima kasih atas rating Anda!")
                );

                exit;

            } else {

                $error = "Rating gagal diberikan atau pesanan belum selesai.";

            }

        } catch (Throwable $e) {

            $error = "Terjadi kesalahan saat memberikan rating.";

        }
    }
}

// =====================================
// MENGAMBIL PESANAN CUSTOMER
// =====================================
try {

    $orders = $orderClass->getMyOrders($userId);

    if (!is_array($orders)) {
        $orders = [];
    }

} catch (Throwable $e) {

    $orders = [];
    $error = "Gagal mengambil data pesanan. Periksa database dan class Order.";

}

// =====================================
// LABEL STATUS
// =====================================
$statusLabels = [
    'pending' => 'Menunggu',
    'processing' => 'Diproses',
    'shipped' => 'Dikirim',
    'completed' => 'Selesai',
    'cancelled' => 'Dibatalkan',

    'Menunggu' => 'Menunggu',
    'Diproses' => 'Diproses',
    'Dikirim' => 'Dikirim',
    'Selesai' => 'Selesai',
    'Dibatalkan' => 'Dibatalkan'
];

$statusColors = [
    'pending' => 'warning',
    'processing' => 'info',
    'shipped' => 'primary',
    'completed' => 'success',
    'cancelled' => 'danger',

    'Menunggu' => 'warning',
    'Diproses' => 'info',
    'Dikirim' => 'primary',
    'Selesai' => 'success',
    'Dibatalkan' => 'danger'
];

?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Pesanan Saya - ALFA FOOD</title>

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
    color: #344b47;
}

.navbar {
    background: var(--dark);
}

.navbar-brand {
    color: white;
    font-weight: 800;
    font-size: 25px;
}

.navbar-brand:hover {
    color: white;
}

.nav-link {
    color: rgba(255,255,255,.85);
    font-weight: 600;
}

.nav-link:hover,
.nav-link.active {
    color: white;
}

.history-container {
    padding: 35px 15px;
}

.history-box {
    background: white;
    padding: 25px;
    border-radius: 18px;
    box-shadow: 0 4px 15px rgba(0,0,0,.04);
}

.order-card {
    border: 1px solid #e5eeeb;
    border-radius: 15px;
    padding: 22px;
    margin-bottom: 20px;
}

.order-number {
    color: var(--dark);
    font-weight: 800;
    font-size: 19px;
}

.price {
    color: var(--tosca);
    font-weight: 800;
}

.btn-alfa {
    background: var(--tosca);
    color: white;
    border: none;
    border-radius: 9px;
}

.btn-alfa:hover {
    background: var(--dark);
    color: white;
}

.rating-select {
    max-width: 150px;
}

.empty-icon {
    font-size: 65px;
    color: var(--tosca);
}

footer {
    background: var(--dark);
    color: white;
    padding: 25px;
    margin-top: 60px;
}

@media(max-width:576px) {

    .history-container {
        padding: 20px 10px;
    }

    .history-box {
        padding: 15px;
    }

    .order-card {
        padding: 15px;
    }

}

</style>

</head>

<body>

<!-- NAVBAR -->

<nav class="navbar navbar-expand-lg navbar-dark">

<div class="container">

<a class="navbar-brand" href="../index.php">
    <i class="bi bi-egg-fried"></i> ALFA FOOD
</a>

<button class="navbar-toggler"
type="button"
data-bs-toggle="collapse"
data-bs-target="#navbarMenu">

    <span class="navbar-toggler-icon"></span>

</button>

<div class="collapse navbar-collapse" id="navbarMenu">

<ul class="navbar-nav ms-auto align-items-lg-center gap-lg-3">

<li class="nav-item">
    <a class="nav-link" href="../index.php">
        <i class="bi bi-house"></i> Beranda
    </a>
</li>

<li class="nav-item">
    <a class="nav-link" href="../menu.php">
        <i class="bi bi-grid"></i> Menu
    </a>
</li>

<li class="nav-item">
    <a class="nav-link" href="../cart.php">
        <i class="bi bi-bag"></i> Keranjang
    </a>
</li>

<li class="nav-item">
    <a class="nav-link active" href="history.php">
        <i class="bi bi-receipt"></i> Pesanan Saya
    </a>
</li>

<li class="nav-item">
    <a class="nav-link" href="../logout.php">
        <i class="bi bi-box-arrow-right"></i> Keluar
    </a>
</li>

</ul>

</div>
</div>
</nav>

<!-- KONTEN -->

<div class="container history-container">

<div class="mb-4">

<h2 class="fw-bold" style="color:#075c57">
    <i class="bi bi-clock-history"></i>
    Pesanan Saya
</h2>

<p class="text-secondary">
    Pantau riwayat dan perkembangan pesanan makanan Anda.
</p>

</div>

<!-- NOTIFIKASI -->

<?php if ($message): ?>

<div class="alert alert-success">
    <i class="bi bi-check-circle"></i>
    <?= htmlspecialchars($message) ?>
</div>

<?php endif; ?>

<?php if ($error): ?>

<div class="alert alert-danger">
    <i class="bi bi-exclamation-circle"></i>
    <?= htmlspecialchars($error) ?>
</div>

<?php endif; ?>

<!-- DAFTAR PESANAN -->

<div class="history-box">

<div class="d-flex justify-content-between align-items-center mb-4">

<h5 class="fw-bold mb-0">
    <i class="bi bi-list-ul"></i>
    Daftar Pesanan
</h5>

<span class="badge text-bg-success">
    <?= count($orders) ?> Pesanan
</span>

</div>

<?php if (empty($orders)): ?>

<div class="text-center py-5">

    <i class="bi bi-receipt empty-icon"></i>

    <h5 class="fw-bold mt-3">
        Belum Ada Pesanan
    </h5>

    <p class="text-secondary">
        Anda belum memiliki riwayat pesanan.
    </p>

    <a href="../menu.php" class="btn btn-alfa px-4">
        <i class="bi bi-shop"></i>
        Mulai Belanja
    </a>

</div>

<?php else: ?>

<?php foreach ($orders as $order): ?>

<?php

$currentStatus = $order['status'] ?? '';

$statusColor = $statusColors[$currentStatus] ?? 'secondary';

$statusLabel = $statusLabels[$currentStatus] ?? $currentStatus;

?>

<div class="order-card">

<div class="d-flex flex-wrap justify-content-between gap-3">

<div>

<div class="order-number">
    Pesanan #<?= (int)$order['id'] ?>
</div>

<small class="text-secondary">
    <i class="bi bi-calendar"></i>
    <?= htmlspecialchars($order['created_at'] ?? '-') ?>
</small>

</div>

<div>

<span class="badge text-bg-<?= $statusColor ?>">
    <?= htmlspecialchars($statusLabel) ?>
</span>

</div>

</div>

<hr>

<div class="row g-3">

<div class="col-md-6">

<small class="text-secondary">Nama Pemesan</small>

<div class="fw-semibold">
    <?= htmlspecialchars($order['customer_name'] ?? '-') ?>
</div>

</div>

<div class="col-md-6">

<small class="text-secondary">Nomor Telepon</small>

<div class="fw-semibold">
    <?= htmlspecialchars($order['phone'] ?? '-') ?>
</div>

</div>

<div class="col-md-6">

<small class="text-secondary">Alamat Pengiriman</small>

<div class="fw-semibold">
    <?= htmlspecialchars($order['address'] ?? '-') ?>
</div>

</div>

<div class="col-md-6">

<small class="text-secondary">Metode Pembayaran</small>

<div class="fw-semibold">
    <?= htmlspecialchars($order['payment_method'] ?? '-') ?>
</div>

</div>

</div>

<?php if (!empty($order['note'])): ?>

<div class="mt-3">

<small class="text-secondary">Catatan Tambahan</small>

<div>
    <?= htmlspecialchars($order['note']) ?>
</div>

</div>

<?php endif; ?>

<hr>

<div class="d-flex justify-content-between align-items-center">

<strong>Total Pembayaran</strong>

<h5 class="price mb-0">

    Rp <?= number_format(
        (float)($order['total'] ?? 0),
        0,
        ',',
        '.'
    ) ?>

</h5>

</div>

<?php if (in_array($currentStatus, ['completed', 'Selesai'], true)): ?>

<hr>

<strong>
    <i class="bi bi-star-fill text-warning"></i>
    Rating Pelayanan
</strong>

<?php if (isset($order['rating']) && $order['rating'] !== null): ?>

<div class="mt-2">

<?php for ($i = 1; $i <= 5; $i++): ?>

    <i class="bi bi-star-fill <?= $i <= (int)$order['rating'] ? 'text-warning' : 'text-secondary' ?>"></i>

<?php endfor; ?>

<span class="text-secondary">
    (<?= (int)$order['rating'] ?>/5)
</span>

</div>

<?php else: ?>

<form method="POST" action="history.php" class="d-flex flex-wrap gap-2 mt-2">

    <input type="hidden" name="order_id"
    value="<?= (int)$order['id'] ?>">

    <select name="rating"
    class="form-select form-select-sm rating-select"
    required>

        <option value="">Pilih Rating</option>
        <option value="5">5 Bintang</option>
        <option value="4">4 Bintang</option>
        <option value="3">3 Bintang</option>
        <option value="2">2 Bintang</option>
        <option value="1">1 Bintang</option>

    </select>

    <button type="submit" class="btn btn-sm btn-alfa">

        <i class="bi bi-star"></i>
        Kirim Rating

    </button>

</form>

<?php endif; ?>

<?php endif; ?>

</div>

<?php endforeach; ?>

<?php endif; ?>

</div>
</div>

<footer class="text-center">

<h4 class="fw-bold">ALFA FOOD</h4>

<p class="mb-0">Good Food, Good Mood!</p>

<small>© <?= date('Y') ?> ALFA FOOD</small>

</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
