<?php
declare(strict_types=1);
/** Public JSON API: POST /api/leads and read-only content feeds. */

function api_leads(): never {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') json_out(['error' => 'Method not allowed'], 405);
    $d = json_decode((string)file_get_contents('php://input'), true);
    if (!is_array($d)) json_out(['error' => 'Invalid request'], 400);
    if (!empty($d['company_website'])) json_out(['ok' => true]);                       // honeypot filled → pretend success
    $ip = client_ip();
    if (!rate_ok('lead:' . $ip, 5, 600)) json_out(['error' => 'Too many submissions. Please try again later.'], 429);

    $form = (string)($d['form'] ?? '');
    if (!array_key_exists($form, LEAD_FORMS)) json_out(['error' => 'Unknown form'], 400);
    $name = trim((string)($d['name'] ?? '')); $email = trim((string)($d['email'] ?? ''));
    if (mb_strlen($name) < 2 || mb_strlen($name) > 120) json_out(['error' => 'Please enter your name'], 400);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 160) json_out(['error' => 'Please enter a valid email'], 400);
    if ($secret = cfg('turnstile.secret')) {
        $tok = (string)($d['cf-turnstile-response'] ?? '');
        $ok = false;
        if ($tok !== '') {
            $ctx = stream_context_create(['http' => ['method' => 'POST', 'header' => 'Content-Type: application/x-www-form-urlencoded', 'content' => http_build_query(['secret' => $secret, 'response' => $tok, 'remoteip' => $ip]), 'timeout' => 8]]);
            $r = @file_get_contents('https://challenges.cloudflare.com/turnstile/v0/siteverify', false, $ctx);
            $ok = $r && !empty(json_decode($r, true)['success']);
        }
        if (!$ok) json_out(['error' => 'Please complete the security check.'], 400);
    }
    $clip = fn($k, $n) => ($v = trim((string)($d[$k] ?? ''))) === '' ? null : mb_substr($v, 0, $n);
    $row = ['form' => $form, 'name' => $name, 'email' => $email, 'phone' => $clip('phone', 30), 'school' => $clip('school', 160), 'interest' => $clip('interest', 160),
        'message' => $clip('message', 4000), 'source_page' => $clip('source_page', 250), 'ip' => $ip, 'user_agent' => mb_substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 250)];
    try { $id = insert('leads', $row); } catch (Throwable $e) { error_log('lead insert failed: ' . $e->getMessage()); json_out(['error' => 'We could not save your request. Please email us directly.'], 500); }
    lead_alert($row + ['id' => $id]);
    json_out(['ok' => true]);
}

/** Emails the configured recipients (Admin → Content → Lead alerts). Uses PHP mail(), which Hostinger supports. */
function lead_alert(array $l): void {
    $to = array_values(array_filter(settings()['lead_alerts']['emails'] ?? [], fn($x) => filter_var($x, FILTER_VALIDATE_EMAIL)));
    if (!$to) return;
    $rows = ''; foreach (['form' => 'Form', 'name' => 'Name', 'email' => 'Email', 'phone' => 'Phone', 'school' => 'School', 'interest' => 'Interest', 'message' => 'Message', 'source_page' => 'Page'] as $k => $label)
        if (!empty($l[$k])) $rows .= '<tr><td style="padding:6px 12px;color:#556376">' . $label . '</td><td style="padding:6px 12px">' . nl2br(e((string)$l[$k])) . '</td></tr>';
    $html = '<h2>New lead from the EMI website</h2><table>' . $rows . '</table><p><a href="' . e(site_url('/admin/leads')) . '">Open in the admin panel</a></p>';
    $from = cfg('mail_from', 'no-reply@localhost');
    $headers = "MIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8\r\nFrom: EMI Website <$from>\r\nReply-To: " . str_replace(["\r", "\n"], '', $l['email']);
    try { @mail(implode(',', $to), '=?UTF-8?B?' . base64_encode('New website lead: ' . $l['name'] . ' (' . $l['form'] . ')') . '?=', $html, $headers); } catch (Throwable) {}
}

/** GET /api/{posts|services|gallery|settings} — read-only public feeds for integrations. */
function api_feed(string $what): never {
    header('Access-Control-Allow-Origin: *'); header('Cache-Control: public, max-age=60');
    $strip = fn(array $m) => ['url' => media_url($m), 'thumb' => thumb_url($m), 'caption' => $m['caption'], 'alt' => $m['alt'], 'category' => $m['category'], 'width' => $m['width'], 'height' => $m['height']];
    match ($what) {
        'posts' => json_out(array_map(fn($p) => ['slug' => $p['slug'], 'title' => $p['title'], 'excerpt' => $p['excerpt'], 'tag' => $p['tag'], 'author' => $p['author_name'], 'published_at' => $p['published_at'], 'cover' => $p['cover'] ? $strip($p['cover']) : null, 'url' => site_url('/insights/' . $p['slug'])], posts())),
        'services' => json_out(array_map(fn($s) => ['slug' => $s['slug'], 'group' => $s['group_id'], 'title' => $s['title'], 'summary' => $s['summary'], 'url' => site_url(is_service_visible_url($s))], services())),
        'gallery' => json_out(array_map($strip, gallery())),
        'settings' => json_out(['site' => settings()['site'], 'founded_year' => settings()['founded_year']]),
        default => json_out(['error' => 'Not found'], 404),
    };
}
