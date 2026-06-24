<?php
$title = 'Admin Clientes | ElectroPeruInka';
require_once __DIR__ . '/../includes/auth.php';
require_admin();
require_once __DIR__ . '/../includes/header.php';
if (database_ready()) {
    $clients = db_all('SELECT u.*, COUNT(p.id) AS pedidos, COALESCE(SUM(p.total),0) AS total_compras FROM usuarios u INNER JOIN roles r ON r.id = u.rol_id LEFT JOIN pedidos p ON p.usuario_id = u.id WHERE r.nombre = "Cliente" GROUP BY u.id ORDER BY u.created_at DESC');
} else {
    $orders = demo_orders_load();
    $demoUsers = [
        'cliente@electroperuinka.pe' => ['nombre' => 'Cliente Demo', 'apellidos' => '', 'dni' => '00000000', 'email' => 'cliente@electroperuinka.pe', 'telefono' => '999999999', 'rol' => 'Cliente'],
    ];
    foreach (demo_users_load() as $email => $user) {
        if (($user['rol'] ?? '') === 'Cliente') {
            $demoUsers[$email] = $user + ['email' => $email, 'apellidos' => '', 'dni' => '', 'telefono' => ''];
        }
    }
    foreach ($orders as $order) {
        $email = (string) ($order['usuario_email'] ?? $order['correo'] ?? '');
        if ($email !== '' && !isset($demoUsers[$email])) {
            $demoUsers[$email] = [
                'nombre' => $order['nombre'] ?? 'Cliente',
                'apellidos' => $order['apellidos'] ?? '',
                'dni' => $order['dni'] ?? '',
                'email' => $email,
                'telefono' => $order['telefono'] ?? '',
                'rol' => 'Cliente',
            ];
        }
    }

    $clients = [];
    foreach ($demoUsers as $email => $user) {
        $userOrders = array_values(array_filter($orders, fn($order) => ($order['usuario_email'] ?? '') === $email));
        $clients[] = [
            'nombre' => $user['nombre'] ?? 'Cliente',
            'apellidos' => $user['apellidos'] ?? '',
            'dni' => $user['dni'] ?? '',
            'email' => $user['email'] ?? $email,
            'telefono' => $user['telefono'] ?? '',
            'pedidos' => count($userOrders),
            'total_compras' => array_sum(array_column(array_filter($userOrders, fn($order) => ($order['estado'] ?? '') !== 'Cancelado'), 'total')),
        ];
    }
}
?>
<section class="page-title"><h1>Gestionar clientes</h1></section>
<section class="admin-shell">
    <?php include __DIR__ . '/menu.php'; ?>
    <div class="admin-content">
        <div class="table-wrap">
            <table>
                <thead><tr><th>Cliente</th><th>DNI</th><th>Correo</th><th>Telefono</th><th>Pedidos</th><th>Total compras</th></tr></thead>
                <tbody>
                <?php foreach ($clients as $client): ?>
                    <tr>
                        <td><?= e($client['nombre'] . ' ' . $client['apellidos']) ?></td>
                        <td><?= e($client['dni']) ?></td>
                        <td><?= e($client['email']) ?></td>
                        <td><?= e($client['telefono']) ?></td>
                        <td><?= (int) $client['pedidos'] ?></td>
                        <td><?= money((float) $client['total_compras']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
