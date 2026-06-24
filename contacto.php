<?php
$title = 'Contacto | ElectroPeruInka';
require_once __DIR__ . '/includes/funciones.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    flash('Mensaje enviado. Un asesor se comunicara contigo.', 'success');
    redirect('/contacto.php');
}
require_once __DIR__ . '/includes/header.php';
?>
<section class="form-page">
    <form class="form-card" method="post">
        <h1>Contacto</h1>
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <label>Nombre</label><input name="nombre" required>
        <label>Correo</label><input type="email" name="correo" required>
        <label>Mensaje</label><textarea name="mensaje" rows="5" required></textarea>
        <button class="btn full" type="submit">Enviar</button>
    </form>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
