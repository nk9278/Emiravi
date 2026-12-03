<?php
declare(strict_types=1);
/** Public page controllers. Each builds a body string and hands it to layout(). */

const METHOD = [['Understand', 'Listen first — your context, culture and community.'], ['Diagnose', 'Structured assessment of strengths and gaps.'], ['Design', 'A customised plan, not an off-the-shelf package.'], ['Implement', 'Hands-on mentoring alongside your team.'], ['Monitor', 'Track progress against clear milestones.'], ['Transform', 'Embed change so it lasts beyond the engagement.']];
const SITE_PAGES_META = [
    'about' => ['About', 'About Educational Mentoring India — our vision, mission and team of principals, academicians and specialists mentoring K-12 schools across India.'],
    'services' => ['Services', "Explore EMI's school services across assessment & quality, people & leadership, curriculum, technology and integrated programmes for K-12 schools."],
    'expert-councils' => ['Expert Councils', "Meet EMI's seven expert councils — specialists in special education, counselling, ECCE, quality, family engagement, EduSports and teacher development."],
    'key' => ['KEY Teacher Mentoring Program', 'KEY (Knowledge, Enrichment & You) by EMI: the 12-month Teacher Mentoring Program and webinars with leading educators. Register for the programme today.'],
    'insights' => ['Insights', "Articles by EMI's co-founder on NEP 2020, teacher wellbeing, 21st-century skills and global citizenship — published in Brainfeed Magazine and beyond."],
    'media' => ['Media & Awards', "Awards, conferences, teacher workshops and school programmes — photographs and press features from Educational Mentoring India's work with schools."],
    'nep-assessment' => ['NEP 2020 Compliance Assessment', "Is your school ready for NEP 2020? EMI's NEP Compliance Assessment covers 150 parameters across 8 themes, with a report and roadmap. Register now."],
    'contact' => ['Contact', 'Contact Educational Mentoring India in Hyderabad. Request a Need Based Analysis, register for the NEP assessment or speak with our team about your school.'],
];
function page_meta(string $k): array { [$t, $d] = SITE_PAGES_META[$k]; return ['title' => $t, 'desc' => $d, 'canonical' => '/' . $k]; }
function unique_experts(array $councils): int { $n = []; foreach ($councils as $c) foreach ($c['members'] as $m) $n[$m['name']] = 1; return count($n); }
function timeline(): string {
    $o = '<div class="tl"><div class="fill"></div>';
    foreach (METHOD as $i => [$t, $d]) $o .= '<div class="ts"><div class="dot">' . ($i + 1) . '</div><h3 class="h4">' . e($t) . '</h3><p>' . e($d) . '</p></div>';
    return $o . '</div>';
}

