<?php
declare(strict_types=1);
/** Admin shell: layout, form helpers, uploads. */

const A_ICONS = [
    'dash' => 'M3 12l9-9 9 9M5 10v10h5v-6h4v6h5V10',
    'leads' => 'M16 11a4 4 0 10-8 0 4 4 0 008 0zM4 21v-1a6 6 0 016-6h4a6 6 0 016 6v1',
    'posts' => 'M5 4h14v16H5zM8 8h8M8 12h8M8 16h5',
    'media' => 'M3 5h18v14H3zM3 16l5-5 4 4 3-3 6 6M9 9.5a1 1 0 100-2 1 1 0 000 2',
    'hero' => 'M3 4h18v10H3zM7 18h10M9 14v4M15 14v4',
    'services' => 'M12 3l9 5-9 5-9-5 9-5zM3 13l9 5 9-5',
    'people' => 'M9 11a3 3 0 100-6 3 3 0 000 6zM3 20v-1a5 5 0 015-5h2a5 5 0 015 5v1M17 11a3 3 0 100-6M21 20v-1a5 5 0 00-3-4.5',
    'award' => 'M12 14a6 6 0 100-12 6 6 0 000 12zM8.5 13l-1.5 8 5-3 5 3-1.5-8',
    'video' => 'M3 6h13v12H3zM16 10l5-3v10l-5-3',
    'quote' => 'M5 7h5v5H7a2 2 0 002 2v3a5 5 0 01-4-5zM14 7h5v5h-3a2 2 0 002 2v3a5 5 0 01-4-5z',
    'settings' => 'M12 15a3 3 0 100-6 3 3 0 000 6zM19 12l2-1-2-4-2 .5-1.5-1.2L15 4h-4l-.5 2.3L9 7.5 7 7l-2 4 2 1v0l-2 1 2 4 2-.5 1.5 1.2L11 20h4l.5-2.3 1.5-1.2 2 .5 2-4z',
    'user' => 'M12 12a4 4 0 100-8 4 4 0 000 8zM4 21a8 8 0 0116 0',
    'log' => 'M4 5h16M4 10h16M4 15h10M4 20h7',
    'out' => 'M9 4H5v16h4M16 8l4 4-4 4M20 12H9',
    'plus' => 'M12 5v14M5 12h14',
    'search' => 'M11 18a7 7 0 100-14 7 7 0 000 14zM21 21l-5-5',
    'download' => 'M12 4v11M7 11l5 5 5-5M5 20h14',
    'trash' => 'M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13',
    'ext' => 'M14 4h6v6M20 4l-9 9M18 14v6H4V6h6',
    'menu' => 'M4 7h16M4 12h16M4 17h16',
    'check' => 'M5 12l5 5 9-10',
    'mail' => 'M3 6h18v12H3zM3 7l9 7 9-7',
    'phone' => 'M5 4h4l2 5-2.5 1.5a11 11 0 005 5L15 13l5 2v4a2 2 0 01-2 2A15 15 0 013 6a2 2 0 012-2z',
];
function ai(string $n, int $s = 18): string {
    return '<svg class="ai" width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . (A_ICONS[$n] ?? '') . '"/></svg>';
}

function a_nav(): array {
    $n = [['Overview', [['/admin', 'Dashboard', 'dash', null]]]];
    $n[] = ['Sales', [['/admin/leads', 'Leads', 'leads', 'leads']]];
    $n[] = ['Content', [
        ['/admin/posts', 'Articles', 'posts', 'content'], ['/admin/media', 'Media library', 'media', 'content'], ['/admin/hero', 'Hero banners', 'hero', 'content'],
        ['/admin/r/services', 'Services & curriculum', 'services', 'content'], ['/admin/r/service_groups', 'Service groups', 'services', 'content'],
        ['/admin/r/founders', 'Founders', 'people', 'content'], ['/admin/r/experts', 'Experts', 'people', 'content'], ['/admin/r/councils', 'Councils', 'people', 'content'],
        ['/admin/r/awards', 'Awards', 'award', 'content'], ['/admin/r/webinars', 'Webinars', 'video', 'content'], ['/admin/r/testimonials', 'Testimonials', 'quote', 'content'],
        ['/admin/settings', 'Site settings', 'settings', 'content']]];
    $n[] = ['Administration', [['/admin/users', 'Users & roles', 'user', 'admin'], ['/admin/activity', 'Activity log', 'log', 'admin']]];
    return $n;
}

