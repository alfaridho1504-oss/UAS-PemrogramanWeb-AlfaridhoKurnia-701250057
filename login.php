
<?php
session_start();
require_once 'classes/User.php';

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $user = new User();

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $message = "Email dan password wajib diisi!";
    } else {
        $data = $user->login($email, $password);

        if ($data) {
            session_regenerate_id(true);

            $_SESSION['user_id'] = $data['id'];
            $_SESSION['name'] = $data['name'];
            $_SESSION['role'] = $data['role'];

            if ($data['role'] === 'admin') {
                header("Location: admin/index.php");
            } else {
                header("Location: index.php");
            }
            exit;
        } else {
            $message = "Email atau password salah!";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - ALFA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #d9f5ee, #f4fffb);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .login-box {
            background: white;
            padding: 35px;
            border-radius: 22px;
            width: 100%;
            max-width: 420px;
            box-shadow: 0 10px 35px rgba(0,0,0,.08);
        }
        .brand {
            font-size: 38px;
            font-weight: bold;
            color: #087f78;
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

<div class="login-box">
    <div class="text-center mb-4">
        <div class="brand">ALFA</div>
        <h5>Selamat Datang Kembali!</h5>
        <p class="text-secondary">Silakan login untuk memesan makanan.</p>
    </div>

    <?php if (isset($_GET['registered'])): ?>
        <div class="alert alert-success">
            Pendaftaran berhasil! Silakan login.
        </div>
    <?php endif; ?>

    <?php if ($message): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <form method="POST">
        <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control"
                   placeholder="nama@email.com" required>
        </div>

        <div class="mb-4">
            <label class="form-label">Password</label>
            <input type="password" name="password"
                   class="form-control" required>
        </div>

        <button type="submit" class="btn btn-alfa w-100">
            Masuk
        </button>
    </form>

    <p class="text-center mt-4 mb-0">
        Belum punya akun?
        <a href="register.php" style="color:#087f78">Daftar sekarang</a>
    </p>
</div>

</body>
</html>
