<?php
require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/includes/auth.php';
siprima_session_start();
if (sudah_login()) redirect_by_role();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email']    ?? '');
    $password = trim($_POST['password'] ?? '');
    if (!$email || !$password) {
        $error = 'Email dan password wajib diisi.';
    } else {
        $db   = getDB();
        $stmt = $db->prepare('SELECT id, nama, email, password, role FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['nama']    = $user['nama'];
            $_SESSION['email']   = $user['email'];
            $_SESSION['role']    = $user['role'];
            redirect_by_role();
        } else {
            $error = 'Email atau password salah.';
        }
    }
}
$page_title = 'Masuk';
require_once __DIR__ . '/includes/header.php';
$base = defined('BASE_URL') ? BASE_URL : '';
?>
<div style="max-width:420px;margin:3rem auto;">
    <div class="card">
        <div class="card-header" style="justify-content:center;flex-direction:column;text-align:center;gap:.25rem;">
            <h2 style="font-size:1.3rem;">Masuk ke SIPRIMA</h2>
            <p class="text-muted" style="font-size:.85rem;font-weight:400;">Sistem Prioritas Bantuan UMKM Kemang</p>
        </div>
        <div class="card-body">
            <?php if ($error): ?>
            <div class="alert alert-danger" data-auto-dismiss><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            <form method="POST" action="<?= $base ?>/login.php" novalidate>
                <div class="form-group">
                    <label class="form-label" for="email">Email <span class="req">*</span></label>
                    <input type="email" id="email" name="email" class="form-control"
                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                           placeholder="contoh@email.com" required autocomplete="email">
                </div>
                <div class="form-group">
                    <label class="form-label" for="password">Password <span class="req">*</span></label>
                    <input type="password" id="password" name="password" class="form-control"
                           placeholder="" required autocomplete="current-password">
                </div>
                <button type="submit" class="btn btn-primary w-100" style="margin-top:.5rem;">Masuk</button>
            </form>
            <p class="text-center mt-2" style="font-size:.85rem;color:var(--clr-ink-muted);">
                Belum terdaftar? <a href="<?= $base ?>/daftar_umkm.php">Daftar di sini</a>
            </p>
        </div>
    </div>
    <div class="card mt-2" style="font-size:.8rem;">
        <div class="card-body" style="padding:1rem;">
            <strong>Kredensial demo (password: <code>password</code>):</strong>
            <table style="width:100%;margin-top:.5rem;border-collapse:collapse;">
                <tr><td style="padding:.2rem .4rem;"><code>admin@siprima.id</code></td><td><span class="badge badge-approved">Admin</span></td></tr>
                <tr><td style="padding:.2rem .4rem;"><code>pemkab@siprima.id</code></td><td><span class="badge badge-mikro">Pemerintah</span></td></tr>
                <tr><td style="padding:.2rem .4rem;"><code>pelaku@siprima.id</code></td><td><span class="badge badge-pending">Pelaku</span></td></tr>
            </table>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
