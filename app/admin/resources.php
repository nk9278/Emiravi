<?php
declare(strict_types=1);
/** Config-driven CRUD for services, groups, founders, experts, councils, awards, webinars, testimonials + users & activity. */

function icon_names(): array {
    static $n = null;
    return $n ??= array_values(array_filter(array_keys((json_decode((string)file_get_contents(dirname(__DIR__) . '/data/art.json'), true)['ICON_PATHS'] ?? [])), fn($k) => !in_array($k, ['arrow', 'check', 'up', 'linkedin', 'instagram', 'facebook', 'youtube', 'search', 'mail', 'phone', 'pin'], true)));
}
function icon_opts(): array { $o = []; foreach (icon_names() as $n) $o[$n] = $n; return $o; }
function group_opts(): array { return array_column(all('SELECT id,title FROM service_groups ORDER BY position,title'), 'title', 'id'); }

function res_defs(): array {
    $pub = ['published', 'bool', 'Published (visible on the website)', 'default' => 1];
    return [
        'services' => ['label' => 'Services & curriculum', 'one' => 'service', 'table' => 'services', 'order' => 'group_id, position, id', 'search' => 'title', 'slug' => 'title',
            'filter' => ['group_id', 'Group', 'group_opts'], 'cols' => ['title' => 'Service', 'group_id' => 'Group', 'position' => 'Order', 'published' => 'Status'],
            'intro' => 'Services are grouped. The <b>Curriculum &amp; Learning</b> group holds your curriculum programmes — filter by it to manage them.',
            'fields' => [['title', 'text', 'Title', 'req' => 1, 'max' => 190], ['slug', 'slug', 'URL slug', 'hint' => 'Auto-generated from the title if empty.'], ['group_id', 'select', 'Group', 'opts' => 'group_opts'], ['icon', 'select', 'Icon', 'opts' => 'icon_opts'],
                ['headline', 'text', 'Headline (sub-title)', 'max' => 255], ['summary', 'textarea', 'Summary (cards & intro)', 'rows' => 3], ['body', 'paras', 'Main content', 'rows' => 8, 'hint' => 'Separate paragraphs with a blank line.'],
                ['who', 'lines', 'Who is it for (one per line)'], ['benefits', 'pairs', 'Benefits — one per line as: Title | Description', 'keys' => ['title', 'text']], ['included', 'lines', 'What is included (one per line)'],
                ['faq', 'pairs', 'FAQ — one per line as: Question | Answer', 'keys' => ['q', 'a']], ['alignment', 'text', 'Alignment tag (e.g. NEP 2020 · Chapter 4)', 'max' => 160],
                ['cta', 'select', 'Call-to-action form', 'opts' => ['contact' => 'Contact', 'need' => 'Need Based Analysis', 'nep' => 'NEP assessment', 'qe' => 'Quality Enhancement', 'tmp' => 'Teacher Mentoring']],
                ['url_override', 'text', 'Custom page address (advanced, optional)', 'max' => 160], ['position', 'int', 'Order (lower first)'], $pub, ['seo_title', 'text', 'SEO title', 'max' => 190], ['seo_description', 'textarea', 'SEO description', 'rows' => 2, 'max' => 300]]],
        'service_groups' => ['label' => 'Service groups', 'one' => 'group', 'table' => 'service_groups', 'pk' => 'id', 'pkText' => true, 'order' => 'position, title', 'search' => 'title', 'cols' => ['title' => 'Group', 'id' => 'Key', 'position' => 'Order'],
            'fields' => [['id', 'text', 'Key (letters, numbers, dashes — cannot change later)', 'req' => 1, 'max' => 60, 'createOnly' => 1], ['title', 'text', 'Title', 'req' => 1, 'max' => 160], ['icon', 'select', 'Icon', 'opts' => 'icon_opts'], ['description', 'textarea', 'Description', 'rows' => 3, 'max' => 500], ['position', 'int', 'Order']],
            'deleteGuard' => "SELECT COUNT(*) FROM services WHERE group_id=?", 'guardMsg' => 'This group still has services. Move or delete them first.'],
        'founders' => ['label' => 'Founders', 'one' => 'founder', 'table' => 'founders', 'order' => 'position, id', 'search' => 'name', 'cols' => ['name' => 'Name', 'role' => 'Role', 'position' => 'Order'],
            'fields' => [['name', 'text', 'Name', 'req' => 1, 'max' => 160], ['role', 'text', 'Role / title', 'max' => 255], ['initials', 'text', 'Initials (shown if no photo)', 'max' => 6], ['photo_id', 'media', 'Photo'], ['bio', 'paras', 'Biography', 'rows' => 7, 'hint' => 'Separate paragraphs with a blank line.'], ['awards', 'lines', 'Awards & recognition (one per line)'], ['position', 'int', 'Order']]],
        'experts' => ['label' => 'Experts', 'one' => 'expert', 'table' => 'experts', 'order' => 'name', 'search' => 'name', 'cols' => ['name' => 'Name', 'city' => 'City', 'published' => 'Status'],
            'fields' => [['name', 'text', 'Name', 'req' => 1, 'max' => 160], ['city', 'text', 'City', 'max' => 120], ['photo_id', 'media', 'Photo'], ['bio', 'textarea', 'Short bio', 'rows' => 4], ['note', 'text', 'Note (e.g. “Founder, XYZ School”)', 'max' => 255], $pub]],
        'councils' => ['label' => 'Councils', 'one' => 'council', 'table' => 'councils', 'order' => 'position, id', 'search' => 'title', 'slug' => 'title', 'cols' => ['title' => 'Council', 'service_slug' => 'Linked service', 'position' => 'Order'],
            'fields' => [['title', 'text', 'Title', 'req' => 1, 'max' => 190], ['slug', 'slug', 'URL slug'], ['icon', 'select', 'Icon', 'opts' => 'icon_opts'], ['description', 'textarea', 'Description', 'rows' => 3, 'max' => 600], ['service_slug', 'text', 'Linked service slug (optional)', 'max' => 120], ['position', 'int', 'Order'], ['members', 'members', 'Council members']]],
        'awards' => ['label' => 'Awards', 'one' => 'award', 'table' => 'awards', 'order' => 'position, id', 'search' => 'title', 'cols' => ['title' => 'Award', 'caption' => 'Caption', 'published' => 'Status'],
            'fields' => [['title', 'text', 'Title', 'req' => 1, 'max' => 190], ['caption', 'text', 'Caption', 'max' => 400], ['media_id', 'media', 'Image'], ['position', 'int', 'Order'], $pub]],
        'webinars' => ['label' => 'Webinars', 'one' => 'webinar', 'table' => 'webinars', 'order' => 'position, id', 'search' => 'title', 'cols' => ['title' => 'Webinar', 'date_label' => 'Date', 'published' => 'Status'],
            'fields' => [['title', 'text', 'Title', 'req' => 1, 'max' => 255], ['date_label', 'text', 'Date label (e.g. 12 Mar 2025)', 'max' => 60], ['event_at', 'datetime', 'Event date & time (future = “Upcoming”)'], ['speaker', 'text', 'Speaker(s)', 'max' => 255], ['description', 'textarea', 'Description', 'rows' => 4],
                ['youtube_id', 'text', 'YouTube video ID', 'max' => 20, 'hint' => 'The part after v= in the YouTube link.'], ['link', 'text', 'Registration / external link', 'max' => 400], ['position', 'int', 'Order'], $pub]],
        'testimonials' => ['label' => 'Testimonials', 'one' => 'testimonial', 'table' => 'testimonials', 'order' => 'position, id', 'search' => 'name', 'cols' => ['name' => 'Name', 'school' => 'School', 'published' => 'Status'],
            'fields' => [['quote', 'textarea', 'Quote', 'req' => 1, 'rows' => 4], ['name', 'text', 'Name', 'req' => 1, 'max' => 160], ['role', 'text', 'Role', 'max' => 160], ['school', 'text', 'School', 'max' => 190], ['photo_id', 'media', 'Photo'], ['position', 'int', 'Order'], $pub]],
    ];
}
function res_cfg(string $r): array { $d = res_defs(); if (!isset($d[$r])) { http_response_code(404); a_page('Not found', '<div class="empty"><h2>Unknown section</h2></div>'); } return $d[$r] + ['pk' => 'id']; }
function res_opts($o): array { return is_string($o) ? $o() : $o; }