function a_head(string $title, bool $quill = false): string {
    return '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow">'
        . '<title>' . e($title) . ' · EMI Admin</title><link rel="icon" href="/emi-logo-square.png">'
        . '<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>'
        . '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Manrope:wght@600;700;800&display=swap">'
        . ($quill ? '<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.snow.css">' : '')
        . '<link rel="stylesheet" href="/assets/css/admin.css?v=' . ASSET_V . '"></head>';
}

/** Render a full admin page and exit. */
function a_page(string $title, string $body, string $active = '', array $o = []): never {
    $u = me(); $o += ['quill' => false, 'actions' => ''];
    $h = a_head($title, $o['quill']) . '<body><div class="shell"><aside class="side" id="side"><a class="brand" href="/admin"><img src="/emi-logo-square.png" alt="" width="34" height="34"><span><b>EMI</b> Admin<small>Content &amp; leads</small></span></a><nav>';
    foreach (a_nav() as [$grp, $items]) {
        $vis = array_filter($items, fn($i) => $i[3] === null || can($i[3]));
        if (!$vis) continue;
        $h .= '<div class="ng">' . e($grp) . '</div>';
        foreach ($vis as [$href, $lab, $ic]) $h .= '<a href="' . $href . '" class="' . ($active === $href ? 'on' : '') . '">' . ai($ic) . '<span>' . e($lab) . '</span></a>';
    }
    $newLeads = can('leads') ? (int)val("SELECT COUNT(*) FROM leads WHERE status='new'") : 0;
    $h .= '</nav><div class="sfoot"><a href="/" target="_blank" rel="noopener">' . ai('ext', 16) . '<span>View website</span></a></div></aside><div class="main"><header class="top">'
        . '<button class="burger" type="button" aria-label="Menu" onclick="document.getElementById(\'side\').classList.toggle(\'open\')">' . ai('menu') . '</button><h1>' . e($title) . '</h1><div class="grow"></div>' . $o['actions']
        . ($newLeads ? '<a class="pill warn" href="/admin/leads?status=new">' . $newLeads . ' new lead' . ($newLeads > 1 ? 's' : '') . '</a>' : '')
        . '<div class="me"><a href="/admin/account" title="My account"><span class="av">' . e(mb_strtoupper(mb_substr($u['name'] ?? '?', 0, 1))) . '</span><span class="mn">' . e($u['name'] ?? '') . '<small>' . e(str_replace('_', ' ', $u['role'] ?? '')) . '</small></span></a>'
        . '<form method="post" action="/admin/logout">' . csrf_field() . '<button class="ibtn" title="Sign out" aria-label="Sign out">' . ai('out') . '</button></form></div></header><main class="content">';
    if ($f = flash()) $h .= '<div class="alert ' . ($f[1] === 'err' ? 'err' : 'ok') . '" role="status">' . e($f[0]) . '</div>';
    $h .= $body . '</main></div></div>';
    $h .= modal_picker_html() . '<script>window.EMI_CSRF=' . json_encode(csrf()) . ';</script>';
    if ($o['quill']) $h .= '<script src="https://cdn.jsdelivr.net/npm/quill@2.0.2/dist/quill.js"></script>';
    $h .= '<script src="/assets/js/admin.js?v=' . ASSET_V . '"></script></body></html>';
    header('Content-Type: text/html; charset=utf-8'); echo $h; exit;
}
function admin_forbidden(): never {
    a_page('No access', '<div class="empty"><h2>You don’t have access to this area</h2><p>Ask a Super Admin to change your role if you need it.</p><a class="btn" href="/admin">Back to dashboard</a></div>');
}
function modal_picker_html(): string {
    return '<div class="modal" id="mp-modal" hidden><div class="mbox"><div class="mhead"><b>Choose from media library</b><input type="search" id="mp-q" placeholder="Search…"><label class="btn ghost sm" for="mp-up">' . ai('plus', 14) . ' Upload</label><input type="file" id="mp-up" hidden><button type="button" class="ibtn" id="mp-x" aria-label="Close">×</button></div><div class="mgrid" id="mp-grid"></div><div class="mfoot"><button type="button" class="btn ghost sm" id="mp-more" hidden>Load more</button></div></div></div>';
}

