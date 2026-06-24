<form class="form-card wide" method="post" enctype="multipart/form-data">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <div class="grid-2">
        <label>Nombre<input name="nombre" value="<?= e($product['nombre'] ?? '') ?>" required></label>
        <label>Marca<input name="marca" value="<?= e($product['marca'] ?? '') ?>" required></label>
        <label>Modelo<input name="modelo" value="<?= e($product['modelo'] ?? '') ?>" required></label>
        <label>Categoria<select name="categoria_id" required>
            <?php foreach ($cats as $cat): ?>
                <option value="<?= (int) $cat['id'] ?>" <?= (int) ($product['categoria_id'] ?? 0) === (int) $cat['id'] ? 'selected' : '' ?>><?= e($cat['nombre']) ?></option>
            <?php endforeach; ?>
        </select></label>
        <label>Precio S/<input type="number" step="0.01" min="0" name="precio" value="<?= e((string) ($product['precio'] ?? '')) ?>" required></label>
        <label>Stock<input type="number" min="0" name="stock" value="<?= e((string) ($product['stock'] ?? '')) ?>" required></label>
        <label>Garantia<input name="garantia" value="<?= e($product['garantia'] ?? '12 meses') ?>" required></label>
        <label>Estado<select name="estado"><option>Disponible</option><option <?= ($product['estado'] ?? '') === 'Agotado' ? 'selected' : '' ?>>Agotado</option><option <?= ($product['estado'] ?? '') === 'Oferta' ? 'selected' : '' ?>>Oferta</option></select></label>
    </div>
    <label>Descripcion<textarea name="descripcion" rows="4" required><?= e($product['descripcion'] ?? '') ?></textarea></label>
    <label>Imagen principal<input type="file" name="imagen_principal" accept="image/jpeg,image/png,image/webp,image/avif,.jpg,.jpeg,.jfif,.png,.webp,.avif"></label>
    <label>Imagenes secundarias<input type="file" name="imagenes_secundarias[]" accept="image/jpeg,image/png,image/webp,image/avif,.jpg,.jpeg,.jfif,.png,.webp,.avif" multiple></label>
    <p class="login-help">Formatos permitidos para productos: JPG/JPEG/JFIF, PNG y WEBP. Si subes una imagen AVIF descargada, se convierte automaticamente a JPG.</p>
    <label class="check"><input type="checkbox" name="activo" <?= !isset($product) || ($product['activo'] ?? 0) ? 'checked' : '' ?>> Producto activo</label>
    <button class="btn full" type="submit">Guardar producto</button>
</form>