function res_list(string $r): never {
    $c = res_cfg($r); $w = ['1=1']; $a = [];
    if (($q = trim((string)($_GET['q'] ?? ''))) !== '') { $w[] = "`{$c['search']}` LIKE ?"; $a[] = '%' . str_replace(['%', '_'], ['\%', '\_'], $q) . '%'; }
    if (!empty($c['filter']) && ($_GET['f'] ?? '') !== '') { $w[] = "`{$c['filter'][0]}`=?"; $a[] = (string)$_GET['f']; }
    $rows = all("SELECT * FROM `{$c['table']}` WHERE " . implode(' AND ', $w) . " ORDER BY {$c['order']}", $a);
    $groups = isset($c['cols']['group_id']) ? group_opts() : [];
    $b = (!empty($c['intro']) ? '<p class="mut">' . $c['intro'] . '</p>' : '') . '<form class="filters" method="get"><input type="search" name="q" value="' . e((string)($_GET['q'] ?? '')) . '" placeholder="Search…">';
    if (!empty($c['filter'])) { $b .= '<select name="f"><option value="">All ' . e(strtolower($c['filter'][1])) . 's</option>'; foreach (res_opts($c['filter'][2]) as $k => $v) $b .= '<option value="' . e((string)$k) . '"' . (($_GET['f'] ?? '') === (string)$k ? ' selected' : '') . '>' . e($v) . '</option>'; $b .= '</select>'; }
    $b .= '<button class="btn sm">Filter</button><a class="btn ghost sm" href="/admin/r/' . $r . '">Reset</a><span class="mut push">' . count($rows) . ' item' . (count($rows) === 1 ? '' : 's') . '</span></form><div class="card flush"><div class="tw"><table class="tbl"><thead><tr>';
    foreach ($c['cols'] as $k => $lab) $b .= '<th>' . e($lab) . '</th>'; $b .= '<th></th></tr></thead><tbody>';
    $first = array_key_first($c['cols']);
    foreach ($rows as $row) {
        $id = $row[$c['pk']]; $b .= '<tr>';
        foreach ($c['cols'] as $k => $lab) {
            $v = $row[$k] ?? ''; if ($k === 'published') $cell = badge($v ? 'published' : 'draft'); elseif ($k === 'group_id') $cell = e($groups[$v] ?? $v); else $cell = e(mb_strimwidth((string)$v, 0, 70, '…'));
            $b .= '<td>' . ($k === $first ? '<a href="/admin/r/' . $r . '/' . e((string)$id) . '"><b>' . $cell . '</b></a>' : $cell) . '</td>';
        }
        $b .= '<td class="r"><a href="/admin/r/' . $r . '/' . e((string)$id) . '">Edit</a></td></tr>';
    }
    if (!$rows) $b .= '<tr><td colspan="' . (count($c['cols']) + 1) . '" class="empty-row">Nothing here yet.</td></tr>';
    $b .= '</tbody></table></div></div>';
    a_page($c['label'], $b, '/admin/r/' . $r, ['actions' => '<a class="btn sm" href="/admin/r/' . $r . '/new">' . ai('plus', 14) . ' Add ' . e($c['one']) . '</a>']);
}