function page_home(): void {
    $st = settings(); $h = $st['home_hero']; $sv = services(); $gr = groups(); $co = councils(); $fo = founders(); $po = posts(3); $gal = gallery();
    $nba = service('need-based-analysis'); $qe = service('quality-enhancement');
    $years = max(1, (int)date('Y') - (int)$st['founded_year']); $experts = unique_experts($co);
    $field = array_values(array_filter($gal, fn($m) => $m['category'] === 'school-visits'));
    $mosaic = array_values(array_filter(array_merge([$field[3] ?? null, $field[1] ?? null], array_filter($gal, fn($m) => in_array($m['path'], ['media/kisa-workshop-2.webp', 'media/cop25-team-hps.webp', 'media/edmonton.webp'], true)))));
    $band = array_map(fn($s) => $s['title'], array_slice($sv, 0, 14));
    $lines = ''; foreach ($h['lines'] as $l) $lines .= '<span class="ln"><span>' . $l . '</span></span>';
    $sec = $h['secondary_cta'];
    $b = '<section class="hero">' . hero_bg(slides('home')) . '<div class="dots"></div><div class="grain"></div><div class="wrap hero-main"><div><span class="kicker">' . e($h['kicker']) . '</span><h1>' . $lines . '</h1><p class="lead">' . e($h['lead']) . '</p>'
        . '<div class="cta-row">' . cta_link($h['primary_cta'] ?: 'need', 'btn brass') . '<a class="btn ghost" href="' . e($sec['href']) . '">' . e($sec['label']) . '</a></div></div><div class="bp-wrap">' . art('BLUEPRINT_SVG') . '</div></div>'
        . '<div class="strip"><div class="wrap">' . stat_item($years, 'Years of EMI · Since ' . $st['founded_year'], (int)$st['founded_year']) . stat_item(count($sv), 'Services for schools') . stat_item(count($co), 'Expert councils') . stat_item(150, 'NEP parameters assessed') . '</div></div></section>';
    $b .= '<div class="band" aria-hidden="true"><div class="band-track">'; foreach (array_merge($band, $band) as $t) $b .= '<span>' . e($t) . '</span>'; $b .= '</div></div>';

    $b .= '<section class="sec paper"><div class="wrap">' . head('Recognition', 'Recognised for <em>excellence</em> in education.', "Awards received by EMI's co-founder, " . ($fo[0]['name'] ?? '') . ', for her contribution to school education in India and abroad.')
        . awards_strip(awards()) . '<div class="center" style="margin-top:44px" data-r><a class="tlink" href="/media">See all media ' . icon('arrow') . '</a></div></div></section>';

    $tt = testimonials();
    if ($tt) {
        $b .= '<section class="sec"><div class="wrap">' . head('Voices', 'What school leaders <em>say.</em>') . '<div class="qgrid">';
        foreach (array_slice($tt, 0, 3) as $t) $b .= '<figure class="qcard" data-r style="margin:0"><p style="font-size:1.02rem;color:var(--ink)">“' . e($t['quote']) . '”</p><figcaption style="margin-top:14px;font-weight:700;color:var(--ink)">' . e($t['name']) . '<span style="display:block;font-weight:500;color:var(--stone);font-size:.88rem">' . e(trim(($t['role'] ?? '') . ($t['school'] ? ', ' . $t['school'] : ''), ', ')) . '</span></figcaption></figure>';
        $b .= '</div></div></section>';
    }

    if ($nba) {
        $b .= '<section class="sec"><div class="wrap split"><div><span class="kicker" data-r>Need Based Analysis</span><h2 data-r>' . str_replace('Your plan', '<em>Your plan</em>', e($nba['headline'] ?? '')) . '</h2><p class="lead" data-r>' . e($nba['body'][0] ?? '') . '</p><p data-r>' . e($nba['body'][1] ?? '') . '</p>'
            . '<div class="cta-row" style="margin-top:34px" data-r>' . cta_link('need', 'btn') . '<a class="tlink" href="/services/need-based-analysis">How it works ' . icon('arrow') . '</a></div></div><div class="card recv" data-r><div class="sub">What you receive</div>';
        foreach ($nba['benefits'] as $x) $b .= '<div class="rv"><span>' . icon('check') . '</span><div><h3 class="h4">' . e($x['title']) . '</h3><p>' . e($x['text']) . '</p></div></div>';
        $b .= '</div></div></section>';
    }

    $b .= '<section class="sec soft"><div class="wrap">' . head('Services', 'One partner for <em>every</em> part of your school.', count($sv) . ' services in five groups. Choose one, or combine several into an integrated programme designed around your school.') . '<div class="ggrid">';
    foreach ($gr as $g) {
        $b .= '<a class="gcard" href="/services#' . e($g['id']) . '" data-r>' . icon($g['icon']) . '<h3>' . e($g['title']) . '</h3><p>' . e($g['description']) . '</p><ul>';
        foreach ($sv as $s) if ($s['group_id'] === $g['id']) $b .= '<li>' . e($s['title']) . '</li>';
        $b .= '</ul><span class="tlink">Explore ' . icon('arrow') . '</span></a>';
    }
    $b .= '</div></div></section>';

    $b .= '<section class="sec"><div class="wrap split"><div><span class="kicker" data-r>NEP Compliance</span><h2 data-r>Evaluate your school\'s <em>NEP 2020</em> readiness.</h2><p class="lead" data-r>EMI\'s NEP Compliance Assessment examines <b>150 parameters across 8 themes</b> — a structured evaluation, not a self-declaration — and ends in a clear report and a prioritised action plan.</p>'
        . '<div class="cta-row" style="margin-top:34px" data-r>' . cta_link('nep', 'btn') . '<a class="tlink" href="/nep-assessment">About the assessment ' . icon('arrow') . '</a></div></div><ol class="steps4 v" data-r>';
    foreach ([['Register', 'Fill in the registration form for your school.'], ['Assess', 'EMI reviews your practices against 150 parameters.'], ['Report', 'Detailed findings on strengths and gaps.'], ['Roadmap', 'A prioritised plan your team can act on.']] as [$t, $d]) $b .= '<li><h3 class="h4">' . $t . '</h3><p>' . $d . '</p></li>';
    $b .= '</ol></div></section>';

    $b .= '<section class="sec paper"><div class="wrap">' . head('Expert Councils', 'Seven councils of <em>practising</em> specialists.', "$experts principals, academicians, therapists, psychologists and educators — each council running awareness programmes for teachers and delivering services in its field.") . '<div class="cgrid">';
    foreach ($co as $c) {
        $faces = ''; foreach (array_slice(array_filter($c['members'], fn($m) => $m['photo']), 0, 4) as $m) $faces .= face($m, 'mini-face');
        $isq = $c['slug'] === 'quality-enhancement';
        $b .= '<div class="ccard" data-r>' . icon($c['icon']) . '<h3>' . e(str_replace(' Council', '', $c['title'])) . '</h3><p>' . e($isq && $qe ? $qe['summary'] : $c['description']) . '</p><div class="cfoot"><div class="faces">' . $faces . '<span class="count">' . count($c['members']) . ' experts</span></div>'
            . ($isq ? '<a class="tlink" href="/contact?form=quality-enhancement">Enquire ' . icon('arrow') . '</a>' : '<a class="tlink" href="/expert-councils#' . e($c['slug']) . '">Meet the council ' . icon('arrow') . '</a>') . '</div></div>';
    }
    $b .= '</div><div class="center" style="margin-top:44px" data-r><a class="btn out" href="/expert-councils">Meet all our experts ' . icon('arrow') . '</a></div></div></section>';

    $b .= '<section class="sec dark"><div class="wrap">' . head('How we work', 'Six disciplined steps from <em>insight</em> to lasting change.', null, true) . timeline() . '</div></section>';

    $b .= '<section class="sec" id="leadership"><div class="wrap">' . head('Leadership', 'Led by educators who are <em>in the field.</em>', "EMI's co-founders bring years of school leadership in India and abroad — and they continue to work alongside schools, teachers and leaders.") . '<div class="fgrid2">';
    foreach ($fo as $f) $b .= founder_card($f);
    $b .= '</div>';
    if ($field) {
        $b .= '<div class="field-head" data-r><h3>' . e($fo[1]['name'] ?? 'Our founders') . ' in the field</h3><a class="tlink" href="/media#school-visits">See all photos ' . icon('arrow') . '</a></div><div class="field">';
        foreach (array_slice($field, 0, 4) as $m) $b .= '<a class="fitem" href="/media#school-visits" data-r>' . img($m, null, '(max-width: 700px) 50vw, 25vw') . '<span>' . e(ucfirst(preg_replace('/^Tripta Tarunesh\s*[—-]\s*/u', '', (string)$m['caption']))) . '</span></a>';
        $b .= '</div>';
    }
    $b .= '</div></section>';

    $k = $st['key']; $fee = explode(' ', (string)$k['tmp_fee'], 2);
    $b .= '<section class="sec paper"><div class="wrap split"><div><span class="kicker" data-r>KEY · Teacher Mentoring Program</span><h2 data-r>Become a <em>future-ready</em> teacher in 12 months.</h2><p class="lead" data-r>Monthly CPD sessions with experienced academicians, orientation on the latest in education, and webinars with educators in India and abroad. NEP 2020 expects every teacher to complete at least 50 hours of CPD a year — this programme delivers ' . (int)$k['tmp_hours'] . '.</p>'
        . '<div class="cta-row" style="margin-top:34px" data-r>' . cta_link('tmp', 'btn') . '<a class="tlink" href="/key">About KEY ' . icon('arrow') . '</a></div></div><div class="tmp-facts" data-r><div><b>' . (int)$k['tmp_sessions'] . '</b><span>monthly sessions</span></div><div><b>' . (int)$k['tmp_hours'] . '</b><span>hours of CPD</span></div><div><b>' . e($fee[0]) . '</b><span>' . e($fee[1] ?? '') . '</span></div></div></div></section>';

    $b .= '<section class="sec"><div class="wrap">' . head('Insights', 'Perspectives for <em>school leaders.</em>') . '<div class="pgrid">';
    foreach ($po as $p) $b .= post_card($p);
    $b .= '</div><div class="center" style="margin-top:44px" data-r><a class="btn out" href="/insights">All articles ' . icon('arrow') . '</a></div></div></section>';

    $b .= '<section class="sec dark tight"><div class="wrap">' . head('In the field', 'Workshops, schools and <em>global</em> stages.') . '<div class="mosaic">';
    foreach ($mosaic as $i => $m) $b .= '<a href="/media" class="mz mz' . $i . '">' . img($m, null, '(max-width: 800px) 50vw, 25vw') . '</a>';
    $b .= '</div><div class="center" style="margin-top:40px" data-r><a class="tlink" href="/media">Visit the media gallery ' . icon('arrow') . '</a></div></div></section>' . cta_section();
    layout(['body' => $b, 'active' => '/']);
}

