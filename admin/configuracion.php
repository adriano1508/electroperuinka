<?php
$title = 'Configuración | ElectroPeruInka';
require_once __DIR__ . '/../includes/funciones.php';
require_admin();
require_once __DIR__ . '/../includes/header.php';
?>
<section class="page-title"><h1>Configuración</h1><p>Parametros operativos del sistema.</p></section>
<section class="admin-shell">
    <?php include __DIR__ . '/menu.php'; ?>
    <div class="admin-content">
        <div class="form-card wide">
            <h2>Seguridad y despliegue</h2>
            <p><strong>Moneda:</strong> Soles Peruanos (S/)</p>
            <p><strong>Registro administrador:</strong> protegido por contraseña empresarial interna.</p>
            <p><strong>Imagenes:</strong> almacenadas en <code>/assets/img/productos/</code>.</p>
            <p><strong>Base de datos:</strong> MariaDB con PDO y prepared statements.</p>
            <p><strong>Produccion:</strong> preparado para Apache/Nginx en Debian 13 sobre AWS EC2.</p>
        </div>
    </div>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
