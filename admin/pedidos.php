<?php
$title = 'Admin Pedidos | ElectroPeruInka';
require_once __DIR__ . '/../includes/funciones.php';
require_admin();
$states = ['Pendiente','Confirmado','Preparando Pedido','En Camino','Llego al destino','Pedido Finalizado','Cancelado'];
$cutoff = date('Y-m-d H:i:s', time() - 86400);
if (database_ready()) {
    $cancelledOrders = db_all(
        'SELECT p.*, (SELECT metodo FROM pagos WHERE pedido_id = p.id ORDER BY id DESC LIMIT 1) AS metodo_pago, MAX(h.created_at) AS cancelado_at
         FROM pedidos p
         LEFT JOIN historial_estados h ON h.pedido_id = p.id AND h.estado = "Cancelado"
         WHERE p.estado = "Cancelado"
         GROUP BY p.id
         HAVING COALESCE(MAX(h.created_at), p.created_at) >= ?
         ORDER BY COALESCE(MAX(h.created_at), p.created_at) DESC',
        [$cutoff]
    );
} else {
    $cancelledOrders = array_values(array_filter(demo_orders_load(), function ($order) use ($cutoff) {
        $cancelledAt = (string) ($order['updated_at'] ?? $order['created_at'] ?? '');
        return ($order['estado'] ?? '') === 'Cancelado' && $cancelledAt >= $cutoff;
    }));
    usort($cancelledOrders, fn($a, $b) => strcmp((string) ($b['updated_at'] ?? $b['created_at'] ?? ''), (string) ($a['updated_at'] ?? $a['created_at'] ?? '')));
}

if (($_GET['descargar'] ?? '') === 'cancelados_24h') {
    $download = [];
    foreach ($cancelledOrders as $order) {
        $download[] = [
            'pedido' => '#' . (int) $order['id'],
            'cliente' => trim(($order['nombre'] ?? '') . ' ' . ($order['apellidos'] ?? '')),
            'correo' => $order['correo'] ?? '',
            'telefono' => $order['telefono'] ?? '',
            'direccion' => [
                'direccion' => $order['direccion'] ?? '',
                'distrito' => $order['distrito'] ?? '',
                'provincia' => $order['provincia'] ?? '',
                'departamento' => $order['departamento'] ?? '',
            ],
            'total' => (float) ($order['total'] ?? 0),
            'metodo_pago' => $order['metodo_pago'] ?? 'Pendiente',
            'estado' => $order['estado'] ?? 'Cancelado',
            'fecha_pedido' => $order['created_at'] ?? '',
            'fecha_cancelacion' => $order['cancelado_at'] ?? $order['updated_at'] ?? '',
        ];
    }
    header('Content-Type: application/json; charset=UTF-8');
    header('Content-Disposition: attachment; filename="pedidos_cancelados_24h.json"');
    echo json_encode($download, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $state = (string) ($_POST['estado'] ?? 'Pendiente');
    if (!in_array($state, $states, true)) {
        flash('Estado de pedido no valido.', 'error');
        redirect('/admin/pedidos.php');
    }

    if (!database_ready()) {
        demo_order_update_status((int) $_POST['id'], $state);
        flash('Estado de pedido actualizado.');
        redirect('/admin/pedidos.php');
    }
    db_exec('UPDATE pedidos SET estado = ? WHERE id = ?', [$state, $_POST['id']]);
    db_exec('INSERT INTO historial_estados (pedido_id, estado, comentario) VALUES (?, ?, ?)', [$_POST['id'], $state, 'Estado actualizado por administrador']);
    flash('Estado de pedido actualizado.');
    redirect('/admin/pedidos.php');
}
if (database_ready()) {
    $orders = db_all('SELECT * FROM pedidos WHERE estado <> "Cancelado" ORDER BY created_at DESC');
} else {
    $orders = array_values(array_filter(demo_orders_load(), fn($order) => ($order['estado'] ?? '') !== 'Cancelado'));
    usort($orders, fn($a, $b) => strcmp((string) ($b['created_at'] ?? ''), (string) ($a['created_at'] ?? '')));
}
require_once __DIR__ . '/../includes/header.php';
?>
<section class="page-title"><h1>Gestionar pedidos</h1></section>
<section class="admin-shell">
    <?php include __DIR__ . '/menu.php'; ?>
    <div class="admin-content">
        <?php if (!database_ready()): ?><div class="admin-warning">Modo demo: los pedidos se guardan localmente hasta conectar MariaDB.</div><?php endif; ?>
        <div class="table-wrap">
            <table>
                <thead><tr><th>ID</th><th>Cliente</th><th>Contacto</th><th>Entrega</th><th>Total</th><th>Pago</th><th>Estado</th><th>Actualizar</th></tr></thead>
                <tbody>
                <?php foreach ($orders as $order): ?>
                    <tr>
                        <form method="post">
                            <td>#<?= (int) $order['id'] ?></td>
                            <td><?= e($order['nombre'] . ' ' . $order['apellidos']) ?></td>
                            <td><?= e($order['correo']) ?><br><?= e($order['telefono']) ?></td>
                            <td><?= e(($order['direccion'] ?? '') . ', ' . ($order['distrito'] ?? '') . ', ' . ($order['provincia'] ?? '') . ', ' . ($order['departamento'] ?? '')) ?></td>
                            <td><?= money((float) $order['total']) ?></td>
                            <td><?= e(database_ready() ? (db_one('SELECT metodo FROM pagos WHERE pedido_id = ? ORDER BY id DESC LIMIT 1', [$order['id']])['metodo'] ?? 'Pendiente') : ($order['metodo_pago'] ?? 'Pendiente')) ?></td>
                            <td><select name="estado"><?php foreach ($states as $state): ?><option <?= $order['estado'] === $state ? 'selected' : '' ?>><?= e($state) ?></option><?php endforeach; ?></select></td>
                            <td>
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="id" value="<?= (int) $order['id'] ?>">
                                <button class="btn secondary" type="submit">Guardar</button>
                            </td>
                        </form>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="section-head mt">
            <h2>Pedidos cancelados en las ultimas 24 horas</h2>
            <a class="btn secondary small" href="/admin/pedidos.php?descargar=cancelados_24h">Descargar JSON emergencia</a>
        </div>
        <?php if ($cancelledOrders): ?>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>ID</th><th>Cliente</th><th>Contacto</th><th>Entrega</th><th>Total</th><th>Pago</th><th>Cancelado</th></tr></thead>
                    <tbody>
                    <?php foreach ($cancelledOrders as $order): ?>
                        <tr>
                            <td>#<?= (int) $order['id'] ?></td>
                            <td><?= e(($order['nombre'] ?? '') . ' ' . ($order['apellidos'] ?? '')) ?></td>
                            <td><?= e($order['correo'] ?? '') ?><br><?= e($order['telefono'] ?? '') ?></td>
                            <td><?= e(($order['direccion'] ?? '') . ', ' . ($order['distrito'] ?? '') . ', ' . ($order['provincia'] ?? '') . ', ' . ($order['departamento'] ?? '')) ?></td>
                            <td><?= money((float) ($order['total'] ?? 0)) ?></td>
                            <td><?= e($order['metodo_pago'] ?? 'Pendiente') ?></td>
                            <td><span class="status"><?= e($order['cancelado_at'] ?? $order['updated_at'] ?? 'Ultimas 24h') ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p>No hay pedidos cancelados en las ultimas 24 horas.</p>
        <?php endif; ?>
    </div>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
