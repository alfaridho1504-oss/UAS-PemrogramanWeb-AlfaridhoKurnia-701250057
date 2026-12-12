
<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: login.php");
    exit;
}

require_once 'config/Database.php';

$database = new Database();
$db = $database->connect();

$error = "";
$success = false;
$orderId = null;

// Memastikan keranjang tidak kosong
if (empty($_SESSION['cart'])) {
    header("Location: menu.php");
    exit;
}

$cart = $_SESSION['cart'];
$items = [];
$total = 0;

// Mengambil harga terbaru dari database
foreach ($cart as $id => $quantity) {

    $stmt = $db->prepare(
        "SELECT * FROM menus WHERE id = ?"
    );

    $stmt->execute([(int)$id]);
    $item = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$item || $quantity < 1 || $quantity > 50) {
        $error = "Ada makanan yang sudah tidak tersedia. Periksa keranjangmu.";
        break;
    }

    $item['quantity'] = (int)$quantity;
    $item['subtotal'] = $item['price'] * $quantity;

    $items[] = $item;
    $total += $item['subtotal'];
}

// Memproses checkout
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$error) {

    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $note = trim($_POST['note'] ?? '');
    $payment = $_POST['payment'] ?? '';

    $allowedPayments = ['COD', 'QRIS', 'Transfer Bank'];

    if ($name === '' || $phone === '' || $address === '') {
        $error = "Nama, nomor HP, dan alamat wajib diisi!";
    } elseif (!preg_match('/^[0-9+\-\s]{8,20}$/', $phone)) {
        $error = "Nomor HP tidak valid!";
    } elseif (!in_array($payment, $allowedPayments, true)) {
        $error = "Silakan pilih metode pembayaran yang tersedia.";
    } elseif (empty($items)) {
        $error = "Keranjang belanja kosong!";
    } else {

        try {

            $db->beginTransaction();

            // Menyimpan data pesanan
            $stmt = $db->prepare(
                "INSERT INTO orders
                (user_id, customer_name, address, phone,
                note, payment_method, total, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'Menunggu')"
            );

            $stmt->execute([
                $_SESSION['user_id'],
                $name,
                $address,
                $phone,
                $note,
                $payment,
                $total
            ]);

            $orderId = $db->lastInsertId();

            // Menyimpan rincian makanan
            $detail = $db->prepare(
                "INSERT INTO order_details
                (order_id, menu_id, quantity, price)
                VALUES (?, ?, ?, ?)"
            );

            foreach ($items as $item) {

                $detail->execute([
                    $orderId,
                    $item['id'],
                    $item['quantity'],
                    $item['price']
                ]);
            }

            // Memperbarui nomor HP pelanggan
            $updateUser = $db->prepare(
                "UPDATE users SET phone = ? WHERE id = ?"
            );

            $updateUser->execute([
                $phone,
                $_SESSION['user_id']
            ]);

            $db->commit();

            // Mengosongkan keranjang setelah pesanan berhasil
            $_SESSION['cart'] = [];

            $success = true;

        } catch (Exception $e) {

            if ($db->inTransaction()) {
                $db->rollBack();
            }

            $error = "Pesanan gagal disimpan. Silakan coba kembali.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Checkout - ALFA</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

<style>
body {
    background: #f5faf8;
    font-family: Arial, sans-serif;
}
.checkout-box {
    background: white;
    padding: 28px;
    border-radius: 20px;
    box-shadow: 0 5px 20px rgba(0,0,0,.04);
}
.brand {
    color: #087f78;
    font-size: 30px;
    font-weight: 800;
}
.btn-alfa {
    background: #087f78;
    color: white;
    border-radius: 10px;
    font-weight: bold;
    padding: 13px;
}
.btn-alfa:hover {
    background: #075c57;
    color: white;
}
.form-control, .form-select {
    padding: 12px;
    border-radius: 10px;
}
.price {
    color: #087f78;
    font-weight: 800;
}
.success-icon {
    font-size: 75px;
    color: #087f78;
}
</style>
</head>

<body>

<div class="container py-5">

<div class="text-center mb-4">
    <div class="brand">
        <i class="bi bi-egg-fried"></i> ALFA
    </div>
    <h3 class="fw-bold">Checkout Pesanan</h3>
    <p class="text-secondary">
        Lengkapi data pengiriman dan pembayaranmu.
    </p>
</div>

<?php if ($success): ?>

<div class="checkout-box text-center mx-auto"
style="max-width:550px">

    <div class="success-icon">
        <i class="bi bi-check-circle-fill"></i>
    </div>

    <h2 class="fw-bold mt-3" style="color:#075c57">
        Terima Kasih!
    </h2>

    <p class="text-secondary">
        Pesanan kamu berhasil diterima oleh ALFA.
        Silakan tunggu, pesanan sedang menunggu untuk diproses.
    </p>

    <div class="alert alert-success">
        Nomor Pesanan: <strong>#<?= (int)$orderId ?></strong>
        <br>
        Status: <strong>Menunggu</strong>
    </div>

    <a href="customer/history.php" class="btn btn-alfa w-100 mb-2">
    <i class="bi bi-receipt"></i>
    Lihat Pesanan Saya
    </a>

    <a href="menu.php" class="btn btn-outline-success w-100">
        Kembali ke Menu
    </a>

</div>

<?php else: ?>

<?php if ($error): ?>
    <div class="alert alert-danger">
        <?= htmlspecialchars($error) ?>
    </div>
<?php endif; ?>

<div class="row justify-content-center g-4">

<div class="col-lg-7">

<div class="checkout-box">

<h5 class="fw-bold mb-4">
    <i class="bi bi-person-lines-fill"></i>
    Data Pemesan
</h5>

<form method="POST">

<div class="mb-3">
    <label class="form-label fw-semibold">Nama Lengkap *</label>
    <input type="text" name="name" class="form-control"
    value="<?= htmlspecialchars($_POST['name'] ?? $_SESSION['name']) ?>"
    placeholder="Masukkan nama lengkap" required maxlength="100">
</div>

<div class="mb-3">
    <label class="form-label fw-semibold">Nomor Handphone *</label>
    <input type="tel" name="phone" class="form-control"
    value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>"
    placeholder="Contoh: 081234567890" required maxlength="20">
</div>

<div class="mb-3">
    <label class="form-label fw-semibold">Alamat Lengkap *</label>
    <textarea name="address" class="form-control"
    rows="3" placeholder="Masukkan alamat pengiriman"
    required><?= htmlspecialchars($_POST['address'] ?? '') ?></textarea>
</div>

<div class="mb-4">
    <label class="form-label fw-semibold">
        Catatan Tambahan (Opsional)
    </label>

    <textarea name="note" class="form-control"
    rows="2" placeholder="Contoh: Jangan terlalu pedas..."><?= htmlspecialchars($_POST['note'] ?? '') ?></textarea>
</div>

<hr>

<h5 class="fw-bold mb-3">
    <i class="bi bi-credit-card"></i>
    Metode Pembayaran
</h5>

<div class="mb-3">

<div class="form-check border rounded-3 p-3 mb-2">
    <input class="form-check-input ms-0 me-2"
    type="radio" name="payment" value="COD"
    id="cod" required
    <?= ($_POST['payment'] ?? '') === 'COD' ? 'checked' : '' ?>>

    <label class="form-check-label" for="cod">
        <i class="bi bi-cash-coin"></i>
        <strong>COD</strong>
        <br>
        <small class="text-secondary">
            Bayar langsung ketika pesanan diterima.
        </small>
    </label>
</div>

<div class="form-check border rounded-3 p-3 mb-2">
    <input class="form-check-input ms-0 me-2"
    type="radio" name="payment" value="QRIS"
    id="qris" required
    <?= ($_POST['payment'] ?? '') === 'QRIS' ? 'checked' : '' ?>>

    <label class="form-check-label" for="qris">
        <i class="bi bi-qr-code"></i>
        <strong>QRIS</strong>
        <br>
        <small class="text-secondary">
            Pembayaran melalui kode QRIS.
        </small>
    </label>
</div>

<div class="form-check border rounded-3 p-3">
    <input class="form-check-input ms-0 me-2"
    type="radio" name="payment" value="Transfer Bank"
    id="bank" required
    <?= ($_POST['payment'] ?? '') === 'Transfer Bank' ? 'checked' : '' ?>>

    <label class="form-check-label" for="bank">
        <i class="bi bi-bank"></i>
        <strong>Transfer Bank</strong>
        <br>
        <small class="text-secondary">
            Transfer melalui rekening bank.
        </small>
    </label>
</div>

</div>

<div class="alert alert-info small">
    QRIS dan transfer bank pada versi tugas ini
    masih berupa pilihan metode pembayaran.
    Integrasi pembayaran otomatis akan membutuhkan
    layanan pembayaran tambahan.
</div>

<button type="submit" class="btn btn-alfa w-100 mt-2">
    <i class="bi bi-check-circle"></i>
    Buat Pesanan Sekarang
</button>

</form>

</div>
</div>

<div class="col-lg-4">

<div class="checkout-box">

<h5 class="fw-bold mb-4">Ringkasan Pesanan</h5>

<?php foreach ($items as $item): ?>

<div class="d-flex justify-content-between gap-2 mb-3">
    <div>
        <strong><?= htmlspecialchars($item['name']) ?></strong>
        <br>
        <small class="text-secondary">
            <?= $item['quantity'] ?> x
            Rp <?= number_format($item['price'],0,',','.') ?>
        </small>
    </div>

    <strong>
        Rp <?= number_format($item['subtotal'],0,',','.') ?>
    </strong>
</div>

<?php endforeach; ?>

<hr>

<div class="d-flex justify-content-between">
    <strong>Total Pembayaran</strong>
    <strong class="price">
        Rp <?= number_format($total,0,',','.') ?>
    </strong>
</div>

</div>

</div>
</div>

<?php endif; ?>

<div class="text-center mt-4">
    <a href="cart.php" class="text-decoration-none"
    style="color:#087f78">
        <i class="bi bi-arrow-left"></i>
        Kembali ke Keranjang
    </a>
</div>

</div>

</body>
</html>
