<?php
$title = 'Admin Productos | ElectroPeruInka';
require_once __DIR__ . '/../includes/funciones.php';
require_admin();
require_once __DIR__ . '/../includes/header.php';
$products = database_ready()
    ? db_all('SELECT p.*, c.nombre AS categoria_nombre FROM productos p INNER JOIN categorias c ON c.id = p.categoria_id ORDER BY p.created_at DESC')
    : demo_products();
?>
<section class="page-title"><h1>Gestionar productos</h1><p>Activar, desactivar, cambiar precios y administrar stock.</p></section>
<section class="admin-shell">
    <?php include __DIR__ . '/menu.php'; ?>
    <div class="admin-content">
        <?php if (!database_ready()): ?><div class="admin-warning">Modo demo: instala MariaDB e importa la base para guardar cambios reales.</div><?php endif; ?>
        <a class="btn" href="/admin/crear_producto.php">Agregar electrodomestico</a>
        <div class="table-wrap mt">
            <table>
                <thead><tr><th>Producto</th><th>Categoria</th><th>Precio</th><th>Stock</th><th>Estado</th><th>Activo</th><th>Acciones</th></tr></thead>
                <tbody>
                <?php foreach ($products as $product): ?>
                    <tr>
                        <td><?= e($product['nombre']) ?></td>
                        <td><?= e($product['categoria_nombre']) ?></td>
                        <td><?= money((float) $product['precio']) ?></td>
                        <td><?= (int) $product['stock'] ?></td>
                        <td><?= e($product['estado']) ?></td>
                        <td><?= $product['activo'] ? 'Si' : 'No' ?></td>
                        <td><a href="/admin/editar_producto.php?id=<?= (int) $product['id'] ?>">Editar</a> | <a href="/admin/eliminar_producto.php?id=<?= (int) $product['id'] ?>">Eliminar</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
