<?php
$title = 'Compra finalizada | ElectroPeruInka';
require_once __DIR__ . '/includes/funciones.php';
$order = $_SESSION['last_order'] ?? null;
require_once __DIR__ . '/includes/header.php';
?>
<section class="form-page">
    <div class="form-card wide success-card">
        <h1>Compra finalizada</h1>
        <?php if ($order): ?>
            <p>Tu pedido fue registrado correctamente. Nuestro equipo se comunicara contigo para coordinar la entrega.</p>
            <div class="success-summary">
                <p><strong>Pedido:</strong> #<?= (int) $order['id'] ?></p>
                <p><strong>Cliente:</strong> <?= e(($order['nombre'] ?? '') . ' ' . ($order['apellidos'] ?? '')) ?></p>
                <p><strong>Telefono:</strong> <?= e($order['telefono'] ?? '') ?></p>
                <p><strong>Direccion:</strong> <?= e(($order['direccion'] ?? '') . ', ' . ($order['distrito'] ?? '') . ', ' . ($order['provincia'] ?? '') . ', ' . ($order['departamento'] ?? '')) ?></p>
                <p><strong>Metodo de pago:</strong> <?= e($order['metodo_pago'] ?? 'Pendiente') ?></p>
                <p><strong>Total:</strong> <?= money((float) ($order['total'] ?? 0)) ?></p>
                <p><strong>Estado:</strong> <?= e($order['estado'] ?? 'Pendiente') ?></p>
            </div>
        <?php else: ?>
            <p>No hay una compra reciente para mostrar.</p>
        <?php endif; ?>
        <div class="hero-actions">
            <a class="btn" href="/productos.php">Seguir comprando</a>
            <a class="btn secondary" href="/pedidos.php">Ver mis pedidos</a>
        </div>
    </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
