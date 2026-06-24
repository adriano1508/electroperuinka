<?php
$title = 'Registro | ElectroPeruInka';
require_once __DIR__ . '/includes/auth.php';
$adminUnlocked = false;
$adminError = '';
$adminFocus = ($_GET['tipo'] ?? '') === 'admin';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['step'] ?? '') === 'master') {
    check_csrf();
    if (hash_equals(MASTER_ADMIN_PASSWORD, $_POST['master_password'] ?? '')) {
        $_SESSION['admin_register_unlocked'] = true;
        $adminUnlocked = true;
    } else {
        $adminError = 'Contraseña empresarial incorrecta';
        unset($_SESSION['admin_register_unlocked']);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['step'] ?? '') === 'register') {
    check_csrf();
    $role = ($_POST['tipo'] ?? 'Cliente') === 'Administrador' ? 'Administrador' : 'Cliente';
    if ($role === 'Administrador' && empty($_SESSION['admin_register_unlocked'])) {
        flash('Contraseña empresarial incorrecta', 'error');
        redirect('/register.php?tipo=admin#registro-admin');
    }

    register_user($_POST, $role);
    unset($_SESSION['admin_register_unlocked']);
    flash('Cuenta registrada correctamente. Ahora inicia sesion.');
    redirect('/login.php');
}

$adminUnlocked = $adminUnlocked || !empty($_SESSION['admin_register_unlocked']);
require_once __DIR__ . '/includes/header.php';
?>
<section class="form-page two">
    <form class="form-card" method="post">
        <h1>Registro de cliente</h1>
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="step" value="register">
        <input type="hidden" name="tipo" value="Cliente">
        <label>Nombre</label><input name="nombre" required>
        <label>Apellidos</label><input name="apellidos" required>
        <label>DNI</label><input name="dni" maxlength="8">
        <label>Telefono</label><input name="telefono">
        <label>Correo</label><input type="email" name="email" required>
        <label>Contrasena</label><input type="password" name="password" required minlength="8">
        <button class="btn full" type="submit">Crear cuenta cliente</button>
    </form>

    <div class="form-card <?= $adminFocus ? 'focus-card' : '' ?>" id="registro-admin">
        <h1>Registro administrador</h1>
        <p class="login-help">Para crear una cuenta de administrador se debe validar primero la clave empresarial: 123456789.</p>
        <?php if (!$adminUnlocked): ?>
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="step" value="master">
                <label>Clave empresarial</label>
                <input type="password" name="master_password" required>
                <?php if ($adminError): ?><p class="error-text"><?= e($adminError) ?></p><?php endif; ?>
                <button class="btn full" type="submit">Validar clave</button>
            </form>
        <?php else: ?>
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="step" value="register">
                <input type="hidden" name="tipo" value="Administrador">
                <label>Nombre</label><input name="nombre" required>
                <label>Apellidos</label><input name="apellidos" required>
                <label>DNI</label><input name="dni" maxlength="8">
                <label>Telefono</label><input name="telefono">
                <label>Correo</label><input type="email" name="email" required>
                <label>Contrasena</label><input type="password" name="password" required minlength="8">
                <button class="btn full" type="submit">Crear administrador</button>
            </form>
        <?php endif; ?>
    </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
