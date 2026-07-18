<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth.php';
siprima_session_start();
wajib_role('admin');
$db   = getDB();
$base = defined('BASE_URL') ? BASE_URL : '';
$user = user_info();

// Kirim pesan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty(trim($_POST['isi'] ?? ''))) {
    $ke_user_id = (int)($_POST['ke_user_id'] ?? 0);
    $isi        = trim($_POST['isi']);
    if (strlen($isi) > 2000) $isi = substr($isi, 0, 2000);
    if ($ke_user_id > 0) {
        $db->prepare('INSERT INTO pesan (dari_user_id, ke_user_id, isi) VALUES (?,?,?)')
           ->execute([$user['id'], $ke_user_id, $isi]);
    }
    header('Location: ' . base_url('admin/pesan.php?ke=' . $ke_user_id));
    exit;
}

// Pelaku yang dipilih
$ke_id = (int)($_GET['ke'] ?? 0);

// Daftar semua pelaku yang pernah mengirim pesan ATAU punya UMKM
$pelaku_list = $db->query(
    "SELECT DISTINCT u.id, u.nama, u.email,
            (SELECT COUNT(*) FROM pesan p WHERE p.dari_user_id=u.id AND p.ke_user_id={$user['id']} AND p.is_read=0) AS unread,
            (SELECT MAX(p2.created_at) FROM pesan p2 WHERE (p2.dari_user_id=u.id OR p2.ke_user_id=u.id)) AS last_msg,
            um.nama_umkm, um.kelurahan
     FROM users u
     LEFT JOIN umkm um ON um.user_id = u.id
     WHERE u.role = 'pelaku'
     ORDER BY unread DESC, last_msg DESC"
)->fetchAll();

// Tandai pesan dari pelaku terpilih sebagai sudah dibaca
if ($ke_id > 0) {
    $db->prepare('UPDATE pesan SET is_read=1 WHERE dari_user_id=? AND ke_user_id=? AND is_read=0')
       ->execute([$ke_id, $user['id']]);
}

// Ambil riwayat chat dengan pelaku terpilih
$messages = [];
if ($ke_id > 0) {
    $msgs = $db->prepare(
        'SELECT p.*, u.nama AS nama_pengirim, u.role AS role_pengirim
         FROM pesan p JOIN users u ON u.id=p.dari_user_id
         WHERE (p.dari_user_id=? AND p.ke_user_id=?) OR (p.dari_user_id=? AND p.ke_user_id=?)
         ORDER BY p.created_at ASC'
    );
    $msgs->execute([$user['id'], $ke_id, $ke_id, $user['id']]);
    $messages = $msgs->fetchAll();
}

// Total unread
$total_unread = (int)$db->prepare(
    'SELECT COUNT(*) FROM pesan WHERE ke_user_id=? AND is_read=0'
)->execute([$user['id']]) ? $db->query("SELECT COUNT(*) FROM pesan WHERE ke_user_id={$user['id']} AND is_read=0")->fetchColumn() : 0;

$lawan = null;
if ($ke_id > 0) {
    $lawan = $db->prepare('SELECT u.*, um.nama_umkm, um.kelurahan, um.status FROM users u LEFT JOIN umkm um ON um.user_id=u.id WHERE u.id=?')->execute([$ke_id]) ? null : null;
    $ls = $db->prepare('SELECT u.*, um.nama_umkm, um.kelurahan, um.status FROM users u LEFT JOIN umkm um ON um.user_id=u.id WHERE u.id=?');
    $ls->execute([$ke_id]);
    $lawan = $ls->fetch();
}

$page_title = 'Pesan';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <h1>Pesan</h1>
    <p>Chat dengan pelaku UMKM. Total <?= $total_unread ?> pesan belum dibaca.</p>
</div>

<div class="chat-layout">
    <!-- Sidebar: daftar pelaku -->
    <div class="chat-sidebar">
        <div class="chat-sidebar-head">Pelaku UMKM</div>
        <?php if (empty($pelaku_list)): ?>
        <div style="padding:1.5rem;color:var(--clr-ink-muted);font-size:.85rem;">Belum ada pelaku terdaftar.</div>
        <?php endif; ?>
        <?php foreach ($pelaku_list as $p): ?>
        <a href="<?= $base ?>/admin/pesan.php?ke=<?= $p['id'] ?>"
           class="chat-sidebar-item <?= $ke_id===$p['id'] ? 'chat-sidebar-item--aktif' : '' ?>">
            <div class="chat-avatar chat-avatar--sm"><?= strtoupper(substr($p['nama'],0,1)) ?></div>
            <div class="chat-sidebar-info">
                <div class="chat-sidebar-nama">
                    <?= htmlspecialchars($p['nama']) ?>
                    <?php if ($p['unread'] > 0): ?>
                    <span class="chat-unread-badge"><?= $p['unread'] ?></span>
                    <?php endif; ?>
                </div>
                <div class="chat-sidebar-sub"><?= htmlspecialchars($p['nama_umkm'] ?? 'Belum ada UMKM') ?></div>
            </div>
        </a>
        <?php endforeach; ?>
    </div>

    <!-- Area chat -->
    <div class="chat-main">
        <?php if (!$ke_id || !$lawan): ?>
        <div class="chat-placeholder">
            <div style="font-size:3rem;opacity:.3;margin-bottom:1rem;">&#9993;</div>
            <p>Pilih pelaku dari daftar kiri untuk memulai percakapan.</p>
        </div>
        <?php else: ?>

        <div class="chat-wrap" style="border-radius:0;border:none;box-shadow:none;">
            <div class="chat-header">
                <div class="chat-avatar"><?= strtoupper(substr($lawan['nama'],0,1)) ?></div>
                <div>
                    <div class="chat-header-name"><?= htmlspecialchars($lawan['nama']) ?></div>
                    <div class="chat-header-role">
                        <?= htmlspecialchars($lawan['nama_umkm'] ?? 'Belum ada UMKM') ?>
                        <?php if ($lawan['kelurahan']): ?> &mdash; <?= htmlspecialchars($lawan['kelurahan']) ?><?php endif; ?>
                        <?php if ($lawan['status']): ?>
                        <span class="badge badge-<?= $lawan['status'] ?>" style="margin-left:.4rem;"><?= ucfirst($lawan['status']) ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                <div style="margin-left:auto;">
                    <a href="<?= $base ?>/admin/bantuan.php?umkm_id=<?= $lawan['id'] ?? 0 ?>" class="btn btn-outline btn-sm">Lihat Bantuan</a>
                </div>
            </div>
            <div class="chat-body" id="chatBody">
                <?php if (empty($messages)): ?>
                <div class="chat-empty">Belum ada pesan. Mulai percakapan.</div>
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
            <form class="chat-form" method="POST" action="<?= $base ?>/admin/pesan.php">
                <input type="hidden" name="ke_user_id" value="<?= $ke_id ?>">
                <textarea name="isi" class="chat-input" placeholder="Ketik pesan... (Ctrl+Enter untuk kirim)" rows="2" required maxlength="2000"></textarea>
                <button type="submit" class="btn btn-primary chat-send">Kirim</button>
            </form>
        </div>

        <?php endif; ?>
    </div>
</div>

<script>
const cb = document.getElementById('chatBody');
if (cb) cb.scrollTop = cb.scrollHeight;
document.querySelector('.chat-input')?.addEventListener('keydown', e => {
    if (e.ctrlKey && e.key === 'Enter') e.target.closest('form').submit();
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>