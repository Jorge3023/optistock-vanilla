<?php
require __DIR__ . '/_bootstrap.php';

$user = require_auth();
$pdo = getPDO();
$method = $_SERVER['REQUEST_METHOD'];

function registrar_cambio(PDO $pdo, ?int $celularId, string $nombre, string $accion, string $usuario, string $detalle): void
{
    $stmt = $pdo->prepare('INSERT INTO cambios_celulares (celular_id, celular_nombre, accion, usuario, detalle) VALUES (?,?,?,?,?)');
    $stmt->execute([$celularId, $nombre, $accion, $usuario, $detalle]);
}

function validar_celular(array $in): array
{
    foreach (['nombre', 'marca', 'modelo', 'codigo_barras', 'estado_fisico', 'precio', 'stock'] as $campo) {
        if (!isset($in[$campo]) || $in[$campo] === '') {
            return [null, "El campo '{$campo}' es requerido."];
        }
    }
    if (!in_array($in['estado_fisico'], ['Nuevo', 'Usado'], true)) {
        return [null, "estado_fisico debe ser 'Nuevo' o 'Usado'."];
    }
    if ((float)$in['precio'] < 0 || (int)$in['stock'] < 0) {
        return [null, 'Precio y stock deben ser positivos.'];
    }

    return [[
        'nombre'        => trim($in['nombre']),
        'marca'         => trim($in['marca']),
        'modelo'        => trim($in['modelo']),
        'imei'          => trim($in['imei'] ?? '') !== '' ? trim($in['imei']) : null,
        'codigo_barras' => trim($in['codigo_barras']),
        'capacidad_gb'  => isset($in['capacidad_gb']) && $in['capacidad_gb'] !== '' ? (int)$in['capacidad_gb'] : null,
        'color'         => trim($in['color'] ?? '') !== '' ? trim($in['color']) : null,
        'estado_fisico' => $in['estado_fisico'],
        'bateria_pct'   => isset($in['bateria_pct']) && $in['bateria_pct'] !== '' ? (int)$in['bateria_pct'] : null,
        'stock'         => (int)$in['stock'],
        'precio'        => (float)$in['precio'],
        'cargo'         => trim($in['cargo'] ?? '') !== '' ? trim($in['cargo']) : null,
    ], null];
}

switch ($method) {

    case 'GET':
        $search = trim($_GET['search'] ?? '');
        $estado = trim($_GET['estado'] ?? '');

        $sql = 'SELECT * FROM celulares WHERE 1=1';
        $params = [];

        if ($search !== '') {
            $sql .= ' AND (nombre ILIKE ? OR marca ILIKE ? OR modelo ILIKE ? OR imei ILIKE ? OR codigo_barras ILIKE ?)';
            $like = "%{$search}%";
            array_push($params, $like, $like, $like, $like, $like);
        }
        if ($estado !== '') {
            $sql .= ' AND estado = ?';
            $params[] = $estado;
        }
        $sql .= ' ORDER BY created_at DESC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        respond(['data' => $stmt->fetchAll()]);
        break;

    case 'POST':
        [$data, $error] = validar_celular(json_input());
        if ($error) respond(['error' => $error], 422);

        $data['estado'] = $data['stock'] <= 0 ? 'Sin existencia' : 'Disponible';
        $data['creado_por'] = $user['nombre'];
        $data['cargo'] = $data['cargo'] ?? $user['cargo'];

        try {
            $stmt = $pdo->prepare("
                INSERT INTO celulares
                    (nombre, marca, modelo, imei, codigo_barras, capacidad_gb, color, estado_fisico, bateria_pct, stock, precio, creado_por, cargo, estado)
                VALUES
                    (:nombre, :marca, :modelo, :imei, :codigo_barras, :capacidad_gb, :color, :estado_fisico, :bateria_pct, :stock, :precio, :creado_por, :cargo, :estado)
                RETURNING *
            ");
            $stmt->execute($data);
            $celular = $stmt->fetch();
        } catch (PDOException $e) {
            respond(['error' => 'El IMEI o código de barras ya está en uso.'], 422);
        }

        registrar_cambio($pdo, $celular['id'], $celular['nombre'], 'creado', $user['nombre'], "Stock inicial: {$celular['stock']}, precio: \${$celular['precio']}");
        respond(['data' => $celular], 201);
        break;

    case 'PUT':
        $id = (int) ($_GET['id'] ?? 0);
        if (!$id) respond(['error' => 'ID requerido'], 400);

        $stmt = $pdo->prepare('SELECT * FROM celulares WHERE id = ?');
        $stmt->execute([$id]);
        $actual = $stmt->fetch();
        if (!$actual) respond(['error' => 'Celular no encontrado'], 404);

        [$data, $error] = validar_celular(json_input());
        if ($error) respond(['error' => $error], 422);

        $data['estado'] = $data['stock'] <= 0 ? 'Sin existencia' : 'Disponible';
        $data['id'] = $id;

        try {
            $stmt = $pdo->prepare("
                UPDATE celulares SET
                    nombre = :nombre, marca = :marca, modelo = :modelo, imei = :imei, codigo_barras = :codigo_barras,
                    capacidad_gb = :capacidad_gb, color = :color, estado_fisico = :estado_fisico, bateria_pct = :bateria_pct,
                    stock = :stock, precio = :precio, cargo = :cargo, estado = :estado, updated_at = now()
                WHERE id = :id
                RETURNING *
            ");
            $stmt->execute($data);
            $celular = $stmt->fetch();
        } catch (PDOException $e) {
            respond(['error' => 'El IMEI o código de barras ya está en uso.'], 422);
        }

        $cambios = [];
        foreach (['nombre', 'precio', 'stock', 'estado'] as $campo) {
            if ((string)$actual[$campo] !== (string)$celular[$campo]) {
                $cambios[] = "{$campo}: '{$actual[$campo]}' → '{$celular[$campo]}'";
            }
        }
        registrar_cambio($pdo, $id, $celular['nombre'], 'editado', $user['nombre'], $cambios ? implode(', ', $cambios) : 'Sin cambios detectados');

        respond(['data' => $celular]);
        break;

    case 'DELETE':
        $id = (int) ($_GET['id'] ?? 0);
        if (!$id) respond(['error' => 'ID requerido'], 400);

        $stmt = $pdo->prepare('SELECT * FROM celulares WHERE id = ?');
        $stmt->execute([$id]);
        $celular = $stmt->fetch();
        if (!$celular) respond(['error' => 'Celular no encontrado'], 404);

        $pdo->prepare('DELETE FROM celulares WHERE id = ?')->execute([$id]);
        registrar_cambio($pdo, $id, $celular['nombre'], 'eliminado', $user['nombre'], "Stock al momento de eliminar: {$celular['stock']}");

        respond(['ok' => true]);
        break;

    default:
        respond(['error' => 'Método no soportado'], 405);
}
