<?php
declare(strict_types=1);
/** Public site UI components — they return HTML strings (same markup the site CSS/JS was designed for). */

function art(string $k) { static $a = null; $a ??= json_decode((string)file_get_contents(__DIR__ . '/data/art.json'), true); return $a[$k] ?? ''; }
function icon(string $name, string $cls = ''): string {
    $p = art('ICON_PATHS'); $path = $p[$name] ?? $p['layers'] ?? '';
    return '<svg class="i ' . e($cls) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $path . '</svg>';
}
function img(?array $m, ?string $alt = null, string $sizes = '(max-width: 800px) 100vw, 50vw', bool $eager = false): string {
    if (!$m) return '';
    $full = media_url($m); $sm = thumb_url($m); $w = $m['width'] ?: 1600; $h = $m['height'] ?: 1200;
    $set = $m['thumb_path'] ? ' srcset="' . e($sm) . ' 720w, ' . e($full) . ' ' . $w . 'w"' : '';
    return '<img src="' . e($sm) . '"' . $set . ' sizes="' . e($sizes) . '" width="' . $w . '" height="' . $h . '" alt="' . e($alt ?? $m['alt'] ?? $m['caption'] ?? '') . '" loading="' . ($eager ? 'eager' : 'lazy') . '" decoding="async"' . ($eager ? ' fetchpriority="high"' : '') . '>';
}
function face(array $p, string $cls = 'face'): string {
    if (!empty($p['photo'])) { $m = $p['photo']; return '<img class="' . e($cls) . '" src="' . e(media_url($m)) . '" width="' . ($m['width'] ?: 480) . '" height="' . ($m['height'] ?: 480) . '" alt="' . e($p['name']) . '" loading="lazy" decoding="async">'; }
    $ini = strtoupper(implode('', array_map(fn($w) => mb_substr($w, 0, 1), array_slice(preg_split('/\s+/', trim(preg_replace('/^(Dr|Mr|Ms|Mrs)\.\s*/', '', $p['name']))), 0, 2))));
    return '<span class="' . e($cls) . ' ini" aria-hidden="true">' . e($ini) . '</span>';
}
function monogram(string $l): string {
    return '<div class="mono"><span>' . e($l) . '</span><svg viewBox="0 0 100 100" aria-hidden="true"><circle cx="50" cy="50" r="49" fill="none" stroke="#b48a4a" stroke-width=".6"/><circle cx="50" cy="50" r="44" fill="none" stroke="#b48a4a" stroke-width=".4" stroke-dasharray="1 3"/></svg></div>';
}
const CTA_LABEL = ['need' => 'Request a Need Based Analysis', 'nep' => 'Register for the NEP assessment', 'qe' => 'Enquire about Quality Enhancement', 'tmp' => 'Register for the programme', 'contact' => 'Request a consultation'];
const FORM_PAGE = ['need' => '/contact?form=need-analysis', 'nep' => '/contact?form=nep-assessment', 'qe' => '/contact?form=quality-enhancement', 'tmp' => '/contact?form=teacher-mentoring', 'contact' => '/contact'];
function cta_link(string $k, string $cls = 'btn brass', ?string $label = null): string {
    return '<a class="' . e($cls) . '" href="' . e(FORM_PAGE[$k] ?? '/contact') . '">' . e($label ?? CTA_LABEL[$k] ?? CTA_LABEL['contact']) . ' ' . icon('arrow') . '</a>';
}
function hero_bg(array $slides): string {
    $o = '<div class="hero-bg" aria-hidden="true">';
    foreach ($slides as $i => $m) {
        $o .= '<div class="slide' . ($i === 0 ? ' on' : '') . '">' . ($i === 0
            ? '<img src="' . e(media_url($m)) . '" alt="" width="1600" height="1200" decoding="async" fetchpriority="high">'
            : '<img data-src="' . e(media_url($m)) . '" alt="" width="1600" height="1200" decoding="async">') . '</div>';
    }
    return $o . '</div>';
}
/** Page banner. $lines/$lead may contain trusted inline <em>. $crumbs = [[label, url|null], …] */
function banner(array $lines, string $lead, array $crumbs, array $slides, string $cls = ''): string {
    $c = '<a href="/">Home</a>';
    foreach ($crumbs as [$l, $u]) $c .= '<span>/</span>' . ($u ? '<a href="' . e($u) . '">' . e($l) . '</a>' : '<span aria-current="page">' . e($l) . '</span>');
    $h = ''; foreach ($lines as $l) $h .= '<span class="ln"><span>' . $l . '</span></span>';
    return '<section class="banner ' . e($cls) . '">' . hero_bg($slides) . art('PATTERN_SVG') . '<div class="wrap"><nav class="crumb" aria-label="Breadcrumb">' . $c . '</nav><h1>' . $h . '</h1><p class="lead">' . e($lead) . '</p></div>' . art('LOGO_MARK_SVG') . '</section>';
}
function head(string $kicker, string $title, ?string $lead = null, bool $center = false): string {
    return '<div class="head' . ($center ? ' c' : '') . '" data-r><span class="kicker">' . e($kicker) . '</span><h2>' . $title . '</h2>' . ($lead ? '<p class="lead">' . e($lead) . '</p>' : '') . '</div>';
}
function intro_feature(string $kicker, string $heading, string $text, array $imgs, array $points = [], ?array $badge = null): string {
    $o = '<div class="ifeat"><div class="ifeat-media" data-r><figure class="im1">' . img($imgs[0] ?? null, '', '(max-width: 1000px) 90vw, 40vw') . '</figure><figure class="im2">' . img($imgs[1] ?? null, '', '(max-width: 1000px) 60vw, 25vw') . '</figure>';
    if ($badge) $o .= '<div class="ifeat-badge"><b>' . e($badge[0]) . '</b><span>' . e($badge[1]) . '</span></div>';
    $o .= '</div><div class="ifeat-copy"><span class="kicker" data-r>' . e($kicker) . '</span><h2 data-r>' . $heading . '</h2><p class="lead" data-r>' . e($text) . '</p>';
    if ($points) { $o .= '<ul class="ipoints" data-r>'; foreach ($points as $p) $o .= '<li>' . icon('check') . '<span>' . e($p) . '</span></li>'; $o .= '</ul>'; }
    return $o . '</div></div>';
}
function awards_strip(array $awards): string {
    $o = '<div class="awards">';
    foreach ($awards as $a) $o .= '<figure class="award" data-r>' . img($a['media'], $a['caption'] ?: $a['title'], '(max-width: 700px) 50vw, 20vw') . '<figcaption>' . e($a['title']) . '</figcaption></figure>';
    return $o . '</div>';
}
function fmt_month(?string $d): string { return $d ? date('F Y', strtotime($d)) : ''; }
function post_card(array $p, bool $big = false): string {
    return '<a class="pcard' . ($big ? ' big' : '') . '" href="/insights/' . e($p['slug']) . '" data-r><div class="pimg">' . img($p['cover'], $p['title'], '(max-width: 800px) 100vw, 33vw') . '</div><div class="pbody"><small>' . e($p['tag']) . ' · ' . e(fmt_month($p['published_at'])) . '</small><h3>' . e($p['title']) . '</h3><p>' . e($p['excerpt']) . '</p><span class="tlink">Read article ' . icon('arrow') . '</span></div></a>';
}
function founder_card(array $f): string {
    $x = '<p>' . e($f['bio'][0] ?? '') . '</p>';
    if ($f['awards']) { $x .= '<ul class="alist">'; foreach (array_slice($f['awards'], 0, 3) as $a) $x .= '<li>' . icon('star') . e($a) . '</li>'; $x .= '</ul>'; }
    elseif (!empty($f['bio'][1])) $x .= '<p>' . e($f['bio'][1]) . '</p>';
    return '<article class="fcard" data-r>' . face($f, 'fc-img') . '<div><h3>' . e($f['name']) . '</h3><span class="role">' . e($f['role']) . '</span>' . $x . '</div></article>';
}
function stat_item(int $n, string $label, ?int $since = null): string {
    return '<div class="stat"><b data-count="' . $n . '"' . ($since ? ' data-since="' . $since . '"' : '') . '>0<sup></sup></b><span>' . e($label) . '</span></div>';
}

