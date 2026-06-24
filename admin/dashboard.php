<?php
$title = 'Dashboard Admin | ElectroPeruInka';
require_once __DIR__ . '/../includes/auth.php';
require_admin();
require_once __DIR__ . '/../includes/header.php';
$trackingSteps = ['Pendiente', 'Confirmado', 'Preparando Pedido', 'En Camino', 'Llego al destino', 'Pedido Finalizado'];
$allStates = array_merge($trackingSteps, ['Cancelado']);
if (database_ready()) {
    $orders = db_all(
        'SELECT p.*, (SELECT metodo FROM pagos WHERE pedido_id = p.id ORDER BY id DESC LIMIT 1) AS metodo_pago
         FROM pedidos p
         ORDER BY p.created_at DESC
         LIMIT 10'
    );
    $stateRows = db_all('SELECT estado, COUNT(*) AS total FROM pedidos GROUP BY estado');
    $stateCounts = array_fill_keys($allStates, 0);
    foreach ($stateRows as $row) {
        $stateCounts[$row['estado']] = (int) $row['total'];
    }
    $stats = [
        'ventas' => db_one('SELECT COALESCE(SUM(total),0) AS total FROM pedidos WHERE estado <> "Cancelado"')['total'] ?? 0,
        'clientes' => db_one('SELECT COUNT(*) AS total FROM usuarios u INNER JOIN roles r ON r.id = u.rol_id WHERE r.nombre = "Cliente"')['total'] ?? 0,
        'productos' => db_one('SELECT COUNT(*) AS total FROM productos')['total'] ?? 0,
        'agotados' => db_one('SELECT COUNT(*) AS total FROM productos WHERE stock = 0 OR estado = "Agotado"')['total'] ?? 0,
        'bajo_stock' => db_one('SELECT COUNT(*) AS total FROM productos WHERE stock BETWEEN 1 AND 5')['total'] ?? 0,
        'pedidos' => db_one('SELECT COUNT(*) AS total FROM pedidos')['total'] ?? 0,
        'activos' => db_one('SELECT COUNT(*) AS total FROM pedidos WHERE estado NOT IN ("Cancelado", "Pedido Finalizado")')['total'] ?? 0,
        'pendientes' => $stateCounts['Pendiente'],
        'finalizados' => $stateCounts['Pedido Finalizado'],
        'cancelados' => $stateCounts['Cancelado'],
    ];
} else {
    $demoProducts = demo_products();
    $demoOrders = demo_orders_load();
    usort($demoOrders, fn($a, $b) => strcmp((string) ($b['created_at'] ?? ''), (string) ($a['created_at'] ?? '')));
    $orders = array_slice($demoOrders, 0, 10);
    $stateCounts = array_fill_keys($allStates, 0);
    foreach ($demoOrders as $order) {
        $state = (string) ($order['estado'] ?? 'Pendiente');
        if (isset($stateCounts[$state])) {
            $stateCounts[$state]++;
        }
    }
    $demoClientEmails = ['cliente@electroperuinka.pe' => true];
    foreach (demo_users_load() as $email => $user) {
        if (($user['rol'] ?? '') === 'Cliente') {
            $demoClientEmails[$email] = true;
        }
    }
    foreach ($demoOrders as $order) {
        $email = (string) ($order['usuario_email'] ?? $order['correo'] ?? '');
        if ($email !== '') {
            $demoClientEmails[$email] = true;
        }
    }
    $stats = [
        'ventas' => array_sum(array_column(array_filter($demoOrders, fn($p) => ($p['estado'] ?? '') !== 'Cancelado'), 'total')),
        'clientes' => count($demoClientEmails),
        'productos' => count($demoProducts),
        'agotados' => count(array_filter($demoProducts, fn($p) => $p['estado'] === 'Agotado' || (int) $p['stock'] === 0)),
        'bajo_stock' => count(array_filter($demoProducts, fn($p) => (int) $p['stock'] >= 1 && (int) $p['stock'] <= 5)),
        'pedidos' => count($demoOrders),
        'activos' => count(array_filter($demoOrders, fn($p) => !in_array(($p['estado'] ?? ''), ['Cancelado', 'Pedido Finalizado'], true))),
        'pendientes' => $stateCounts['Pendiente'],
        'finalizados' => $stateCounts['Pedido Finalizado'],
        'cancelados' => $stateCounts['Cancelado'],
    ];
}
?>
<section class="page-title"><h1>Dashboard administrativo</h1><p>Gestion avanzada de ElectroPeruInka.</p></section>
<section class="admin-shell">
    <?php include __DIR__ . '/menu.php'; ?>
    <div class="admin-content">
        <?php if (!database_ready()): ?><div class="admin-warning">Estas en modo demo porque MariaDB todavia no esta conectado. El panel se muestra con datos de ejemplo.</div><?php endif; ?>
        <div class="stats-grid">
            <article><span>Total ventas</span><strong><?= money((float) $stats['ventas']) ?></strong></article>
            <article><span>Total clientes</span><strong><?= (int) $stats['clientes'] ?></strong></article>
            <article><span>Total productos</span><strong><?= (int) $stats['productos'] ?></strong></article>
            <article><span>Total pedidos</span><strong><?= (int) $stats['pedidos'] ?></strong></article>
            <article><span>Pedidos activos</span><strong><?= (int) $stats['activos'] ?></strong></article>
            <article><span>Productos agotados</span><strong><?= (int) $stats['agotados'] ?></strong></article>
            <article><span>Bajo stock</span><strong><?= (int) $stats['bajo_stock'] ?></strong></article>
            <article><span>Pedidos pendientes</span><strong><?= (int) $stats['pendientes'] ?></strong></article>
            <article><span>Pedidos finalizados</span><strong><?= (int) $stats['finalizados'] ?></strong></article>
            <article><span>Pedidos cancelados</span><strong><?= (int) $stats['cancelados'] ?></strong></article>
            <article><span>Ganancias</span><strong><?= money((float) $stats['ventas']) ?></strong></article>
        </div>
        <section class="dashboard-panel">
            <div class="section-head">
                <h2>Seguimiento general de pedidos</h2>
                <a class="btn secondary small" href="/admin/pedidos.php">Gestionar pedidos</a>
            </div>
            <div class="tracking-grid">
                <?php foreach ($allStates as $state): ?>
                    <article>
                        <span><?= e($state) ?></span>
                        <strong><?= (int) ($stateCounts[$state] ?? 0) ?></strong>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
        <section class="dashboard-panel">
            <div class="section-head">
                <h2>Ultimos pedidos</h2>
            </div>
            <?php if ($orders): ?>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Pedido</th><th>Cliente</th><th>Total</th><th>Pago</th><th>Estado</th><th>Seguimiento</th></tr></thead>
                        <tbody>
                        <?php foreach ($orders as $order): ?>
                            <?php $currentStep = array_search($order['estado'], $trackingSteps, true); ?>
                            <tr>
                                <td>#<?= (int) $order['id'] ?></td>
                                <td><?= e(($order['nombre'] ?? '') . ' ' . ($order['apellidos'] ?? '')) ?><br><?= e($order['correo'] ?? '') ?></td>
                                <td><?= money((float) ($order['total'] ?? 0)) ?></td>
                                <td><?= e($order['metodo_pago'] ?? 'Pendiente') ?></td>
                                <td><span class="status"><?= e($order['estado'] ?? 'Pendiente') ?></span></td>
                                <td>
                                    <strong class="progress-current">Va en: <?= e($order['estado'] ?? 'Pendiente') ?></strong>
                                    <div class="order-progress">
                                        <?php foreach ($trackingSteps as $i => $step): ?>
                                            <span class="<?= $currentStep !== false && $i <= $currentStep ? 'done' : '' ?>"><?= e($step) ?></span>
                                        <?php endforeach; ?>
                                        <?php if (($order['estado'] ?? '') === 'Cancelado'): ?><span class="cancelled-step">Cancelado</span><?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p>Aun no hay pedidos registrados.</p>
            <?php endif; ?>
        </section>
    </div>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
