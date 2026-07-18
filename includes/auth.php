<?php
// ============================================================
// Helper: render pagination
// ============================================================
function render_pagination(int $page, int $total_pages, array $get_params = [], int $window = 3): string {
    if ($total_pages <= 1) return '';
    $p = $get_params;
    $html = '<div class="pagination">';
    // Tombol prev
    if ($page > 1) {
        $p['page'] = $page - 1;
        $html .= '<a href="?'.http_build_query($p).'" class="pag-btn" aria-label="Sebelumnya">&laquo;</a>';
    } else {
        $html .= '<span class="pag-btn pag-disabled">&laquo;</span>';
    }
    // Halaman pertama
    if ($page > $window + 1) {
        $p['page'] = 1;
        $html .= '<a href="?'.http_build_query($p).'" class="pag-btn">1</a>';
        if ($page > $window + 2) $html .= '<span class="pag-ellipsis">...</span>';
    }
    // Window halaman
    $from = max(1, $page - $window);
    $to   = min($total_pages, $page + $window);
    for ($i = $from; $i <= $to; $i++) {
        $p['page'] = $i;
        if ($i === $page) {
            $html .= '<span class="pag-btn pag-active">'.$i.'</span>';
        } else {
            $html .= '<a href="?'.http_build_query($p).'" class="pag-btn">'.$i.'</a>';
        }
    }
    // Halaman terakhir
    if ($page < $total_pages - $window) {
        if ($page < $total_pages - $window - 1) $html .= '<span class="pag-ellipsis">...</span>';
        $p['page'] = $total_pages;
        $html .= '<a href="?'.http_build_query($p).'" class="pag-btn">'.$total_pages.'</a>';
    }
    // Tombol next
    if ($page < $total_pages) {
        $p['page'] = $page + 1;
        $html .= '<a href="?'.http_build_query($p).'" class="pag-btn" aria-label="Berikutnya">&raquo;</a>';
    } else {
        $html .= '<span class="pag-btn pag-disabled">&raquo;</span>';
    }
    $html .= '<span class="pag-info">Hal '.$page.'/'.$total_pages.'</span>';
    $html .= '</div>';
    return $html;
}
function siprima_session_start(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>false,'httponly'=>true,'samesite'=>'Lax']);
        session_start();
    }
}
function sudah_login(): bool { return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']); }
function get_role(): string  { return $_SESSION['role'] ?? ''; }
function user_info(): array  {
    return ['id'=>$_SESSION['user_id']??null,'nama'=>$_SESSION['nama']??'Tamu','email'=>$_SESSION['email']??'','role'=>$_SESSION['role']??''];
}
function base_url(string $path = ''): string {
    if (defined('BASE_URL')) return BASE_URL . '/' . ltrim($path, '/');
    $root_dir = str_replace('\\', '/', dirname(__DIR__));
    $doc_root = rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? ''), '/');
    $base     = str_replace($doc_root, '', $root_dir);
    return rtrim($base, '/') . '/' . ltrim($path, '/');
}
function wajib_login(): void {
    if (!sudah_login()) { header('Location: ' . base_url('login.php')); exit; }
}
function wajib_role($roles): void {
    wajib_login();
    if (!in_array(get_role(), (array)$roles, true)) redirect_by_role();
}
function redirect_by_role(): void {
    $map = ['admin'=>base_url('admin/dashboard.php'),'pemerintah'=>base_url('pemerintah/laporan.php'),'pelaku'=>base_url('index.php')];
    header('Location: ' . ($map[get_role()] ?? base_url('index.php')));
    exit;
}