/* ---------------------------------------------------------------- form helpers */
function f_in(string $name, string $label, $val = '', array $o = []): string {
    $t = $o['type'] ?? 'text'; $req = !empty($o['req']) ? ' required' : ''; $ph = isset($o['ph']) ? ' placeholder="' . e($o['ph']) . '"' : '';
    $extra = ($o['attrs'] ?? '') . (isset($o['max']) ? ' maxlength="' . (int)$o['max'] . '"' : '') . (isset($o['list']) ? ' list="' . e($o['list']) . '"' : '');
    return '<div class="f' . (!empty($o['cls']) ? ' ' . $o['cls'] : '') . '"><label for="f_' . e($name) . '">' . e($label) . (!empty($o['req']) ? ' <i>*</i>' : '') . '</label><input id="f_' . e($name) . '" name="' . e($name) . '" type="' . $t . '" value="' . e((string)$val) . '"' . $req . $ph . $extra . '>' . (isset($o['hint']) ? '<small>' . e($o['hint']) . '</small>' : '') . '</div>';
}
function f_ta(string $name, string $label, $val = '', array $o = []): string {
    $rows = $o['rows'] ?? 4;
    return '<div class="f' . (!empty($o['cls']) ? ' ' . $o['cls'] : '') . '"><label for="f_' . e($name) . '">' . e($label) . (!empty($o['req']) ? ' <i>*</i>' : '') . '</label><textarea id="f_' . e($name) . '" name="' . e($name) . '" rows="' . $rows . '"' . (!empty($o['req']) ? ' required' : '') . (isset($o['max']) ? ' maxlength="' . (int)$o['max'] . '"' : '') . (isset($o['ph']) ? ' placeholder="' . e($o['ph']) . '"' : '') . '>' . e((string)$val) . '</textarea>' . (isset($o['hint']) ? '<small>' . e($o['hint']) . '</small>' : '') . '</div>';
}
function f_sel(string $name, string $label, array $opts, $val = '', array $o = []): string {
    $h = '<div class="f' . (!empty($o['cls']) ? ' ' . $o['cls'] : '') . '"><label for="f_' . e($name) . '">' . e($label) . '</label><select id="f_' . e($name) . '" name="' . e($name) . '">';
    foreach ($opts as $k => $v) $h .= '<option value="' . e((string)$k) . '"' . ((string)$k === (string)$val ? ' selected' : '') . '>' . e((string)$v) . '</option>';
    return $h . '</select>' . (isset($o['hint']) ? '<small>' . e($o['hint']) . '</small>' : '') . '</div>';
}
function f_bool(string $name, string $label, $val = false, string $hint = ''): string {
    return '<div class="f chk"><label class="sw"><input type="checkbox" name="' . e($name) . '" value="1"' . ($val ? ' checked' : '') . '><span class="tg"></span><span>' . e($label) . '</span></label>' . ($hint ? '<small>' . e($hint) . '</small>' : '') . '</div>';
}
/** Media picker field: hidden id + preview + choose/remove. Opens the modal handled by admin.js. */
function f_media(string $name, string $label, ?int $id = null, string $kind = 'image', string $hint = ''): string {
    $m = $id ? one('SELECT id,path,thumb_path,title,kind FROM media WHERE id=?', [$id]) : null;
    $prev = $m ? ($m['kind'] === 'image' ? '<img src="' . e(thumb_url($m)) . '" alt="">' : '<span class="doc">' . ai('posts', 22) . '</span>') : '';
    return '<div class="f mp" data-kind="' . e($kind) . '"><label>' . e($label) . '</label><div class="mprow"><div class="mpprev">' . $prev . '</div><div class="mpmeta"><span class="mpname">' . e($m ? ($m['title'] ?: basename($m['path'])) : 'Nothing selected') . '</span>'
        . '<div><button type="button" class="btn ghost sm" data-pick>Choose</button> <button type="button" class="btn ghost sm" data-clear' . ($m ? '' : ' hidden') . '>Remove</button></div></div></div>'
        . '<input type="hidden" name="' . e($name) . '" value="' . ($m ? (int)$m['id'] : '') . '">' . ($hint ? '<small>' . e($hint) . '</small>' : '') . '</div>';
}
function badge(string $s): string { return '<span class="bd ' . e($s) . '">' . e(ucfirst(str_replace('_', ' ', $s))) . '</span>'; }
function post_str(string $k, int $max = 255): string { $v = $_POST[$k] ?? ''; return is_string($v) ? mb_substr(trim($v), 0, $max) : ''; }
function post_nullable(string $k, int $max = 255): ?string { $v = post_str($k, $max); return $v === '' ? null : $v; }
function post_int_or_null(string $k): ?int { $v = $_POST[$k] ?? ''; return is_numeric($v) && (int)$v > 0 ? (int)$v : null; }
function lines_of(string $s): array { return array_values(array_filter(array_map('trim', preg_split('/\R/u', $s) ?: []), fn($x) => $x !== '')); }
function pager(int $total, int $page, int $per, string $base): string {
    $pages = (int)ceil($total / $per); if ($pages <= 1) return '';
    $sep = str_contains($base, '?') ? '&' : '?'; $h = '<nav class="pager">';
    if ($page > 1) $h .= '<a href="' . e($base . $sep . 'page=' . ($page - 1)) . '">‹ Prev</a>';
    $h .= '<span>Page ' . $page . ' of ' . $pages . ' · ' . number_format($total) . ' items</span>';
    if ($page < $pages) $h .= '<a href="' . e($base . $sep . 'page=' . ($page + 1)) . '">Next ›</a>';
    return $h . '</nav>';
}
function qs(array $over = []): string { $q = array_filter(array_merge($_GET, $over), fn($v) => $v !== '' && $v !== null); unset($q['page']); return $q ? '?' . http_build_query($q) : ''; }
function confirm_form(string $action, string $label, string $msg, string $cls = 'btn danger sm'): string {
    return '<form method="post" action="' . e($action) . '" onsubmit="return confirm(' . e(json_encode($msg)) . ')" style="display:inline">' . csrf_field() . '<input type="hidden" name="_do" value="delete"><button class="' . $cls . '">' . ai('trash', 14) . ' ' . e($label) . '</button></form>';
}