function res_encode(array $f, string $raw) {
    switch ($f[1]) {
        case 'lines': return jenc(lines_of($raw));
        case 'paras': return jenc(array_values(array_filter(array_map('trim', preg_split('/\R\s*\R/u', trim($raw)) ?: []), fn($x) => $x !== '')));
        case 'pairs':
            $out = []; [$k1, $k2] = $f['keys'];
            foreach (lines_of($raw) as $ln) { $p = array_map('trim', explode('|', $ln, 2)); if ($p[0] !== '') $out[] = [$k1 => $p[0], $k2 => $p[1] ?? '']; }
            return jenc($out);
    }
    return $raw;
}
function res_decode(array $f, $v): string {
    switch ($f[1]) {
        case 'lines': return implode("\n", jdec($v));
        case 'paras': return implode("\n\n", jdec($v));
        case 'pairs': [$k1, $k2] = $f['keys']; return implode("\n", array_map(fn($x) => ($x[$k1] ?? '') . ' | ' . ($x[$k2] ?? ''), jdec($v)));
    }
    return (string)$v;
}

function res_edit(string $r, ?string $id, bool $isPost): never {
    $c = res_cfg($r); $pk = $c['pk']; $t = $c['table'];
    $row = $id !== null ? one("SELECT * FROM `$t` WHERE `$pk`=?", [$id]) : null;
    if ($id !== null && !$row) { flash('That item no longer exists.', 'err'); redirect('/admin/r/' . $r); }
    if ($isPost && post_str('_do') === 'delete' && $row) {
        if (!empty($c['deleteGuard']) && (int)val($c['deleteGuard'], [$id]) > 0) flash($c['guardMsg'], 'err');
        else { exec_("DELETE FROM `$t` WHERE `$pk`=?", [$id]); audit('delete', $r, $id, (string)($row['title'] ?? $row['name'] ?? '')); flash(ucfirst($c['one']) . ' deleted.'); redirect('/admin/r/' . $r); }
        redirect('/admin/r/' . $r . '/' . $id);
    }
    $defaults = []; foreach ($c['fields'] as $f) if ($f[1] !== 'members') $defaults[$f[0]] = $f['default'] ?? (in_array($f[1], ['int']) ? 0 : (in_array($f[1], ['lines', 'paras', 'pairs']) ? '[]' : ''));
    $cur = $row ?? $defaults; $curMembers = $row && $r === 'councils' ? array_column(all('SELECT expert_id FROM council_members WHERE council_id=? ORDER BY position', [$id]), 'expert_id') : [];
    if ($isPost) {
        $d = []; $err = '';
        foreach ($c['fields'] as $f) {
            [$name, $type] = $f; if ($type === 'members' || ($row && !empty($f['createOnly']))) continue;
            switch ($type) {
                case 'bool': $d[$name] = !empty($_POST[$name]) ? 1 : 0; break;
                case 'int': $d[$name] = (int)($_POST[$name] ?? 0); break;
                case 'media': $d[$name] = post_int_or_null($name); break;
                case 'datetime': $v = post_str($name, 20); $d[$name] = $v !== '' && ($ts = strtotime(str_replace('T', ' ', $v))) ? date('Y-m-d H:i:s', $ts) : null; break;
                case 'lines': case 'paras': case 'pairs': $d[$name] = res_encode($f, (string)($_POST[$name] ?? '')); break;
                case 'slug': break;
                case 'select': $v = post_str($name, 80); $d[$name] = isset(res_opts($f['opts'])[$v]) ? $v : (string)array_key_first(res_opts($f['opts'])); break;
                default: $v = post_str($name, $f['max'] ?? 5000); $d[$name] = ($v === '' && empty($f['req'])) ? null : $v;
            }
            if (!empty($f['req']) && ($d[$name] ?? '') === '') $err = $f[2] . ' is required.';
        }
        if (!$row && !empty($c['pkText'])) { $k = trim((string)($d['id'] ?? '')) === '' ? '' : slugify((string)$d['id']); if ($k === '') $err = 'Key is required.'; elseif (val("SELECT id FROM `$t` WHERE id=?", [$k])) $err = 'That key already exists.'; $d['id'] = $k; }
        if (!$err) {
            if (!empty($c['slug'])) $d['slug'] = unique_slug($t, pick_slug(post_str('slug', 120), (string)$d[$c['slug']]), $row ? (int)$id : null);
            try {
                if ($row) { update($t, $id, $d, $pk); audit('update', $r, $id, (string)($d['title'] ?? $d['name'] ?? '')); }
                else { $nid = insert($t, $d); $id = !empty($c['pkText']) ? (string)$d['id'] : (string)$nid; audit('create', $r, $id, (string)($d['title'] ?? $d['name'] ?? '')); }
                if ($r === 'councils') {
                    exec_('DELETE FROM council_members WHERE council_id=?', [$id]); $pos = 0;
                    foreach (array_unique(array_map('intval', (array)($_POST['members'] ?? []))) as $eid) if ($eid > 0 && val('SELECT id FROM experts WHERE id=?', [$eid])) insert('council_members', ['council_id' => (int)$id, 'expert_id' => $eid, 'position' => $pos++]);
                }
                flash(ucfirst($c['one']) . ' saved.'); redirect('/admin/r/' . $r . '/' . $id);
            } catch (PDOException $ex) {
                $err = $ex->getCode() === '23000' ? 'That name or slug is already in use — choose a different one.' : 'Could not save: ' . (cfg('debug') ? $ex->getMessage() : 'database error.');
            }
        }
        flash($err, 'err');
        foreach ($c['fields'] as $f) { if (isset($_POST[$f[0]]) && is_string($_POST[$f[0]]) && !in_array($f[1], ['lines', 'paras', 'pairs'])) $cur[$f[0]] = $_POST[$f[0]]; elseif (in_array($f[1], ['lines', 'paras', 'pairs'])) $cur[$f[0]] = res_encode($f, (string)($_POST[$f[0]] ?? '')); }
        $curMembers = array_map('intval', (array)($_POST['members'] ?? []));
    }
    $b = '<p><a href="/admin/r/' . $r . '">← ' . e($c['label']) . '</a></p><form method="post" class="card narrow">' . csrf_field();
    foreach ($c['fields'] as $f) {
        [$name, $type, $label] = $f; $v = $cur[$name] ?? ''; $o = ['req' => !empty($f['req']), 'max' => $f['max'] ?? null, 'rows' => $f['rows'] ?? 4, 'hint' => $f['hint'] ?? null]; $o = array_filter($o, fn($x) => $x !== null);
        switch ($type) {
            case 'bool': $b .= f_bool($name, $label, (bool)($row ? $v : ($f['default'] ?? 0))); break;
            case 'int': $b .= f_in($name, $label, (string)$v, ['type' => 'number'] + $o); break;
            case 'media': $b .= f_media($name, $label, $v ? (int)$v : null); break;
            case 'datetime': $b .= f_in($name, $label, $v ? date('Y-m-d\TH:i', strtotime((string)$v)) : '', ['type' => 'datetime-local'] + $o); break;
            case 'textarea': $b .= f_ta($name, $label, (string)$v, $o); break;
            case 'lines': case 'paras': case 'pairs': $b .= f_ta($name, $label, res_decode($f, $v), $o + ['ph' => $type === 'pairs' ? implode(' | ', $f['keys']) : '']); break;
            case 'select': $b .= f_sel($name, $label, res_opts($f['opts']), (string)$v, $o); break;
            case 'slug': $b .= f_in($name, $label, (string)($row['slug'] ?? ''), $o); break;
            case 'members':
                $b .= '<div class="f"><label>' . e($label) . '</label><input type="search" class="msearch" placeholder="Filter experts…" data-filter="#mlist"><div class="mlist" id="mlist">';
                foreach (all('SELECT id,name,city FROM experts ORDER BY name') as $e) $b .= '<label class="mi2"><input type="checkbox" name="members[]" value="' . $e['id'] . '"' . (in_array((int)$e['id'], array_map('intval', $curMembers), true) ? ' checked' : '') . '><span>' . e($e['name']) . '<small>' . e($e['city'] ?: '') . '</small></span></label>';
                $b .= '</div><small>Tick the experts who belong to this council. Add new experts under Experts first.</small></div>'; break;
            default: $b .= f_in($name, $label, (string)($row && !empty($f['createOnly']) ? $v : $v), $o + (!empty($f['createOnly']) && $row ? ['attrs' => ' readonly'] : []));
        }
    }
    $b .= '<div class="actions"><button class="btn">Save ' . e($c['one']) . '</button><a class="btn ghost" href="/admin/r/' . $r . '">Cancel</a></div></form>';
    if ($row) $b .= '<p>' . confirm_form('/admin/r/' . $r . '/' . $id, 'Delete ' . $c['one'], 'Delete this ' . $c['one'] . ' permanently?') . '</p>';
    a_page(($row ? 'Edit ' : 'Add ') . $c['one'], $b, '/admin/r/' . $r);
}