function page_about(): void {
    $st = settings(); $fo = founders(); $co = councils(); $im = media_by_paths(['media/tripta-teacher-workshop-group.webp', 'media/kisa-workshop-2.webp']);
    $WHY = [['layers', 'One-stop partner', 'Every need of the school ecosystem — from assessment to technology — under one roof.'], ['users', 'Teamwork, trust & accountability', "A culture focused on quality service and our clients' satisfaction."], ['book', 'Knowledge that flows', 'Training, information sharing and knowledge distribution at every level of your school.'], ['compass', 'A nationwide network', 'Associate consultants and experts across India, committed to long-term relationships.']];
    $TEAM = ['School Principals', 'Academicians', 'Project Consultants', 'Special Educators', 'Counsellors', 'Recruiters', 'Brand Specialists', 'Marketing Specialists'];
    $b = banner(['Partners in', 'your <em>growth.</em>'], "Educational Mentoring India is a team of highly qualified, trained and seasoned education professionals dedicated to one purpose: empowering every stakeholder in a school's ecosystem.", [['About', null]], slides('about'));
    $b .= '<section class="sec"><div class="wrap">' . intro_feature('Who we are', 'One partner for the <em>entire</em> school ecosystem.', 'We address the needs and concerns of everyone in education — school owners, principals, teachers, parents and students — and serve as a one-stop solution provider for the entire school ecosystem.',
        [$im['media/tripta-teacher-workshop-group.webp'] ?? null, $im['media/kisa-workshop-2.webp'] ?? null], ['School owners and management', 'Principals and teachers', 'Parents and students'], [(string)unique_experts($co), 'experts across 7 councils']);
    $b .= '<div class="chips" data-r><span class="chips-l">Our team includes</span>'; foreach ($TEAM as $t) $b .= '<span>' . e($t) . '</span>'; $b .= '</div></div></section>';
    $b .= '<section class="sec vm-sec"><div class="wrap vm"><div class="vmp vision" data-r><div class="vmi">' . icon('target') . '</div><span class="kicker">Our Vision</span><p>' . e($st['vision_mission']['vision']) . '</p></div><div class="vmp mission" data-r><div class="vmi">' . icon('rocket') . '</div><span class="kicker">Our Mission</span><p>' . e($st['vision_mission']['mission']) . '</p></div></div></section>';
    $b .= '<section class="sec dark"><div class="wrap">' . head('Why EMI', 'What makes us <em>different.</em>', 'We are dedicated to the personal and professional growth of individuals, and to the growth, efficiency and profitability of the schools we work with.') . '<div class="out-g">';
    foreach ($WHY as $i => [$ic, $t, $d]) $b .= '<div class="oc" data-r><span class="nn">0' . ($i + 1) . '</span>' . icon($ic) . '<h3>' . e($t) . '</h3><p>' . e($d) . '</p></div>';
    $b .= '</div></div></section><section class="sec paper" id="leadership"><div class="wrap">' . head('Leadership', 'Our <em>founders.</em>') . '<div class="lead-g">';
    foreach ($fo as $f) {
        $b .= '<div class="ldr" data-r>' . ($f['photo'] ? face($f, 'lphoto') : monogram((string)$f['initials'])) . '<div><h3>' . e($f['name']) . '</h3><span class="role">' . e($f['role']) . '</span>';
        foreach ($f['bio'] as $p) $b .= '<p>' . e($p) . '</p>';
        if ($f['awards']) { $b .= '<ul class="alist">'; foreach ($f['awards'] as $a) $b .= '<li>' . icon('star') . e($a) . '</li>'; $b .= '</ul>'; }
        $b .= '</div></div>';
    }
    $b .= '</div></div></section><section class="sec"><div class="wrap">' . head('Recognition', 'Awards and <em>recognition.</em>') . awards_strip(awards()) . '</div></section>';
    $b .= '<section class="sec dark"><div class="wrap">' . head('How we work', 'Our six-stage <em>methodology.</em>', null, true) . timeline() . '</div></section>' . cta_section();
    layout(array_merge(page_meta('about'), ['body' => $b, 'active' => '/about', 'ld' => [crumbs_ld([['Home', '/'], ['About', '/about']])]]));
}

