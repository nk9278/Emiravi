<?php
declare(strict_types=1);
/** Bootstrap: config, database, helpers, sessions and authentication. */
define('ROOT', dirname(__DIR__));
define('UPLOAD_DIR', ROOT . '/uploads');

$CONFIG = is_file(ROOT . '/config.php') ? require ROOT . '/config.php' : (is_file(ROOT . '/config.sample.php') ? require ROOT . '/config.sample.php' : []);
function cfg(string $path, $default = null) {
    global $CONFIG; $v = $CONFIG;
    foreach (explode('.', $path) as $k) { if (!is_array($v) || !array_key_exists($k, $v)) return $default; $v = $v[$k]; }
    return $v;
}
date_default_timezone_set(cfg('timezone', 'Asia/Kolkata'));
mb_internal_encoding('UTF-8');
error_reporting(E_ALL);
ini_set('display_errors', cfg('debug') ? '1' : '0');
ini_set('log_errors', '1');

/* ---------------------------------------------------------------- database (PDO, prepared statements only) */
function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $c = cfg('db');
    $pdo = new PDO("mysql:host={$c['host']};port={$c['port']};dbname={$c['name']};charset=utf8mb4", $c['user'], $c['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->exec("SET time_zone = '" . date('P') . "'");
    return $pdo;
}
function q(string $sql, array $args = []): PDOStatement { $st = db()->prepare($sql); $st->execute($args); return $st; }
function all(string $sql, array $args = []): array { return q($sql, $args)->fetchAll(); }
function one(string $sql, array $args = []): ?array { $r = q($sql, $args)->fetch(); return $r === false ? null : $r; }
function val(string $sql, array $args = []) { $r = q($sql, $args)->fetchColumn(); return $r === false ? null : $r; }
function exec_(string $sql, array $args = []): int { return q($sql, $args)->rowCount(); }
function insert_id(): int { return (int)db()->lastInsertId(); }
/** INSERT ... from an assoc array; returns the new id. */
function insert(string $table, array $row): int {
    $cols = array_keys($row);
    q("INSERT INTO `$table` (`" . implode('`,`', $cols) . "`) VALUES (" . implode(',', array_fill(0, count($cols), '?')) . ")", array_values($row));
    return insert_id();
}
function update(string $table, int|string $id, array $row, string $pk = 'id'): void {
    $set = implode(',', array_map(fn($c) => "`$c`=?", array_keys($row)));
    q("UPDATE `$table` SET $set WHERE `$pk`=?", [...array_values($row), $id]);
}
function jdec(?string $s, $default = []) { if ($s === null || $s === '') return $default; $v = json_decode($s, true); return $v === null ? $default : $v; }
function jenc($v): string { return json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); }

