<?php
if (!isset($page_title)) $page_title = 'SIPRIMA';
$user = function_exists('user_info') ? user_info() : ['nama'=>'Tamu','role'=>''];
$role = $user['role'];
$base = defined('BASE_URL') ? BASE_URL : '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?> - SIPRIMA</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= $base ?>/assets/style.css?v=<?= filemtime(__DIR__.'/../assets/style.css') ?>">
</head>
<body>
<header class="navbar" role="banner">
    <div class="navbar-inner">
        <a href="<?= $base ?>/index.php" class="navbar-brand" aria-label="SIPRIMA Beranda">
            <span class="brand-text">SIPRIMA</span>
            <span class="brand-sub">Kemang</span>
        </a>
        <button class="nav-toggle" id="navToggle" aria-label="Buka menu" aria-expanded="false" aria-controls="navMenu">
            <span></span><span></span><span></span>
        </button>
        <nav class="nav-menu" id="navMenu" role="navigation" aria-label="Menu utama">
            <ul class="nav-list">
                <li><a href="<?= $base ?>/index.php" class="nav-link">Beranda</a></li>
                <?php if ($role === 'admin'): ?>
                <li><a href="<?= $base ?>/admin/dashboard.php" class="nav-link">Dashboard</a></li>
                <li><a href="<?= $base ?>/admin/verifikasi.php" class="nav-link">Verifikasi</a></li>
                <li><a href="<?= $base ?>/admin/data_umkm.php" class="nav-link">Data UMKM</a></li>
                <li><a href="<?= $base ?>/admin/proses_analisis.php" class="nav-link">Analisis</a></li>
                <li><a href="<?= $base ?>/admin/bantuan.php" class="nav-link">Bantuan</a></li>
                <li><a href="<?= $base ?>/admin/import_umkm.php" class="nav-link">Import</a></li>
                <li>
                    <?php
                    $unread_admin = 0;
                    if (function_exists('getDB')) {
                        try {
                            $uid = $_SESSION['user_id'] ?? 0;
                            $unread_admin = (int)(getDB()->prepare('SELECT COUNT(*) FROM pesan WHERE ke_user_id=? AND is_read=0')->execute([$uid]) ? getDB()->query("SELECT COUNT(*) FROM pesan WHERE ke_user_id=$uid AND is_read=0")->fetchColumn() : 0);
                        } catch (Exception $e) { $unread_admin = 0; }
                    }
                    ?>
                    <a href="<?= $base ?>/admin/pesan.php" class="nav-link">
                        Pesan<?= $unread_admin > 0 ? ' <span style="background:#e74c3c;color:#fff;border-radius:10px;padding:.05rem .4rem;font-size:.7rem;">'.$unread_admin.'</span>' : '' ?>
                    </a>
                </li>
                <?php elseif ($role === 'pemerintah'): ?>
                <li><a href="<?= $base ?>/pemerintah/laporan.php" class="nav-link">Laporan</a></li>
                <li><a href="<?= $base ?>/pemerintah/data_umkm.php" class="nav-link">Data UMKM</a></li>
                <li><a href="<?= $base ?>/pemerintah/peta.php" class="nav-link">Peta</a></li>
                <li><a href="<?= $base ?>/pemerintah/segmentasi.php" class="nav-link">Segmentasi</a></li>
                <?php elseif ($role === 'pelaku'): ?>
                <li><a href="<?= $base ?>/pelaku/dashboard.php" class="nav-link">Dashboard</a></li>
                <li><a href="<?= $base ?>/pelaku/update_umkm.php" class="nav-link">Data Usaha</a></li>
                <li><a href="<?= $base ?>/pelaku/bantuan.php" class="nav-link">Bantuan</a></li>
                <li>
                    <?php
                    $unread_pelaku = 0;
                    if (function_exists('getDB')) {
                        try {
                            $uid = $_SESSION['user_id'] ?? 0;
                            $unread_pelaku = (int)(getDB()->query("SELECT COUNT(*) FROM pesan WHERE ke_user_id=$uid AND is_read=0")->fetchColumn());
                        } catch (Exception $e) { $unread_pelaku = 0; }
                    }
                    ?>
                    <a href="<?= $base ?>/pelaku/pesan.php" class="nav-link">
                        Pesan<?= $unread_pelaku > 0 ? ' <span style="background:#e74c3c;color:#fff;border-radius:10px;padding:.05rem .4rem;font-size:.7rem;">'.$unread_pelaku.'</span>' : '' ?>
                    </a>
                </li>
                <?php else: ?>
                <li><a href="<?= $base ?>/daftar_umkm.php" class="nav-link">Daftar UMKM</a></li>
                <?php endif; ?>
            </ul>
            <div class="nav-user">
                <?php if ($role): ?>
                    <span class="user-badge user-badge--<?= htmlspecialchars($role) ?>">
                        <?= htmlspecialchars($user['nama']) ?>
                        <em>(<?= htmlspecialchars(ucfirst($role)) ?>)</em>
                    </span>
                    <a href="<?= $base ?>/logout.php" class="btn btn-outline-white btn-sm">Keluar</a>
                <?php else: ?>
                    <a href="<?= $base ?>/login.php" class="btn btn-accent btn-sm">Masuk</a>
                <?php endif; ?>
            </div>
        </nav>
    </div>
</header>
<main class="main-content" id="mainContent">