function page_services(): void {
    $sv = services(); $gr = groups(); $sol = [];
    foreach ($sv as $s) {
        $g = array_values(array_filter($gr, fn($x) => $x['id'] === $s['group_id']))[0]['title'] ?? '';
        $sol[] = ['title' => $s['title'], 'cat' => $g, 'tag' => $s['summary'] ?? '', 'b' => array_slice($s['included'] ?: ['150 parameters across 8 themes', 'Detailed findings report', 'Prioritised action plan'], 0, 3), 'url' => is_service_visible_url($s),
            'icon' => '<svg class="i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round">' . (art('ICON_PATHS')[$s['icon']] ?? '') . '</svg>'];
    }
    $b = banner(['Services for every', 'part of your <em>school.</em>'], count($sv) . ' services in five groups — from assessment and quality to people, curriculum, technology and integrated programmes.', [['Services', null]], slides('services'));
    $b .= '<section class="sec"><div class="wrap"><div class="idx"><div class="idx-list">';
    foreach ($gr as $g) {
        $list = array_values(array_filter($sv, fn($s) => $s['group_id'] === $g['id']));
        $b .= '<div class="grp" id="' . e($g['id']) . '"><p class="h5"><span>' . e($g['title']) . '</span><span>' . str_pad((string)count($list), 2, '0', STR_PAD_LEFT) . '</span></p><p class="gdesc">' . e($g['description']) . '</p>';
        foreach ($list as $s) { $i = array_search($s, $sv, true); $b .= '<a class="row" data-i="' . $i . '" href="' . e(is_service_visible_url($s)) . '" data-r><span class="rn">' . str_pad((string)($i + 1), 2, '0', STR_PAD_LEFT) . '</span><h3 class="h4">' . e($s['title']) . '</h3>' . icon('arrow') . '</a>'; }
        $b .= '</div>';
    }
    $b .= '</div><aside class="pv" data-r aria-hidden="true"><div class="ghost"></div><div><span class="kicker pv-cat swap">—</span><h3 class="pv-t swap">—</h3><p class="pv-d swap"></p><ul class="pv-l swap"></ul></div><span class="tlink pv-a">View service ' . icon('arrow') . '</span></aside></div></div></section>'
        . '<script>window.SOL=' . json_encode($sol, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . ';</script>' . cta_section();
    layout(array_merge(page_meta('services'), ['body' => $b, 'active' => '/services', 'ld' => [crumbs_ld([['Home', '/'], ['Services', '/services']])]]));
}

function page_service(string $slug): void {
    $s = service($slug);
    if (!$s || $s['url_override']) { page_404(); return; }
    $gr = groups(); $sv = services(); $co = councils();
    $g = array_values(array_filter($gr, fn($x) => $x['id'] === $s['group_id']))[0] ?? ['id' => '', 'title' => ''];
    $rel = array_slice(array_values(array_filter($sv, fn($x) => $x['group_id'] === $s['group_id'] && $x['slug'] !== $s['slug'])), 0, 4);
    if (count($rel) < 2) { $rel = array_slice(array_merge($rel, array_filter($sv, fn($x) => $x['slug'] !== $s['slug'] && !in_array($x, $rel, true))), 0, 3); }
    $council = null; foreach ($co as $c) if ($c['service_slug'] === $s['slug']) $council = $c;
    $b = banner([e($s['title'])], (string)$s['headline'], [['Services', '/services'], [$g['title'], '/services#' . $g['id']], [$s['title'], null]], slides('services'));
    $b .= '<section class="sec"><div class="wrap detail"><div><span class="kicker" data-r>' . e($g['title'] . ($s['alignment'] ? ' · ' . $s['alignment'] : '')) . '</span><div class="sumcard" data-r><span class="sumicon">' . icon($s['icon']) . '</span><p>' . e($s['summary']) . '</p></div>';
    foreach ($s['body'] as $p) $b .= '<p class="lead body-p" data-r>' . e($p) . '</p>';
    if ($s['benefits']) { $b .= '<h2 class="h-sub" data-r>What your school gets</h2><div class="bgrid">'; foreach ($s['benefits'] as $i => $x) $b .= '<div class="bcard" data-r><span class="n">0' . ($i + 1) . '</span><h3 class="h4">' . e($x['title']) . '</h3><p>' . e($x['text']) . '</p></div>'; $b .= '</div>'; }
    $b .= '<div class="two" data-r><div><h2 class="h-sub">What\'s included</h2><ul class="ticks">'; foreach ($s['included'] as $x) $b .= '<li>' . icon('check') . e($x) . '</li>';
    $b .= '</ul></div><div><h2 class="h-sub">Who it\'s for</h2><ul class="ticks">'; foreach ($s['who'] as $x) $b .= '<li>' . icon('users') . e($x) . '</li>'; $b .= '</ul></div></div>';
    if ($council) {
        $faces = ''; foreach (array_slice(array_filter($council['members'], fn($m) => $m['photo']), 0, 5) as $m) $faces .= face($m, 'mini-face');
        $b .= '<div class="cbox" data-r><div><span class="kicker">Delivered by</span><h3>' . e($council['title']) . '</h3><p>' . count($council['members']) . ' specialists · ' . e($council['description']) . '</p></div><div class="faces">' . $faces . '</div><a class="btn out" href="/expert-councils#' . e($council['slug']) . '">Meet the experts ' . icon('arrow') . '</a></div>';
    }
    if ($s['faq']) { $b .= '<h2 class="h-sub" data-r>Frequently asked questions</h2><div class="faq" data-r>'; foreach ($s['faq'] as $f) $b .= '<details><summary>' . e($f['q']) . '</summary><p>' . e($f['a']) . '</p></details>'; $b .= '</div>'; }
    $b .= '</div><aside class="side" data-r>' . icon($s['icon']) . '<p class="h5" style="margin-top:22px">' . e($g['title']) . '</p><h3>Interested in ' . e($s['title']) . '?</h3><p>Tell us about your school and we will shape the right programme with you.</p>'
        . cta_link($s['cta'], 'btn brass') . ($s['cta'] !== 'contact' ? cta_link('contact', 'btn ghost', 'Speak with our team') : cta_link('need', 'btn ghost')) . '<p class="h5">Related services</p><div class="rel">';
    foreach ($rel as $x) $b .= '<a href="' . e(is_service_visible_url($x)) . '"><span>' . e($x['title']) . '</span><span>→</span></a>';
    $b .= '</div></aside></div></section>' . cta_section();
    $ld = [crumbs_ld([['Home', '/'], ['Services', '/services'], [$s['title'], '/services/' . $s['slug']]]), ['@context' => 'https://schema.org', '@type' => 'Service', 'name' => $s['title'], 'description' => $s['summary'], 'provider' => ['@type' => 'EducationalOrganization', 'name' => settings()['site']['name']], 'areaServed' => 'IN', 'serviceType' => $g['title']]];
    if ($s['faq']) $ld[] = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(fn($f) => ['@type' => 'Question', 'name' => $f['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']]], $s['faq'])];
    layout(['title' => $s['seo_title'] ?: $s['title'], 'desc' => mb_substr($s['seo_description'] ?: ($s['title'] . ': ' . $s['summary']), 0, 158), 'canonical' => '/services/' . $s['slug'], 'body' => $b, 'active' => '/services', 'ld' => $ld]);
}

