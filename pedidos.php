<?php
$title = 'Mis Pedidos | ElectroPeruInka';
require_once __DIR__ . '/includes/funciones.php';
require_login();
require_once __DIR__ . '/includes/header.php';
$trackingSteps = ['Pendiente', 'Confirmado', 'Preparando Pedido', 'En Camino', 'Llego al destino', 'Pedido Finalizado'];
if (database_ready()) {
    try {
        $orders = db_all(
            'SELECT p.*, (SELECT metodo FROM pagos WHERE pedido_id = p.id ORDER BY id DESC LIMIT 1) AS metodo_pago FROM pedidos p WHERE p.usuario_id = ? ORDER BY p.created_at DESC',
            [current_user()['id']]
        );
    } catch (Throwable) {
        $orders = demo_orders_for_current_user();
    }
} else {
    $orders = demo_orders_for_current_user();
}
?>
<section class="page-title">
    <h1>Mis Pedidos</h1>
    <p>Historial de compras y estado de pedidos.</p>
</section>
<section class="section">
    <div class="table-wrap">
        <table>
            <thead><tr><th>Pedido</th><th>Fecha</th><th>Total</th><th>Pago</th><th>Estado actual</th><th>Seguimiento del pedido</th></tr></thead>
            <tbody>
            <?php foreach ($orders as $order): ?>
                <?php $currentStep = array_search($order['estado'], $trackingSteps, true); ?>
                <tr>
                    <td>#<?= (int) $order['id'] ?></td>
                    <td><?= e($order['created_at']) ?></td>
                    <td><?= money((float) $order['total']) ?></td>
                    <td><?= e($order['metodo_pago'] ?? 'Pendiente') ?></td>
                    <td><span class="status"><?= e($order['estado']) ?></span></td>
                    <td>
                        <strong class="progress-current">Tu pedido va en: <?= e($order['estado']) ?></strong>
                        <div class="order-progress">
                            <?php foreach ($trackingSteps as $i => $step): ?>
                                <span class="<?= $currentStep !== false && $i <= $currentStep ? 'done' : '' ?>"><?= e($step) ?></span>
                            <?php endforeach; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if (!$orders): ?><p>Aun no tienes pedidos.</p><?php endif; ?>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
