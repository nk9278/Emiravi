<?php
declare(strict_types=1);
/** Articles, media library, hero banners, site settings. */

/* ---------------------------------------------------------------- articles */
function page_posts(): never {
    $w = ['1=1']; $a = [];
    if (in_array($_GET['status'] ?? '', ['draft', 'scheduled', 'published'], true)) { $w[] = 'p.status=?'; $a[] = $_GET['status']; }
    if (($q = trim((string)($_GET['q'] ?? ''))) !== '') { $w[] = '(p.title LIKE ? OR p.tag LIKE ?)'; $lk = '%' . str_replace(['%', '_'], ['\%', '\_'], $q) . '%'; array_push($a, $lk, $lk); }
    $rows = all('SELECT p.*, m.thumb_path, m.path, m.kind FROM posts p LEFT JOIN media m ON m.id=p.cover_id WHERE ' . implode(' AND ', $w) . ' ORDER BY COALESCE(p.published_at, p.created_at) DESC, p.id DESC', $a);
    $cnt = array_column(all('SELECT status, COUNT(*) c FROM posts GROUP BY status'), 'c', 'status');
    $b = '<div class="tabs"><a href="/admin/posts" class="' . (empty($_GET['status']) ? 'on' : '') . '">All <b>' . array_sum($cnt) . '</b></a>';
    foreach (['published', 'scheduled', 'draft'] as $s) $b .= '<a href="/admin/posts?status=' . $s . '" class="' . (($_GET['status'] ?? '') === $s ? 'on' : '') . '">' . ucfirst($s) . ' <b>' . (int)($cnt[$s] ?? 0) . '</b></a>';
    $b .= '</div><form class="filters" method="get"><input type="hidden" name="status" value="' . e((string)($_GET['status'] ?? '')) . '"><input type="search" name="q" value="' . e((string)($_GET['q'] ?? '')) . '" placeholder="Search articles…"><button class="btn sm">Search</button></form>'
        . '<div class="card flush"><div class="tw"><table class="tbl"><thead><tr><th>Article</th><th>Tag</th><th>Status</th><th>Date</th><th></th></tr></thead><tbody>';
    foreach ($rows as $r) {
        $live = $r['status'] === 'published' || ($r['status'] === 'scheduled' && $r['published_at'] && strtotime($r['published_at']) <= time());
        $th = $r['path'] ? '<img class="thumb" src="' . e(thumb_url($r)) . '" alt="">' : '<span class="thumb ph"></span>';
        $b .= '<tr><td class="withthumb">' . $th . '<div><a href="/admin/posts/' . $r['id'] . '"><b>' . e($r['title']) . '</b></a><small>/insights/' . e($r['slug']) . '</small></div></td><td>' . e($r['tag'] ?: '—') . '</td><td>' . badge($live ? 'published' : $r['status']) . '</td>'
            . '<td>' . e($r['published_at'] ? fmt_date($r['published_at'], 'd M Y') : '—') . '</td><td class="r">' . ($live ? '<a href="/insights/' . e($r['slug']) . '" target="_blank" rel="noopener">View</a> · ' : '') . '<a href="/admin/posts/' . $r['id'] . '">Edit</a></td></tr>';
    }
    if (!$rows) $b .= '<tr><td colspan="5" class="empty-row">No articles found.</td></tr>';
    $b .= '</tbody></table></div></div>';
    a_page('Articles', $b, '/admin/posts', ['actions' => '<a class="btn sm" href="/admin/posts/new">' . ai('plus', 14) . ' New article</a>']);
}
function unique_slug(string $table, string $base, ?int $selfId = null, string $col = 'slug'): string {
    $base = $base ?: 'item'; $s = $base; $i = 2;
    while (val("SELECT id FROM `$table` WHERE `$col`=?" . ($selfId ? ' AND id<>' . (int)$selfId : ''), [$s])) $s = $base . '-' . $i++;
    return $s;
}
function page_post_edit(int $id, bool $isPost): never {
    $p = $id ? one('SELECT * FROM posts WHERE id=?', [$id]) : null;
    if ($id && !$p) { flash('Article not found.', 'err'); redirect('/admin/posts'); }
    if ($isPost && post_str('_do') === 'delete' && $p) { exec_('DELETE FROM posts WHERE id=?', [$id]); audit('delete', 'post', $id, $p['title']); flash('Article deleted.'); redirect('/admin/posts'); }
    $p ??= ['title' => '', 'slug' => '', 'excerpt' => '', 'content_html' => '', 'tag' => '', 'source' => '', 'author_name' => '', 'cover_id' => null, 'pdf_id' => null, 'pdf2_label' => '', 'pdf2_id' => null, 'status' => 'draft', 'published_at' => null, 'seo_title' => '', 'seo_description' => ''];
    if ($isPost) {
        $title = post_str('title'); $status = post_str('status'); $pub = post_str('published_at', 20); $err = '';
        $ts = $pub !== '' ? strtotime(str_replace('T', ' ', $pub)) : false;
        if ($title === '') $err = 'Title is required.';
        elseif (!in_array($status, ['draft', 'scheduled', 'published'], true)) $err = 'Invalid status.';
        elseif ($status === 'scheduled' && (!$ts || $ts <= time())) $err = 'Choose a future date and time for a scheduled article.';
        if (!$err) {
            $d = ['title' => $title, 'slug' => unique_slug('posts', pick_slug(post_str('slug', 160), $title), $id ?: null), 'excerpt' => post_nullable('excerpt', 500), 'content_html' => clean_html((string)($_POST['content_html'] ?? '')),
                'tag' => post_nullable('tag', 80), 'source' => post_nullable('source'), 'author_name' => post_nullable('author_name', 160), 'cover_id' => post_int_or_null('cover_id'), 'pdf_id' => post_int_or_null('pdf_id'),
                'pdf2_label' => post_nullable('pdf2_label', 120), 'pdf2_id' => post_int_or_null('pdf2_id'), 'status' => $status, 'seo_title' => post_nullable('seo_title', 190), 'seo_description' => post_nullable('seo_description', 300)];
            $d['published_at'] = $status === 'draft' ? ($ts ? date('Y-m-d H:i:s', $ts) : null) : ($ts ? date('Y-m-d H:i:s', $ts) : now());
            if ($id) { update('posts', $id, $d); audit('update', 'post', $id, $title); } else { $id = insert('posts', $d); audit('create', 'post', $id, $title); }
            flash($status === 'published' ? 'Article saved and live.' : 'Article saved.'); redirect('/admin/posts/' . $id);
        }
        flash($err, 'err'); $p = array_merge($p, $_POST, ['content_html' => (string)($_POST['content_html'] ?? '')]);
    }
    $dt = $p['published_at'] ? date('Y-m-d\TH:i', strtotime((string)$p['published_at'])) : '';
    $b = '<p><a href="/admin/posts">← All articles</a></p><form method="post" id="postform" class="editor">' . csrf_field() . '<div class="cols"><div class="colmain">'
        . '<div class="card">' . f_in('title', 'Title', $p['title'], ['req' => true, 'max' => 255]) . f_ta('excerpt', 'Short summary (shown on cards)', $p['excerpt'], ['rows' => 2, 'max' => 500])
        . '<div class="f"><label>Article body</label><div id="ql-wrap"><div id="ql"></div></div><textarea name="content_html" id="content_html" rows="16" data-quill>' . e((string)$p['content_html']) . '</textarea><small>Headings, lists, quotes, links and bold/italic are supported. Pasted formatting is cleaned automatically.</small></div></div>'
        . '<div class="card"><h2>Attachments</h2><div class="r2">' . f_media('pdf_id', 'Primary PDF download', $p['pdf_id'] ? (int)$p['pdf_id'] : null, 'document') . f_media('pdf2_id', 'Second PDF (optional)', $p['pdf2_id'] ? (int)$p['pdf2_id'] : null, 'document') . '</div>' . f_in('pdf2_label', 'Second PDF button label', $p['pdf2_label'], ['max' => 120]) . '</div></div>'
        . '<div class="colside"><div class="card"><h2>Publish</h2>' . f_sel('status', 'Status', ['draft' => 'Draft — hidden', 'published' => 'Published — live now', 'scheduled' => 'Scheduled — goes live later'], $p['status'])
        . f_in('published_at', 'Publish date & time', $dt, ['type' => 'datetime-local', 'hint' => 'Leave empty to use “now” when publishing. Required for Scheduled.']) . '<button class="btn block">Save article</button>'
        . ($id ? '<p class="mut small">Last updated ' . e(fmt_date((string)($p['updated_at'] ?? ''))) . '</p>' : '') . '</div>'
        . '<div class="card"><h2>Details</h2>' . f_media('cover_id', 'Cover image', $p['cover_id'] ? (int)$p['cover_id'] : null) . f_in('tag', 'Tag / category', $p['tag'], ['list' => 'tags', 'max' => 80]) . '<datalist id="tags">';
    foreach (all("SELECT DISTINCT tag FROM posts WHERE tag IS NOT NULL AND tag<>''") as $t) $b .= '<option value="' . e($t['tag']) . '">';
    $b .= '</datalist>' . f_in('author_name', 'Author', $p['author_name'], ['max' => 160]) . f_in('source', 'Source / publication', $p['source'], ['max' => 255]) . f_in('slug', 'URL slug', $p['slug'], ['hint' => 'Auto-generated from the title if empty.', 'max' => 160]) . '</div>'
        . '<div class="card"><h2>SEO</h2>' . f_in('seo_title', 'SEO title', $p['seo_title'], ['max' => 190]) . f_ta('seo_description', 'Meta description', $p['seo_description'], ['rows' => 3, 'max' => 300]) . '</div></div></div></form>';
    if ($id) $b .= '<p>' . confirm_form('/admin/posts/' . $id, 'Delete article', 'Delete this article permanently?') . '</p>';
    a_page($id ? 'Edit article' : 'New article', $b, '/admin/posts', ['quill' => true]);
}

