<?php
declare(strict_types=1);
/** Auth, dashboard, leads, account, JSON API. */

/* ---------------------------------------------------------------- auth */
function auth_shell(string $title, string $body): never {
    header('Content-Type: text/html; charset=utf-8');
    echo a_head($title) . '<body class="authbody"><main class="auth"><div class="acard"><div class="alogo"><img src="/emi-logo-square.png" width="46" height="46" alt=""><div><b>Educational Mentoring India</b><small>Admin panel</small></div></div>';
    if ($f = flash()) echo '<div class="alert ' . ($f[1] === 'err' ? 'err' : 'ok') . '">' . e($f[0]) . '</div>';
    echo $body . '</div><p class="afoot"><a href="/">← Back to website</a></p></main></body></html>'; exit;
}
function admin_login(bool $isPost): never {
    if (me()) redirect('/admin');
    if ((int)val('SELECT COUNT(*) FROM users') === 0) redirect('/admin/setup');
    $email = '';
    if ($isPost) {
        $email = mb_strtolower(post_str('email', 190)); $pw = (string)($_POST['password'] ?? '');
        if (!rate_ok('login:' . client_ip(), 10, 900) || !rate_ok('loginu:' . sha1($email), 6, 900)) {
            flash('Too many attempts. Please wait 15 minutes and try again.', 'err');
        } else {
            $u = one('SELECT * FROM users WHERE email=? AND active=1', [$email]);
            $ok = password_verify($pw, $u['password_hash'] ?? '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG');
            if ($u && $ok) {
                session_regenerate_id(true); $_SESSION['uid'] = (int)$u['id'];
                exec_('UPDATE users SET last_login=? WHERE id=?', [now(), $u['id']]);
                if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) exec_('UPDATE users SET password_hash=? WHERE id=?', [password_hash($pw, PASSWORD_DEFAULT), $u['id']]);
                $GLOBALS['__me'] = null; audit('login', 'user', $u['id']);
                redirect('/admin');
            }
            audit('login_failed', 'user', null, $email);
            flash('Incorrect email or password.', 'err');
        }
    }
    auth_shell('Sign in', '<h1>Sign in</h1><p class="sub">Manage content, media and leads.</p><form method="post" autocomplete="on">' . csrf_field()
        . f_in('email', 'Email', $email, ['type' => 'email', 'req' => true, 'attrs' => ' autocomplete="username" autofocus']) . f_in('password', 'Password', '', ['type' => 'password', 'req' => true, 'attrs' => ' autocomplete="current-password"'])
        . '<button class="btn block">Sign in</button></form>');
}
function admin_setup(bool $isPost): never {
    if ((int)val('SELECT COUNT(*) FROM users') > 0) redirect('/admin/login');
    $name = $email = '';
    if ($isPost) {
        $name = post_str('name', 120); $email = mb_strtolower(post_str('email', 190)); $pw = (string)($_POST['password'] ?? ''); $err = '';
        if ($name === '') $err = 'Please enter your name.';
        elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $err = 'Enter a valid email address.';
        elseif (mb_strlen($pw) < 10) $err = 'Password must be at least 10 characters.';
        elseif ($pw !== (string)($_POST['password2'] ?? '')) $err = 'The two passwords do not match.';
        if (!$err) {
            $id = insert('users', ['email' => $email, 'name' => $name, 'password_hash' => password_hash($pw, PASSWORD_DEFAULT), 'role' => 'super_admin']);
            session_regenerate_id(true); $_SESSION['uid'] = $id; audit('setup', 'user', $id, 'first super admin');
            flash('Welcome! Your Super Admin account is ready.'); redirect('/admin');
        }
        flash($err, 'err');
    }
    auth_shell('Create admin', '<h1>Create your admin account</h1><p class="sub">This one-time page makes the first <b>Super Admin</b>. It disappears once an account exists.</p><form method="post">' . csrf_field()
        . f_in('name', 'Your name', $name, ['req' => true]) . f_in('email', 'Email', $email, ['type' => 'email', 'req' => true])
        . f_in('password', 'Password (min. 10 characters)', '', ['type' => 'password', 'req' => true, 'attrs' => ' minlength="10" autocomplete="new-password"']) . f_in('password2', 'Repeat password', '', ['type' => 'password', 'req' => true, 'attrs' => ' autocomplete="new-password"'])
        . '<button class="btn block">Create account</button></form>');
}
function page_account(bool $isPost): never {
    $u = me();
    if ($isPost) {
        $row = one('SELECT password_hash FROM users WHERE id=?', [$u['id']]); $new = (string)($_POST['new'] ?? '');
        if (post_str('_do') === 'profile') { $n = post_str('name', 120); if ($n !== '') { update('users', $u['id'], ['name' => $n]); flash('Profile updated.'); } else flash('Name is required.', 'err'); }
        elseif (!password_verify((string)($_POST['current'] ?? ''), $row['password_hash'])) flash('Your current password is incorrect.', 'err');
        elseif (mb_strlen($new) < 10) flash('New password must be at least 10 characters.', 'err');
        elseif ($new !== (string)($_POST['new2'] ?? '')) flash('The new passwords do not match.', 'err');
        else { update('users', $u['id'], ['password_hash' => password_hash($new, PASSWORD_DEFAULT)]); session_regenerate_id(true); audit('password', 'user', $u['id']); flash('Password changed.'); }
        redirect('/admin/account');
    }
    $b = '<div class="grid2"><div class="card"><h2>Profile</h2><form method="post">' . csrf_field() . '<input type="hidden" name="_do" value="profile">' . f_in('name', 'Name', $u['name'], ['req' => true]) . f_in('x', 'Email', $u['email'], ['attrs' => ' disabled']) . f_in('y', 'Role', str_replace('_', ' ', $u['role']), ['attrs' => ' disabled']) . '<button class="btn">Save profile</button></form></div>'
        . '<div class="card"><h2>Change password</h2><form method="post">' . csrf_field() . f_in('current', 'Current password', '', ['type' => 'password', 'req' => true, 'attrs' => ' autocomplete="current-password"'])
        . f_in('new', 'New password (min. 10)', '', ['type' => 'password', 'req' => true, 'attrs' => ' minlength="10" autocomplete="new-password"']) . f_in('new2', 'Repeat new password', '', ['type' => 'password', 'req' => true, 'attrs' => ' autocomplete="new-password"']) . '<button class="btn">Update password</button></form></div></div>';
    a_page('My account', $b);
}

