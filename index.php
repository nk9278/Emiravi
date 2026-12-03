<?php
declare(strict_types=1);
/** Front controller — every request that is not a real file lands here (see .htaccess). */
define('ASSET_V', '1');
require __DIR__ . '/app/core.php';
require __DIR__ . '/app/data.php';
require __DIR__ . '/app/ui.php';
require __DIR__ . '/app/site.php';
require __DIR__ . '/app/api.php';

$path = rawurldecode((string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
$path = '/' . trim(preg_replace('#/+#', '/', $path), '/');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    if ($path === '/admin' || str_starts_with($path, '/admin/')) { require __DIR__ . '/app/admin/router.php'; exit; }

    // legacy *.html addresses from the old static site
    if (preg_match('#^/(.+)\.html$#', $path, $m)) {
        $to = $m[1] === 'index' ? '/' : '/' . str_replace(['solutions', 'insights/'], ['services', 'insights/'], $m[1]);
        redirect($to, 301);
    }
    if ($path === '/api/leads') api_leads();
    if (preg_match('#^/api/(posts|services|gallery|settings)$#', $path, $m)) api_feed($m[1]);

    header('X-Content-Type-Options: nosniff'); header('X-Frame-Options: SAMEORIGIN'); header('Referrer-Policy: strict-origin-when-cross-origin');
    switch (true) {
        case $path === '/': page_home(); break;
        case $path === '/about': page_about(); break;
        case $path === '/services': page_services(); break;
        case (bool)preg_match('#^/services/([a-z0-9-]+)$#', $path, $m): page_service($m[1]); break;
        case $path === '/expert-councils': page_councils(); break;
        case $path === '/key': page_key(); break;
        case $path === '/insights': page_insights(); break;
        case (bool)preg_match('#^/insights/([a-z0-9-]+)$#', $path, $m): page_article($m[1]); break;
        case $path === '/media': page_media(); break;
        case $path === '/nep-assessment': page_nep(); break;
        case $path === '/contact': page_contact(); break;
        case $path === '/play-xploration': page_play(); break;
        case $path === '/join-us': page_join(); break;
        case $path === '/privacy-policy': page_legal('Privacy Policy', 'We collect only the information you send us through our website forms or email — such as your name, school, email and phone — and use it solely to respond to your enquiry. Your details are stored securely and are never sold. To request access to or deletion of your information, email us.', $path); break;
        case $path === '/terms': page_legal('Terms & Conditions', "The content on this website is provided for general information about Educational Mentoring India's services. All content is © Educational Mentoring India unless stated otherwise; articles first published in Brainfeed Magazine are reproduced with attribution. Services are governed by separate written agreements with each school.", $path); break;
        case $path === '/robots.txt':
            header('Content-Type: text/plain'); echo "User-agent: *\nAllow: /\nDisallow: /admin\nDisallow: /api/\nSitemap: " . site_url('/sitemap.xml') . "\n"; break;
        case $path === '/sitemap.xml':
            header('Content-Type: application/xml; charset=utf-8');
            $u = ['/', '/about', '/services', '/expert-councils', '/key', '/insights', '/media', '/nep-assessment', '/contact', '/play-xploration', '/join-us'];
            foreach (services() as $s) if (!$s['url_override']) $u[] = '/services/' . $s['slug'];
            foreach (posts() as $p) $u[] = '/insights/' . $p['slug'];
            echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
            foreach ($u as $x) echo '<url><loc>' . e(site_url($x)) . '</loc></url>';
            echo '</urlset>'; break;
        default: page_404();
    }
} catch (Throwable $e) {
    error_log($e);
    http_response_code(500);
    if (cfg('debug')) { echo '<pre style="padding:24px;font:14px monospace;white-space:pre-wrap">' . e((string)$e) . '</pre>'; exit; }
    echo '<!doctype html><meta charset="utf-8"><title>Temporarily unavailable</title><body style="font-family:system-ui;padding:60px;max-width:640px;margin:auto"><h1>We will be right back</h1><p>The website could not load this page just now. Please try again in a minute, or email us.</p></body>';
}
