<article class="product-card">
    <a href="/productos.php?q=<?= urlencode($product['nombre']) ?>">
        <img src="<?= e(product_image($product['imagen_principal'] ?? null)) ?>" alt="<?= e($product['nombre']) ?>">
    </a>
    <div class="product-info">
        <span class="badge <?= e(strtolower($product['estado'])) ?>"><?= e($product['estado']) ?></span>
        <h3><?= e($product['nombre']) ?></h3>
        <p><?= e($product['marca']) ?> <?= e($product['modelo']) ?></p>
        <strong><?= money((float) $product['precio']) ?></strong>
        <form method="post" action="/carrito.php">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="add">
            <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
            <button class="btn full" type="submit">Agregar al carrito</button>
        </form>
    </div>
</article>
