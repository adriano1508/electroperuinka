<?php
$title = 'Mi Perfil | ElectroPeruInka';
require_once __DIR__ . '/includes/funciones.php';
require_login();
$user = db_one('SELECT * FROM usuarios WHERE id = ?', [current_user()['id']]);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    db_exec('UPDATE usuarios SET nombre = ?, apellidos = ?, telefono = ?, dni = ? WHERE id = ?', [$_POST['nombre'], $_POST['apellidos'], $_POST['telefono'], $_POST['dni'], current_user()['id']]);
    $_SESSION['user']['nombre'] = $_POST['nombre'];
    flash('Perfil actualizado.');
    redirect('/perfil.php');
}
require_once __DIR__ . '/includes/header.php';
?>
<section class="form-page">
    <form class="form-card" method="post">
        <h1>Mi Perfil</h1>
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <label>Nombre</label><input name="nombre" value="<?= e($user['nombre']) ?>" required>
        <label>Apellidos</label><input name="apellidos" value="<?= e($user['apellidos']) ?>" required>
        <label>DNI</label><input name="dni" value="<?= e($user['dni']) ?>">
        <label>Telefono</label><input name="telefono" value="<?= e($user['telefono']) ?>">
        <label>Correo</label><input value="<?= e($user['email']) ?>" disabled>
        <button class="btn full" type="submit">Guardar cambios</button>
        <a href="/pedidos.php">Ver historial de compras</a> |
        <a href="/direcciones.php">Gestionar direcciones</a>
    </form>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
