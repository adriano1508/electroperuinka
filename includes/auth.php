<?php
declare(strict_types=1);

require_once __DIR__ . '/funciones.php';

function demo_users_path(): string
{
    return __DIR__ . '/../database/demo_users.json';
}

function demo_users_load(): array
{
    $path = demo_users_path();
    if (!is_file($path)) {
        return [];
    }

    $users = json_decode((string) file_get_contents($path), true);
    return is_array($users) ? $users : [];
}

function demo_users_save(array $users): void
{
    file_put_contents(demo_users_path(), json_encode($users, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

function login_user(string $email, string $password): bool
{
    if (!database_ready()) {
        $demoUsers = [
            'admin@electroperuinka.pe' => ['password_hash' => password_hash('123456789', PASSWORD_DEFAULT), 'nombre' => 'Administrador Demo', 'rol' => 'Administrador'],
            'cliente@electroperuinka.pe' => ['password_hash' => password_hash('123456789', PASSWORD_DEFAULT), 'nombre' => 'Cliente Demo', 'rol' => 'Cliente'],
        ];
        foreach (demo_users_load() as $demoEmail => $demoUser) {
            $demoUsers[$demoEmail] = $demoUser;
        }

        $demo = $demoUsers[$email] ?? null;
        if (!$demo || !password_verify($password, $demo['password_hash'] ?? '')) {
            return false;
        }

        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => 0,
            'nombre' => $demo['nombre'],
            'email' => $email,
            'rol' => $demo['rol'],
            'demo' => true,
        ];

        return true;
    }

    $user = db_one('SELECT u.*, r.nombre AS rol FROM usuarios u INNER JOIN roles r ON r.id = u.rol_id WHERE u.email = ? AND u.activo = 1', [$email]);
    if (!$user || !password_verify($password, $user['password'])) {
        return false;
    }

    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id' => (int) $user['id'],
        'nombre' => $user['nombre'],
        'email' => $user['email'],
        'rol' => $user['rol'],
    ];

    return true;
}

function register_user(array $data, string $role = 'Cliente'): int
{
    if (!database_ready()) {
        $users = demo_users_load();
        $users[$data['email']] = [
            'password_hash' => password_hash($data['password'], PASSWORD_DEFAULT),
            'nombre' => $data['nombre'],
            'apellidos' => $data['apellidos'] ?? '',
            'email' => $data['email'],
            'telefono' => $data['telefono'] ?? '',
            'dni' => $data['dni'] ?? '',
            'rol' => $role,
        ];
        demo_users_save($users);

        $_SESSION['user'] = [
            'id' => 0,
            'nombre' => $data['nombre'],
            'email' => $data['email'],
            'rol' => $role,
            'demo' => true,
        ];

        return 0;
    }

    $roleRow = db_one('SELECT id FROM roles WHERE nombre = ?', [$role]);
    if (!$roleRow) {
        throw new RuntimeException('Rol no configurado.');
    }

    $hash = password_hash($data['password'], PASSWORD_DEFAULT);
    db_exec(
        'INSERT INTO usuarios (rol_id, nombre, apellidos, email, telefono, dni, password) VALUES (?, ?, ?, ?, ?, ?, ?)',
        [(int) $roleRow['id'], $data['nombre'], $data['apellidos'], $data['email'], $data['telefono'] ?? null, $data['dni'] ?? null, $hash]
    );

    $userId = (int) getPDO()->lastInsertId();
    if ($role === 'Administrador') {
        db_exec('INSERT INTO administradores (usuario_id, cargo) VALUES (?, ?)', [$userId, 'Administrador']);
    } else {
        db_exec('INSERT INTO clientes (usuario_id) VALUES (?)', [$userId]);
    }

    return $userId;
}