/* ---------------------------------------------------------------- uploads (images → WebP + thumbnail; PDFs; short videos) */
const UP_IMG = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
function uploads_dir(): string { return dirname(__DIR__, 2) . '/uploads'; }

/** @return array{ok:bool,error?:string,id?:int} */
function save_upload(array $f, ?string $category = null, bool $gallery = false): array {
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        $m = [UPLOAD_ERR_INI_SIZE => 'larger than the server upload limit', UPLOAD_ERR_FORM_SIZE => 'too large', UPLOAD_ERR_PARTIAL => 'only partly uploaded', UPLOAD_ERR_NO_FILE => 'no file received'];
        return ['ok' => false, 'error' => ($f['name'] ?? 'File') . ': ' . ($m[$f['error'] ?? 4] ?? 'upload failed')];
    }
    if (!is_uploaded_file($f['tmp_name'])) return ['ok' => false, 'error' => 'Invalid upload'];
    $name = (string)$f['name']; $size = (int)$f['size'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']) ?: '';
    $base = slugify(pathinfo($name, PATHINFO_FILENAME)) ?: 'file'; $base = substr($base, 0, 60) . '-' . bin2hex(random_bytes(3));
    $title = trim(preg_replace('/[-_]+/', ' ', pathinfo($name, PATHINFO_FILENAME)));
    $dir = uploads_dir(); $sub = date('Y/m');
    if (isset(UP_IMG[$mime])) {
        if ($size > 15 * 1048576) return ['ok' => false, 'error' => "$name: images must be under 15 MB"];
        $info = @getimagesize($f['tmp_name']); if (!$info) return ['ok' => false, 'error' => "$name: not a valid image"];
        [$w, $h] = $info;
        if ($w * $h > 60_000_000) return ['ok' => false, 'error' => "$name: image dimensions too large"];
        @mkdir("$dir/media/$sub", 0755, true);
        $useWebp = function_exists('imagewebp'); $ext = $useWebp ? 'webp' : 'jpg';
        $src = match ($mime) { 'image/jpeg' => @imagecreatefromjpeg($f['tmp_name']), 'image/png' => @imagecreatefrompng($f['tmp_name']), 'image/webp' => @imagecreatefromwebp($f['tmp_name']), default => @imagecreatefromgif($f['tmp_name']) };
        if (!$src) return ['ok' => false, 'error' => "$name: could not read image"];
        if ($mime === 'image/jpeg' && function_exists('exif_read_data')) { // honour camera rotation
            $ex = @exif_read_data($f['tmp_name']); $o = $ex['Orientation'] ?? 1;
            $rot = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0; if ($rot && ($r = imagerotate($src, $rot, 0))) { $src = $r; [$w, $h] = [imagesx($src), imagesy($src)]; }
        }
        $emit = function ($im, string $to) use ($useWebp) { imagealphablending($im, true); return $useWebp ? imagewebp($im, $to, 82) : imagejpeg($im, $to, 85); };
        $scale = function ($im, int $maxW) { $w = imagesx($im); $h = imagesy($im); if ($w <= $maxW) return $im; $nh = (int)round($h * $maxW / $w); $d = imagecreatetruecolor($maxW, $nh); imagealphablending($d, false); imagesavealpha($d, true); imagecopyresampled($d, $im, 0, 0, 0, 0, $maxW, $nh, $w, $h); return $d; };
        if (!$useWebp) { $bg = imagecreatetruecolor(imagesx($src), imagesy($src)); imagefill($bg, 0, 0, imagecolorallocate($bg, 255, 255, 255)); imagecopy($bg, $src, 0, 0, 0, 0, imagesx($src), imagesy($src)); $src = $bg; }
        $big = $scale($src, 1920); $rel = "media/$sub/$base.$ext"; $relT = "media/$sub/$base-sm.$ext";
        if (!$emit($big, "$dir/$rel")) return ['ok' => false, 'error' => "$name: could not save image"];
        $sm = $scale($big, 720); $emit($sm, "$dir/$relT");
        $id = insert('media', ['kind' => 'image', 'path' => $rel, 'thumb_path' => $relT, 'title' => mb_substr($title, 0, 250), 'category' => $category, 'width' => imagesx($big), 'height' => imagesy($big), 'size_bytes' => (int)filesize("$dir/$rel"), 'show_in_gallery' => $gallery ? 1 : 0, 'position' => 0]);
        audit('upload', 'media', $id, $rel); return ['ok' => true, 'id' => $id];
    }
    if ($mime === 'application/pdf') {
        if ($size > 25 * 1048576) return ['ok' => false, 'error' => "$name: PDFs must be under 25 MB"];
        @mkdir("$dir/docs/$sub", 0755, true); $rel = "docs/$sub/$base.pdf";
        if (!move_uploaded_file($f['tmp_name'], "$dir/$rel")) return ['ok' => false, 'error' => "$name: could not save file"];
        $id = insert('media', ['kind' => 'document', 'path' => $rel, 'title' => mb_substr($title, 0, 250), 'category' => $category, 'size_bytes' => $size]);
        audit('upload', 'media', $id, $rel); return ['ok' => true, 'id' => $id];
    }
    if (in_array($mime, ['video/mp4', 'video/webm'], true)) {
        if ($size > 60 * 1048576) return ['ok' => false, 'error' => "$name: videos must be under 60 MB (use YouTube for longer ones)"];
        @mkdir("$dir/media/$sub", 0755, true); $rel = "media/$sub/$base." . ($mime === 'video/webm' ? 'webm' : 'mp4');
        if (!move_uploaded_file($f['tmp_name'], "$dir/$rel")) return ['ok' => false, 'error' => "$name: could not save file"];
        $id = insert('media', ['kind' => 'video', 'path' => $rel, 'title' => mb_substr($title, 0, 250), 'category' => $category, 'size_bytes' => $size, 'show_in_gallery' => $gallery ? 1 : 0]);
        audit('upload', 'media', $id, $rel); return ['ok' => true, 'id' => $id];
    }
    return ['ok' => false, 'error' => "$name: unsupported type ($mime). Use JPG, PNG, WebP, GIF, PDF, MP4 or WebM"];
}
function delete_media_files(array $m): void {
    foreach ([$m['path'] ?? null, $m['thumb_path'] ?? null] as $rel) {
        if (!$rel || str_contains($rel, '..')) continue;
        $p = uploads_dir() . '/' . $rel; if (is_file($p)) @unlink($p);
    }
}

/** Slug from an explicit value if given, otherwise from the fallback text (slugify() returns "item" for empty input). */
function pick_slug(string $explicit, string $fallback): string { return trim($explicit) !== '' ? slugify($explicit) : slugify($fallback); }