/* ---------------------------------------------------------------- dashboard */
function svg_line(array $vals, array $labels): string {
    $W = 720; $H = 190; $pl = 30; $pb = 22; $pt = 10; $n = count($vals); $max = max(4, max($vals)); $max = (int)ceil($max / 4) * 4;
    $x = fn($i) => $pl + ($W - $pl - 8) * $i / max(1, $n - 1); $y = fn($v) => $pt + ($H - $pt - $pb) * (1 - $v / $max);
    $pts = []; foreach ($vals as $i => $v) $pts[] = round($x($i), 1) . ',' . round($y($v), 1);
    $s = '<svg viewBox="0 0 ' . $W . ' ' . $H . '" class="chart" role="img" aria-label="Leads per day, last 30 days">';
    for ($g = 0; $g <= 4; $g++) { $gy = round($y($max * $g / 4), 1); $s .= '<line x1="' . $pl . '" x2="' . ($W - 8) . '" y1="' . $gy . '" y2="' . $gy . '" class="grid"/><text x="' . ($pl - 6) . '" y="' . ($gy + 3) . '" text-anchor="end">' . ($max * $g / 4) . '</text>'; }
    $s .= '<polygon class="area" points="' . round($x(0), 1) . ',' . ($H - $pb) . ' ' . implode(' ', $pts) . ' ' . round($x($n - 1), 1) . ',' . ($H - $pb) . '"/><polyline class="ln" points="' . implode(' ', $pts) . '"/>';
    foreach ($vals as $i => $v) { $s .= '<circle cx="' . round($x($i), 1) . '" cy="' . round($y($v), 1) . '" r="' . ($v ? 3 : 1.5) . '" class="dot"><title>' . e($labels[$i]) . ': ' . $v . ' lead' . ($v === 1 ? '' : 's') . '</title></circle>'; }
    foreach ([0, 7, 14, 21, 29] as $i) $s .= '<text x="' . round($x($i), 1) . '" y="' . ($H - 6) . '" text-anchor="middle">' . e(date('j M', strtotime($labels[$i]))) . '</text>';
    return $s . '</svg>';
}
function kpi(string $label, $value, string $sub = '', string $href = '', string $tone = ''): string {
    $in = '<span class="kl">' . e($label) . '</span><b>' . e((string)$value) . '</b>' . ($sub ? '<span class="ks">' . e($sub) . '</span>' : '');
    return $href ? '<a class="kpi ' . $tone . '" href="' . e($href) . '">' . $in . '</a>' : '<div class="kpi ' . $tone . '">' . $in . '</div>';
}
function page_dashboard(): never {
    $b = '<div class="kpis">';
    if (can('leads')) {
        $tot = (int)val('SELECT COUNT(*) FROM leads'); $new = (int)val("SELECT COUNT(*) FROM leads WHERE status='new'");
        $w7 = (int)val('SELECT COUNT(*) FROM leads WHERE created_at >= ?', [date('Y-m-d H:i:s', strtotime('-7 days'))]); $p7 = (int)val('SELECT COUNT(*) FROM leads WHERE created_at >= ? AND created_at < ?', [date('Y-m-d H:i:s', strtotime('-14 days')), date('Y-m-d H:i:s', strtotime('-7 days'))]);
        $won = (int)val("SELECT COUNT(*) FROM leads WHERE status='won'"); $conv = $tot ? round($won * 100 / $tot, 1) : 0;
        $b .= kpi('Total leads', $tot, 'All time', '/admin/leads') . kpi('New · need follow-up', $new, $new ? 'Reply within 24h' : 'All caught up', '/admin/leads?status=new', $new ? 'warn' : '')
            . kpi('Last 7 days', $w7, $w7 >= $p7 ? '▲ ' . ($w7 - $p7) . ' vs previous week' : '▼ ' . ($p7 - $w7) . ' vs previous week') . kpi('Won', $won, $conv . '% conversion', '/admin/leads?status=won');
    }
    if (can('content')) {
        $pub = (int)val("SELECT COUNT(*) FROM posts WHERE status='published' OR (status='scheduled' AND published_at<=NOW())"); $dr = (int)val("SELECT COUNT(*) FROM posts WHERE status='draft'"); $sch = (int)val("SELECT COUNT(*) FROM posts WHERE status='scheduled' AND published_at>NOW()");
        $b .= kpi('Articles live', $pub, $dr . ' draft · ' . $sch . ' scheduled', '/admin/posts') . kpi('Media files', (int)val('SELECT COUNT(*) FROM media'), (int)val('SELECT COUNT(*) FROM media WHERE show_in_gallery=1') . ' in gallery', '/admin/media')
            . kpi('Services', (int)val('SELECT COUNT(*) FROM services WHERE published=1'), (int)val("SELECT COUNT(*) FROM services WHERE group_id LIKE '%curric%' AND published=1") . ' in curriculum', '/admin/r/services') . kpi('Experts', (int)val('SELECT COUNT(*) FROM experts WHERE published=1'), (int)val('SELECT COUNT(*) FROM councils') . ' councils', '/admin/r/experts');
    }
    $b .= '</div>';
    if (can('leads')) {
        $days = []; for ($i = 29; $i >= 0; $i--) $days[date('Y-m-d', strtotime("-$i days"))] = 0;
        foreach (all('SELECT DATE(created_at) d, COUNT(*) c FROM leads WHERE created_at >= ? GROUP BY DATE(created_at)', [date('Y-m-d 00:00:00', strtotime('-29 days'))]) as $r) if (isset($days[$r['d']])) $days[$r['d']] = (int)$r['c'];
        $byForm = all('SELECT form, COUNT(*) c FROM leads GROUP BY form ORDER BY c DESC'); $byStatus = array_column(all('SELECT status, COUNT(*) c FROM leads GROUP BY status'), 'c', 'status');
        $maxF = max(1, (int)($byForm[0]['c'] ?? 1)); $totS = max(1, array_sum($byStatus));
        $b .= '<div class="grid3"><div class="card span2"><div class="chead"><h2>Leads · last 30 days</h2><span class="mut">' . array_sum($days) . ' total</span></div>' . svg_line(array_values($days), array_keys($days)) . '</div>'
            . '<div class="card"><div class="chead"><h2>Pipeline</h2></div><div class="stack">';
        foreach (['new', 'contacted', 'qualified', 'won', 'lost', 'spam'] as $s) { $c = (int)($byStatus[$s] ?? 0); if ($c) $b .= '<i class="seg ' . $s . '" style="flex:' . $c . '" title="' . ucfirst($s) . ': ' . $c . '"></i>'; }
        $b .= '</div><ul class="legend">'; foreach (['new', 'contacted', 'qualified', 'won', 'lost', 'spam'] as $s) $b .= '<li><i class="seg ' . $s . '"></i>' . ucfirst($s) . '<b>' . (int)($byStatus[$s] ?? 0) . '</b></li>';
        $b .= '</ul></div></div><div class="grid2"><div class="card"><div class="chead"><h2>Leads by form</h2></div>';
        foreach ($byForm as $r) $b .= '<div class="hbar"><span>' . e(LEAD_FORMS[$r['form']] ?? $r['form']) . '</span><div><i style="width:' . round($r['c'] * 100 / $maxF) . '%"></i></div><b>' . $r['c'] . '</b></div>';
        if (!$byForm) $b .= '<p class="mut">No leads yet — they will appear here as soon as someone submits a form on the website.</p>';
        $b .= '</div><div class="card"><div class="chead"><h2>Latest leads</h2><a href="/admin/leads">View all</a></div>';
        $rows = all('SELECT id,name,school,form,status,created_at FROM leads ORDER BY id DESC LIMIT 7');
        $b .= $rows ? '<table class="tbl compact"><tbody>' : '<p class="mut">Nothing yet.</p>';
        foreach ($rows as $r) $b .= '<tr><td><a href="/admin/leads/' . $r['id'] . '"><b>' . e($r['name']) . '</b></a><small>' . e($r['school'] ?: (LEAD_FORMS[$r['form']] ?? $r['form'])) . '</small></td><td>' . badge($r['status']) . '</td><td class="mut r">' . e(time_ago($r['created_at'])) . '</td></tr>';
        $b .= $rows ? '</tbody></table>' : ''; $b .= '</div></div>';
    }
    if (can('admin')) {
        $act = all('SELECT a.*, u.name uname FROM audit_log a LEFT JOIN users u ON u.id=a.user_id ORDER BY a.id DESC LIMIT 8');
        $b .= '<div class="card"><div class="chead"><h2>Recent activity</h2><a href="/admin/activity">Full log</a></div><ul class="feed">';
        foreach ($act as $r) $b .= '<li><b>' . e($r['uname'] ?: 'System') . '</b> ' . e(str_replace('_', ' ', $r['action'])) . ' ' . e($r['entity']) . ($r['detail'] ? ' · <span class="mut">' . e(mb_substr($r['detail'], 0, 70)) . '</span>' : '') . '<span class="mut">' . e(time_ago($r['created_at'])) . '</span></li>';
        $b .= ($act ? '' : '<li class="mut">No activity yet.</li>') . '</ul></div>';
    }
    if (!can('leads') && !can('content')) $b .= '<div class="empty"><h2>Welcome</h2><p>Your account has no sections assigned yet.</p></div>';
    $b .= '<p class="mut small">Tip: the public site updates instantly when you save — no publishing step, except articles set to <i>Scheduled</i>.</p>';
    a_page('Dashboard', $b, '/admin');
}

