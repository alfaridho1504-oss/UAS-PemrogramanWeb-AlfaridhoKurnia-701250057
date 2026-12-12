
<?php
session_start();

// Memeriksa status login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Mengarahkan admin ke halaman admin
if (($_SESSION['role'] ?? '') === 'admin') {
    header("Location: admin/index.php");
    exit;
}

// Memastikan akun adalah pelanggan
if (($_SESSION['role'] ?? '') !== 'customer') {
    header("Location: login.php");
    exit;
}

// Memanggil class Menu
require_once __DIR__ . '/classes/Menu.php';

$menuClass = new Menu();
$menus = $menuClass->getMenus();

// Mengambil 3 menu unggulan
$featuredMenus = array_slice($menus, 0, 3);

// Menghitung isi keranjang
if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$cartCount = array_sum($_SESSION['cart']);

// Data pelanggan
$customerName = $_SESSION['name'] ?? 'Pelanggan';

// Alamat halaman
$homeUrl = 'index.php';
$menuUrl = 'menu.php';
$cartUrl = 'cart.php';
$historyUrl = 'history.php';

?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Beranda - ALFA FOOD</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

<style>

:root {
    --tosca: #087f78;
    --dark: #075c57;
    --light: #e8f7f2;
}

body {
    background: #f7fbf9;
    font-family: Arial, sans-serif;
    color: #243b36;
}

/* NAVBAR */

.navbar {
    background: white;
    box-shadow: 0 3px 15px rgba(0,0,0,.05);
}

.brand {
    color: var(--tosca);
    font-size: 28px;
    font-weight: 800;
}

.nav-link {
    color: #52645f;
    font-weight: 600;
}

.nav-link:hover,
.nav-link.active {
    color: var(--tosca);
}

/* BUTTON */

.btn-alfa {
    background: var(--tosca);
    color: white;
    border-radius: 12px;
    padding: 12px 25px;
    font-weight: bold;
    text-decoration: none;
    border: none;
}

.btn-alfa:hover {
    background: var(--dark);
    color: white;
}

/* HERO */