function page_councils(): void {
    $co = councils(); $fo = founders(); $im = media_by_paths(['media/tripta-therapy-team.webp', 'media/jaipuria-mukta-sharma-1.webp']);
    $b = banner(['Our expert', '<em>councils.</em>'], 'EMI handholds schools in specialised fields through holistic services — conducting awareness programmes (capsule programmes for teachers) and providing services, led by experts in each domain.', [['Expert Councils', null]], slides('expert-councils'));
    $b .= '<section class="sec"><div class="wrap">' . intro_feature('Teacher mentors', 'Mentors who know the <em>classroom.</em>', 'Our programmes are conducted by mentors who are highly qualified and experienced academicians and educators, each specialised in their core area.',
        [$im['media/tripta-therapy-team.webp'] ?? null, $im['media/jaipuria-mukta-sharma-1.webp'] ?? null], ['Awareness programmes — capsule sessions for teachers', 'Hands-on services in every specialised field', 'Specialists from across India'], [(string)unique_experts($co), 'specialist mentors'])
        . '<h2 class="sr-only">Our founders</h2><div class="lead-g two-up" style="margin-top:60px">';
    foreach ($fo as $f) $b .= '<div class="ldr sm" data-r>' . ($f['photo'] ? face($f, 'lphoto') : monogram((string)$f['initials'])) . '<div><h3>' . e($f['name']) . '</h3><span class="role">' . e($f['role']) . '</span></div></div>';
    $b .= '</div><nav class="ctoc" data-r aria-label="Councils">'; foreach ($co as $c) $b .= '<a href="#' . e($c['slug']) . '">' . e(str_replace(' Council', '', $c['title'])) . '<span>' . count($c['members']) . '</span></a>';
    $b .= '</nav></div></section><div class="wrap councils">';
    foreach ($co as $c) {
        $b .= '<section class="council" id="' . e($c['slug']) . '"><div class="chead" data-r><div>' . icon($c['icon']) . '<h2>' . e($c['title']) . '</h2><p class="lead">' . e($c['description']) . '</p></div><div class="cmeta"><b>' . count($c['members']) . '</b><span>experts</span>'
            . ($c['service_slug'] ? '<a class="tlink" href="/services/' . e($c['service_slug']) . '">Related service ' . icon('arrow') . '</a>' : '') . '</div></div><div class="mgrid">';
        foreach ($c['members'] as $m) {
            $meta = implode(' · ', array_filter([$m['city'], $m['note']]));
            $b .= '<article class="mcard' . ($m['bio'] ? ' has-bio' : '') . '" data-r>' . face($m) . '<div><h3 class="h4">' . e($m['name']) . '</h3>' . ($meta ? '<span class="meta">' . e($meta) . '</span>' : '') . ($m['bio'] ? '<details class="bio"><summary>Read bio</summary><p>' . e($m['bio']) . '</p></details>' : '') . '</div></article>';
        }
        $b .= '</div></section>';
    }
    $b .= '</div>' . cta_section('Bring our experts to <em>your school.</em>');
    layout(array_merge(page_meta('expert-councils'), ['body' => $b, 'active' => '/expert-councils', 'ld' => [crumbs_ld([['Home', '/'], ['Expert Councils', '/expert-councils']])]]));
}

function web_card(array $w, bool $up = false): string {
    $v = $w['youtube_id']
        ? '<button class="yt" data-yt="' . e($w['youtube_id']) . '" aria-label="Play video: ' . e($w['title']) . '"><img src="https://i.ytimg.com/vi/' . e($w['youtube_id']) . '/hqdefault.jpg" alt="" loading="lazy" width="480" height="360"><span class="play">' . icon('youtube') . '</span></button>'
        : '<div class="yt none">' . icon('film') . '<span>' . ($up ? 'Coming soon' : 'Recording not available') . '</span></div>';
    return '<article class="web" data-r>' . $v . '<div class="wbody"><small>' . ($up ? 'Upcoming webinar' : 'Past webinar') . ' · ' . e($w['date_label']) . '</small><h3>' . e($w['title']) . '</h3><p class="spk">' . e($w['speaker']) . '</p><p>' . e($w['description']) . '</p>'
        . ($w['link'] ? '<a class="tlink" href="' . e($w['link']) . '" target="_blank" rel="noopener">' . ($up ? 'Register' : 'View on LinkedIn') . ' ' . icon('arrow') . '</a>' : '') . '</div></article>';
}
function page_key(): void {
    $st = settings(); $k = $st['key']; $wb = webinars(); $im = media_by_paths(['media/jaipuria-saloni-goel-2.webp', 'media/british-council-conference.webp']);
    $tmp = service('professional-development'); $fee = explode(' ', (string)$k['tmp_fee'], 2);
    $up = array_values(array_filter($wb, fn($w) => $w['event_at'] && strtotime($w['event_at']) > time())); $past = array_values(array_filter($wb, fn($w) => !in_array($w, $up, true)));
    $b = banner(['KEY — Knowledge,', 'Enrichment &amp; <em>You.</em>'], "EMI's initiative to unlock the potential that exists in education — through webinars with leading educators and our Teacher Mentoring Program.", [['KEY', null]], slides('key'));
    $b .= '<section class="sec"><div class="wrap">' . intro_feature('The Big Idea Series', 'Knowledge, Enrichment &amp; <em>You.</em>', (string)$k['intro'], [$im['media/jaipuria-saloni-goel-2.webp'] ?? null, $im['media/british-council-conference.webp'] ?? null], ['Webinars with leading educators', '12-month Teacher Mentoring Program', 'Best practices from India and abroad'], [(string)$k['tmp_hours'], 'CPD hours a year']) . '</div></section>';
    $b .= '<section class="sec paper" id="teacher-mentoring-program"><div class="wrap split top"><div><span class="kicker" data-r>Teacher Mentoring Program</span><h2 data-r>What does it take to be a <em>future-ready</em> teacher?</h2><p class="lead" data-r>A sense of responsibility and an open mind are just two of the many qualities a future-ready teacher needs. Schools want independent teachers who believe in self-growth and are comfortable organising their classes as per NEP 2020 — which requires a deep understanding of education policy.</p><h3 class="h-sub" data-r>Questions at the heart of the programme</h3><ul class="qlist" data-r>';
    foreach ($k['tmp_questions'] as $q) $b .= '<li>' . e($q) . '</li>';
    $b .= '</ul></div><div class="card tmp-card" data-r><div class="sub">12-month programme</div><h3 class="h4">Teacher Mentoring Program</h3><ul class="ticks">';
    foreach (array_slice($tmp['included'] ?? [], 0, 4) as $x) $b .= '<li>' . icon('check') . e($x) . '</li>';
    $b .= '</ul><div class="tmp-facts in"><div><b>' . (int)$k['tmp_sessions'] . '</b><span>sessions</span></div><div><b>' . (int)$k['tmp_hours'] . '</b><span>CPD hours</span></div><div><b>' . e($fee[0]) . '</b><span>' . e($fee[1] ?? '') . '</span></div></div><p class="fnote">Conducted by educators who are experts in their respective areas. Optional programmes are available by interest.</p>' . cta_link('tmp', 'btn') . '</div></div></section>';
    if ($up) { $b .= '<section class="sec"><div class="wrap">' . head('Upcoming', 'Join our next <em>webinar.</em>') . '<div class="webs">'; foreach ($up as $w) $b .= web_card($w, true); $b .= '</div></div></section>'; }
    $b .= '<section class="sec"><div class="wrap">' . head('Webinar archive', 'Conversations with <em>leading</em> educators.', 'Recordings and highlights from KEY webinars. Follow EMI on LinkedIn for upcoming events.') . '<div class="webs">'; foreach ($past as $w) $b .= web_card($w); $b .= '</div></div></section>' . cta_section('Bring KEY to <em>your teachers.</em>');
    $course = ['@context' => 'https://schema.org', '@type' => 'Course', 'name' => 'Teacher Mentoring Program', 'provider' => ['@type' => 'Organization', 'name' => $st['site']['name']], 'description' => 'A 12-month continuous professional development programme for school teachers.'];
    layout(array_merge(page_meta('key'), ['body' => $b, 'active' => '/key', 'ld' => [crumbs_ld([['Home', '/'], ['KEY', '/key']]), $course]]));
}