/* ---------------------------------------------------------------- leads */
const LEAD_STATUS = ['new', 'contacted', 'qualified', 'won', 'lost', 'spam'];
function leads_where(): array {
    $w = ['1=1']; $a = [];
    if (($s = $_GET['status'] ?? '') && in_array($s, LEAD_STATUS, true)) { $w[] = 'l.status=?'; $a[] = $s; }
    if (($f = $_GET['form'] ?? '') !== '' && is_string($f)) { $w[] = 'l.form=?'; $a[] = $f; }
    if (($o = $_GET['owner'] ?? '') !== '' && ctype_digit((string)$o)) { $w[] = 'l.owner_id=?'; $a[] = (int)$o; }
    if (($q = trim((string)($_GET['q'] ?? ''))) !== '') { $w[] = '(l.name LIKE ? OR l.email LIKE ? OR l.phone LIKE ? OR l.school LIKE ? OR l.message LIKE ?)'; $lk = '%' . str_replace(['%', '_'], ['\%', '\_'], $q) . '%'; array_push($a, $lk, $lk, $lk, $lk, $lk); }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET['from'] ?? ''))) { $w[] = 'l.created_at >= ?'; $a[] = $_GET['from'] . ' 00:00:00'; }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET['to'] ?? ''))) { $w[] = 'l.created_at <= ?'; $a[] = $_GET['to'] . ' 23:59:59'; }
    return [implode(' AND ', $w), $a];
}
function page_leads(): never {
    [$w, $a] = leads_where(); $per = 25; $pg = max(1, (int)($_GET['page'] ?? 1));
    $total = (int)val("SELECT COUNT(*) FROM leads l WHERE $w", $a);
    $rows = all("SELECT l.*, u.name owner FROM leads l LEFT JOIN users u ON u.id=l.owner_id WHERE $w ORDER BY l.id DESC LIMIT $per OFFSET " . (($pg - 1) * $per), $a);
    $counts = array_column(all('SELECT status, COUNT(*) c FROM leads GROUP BY status'), 'c', 'status'); $all = array_sum($counts);
    $b = '<div class="tabs"><a href="/admin/leads" class="' . (empty($_GET['status']) ? 'on' : '') . '">All <b>' . $all . '</b></a>';
    foreach (LEAD_STATUS as $s) $b .= '<a href="/admin/leads' . qs(['status' => $s]) . '" class="' . (($_GET['status'] ?? '') === $s ? 'on' : '') . '">' . ucfirst($s) . ' <b>' . (int)($counts[$s] ?? 0) . '</b></a>';
    $b .= '</div><form class="filters" method="get"><input type="hidden" name="status" value="' . e((string)($_GET['status'] ?? '')) . '"><input type="search" name="q" value="' . e((string)($_GET['q'] ?? '')) . '" placeholder="Search name, email, phone, school…">'
        . '<select name="form"><option value="">All forms</option>';
    foreach (LEAD_FORMS as $k => $v) $b .= '<option value="' . e($k) . '"' . (($_GET['form'] ?? '') === $k ? ' selected' : '') . '>' . e($v) . '</option>';
    $b .= '</select><label class="dt">From <input type="date" name="from" value="' . e((string)($_GET['from'] ?? '')) . '"></label><label class="dt">To <input type="date" name="to" value="' . e((string)($_GET['to'] ?? '')) . '"></label><button class="btn sm">Filter</button><a class="btn ghost sm" href="/admin/leads">Reset</a>'
        . '<a class="btn ghost sm push" href="/admin/leads/export' . qs() . '">' . ai('download', 14) . ' Export CSV</a></form>';
    $b .= '<div class="card flush"><div class="tw"><table class="tbl"><thead><tr><th>Lead</th><th>Contact</th><th>Form</th><th>Status</th><th>Owner</th><th>Received</th></tr></thead><tbody>';
    foreach ($rows as $r) {
        $opts = ''; foreach (LEAD_STATUS as $s) $opts .= '<option' . ($s === $r['status'] ? ' selected' : '') . '>' . $s . '</option>';
        $b .= '<tr class="' . ($r['status'] === 'new' ? 'unread' : '') . '"><td><a href="/admin/leads/' . $r['id'] . '"><b>' . e($r['name']) . '</b></a><small>' . e($r['school'] ?: '—') . '</small></td><td>' . ($r['email'] ? '<a href="mailto:' . e($r['email']) . '">' . e($r['email']) . '</a>' : '') . '<small>' . e($r['phone'] ?: '') . '</small></td>'
            . '<td>' . e(LEAD_FORMS[$r['form']] ?? $r['form']) . '<small>' . e($r['interest'] ?: '') . '</small></td><td><select class="qs ' . e($r['status']) . '" data-lead="' . $r['id'] . '" aria-label="Status">' . $opts . '</select></td><td>' . e($r['owner'] ?: '—') . '</td><td title="' . e(fmt_date($r['created_at'])) . '">' . e(time_ago($r['created_at'])) . '</td></tr>';
    }
    if (!$rows) $b .= '<tr><td colspan="6" class="empty-row">No leads match. ' . ($all ? 'Try clearing the filters.' : 'They will show up here the moment someone fills in a form on your website.') . '</td></tr>';
    $b .= '</tbody></table></div></div>' . pager($total, $pg, $per, '/admin/leads' . qs());
    a_page('Leads', $b, '/admin/leads');
}
function csv_cell($v): string {
    $s = (string)$v;
    if ($s !== '' && strpos("=+-@\t\r", $s[0]) !== false) $s = "'" . $s;     // neutralise spreadsheet formulas
    return '"' . str_replace('"', '""', $s) . '"';
}
function leads_export(): never {
    [$w, $a] = leads_where();
    audit('export', 'leads', null, 'csv');
    header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="emi-leads-' . date('Y-m-d') . '.csv"');
    echo "\xEF\xBB\xBF" . implode(',', array_map('csv_cell', ['ID', 'Received', 'Form', 'Name', 'Email', 'Phone', 'School / area', 'Interest', 'Message', 'Status', 'Owner', 'Source page'])) . "\r\n";
    $st = q("SELECT l.*, u.name owner FROM leads l LEFT JOIN users u ON u.id=l.owner_id WHERE $w ORDER BY l.id DESC", $a);
    while ($r = $st->fetch()) echo implode(',', array_map('csv_cell', [$r['id'], $r['created_at'], LEAD_FORMS[$r['form']] ?? $r['form'], $r['name'], $r['email'], $r['phone'], $r['school'], $r['interest'], $r['message'], $r['status'], $r['owner'], $r['source_page']])) . "\r\n";
    exit;
}
function page_lead(int $id, bool $isPost): never {
    $l = one('SELECT l.*, u.name owner FROM leads l LEFT JOIN users u ON u.id=l.owner_id WHERE l.id=?', [$id]);
    if (!$l) { flash('That lead no longer exists.', 'err'); redirect('/admin/leads'); }
    if ($isPost) {
        $do = post_str('_do');
        if ($do === 'delete') { exec_('DELETE FROM leads WHERE id=?', [$id]); audit('delete', 'lead', $id, $l['name']); flash('Lead deleted.'); redirect('/admin/leads'); }
        if ($do === 'update') {
            $s = post_str('status'); $o = post_int_or_null('owner_id');
            if ($o && !val('SELECT id FROM users WHERE id=? AND active=1', [$o])) $o = null;
            if (in_array($s, LEAD_STATUS, true)) { update('leads', $id, ['status' => $s, 'owner_id' => $o]); audit('update', 'lead', $id, $s); flash('Lead updated.'); }
        }
        if ($do === 'note' && ($n = post_str('note', 4000)) !== '') { insert('lead_notes', ['lead_id' => $id, 'user_id' => me()['id'], 'note' => $n]); flash('Note added.'); }
        redirect('/admin/leads/' . $id);
    }
    $notes = all('SELECT n.*, u.name uname FROM lead_notes n LEFT JOIN users u ON u.id=n.user_id WHERE n.lead_id=? ORDER BY n.id DESC', [$id]);
    $team = ['' => 'Unassigned']; foreach (all("SELECT id,name FROM users WHERE active=1 AND role IN ('super_admin','sales') ORDER BY name") as $u) $team[$u['id']] = $u['name'];
    $wa = preg_replace('/\D/', '', (string)$l['phone']);
    $row = fn($k, $v) => '<div class="kv"><span>' . $k . '</span><div>' . $v . '</div></div>';
    $b = '<p><a href="/admin/leads">← All leads</a></p><div class="grid3"><div class="card span2"><div class="chead"><h2>' . e($l['name']) . '</h2>' . badge($l['status']) . '</div>'
        . $row('Email', $l['email'] ? '<a href="mailto:' . e($l['email']) . '">' . e($l['email']) . '</a>' : '—') . $row('Phone', $l['phone'] ? '<a href="tel:' . e($l['phone']) . '">' . e($l['phone']) . '</a>' . (strlen($wa) >= 10 ? ' · <a href="https://wa.me/' . e($wa) . '" target="_blank" rel="noopener">WhatsApp</a>' : '') : '—')
        . $row('School / area', e($l['school'] ?: '—')) . $row('Interested in', e($l['interest'] ?: '—')) . $row('Form', e(LEAD_FORMS[$l['form']] ?? $l['form'])) . $row('Message', $l['message'] ? '<div class="msg">' . nl2br(e($l['message'])) . '</div>' : '—')
        . $row('Received', e(fmt_date($l['created_at']))) . $row('Source page', e($l['source_page'] ?: '—')) . $row('IP / device', '<small class="mut">' . e($l['ip'] ?: '') . ' · ' . e(mb_substr((string)$l['user_agent'], 0, 90)) . '</small>')
        . '</div><div><div class="card"><h2>Follow-up</h2><form method="post">' . csrf_field() . '<input type="hidden" name="_do" value="update">' . f_sel('status', 'Status', array_combine(LEAD_STATUS, array_map('ucfirst', LEAD_STATUS)), $l['status']) . f_sel('owner_id', 'Owner', $team, (string)($l['owner_id'] ?? '')) . '<button class="btn block">Save</button></form></div>'
        . '<div class="card"><h2>Add a note</h2><form method="post">' . csrf_field() . '<input type="hidden" name="_do" value="note">' . f_ta('note', 'Internal note', '', ['rows' => 3, 'req' => true, 'max' => 4000]) . '<button class="btn block">Add note</button></form></div></div></div>'
        . '<div class="card"><h2>Notes &amp; history</h2><ul class="feed">';
    foreach ($notes as $n) $b .= '<li><div><b>' . e($n['uname'] ?: 'Someone') . '</b><div class="msg">' . nl2br(e($n['note'])) . '</div></div><span class="mut">' . e(fmt_date($n['created_at'])) . '</span></li>';
    $b .= ($notes ? '' : '<li class="mut">No notes yet.</li>') . '</ul></div><p>' . confirm_form('/admin/leads/' . $id, 'Delete lead', 'Delete this lead permanently? This cannot be undone.') . '</p>';
    a_page('Lead · ' . $l['name'], $b, '/admin/leads');
}

