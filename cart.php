
<?php
session_start();

// Memeriksa login pelanggan
if (
    !isset($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'customer'
) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/classes/Menu.php';

$menuClass = new Menu();
$allMenus = $menuClass->getMenus();

// Membuat keranjang jika belum ada
if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$message = "";
$error = "";

// Memproses perubahan keranjang
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';
    $id = filter_input(INPUT_POST, 'menu_id', FILTER_VALIDATE_INT);

    if (!$id || !isset($_SESSION['cart'][$id])) {
        $error = "Menu tidak ditemukan di keranjang.";
    } else {

        if ($action === 'remove') {

            unset($_SESSION['cart'][$id]);
            $message = "Makanan berhasil dihapus dari keranjang.";

        } elseif ($action === 'update') {

            $quantity = filter_input(
                INPUT_POST,
                'quantity',
                FILTER_VALIDATE_INT
            );

            if ($quantity !== false && $quantity !== null &&
                $quantity >= 1 && $quantity <= 50) {

                $_SESSION['cart'][$id] = $quantity;
                $message = "Jumlah makanan berhasil diperbarui.";

            } else {
                $error = "Jumlah makanan harus antara 1 sampai 50.";
            }
        }
    }

    // Mencegah pengiriman ulang formulir
    if (!$error) {
        header("Location: cart.php?message=" . urlencode($message));
        exit;
    }
}

// Menampilkan pesan
if (isset($_GET['message'])) {
    $message = $_GET['message'];
}

// Mengambil isi keranjang
$cartItems = [];
$total = 0;

foreach ($_SESSION['cart'] as $id => $quantity) {

    foreach ($allMenus as $item) {

        if ((int)$item['id'] === (int)$id) {

            $quantity = (int)$quantity;

            if ($quantity < 1 || $quantity > 50) {
                continue;
            }

            $item['quantity'] = $quantity;
            $item['subtotal'] = (float)$item['price'] * $quantity;

            $cartItems[] = $item;
            $total += $item['subtotal'];

            break;
        }
    }
}

// Jumlah semua barang
$cartCount = array_sum($_SESSION['cart']);

?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Keranjang Belanja - ALFA FOOD</title>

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
    color: #344b47;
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
    font-weight: 600;
    color: #52645f;
}

.nav-link:hover,
.nav-link.active {
    color: var(--tosca);
}

.cart-card,
.summary {
    background: white;
    padding: 22px;
    border-radius: 18px;
    box-shadow: 0 4px 15px rgba(0,0,0,.04);
}

.cart-card {
    margin-bottom: 18px;
}

.food-image {
    width: 100%;
    height: 120px;
    object-fit: cover;
    border-radius: 12px;
    background: var(--light);
}

.food-placeholder {
    height: 120px;
    border-radius: 12px;
    background: var(--light);
    color: var(--tosca);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 40px;
}

.btn-alfa {
    background: var(--tosca);
    color: white;
    border-radius: 10px;
    font-weight: bold;
    border: none;
}

.btn-alfa:hover {
    background: var(--dark);
    color: white;
}

.price {
    color: var(--tosca);
    font-weight: 800;
}

.empty-icon {
    font-size: 70px;
    color: var(--tosca);
}

footer {
    background: var(--dark);
    color: white;
    padding: 25px;
    margin-top: 60px;
}

</style>

</head>

<body>

<!-- NAVBAR -->

<nav class="navbar navbar-expand-lg sticky-top">

<div class="container">

<a class="navbar-brand brand" href="index.php">
    <i class="bi bi-egg-fried"></i> ALFA FOOD
</a>

<button class="navbar-toggler" type="button"
data-bs-toggle="collapse"
data-bs-target="#navMenu">

<span class="navbar-toggler-icon"></span>

</button>

<div class="collapse navbar-collapse" id="navMenu">

<ul class="navbar-nav ms-auto gap-lg-3">

<li class="nav-item">
<a class="nav-link" href="index.php">
<i class="bi bi-house"></i> Beranda
</a>
</li>

<li class="nav-item">
<a class="nav-link" href="menu.php">
<i class="bi bi-grid"></i> Menu
</a>
</li>

<li class="nav-item">
<a class="nav-link active" href="cart.php">
<i class="bi bi-bag"></i> Keranjang (<?= $cartCount ?>)
</a>
</li>

<li class="nav-item">
<a class="nav-link" href="history.php">
<i class="bi bi-receipt"></i> Pesanan Saya
</a>
</li>

<li class="nav-item">
<a class="nav-link" href="logout.php">
<i class="bi bi-box-arrow-right"></i> Keluar
</a>
</li>

</ul>

</div>
</div>
</nav>

<!-- KONTEN -->

<div class="container py-5">

