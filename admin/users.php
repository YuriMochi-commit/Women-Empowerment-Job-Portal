<?php
require __DIR__ . '/../includes/bootstrap.php';
require_role('admin');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $target = one("SELECT * FROM users WHERE id=? AND role<>'admin'", [(int) post('id')]);
    if ($target) {
        $id = (int) $target['id'];
        if (post('action') === 'block') run("UPDATE users SET status='blocked' WHERE id=?", [$id]);
        if (post('action') === 'unblock') run("UPDATE users SET status='active' WHERE id=?", [$id]);
        if (post('action') === 'delete') delete_user($id);
        if (post('action') === 'reset') {
            $temp = bin2hex(random_bytes(6));
            run('UPDATE users SET password_hash=?, must_change_password=1 WHERE id=?', [password_hash($temp, PASSWORD_DEFAULT), $id]);
            flash("Temporary password for {$target['email']}: $temp — shown only once. Confirm who they are before sending it.", 'warning');
        } else flash('Done.');
    }
    redirect('admin/users.php');
}
$q = query('q');
$users = $q === '' ? rows('SELECT * FROM users ORDER BY id DESC LIMIT 100')
    : rows('SELECT * FROM users WHERE email LIKE ? OR name LIKE ? ORDER BY id DESC LIMIT 100', ["%$q%", "%$q%"]);
page_start('Users');
?>
<h1 class="page-title">Users</h1>
<form class="d-flex gap-2 mb-3"><input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Name or email" aria-label="Search users"><button class="btn btn-primary">Search</button></form>
<div class="panel table-responsive"><table class="table align-middle">
  <tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Actions</th></tr>
  <?php foreach ($users as $u): $id = (int) $u['id']; ?>
  <tr><td><?= e($u['name']) ?></td><td><?= e($u['email']) ?></td><td><?= e($u['role']) ?></td><td><?= badge($u['status']) ?></td><td>
    <?php if ($u['role'] !== 'admin') echo ($u['status'] === 'active' ? action_button('block', $id, 'Block', 'outline-secondary') : action_button('unblock', $id, 'Unblock'))
        . action_button('reset', $id, 'Reset password', 'outline-primary', 'Reset this password?')
        . action_button('delete', $id, 'Delete', 'outline-danger', 'Delete this user and all their data?'); ?>
  </td></tr>
  <?php endforeach; ?>
</table></div>
<?php page_end();
