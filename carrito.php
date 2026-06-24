<?php
$title = 'Carrito | ElectroPeruInka';
require_once __DIR__ . '/includes/funciones.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['product_id'] ?? 0);
    $_SESSION['cart'] ??= [];

    if ($action === 'add' && $id > 0) {
        $_SESSION['cart'][$id] = (int) ($_SESSION['cart'][$id] ?? 0) + 1;
        flash('Producto agregado al carrito.');
    }
    if ($action === 'remove' && $id > 0) {
        unset($_SESSION['cart'][$id]);
        flash('Producto eliminado del carrito.');
    }
    if ($action === 'update') {
        foreach ($_POST['qty'] ?? [] as $productId => $qty) {
            $qty = max(0, (int) $qty);
            if ($qty === 0) {
                unset($_SESSION['cart'][$productId]);
            } else {
                $_SESSION['cart'][(int) $productId] = $qty;
            }
        }
        flash('Carrito actualizado.');
    }
    if ($action === 'clear') {
        $_SESSION['cart'] = [];
        flash('Carrito vaciado.');
    }
    redirect('/carrito.php');
}

$items = cart_items();
$total = cart_total($items);
$trackingSteps = ['Pendiente', 'Confirmado', 'Preparando Pedido', 'En Camino', 'Llego al destino', 'Pedido Finalizado'];
$orders = [];
if (current_user()) {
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
}
require_once __DIR__ . '/includes/header.php';
?>
<section class="page-title">
    <h1>Carrito de compras</h1>
    <p>Revisa productos, cantidades, subtotales y total.</p>
</section>
<section class="section">
    <?php if ($items): ?>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="update">
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Imagen</th><th>Nombre</th><th>Precio</th><th>Cantidad</th><th>Subtotal</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($items as $item): ?>
                        <tr>
                            <td><img class="thumb" src="<?= e(product_image($item['imagen_principal'])) ?>" alt="<?= e($item['nombre']) ?>"></td>
                            <td><?= e($item['nombre']) ?></td>
                            <td><?= money((float) $item['precio']) ?></td>
                            <td><input class="qty" type="number" name="qty[<?= (int) $item['id'] ?>]" value="<?= (int) $item['cantidad'] ?>" min="0"></td>
                            <td><?= money((float) $item['subtotal']) ?></td>
                            <td><button class="link-btn" form="remove-<?= (int) $item['id'] ?>" type="submit">Quitar</button></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="cart-actions">
                <strong>Total: <?= money($total) ?></strong>
                <button class="btn secondary" type="submit">Actualizar cantidad</button>
                <a class="btn" href="/checkout.php">Comprar productos</a>
            </div>
        </form>
        <?php foreach ($items as $item): ?>
            <form id="remove-<?= (int) $item['id'] ?>" method="post">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="remove">
                <input type="hidden" name="product_id" value="<?= (int) $item['id'] ?>">
            </form>
        <?php endforeach; ?>
        <form method="post" class="mt">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="clear">
            <button class="link-btn" type="submit">Vaciar carrito</button>
        </form>
    <?php else: ?>
        <p>Tu carrito esta vacio.</p>
        <a class="btn" href="/productos.php">Ir al catalogo</a>
    <?php endif; ?>
</section>
<?php if (current_user()): ?>
<section class="section">
    <div class="section-head">
        <h2>Mis compras registradas</h2>
        <a class="btn secondary small" href="/pedidos.php">Ver todos mis pedidos</a>
    </div>
    <?php if ($orders): ?>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Pedido</th><th>Fecha</th><th>Total</th><th>Pago</th><th>Estado actual</th><th>Seguimiento</th></tr></thead>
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
    <?php else: ?>
        <p>Aun no tienes compras registradas con esta cuenta.</p>
    <?php endif; ?>
</section>
<?php else: ?>
<section class="section">
    <p>Inicia sesion para ver tus compras registradas y el estado de tus pedidos.</p>
    <a class="btn" href="/login.php">Iniciar sesion</a>
</section>
<?php endif; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
