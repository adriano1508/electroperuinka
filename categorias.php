<?php
$title = 'Categorias | ElectroPeruInka';
require_once __DIR__ . '/includes/header.php';
$cats = categories();
?>
<section class="page-title">
    <h1>Categorias</h1>
    <p>Encuentra electrodomesticos por linea de producto.</p>
</section>
<section class="category-grid">
    <?php foreach ($cats as $cat): ?>
        <a class="category-card" href="/productos.php?categoria=<?= (int) $cat['id'] ?>">
            <span>▣</span>
            <strong><?= e($cat['nombre']) ?></strong>
        </a>
    <?php endforeach; ?>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