/* ---------------------------------------------------------------- media library */
function admin_media_page(): never {
    $w = ['1=1']; $a = []; $f = fn($k) => trim((string)($_GET[$k] ?? ''));
    if (in_array($f('kind'), ['image', 'video', 'document'], true)) { $w[] = 'kind=?'; $a[] = $f('kind'); }
    if ($f('cat') !== '') { $w[] = 'category=?'; $a[] = $f('cat'); }
    if ($f('gal') === '1') $w[] = 'show_in_gallery=1';
    if ($f('q') !== '') { $w[] = '(title LIKE ? OR path LIKE ? OR caption LIKE ?)'; $lk = '%' . str_replace(['%', '_'], ['\%', '\_'], $f('q')) . '%'; array_push($a, $lk, $lk, $lk); }
    $per = 48; $pg = max(1, (int)($_GET['page'] ?? 1)); $tot = (int)val('SELECT COUNT(*) FROM media WHERE ' . implode(' AND ', $w), $a);
    $rows = all('SELECT * FROM media WHERE ' . implode(' AND ', $w) . " ORDER BY id DESC LIMIT $per OFFSET " . (($pg - 1) * $per), $a);
    $cats = array_column(all("SELECT DISTINCT category FROM media WHERE category IS NOT NULL AND category<>'' ORDER BY category"), 'category');
    $b = '<form class="card upload" method="post" action="/admin/media/upload" enctype="multipart/form-data" id="upform">' . csrf_field()
        . '<label class="drop" id="drop"><input type="file" name="files[]" id="upfiles" multiple accept="image/jpeg,image/png,image/webp,image/gif,application/pdf,video/mp4,video/webm"><span>' . ai('plus', 26) . '<b>Drop files here or click to browse</b><small>JPG · PNG · WebP · GIF (auto-resized &amp; converted to WebP) · PDF up to 25 MB · MP4/WebM up to 60 MB</small></span></label>'
        . '<div class="r3">' . f_in('category', 'Category (optional)', '', ['list' => 'cats', 'max' => 60, 'ph' => 'e.g. conferences']) . '<datalist id="cats">';
    foreach ($cats as $c) $b .= '<option value="' . e($c) . '">';
    $b .= '</datalist>' . f_bool('gallery', 'Show in public gallery') . '<div class="f"><label>&nbsp;</label><button class="btn" id="upbtn">Upload</button></div></div><div id="uplist" class="uplist"></div></form>';
    $b .= '<form class="filters" method="get"><input type="search" name="q" value="' . e($f('q')) . '" placeholder="Search media…"><select name="kind"><option value="">All types</option>';
    foreach (['image' => 'Images', 'video' => 'Videos', 'document' => 'Documents'] as $k => $v) $b .= '<option value="' . $k . '"' . ($f('kind') === $k ? ' selected' : '') . '>' . $v . '</option>';
    $b .= '</select><select name="cat"><option value="">All categories</option>'; foreach ($cats as $c) $b .= '<option' . ($f('cat') === $c ? ' selected' : '') . '>' . e($c) . '</option>';
    $b .= '</select><label class="dt"><input type="checkbox" name="gal" value="1"' . ($f('gal') === '1' ? ' checked' : '') . '> Gallery only</label><button class="btn sm">Filter</button><a class="btn ghost sm" href="/admin/media">Reset</a><span class="mut push">' . number_format($tot) . ' files</span></form><div class="mediagrid">';
    foreach ($rows as $m) {
        $pv = $m['kind'] === 'image' ? '<img loading="lazy" src="' . e(thumb_url($m)) . '" alt="">' : '<span class="doc">' . ai($m['kind'] === 'video' ? 'video' : 'posts', 30) . '<b>' . strtoupper(pathinfo($m['path'], PATHINFO_EXTENSION)) . '</b></span>';
        $b .= '<div class="mc"><a class="pv" href="/admin/media/' . $m['id'] . '">' . $pv . '</a><div class="mi"><b title="' . e($m['title'] ?: basename($m['path'])) . '">' . e($m['title'] ?: basename($m['path'])) . '</b><small>' . e($m['category'] ?: '—') . ' · ' . ($m['size_bytes'] ? bytes_h((int)$m['size_bytes']) : '') . '</small>'
            . ($m['kind'] !== 'document' ? '<label class="sw mini"><input type="checkbox" data-gal="' . $m['id'] . '"' . ($m['show_in_gallery'] ? ' checked' : '') . '><span class="tg"></span><span>Gallery</span></label>' : '') . '</div></div>';
    }
    if (!$rows) $b .= '<p class="mut">No media found.</p>';
    $b .= '</div>' . pager($tot, $pg, $per, '/admin/media' . qs());
    a_page('Media library', $b, '/admin/media');
}
function media_upload(): never {
    $files = $_FILES['files'] ?? null; $ok = 0; $errs = [];
    if ($files && is_array($files['name'])) {
        $cat = post_nullable('category', 60); $gal = !empty($_POST['gallery']);
        foreach ($files['name'] as $i => $_) {
            if (($files['error'][$i] ?? 4) === UPLOAD_ERR_NO_FILE) continue;
            $r = save_upload(['name' => $files['name'][$i], 'tmp_name' => $files['tmp_name'][$i], 'size' => $files['size'][$i], 'error' => $files['error'][$i]], $cat, $gal);
            $r['ok'] ? $ok++ : $errs[] = $r['error'];
        }
    } elseif (empty($_FILES) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) $errs[] = 'The upload was larger than the server allows (post_max_size). Try fewer or smaller files.';
    flash(($ok ? "$ok file" . ($ok > 1 ? 's' : '') . ' uploaded.' : 'Nothing uploaded.') . ($errs ? ' ' . implode(' · ', array_slice($errs, 0, 4)) : ''), $errs || !$ok ? 'err' : 'ok');
    redirect('/admin/media');
}
function page_media_edit(int $id, bool $isPost): never {
    $m = one('SELECT * FROM media WHERE id=?', [$id]);
    if (!$m) { flash('File not found.', 'err'); redirect('/admin/media'); }
    if ($isPost) {
        if (post_str('_do') === 'delete') {
            delete_media_files($m); exec_('DELETE FROM media WHERE id=?', [$id]); audit('delete', 'media', $id, $m['path']); flash('File deleted.'); redirect('/admin/media');
        }
        update('media', $id, ['title' => post_nullable('title'), 'caption' => post_nullable('caption', 500), 'alt' => post_nullable('alt'), 'category' => post_nullable('category', 60), 'show_in_gallery' => !empty($_POST['show_in_gallery']) ? 1 : 0, 'position' => (int)($_POST['position'] ?? 0)]);
        audit('update', 'media', $id, $m['path']); flash('Saved.'); redirect('/admin/media/' . $id);
    }
    $use = []; foreach ([['posts', 'cover_id', 'Article cover'], ['posts', 'pdf_id', 'Article PDF'], ['posts', 'pdf2_id', 'Article PDF'], ['awards', 'media_id', 'Award'], ['founders', 'photo_id', 'Founder'], ['experts', 'photo_id', 'Expert'], ['testimonials', 'photo_id', 'Testimonial'], ['hero_slides', 'media_id', 'Hero banner']] as [$t, $c, $l]) {
        $n = (int)val("SELECT COUNT(*) FROM `$t` WHERE `$c`=?", [$id]); if ($n) $use[] = "$l × $n";
    }
    $pv = $m['kind'] === 'image' ? '<img src="' . e(media_url($m)) . '" alt="" class="bigprev">' : ($m['kind'] === 'video' ? '<video src="' . e(media_url($m)) . '" controls class="bigprev"></video>' : '<a class="btn ghost" href="' . e(media_url($m)) . '" target="_blank" rel="noopener">Open PDF</a>');
    $cats = array_column(all("SELECT DISTINCT category FROM media WHERE category IS NOT NULL AND category<>''"), 'category');
    $b = '<p><a href="/admin/media">← Media library</a></p><div class="cols"><div class="colmain"><div class="card">' . $pv . '</div></div><div class="colside"><form class="card" method="post">' . csrf_field() . '<h2>Details</h2>'
        . f_in('title', 'Title', $m['title'], ['max' => 255]) . f_in('alt', 'Alt text (accessibility)', $m['alt'], ['max' => 255]) . f_ta('caption', 'Caption', $m['caption'], ['rows' => 2, 'max' => 500]) . f_in('category', 'Category', $m['category'], ['list' => 'cats', 'max' => 60]) . '<datalist id="cats">';
    foreach ($cats as $c) $b .= '<option value="' . e($c) . '">';
    $b .= '</datalist>' . ($m['kind'] !== 'document' ? f_bool('show_in_gallery', 'Show in public gallery', (bool)$m['show_in_gallery']) . f_in('position', 'Gallery order (lower = earlier)', (string)$m['position'], ['type' => 'number']) : '')
        . '<button class="btn block">Save</button></form><div class="card"><h2>File</h2><div class="kv"><span>URL</span><div><code class="wrap">' . e(media_url($m)) . '</code></div></div><div class="kv"><span>Type</span><div>' . e($m['kind']) . ($m['width'] ? ' · ' . (int)$m['width'] . '×' . (int)$m['height'] : '') . '</div></div><div class="kv"><span>Size</span><div>' . ($m['size_bytes'] ? bytes_h((int)$m['size_bytes']) : '—') . '</div></div>'
        . '<div class="kv"><span>Used in</span><div>' . ($use ? e(implode(', ', $use)) : '<span class="mut">Not used anywhere</span>') . '</div></div><div class="kv"><span>Added</span><div>' . e(fmt_date($m['created_at'])) . '</div></div>'
        . '<p>' . confirm_form('/admin/media/' . $id, 'Delete file', $use ? 'This file is used in: ' . implode(', ', $use) . '. Deleting removes it from those places. Delete anyway?' : 'Delete this file permanently?') . '</p></div></div></div>';
    a_page('Media details', $b, '/admin/media');
}

