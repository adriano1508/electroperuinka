<?php
$title = 'Productos | ElectroPeruInka';
require_once __DIR__ . '/includes/header.php';
$filters = [
    'q' => trim($_GET['q'] ?? ''),
    'categoria' => $_GET['categoria'] ?? '',
    'orden' => $_GET['orden'] ?? '',
];
$products = product_query($filters);
$cats = categories();
?>
<section class="page-title">
    <h1>Catalogo de productos</h1>
    <p>Busca por nombre, marca, modelo, categoria o precio.</p>
</section>
<section class="catalog-layout">
    <aside class="filters">
        <form method="get">
            <label>Buscar</label>
            <input name="q" value="<?= e($filters['q']) ?>" placeholder="Ej. Samsung, 18kg, cocina">
            <label>Categoria</label>
            <select name="categoria">
                <option value="">Todas</option>
                <?php foreach ($cats as $cat): ?>
                    <option value="<?= (int) $cat['id'] ?>" <?= (string) $filters['categoria'] === (string) $cat['id'] ? 'selected' : '' ?>><?= e($cat['nombre']) ?></option>
                <?php endforeach; ?>
            </select>
            <label>Filtro</label>
            <select name="orden">
                <option value="">Relevancia</option>
                <option value="menor_precio" <?= $filters['orden'] === 'menor_precio' ? 'selected' : '' ?>>Menor precio</option>
                <option value="mayor_precio" <?= $filters['orden'] === 'mayor_precio' ? 'selected' : '' ?>>Mayor precio</option>
                <option value="mas_vendidos" <?= $filters['orden'] === 'mas_vendidos' ? 'selected' : '' ?>>Mas vendidos</option>
                <option value="ofertas" <?= $filters['orden'] === 'ofertas' ? 'selected' : '' ?>>Ofertas</option>
                <option value="nuevos" <?= $filters['orden'] === 'nuevos' ? 'selected' : '' ?>>Nuevos productos</option>
            </select>
            <button class="btn full" type="submit">Aplicar filtros</button>
        </form>
    </aside>
    <div class="product-grid">
        <?php foreach ($products as $product): ?>
            <?php include __DIR__ . '/includes/product_card.php'; ?>
        <?php endforeach; ?>
        <?php if (!$products): ?><p>No se encontraron productos.</p><?php endif; ?>
    </div>
</section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
