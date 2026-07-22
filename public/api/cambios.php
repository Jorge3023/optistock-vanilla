<?php
require __DIR__ . '/_bootstrap.php';
require_auth();

$pdo = getPDO();
$stmt = $pdo->query('SELECT * FROM cambios_celulares ORDER BY created_at DESC LIMIT 100');
respond(['data' => $stmt->fetchAll()]);