/* ---------------------------------------------------------------- helpers */
function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function site_url(string $p = ''): string { return rtrim((string)cfg('site_url', ''), '/') . $p; }
function redirect(string $to, int $code = 302): never { header('Location: ' . $to, true, $code); exit; }
function json_out($data, int $code = 200): never {
    http_response_code($code); header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit;
}
function slugify(string $s): string {
    $s = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s) ?: $s), '-'));
    return $s !== '' ? substr($s, 0, 100) : 'item';
}
function client_ip(): string { return substr($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0', 0, 45); }
function is_https(): bool { return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'); }
function now(): string { return date('Y-m-d H:i:s'); }
function fmt_date(?string $d, string $f = 'd M Y, H:i'): string { return $d ? date($f, strtotime($d)) : ''; }
function time_ago(?string $d): string {
    if (!$d) return ''; $s = time() - strtotime($d);
    return match (true) { $s < 60 => 'just now', $s < 3600 => floor($s / 60) . ' min ago', $s < 86400 => floor($s / 3600) . ' h ago', $s < 2592000 => floor($s / 86400) . ' d ago', default => date('d M Y', strtotime($d)) };
}
function bytes_h(int $b): string { return $b >= 1048576 ? round($b / 1048576, 1) . ' MB' : max(1, round($b / 1024)) . ' KB'; }

/** Allow-list HTML sanitiser for editor content (DOM based; no external library needed). */
function clean_html(string $html, array $tags = ['h2','h3','h4','p','ul','ol','li','blockquote','cite','strong','b','em','i','a','br','img','figure','figcaption','hr']): string {
    if (trim($html) === '') return '';
    $doc = new DOMDocument('1.0', 'UTF-8');
    libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="UTF-8"><div id="root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    $allowAttr = ['a' => ['href', 'target', 'rel'], 'img' => ['src', 'alt', 'width', 'height', 'loading']];
    $walk = function (DOMNode $n) use (&$walk, $tags, $allowAttr) {
        foreach (iterator_to_array($n->childNodes) as $c) {
            if ($c instanceof DOMElement) {
                $t = strtolower($c->tagName);
                if (!in_array($t, $tags, true)) {                         // unwrap disallowed element (drop scripts/styles entirely)
                    if (in_array($t, ['script', 'style', 'iframe', 'object', 'embed', 'form', 'noscript'], true)) { $n->removeChild($c); continue; }
                    $walk($c); while ($c->firstChild) $n->insertBefore($c->firstChild, $c); $n->removeChild($c); continue;
                }
                foreach (iterator_to_array($c->attributes) as $a) {
                    $ok = in_array($a->name, $allowAttr[$t] ?? [], true);
                    if ($ok && in_array($a->name, ['href', 'src'], true) && !preg_match('#^(https?://|mailto:|tel:|/|\#)#i', trim($a->value))) $ok = false;
                    if (!$ok) $c->removeAttribute($a->name);
                }
                if ($t === 'a' && $c->hasAttribute('href')) $c->setAttribute('rel', 'noopener');
                $walk($c);
            }
        }
    };
    $root = $doc->getElementById('root'); $walk($root);
    $out = ''; foreach ($root->childNodes as $c) $out .= $doc->saveHTML($c);
    return trim($out);
}

/* ---------------------------------------------------------------- sessions, CSRF, flash */
function session_boot(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    session_name('emi_admin');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => is_https(), 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
}
function csrf(): string { session_boot(); return $_SESSION['csrf'] ??= bin2hex(random_bytes(24)); }
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . e(csrf()) . '">'; }
function csrf_check(): void {
    session_boot();
    $t = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF'] ?? '';
    if (!is_string($t) || !hash_equals($_SESSION['csrf'] ?? '', $t)) {
        if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'json') || str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/admin/api')) json_out(['error' => 'Your session expired. Please reload the page.'], 419);
        http_response_code(419); exit('Session expired — go back, reload the page and try again.');
    }
}
function flash(?string $msg = null, string $type = 'ok'): ?array {
    session_boot();
    if ($msg !== null) { $_SESSION['flash'] = [$msg, $type]; return null; }
    $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f;
}

/* ---------------------------------------------------------------- authentication & roles */
function me(): ?array {
    static $u = false;
    if ($u !== false) return $u;
    session_boot();
    $id = $_SESSION['uid'] ?? null;
    return $u = $id ? one('SELECT id,email,name,role FROM users WHERE id=? AND active=1', [$id]) : null;
}
function can(string $perm): bool {
    $r = me()['role'] ?? '';
    return match ($perm) { 'content' => in_array($r, ['super_admin', 'editor'], true), 'leads' => in_array($r, ['super_admin', 'sales'], true), 'admin' => $r === 'super_admin', default => false };
}
function require_login(): array { $u = me(); if (!$u) { if (str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/admin/api')) json_out(['error' => 'Please sign in again.'], 401); redirect('/admin/login'); } return $u; }
function require_perm(string $perm): array {
    $u = require_login();
    if (!can($perm)) { if (str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/admin/api')) json_out(['error' => 'You do not have permission for this.'], 403); http_response_code(403); admin_forbidden(); exit; }
    return $u;
}
function audit(string $action, string $entity, $id = null, ?string $detail = null): void {
    try { insert('audit_log', ['user_id' => me()['id'] ?? ($_SESSION['uid'] ?? null), 'action' => $action, 'entity' => $entity, 'entity_id' => $id === null ? null : (string)$id, 'detail' => $detail ? mb_substr($detail, 0, 480) : null, 'ip' => client_ip()]); } catch (Throwable) {}
}
/** Simple DB-backed rate limit: returns false when $max hits in $windowSec have been exceeded. */
function rate_ok(string $bucket, int $max, int $windowSec): bool {
    $bucket = substr($bucket, 0, 80);
    $r = one('SELECT hits, window_start FROM rate_limit WHERE bucket=?', [$bucket]);
    if (!$r || strtotime($r['window_start']) < time() - $windowSec) { q('REPLACE INTO rate_limit (bucket,hits,window_start) VALUES (?,1,?)', [$bucket, now()]); return true; }
    if ((int)$r['hits'] >= $max) return false;
    q('UPDATE rate_limit SET hits=hits+1 WHERE bucket=?', [$bucket]); return true;
}
