<?php
$title = 'Editar Producto | ElectroPeruInka';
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
$cats = categories();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (!database_ready()) {
        flash('Modo demo: conecta MariaDB para editar productos reales.', 'error');
        redirect('/admin/productos.php');
    }
    if (($_POST['action'] ?? '') === 'delete_image') {
        $image = db_one('SELECT * FROM imagenes_productos WHERE id = ? AND producto_id = ?', [$_POST['image_id'], $id]);
        if ($image) {
            $filePath = realpath(__DIR__ . '/..' . $image['ruta']);
            $basePath = realpath(__DIR__ . '/../assets/img/productos');
            if ($filePath && $basePath && str_starts_with($filePath, $basePath) && is_file($filePath)) {
                unlink($filePath);
            }
            db_exec('DELETE FROM imagenes_productos WHERE id = ?', [$image['id']]);
            flash('Imagen eliminada.');
        }
        redirect('/admin/editar_producto.php?id=' . $id);
    }
    try {
        $main = upload_product_image($_FILES['imagen_principal'] ?? []) ?: $product['imagen_principal'];
        db_exec('UPDATE productos SET categoria_id=?, nombre=?, marca=?, modelo=?, precio=?, stock=?, garantia=?, descripcion=?, estado=?, imagen_principal=?, activo=? WHERE id=?', [
            $_POST['categoria_id'], $_POST['nombre'], $_POST['marca'], $_POST['modelo'], $_POST['precio'], $_POST['stock'], $_POST['garantia'], $_POST['descripcion'], $_POST['estado'], $main, isset($_POST['activo']) ? 1 : 0, $id,
        ]);
        foreach ($_FILES['imagenes_secundarias']['tmp_name'] ?? [] as $idx => $tmp) {
            $file = [
                'name' => $_FILES['imagenes_secundarias']['name'][$idx],
                'type' => $_FILES['imagenes_secundarias']['type'][$idx],
                'tmp_name' => $tmp,
                'error' => $_FILES['imagenes_secundarias']['error'][$idx],
                'size' => $_FILES['imagenes_secundarias']['size'][$idx],
            ];
            $path = upload_product_image($file);
            if ($path) {
                db_exec('INSERT INTO imagenes_productos (producto_id, ruta, principal) VALUES (?, ?, 0)', [$id, $path]);
            }
        }
        flash('Producto actualizado.');
        redirect('/admin/productos.php');
    } catch (Throwable $e) {
        flash($e->getMessage(), 'error');
        redirect('/admin/editar_producto.php?id=' . $id);
    }
}
require_once __DIR__ . '/../includes/header.php';
?>
<section class="page-title"><h1>Editar producto</h1></section>
<section class="admin-shell">
    <?php include __DIR__ . '/menu.php'; ?>
    <div class="admin-content">
        <?php include __DIR__ . '/producto_form.php'; ?>
        <div class="form-card wide mt">
            <h2>Imagenes secundarias</h2>
            <?php $images = database_ready() ? db_all('SELECT * FROM imagenes_productos WHERE producto_id = ? ORDER BY id DESC', [$id]) : []; ?>
            <div class="image-admin-grid">
                <?php foreach ($images as $image): ?>
                    <form method="post" class="image-admin-card">
                        <img src="<?= e($image['ruta']) ?>" alt="Imagen secundaria">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="delete_image">
                        <input type="hidden" name="image_id" value="<?= (int) $image['id'] ?>">
                        <button class="link-btn" type="submit">Eliminar imagen</button>
                    </form>
                <?php endforeach; ?>
            </div>
            <?php if (!$images): ?><p>No hay imagenes secundarias registradas.</p><?php endif; ?>
        </div>
    </div>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
