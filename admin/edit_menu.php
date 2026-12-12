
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

require_once __DIR__ . '/../classes/Menu.php';

$menuClass = new Menu();
$error = '';
$uploadDir = __DIR__ . '/../uploads/';

// Mengambil ID menu
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    header("Location: menus.php?message=" .
        urlencode("ID menu tidak valid."));
    exit;
}

// Mengambil data menu
$menus = $menuClass->getMenus();
$menu = null;

foreach ($menus as $item) {
    if ((int)$item['id'] === $id) {
        $menu = $item;
        break;
    }
}

if (!$menu) {
    header("Location: menus.php?message=" .
        urlencode("Menu tidak ditemukan."));
    exit;
}

// Membuat token CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Memproses formulir
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $error = "Permintaan tidak valid. Silakan muat ulang halaman.";

    } else {

        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $category = trim($_POST['category'] ?? '');
        $price = $_POST['price'] ?? '';

        $imageName = $menu['image'] ?? '';
        $newImageName = '';

        $allowedCategories = [
            'Makanan',
            'Minuman',
            'Snack',
            'Dessert'
        ];

        // Validasi data
        if ($name === '' || $category === '' || $price === '') {
            $error = "Nama, kategori, dan harga wajib diisi.";

        } elseif (!in_array($category, $allowedCategories, true)) {
            $error = "Kategori tidak valid.";

        } elseif (!is_numeric($price) || (float)$price <= 0) {
            $error = "Harga harus berupa angka lebih dari nol.";

        } elseif (strlen($name) > 150) {
            $error = "Nama makanan terlalu panjang.";

        } else {

            // Memeriksa upload foto
            if (
                isset($_FILES['image']) &&
                $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE
            ) {

                if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
                    $error = "Gagal mengunggah foto.";

                } elseif ($_FILES['image']['size'] > 2 * 1024 * 1024) {
                    $error = "Ukuran foto maksimal 2 MB.";

                } else {

                    $allowedTypes = [
                        'image/jpeg' => 'jpg',
                        'image/png' => 'png',
                        'image/webp' => 'webp'
                    ];

                    $fileInfo = finfo_open(FILEINFO_MIME_TYPE);

                    $mimeType = finfo_file(
                        $fileInfo,
                        $_FILES['image']['tmp_name']
                    );

                    finfo_close($fileInfo);

                    if (!isset($allowedTypes[$mimeType])) {
                        $error = "Format foto harus JPG, PNG, atau WEBP.";

                    } else {

                        if (!is_dir($uploadDir)) {
                            mkdir($uploadDir, 0775, true);
                        }

                        $newImageName = bin2hex(random_bytes(16))
                            . '.' . $allowedTypes[$mimeType];

                        if (!move_uploaded_file(
                            $_FILES['image']['tmp_name'],
                            $uploadDir . $newImageName
                        )) {
                            $error = "Foto gagal disimpan.";
                            $newImageName = '';

                        } else {
                            $imageName = $newImageName;
                        }
                    }
                }
            }

            // Menyimpan perubahan ke database
            if ($error === '') {

                try {

                    $result = $menuClass->updateMenu(
                        $id,
                        $name,
                        $description,
                        (float)$price,
                        $imageName,
                        $category
                    );

                    if ($result) {

                        // Menghapus foto lama setelah update berhasil
                        if (
                            $newImageName !== '' &&
                            !empty($menu['image'])
                        ) {
                            $oldImage = basename($menu['image']);
                            $oldImagePath = $uploadDir . $oldImage;

                            if (
                                is_file($oldImagePath) &&
                                realpath($oldImagePath) !== realpath($uploadDir . $newImageName)
                            ) {
                                unlink($oldImagePath);
                            }
                        }

                        header("Location: menus.php?message=" .
                            urlencode("Menu berhasil diperbarui!"));
                        exit;

                    } else {
                        $error = "Gagal memperbarui menu.";
                    }

                } catch (Throwable $e) {
                    error_log($e->getMessage());
                    $error = "Terjadi kesalahan saat memperbarui menu.";
                }

                // Menghapus foto baru jika update gagal
                if ($error !== '' && $newImageName !== '') {
                    $newImagePath = $uploadDir . $newImageName;

                    if (is_file($newImagePath)) {
                        unlink($newImagePath);
                    }
                }
            }
        }

        // Mempertahankan input ketika terjadi kesalahan
        $menu['name'] = $name;
        $menu['description'] = $description;
        $menu['category'] = $category;
        $menu['price'] = $price;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Edit Menu - ALFA FOOD</title>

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

