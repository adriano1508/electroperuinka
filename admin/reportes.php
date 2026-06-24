<?php
$title = 'Reportes | ElectroPeruInka';
require_once __DIR__ . '/../includes/funciones.php';
require_admin();
require_once __DIR__ . '/../includes/header.php';
if (database_ready()) {
    $daily = db_all('SELECT DATE(created_at) AS periodo, SUM(total) AS total FROM pedidos GROUP BY DATE(created_at) ORDER BY periodo DESC LIMIT 10');
    $monthly = db_all('SELECT DATE_FORMAT(created_at, "%Y-%m") AS periodo, SUM(total) AS total FROM pedidos GROUP BY DATE_FORMAT(created_at, "%Y-%m") ORDER BY periodo DESC LIMIT 12');
    $yearly = db_all('SELECT YEAR(created_at) AS periodo, SUM(total) AS total FROM pedidos GROUP BY YEAR(created_at) ORDER BY periodo DESC');
    $topProducts = db_all('SELECT p.nombre, SUM(dp.cantidad) AS cantidad FROM detalle_pedidos dp INNER JOIN productos p ON p.id = dp.producto_id GROUP BY p.id ORDER BY cantidad DESC LIMIT 10');
    $frequent = db_all('SELECT correo, CONCAT(nombre, " ", apellidos) AS cliente, COUNT(*) AS pedidos FROM pedidos GROUP BY correo, cliente ORDER BY pedidos DESC LIMIT 10');
    $categoryIncome = db_all('SELECT c.nombre, COALESCE(SUM(dp.subtotal),0) AS total FROM categorias c LEFT JOIN productos p ON p.categoria_id = c.id LEFT JOIN detalle_pedidos dp ON dp.producto_id = p.id GROUP BY c.id ORDER BY total DESC');
} else {
    $daily = $monthly = $yearly = $topProducts = $frequent = [];
    $categoryIncome = array_map(fn($cat) => ['nombre' => $cat['nombre'], 'total' => 0], demo_categories());
}
function report_table(string $title, array $rows, string $first, string $second, bool $currency = true): void { ?>
    <section class="report-box"><h2><?= e($title) ?></h2><div class="table-wrap"><table><thead><tr><th><?= e($first) ?></th><th><?= e($second) ?></th></tr></thead><tbody>
    <?php foreach ($rows as $row): ?><tr><td><?= e((string) array_values($row)[0]) ?></td><td><?= $currency ? e(money((float) array_values($row)[1])) : e((string) array_values($row)[1]) ?></td></tr><?php endforeach; ?>
    </tbody></table></div></section>
<?php } ?>
<section class="page-title"><h1>Reportes y estadisticas</h1></section>
<section class="admin-shell">
    <?php include __DIR__ . '/menu.php'; ?>
    <div class="admin-content reports">
        <?php if (!database_ready()): ?><div class="admin-warning">Modo demo: los reportes reales apareceran cuando MariaDB tenga pedidos registrados.</div><?php endif; ?>
        <?php report_table('Ventas diarias', $daily, 'Dia', 'Ingresos'); ?>
        <?php report_table('Ventas mensuales', $monthly, 'Mes', 'Ingresos'); ?>
        <?php report_table('Ventas anuales', $yearly, 'Anio', 'Ingresos'); ?>
        <?php report_table('Productos mas vendidos', $topProducts, 'Producto', 'Cantidad', false); ?>
        <?php report_table('Clientes frecuentes', $frequent, 'Cliente', 'Pedidos', false); ?>
        <?php report_table('Ingresos por categoria', $categoryIncome, 'Categoria', 'Ingresos'); ?>
    </div>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
