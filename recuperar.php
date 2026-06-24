<?php
$title = 'Recuperar contrasena | ElectroPeruInka';
require_once __DIR__ . '/includes/header.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    flash('Solicitud recibida. Un administrador validara tu recuperacion de contrasena.');
    redirect('/login.php');
}
?>
<section class="form-page">
    <form class="form-card" method="post">
        <h1>Recuperar contrasena</h1>
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <label>Correo registrado</label><input type="email" name="email" required>
        <button class="btn full" type="submit">Solicitar recuperacion</button>
    </form>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
