<?php
require_once __DIR__ . '/funciones.php';
$user = current_user();
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'ElectroPeruInka') ?></title>
    <link rel="stylesheet" href="/assets/css/styles.css">
</head>
<body>
<header class="site-header">
    <div class="topbar">Venta online de electrodomesticos en todo el Peru | Precios en Soles (S/)</div>
    <nav class="navbar">
        <a class="brand" href="/index.php">Electro<span>PeruInka</span></a>
        <button class="nav-toggle" type="button" aria-label="Abrir menu">&#9776;</button>
        <div class="nav-links">
            <a href="/index.php">Inicio</a>
            <a href="/productos.php">Productos</a>
            <a href="/categorias.php">Categorias</a>
            <a href="/ofertas.php">Ofertas</a>
            <a href="/nosotros.php">Nosotros</a>
            <a href="/contacto.php">Contacto</a>
            <a href="/carrito.php">Carrito</a>
            <?php if ($user): ?>
                <a href="/perfil.php">Mi Perfil</a>
                <a href="/direcciones.php">Direcciones</a>
                <a href="/login.php?tipo=admin&fresh=1">Admin</a>
                <a href="/logout.php">Salir</a>
            <?php else: ?>
                <a href="/login.php">Login</a>
                <a href="/login.php?tipo=admin&fresh=1">Admin</a>
                <a class="btn small" href="/register.php">Registro</a>
            <?php endif; ?>
        </div>
    </nav>
</header>
<main>
<?php if ($message = flash()): ?>
    <div class="alert <?= e($message['type']) ?>"><?= e($message['message']) ?></div>
<?php endif; ?>
