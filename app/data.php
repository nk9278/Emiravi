<?php
declare(strict_types=1);
/** Public read access: everything the website pages need, with media hydrated. */

function settings(): array {
    static $s = null;
    if ($s !== null) return $s;
    $d = ['site' => ['name' => 'Educational Mentoring India', 'short' => 'EMI', 'tagline' => 'Partners in Your Growth', 'email' => '', 'phones' => [''], 'address' => '', 'linkedin' => ''],
        'founded_year' => 2023, 'forms' => ['need' => '', 'nep' => '', 'qe' => '', 'tmp' => ''], 'vision_mission' => ['vision' => '', 'mission' => ''],
        'key' => ['intro' => '', 'tmp_questions' => [], 'tmp_fee' => '', 'tmp_sessions' => 12, 'tmp_hours' => 36],
        'home_hero' => ['kicker' => '', 'lines' => [], 'lead' => '', 'primary_cta' => 'need', 'secondary_cta' => ['label' => 'Explore our services', 'href' => '/services']],
        'lead_alerts' => ['emails' => []]];
    foreach (all('SELECT k,v FROM settings') as $r) $d[$r['k']] = jdec($r['v'], $d[$r['k']] ?? []);
    $d['site']['phones'] = $d['site']['phones'] ?: [''];
    return $s = $d;
}

function media_by_ids(array $ids): array {
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
    if (!$ids) return [];
    $rows = all('SELECT * FROM media WHERE id IN (' . implode(',', $ids) . ')');
    return array_column($rows, null, 'id');
}
/** Attach media rows: attach($rows, ['cover' => 'cover_id', ...]) */
function attach(array $rows, array $map): array {
    $ids = []; foreach ($rows as $r) foreach ($map as $fk) $ids[] = $r[$fk] ?? null;
    $m = media_by_ids($ids);
    foreach ($rows as &$r) foreach ($map as $key => $fk) $r[$key] = $m[$r[$fk] ?? 0] ?? null;
    return $rows;
}
function media_url(?array $m): string { return $m ? '/uploads/' . implode('/', array_map('rawurlencode', explode('/', $m['path']))) : ''; }
function thumb_url(?array $m): string { return $m ? '/uploads/' . implode('/', array_map('rawurlencode', explode('/', $m['thumb_path'] ?: $m['path']))) : ''; }

function groups(): array { static $g = null; return $g ??= all('SELECT * FROM service_groups ORDER BY position, title'); }
function decode_service(array $s): array {
    foreach (['body', 'who', 'included', 'benefits', 'faq'] as $k) $s[$k] = jdec($s[$k] ?? null);
    return $s;
}
function services(): array { static $s = null; return $s ??= array_map('decode_service', all('SELECT * FROM services WHERE published=1 ORDER BY position, id')); }
function service(string $slug): ?array { foreach (services() as $s) if ($s['slug'] === $slug) return $s; return null; }

function founders(): array {
    static $f = null;
    if ($f !== null) return $f;
    $rows = attach(all('SELECT * FROM founders ORDER BY position, id'), ['photo' => 'photo_id']);
    foreach ($rows as &$r) { $r['bio'] = jdec($r['bio']); $r['awards'] = jdec($r['awards']); }
    return $f = $rows;
}
function councils(): array {
    static $c = null;
    if ($c !== null) return $c;
    $rows = all('SELECT * FROM councils ORDER BY position, id');
    $mem = attach(all('SELECT cm.council_id, cm.position AS mpos, e.* FROM council_members cm JOIN experts e ON e.id = cm.expert_id WHERE e.published=1 ORDER BY cm.position, e.name'), ['photo' => 'photo_id']);
    foreach ($rows as &$r) $r['members'] = array_values(array_filter($mem, fn($m) => (int)$m['council_id'] === (int)$r['id']));
    return $c = $rows;
}
function awards(): array { return attach(all('SELECT * FROM awards WHERE published=1 ORDER BY position, id'), ['media' => 'media_id']); }
function webinars(): array { return all('SELECT * FROM webinars WHERE published=1 ORDER BY position, id'); }
function testimonials(): array { return attach(all('SELECT * FROM testimonials WHERE published=1 ORDER BY position, id'), ['photo' => 'photo_id']); }

const POST_VISIBLE = "status IN ('published','scheduled') AND (published_at IS NULL OR published_at <= NOW())";
function posts(int $limit = 0): array {
    $rows = all('SELECT * FROM posts WHERE ' . POST_VISIBLE . ' ORDER BY published_at DESC, id DESC' . ($limit ? " LIMIT $limit" : ''));
    return attach($rows, ['cover' => 'cover_id', 'pdf' => 'pdf_id', 'pdf2' => 'pdf2_id']);
}
function post(string $slug): ?array {
    $r = one('SELECT * FROM posts WHERE slug=? AND ' . POST_VISIBLE, [$slug]);
    return $r ? attach([$r], ['cover' => 'cover_id', 'pdf' => 'pdf_id', 'pdf2' => 'pdf2_id'])[0] : null;
}
function gallery(string $kind = 'image'): array { return all('SELECT * FROM media WHERE show_in_gallery=1 AND kind=? ORDER BY position, id', [$kind]); }
function media_by_paths(array $paths): array {
    if (!$paths) return [];
    $rows = all('SELECT * FROM media WHERE path IN (' . implode(',', array_fill(0, count($paths), '?')) . ')', array_values($paths));
    return array_column($rows, null, 'path');
}
/** Hero/banner slides for a page; falls back to the "default" set. */
function slides(string $page): array {
    $q = fn($k) => all('SELECT m.* FROM hero_slides h JOIN media m ON m.id=h.media_id WHERE h.page_key=? AND h.active=1 ORDER BY h.position, h.id', [$k]);
    return $q($page) ?: $q('default');
}
function is_service_visible_url(array $s): string { return $s['url_override'] ? '/' . preg_replace('/\.html$/', '', $s['url_override']) : '/services/' . $s['slug']; }
