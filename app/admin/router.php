<?php
declare(strict_types=1);
/** /admin front controller. */
require __DIR__ . '/lib.php';
require __DIR__ . '/pages.php';
require __DIR__ . '/content.php';
require __DIR__ . '/resources.php';

session_boot();
header('X-Robots-Tag: noindex, nofollow'); header('Cache-Control: no-store'); header('X-Frame-Options: SAMEORIGIN'); header('X-Content-Type-Options: nosniff');
$sub = '/' . trim(substr($path, 6), '/');   // $path is "/admin…"
$sub = $sub === '/' ? '/' : $sub;
$isPost = $method === 'POST';
if ($isPost) csrf_check();

try {
    // ---- public admin routes
    if ($sub === '/login') { admin_login($isPost); }
    if ($sub === '/setup') { admin_setup($isPost); }
    if ($sub === '/logout' && $isPost) { audit('logout', 'user', me()['id'] ?? null); $_SESSION = []; session_destroy(); redirect('/admin/login'); }

    require_login();

    if (str_starts_with($sub, '/api/')) { admin_api(substr($sub, 5), $isPost); }

    switch (true) {
        case $sub === '/': page_dashboard(); break;
        case $sub === '/account': page_account($isPost); break;

        case $sub === '/leads': require_perm('leads'); page_leads(); break;
        case $sub === '/leads/export': require_perm('leads'); leads_export(); break;
        case (bool)preg_match('#^/leads/(\d+)$#', $sub, $m): require_perm('leads'); page_lead((int)$m[1], $isPost); break;

        case $sub === '/posts': require_perm('content'); page_posts(); break;
        case $sub === '/posts/new': require_perm('content'); page_post_edit(0, $isPost); break;
        case (bool)preg_match('#^/posts/(\d+)$#', $sub, $m): require_perm('content'); page_post_edit((int)$m[1], $isPost); break;

        case $sub === '/media': require_perm('content'); admin_media_page(); break;
        case $sub === '/media/upload' && $isPost: require_perm('content'); media_upload(); break;
        case (bool)preg_match('#^/media/(\d+)$#', $sub, $m): require_perm('content'); page_media_edit((int)$m[1], $isPost); break;

        case $sub === '/hero': require_perm('content'); page_hero($isPost); break;
        case $sub === '/settings': require_perm('content'); page_settings($isPost); break;

        case (bool)preg_match('#^/r/([a-z_]+)$#', $sub, $m): require_perm('content'); res_list($m[1]); break;
        case (bool)preg_match('#^/r/([a-z_]+)/new$#', $sub, $m): require_perm('content'); res_edit($m[1], null, $isPost); break;
        case (bool)preg_match('#^/r/([a-z_]+)/([A-Za-z0-9_-]+)$#', $sub, $m): require_perm('content'); res_edit($m[1], $m[2], $isPost); break;

        case $sub === '/users': require_perm('admin'); page_users($isPost); break;
        case $sub === '/activity': require_perm('admin'); page_activity(); break;
        default: http_response_code(404); a_page('Not found', '<div class="empty"><h2>Page not found</h2><a class="btn" href="/admin">Back to dashboard</a></div>');
    }
} catch (PDOException $ex) {
    error_log('[emi-admin] ' . $ex->getMessage());
    if (str_starts_with($sub, '/api/')) json_out(['error' => 'Database error.'], 500);
    http_response_code(500);
    a_page('Error', '<div class="empty"><h2>Something went wrong</h2><p>' . (cfg('debug') ? e($ex->getMessage()) : 'The database rejected that request. Check your input and try again.') . '</p><a class="btn" href="javascript:history.back()">Go back</a></div>');
}
