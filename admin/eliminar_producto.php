<?php
$title = 'Eliminar Producto | ElectroPeruInka';
require_once __DIR__ . '/../includes/funciones.php';
require_admin();
$id = (int) ($_GET['id'] ?? 0);
$product = database_ready()
    ? db_one('SELECT * FROM productos WHERE id = ?', [$id])
    : array_values(array_filter(demo_products(), fn($item) => (int) $item['id'] === $id))[0] ?? null;
if (!$product) {
    flash('Producto no encontrado.', 'error');
    redirect('/admin/productos.php');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (!database_ready()) {
        flash('Modo demo: conecta MariaDB para desactivar productos reales.', 'error');
        redirect('/admin/productos.php');
    }
    db_exec('UPDATE productos SET activo = 0 WHERE id = ?', [$id]);
    flash('Producto desactivado correctamente.');
    redirect('/admin/productos.php');
}
require_once __DIR__ . '/../includes/header.php';
?>
<section class="form-page">
    <form class="form-card" method="post">
        <h1>Eliminar producto</h1>
        <p>Se desactivara el producto: <strong><?= e($product['nombre']) ?></strong></p>
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <button class="btn full" type="submit">Confirmar desactivacion</button>
        <a href="/admin/productos.php">Cancelar</a>
    </form>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