function page_insights(): void {
    $ps = posts(); $first = array_shift($ps);
    $b = banner(['Perspectives for', 'school <em>leaders.</em>'], 'Articles on NEP 2020, teacher wellbeing, 21st-century skills and global citizenship — several first published in Brainfeed Magazine.', [['Insights', null]], slides('insights'));
    $b .= '<section class="sec"><div class="wrap">' . ($first ? post_card($first, true) : '<p class="lead">New articles will appear here soon.</p>') . '<div class="pgrid" style="margin-top:34px">';
    foreach ($ps as $p) $b .= post_card($p);
    $b .= '</div></div></section>' . cta_section();
    layout(array_merge(page_meta('insights'), ['body' => $b, 'active' => '/insights', 'ld' => [crumbs_ld([['Home', '/'], ['Insights', '/insights']])]]));
}
function page_article(string $slug): void {
    $p = post($slug); if (!$p) { page_404(); return; }
    $others = array_slice(array_values(array_filter(posts(), fn($x) => $x['slug'] !== $p['slug'])), 0, 3); $fo = founders();
    $author = null; foreach ($fo as $f) if ($f['name'] === $p['author_name']) $author = $f; $author ??= $fo[0] ?? null;
    $words = count(array_filter(preg_split('/\s+/', strip_tags($p['content_html'])))); $slides = array_values(array_filter(array_merge([$p['cover']], array_map(fn($o) => $o['cover'], $others))));
    $b = '<section class="banner article-banner">' . hero_bg($slides) . art('PATTERN_SVG') . '<div class="wrap narrow"><nav class="crumb" aria-label="Breadcrumb"><a href="/">Home</a><span>/</span><a href="/insights">Insights</a></nav><span class="kicker" style="margin-top:26px">' . e($p['tag']) . '</span><h1><span class="ln"><span>' . e($p['title']) . '</span></span></h1><p class="meta-line">By ' . e($p['author_name']) . ' · ' . e(fmt_month($p['published_at'])) . ' · ' . max(2, (int)round($words / 220)) . ' min read</p></div></section>';
    $b .= '<article class="sec article"><div class="wrap narrow"><figure class="cover" data-r>' . img($p['cover'], $p['title'], '(max-width: 900px) 100vw, 820px', true) . '</figure>' . ($p['source'] ? '<p class="source">' . icon('book') . e($p['source']) . '</p>' : '')
        . '<div class="prose">' . clean_html($p['content_html']) . '</div>';
    if ($p['pdf'] || $p['pdf2']) { $b .= '<div class="dl">' . ($p['pdf'] ? '<a class="btn out" href="' . e(media_url($p['pdf'])) . '" target="_blank" rel="noopener">Read the original (PDF) ' . icon('arrow') . '</a>' : '') . ($p['pdf2'] ? '<a class="btn out" href="' . e(media_url($p['pdf2'])) . '" target="_blank" rel="noopener">' . e($p['pdf2_label'] ?: 'PDF') . ' ' . icon('arrow') . '</a>' : '') . '</div>'; }
    if ($author) $b .= '<div class="author" data-r>' . face($author, 'aphoto') . '<div><small>About the author</small><h3 class="h4">' . e($author['name']) . '</h3><p>' . e($author['role']) . ', Educational Mentoring India. ' . e($author['bio'][0] ?? '') . '</p></div></div>';
    $b .= '</div></article><section class="sec paper tight"><div class="wrap"><div class="head" data-r><span class="kicker">Keep reading</span><h2>More <em>insights.</em></h2></div><div class="pgrid">'; foreach ($others as $o) $b .= post_card($o);
    $b .= '</div></div></section>' . cta_section();
    $ld = [crumbs_ld([['Home', '/'], ['Insights', '/insights'], [$p['title'], '/insights/' . $p['slug']]]), ['@context' => 'https://schema.org', '@type' => 'Article', 'headline' => $p['title'], 'description' => $p['excerpt'], 'datePublished' => $p['published_at'], 'author' => ['@type' => 'Person', 'name' => $p['author_name']], 'publisher' => ['@type' => 'Organization', 'name' => settings()['site']['name']], 'image' => $p['cover'] ? site_url(media_url($p['cover'])) : null, 'mainEntityOfPage' => site_url('/insights/' . $p['slug'])]];
    layout(['title' => $p['seo_title'] ?: $p['title'], 'desc' => mb_substr($p['seo_description'] ?: (string)$p['excerpt'], 0, 158), 'canonical' => '/insights/' . $p['slug'], 'body' => $b, 'active' => '/insights', 'ld' => $ld, 'og_type' => 'article', 'og_image' => $p['cover'] ? site_url(media_url($p['cover'])) : null]);
}

