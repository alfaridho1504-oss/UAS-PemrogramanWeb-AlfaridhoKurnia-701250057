
<?php
session_start();

// Memeriksa login pelanggan
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'customer'
) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/classes/Menu.php';

$menuClass = new Menu();
$allMenus = $menuClass->getMenus();

$message = "";

// Membuat keranjang
if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Proses tambah makanan
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $id = filter_input(INPUT_POST, 'menu_id', FILTER_VALIDATE_INT);
    $quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);

    if (!$id || !$quantity || $quantity < 1 || $quantity > 50) {
        $message = "Jumlah makanan tidak valid!";
    } else {

        $found = false;

        foreach ($allMenus as $item) {
            if ((int)$item['id'] === $id) {
                $found = true;
                break;
            }
        }

        if ($found) {
            $current = (int)($_SESSION['cart'][$id] ?? 0);

            if ($current + $quantity <= 50) {
                $_SESSION['cart'][$id] = $current + $quantity;
                $message = "Makanan berhasil ditambahkan ke keranjang!";
            } else {
                $message = "Jumlah maksimal 50 untuk satu menu.";
            }
        } else {
            $message = "Menu tidak ditemukan!";
        }
    }
}

// Pencarian dan kategori
$search = trim($_GET['search'] ?? '');
$category = trim($_GET['category'] ?? '');

$filteredMenus = [];

foreach ($allMenus as $item) {

    $matchSearch = $search === '' ||
        stripos($item['name'], $search) !== false;

    $matchCategory = $category === '' ||
        ($item['category'] ?? '') === $category;

    if ($matchSearch && $matchCategory) {
        $filteredMenus[] = $item;
    }
}

// Jumlah keranjang
$cartCount = array_sum($_SESSION['cart']);

// Daftar kategori
$categories = [];

foreach ($allMenus as $item) {
    if (
        !empty($item['category']) &&
        !in_array($item['category'], $categories, true)
    ) {
        $categories[] = $item['category'];
    }
}

// ALAMAT HALAMAN
$homeUrl = 'index.php';
$menuUrl = 'menu.php';
$cartUrl = 'cart.php';
$historyUrl = 'customer/history.php';
$logoutUrl = 'logout.php';
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Menu Makanan - ALFA FOOD</title>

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
}

.navbar {
    background: white;
    box-shadow: 0 3px 15px rgba(0,0,0,.05);
}

