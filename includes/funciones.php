<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

const MASTER_ADMIN_PASSWORD = '123456789';

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function money(float $amount): string
{
    return 'S/ ' . number_format($amount, 2, '.', ',');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function check_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!$token || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(419);
        exit('Token CSRF invalido.');
    }
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_admin(): bool
{
    return (current_user()['rol'] ?? '') === 'Administrador';
}

function require_login(): void
{
    if (!current_user()) {
        redirect('/login.php');
    }
}

function require_admin(): void
{
    require_login();
    if (!is_admin()) {
        http_response_code(403);
        exit('Acceso restringido al panel administrador.');
    }
}

function flash(?string $message = null, string $type = 'success'): ?array
{
    if ($message !== null) {
        $_SESSION['flash'] = ['message' => $message, 'type' => $type];
        return null;
    }

    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

function db_all(string $sql, array $params = []): array
{
    $stmt = getPDO()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function db_one(string $sql, array $params = []): ?array
{
    $stmt = getPDO()->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch();
    return $row ?: null;
}

function db_exec(string $sql, array $params = []): bool
{
    $stmt = getPDO()->prepare($sql);
    return $stmt->execute($params);
}

function demo_categories(): array
{
    $names = [
        'Refrigeradoras', 'Cocinas', 'Lavadoras', 'Secadoras', 'Televisores',
        'Microondas', 'Licuadoras', 'Batidoras', 'Cafeteras', 'Freidoras de Aire',
        'Aspiradoras', 'Campanas Extractoras', 'Congeladoras', 'Ventiladores',
        'Planchas', 'Purificadores de Aire', 'Termas Electricas',
        'Hervidores Electricos', 'Lavavajillas', 'Hornos Electricos',
    ];

    return array_map(fn($name, $i) => ['id' => $i + 1, 'nombre' => $name, 'descripcion' => ''], $names, array_keys($names));
}

function demo_products_path(): string
{
    return __DIR__ . '/../database/demo_products.json';
}

function demo_products_load(): array
{
    $path = demo_products_path();
    if (!is_file($path)) {
        return [];
    }

    $products = json_decode((string) file_get_contents($path), true);
    return is_array($products) ? $products : [];
}

function demo_products_save(array $products): void
{
    file_put_contents(demo_products_path(), json_encode(array_values($products), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

function demo_product_store(array $data, ?string $mainImage): void
{
    $products = demo_products_load();
    $categories = array_column(demo_categories(), 'nombre', 'id');
    $nextId = max(array_column(array_merge(demo_products(), $products), 'id') ?: [0]) + 1;
    $products[] = [
        'id' => $nextId,
        'categoria_id' => (int) $data['categoria_id'],
        'nombre' => $data['nombre'],
        'marca' => $data['marca'],
        'modelo' => $data['modelo'],
        'categoria_nombre' => $categories[(int) $data['categoria_id']] ?? 'Sin categoria',
        'precio' => (float) $data['precio'],
        'stock' => (int) $data['stock'],
        'garantia' => $data['garantia'],
        'descripcion' => $data['descripcion'],
        'estado' => $data['estado'],
        'imagen_principal' => $mainImage,
        'activo' => isset($data['activo']) ? 1 : 0,
        'created_at' => date('Y-m-d H:i:s'),
        'vendidos' => 0,
    ];
    demo_products_save($products);
}

function demo_orders_path(): string
{
    return __DIR__ . '/../database/demo_orders.json';
}

function demo_orders_load(): array
{
    $path = demo_orders_path();
    if (!is_file($path)) {
        return [];
    }

    $orders = json_decode((string) file_get_contents($path), true);
    return is_array($orders) ? $orders : [];
}

function demo_orders_save(array $orders): void
{
    file_put_contents(demo_orders_path(), json_encode(array_values($orders), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

function demo_order_store(array $data, array $items, float $total): array
{
    $orders = demo_orders_load();
    $nextId = max(array_column($orders, 'id') ?: [0]) + 1;
    $order = [
        'id' => $nextId,
        'usuario_id' => current_user()['id'] ?? 0,
        'usuario_email' => current_user()['email'] ?? $data['correo'],
        'nombre' => $data['nombre'],
        'apellidos' => $data['apellidos'],
        'dni' => $data['dni'],
        'correo' => $data['correo'],
        'telefono' => $data['telefono'],
        'direccion' => $data['direccion'],
        'distrito' => $data['distrito'],
        'provincia' => $data['provincia'],
        'departamento' => $data['departamento'],
        'metodo_pago' => $data['metodo_pago'],
        'detalle_pago' => $data['detalle_pago'] ?? '',
        'total' => $total,
        'estado' => 'Pendiente',
        'items' => $items,
        'created_at' => date('Y-m-d H:i:s'),
    ];

    $orders[] = $order;
    demo_orders_save($orders);

    return $order;
}

function demo_orders_for_current_user(): array
{
    $user = current_user();
    $orders = demo_orders_load();
    if (!$user) {
        return [];
    }

    $email = $user['email'] ?? '';
    $orders = array_filter($orders, function ($order) use ($email) {
        return ($order['usuario_email'] ?? '') === $email;
    });

    usort($orders, fn($a, $b) => strcmp((string) $b['created_at'], (string) $a['created_at']));
    return array_values($orders);
}

function demo_order_update_status(int $id, string $status): bool
{
    $orders = demo_orders_load();
    $updated = false;
    foreach ($orders as &$order) {
        if ((int) ($order['id'] ?? 0) === $id) {
            $order['estado'] = $status;
            $order['updated_at'] = date('Y-m-d H:i:s');
            $order['historial'] ??= [];
            $order['historial'][] = [
                'estado' => $status,
                'comentario' => 'Estado actualizado por administrador',
                'created_at' => date('Y-m-d H:i:s'),
            ];
            $updated = true;
            break;
        }
    }
    unset($order);

    if ($updated) {
        demo_orders_save($orders);
    }

    return $updated;
}

function demo_products(): array
{
    $products = [
        ['Refrigeradora Samsung No Frost 321L', 'Samsung', 'No Frost 321L', 'Refrigeradoras', 1899.00, 12, 'Disponible'],
        ['Lavadora LG 18kg Smart Inverter', 'LG', 'Smart Inverter 18kg', 'Lavadoras', 2199.00, 9, 'Disponible'],
        ['Cocina Mabe 6 hornillas', 'Mabe', '6 hornillas', 'Cocinas', 1299.00, 15, 'Disponible'],
        ['Microondas Panasonic 25L', 'Panasonic', '25L', 'Microondas', 399.00, 20, 'Oferta'],
        ['Licuadora Oster Clasica', 'Oster', 'Clasica', 'Licuadoras', 249.00, 24, 'Disponible'],
        ['Smart TV Samsung 55"', 'Samsung', '55 Smart TV', 'Televisores', 1799.00, 10, 'Oferta'],
        ['Freidora de Aire Imaco 6L', 'Imaco', '6L', 'Freidoras de Aire', 329.00, 18, 'Oferta'],
        ['Aspiradora Bosch 1800W', 'Bosch', '1800W', 'Aspiradoras', 459.00, 11, 'Disponible'],
        ['Terma Electrica Sole 50L', 'Sole', '50L', 'Termas Electricas', 699.00, 8, 'Disponible'],
        ['Hervidor Thomas 1.7L', 'Thomas', '1.7L', 'Hervidores Electricos', 129.00, 30, 'Disponible'],
        ['Plancha Philips Vapor', 'Philips', 'Vapor', 'Planchas', 159.00, 25, 'Disponible'],
        ['Campana Extractora Indurama', 'Indurama', 'Extractora', 'Campanas Extractoras', 599.00, 7, 'Disponible'],
        ['Congeladora Electrolux 200L', 'Electrolux', '200L', 'Congeladoras', 1499.00, 6, 'Disponible'],
        ['Cafetera Oster Programable', 'Oster', 'Programable', 'Cafeteras', 289.00, 14, 'Disponible'],
        ['Ventilador Miray', 'Miray', 'Domestico', 'Ventiladores', 179.00, 22, 'Disponible'],
        ['Batidora KitchenAid', 'KitchenAid', 'Profesional', 'Batidoras', 1699.00, 5, 'Disponible'],
        ['Horno Electrico Imaco', 'Imaco', 'Electrico', 'Hornos Electricos', 399.00, 13, 'Oferta'],
        ['Secadora LG 20kg', 'LG', '20kg', 'Secadoras', 2899.00, 4, 'Disponible'],
        ['Purificador Xiaomi', 'Xiaomi', 'Air Purifier', 'Purificadores de Aire', 499.00, 16, 'Disponible'],
        ['Lavavajillas Bosch', 'Bosch', 'Automatico', 'Lavavajillas', 2499.00, 3, 'Disponible'],
    ];

    $categoryIds = array_column(demo_categories(), 'id', 'nombre');
    $imagePaths = [
        'refrigeradora-samsung.jpg',
        'lavadora-lg.jpg',
        'cocina-mabe.jpg',
        'microondas-panasonic.jpg',
        'licuadora-oster.jpg',
        'smart-tv-samsung.jpg',
        'freidora-imaco.jpg',
        'aspiradora-bosch.jpg',
        'terma-sole.jpg',
        'hervidor-thomas.jpg',
        'plancha-philips.jpg',
        'campana-indurama.jpg',
        'congeladora-electrolux.jpg',
        'cafetera-oster.jpg',
        'ventilador-miray.jpg',
        'batidora-kitchenaid.jpg',
        'horno-imaco.jpg',
        'secadora-lg.jpg',
        'purificador-xiaomi.jpg',
        'lavavajillas-bosch.jpg',
    ];

    $initial = array_map(function ($row, $i) use ($categoryIds, $imagePaths) {
        return [
            'id' => $i + 1,
            'categoria_id' => $categoryIds[$row[3]] ?? 0,
            'nombre' => $row[0],
            'marca' => $row[1],
            'modelo' => $row[2],
            'categoria_nombre' => $row[3],
            'precio' => $row[4],
            'stock' => $row[5],
            'garantia' => '12 meses',
            'descripcion' => 'Electrodomestico seleccionado para el catalogo inicial de ElectroPeruInka.',
            'estado' => $row[6],
            'imagen_principal' => '/assets/img/productos/' . $imagePaths[$i],
            'activo' => 1,
            'created_at' => date('Y-m-d H:i:s', time() - ($i * 3600)),
            'vendidos' => 0,
        ];
    }, $products, array_keys($products));

    return array_values(array_merge($initial, demo_products_load()));
}

function filter_demo_products(array $filters = []): array
{
    $products = demo_products();
    $q = mb_strtolower(trim((string) ($filters['q'] ?? '')));
    if ($q !== '') {
        $products = array_filter($products, function ($product) use ($q) {
            $text = mb_strtolower($product['nombre'] . ' ' . $product['marca'] . ' ' . $product['modelo'] . ' ' . $product['categoria_nombre'] . ' ' . $product['precio']);
            return str_contains($text, $q);
        });
    }

    if (!empty($filters['categoria'])) {
        $products = array_filter($products, fn($product) => (int) $product['categoria_id'] === (int) $filters['categoria']);
    }

    if (!empty($filters['oferta']) || ($filters['orden'] ?? '') === 'ofertas') {
        $products = array_filter($products, fn($product) => $product['estado'] === 'Oferta');
    }

    usort($products, match ($filters['orden'] ?? '') {
        'menor_precio' => fn($a, $b) => $a['precio'] <=> $b['precio'],
        'mayor_precio' => fn($a, $b) => $b['precio'] <=> $a['precio'],
        'nuevos' => fn($a, $b) => strcmp($b['created_at'], $a['created_at']),
        default => fn($a, $b) => strcmp($a['nombre'], $b['nombre']),
    });

    return array_values($products);
}

function categories(): array
{
    if (!database_ready()) {
        return demo_categories();
    }

    try {
        $rows = db_all('SELECT * FROM categorias ORDER BY nombre');
        return $rows ?: demo_categories();
    } catch (Throwable) {
        return demo_categories();
    }
}

function product_query(array $filters = []): array
{
    if (!database_ready()) {
        return filter_demo_products($filters);
    }

    $where = ['p.activo = 1'];
    $params = [];

    if (!empty($filters['q'])) {
        $where[] = '(p.nombre LIKE :q OR p.marca LIKE :q OR p.modelo LIKE :q OR c.nombre LIKE :q OR CAST(p.precio AS CHAR) LIKE :q)';
        $params['q'] = '%' . $filters['q'] . '%';
    }

    if (!empty($filters['categoria'])) {
        $where[] = 'c.id = :categoria';
        $params['categoria'] = (int) $filters['categoria'];
    }

    if (!empty($filters['oferta'])) {
        $where[] = 'p.estado = "Oferta"';
    }

    if (($filters['orden'] ?? '') === 'ofertas') {
        $where[] = 'p.estado = "Oferta"';
    }

    $order = match ($filters['orden'] ?? '') {
        'menor_precio' => 'p.precio ASC',
        'mayor_precio' => 'p.precio DESC',
        'mas_vendidos' => 'vendidos DESC, p.nombre ASC',
        'nuevos' => 'p.created_at DESC',
        default => 'p.nombre ASC',
    };

    $sql = 'SELECT p.*, c.nombre AS categoria_nombre,
            COALESCE((SELECT SUM(dp.cantidad) FROM detalle_pedidos dp WHERE dp.producto_id = p.id), 0) AS vendidos
            FROM productos p
            INNER JOIN categorias c ON c.id = p.categoria_id
            WHERE ' . implode(' AND ', $where) . '
            ORDER BY ' . $order;

    try {
        $rows = db_all($sql, $params);
        return $rows ?: filter_demo_products($filters);
    } catch (Throwable) {
        return filter_demo_products($filters);
    }
}

function product_image(?string $path): string
{
    return $path ?: '/assets/img/productos/placeholder.svg';
}

function cart_items(): array
{
    $cart = $_SESSION['cart'] ?? [];
    if (!$cart) {
        return [];
    }

    $ids = array_map('intval', array_keys($cart));
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    try {
        if (!database_ready()) {
            throw new RuntimeException('Base de datos no disponible.');
        }
        $products = db_all("SELECT * FROM productos WHERE id IN ($placeholders)", $ids);
    } catch (Throwable) {
        $demo = demo_products();
        $products = array_values(array_filter($demo, fn($product) => in_array((int) $product['id'], $ids, true)));
    }
    $items = [];

    foreach ($products as $product) {
        $qty = max(1, (int) ($cart[$product['id']] ?? 1));
        $product['cantidad'] = $qty;
        $product['subtotal'] = (float) $product['precio'] * $qty;
        $items[] = $product;
    }

    return $items;
}

function cart_total(array $items): float
{
    return array_sum(array_column($items, 'subtotal'));
}

function upload_product_image(array $file): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('No se pudo subir la imagen.');
    }

    $allowed = ['image/jpeg' => 'jpg', 'image/pjpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $mime = function_exists('mime_content_type') ? (string) mime_content_type($file['tmp_name']) : '';
    $extension = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
    $extensionMap = ['jpg' => 'jpg', 'jpeg' => 'jpg', 'jfif' => 'jpg', 'png' => 'png', 'webp' => 'webp'];

    if ($mime === 'image/avif' || $extension === 'avif') {
        if (!function_exists('imagecreatefromavif') || !function_exists('imagejpeg')) {
            throw new RuntimeException('La imagen AVIF no se puede convertir en este servidor. Use JPG, PNG o WEBP.');
        }

        $image = imagecreatefromavif($file['tmp_name']);
        if (!$image) {
            throw new RuntimeException('No se pudo leer la imagen AVIF descargada.');
        }

        $name = uniqid('producto_', true) . '.jpg';
        $target = __DIR__ . '/../assets/img/productos/' . $name;
        if (!imagejpeg($image, $target, 90)) {
            imagedestroy($image);
            throw new RuntimeException('No se pudo convertir la imagen AVIF a JPG.');
        }
        imagedestroy($image);

        return '/assets/img/productos/' . $name;
    }

    $finalExtension = $allowed[$mime] ?? $extensionMap[$extension] ?? null;
    if (!$finalExtension) {
        throw new RuntimeException('Formato de imagen no permitido. Use JPG, PNG o WEBP. Si la imagen descargada es AVIF, el sistema la convierte a JPG.');
    }

    $name = uniqid('producto_', true) . '.' . $finalExtension;
    $target = __DIR__ . '/../assets/img/productos/' . $name;
    if (!move_uploaded_file($file['tmp_name'], $target)) {
        throw new RuntimeException('No se pudo guardar la imagen.');
    }

    return '/assets/img/productos/' . $name;
}