function page_media(): void {
    $CATS = ['awards' => 'Awards & recognition', 'conferences' => 'Conferences & global engagement', 'training' => 'Teacher training & workshops', 'students' => 'Student programmes', 'school-visits' => 'School visits & reviews'];
    $gal = gallery(); $vid = gallery('video'); $press = array_values(array_filter(posts(), fn($p) => str_contains((string)$p['source'], 'Brainfeed')));
    $b = banner(['EMI in the', '<em>media.</em>'], 'Awards, conferences, teacher workshops and student programmes — moments from our work with schools in India and abroad.', [['Media', null]], slides('media'));
    $b .= '<section class="sec paper"><div class="wrap">' . head('Awards', 'Recognised for <em>excellence.</em>') . awards_strip(awards()) . '</div></section>';
    $b .= '<section class="sec"><div class="wrap">' . head('Gallery', 'Moments from the <em>field.</em>') . '<div class="ftabs" role="toolbar" aria-label="Filter photos"><button class="ftab on" data-f="all">All</button>';
    foreach ($CATS as $k => $l) if (array_filter($gal, fn($m) => $m['category'] === $k)) $b .= '<button class="ftab" data-f="' . e($k) . '" id="' . e($k) . '">' . e($l) . '</button>';
    $b .= '</div><div class="gallery">'; foreach ($gal as $m) $b .= '<figure class="gi" data-c="' . e($m['category']) . '"><a href="' . e(media_url($m)) . '" class="lb" data-cap="' . e($m['caption']) . '">' . img($m, null, '(max-width: 700px) 50vw, 33vw') . '</a><figcaption>' . e($m['caption']) . '</figcaption></figure>';
    $b .= '</div></div></section>';
    if ($vid) { $b .= '<section class="sec dark tight"><div class="wrap split"><div><span class="kicker" data-r>Video</span><h2 data-r>Training in <em>action.</em></h2><p class="lead" data-r>Glimpses of EMI training sessions with schools.</p></div><div>'; foreach ($vid as $v) $b .= '<figure class="vid" data-r><video controls preload="none" width="1156" height="867"><source src="' . e(media_url($v)) . '" type="video/mp4"></video><figcaption>' . e($v['caption'] ?: $v['title']) . '</figcaption></figure>'; $b .= '</div></div></section>'; }
    if ($press) { $b .= '<section class="sec"><div class="wrap">' . head('Press', 'Featured in <em>Brainfeed Magazine.</em>'); foreach ($press as $p) $b .= '<a class="post" href="/insights/' . e($p['slug']) . '" data-r><small>' . e($p['source']) . '</small><h3>' . e($p['title']) . '</h3>' . icon('arrow') . '</a>'; $b .= '</div></section>'; }
    $b .= '<div class="lightbox" role="dialog" aria-modal="true" aria-label="Photo viewer" hidden><button class="lb-x" aria-label="Close">×</button><button class="lb-p" aria-label="Previous">‹</button><figure><img alt="" width="1600" height="1067"><figcaption></figcaption></figure><button class="lb-n" aria-label="Next">›</button></div>' . cta_section();
    layout(array_merge(page_meta('media'), ['body' => $b, 'active' => '/media', 'ld' => [crumbs_ld([['Home', '/'], ['Media', '/media']])]]));
}

function page_nep(): void {
    $FAQ = [['Who should take part from our school?', 'The principal, academic heads and the coordinators responsible for early childhood, curriculum and assessment.'], ['What do we receive at the end?', 'A detailed report of strengths and development areas, and a prioritised roadmap for implementation.'], ["Can EMI help us implement the recommendations?", "Yes. EMI's services and expert councils cover every area of the assessment, from ECCE and assessment practice to teacher development and quality systems."]];
    $b = banner(['Is your school ready', 'for <em>NEP 2020?</em>'], 'To evaluate the NEP 2020 readiness of your school: a structured NEP Compliance Assessment with 150 parameters across 8 themes.', [['NEP Compliance Assessment', null]], slides('nep-compliance-assessment'));
    $b .= '<section class="sec"><div class="wrap split top"><div><span class="kicker" data-r>The assessment</span><h2 data-r>An honest view of where you <em>stand.</em></h2><p class="lead" data-r>NEP 2020 is changing how schools teach, assess and develop their people. EMI\'s NEP Compliance Assessment evaluates your school against <b>150 parameters across 8 themes</b> — a structured assessment rather than a self-declaration — and translates the results into a prioritised plan.</p>'
        . '<p data-r>We recommend involving the principal, academic heads and the coordinators responsible for early childhood, curriculum and assessment, so every theme is assessed accurately.</p><div class="cta-row" style="margin-top:34px" data-r>' . cta_link('contact', 'btn out', 'Speak with our team') . '</div></div><div data-r>' . lead_form('nep-assessment', 'Register your school for the assessment', array_column(services(), 'title'), false, true, 'nep-form') . '</div></div></section>';
    $b .= '<section class="sec paper"><div class="wrap">' . head('The process', 'Four steps to a <em>clear</em> roadmap.') . '<ol class="steps4">';
    foreach ([['Register', 'Fill in the registration form for your school.'], ['Assess', 'EMI reviews your practices against the 150 parameters.'], ['Report', 'You receive detailed findings — strengths and gaps.'], ['Roadmap', 'Results become a prioritised action plan.']] as [$t, $d]) $b .= '<li data-r><h3 class="h4">' . $t . '</h3><p>' . $d . '</p></li>';
    $b .= '</ol></div></section><section class="sec"><div class="wrap faq narrow">' . head('FAQ', 'Common <em>questions.</em>'); foreach ($FAQ as [$q, $a]) $b .= '<details><summary>' . e($q) . '</summary><p>' . e($a) . '</p></details>'; $b .= '</div></section>' . cta_section();
    $faq = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(fn($x) => ['@type' => 'Question', 'name' => $x[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $x[1]]], $FAQ)];
    layout(array_merge(page_meta('nep-assessment'), ['body' => $b, 'ld' => [crumbs_ld([['Home', '/'], ['NEP Compliance Assessment', '/nep-assessment']]), $faq]]));
}

