<?php
$title = 'Admin Categorias | ElectroPeruInka';
require_once __DIR__ . '/../includes/funciones.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (!database_ready()) {
        flash('Modo demo: conecta MariaDB para guardar categorias reales.', 'error');
        redirect('/admin/categorias.php');
    }
    if (($_POST['action'] ?? '') === 'create') {
        db_exec('INSERT INTO categorias (nombre, descripcion) VALUES (?, ?)', [$_POST['nombre'], $_POST['descripcion'] ?? '']);
        flash('Categoria creada.');
    }
    if (($_POST['action'] ?? '') === 'update') {
        db_exec('UPDATE categorias SET nombre = ?, descripcion = ? WHERE id = ?', [$_POST['nombre'], $_POST['descripcion'] ?? '', $_POST['id']]);
        flash('Categoria actualizada.');
    }
    redirect('/admin/categorias.php');
}
$cats = categories();
require_once __DIR__ . '/../includes/header.php';
?>
<section class="page-title"><h1>Gestionar categorias</h1></section>
<section class="admin-shell">
    <?php include __DIR__ . '/menu.php'; ?>
    <div class="admin-content">
        <form class="form-card wide" method="post">
            <h2>Nueva categoria</h2>
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="create">
            <label>Nombre<input name="nombre" required></label>
            <label>Descripcion<input name="descripcion"></label>
            <button class="btn full" type="submit">Agregar categoria</button>
        </form>
        <div class="table-wrap mt">
            <table>
                <thead><tr><th>Nombre</th><th>Descripcion</th><th>Editar</th></tr></thead>
                <tbody>
                <?php foreach ($cats as $cat): ?>
                    <tr>
                        <form method="post">
                            <td><input name="nombre" value="<?= e($cat['nombre']) ?>"></td>
                            <td><input name="descripcion" value="<?= e($cat['descripcion'] ?? '') ?>"></td>
                            <td>
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="action" value="update">
                                <input type="hidden" name="id" value="<?= (int) $cat['id'] ?>">
                                <button class="btn secondary" type="submit">Guardar</button>
                            </td>
                        </form>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
