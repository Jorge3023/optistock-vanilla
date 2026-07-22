<?php
require __DIR__ . '/_bootstrap.php';

$in = json_input();
$nombre = trim($in['nombre'] ?? '');
$email = strtolower(trim($in['email'] ?? ''));
$password = $in['password'] ?? '';

if ($nombre === '' || $email === '' || strlen($password) < 6) {
    respond(['error' => 'Nombre, correo y una contraseña de mínimo 6 caracteres son requeridos.'], 422);
}

$pdo = getPDO();

$stmt = $pdo->prepare('SELECT id FROM usuarios WHERE email = ?');
$stmt->execute([$email]);
if ($stmt->fetch()) {
    respond(['error' => 'Ese correo ya está registrado.'], 422);
}

$hash = password_hash($password, PASSWORD_BCRYPT);
$stmt = $pdo->prepare("INSERT INTO usuarios (nombre, email, password, cargo) VALUES (?, ?, ?, 'Vendedor') RETURNING id, nombre, email, cargo");
$stmt->execute([$nombre, $email, $hash]);
$user = $stmt->fetch();

$_SESSION['user'] = $user;
respond(['user' => $user]);
