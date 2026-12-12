
<?php
session_start();

// Periksa hak akses admin
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'admin'
) {
    header("Location: ../login.php");
    exit;
}

// Pastikan menggunakan metode POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: menus.php");
    exit;
}

// Periksa ID menu
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    header("Location: menus.php?message="
        . urlencode("ID menu tidak valid."));
    exit;
}

require_once __DIR__ . '/../classes/Menu.php';

try {
    $menuClass = new Menu();

    // Cari data menu berdasarkan ID
    $menus = $menuClass->getMenus();

    $selectedMenu = null;

    foreach ($menus as $menu) {
        if ((int)$menu['id'] === $id) {
            $selectedMenu = $menu;
            break;
        }
    }

    // Jika menu tidak ditemukan
    if (!$selectedMenu) {
        header("Location: menus.php?message="
            . urlencode("Menu tidak ditemukan."));
        exit;
    }

    // Ambil nama foto
    $imageName = basename($selectedMenu['image'] ?? '');

    // Hapus data menu dari database
    $result = $menuClass->deleteMenu($id);

    if ($result) {

        // Hapus foto jika tersedia
        if ($imageName !== '') {

            $uploadDir = realpath(__DIR__ . '/../uploads');

            if ($uploadDir !== false) {

                $imagePath = $uploadDir . DIRECTORY_SEPARATOR . $imageName;

                // Pastikan file berada di folder uploads
                if (
                    is_file($imagePath) &&
                    realpath($imagePath) !== false &&
                    dirname(realpath($imagePath)) === $uploadDir
                ) {
                    unlink($imagePath);
                }
            }
        }

        header("Location: menus.php?message="
            . urlencode("Menu berhasil dihapus!"));

        exit;

    } else {

        header("Location: menus.php?message="
            . urlencode("Menu gagal dihapus dari database."));

        exit;
    }

} catch (Throwable $e) {

    error_log($e->getMessage());

    header("Location: menus.php?message="
        . urlencode("Terjadi kesalahan saat menghapus menu."));

    exit;
}