.brand {
    color: var(--tosca);
    font-size: 27px;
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

.page-banner {
    background: linear-gradient(120deg, #d9f5eb, #effbf6);
    border-radius: 25px;
    padding: 40px;
}

.page-banner h1 {
    color: var(--dark);
    font-weight: 800;
}

.food-card {
    border: none;
    border-radius: 20px;
    overflow: hidden;
    height: 100%;
    box-shadow: 0 5px 20px rgba(0,0,0,.05);
    transition: .2s;
}

.food-card:hover {
    transform: translateY(-5px);
}

.food-image {
    height: 190px;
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
    font-size: 19px;
    font-weight: 800;
}

.btn-alfa {
    background: var(--tosca);
    color: white;
    border-radius: 10px;
    font-weight: bold;
}

.btn-alfa:hover {
    background: var(--dark);
    color: white;
}

.search-box {
    border-radius: 12px;
    padding: 12px;
}

footer {
    background: var(--dark);
    color: white;
    padding: 30px;
    margin-top: 60px;
}

@media(max-width:576px) {
    .page-banner {
        padding: 25px 20px;
        text-align: center;
    }
}
</style>
</head>

<body>

<!-- NAVIGASI -->
<nav class="navbar navbar-expand-lg sticky-top">
<div class="container">

<a class="navbar-brand brand" href="<?= $homeUrl ?>">
    <i class="bi bi-egg-fried"></i> ALFA FOOD
</a>

<button class="navbar-toggler" type="button"
data-bs-toggle="collapse" data-bs-target="#navMenu">
    <span class="navbar-toggler-icon"></span>
</button>

<div class="collapse navbar-collapse" id="navMenu">

<ul class="navbar-nav ms-auto gap-lg-3">

<li class="nav-item">
    <a class="nav-link" href="<?= $homeUrl ?>">
        <i class="bi bi-house"></i> Beranda
    </a>
</li>

<li class="nav-item">
    <a class="nav-link active" href="<?= $menuUrl ?>">
        <i class="bi bi-grid"></i> Menu
    </a>
</li>

<li class="nav-item">
    <a class="nav-link" href="<?= $cartUrl ?>">
        <i class="bi bi-bag"></i>
        Keranjang (<?= $cartCount ?>)
    </a>
</li>

<!-- PESANAN SAYA: SUDAH DIPERBAIKI -->
<li class="nav-item">
    <a class="nav-link" href="<?= $historyUrl ?>">
        <i class="bi bi-receipt"></i> Pesanan Saya
    </a>
</li>

<li class="nav-item">
    <a class="nav-link" href="<?= $logoutUrl ?>">
        <i class="bi bi-box-arrow-right"></i> Keluar
    </a>
</li>

</ul>
</div>
</div>
</nav>

<div class="container py-5">

<!-- BANNER -->
<section class="page-banner mb-4">

<span class="badge text-bg-success mb-3">
    Fresh & Delicious
</span>

<h1>Temukan Menu Favoritmu! 🍽️</h1>

<p class="text-secondary mb-0">
    Banyak pilihan makanan lezat yang siap menemani harimu.
    Pilih makanan kesukaanmu dan masukkan ke keranjang.
</p>

</section>

<!-- PESAN -->
<?php if ($message): ?>

<div class="alert alert-info alert-dismissible fade show">

<?= htmlspecialchars($message) ?>

<button type="button" class="btn-close"
data-bs-dismiss="alert"></button>

</div>

<?php endif; ?>

<!-- PENCARIAN -->
<section class="mb-4">

<form method="GET" class="row g-2">

<div class="col-md-7">

<input type="text"
name="search"
class="form-control search-box"
placeholder="Cari makanan favorit..."
value="<?= htmlspecialchars($search) ?>">

</div>

<div class="col-md-3">

<select name="category" class="form-select search-box">

<option value="">Semua Kategori</option>

<?php foreach ($categories as $cat): ?>

<option value="<?= htmlspecialchars($cat) ?>"
<?= $category === $cat ? 'selected' : '' ?>>

<?= htmlspecialchars($cat) ?>

</option>

<?php endforeach; ?>

</select>

</div>

<div class="col-md-2">

<button class="btn btn-alfa w-100 p-2">
<i class="bi bi-search"></i> Cari
</button>

</div>

</form>

</section>

<!-- DAFTAR MENU -->
<div class="mb-4">

<h2 class="fw-bold" style="color:#075c57">
Daftar Menu ALFA
</h2>

<p class="text-secondary">
Pilih makanan yang kamu inginkan.
</p>

</div>

<div class="row g-4">

<?php if (empty($filteredMenus)): ?>

<div class="col-12">

<div class="text-center bg-white rounded-4 p-5">

<i class="bi bi-emoji-frown fs-1"
style="color:#087f78"></i>

<h5 class="mt-3">Menu belum tersedia</h5>

<p class="text-secondary">
Belum ada makanan yang sesuai pencarianmu.
</p>

</div>
</div>

<?php else: ?>

<?php foreach ($filteredMenus as $item): ?>

<div class="col-12 col-sm-6 col-lg-4">

<div class="card food-card">

<div class="food-image">

<?php
$imageName = basename($item['image'] ?? '');
$imagePath = __DIR__ . '/uploads/' . $imageName;
?>

<?php if ($imageName !== '' && is_file($imagePath)): ?>

<img
src="uploads/<?= htmlspecialchars(rawurlencode($imageName)) ?>"
alt="<?= htmlspecialchars($item['name']) ?>">

<?php else: ?>

<div class="food-placeholder">
<i class="bi bi-egg-fried"></i>
</div>

<?php endif; ?>

</div>

<div class="card-body p-4">

<span class="badge text-bg-light mb-2">
<?= htmlspecialchars($item['category'] ?? 'Makanan') ?>
</span>

<h5 class="fw-bold">
<?= htmlspecialchars($item['name']) ?>
</h5>

<p class="text-secondary small">
<?= htmlspecialchars($item['description'] ?? '') ?>
</p>

<div class="price mb-3">
Rp <?= number_format((float)$item['price'], 0, ',', '.') ?>
</div>

<form method="POST">

<input type="hidden" name="menu_id"
value="<?= (int)$item['id'] ?>">

<div class="d-flex gap-2 mb-3">

<input type="number"
name="quantity"
class="form-control"
value="1"
min="1"
max="50"
required>

<button type="submit"
class="btn btn-alfa flex-grow-1">

<i class="bi bi-bag-plus"></i>
Tambah

</button>

</div>

</form>

</div>
</div>
</div>

<?php endforeach; ?>

<?php endif; ?>

</div>

<!-- TOMBOL KERANJANG -->
<div class="text-center mt-5">

<a href="<?= $cartUrl ?>" class="btn btn-alfa btn-lg px-5">

<i class="bi bi-bag"></i>
Lihat Keranjang (<?= $cartCount ?>)

</a>

</div>

</div>

<footer class="text-center">

<h3 class="fw-bold">ALFA FOOD</h3>

<p>Good Food, Good Mood!</p>

<small>© <?= date('Y') ?> ALFA Food Ordering System.</small>

</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
