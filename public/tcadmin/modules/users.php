<?php
/** Who can sign in, and what they may do. Super Admin only. */
return ['kind' => 'custom', 'title' => 'Users and roles',
    'save' => static function (): void {
        $id = (int) post('id');
        $me = (int) user()['id'];
        $old = $id ? row('SELECT * FROM users WHERE id = ?', [$id]) : null;
        if ($id && !$old) {
            return;
        }
        if (post('do') === 'delete') {
            if ($old && $id !== $me) {
                q('DELETE FROM users WHERE id = ?', [$id]);
                log_activity('deleted', 'users', $id, $old['email']);
                flash('User deleted.');
            } else {
                flash('You cannot delete your own account.', 'bad');
            }
            redirect(admin_url('users'));
        }
        $d = ['name' => post('name', 120), 'email' => mb_strtolower(post('email', 190)), 'role_id' => (int) post('role_id'), 'is_active' => isset($_POST['is_active']) ? 1 : 0];
        $pw = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $bad = match (true) {
            $d['name'] === '' || !filter_var($d['email'], FILTER_VALIDATE_EMAIL) => 'Please give a name and a correct email address.',
            !val('SELECT COUNT(*) FROM roles WHERE id = ?', [$d['role_id']]) => 'Please choose a role.',
            (bool) val('SELECT COUNT(*) FROM users WHERE email = ? AND id <> ?', [$d['email'], $id]) => 'Another user already has that email address.',
            $id === $me && ($d['role_id'] !== (int) $old['role_id'] || !$d['is_active']) => 'You cannot change your own role or switch off your own account.',
            !$id || $pw !== '' => password_problem($pw, $pw),
            default => '',
        };
        if ($bad !== '') {
            flash($bad, 'bad');
            return;
        }
        if ($pw !== '') {
            $d += ['password_hash' => password_hash($pw, PASSWORD_DEFAULT), 'must_change_password' => 1];
        }
        if ($id) {
            update('users', $d, $id);
        } else {
            $id = insert('users', $d);
        }
        if ($id === $me && isset($d['password_hash'])) {
            $_SESSION['pw'] = pw_mark($d);
        }
        log_activity($old ? 'updated' : 'created', 'users', $id, $d['email']);
        flash('User saved.' . ($pw !== '' ? ' The next sign-in will ask for a new password.' : ''));
        redirect(admin_url('users'));
    },
    'show' => static function (): void {
        $ed = row('SELECT * FROM users WHERE id = ?', [(int) get('id')]);
        $me = (int) user()['id'];
        ?>
<div class="cols">
<form class="card fields" method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) ($ed['id'] ?? 0) ?>"><h2><?= $ed ? 'Edit user' : 'Add user' ?></h2>
<div class="f"><label>Name<input name="name" required maxlength="120" value="<?= e($ed['name'] ?? '') ?>"></label></div>
<div class="f"><label>Email<input type="email" name="email" required maxlength="190" value="<?= e($ed['email'] ?? '') ?>"></label></div>
<div class="f"><label>Role<select name="role_id"><?php foreach (rows('SELECT * FROM roles ORDER BY id') as $r): ?><option value="<?= $r['id'] ?>"<?= ($ed['role_id'] ?? 2) == $r['id'] ? ' selected' : '' ?>><?= e($r['name']) ?></option><?php endforeach ?></select></label><p class="help">Super Admin opens everything. Editor manages the content. Media manages sermons, the gallery and pictures only.</p></div>
<div class="f"><label><?= $ed ? 'New temporary password (leave empty to keep the current one)' : 'Temporary password' ?><input name="password" minlength="10" autocomplete="off"<?= $ed ? '' : ' required' ?>></label></div>
<div class="f"><label class="tick"><input type="checkbox" name="is_active" value="1"<?= ($ed['is_active'] ?? 1) ? ' checked' : '' ?>><span>Can sign in</span></label></div>
<div class="savebar"><button class="b">Save user</button><?php if ($ed): ?><a class="b ghost" href="<?= e(admin_url('users')) ?>">Cancel</a><?php endif ?></div></form>
<div class="card table"><table><thead><tr><th>Name</th><th>Role</th><th>Last sign-in</th><th><span class="sr">Actions</span></th></tr></thead><tbody>
<?php foreach (rows('SELECT u.*, r.name AS role_name FROM users u JOIN roles r ON r.id = u.role_id ORDER BY u.name') as $u): ?>
<tr><td data-l="Name"><span><b><?= e($u['name']) ?></b><br><small><?= e($u['email']) ?></small></span></td><td data-l="Role"><?= e($u['role_name']) ?><?= $u['is_active'] ? '' : ' <span class="tag">Off</span>' ?></td><td data-l="Last sign-in"><?= $u['last_login_at'] ? date('j M Y, H:i', strtotime($u['last_login_at'])) : 'Never' ?></td>
<td class="acts"><a class="b ghost sm" href="<?= e(admin_url('users', ['id' => $u['id']])) ?>">Edit</a><?php if ((int) $u['id'] !== $me): ?><form method="post" data-confirm="Delete <?= e($u['name']) ?>?"><?= csrf_field() ?><input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="<?= $u['id'] ?>"><button class="b link">Delete</button></form><?php endif ?></td></tr>
<?php endforeach ?>
</tbody></table></div></div>
        <?php
    }];
