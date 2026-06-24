<?php
$title = 'Direcciones | ElectroPeruInka';
require_once __DIR__ . '/includes/funciones.php';
require_login();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (($_POST['action'] ?? '') === 'create') {
        db_exec('INSERT INTO direcciones (usuario_id, direccion, distrito, provincia, departamento) VALUES (?, ?, ?, ?, ?)', [current_user()['id'], $_POST['direccion'], $_POST['distrito'], $_POST['provincia'], $_POST['departamento']]);
        flash('Direccion agregada.');
    }
    if (($_POST['action'] ?? '') === 'delete') {
        db_exec('DELETE FROM direcciones WHERE id = ? AND usuario_id = ?', [$_POST['id'], current_user()['id']]);
        flash('Direccion eliminada.');
    }
    redirect('/direcciones.php');
}
$addresses = db_all('SELECT * FROM direcciones WHERE usuario_id = ? ORDER BY created_at DESC', [current_user()['id']]);
require_once __DIR__ . '/includes/header.php';
?>
<section class="page-title"><h1>Gestionar direcciones</h1></section>
<section class="form-page two">
    <form class="form-card" method="post">
        <h2>Nueva direccion</h2>
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="create">
        <label>Direccion</label><input name="direccion" required>
        <label>Distrito</label><input name="distrito" required>
        <label>Provincia</label><input name="provincia" required>
        <label>Departamento</label><input name="departamento" required>
        <button class="btn full" type="submit">Guardar direccion</button>
    </form>
    <div class="form-card">
        <h2>Mis direcciones</h2>
        <?php foreach ($addresses as $address): ?>
            <form class="address-row" method="post">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int) $address['id'] ?>">
                <p><strong><?= e($address['direccion']) ?></strong><br><?= e($address['distrito'] . ', ' . $address['provincia'] . ', ' . $address['departamento']) ?></p>
                <button class="link-btn" type="submit">Eliminar</button>
            </form>
        <?php endforeach; ?>
        <?php if (!$addresses): ?><p>No tienes direcciones registradas.</p><?php endif; ?>
    </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