/* ---------- lead forms (progressively enhanced by /assets/js/forms.js → POST /api/leads) ---------- */
const LEAD_FORMS = ['consultation' => 'Request a consultation', 'need-analysis' => 'Need Based Analysis', 'nep-assessment' => 'NEP Compliance Assessment registration',
    'teacher-mentoring' => 'Teacher Mentoring Program registration', 'quality-enhancement' => 'Quality Enhancement enquiry', 'contact' => 'General enquiry', 'join-us' => 'Join the EMI community'];
function lead_form(string $form = 'consultation', ?string $title = null, array $svcTitles = [], bool $change = false, bool $msg = true, string $id = ''): string {
    $uid = $id ?: 'lf-' . $form; $o = '';
    $o .= '<form class="form" id="' . e($uid) . '" data-lead-form data-form="' . e($form) . '" data-titles=\'' . e(json_encode(LEAD_FORMS)) . '\' novalidate><h3 data-ftitle>' . e($title ?? LEAD_FORMS[$form]) . '</h3>';
    if ($change) {
        $o .= '<div class="fl"><label for="' . $uid . '-t">I would like to</label><select id="' . $uid . '-t" data-ftype>';
        foreach (LEAD_FORMS as $k => $v) if ($k !== 'join-us') $o .= '<option value="' . e($k) . '"' . ($k === $form ? ' selected' : '') . '>' . e($v) . '</option>';
        $o .= '</select></div>';
    }
    $o .= '<div class="r2"><div class="fl"><label for="' . $uid . '-n">Name</label><input id="' . $uid . '-n" name="name" required maxlength="120" autocomplete="name"></div>'
        . '<div class="fl"><label for="' . $uid . '-s">' . ($form === 'join-us' ? 'Area of expertise' : 'School') . '</label><input id="' . $uid . '-s" name="school" maxlength="160" autocomplete="organization"></div></div>'
        . '<div class="r2"><div class="fl"><label for="' . $uid . '-e">Email</label><input id="' . $uid . '-e" name="email" type="email" required maxlength="160" autocomplete="email"></div>'
        . '<div class="fl"><label for="' . $uid . '-p">Phone</label><input id="' . $uid . '-p" name="phone" type="tel" maxlength="30" autocomplete="tel"></div></div>';
    if ($svcTitles && $form !== 'join-us') { $o .= '<div class="fl"><label for="' . $uid . '-i">Area of interest</label><select id="' . $uid . '-i" name="interest">'; foreach ($svcTitles as $s) $o .= '<option>' . e($s) . '</option>'; $o .= '</select></div>'; }
    if ($msg) $o .= '<div class="fl"><label for="' . $uid . '-m">Message</label><textarea id="' . $uid . '-m" name="message" maxlength="4000"></textarea></div>';
    $o .= '<input type="text" name="company_website" tabindex="-1" autocomplete="off" aria-hidden="true" style="position:absolute;left:-5000px">';
    if ($k = cfg('turnstile.site')) $o .= '<div class="cf-turnstile" data-sitekey="' . e($k) . '"></div>';
    return $o . '<button class="btn" type="submit">Send request</button><p class="fnote" role="alert" data-ferr style="color:#b3261e"></p><p class="fnote">We use your details only to respond to your enquiry.</p></form>'
        . '<div class="form" data-fdone hidden role="status"><h3>Thank you — we have received your request.</h3><p class="lead" style="font-size:1rem">Our team will get in touch with you shortly. For anything urgent, call or email us.</p></div>';
}

