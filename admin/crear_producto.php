<?php
$title = 'Crear Producto | ElectroPeruInka';
require_once __DIR__ . '/../includes/funciones.php';
require_admin();
$cats = categories();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (!database_ready()) {
        try {
            $main = upload_product_image($_FILES['imagen_principal'] ?? []);
            demo_product_store($_POST, $main);
            flash('Producto creado en modo demo con su imagen.');
        } catch (Throwable $e) {
            flash($e->getMessage(), 'error');
            redirect('/admin/crear_producto.php');
        }
        redirect('/admin/productos.php');
    }
    try {
        $main = upload_product_image($_FILES['imagen_principal'] ?? []);
        db_exec('INSERT INTO productos (categoria_id, nombre, marca, modelo, precio, stock, garantia, descripcion, estado, imagen_principal, activo) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
            $_POST['categoria_id'], $_POST['nombre'], $_POST['marca'], $_POST['modelo'], $_POST['precio'], $_POST['stock'], $_POST['garantia'], $_POST['descripcion'], $_POST['estado'], $main, isset($_POST['activo']) ? 1 : 0,
        ]);
        $productId = (int) getPDO()->lastInsertId();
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
                db_exec('INSERT INTO imagenes_productos (producto_id, ruta, principal) VALUES (?, ?, 0)', [$productId, $path]);
            }
        }
        flash('Producto creado correctamente.');
        redirect('/admin/productos.php');
    } catch (Throwable $e) {
        flash($e->getMessage(), 'error');
        redirect('/admin/crear_producto.php');
    }
}
require_once __DIR__ . '/../includes/header.php';
?>
<section class="page-title"><h1>Agregar electrodomestico</h1></section>
<section class="admin-shell">
    <?php include __DIR__ . '/menu.php'; ?>
    <div class="admin-content"><?php include __DIR__ . '/producto_form.php'; ?></div>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
