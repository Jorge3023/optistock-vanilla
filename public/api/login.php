<?php
require __DIR__ . '/_bootstrap.php';

$in = json_input();
$email = strtolower(trim($in['email'] ?? ''));
$password = $in['password'] ?? '';

$pdo = getPDO();
$stmt = $pdo->prepare('SELECT id, nombre, email, cargo, password FROM usuarios WHERE email = ?');
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password'])) {
    respond(['error' => 'Correo o contraseña incorrectos.'], 401);
}

unset($user['password']);
$_SESSION['user'] = $user;
respond(['user' => $user]);