/* ---------------------------------------------------------------- hero banners */
const HERO_PAGES = ['default' => 'Default (all pages without their own)', 'home' => 'Home', 'about' => 'About', 'services' => 'Services', 'councils' => 'Councils', 'key' => 'KEY programme', 'insights' => 'Insights', 'media' => 'Media', 'nep' => 'NEP assessment', 'contact' => 'Contact', 'join' => 'Join us', 'play' => 'Play Xploration'];
function page_hero(bool $isPost): never {
    $page = (string)($_GET['page'] ?? $_POST['page_key'] ?? 'home'); if (!isset(HERO_PAGES[$page])) $page = 'home';
    if ($isPost) {
        $do = post_str('_do');
        if ($do === 'add' && ($mid = post_int_or_null('media_id')) && val("SELECT id FROM media WHERE id=? AND kind='image'", [$mid])) {
            insert('hero_slides', ['page_key' => $page, 'media_id' => $mid, 'position' => (int)val('SELECT COALESCE(MAX(position),0)+1 FROM hero_slides WHERE page_key=?', [$page]), 'active' => 1]); audit('create', 'hero', $page); flash('Banner added.');
        } elseif ($do === 'remove') { exec_('DELETE FROM hero_slides WHERE id=? AND page_key=?', [(int)($_POST['id'] ?? 0), $page]); audit('delete', 'hero', $page); flash('Banner removed.'); }
        elseif ($do === 'toggle') { exec_('UPDATE hero_slides SET active=1-active WHERE id=? AND page_key=?', [(int)($_POST['id'] ?? 0), $page]); }
        elseif ($do === 'move') {
            $rows = all('SELECT id FROM hero_slides WHERE page_key=? ORDER BY position, id', [$page]); $ids = array_column($rows, 'id'); $i = array_search((int)($_POST['id'] ?? 0), array_map('intval', $ids), true); $d = ($_POST['dir'] ?? '') === 'up' ? -1 : 1;
            if ($i !== false && isset($ids[$i + $d])) { [$ids[$i], $ids[$i + $d]] = [$ids[$i + $d], $ids[$i]]; foreach ($ids as $n => $sid) exec_('UPDATE hero_slides SET position=? WHERE id=?', [$n + 1, $sid]); }
        }
        redirect('/admin/hero?page=' . $page);
    }
    $slides = all('SELECT h.*, m.thumb_path, m.path, m.title FROM hero_slides h JOIN media m ON m.id=h.media_id WHERE h.page_key=? ORDER BY h.position, h.id', [$page]);
    $b = '<div class="tabs wrap">'; foreach (HERO_PAGES as $k => $v) $b .= '<a href="/admin/hero?page=' . $k . '" class="' . ($k === $page ? 'on' : '') . '">' . e(explode(' (', $v)[0]) . '</a>';
    $b .= '</div><div class="card"><div class="chead"><h2>' . e(HERO_PAGES[$page]) . '</h2><span class="mut">' . count($slides) . ' banner' . (count($slides) === 1 ? '' : 's') . ($page !== 'default' && !$slides ? ' — using Default set' : '') . '</span></div>'
        . '<p class="mut small">Banners crossfade as a slideshow behind the page heading. Use wide, bright photos (landscape). Reorder with the arrows; hide a banner without deleting it.</p><div class="slides">';
    foreach ($slides as $i => $s) {
        $act = fn($do, $lab, $extra = '') => '<form method="post">' . csrf_field() . '<input type="hidden" name="page_key" value="' . e($page) . '"><input type="hidden" name="id" value="' . $s['id'] . '"><input type="hidden" name="_do" value="' . $do . '">' . $extra . '<button class="btn ghost sm" type="submit">' . $lab . '</button></form>';
        $b .= '<div class="slide' . ($s['active'] ? '' : ' off') . '"><img src="' . e(thumb_url($s)) . '" alt=""><div class="sb"><b>' . ($i + 1) . '. ' . e($s['title'] ?: basename($s['path'])) . '</b><div class="row">'
            . ($i > 0 ? $act('move', '↑', '<input type="hidden" name="dir" value="up">') : '') . ($i < count($slides) - 1 ? $act('move', '↓', '<input type="hidden" name="dir" value="down">') : '') . $act('toggle', $s['active'] ? 'Hide' : 'Show') . $act('remove', 'Remove') . '</div></div></div>';
    }
    $b .= '</div><form method="post" class="addslide" id="addslide">' . csrf_field() . '<input type="hidden" name="page_key" value="' . e($page) . '"><input type="hidden" name="_do" value="add">' . f_media('media_id', 'Add a banner image', null, 'image', 'Pick from the library or upload a new one — it is added immediately.') . '</form></div>';
    if ($page === 'home') $b .= '<p class="mut small">The home page headline and intro text are edited under <a href="/admin/settings">Site settings</a>.</p>';
    a_page('Hero banners', $b, '/admin/hero');
}

