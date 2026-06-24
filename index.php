<?php
$title = 'ElectroPeruInka | Inicio';
require_once __DIR__ . '/includes/header.php';
$featured = product_query(['orden' => 'nuevos']);
$featured = array_slice($featured, 0, 8);
?>
<section class="hero">
    <div class="hero-copy">
        <p class="eyebrow">los mejores precios solo lo encuentras aqui</p>
        <h1>ElectroPeruInka</h1>
        <p>Compra refrigeradoras, lavadoras, cocinas, televisores y mas con precios exclusivos en Soles Peruanos.</p>
        <div class="hero-actions">
            <a class="btn" href="/productos.php">Ver catalogo</a>
            <a class="btn secondary" href="/ofertas.php">Ver ofertas</a>
        </div>
    </div>
</section>

<section class="section">
    <div class="section-head">
        <h2>Productos destacados</h2>
        <a href="/productos.php">Ver todos</a>
    </div>
    <div class="product-grid">
        <?php foreach ($featured as $product): ?>
            <?php include __DIR__ . '/includes/product_card.php'; ?>
        <?php endforeach; ?>
    </div>
</section>

<section class="benefits">
    <article><strong>Envios a todo el Peru</strong><span>Gestion de direcciones y seguimiento de pedidos.</span></article>
    <article><strong>Pagos flexibles</strong><span>Yape, Plin, transferencia bancaria y contra entrega.</span></article>
    <article><strong>Compra segura</strong><span>Sesion protegida, validacion y control de roles.</span></article>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
