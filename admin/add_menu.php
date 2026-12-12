
<?php
session_start();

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

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $error = "Permintaan tidak valid.";
    } else {

        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $category = trim($_POST['category'] ?? '');
        $price = $_POST['price'] ?? '';

        $imageName = '';
        $uploadDir = __DIR__ . '/../uploads/';

        $categories = ['Makanan', 'Minuman', 'Snack', 'Dessert'];

        if ($name === '' || $category === '' || $price === '') {
            $error = "Nama, kategori, dan harga wajib diisi.";

        } elseif (!in_array($category, $categories, true)) {
            $error = "Kategori tidak valid.";

        } elseif (!is_numeric($price) || $price <= 0) {
            $error = "Harga harus lebih dari nol.";

        } elseif (strlen($name) > 150) {
            $error = "Nama makanan maksimal 150 karakter.";

        } else {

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
                        $error = "Foto harus JPG, PNG, atau WEBP.";

                    } else {

                        if (
                            !is_dir($uploadDir) &&
                            !mkdir($uploadDir, 0775, true) &&
                            !is_dir($uploadDir)
                        ) {
                            $error = "Folder upload gagal dibuat.";
                        } else {

                            $imageName = bin2hex(random_bytes(16))
                                . '.' . $allowedTypes[$mimeType];

                            if (!move_uploaded_file(
                                $_FILES['image']['tmp_name'],
                                $uploadDir . $imageName
                            )) {
                                $error = "Foto gagal disimpan.";
                                $imageName = '';
                            }
                        }
                    }
                }
            }

            if ($error === '') {

                try {

                    $result = $menuClass->addMenu(
                        $name,
                        $description,
                        (float)$price,
                        $imageName,
                        $category
                    );

                    if ($result) {
                        header("Location: menus.php?message=" .
                            urlencode("Menu berhasil ditambahkan!"));
                        exit;
                    }

                    $error = "Menu gagal disimpan.";

                } catch (Throwable $e) {

                    error_log($e->getMessage());
                    $error = "Terjadi kesalahan saat menyimpan menu.";
                }

                if ($error !== '' && $imageName !== '') {
                    $path = $uploadDir . $imageName;

                    if (is_file($path)) {
                        unlink($path);
                    }
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Tambah Menu - ALFA FOOD</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

<style>
:root {
    --tosca:#087f78;
    --dark:#075c57;
}

body {
    background:#f4f8f6;
    font-family:Arial,sans-serif;
}

.sidebar {
    background:var(--dark);
    min-height:100vh;
    padding:25px 18px;
}

.sidebar h3 {
    color:white;
    font-weight:800;
    margin-bottom:35px;
}

.sidebar a {
    display:block;
    color:#d8efea;
    padding:13px;
    margin-bottom:8px;
    text-decoration:none;
    border-radius:10px;
}

.sidebar a:hover,
.sidebar a.active {
    background:var(--tosca);
    color:white;
}

.main-content {
    padding:30px;
}

.form-box {
    background:white;
    padding:30px;
    border-radius:18px;
    box-shadow:0 4px 15px rgba(0,0,0,.04);
}

.btn-alfa {
    background:var(--tosca);
    color:white;
}

.btn-alfa:hover {
    background:var(--dark);
    color:white;
}

.form-label {
    font-weight:600;
}

.form-control,
.form-select {
    padding:11px;
    border-radius:9px;
}

@media(max-width:767px) {
    .sidebar {min-height:auto;}
    .main-content {padding:18px 12px;}
}
</style>
</head>

<body>
<div class="container-fluid">
<div class="row">

<div class="col-md-3 col-lg-2 sidebar">

<h3><i class="bi bi-egg-fried"></i> ALFA</h3>
<p class="small text-white-50">ADMINISTRATOR</p>

<a href="index.php"><i class="bi bi-speedometer2"></i> Dashboard</a>
<a href="menus.php" class="active"><i class="bi bi-grid"></i> Kelola Menu</a>
<a href="orders.php"><i class="bi bi-receipt"></i> Data Pesanan</a>
<a href="customers.php"><i class="bi bi-people"></i> Data Pelanggan</a>

<hr>

<a href="../index.php"><i class="bi bi-house"></i> Website</a>
<a href="../logout.php"><i class="bi bi-box-arrow-right"></i> Keluar</a>

</div>

<div class="col-md-9 col-lg-10 main-content">

<h2 class="fw-bold mb-2" style="color:#075c57">
<i class="bi bi-plus-circle"></i> Tambah Menu Makanan
</h2>

<p class="text-secondary mb-4">
Tambahkan makanan favorit baru ke ALFA FOOD.
</p>

<div class="form-box">

<?php if ($error): ?>
<div class="alert alert-danger">
<?= htmlspecialchars($error) ?>
</div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data">

<input type="hidden" name="csrf_token"
value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

<div class="mb-3">
<label class="form-label">Nama Makanan *</label>
<input type="text" name="name" class="form-control"
maxlength="150" required
value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">
</div>

<div class="mb-3">
<label class="form-label">Deskripsi Makanan</label>
<textarea name="description" class="form-control"
rows="3"><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
</div>

<div class="mb-3">
<label class="form-label">Kategori *</label>
<select name="category" class="form-select" required>
<option value="">-- Pilih Kategori --</option>

<?php foreach (['Makanan','Minuman','Snack','Dessert'] as $cat): ?>
<option value="<?= htmlspecialchars($cat) ?>"
<?= (($_POST['category'] ?? '') === $cat) ? 'selected' : '' ?>>
<?= htmlspecialchars($cat) ?>
</option>
<?php endforeach; ?>

</select>
</div>

<div class="mb-3">
<label class="form-label">Harga (Rp) *</label>
<input type="number" name="price" class="form-control"
min="1" step="1" required
value="<?= htmlspecialchars($_POST['price'] ?? '') ?>">
</div>

<div class="mb-4">
<label class="form-label">Foto Makanan</label>
<input type="file" name="image" class="form-control"
accept=".jpg,.jpeg,.png,.webp">
<small class="text-secondary">JPG, PNG, WEBP. Maksimal 2 MB.</small>
</div>

<button type="submit" class="btn btn-alfa px-4 py-2">
<i class="bi bi-save"></i> Simpan Menu
</button>

<a href="menus.php" class="btn btn-secondary px-4 py-2">
Kembali
</a>

</form>
</div>
</div>
</div>
</div>

</body>
</html>