/* ---------------------------------------------------------------- site settings */
function page_settings(bool $isPost): never {
    $s = settings();
    if ($isPost) {
        $emails = array_values(array_filter(lines_of(str_replace(',', "\n", post_str('alert_emails', 1000))), fn($x) => filter_var($x, FILTER_VALIDATE_EMAIL)));
        $site = array_merge($s['site'], ['name' => post_str('name', 160), 'short' => post_str('short', 20), 'tagline' => post_str('tagline', 160), 'email' => post_str('email', 160), 'phones' => lines_of(post_str('phones', 500)) ?: [''], 'address' => post_str('address', 400), 'linkedin' => post_str('linkedin', 300)]);
        if ($site['name'] === '') { flash('Organisation name is required.', 'err'); redirect('/admin/settings'); }
        $hero = array_merge($s['home_hero'], ['kicker' => post_str('hero_kicker', 160), 'lines' => array_map(fn($l) => strip_tags($l, '<em>'), lines_of(post_str('hero_lines', 600))), 'lead' => post_str('hero_lead', 700)]);
        $kv = [
            'site' => $site, 'founded_year' => max(1900, min((int)date('Y'), (int)($_POST['founded_year'] ?? $s['founded_year']))),
            'vision_mission' => ['vision' => post_str('vision', 1500), 'mission' => post_str('mission', 1500)],
            'key' => array_merge($s['key'], ['intro' => post_str('key_intro', 1500), 'tmp_fee' => post_str('tmp_fee', 60)]),
            'home_hero' => $hero, 'lead_alerts' => ['emails' => $emails],
            'forms' => ['need' => post_str('f_need', 400), 'nep' => post_str('f_nep', 400), 'qe' => post_str('f_qe', 400), 'tmp' => post_str('f_tmp', 400)],
        ];
        foreach ($kv as $k => $v) q('INSERT INTO settings (k,v) VALUES (?,?) ON DUPLICATE KEY UPDATE v=VALUES(v)', [$k, jenc($v)]);
        audit('update', 'settings', null, implode(',', array_keys($kv))); flash('Settings saved.'); redirect('/admin/settings');
    }
    $b = '<form method="post">' . csrf_field() . '<div class="grid2"><div class="card"><h2>Organisation</h2>' . f_in('name', 'Name', $s['site']['name'], ['req' => true]) . '<div class="r2">' . f_in('short', 'Short name', $s['site']['short']) . f_in('founded_year', 'Founded', (string)$s['founded_year'], ['type' => 'number']) . '</div>'
        . f_in('tagline', 'Tagline', $s['site']['tagline']) . f_in('email', 'Public email', $s['site']['email'], ['type' => 'email']) . f_ta('phones', 'Phone numbers (one per line)', implode("\n", $s['site']['phones']), ['rows' => 2]) . f_ta('address', 'Address', $s['site']['address'], ['rows' => 2]) . f_in('linkedin', 'LinkedIn URL', $s['site']['linkedin'], ['type' => 'url']) . '</div>'
        . '<div class="card"><h2>Lead alerts</h2>' . f_ta('alert_emails', 'Email these addresses when a lead arrives', implode("\n", $s['lead_alerts']['emails'] ?? []), ['rows' => 3, 'hint' => 'One per line. Leave empty to disable. Mail is sent with PHP mail() from ' . (cfg('mail_from') ?: 'the address set in config.php') . '.']) . '<h2 style="margin-top:18px">Application form links</h2>'
        . f_in('f_need', 'Need Based Analysis form URL', $s['forms']['need'] ?? '', ['type' => 'url']) . f_in('f_nep', 'NEP assessment form URL', $s['forms']['nep'] ?? '', ['type' => 'url']) . f_in('f_qe', 'Quality Enhancement form URL', $s['forms']['qe'] ?? '', ['type' => 'url']) . f_in('f_tmp', 'Teacher Mentoring form URL', $s['forms']['tmp'] ?? '', ['type' => 'url']) . '</div></div>'
        . '<div class="card"><h2>Home page hero</h2><div class="r2">' . f_in('hero_kicker', 'Small label above headline', $s['home_hero']['kicker'] ?? '') . f_ta('hero_lines', 'Headline lines (one per line)', implode("\n", $s['home_hero']['lines'] ?? []), ['rows' => 3, 'hint' => 'Wrap words in <em>…</em> to highlight them in green.']) . '</div>' . f_ta('hero_lead', 'Intro paragraph', $s['home_hero']['lead'] ?? '', ['rows' => 3]) . '</div>'
        . '<div class="grid2"><div class="card"><h2>Vision &amp; mission</h2>' . f_ta('vision', 'Vision', $s['vision_mission']['vision'] ?? '', ['rows' => 3]) . f_ta('mission', 'Mission', $s['vision_mission']['mission'] ?? '', ['rows' => 4]) . '</div>'
        . '<div class="card"><h2>KEY programme</h2>' . f_ta('key_intro', 'Introduction text', $s['key']['intro'] ?? '', ['rows' => 5]) . f_in('tmp_fee', 'Teacher Mentoring fee label', (string)($s['key']['tmp_fee'] ?? '')) . '</div></div><button class="btn lg">Save settings</button></form>';
    a_page('Site settings', $b, '/admin/settings');
}
