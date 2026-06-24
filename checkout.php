<?php
$title = 'Checkout | ElectroPeruInka';
require_once __DIR__ . '/includes/funciones.php';
if (!current_user()) {
    $_SESSION['redirect_after_login'] = '/checkout.php';
    flash('Para realizar una compra primero debes ingresar con tu cuenta de cliente.', 'error');
    redirect('/login.php');
}

$items = cart_items();
if (!$items) {
    flash('Agrega productos antes de comprar.', 'error');
    redirect('/productos.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $required = ['nombre', 'apellidos', 'dni', 'correo', 'telefono', 'direccion', 'distrito', 'provincia', 'departamento', 'metodo_pago'];
    foreach ($required as $field) {
        if (trim((string) ($_POST[$field] ?? '')) === '') {
            flash('Completa todos los datos obligatorios para confirmar la compra.', 'error');
            redirect('/checkout.php');
        }
    }

    $method = (string) $_POST['metodo_pago'];
    $paymentRequired = match ($method) {
        'Yape' => ['yape_operacion'],
        'Plin' => ['plin_operacion'],
        'Transferencia Bancaria' => ['banco', 'transferencia_operacion'],
        'Tarjeta' => ['tarjeta_numero', 'tarjeta_titular', 'tarjeta_vencimiento', 'tarjeta_cvv'],
        default => [],
    };
    foreach ($paymentRequired as $field) {
        if (trim((string) ($_POST[$field] ?? '')) === '') {
            flash('Completa los datos del metodo de pago seleccionado.', 'error');
            redirect('/checkout.php');
        }
    }

    $paymentDetails = [
        'Yape' => 'Operacion Yape: ' . trim((string) ($_POST['yape_operacion'] ?? '')),
        'Plin' => 'Operacion Plin: ' . trim((string) ($_POST['plin_operacion'] ?? '')),
        'Transferencia Bancaria' => 'Banco: ' . trim((string) ($_POST['banco'] ?? '')) . ' | Operacion: ' . trim((string) ($_POST['transferencia_operacion'] ?? '')),
        'Tarjeta' => 'Tarjeta terminada en ' . substr(preg_replace('/\D+/', '', (string) ($_POST['tarjeta_numero'] ?? '')), -4),
        'Contra Entrega' => 'Pago contra entrega al recibir el producto',
    ];

    if (!database_ready()) {
        $order = demo_order_store($_POST + ['detalle_pago' => $paymentDetails[$method] ?? ''], $items, cart_total($items));
        $_SESSION['cart'] = [];
        $_SESSION['last_order'] = $order;
        flash('Compra registrada correctamente. Estado: Pendiente.');
        redirect('/compra_finalizada.php');
    }

    try {
        $pdo = getPDO();
        $pdo->beginTransaction();
        $userId = current_user()['id'] ?? null;
        db_exec(
            'INSERT INTO pedidos (usuario_id, nombre, apellidos, dni, correo, telefono, direccion, distrito, provincia, departamento, total, estado) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$userId, $_POST['nombre'], $_POST['apellidos'], $_POST['dni'], $_POST['correo'], $_POST['telefono'], $_POST['direccion'], $_POST['distrito'], $_POST['provincia'], $_POST['departamento'], cart_total($items), 'Pendiente']
        );
        $pedidoId = (int) $pdo->lastInsertId();
        foreach ($items as $item) {
            db_exec('INSERT INTO detalle_pedidos (pedido_id, producto_id, cantidad, precio_unitario, subtotal) VALUES (?, ?, ?, ?, ?)', [$pedidoId, $item['id'], $item['cantidad'], $item['precio'], $item['subtotal']]);
            db_exec('UPDATE productos SET stock = GREATEST(stock - ?, 0) WHERE id = ?', [$item['cantidad'], $item['id']]);
        }
        db_exec('INSERT INTO pagos (pedido_id, metodo, monto, estado) VALUES (?, ?, ?, ?)', [$pedidoId, $method, cart_total($items), 'Pendiente']);
        db_exec('INSERT INTO historial_estados (pedido_id, estado, comentario) VALUES (?, ?, ?)', [$pedidoId, 'Pendiente', 'Pedido creado desde checkout. ' . ($paymentDetails[$method] ?? '')]);
        if ($userId) {
            db_exec('INSERT INTO direcciones (usuario_id, direccion, distrito, provincia, departamento) VALUES (?, ?, ?, ?, ?)', [$userId, $_POST['direccion'], $_POST['distrito'], $_POST['provincia'], $_POST['departamento']]);
        }
        $pdo->commit();
        $_SESSION['last_order'] = [
            'id' => $pedidoId,
            'nombre' => $_POST['nombre'],
            'apellidos' => $_POST['apellidos'],
            'telefono' => $_POST['telefono'],
            'direccion' => $_POST['direccion'],
            'distrito' => $_POST['distrito'],
            'provincia' => $_POST['provincia'],
            'departamento' => $_POST['departamento'],
            'metodo_pago' => $method,
            'total' => cart_total($items),
            'estado' => 'Pendiente',
        ];
        $_SESSION['cart'] = [];
        flash('Compra registrada correctamente. Estado: Pendiente.');
        redirect('/compra_finalizada.php');
    } catch (Throwable $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash('No se pudo registrar la compra.', 'error');
        redirect('/checkout.php');
    }
}
require_once __DIR__ . '/includes/header.php';
?>
<section class="form-page">
    <form class="form-card wide" method="post">
        <h1>Checkout</h1>
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <div class="grid-2">
            <label>Nombre<input name="nombre" required></label>
            <label>Apellidos<input name="apellidos" required></label>
            <label>DNI<input name="dni" maxlength="8" required></label>
            <label>Correo<input type="email" name="correo" required></label>
            <label>Telefono<input name="telefono" required></label>
            <label>Direccion<input name="direccion" required></label>
            <label>Distrito<input name="distrito" required></label>
            <label>Provincia<input name="provincia" required></label>
            <label>Departamento<input name="departamento" required></label>
            <label>Metodo de pago
                <select name="metodo_pago" id="metodo_pago" required>
                    <option>Yape</option><option>Plin</option><option>Transferencia Bancaria</option><option>Tarjeta</option><option>Contra Entrega</option>
                </select>
            </label>
        </div>
        <div class="payment-box" data-payment="Yape">
            <h3>Datos para pago con Yape</h3>
            <p>Numero de Yape: <strong>921622539</strong></p>
            <label>Numero de operacion<input name="yape_operacion" placeholder="Ejemplo: 854712"></label>
        </div>
        <div class="payment-box" data-payment="Plin">
            <h3>Datos para pago con Plin</h3>
            <p>Numero de Plin: <strong>921622539</strong></p>
            <label>Numero de operacion<input name="plin_operacion" placeholder="Ejemplo: 774512"></label>
        </div>
        <div class="payment-box" data-payment="Transferencia Bancaria">
            <h3>Datos para transferencia bancaria</h3>
            <div class="grid-2">
                <label>Banco<input name="banco" placeholder="BCP, Interbank, BBVA, etc."></label>
                <label>Numero de operacion<input name="transferencia_operacion" placeholder="Codigo de transferencia"></label>
            </div>
        </div>
        <div class="payment-box" data-payment="Tarjeta">
            <h3>Pasarela de pago con tarjeta</h3>
            <div class="grid-2">
                <label>Numero de tarjeta<input name="tarjeta_numero" inputmode="numeric" maxlength="19" placeholder="0000 0000 0000 0000"></label>
                <label>Titular<input name="tarjeta_titular" placeholder="Nombre como aparece en la tarjeta"></label>
                <label>Vencimiento<input name="tarjeta_vencimiento" placeholder="MM/AA"></label>
                <label>CVV<input name="tarjeta_cvv" inputmode="numeric" maxlength="4" placeholder="123"></label>
            </div>
        </div>
        <div class="payment-box" data-payment="Contra Entrega">
            <h3>Pago contra entrega</h3>
            <p>Pagas cuando recibes el producto. Conserva tu direccion de vivienda y telefono actualizados para coordinar la entrega.</p>
        </div>
        <div class="checkout-total">Total a pagar: <strong><?= money(cart_total($items)) ?></strong></div>
        <button class="btn full" type="submit">Confirmar compra</button>
    </form>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