/* ---------------------------------------------------------------- users */
function page_users(bool $isPost): never {
    $me = me(); $roles = ['super_admin' => 'Super Admin — everything', 'editor' => 'Editor — website content', 'sales' => 'Sales — leads only'];
    $admins = fn() => (int)val("SELECT COUNT(*) FROM users WHERE role='super_admin' AND active=1");
    if ($isPost) {
        $do = post_str('_do'); $uid = (int)($_POST['id'] ?? 0); $u = $uid ? one('SELECT * FROM users WHERE id=?', [$uid]) : null;
        if ($do === 'add') {
            $email = mb_strtolower(post_str('email', 190)); $name = post_str('name', 120); $pw = (string)($_POST['password'] ?? ''); $role = post_str('role');
            if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !isset($roles[$role])) flash('Enter a name, a valid email and a role.', 'err');
            elseif (mb_strlen($pw) < 10) flash('Password must be at least 10 characters.', 'err');
            elseif (val('SELECT id FROM users WHERE email=?', [$email])) flash('A user with that email already exists.', 'err');
            else { $nid = insert('users', ['email' => $email, 'name' => $name, 'password_hash' => password_hash($pw, PASSWORD_DEFAULT), 'role' => $role]); audit('create', 'user', $nid, "$email ($role)"); flash('User created. Share the password with them securely.'); }
        } elseif ($u && $do === 'save') {
            $role = post_str('role'); $active = !empty($_POST['active']) ? 1 : 0; $pw = (string)($_POST['password'] ?? '');
            $demoting = $u['role'] === 'super_admin' && $u['active'] && ($role !== 'super_admin' || !$active);
            if (!isset($roles[$role])) flash('Invalid role.', 'err');
            elseif ($demoting && $admins() <= 1) flash('You need at least one active Super Admin.', 'err');
            elseif ($pw !== '' && mb_strlen($pw) < 10) flash('New password must be at least 10 characters.', 'err');
            else { $d = ['role' => $role, 'active' => $active, 'name' => post_str('name', 120) ?: $u['name']]; if ($pw !== '') $d['password_hash'] = password_hash($pw, PASSWORD_DEFAULT); update('users', $uid, $d); audit('update', 'user', $uid, $u['email'] . ' → ' . $role . ($active ? '' : ' (disabled)')); flash('User updated.'); }
        } elseif ($u && $do === 'delete') {
            if ($uid === (int)$me['id']) flash('You cannot delete your own account.', 'err');
            elseif ($u['role'] === 'super_admin' && $u['active'] && $admins() <= 1) flash('You need at least one active Super Admin.', 'err');
            else { exec_('DELETE FROM users WHERE id=?', [$uid]); audit('delete', 'user', $uid, $u['email']); flash('User deleted.'); }
        }
        redirect('/admin/users');
    }
    $b = '<div class="grid3"><div class="card span2 flush"><div class="tw"><table class="tbl"><thead><tr><th>User</th><th>Role</th><th>Last sign-in</th><th>Status</th><th></th></tr></thead><tbody>';
    foreach (all('SELECT * FROM users ORDER BY id') as $u) $b .= '<tr><td><b>' . e($u['name']) . '</b><small>' . e($u['email']) . '</small></td><td>' . e(str_replace('_', ' ', $u['role'])) . '</td><td>' . e($u['last_login'] ? time_ago($u['last_login']) : 'never') . '</td><td>' . badge($u['active'] ? 'published' : 'draft') . '</td>'
        . '<td class="r"><details class="dd"><summary>Edit</summary><form method="post" class="pop">' . csrf_field() . '<input type="hidden" name="id" value="' . $u['id'] . '"><input type="hidden" name="_do" value="save">' . f_in('name', 'Name', $u['name']) . f_sel('role', 'Role', $roles, $u['role'])
        . f_bool('active', 'Account active', (bool)$u['active']) . f_in('password', 'New password (leave blank to keep)', '', ['type' => 'password', 'attrs' => ' autocomplete="new-password" minlength="10"']) . '<button class="btn sm">Save</button></form>'
        . ((int)$u['id'] !== (int)$me['id'] ? '<div class="pop2">' . confirm_form('/admin/users', 'Delete user', 'Delete ' . $u['email'] . '?') . '</div>' : '') . '</details></td></tr>';
    $b .= '</tbody></table></div></div><div class="card"><h2>Add a user</h2><form method="post">' . csrf_field() . '<input type="hidden" name="_do" value="add">' . f_in('name', 'Name', '', ['req' => true]) . f_in('email', 'Email', '', ['type' => 'email', 'req' => true]) . f_sel('role', 'Role', $roles, 'editor')
        . f_in('password', 'Temporary password (min. 10)', '', ['type' => 'password', 'req' => true, 'attrs' => ' minlength="10" autocomplete="new-password"']) . '<button class="btn block">Create user</button></form></div></div>';
    a_page('Users & roles', $b, '/admin/users');
}
function page_activity(): never {
    $rows = all('SELECT a.*, u.name uname FROM audit_log a LEFT JOIN users u ON u.id=a.user_id ORDER BY a.id DESC LIMIT 300');
    $b = '<div class="card flush"><div class="tw"><table class="tbl compact"><thead><tr><th>When</th><th>Who</th><th>Action</th><th>Detail</th><th>IP</th></tr></thead><tbody>';
    foreach ($rows as $r) $b .= '<tr><td title="' . e(fmt_date($r['created_at'])) . '">' . e(time_ago($r['created_at'])) . '</td><td>' . e($r['uname'] ?: '—') . '</td><td>' . e(str_replace('_', ' ', $r['action'])) . ' · ' . e($r['entity']) . ($r['entity_id'] ? ' #' . e($r['entity_id']) : '') . '</td><td class="mut">' . e((string)$r['detail']) . '</td><td class="mut">' . e((string)$r['ip']) . '</td></tr>';
    a_page('Activity log', $b . (!$rows ? '<tr><td colspan="5" class="empty-row">No activity recorded yet.</td></tr>' : '') . '</tbody></table></div></div><p class="mut small">Showing the latest 300 events.</p>', '/admin/activity');
}