/* ---------------------------------------------------------------- JSON API */
function admin_api(string $ep, bool $isPost): never {
    switch ($ep) {
        case 'lead-status':
            require_perm('leads'); if (!$isPost) json_out(['error' => 'POST only'], 405);
            $id = (int)($_POST['id'] ?? 0); $s = post_str('status');
            if (!in_array($s, LEAD_STATUS, true) || !val('SELECT id FROM leads WHERE id=?', [$id])) json_out(['error' => 'Invalid lead or status'], 422);
            update('leads', $id, ['status' => $s]); audit('update', 'lead', $id, $s); json_out(['ok' => true, 'status' => $s, 'new' => (int)val("SELECT COUNT(*) FROM leads WHERE status='new'")]);
        case 'media':
            require_perm('content');
            $w = ['1=1']; $a = []; $kind = (string)($_GET['kind'] ?? '');
            if (in_array($kind, ['image', 'video', 'document'], true)) { $w[] = 'kind=?'; $a[] = $kind; }
            if (($q = trim((string)($_GET['q'] ?? ''))) !== '') { $w[] = '(title LIKE ? OR path LIKE ? OR category LIKE ?)'; $lk = '%' . str_replace(['%', '_'], ['\%', '\_'], $q) . '%'; array_push($a, $lk, $lk, $lk); }
            $pg = max(1, (int)($_GET['page'] ?? 1)); $per = 30; $tot = (int)val('SELECT COUNT(*) FROM media WHERE ' . implode(' AND ', $w), $a);
            $rows = all('SELECT id,kind,path,thumb_path,title,category FROM media WHERE ' . implode(' AND ', $w) . " ORDER BY id DESC LIMIT $per OFFSET " . (($pg - 1) * $per), $a);
            json_out(['items' => array_map(fn($m) => ['id' => (int)$m['id'], 'kind' => $m['kind'], 'title' => $m['title'] ?: basename($m['path']), 'thumb' => $m['kind'] === 'image' ? thumb_url($m) : null, 'url' => media_url($m)], $rows), 'more' => $pg * $per < $tot]);
        case 'upload':
            require_perm('content'); if (!$isPost || empty($_FILES['file'])) json_out(['error' => 'No file received'], 400);
            $r = save_upload($_FILES['file'], post_nullable('category', 60)); if (!$r['ok']) json_out(['error' => $r['error']], 422);
            $m = one('SELECT id,kind,path,thumb_path,title FROM media WHERE id=?', [$r['id']]);
            json_out(['ok' => true, 'item' => ['id' => (int)$m['id'], 'kind' => $m['kind'], 'title' => $m['title'], 'thumb' => $m['kind'] === 'image' ? thumb_url($m) : null, 'url' => media_url($m)]]);
        case 'media-gallery':
            require_perm('content'); if (!$isPost) json_out(['error' => 'POST only'], 405);
            $id = (int)($_POST['id'] ?? 0); $on = !empty($_POST['on']) ? 1 : 0;
            if (!val('SELECT id FROM media WHERE id=?', [$id])) json_out(['error' => 'Not found'], 404);
            update('media', $id, ['show_in_gallery' => $on]); json_out(['ok' => true, 'on' => $on]);
        case 'stats':
            $o = []; if (can('leads')) $o['leads'] = ['total' => (int)val('SELECT COUNT(*) FROM leads'), 'new' => (int)val("SELECT COUNT(*) FROM leads WHERE status='new'")];
            if (can('content')) $o['content'] = ['posts' => (int)val('SELECT COUNT(*) FROM posts'), 'media' => (int)val('SELECT COUNT(*) FROM media'), 'services' => (int)val('SELECT COUNT(*) FROM services')];
            json_out($o);
    }
    json_out(['error' => 'Unknown endpoint'], 404);
}
