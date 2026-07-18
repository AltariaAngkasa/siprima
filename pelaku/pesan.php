<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
siprima_session_start();
wajib_role('pelaku');
$db   = getDB();
$base = defined('BASE_URL') ? BASE_URL : '';
$user = user_info();

// Ambil admin pertama sebagai lawan chat
$admin = $db->query("SELECT id, nama FROM users WHERE role='admin' LIMIT 1")->fetch();
if (!$admin) {
    $_SESSION['flash_error'] = 'Admin belum tersedia.';
    header('Location: ' . base_url('pelaku/dashboard.php'));
    exit;
}

// Kirim pesan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty(trim($_POST['isi'] ?? ''))) {
    $isi = trim($_POST['isi']);
    if (strlen($isi) > 2000) $isi = substr($isi, 0, 2000);
    $db->prepare('INSERT INTO pesan (dari_user_id, ke_user_id, isi) VALUES (?,?,?)')
       ->execute([$user['id'], $admin['id'], $isi]);
    header('Location: ' . base_url('pelaku/pesan.php'));
    exit;
}

// Tandai pesan dari admin ke pelaku ini sebagai sudah dibaca
$db->prepare('UPDATE pesan SET is_read=1 WHERE dari_user_id=? AND ke_user_id=? AND is_read=0')
   ->execute([$admin['id'], $user['id']]);

// Ambil riwayat chat
$msgs = $db->prepare(
    'SELECT p.*, u.nama AS nama_pengirim, u.role AS role_pengirim
     FROM pesan p JOIN users u ON u.id=p.dari_user_id
     WHERE (p.dari_user_id=? AND p.ke_user_id=?) OR (p.dari_user_id=? AND p.ke_user_id=?)
     ORDER BY p.created_at ASC'
);
$msgs->execute([$user['id'], $admin['id'], $admin['id'], $user['id']]);
$messages = $msgs->fetchAll();

$page_title = 'Pesan';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="page-header">
    <h1>Pesan</h1>
    <p>Komunikasi langsung dengan admin SIPRIMA.</p>
</div>
<div class="chat-wrap">
    <div class="chat-header">
        <div class="chat-avatar">A</div>
        <div>
            <div class="chat-header-name"><?= htmlspecialchars($admin['nama']) ?></div>
            <div class="chat-header-role">Administrator SIPRIMA</div>
        </div>
    </div>
    <div class="chat-body" id="chatBody">
        <?php if (empty($messages)): ?>
        <div class="chat-empty">Belum ada pesan. Mulai percakapan dengan admin di sini.</div>
        <?php endif; ?>
        <?php foreach ($messages as $m):
            $mine = (int)$m['dari_user_id'] === (int)$user['id'];
        ?>
        <div class="chat-msg <?= $mine ? 'chat-msg--out' : 'chat-msg--in' ?>">
            <div class="chat-bubble"><?= nl2br(htmlspecialchars($m['isi'])) ?></div>
            <div class="chat-time"><?= date('d M Y, H:i', strtotime($m['created_at'])) ?></div>
        </div>
        <?php endforeach; ?>
    </div>
    <form class="chat-form" method="POST" action="<?= $base ?>/pelaku/pesan.php">
        <textarea name="isi" class="chat-input" placeholder="Ketik pesan... (Ctrl+Enter untuk kirim)" rows="2" required maxlength="2000"></textarea>
        <button type="submit" class="btn btn-primary chat-send">Kirim</button>
    </form>
</div>
<script>
const cb = document.getElementById('chatBody');
if (cb) cb.scrollTop = cb.scrollHeight;
document.querySelector('.chat-input')?.addEventListener('keydown', e => {
    if (e.ctrlKey && e.key === 'Enter') e.target.closest('form').submit();
});
</script>
<div style="margin-top:1rem;">
    <a href="<?= $base ?>/pelaku/dashboard.php" class="btn btn-outline">Kembali ke Dashboard</a>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>