.form-box {
    background: white;
    padding: 30px;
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

.form-label {
    font-weight: 600;
    color: #344b47;
}

.form-control,
.form-select {
    padding: 11px;
    border-radius: 9px;
}

.food-image {
    width: 130px;
    height: 130px;
    object-fit: cover;
    border-radius: 12px;
    border: 2px solid #e5eeeb;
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

<div class="mb-4">

<h2 class="fw-bold" style="color:#075c57">
<i class="bi bi-pencil-square"></i>
Edit Menu Makanan
</h2>

<p class="text-secondary">
Ubah informasi menu makanan ALFA FOOD.
</p>

</div>

<div class="form-box">

<?php if ($error): ?>

<div class="alert alert-danger">
<?= htmlspecialchars($error) ?>
</div>

<?php endif; ?>

<form method="POST" enctype="multipart/form-data">

<input
type="hidden"
name="csrf_token"
value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

<div class="mb-3">

<label class="form-label">Nama Makanan *</label>

<input
type="text"
name="name"
class="form-control"
value="<?= htmlspecialchars($menu['name']) ?>"
required
maxlength="150">

</div>

<div class="mb-3">

<label class="form-label">Deskripsi Makanan</label>

<textarea
name="description"
class="form-control"
rows="3"><?= htmlspecialchars($menu['description'] ?? '') ?></textarea>

</div>

<div class="mb-3">

<label class="form-label">Kategori *</label>

<select name="category" class="form-select" required>

<option value="">-- Pilih Kategori --</option>

<?php
$categories = ['Makanan', 'Minuman', 'Snack', 'Dessert'];

foreach ($categories as $cat):
?>

<option
value="<?= htmlspecialchars($cat) ?>"
<?= $menu['category'] === $cat ? 'selected' : '' ?>>

<?= htmlspecialchars($cat) ?>

</option>

<?php endforeach; ?>

</select>

</div>

<div class="mb-3">

<label class="form-label">Harga (Rp) *</label>

<input
type="number"
name="price"
class="form-control"
min="1"
step="1"
value="<?= htmlspecialchars((string)$menu['price']) ?>"
required>

</div>

<div class="mb-3">

<label class="form-label">Foto Saat Ini</label>

<br>

<?php
$imageName = basename($menu['image'] ?? '');
$imagePath = $uploadDir . $imageName;
?>

<?php if ($imageName !== '' && is_file($imagePath)): ?>

<img
src="../uploads/<?= htmlspecialchars(rawurlencode($imageName)) ?>"
class="food-image"
alt="Foto makanan">

<?php else: ?>

<div class="food-image d-flex align-items-center justify-content-center"
style="background:#e8f7f2;color:#087f78">

<i class="bi bi-egg-fried fs-1"></i>

</div>

<?php endif; ?>

</div>

<div class="mb-4">

<label class="form-label">Ganti Foto Makanan</label>

<input
type="file"
name="image"
class="form-control"
accept=".jpg,.jpeg,.png,.webp">

<small class="text-secondary">
Format JPG, PNG, WEBP. Maksimal 2 MB.
Kosongkan jika tidak ingin mengganti foto.
</small>

</div>

<div class="d-flex flex-wrap gap-2">

<button type="submit" class="btn btn-alfa px-4 py-2">

<i class="bi bi-save"></i>
Simpan Perubahan

</button>

<a href="menus.php" class="btn btn-secondary px-4 py-2">

<i class="bi bi-arrow-left"></i>
Kembali

</a>

</div>

</form>

</div>
</div>
</div>
</div>

</body>
</html>