function page_contact(): void {
    $s = settings()['site'];
    $QUICK = [['need-analysis', 'search', 'Need Based Analysis', "Tell us your school's needs and receive practical recommendations."], ['nep-assessment', 'target', 'NEP Compliance Assessment', 'Register your school for the 150-parameter assessment.'], ['quality-enhancement', 'shield', 'Quality Enhancement', 'Enquire about an audit or review of your school.'], ['teacher-mentoring', 'users', 'Teacher Mentoring Program', 'Register teachers for the 12-month programme.']];
    $b = banner(["Let's start a", '<em>conversation.</em>'], 'Tell us about your school. Choose what you would like to do, or send us a message and we will respond with next steps.', [['Contact', null]], slides('contact'));
    $b .= '<section class="sec paper tight"><div class="wrap">' . head('Quick forms', 'What would you like to <em>do?</em>') . '<div class="qgrid">';
    foreach ($QUICK as [$k, $ic, $t, $d]) $b .= '<a class="qcard" href="/contact?form=' . $k . '#consult-form" data-r>' . icon($ic) . '<h3>' . e($t) . '</h3><p>' . e($d) . '</p><span class="tlink">Open form ' . icon('arrow') . '</span></a>';
    $b .= '</div></div></section><section class="sec"><div class="wrap contact-g"><div><span class="kicker" data-r>Reach us</span><h2 style="margin:24px 0 40px" data-r>We would be glad to <em>hear</em> from you.</h2>'
        . '<div class="info" data-r>' . icon('mail') . '<div><b>Email</b><a href="mailto:' . e($s['email']) . '">' . e($s['email']) . '</a></div></div><div class="info" data-r>' . icon('phone') . '<div><b>Phone</b>';
    foreach (array_values(array_filter($s['phones'])) as $i => $p) $b .= ($i ? ' · ' : '') . '<a href="tel:' . e(tel($p)) . '">' . e($p) . '</a>';
    $b .= '</div></div><div class="info" data-r>' . icon('pin') . '<div><b>Address</b>' . e($s['address']) . '</div></div><iframe title="Map: EMI, Bakaram, Hyderabad" loading="lazy" class="map" src="https://maps.google.com/maps?q=Bakaram%2C%20Gandhinagar%2C%20Hyderabad%20500080&amp;output=embed"></iframe></div>'
        . '<div data-r>' . lead_form('contact', null, array_column(services(), 'title'), true, true, 'consult-form') . '</div></div></section>';
    layout(array_merge(page_meta('contact'), ['body' => $b, 'active' => '/contact', 'ld' => [crumbs_ld([['Home', '/'], ['Contact', '/contact']])]]));
}

function page_play(): void {
    $pil = [['compass', 'Exploration', 'Children ask the questions; adults design the learning environment.'], ['puzzle', 'Learning through Play', 'Play is the method of instruction — never a reward for finishing work.'], ['spark', 'Creativity', 'Open-ended materials where there is more than one right answer.'], ['search', 'Discovery', 'Assessment grounded in observing what children actually do.']];
    $b = banner(['Curiosity is the', 'first <em>curriculum.</em>'], 'Play Xploration brings exploration, creativity and discovery into early learning for preschools and the foundational stage.', [['Play Xploration', null]], slides('play-xploration'));
    $b .= '<section class="sec"><div class="wrap">' . head('Four pillars', 'How young children <em>really</em> learn.') . '<div class="out-g light">';
    foreach ($pil as $i => [$ic, $t, $d]) $b .= '<div class="oc" data-r><span class="nn">0' . ($i + 1) . '</span>' . icon($ic) . '<h3>' . e($t) . '</h3><p>' . e($d) . '</p></div>';
    $b .= '</div><div class="cbox" style="margin-top:60px" data-r><div><span class="kicker">Related</span><h3>Preschool Curriculum (ECCE)</h3><p>Play Xploration is part of EMI\'s NEP 2020-aligned, play-based approach to the early years.</p></div><a class="btn out" href="/services/preschool-ecce-curriculum">View the ECCE curriculum ' . icon('arrow') . '</a></div></div></section>' . cta_section('Bring Play Xploration to <em>your school.</em>');
    layout(['title' => 'Play Xploration', 'desc' => 'Play Xploration brings exploration, creativity and discovery into early learning for preschools and the foundational stage.', 'canonical' => '/play-xploration', 'body' => $b, 'ld' => [crumbs_ld([['Home', '/'], ['Play Xploration', '/play-xploration']])]]);
}
function page_join(): void {
    $b = banner(['Join the EMI', '<em>community.</em>'], 'Passionate about school education? Tell us about your expertise and how you would like to contribute.', [['Join us', null]], slides('join-us'))
        . '<section class="sec"><div class="wrap narrow">' . lead_form('join-us', 'Tell us about yourself', [], false, true, 'join-form') . '</div></section>';
    layout(['title' => 'Join us', 'desc' => 'Join the Educational Mentoring India community of school education experts.', 'canonical' => '/join-us', 'body' => $b]);
}
function page_legal(string $title, string $text, string $path): void {
    $b = banner([str_replace('&', '&amp;', $title)], 'Last updated: please set before launch.', [[$title, null]], slides('default')) . '<section class="sec"><div class="wrap narrow"><p class="lead">' . e($text) . '</p><p class="fnote" style="margin-top:24px">Draft text — please have this reviewed by your legal advisor before launch.</p></div></section>';
    layout(['title' => $title, 'canonical' => $path, 'body' => $b]);
}
function page_404(): void {
    http_response_code(404);
    layout(['title' => 'Page not found', 'body' => '<section class="banner" style="min-height:100svh;display:grid;align-items:center">' . art('PATTERN_SVG') . '<div class="wrap"><h1><span class="ln"><span><em>404</em></span></span></h1><p class="lead">This page could not be found. Let us take you back to where the work happens.</p><div style="margin-top:36px"><a class="btn brass" href="/">Back to home →</a></div></div></section>']);
}
