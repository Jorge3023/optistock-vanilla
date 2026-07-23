<?php
require __DIR__ . '/_bootstrap.php';

function email_dominio_permitido(string $email): bool
{
    $permitidos = ['gmail.com', 'hotmail.com', 'live.com'];
    $dominio = strtolower(substr(strrchr($email, '@'), 1));
    return in_array($dominio, $permitidos, true);
}

function email_dominio_existe(string $email): bool
{
    // Verifica que el dominio tenga servidores de correo (MX) válidos.
    // No confirma que el buzón específico exista (eso requiere un correo
    // de confirmación real), pero descarta dominios/erratas inventadas.
    $dominio = substr(strrchr($email, '@'), 1);
    return checkdnsmx($dominio);
}

function validar_password(string $password, string $nombre, string $email): ?string
{
    if (strlen($password) < 8) {
        return 'La contraseña debe tener al menos 8 caracteres.';
    }
    if (!preg_match('/^[A-Z]/', $password)) {
        return 'La contraseña debe iniciar con una letra mayúscula.';
    }
    if (!preg_match('/[a-z]/', $password)) {
        return 'La contraseña debe incluir al menos una letra minúscula.';
    }
    if (!preg_match('/[0-9]/', $password)) {
        return 'La contraseña debe incluir al menos un número.';
    }
    if (!preg_match('/[^A-Za-z0-9]/', $password)) {
        return 'La contraseña debe incluir al menos un símbolo especial (ej. !@#$%&*).';
    }

    // No debe contener el nombre ni la parte local del correo
    $localEmail = strtolower(strstr($email, '@', true) ?: $email);
    $nombreLimpio = strtolower(str_replace(' ', '', $nombre));
    $passLower = strtolower($password);

    if (strlen($nombreLimpio) >= 3 && str_contains($passLower, $nombreLimpio)) {
        return 'La contraseña no debe contener tu nombre.';
    }
    if (strlen($localEmail) >= 3 && str_contains($passLower, $localEmail)) {
        return 'La contraseña no debe contener tu correo.';
    }

    // Patrones débiles comunes
    $patronesDebiles = ['12345', '123456', '1234567', '11111', '00000', 'qwerty', 'abcdef', 'password', 'contraseña'];
    foreach ($patronesDebiles as $patron) {
        if (str_contains($passLower, $patron)) {
            return 'La contraseña no debe contener patrones comunes como "12345" o "qwerty".';
        }
    }

    // 3+ dígitos consecutivos ascendentes o descendentes (ej. 234, 567, 321)
    if (preg_match('/(?:012|123|234|345|456|567|678|789|987|876|765|654|543|432|321|210)/', $password)) {
        return 'La contraseña no debe contener secuencias numéricas obvias.';
    }

    // Mismo carácter repetido 3+ veces seguidas (ej. aaa, 111)
    if (preg_match('/(.)\1\1/', $password)) {
        return 'La contraseña no debe repetir el mismo carácter 3 o más veces seguidas.';
    }

    return null; // válida
}

$in = json_input();
$nombre = trim($in['nombre'] ?? '');
$email = strtolower(trim($in['email'] ?? ''));
$password = $in['password'] ?? '';

if ($nombre === '' || $email === '') {
    respond(['error' => 'Nombre y correo son requeridos.'], 422);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    respond(['error' => 'El correo no tiene un formato válido.'], 422);
}

if (!email_dominio_permitido($email)) {
    respond(['error' => 'Solo se aceptan correos @gmail.com, @hotmail.com o @live.com por el momento.'], 422);
}

if (!email_dominio_existe($email)) {
    respond(['error' => 'El dominio de ese correo no parece existir. Verifica que esté bien escrito.'], 422);
}

$errorPassword = validar_password($password, $nombre, $email);
if ($errorPassword) {
    respond(['error' => $errorPassword], 422);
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
