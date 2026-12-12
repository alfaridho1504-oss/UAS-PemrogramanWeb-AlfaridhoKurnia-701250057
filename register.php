
<?php
session_start();
require_once 'classes/User.php';

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $user = new User();

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm'] ?? '';

    if ($password !== $confirm) {
        $message = "Konfirmasi password tidak cocok!";
    } else {
        $result = $user->register($name, $email, $password);

        if ($result === true) {
            header("Location: login.php?registered=1");
            exit;
        } else {
            $message = $result;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar - ALFA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #d9f5ee, #f4fffb);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            font-family: Arial, sans-serif;
        }
        .register-box {
            background: white;
            padding: 35px;
            border-radius: 22px;
            width: 100%;
            max-width: 440px;
            box-shadow: 0 10px 35px rgba(0,0,0,.08);
        }
        .brand {
            color: #087f78;
            font-weight: bold;
            font-size: 36px;
        }
        .btn-alfa {
            background: #087f78;
            color: white;
            border-radius: 10px;
            padding: 12px;
        }
        .btn-alfa:hover {
            background: #05645f;
            color: white;
        }
    </style>
</head>
<body>

<div class="register-box">
    <div class="text-center mb-4">
        <div class="brand">ALFA</div>
        <h5>Good Food, Good Mood!</h5>
        <p class="text-secondary">Buat akun dan mulai pesan makanan favoritmu.</p>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <form method="POST">
        <div class="mb-3">
            <label class="form-label">Nama Lengkap</label>
            <input type="text" name="name" class="form-control"
                   placeholder="Masukkan nama" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control"
                   placeholder="nama@email.com" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control"
                   minlength="6" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Konfirmasi Password</label>
            <input type="password" name="confirm" class="form-control"
                   minlength="6" required>
        </div>

        <button type="submit" class="btn btn-alfa w-100">
            Daftar Sekarang
        </button>
    </form>

    <p class="text-center mt-4 mb-0">
        Sudah punya akun?
        <a href="login.php" style="color:#087f78">Login</a>
    </p>
</div>

</body>
</html>
