<?php
$title = 'Login | ElectroPeruInka';
require_once __DIR__ . '/includes/auth.php';
$adminMode = ($_GET['tipo'] ?? $_POST['tipo'] ?? '') === 'admin';
if ($adminMode && ($_GET['fresh'] ?? '') === '1') {
    unset($_SESSION['user']);
}
if ($adminMode && current_user()) {
    flash('Por seguridad, ingresa nuevamente con una cuenta administradora.', 'error');
    unset($_SESSION['user']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (login_user(trim($_POST['email'] ?? ''), $_POST['password'] ?? '')) {
        if (($_POST['tipo'] ?? '') === 'admin' && !is_admin()) {
            unset($_SESSION['user']);
            flash('Esta cuenta no pertenece a un administrador.', 'error');
            redirect('/login.php?tipo=admin');
        }
        $target = $_SESSION['redirect_after_login'] ?? null;
        unset($_SESSION['redirect_after_login']);
        redirect(is_admin() ? '/admin/dashboard.php' : ($target ?: '/index.php'));
    }
    flash('Credenciales incorrectas.', 'error');
    redirect($adminMode ? '/login.php?tipo=admin' : '/login.php');
}
require_once __DIR__ . '/includes/header.php';
?>
<section class="form-page login-page">
    <form class="form-card" method="post">
        <h1><?= $adminMode ? 'Acceso administrador' : 'Iniciar sesion' ?></h1>
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="tipo" value="<?= $adminMode ? 'admin' : 'cliente' ?>">
        <label>Correo</label><input type="email" name="email" required>
        <label>Contrasena</label><input type="password" name="password" required>
        <button class="btn full" type="submit">Ingresar</button>
        <?php if ($adminMode): ?>
            <p class="login-help">Si aun no tienes cuenta de administrador, primero debes crearla con la clave empresarial.</p>
            <a class="btn secondary full" href="/register.php?tipo=admin#registro-admin">Crear cuenta administrador</a>
            <a href="/login.php">Entrar como cliente</a>
        <?php else: ?>
            <a href="/recuperar.php">Recuperar contrasena</a>
            <a href="/login.php?tipo=admin">Entrar como administrador</a>
        <?php endif; ?>
    </form>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