/* ---------- chrome ---------- */
const NAV = [['About', '/about'], ['Services', '/services'], ['Expert Councils', '/expert-councils'], ['KEY', '/key'], ['Insights', '/insights'], ['Media', '/media'], ['Contact', '/contact']];
function tel(string $p): string { return preg_replace('/\s/', '', $p); }
function site_header(string $active = ''): string {
    $g = groups(); $sv = services();
    $o = '<div class="prog"></div><div class="wipe"></div><header class="header"><div class="wrap bar"><a class="brand" href="/" aria-label="Educational Mentoring India — home">' . art('LOGO_HEAD_SVG') . '<span class="bname">Educational Mentoring <em>India</em></span></a><nav aria-label="Main"><ul class="links">';
    foreach (NAV as [$l, $h]) {
        $on = $active === $h ? ' on' : '';
        if ($h === '/services') {
            $o .= '<li><a class="l' . $on . '" href="' . $h . '">' . e($l) . ' <svg class="i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 9l6 6 6-6"/></svg></a><div class="mega"><div class="mega-in">';
            foreach ($g as $grp) { $o .= '<div><p class="h5">' . e($grp['title']) . '</p>'; foreach ($sv as $s) if ($s['group_id'] === $grp['id']) $o .= '<a href="' . e(is_service_visible_url($s)) . '">' . e($s['title']) . '</a>'; $o .= '</div>'; }
            $o .= '</div></div></li>';
        } else $o .= '<li><a class="l' . $on . '" href="' . $h . '">' . e($l) . '</a></li>';
    }
    $o .= '</ul></nav><a class="btn brass hd" href="/contact">Request a consultation</a><button class="burger" aria-label="Open menu" aria-expanded="false"><i></i><i></i></button></div></header><nav class="menu" aria-label="Mobile">';
    foreach (NAV as [$l, $h]) $o .= '<a href="' . $h . '">' . e($l) . '</a>';
    $o .= '<small>Services</small>'; foreach ($g as $grp) $o .= '<a class="sub" href="/services#' . e($grp['id']) . '">' . e($grp['title']) . '</a>';
    return $o . '</nav>';
}
function site_footer(): string {
    $site = settings()['site']; $g = groups();
    $o = '<footer class="footer"><div class="big" aria-hidden="true">EMI</div><div class="wrap"><div class="fg"><div><a class="brand foot" href="/" aria-label="Educational Mentoring India — home">' . art('LOGO_FOOT_SVG') . '</a>'
        . '<p style="margin-top:26px;max-width:38ch">' . e($site['tagline']) . '. A one-stop partner for K-12 schools across India — assessing, mentoring and transforming schools to meet the benchmarks set by the world.</p>'
        . '<div class="soc"><a href="' . e($site['linkedin']) . '" target="_blank" rel="noopener" aria-label="EMI on LinkedIn">' . icon('linkedin') . '</a></div></div><div><p class="h5">Explore</p><ul>';
    foreach (NAV as [$l, $h]) $o .= '<li><a href="' . $h . '">' . e($l) . '</a></li>';
    $o .= '<li><a href="/play-xploration">Play Xploration</a></li><li><a href="/join-us">Join us</a></li></ul></div><div><p class="h5">Services</p><ul>';
    foreach ($g as $grp) $o .= '<li><a href="/services#' . e($grp['id']) . '">' . e($grp['title']) . '</a></li>';
    $o .= '<li><a href="/nep-assessment">NEP Compliance Assessment</a></li></ul></div><div><p class="h5">Contact</p><ul><li><a href="mailto:' . e($site['email']) . '">' . e($site['email']) . '</a></li>';
    foreach ($site['phones'] as $p) if ($p) $o .= '<li><a href="tel:' . e(tel($p)) . '">' . e($p) . '</a></li>';
    return $o . '<li class="addr">' . e($site['address']) . '</li></ul></div></div><div class="fb"><span>© <span id="yr">' . date('Y') . '</span> Educational Mentoring India. All rights reserved.</span><span><a href="/privacy-policy">Privacy</a> &nbsp;·&nbsp; <a href="/terms">Terms</a> &nbsp;·&nbsp; <a href="/admin">Admin</a></span></div></div></footer>'
        . '<button class="up" aria-label="Back to top">' . icon('up') . '</button><div class="toast" role="status" aria-live="polite"></div><div class="cur" aria-hidden="true"></div>';
}
function cta_section(string $head = 'Begin with a <em>conversation.</em>', string $text = 'Tell us about your school. We listen first, assess honestly and shape a roadmap that fits your institution — and your ambitions.'): string {
    $site = settings()['site']; $titles = array_column(services(), 'title'); $ph = $site['phones'][0] ?? '';
    return '<section class="cta" id="consult"><div class="wrap cta-g"><div><span class="kicker" data-r>Partner with EMI</span><h2 data-r>' . $head . '</h2><p class="lead" data-r>' . e($text) . '</p>'
        . '<div class="contact-l" data-r><a href="mailto:' . e($site['email']) . '">' . icon('mail') . e($site['email']) . '</a><a href="tel:' . e(tel($ph)) . '">' . icon('phone') . e($ph) . '</a><a href="/contact?form=need-analysis">' . icon('search') . 'Request a Need Based Analysis</a></div></div>'
        . '<div data-r>' . lead_form('consultation', 'Request a consultation', $titles, false, false, 'cta-form') . '</div></div></section>';
}
function crumbs_ld(array $items): array {
    $i = 0; return ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => array_map(fn($x) => ['@type' => 'ListItem', 'position' => ++$i, 'name' => $x[0], 'item' => site_url($x[1])], $items)];
}

