
<?php
session_start();

if (
    !isset($_SESSION['user_id']) ||
    $_SESSION['role'] !== 'admin'
) {
    header("Location: ../login.php");
    exit;
}

require_once '../classes/Menu.php';

$menuClass = new Menu();
$menus = $menuClass->getMenus();

$message = $_GET['message'] ?? '';
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Kelola Menu - ALFA</title>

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

.menu-box {
    background: white;
    padding: 25px;
    border-radius: 18px;
    box-shadow: 0 4px 15px rgba(0,0,0,.04);
}

.food-image {
    width: 65px;
    height: 65px;
    object-fit: cover;
    border-radius: 12px;
}

.btn-alfa {
    background: var(--tosca);
    color: white;
}

.btn-alfa:hover {
    background: var(--dark);
    color: white;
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

<a href="menus.php" class="active">
    <i class="bi bi-grid"></i> Kelola Menu
</a>

<a href="orders.php">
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

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">

<div>
    <h2 class="fw-bold" style="color:#075c57">
        Kelola Menu Makanan
    </h2>

    <p class="text-secondary">
        Tambahkan, ubah, dan kelola menu makanan ALFA.
    </p>
</div>

<a href="add_menu.php" class="btn btn-alfa px-4 py-2">
    <i class="bi bi-plus-circle"></i>
    Tambah Menu
</a>

</div>

<?php if ($message): ?>

<div class="alert alert-info">
    <?= htmlspecialchars($message) ?>
</div>

<?php endif; ?>

<div class="menu-box">

<div class="d-flex justify-content-between mb-4">

<h5 class="fw-bold">
    <i class="bi bi-list-ul"></i>
    Daftar Menu
</h5>

<span class="badge text-bg-success">
    <?= count($menus) ?> Menu
</span>

</div>

<div class="table-responsive">

<table class="table table-hover align-middle">

<thead class="table-light">
<tr>
    <th>No</th>
    <th>Foto</th>
    <th>Nama Makanan</th>
    <th>Kategori</th>
    <th>Harga</th>
    <th>Aksi</th>
</tr>
</thead>

<tbody>

<?php if (empty($menus)): ?>

<tr>
    <td colspan="6" class="text-center py-5">

        <i class="bi bi-egg-fried fs-1"
        style="color:#087f78"></i>

        <p class="mt-2 text-secondary">
            Belum ada menu makanan.
        </p>

        <a href="add_menu.php" class="btn btn-alfa">
            Tambahkan Menu Pertama
        </a>

    </td>
</tr>

<?php else: ?>

<?php $no = 1; ?>

<?php foreach ($menus as $item): ?>

<tr>

<td><?= $no++ ?></td>

<td>

<?php
$imageName = basename($item['image'] ?? '');
$imagePath = dirname(__DIR__) . '/uploads/' . $imageName;
?>

<?php if (
    $imageName !== '' &&
    is_file($imagePath)
): ?>

<img
src="../uploads/<?= htmlspecialchars($imageName) ?>"
class="food-image"
alt="Foto makanan">

<?php else: ?>

<div class="food-image d-flex align-items-center justify-content-center"
style="background:#e8f7f2;color:#087f78">

<i class="bi bi-egg-fried fs-2"></i>

</div>

<?php endif; ?>

</td>

<td>
    <strong><?= htmlspecialchars($item['name']) ?></strong>
    <br>
    <small class="text-secondary">
        <?= htmlspecialchars($item['description'] ?? '') ?>
    </small>
</td>

<td>
    <span class="badge text-bg-light">
        <?= htmlspecialchars($item['category'] ?? '-') ?>
    </span>
</td>

<td class="price">
    Rp <?= number_format($item['price'],0,',','.') ?>
</td>

<td>

<div class="d-flex gap-2">

<a href="edit_menu.php?id=<?= (int)$item['id'] ?>"
class="btn btn-sm btn-warning">

<i class="bi bi-pencil-square"></i>
</a>

<form method="POST"
action="delete_menu.php"
onsubmit="return confirm('Yakin ingin menghapus menu ini?')">

<input type="hidden" name="id"
value="<?= (int)$item['id'] ?>">

<button type="submit"
class="btn btn-sm btn-danger">

<i class="bi bi-trash"></i>

</button>

</form>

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

</body>
</html>