.hero {
    background: linear-gradient(120deg, #d9f5eb, #effbf6);
    border-radius: 28px;
    padding: 65px 45px;
}

.hero h1 {
    font-size: clamp(32px, 5vw, 52px);
    font-weight: 800;
    color: var(--dark);
}

.hero p {
    color: #55736b;
    line-height: 1.8;
}

.hero-icon {
    font-size: 140px;
    text-align: center;
    color: var(--tosca);
}

/* SECTION */

.section-title {
    color: var(--dark);
    font-weight: 800;
}

/* FEATURE */

.feature-card {
    background: white;
    padding: 25px;
    border-radius: 20px;
    height: 100%;
    box-shadow: 0 5px 20px rgba(0,0,0,.04);
}

.feature-icon {
    width: 55px;
    height: 55px;
    border-radius: 15px;
    background: var(--light);
    color: var(--tosca);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 25px;
    margin-bottom: 15px;
}

/* MENU */

.food-card {
    border: none;
    border-radius: 20px;
    overflow: hidden;
    box-shadow: 0 5px 20px rgba(0,0,0,.05);
    height: 100%;
    transition: .2s;
}

.food-card:hover {
    transform: translateY(-5px);
}

.food-image {
    height: 170px;
    background: var(--light);
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}

.food-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.food-placeholder {
    font-size: 65px;
    color: var(--tosca);
}

.price {
    color: var(--tosca);
    font-weight: 800;
    font-size: 18px;
}

/* FOOTER */

footer {
    background: var(--dark);
    color: white;
    padding: 35px 15px;
    margin-top: 65px;
}

/* RESPONSIVE */

@media(max-width:768px) {

    .hero {
        padding: 35px 22px;
        text-align: center;
    }

    .hero-icon {
        font-size: 90px;
        margin-top: 25px;
    }

}

</style>

</head>

<body>

<!-- NAVBAR -->

<nav class="navbar navbar-expand-lg sticky-top">

<div class="container">

<a class="navbar-brand brand" href="<?= $homeUrl ?>">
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
    <a class="nav-link active" href="<?= $homeUrl ?>">
        <i class="bi bi-house"></i> Beranda
    </a>
</li>

<li class="nav-item">
    <a class="nav-link" href="<?= $menuUrl ?>">
        <i class="bi bi-grid"></i> Menu
    </a>
</li>

<li class="nav-item">
    <a class="nav-link" href="<?= $cartUrl ?>">
        <i class="bi bi-bag"></i>
        Keranjang (<?= $cartCount ?>)
    </a>
</li>

<li class="nav-item">
    <a class="nav-link" href="<?= $historyUrl ?>">
        <i class="bi bi-receipt"></i>
        Pesanan Saya
    </a>
</li>

<li class="nav-item">
    <span class="nav-link">
        <i class="bi bi-person-circle"></i>
        <?= htmlspecialchars($customerName, ENT_QUOTES, 'UTF-8') ?>
    </span>
</li>

<li class="nav-item">
    <a class="btn btn-alfa" href="logout.php">
        <i class="bi bi-box-arrow-right"></i>
        Keluar
    </a>
</li>

</ul>

</div>
</div>
</nav>

<main class="container py-5">

<!-- HERO -->

<section class="hero mb-5">

<div class="row align-items-center">

<div class="col-md-7">

<span class="badge rounded-pill text-bg-success mb-3">
    Selamat Datang di ALFA FOOD
</span>

<h1>
    Good Food,<br>
    Good Mood!
</h1>

<p class="mt-3">

Halo, <?= htmlspecialchars($customerName, ENT_QUOTES, 'UTF-8') ?>! 👋

<br><br>

Nikmati pengalaman memesan makanan favorit dengan mudah
bersama ALFA FOOD. Pilih makanan yang kamu suka,
masukkan ke keranjang, dan pesan tanpa perlu repot.

</p>

<a href="<?= $menuUrl ?>" class="btn btn-alfa mt-2">

Pesan Sekarang
<i class="bi bi-arrow-right"></i>

</a>

</div>

<div class="col-md-5">

<div class="hero-icon">
    <i class="bi bi-basket2-heart"></i>
</div>

</div>

</div>
</section>

<!-- KEUNGGULAN -->

<section class="mb-5">

<div class="text-center mb-4">

<h2 class="section-title">
Kenapa Memilih ALFA?
</h2>

<p class="text-secondary">
Pesan makanan menjadi lebih mudah dan menyenangkan.
</p>

</div>

<div class="row g-4">

<div class="col-md-4">

<div class="feature-card">

<div class="feature-icon">
    <i class="bi bi-egg-fried"></i>
</div>

<h5>Menu Beragam</h5>

<p class="text-secondary mb-0">
Temukan berbagai pilihan makanan dan minuman
sesuai selera kamu.
</p>

</div>
</div>

<div class="col-md-4">

<div class="feature-card">

<div class="feature-icon">
    <i class="bi bi-bag-check"></i>
</div>

<h5>Pemesanan Mudah</h5>

<p class="text-secondary mb-0">
Pilih makanan, masukkan ke keranjang,
dan selesaikan pemesanan dengan praktis.
</p>

</div>
</div>

<div class="col-md-4">

<div class="feature-card">

<div class="feature-icon">
    <i class="bi bi-truck"></i>
</div>

<h5>Pantau Pesanan</h5>

<p class="text-secondary mb-0">
Pantau perkembangan pesanan mulai dari
menunggu hingga selesai.
</p>

</div>
</div>

</div>
</section>

<!-- MENU UNGGULAN -->

<section class="mb-5">

<div class="d-flex justify-content-between align-items-center mb-4">

<div>

<h2 class="section-title">
Menu Pilihan
</h2>

<p class="text-secondary">
Pilihan makanan dari ALFA FOOD.
</p>

</div>

<a href="<?= $menuUrl ?>"
class="text-decoration-none"
style="color:#087f78">

Lihat Semua
<i class="bi bi-arrow-right"></i>

</a>

</div>

<div class="row g-4">

<?php if (empty($featuredMenus)): ?>

<div class="col-12">

<div class="alert alert-info">
Belum ada menu makanan.
</div>

</div>

<?php else: ?>

<?php foreach ($featuredMenus as $item): ?>

<div class="col-12 col-sm-6 col-lg-4">

<div class="card food-card">

<div class="food-image">

<?php

$imageName = basename($item['image'] ?? '');

$imagePath = __DIR__ . '/uploads/' . $imageName;

?>

<?php if (
    $imageName !== '' &&
    is_file($imagePath)
): ?>

<img
src="uploads/<?= htmlspecialchars(rawurlencode($imageName), ENT_QUOTES, 'UTF-8') ?>"
alt="<?= htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8') ?>">

<?php else: ?>

<div class="food-placeholder">
    <i class="bi bi-egg-fried"></i>
</div>

<?php endif; ?>

</div>

<div class="card-body p-4">

<span class="badge text-bg-light mb-2">

<?= htmlspecialchars(
    $item['category'] ?? 'Makanan',
    ENT_QUOTES,
    'UTF-8'
) ?>

</span>

<h5 class="fw-bold">

<?= htmlspecialchars(
    $item['name'],
    ENT_QUOTES,
    'UTF-8'
) ?>

</h5>

<p class="text-secondary small">

<?= htmlspecialchars(
    $item['description'] ?? '',
    ENT_QUOTES,
    'UTF-8'
) ?>

</p>

<div class="price mb-3">

Rp <?= number_format(
    (float)$item['price'],
    0,
    ',',
    '.'
) ?>

</div>

<a href="<?= $menuUrl ?>"
class="btn btn-alfa w-100">

<i class="bi bi-eye"></i>
Lihat Menu

</a>

</div>
</div>
</div>

<?php endforeach; ?>

<?php endif; ?>

</div>
</section>

<!-- AJAKAN -->

<section class="text-center p-5 rounded-4"
style="background:#e4f5ef">

<h2 class="section-title">
Yuk, Nikmati Makanan Favoritmu!
</h2>

<p class="text-secondary">

ALFA siap menemani waktu makanmu.
Karena makanan enak membuat hari lebih menyenangkan.

</p>

<a href="<?= $menuUrl ?>" class="btn btn-alfa">

<i class="bi bi-bag-plus"></i>
Mulai Pesan Sekarang

</a>

</section>

</main>

<!-- FOOTER -->

<footer class="text-center">

<h3 class="fw-bold">ALFA FOOD</h3>

<p class="mb-1">
Good Food, Good Mood!
</p>

<small>
© <?= date('Y') ?> ALFA Food Ordering System.
</small>

<br>

<small>
Pesan dengan mudah, nikmati dengan bahagia.
</small>

</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