/** Full HTML document. $o: title, desc, canonical, active, ld[], og_image, body */
function layout(array $o): void {
    $st = settings(); $site = $st['site'];
    $title = !empty($o['title']) ? $o['title'] . ' | Educational Mentoring India' : 'School Consulting & NEP 2020 Assessment for K-12 | EMI';
    $desc = $o['desc'] ?? 'Educational Mentoring India is a one-stop K-12 school consulting partner — NEP 2020 assessment, teacher mentoring, quality and expert councils.';
    $org = ['@context' => 'https://schema.org', '@type' => 'EducationalOrganization', 'name' => $site['name'], 'slogan' => $site['tagline'], 'url' => site_url('/'), 'logo' => site_url('/emi-logo-square.png'),
        'email' => $site['email'], 'telephone' => $site['phones'][0] ?? '', 'sameAs' => [$site['linkedin']], 'founder' => array_map(fn($f) => ['@type' => 'Person', 'name' => $f['name']], founders()),
        'address' => ['@type' => 'PostalAddress', 'streetAddress' => 'Plot No. 1035, 1-4-879/68/1, Street No. 9, Bakaram, Gandhinagar', 'addressLocality' => 'Hyderabad', 'addressRegion' => 'Telangana', 'postalCode' => '500080', 'addressCountry' => 'IN']];
    $canon = isset($o['canonical']) ? site_url($o['canonical']) : null;
    $og = $o['og_image'] ?? site_url('/og-share.png');
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><html lang="en-IN" class="no-js"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . e($title) . '</title>'
        . '<meta name="description" content="' . e($desc) . '">' . ($canon ? '<link rel="canonical" href="' . e($canon) . '">' : '') . '<meta name="theme-color" content="#07162a">'
        . '<link rel="icon" href="/emi-crescents.svg" type="image/svg+xml"><link rel="apple-touch-icon" href="/emi-logo-square.png">'
        . '<meta property="og:site_name" content="Educational Mentoring India"><meta property="og:locale" content="en_IN"><meta property="og:type" content="' . e($o['og_type'] ?? 'website') . '"><meta property="og:title" content="' . e($title) . '"><meta property="og:description" content="' . e($desc) . '"><meta property="og:image" content="' . e($og) . '">' . ($canon ? '<meta property="og:url" content="' . e($canon) . '">' : '')
        . '<meta name="twitter:card" content="summary_large_image">'
        . '<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,600&family=Manrope:wght@400;500;600;700;800&display=swap">'
        . '<link rel="stylesheet" href="/assets/css/site.css?v=' . ASSET_V . '">';
    foreach (array_merge([$org], $o['ld'] ?? []) as $x) echo '<script type="application/ld+json">' . json_encode($x, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) . '</script>';
    echo '</head><body><a class="skip" href="#main">Skip to content</a>' . site_header($o['active'] ?? '') . '<main id="main">' . $o['body'] . '</main>' . site_footer();
    foreach (['https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js', 'https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/ScrollTrigger.min.js', 'https://cdn.jsdelivr.net/npm/lenis@1.1.13/dist/lenis.min.js'] as $s) echo '<script src="' . $s . '"></script>';
    if (cfg('turnstile.site')) echo '<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>';
    echo '<script src="/assets/js/app.js?v=' . ASSET_V . '"></script><script src="/assets/js/forms.js?v=' . ASSET_V . '"></script></body></html>';
}
