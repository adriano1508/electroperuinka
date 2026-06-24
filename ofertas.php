<?php
$title = 'Ofertas | ElectroPeruInka';
require_once __DIR__ . '/includes/header.php';
$products = product_query(['oferta' => true]);
?>
<section class="page-title offer">
    <h1>Ofertas ElectroPeruInka</h1>
    <p>Electrodomesticos en promocion con precios en Soles Peruanos.</p>
</section>
<section class="section">
    <div class="product-grid">
        <?php foreach ($products as $product): ?>
            <?php include __DIR__ . '/includes/product_card.php'; ?>
        <?php endforeach; ?>
        <?php if (!$products): ?><p>No hay ofertas activas.</p><?php endif; ?>
    </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