<h2 class="fw-bold mb-2" style="color:#075c57">
<i class="bi bi-bag-heart"></i>
Keranjang Belanja
</h2>

<p class="text-secondary mb-4">
Periksa kembali makanan pilihanmu sebelum memesan.
</p>

<?php if ($message): ?>

<div class="alert alert-success">
<i class="bi bi-check-circle"></i>
<?= htmlspecialchars($message) ?>
</div>

<?php endif; ?>

<?php if ($error): ?>

<div class="alert alert-danger">
<?= htmlspecialchars($error) ?>
</div>

<?php endif; ?>

<?php if (empty($cartItems)): ?>

<div class="text-center bg-white rounded-4 p-5">

<i class="bi bi-bag-x empty-icon"></i>

<h4 class="mt-3 fw-bold">
Keranjangmu Masih Kosong
</h4>

<p class="text-secondary">
Yuk, pilih makanan favoritmu terlebih dahulu!
</p>

<a href="menu.php" class="btn btn-alfa px-4 py-2">
<i class="bi bi-shop"></i>
Lihat Menu
</a>

</div>

<?php else: ?>

<div class="row g-4">

<!-- DAFTAR KERANJANG -->

<div class="col-lg-8">

<?php foreach ($cartItems as $item): ?>

<div class="cart-card">

<div class="row align-items-center g-3">

<div class="col-4 col-md-3">

<?php
$imageName = basename($item['image'] ?? '');
$imagePath = __DIR__ . '/uploads/' . $imageName;
?>

<?php if ($imageName !== '' && is_file($imagePath)): ?>

<img
src="uploads/<?= htmlspecialchars(rawurlencode($imageName)) ?>"
class="food-image"
alt="<?= htmlspecialchars($item['name']) ?>">

<?php else: ?>

<div class="food-placeholder">
<i class="bi bi-egg-fried"></i>
</div>

<?php endif; ?>

</div>

<div class="col-8 col-md-9">

<h5 class="fw-bold">
<?= htmlspecialchars($item['name']) ?>
</h5>

<p class="text-secondary mb-1">
<?= htmlspecialchars($item['category'] ?? 'Makanan') ?>
</p>

<div class="price mb-2">
Rp <?= number_format($item['price'], 0, ',', '.') ?>
</div>

<div class="d-flex flex-wrap gap-2">

<!-- FORM UPDATE -->

<form method="POST" class="d-flex gap-2">

<input type="hidden" name="action" value="update">

<input type="hidden" name="menu_id"
value="<?= (int)$item['id'] ?>">

<input type="number"
name="quantity"
class="form-control form-control-sm"
style="width:75px"
value="<?= $item['quantity'] ?>"
min="1"
max="50"
required>

<button type="submit"
class="btn btn-sm btn-outline-success">
Perbarui
</button>

</form>

<!-- FORM HAPUS -->

<form method="POST"
onsubmit="return confirm('Hapus makanan ini dari keranjang?')">

<input type="hidden" name="action" value="remove">

<input type="hidden" name="menu_id"
value="<?= (int)$item['id'] ?>">

<button type="submit"
class="btn btn-sm btn-outline-danger">

<i class="bi bi-trash"></i>
Hapus

</button>

</form>

</div>

<p class="mt-3 mb-0 fw-bold">

Subtotal:

<span class="price">
Rp <?= number_format($item['subtotal'], 0, ',', '.') ?>
</span>

</p>

</div>
</div>
</div>

<?php endforeach; ?>

<a href="menu.php"
class="text-decoration-none"
style="color:#087f78">

<i class="bi bi-arrow-left"></i>
Tambah Makanan Lainnya

</a>

</div>

<!-- RINGKASAN -->

<div class="col-lg-4">

<div class="summary">

<h5 class="fw-bold mb-4">
<i class="bi bi-receipt"></i>
Ringkasan Belanja
</h5>

<div class="d-flex justify-content-between mb-3">

<span>Jumlah Makanan</span>

<strong><?= $cartCount ?> item</strong>

</div>

<hr>

<div class="d-flex justify-content-between mb-4">

<strong>Total Pembayaran</strong>

<strong class="price">
Rp <?= number_format($total, 0, ',', '.') ?>
</strong>

</div>

<a href="checkout.php"
class="btn btn-alfa w-100 py-3">

<i class="bi bi-credit-card"></i>
Lanjut ke Checkout

</a>

<p class="text-secondary small mt-3 mb-0">
Periksa kembali alamat dan metode pembayaran
pada halaman checkout.
</p>

</div>

</div>

</div>

<?php endif; ?>

</div>

<footer class="text-center">

<h4 class="fw-bold">ALFA FOOD</h4>

<p class="mb-1">Good Food, Good Mood!</p>

<small>© <?= date('Y') ?> ALFA FOOD</small>

</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
