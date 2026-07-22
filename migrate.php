<?php
/**
 * Crea las tablas si no existen y siembra celulares de demo (una sola vez).
 * Se ejecuta al arrancar el contenedor, antes de levantar el servidor PHP.
 */
require __DIR__ . '/config/db.php';

$pdo = getPDO();

$pdo->exec("
    CREATE TABLE IF NOT EXISTS usuarios (
        id SERIAL PRIMARY KEY,
        nombre VARCHAR(255) NOT NULL,
        email VARCHAR(255) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        cargo VARCHAR(100) DEFAULT 'Vendedor',
        created_at TIMESTAMP DEFAULT now()
    );
");

$pdo->exec("
    CREATE TABLE IF NOT EXISTS celulares (
        id SERIAL PRIMARY KEY,
        nombre VARCHAR(255) NOT NULL,
        marca VARCHAR(100) NOT NULL,
        modelo VARCHAR(100) NOT NULL,
        imei VARCHAR(20) UNIQUE,
        codigo_barras VARCHAR(100) UNIQUE NOT NULL,
        capacidad_gb INTEGER,
        color VARCHAR(50),
        estado_fisico VARCHAR(20) DEFAULT 'Nuevo',
        bateria_pct SMALLINT,
        stock INTEGER DEFAULT 0,
        precio NUMERIC(10,2) NOT NULL,
        creado_por VARCHAR(255),
        cargo VARCHAR(100),
        estado VARCHAR(20) DEFAULT 'Disponible',
        created_at TIMESTAMP DEFAULT now(),
        updated_at TIMESTAMP DEFAULT now()
    );
");

$pdo->exec("
    CREATE TABLE IF NOT EXISTS cambios_celulares (
        id SERIAL PRIMARY KEY,
        celular_id INTEGER,
        celular_nombre VARCHAR(255),
        accion VARCHAR(20),
        usuario VARCHAR(255),
        detalle TEXT,
        created_at TIMESTAMP DEFAULT now()
    );
");

echo "Tablas listas.\n";

// Siembra datos de demo solo si la tabla está vacía y SEED_DEMO_DATA=true
if ((getenv('SEED_DEMO_DATA') ?: '') === 'true') {
    $count = (int) $pdo->query('SELECT COUNT(*) AS c FROM celulares')->fetch()['c'];

    if ($count === 0) {
        $demo = [
            ['iPhone 15 Pro', 'Apple', 'iPhone 15 Pro', '351234567891001', '194253407770', 256, 'Titanio Negro', 'Nuevo', null, 12, 24999.00, 'Almacén'],
            ['iPhone 14', 'Apple', 'iPhone 14', '351234567891002', '194253000774', 128, 'Azul', 'Nuevo', null, 20, 15999.00, 'Almacén'],
            ['Galaxy S24 Ultra', 'Samsung', 'Galaxy S24 Ultra', '351234567891004', '887276800213', 512, 'Gris Titanio', 'Nuevo', null, 8, 27999.00, 'Almacén'],
            ['Galaxy A54', 'Samsung', 'Galaxy A54', '351234567891005', '887276630599', 128, 'Violeta', 'Nuevo', null, 18, 8999.00, 'Almacén'],
            ['Redmi Note 13 Pro', 'Xiaomi', 'Redmi Note 13 Pro', '351234567891007', '671234500123', 256, 'Negro', 'Nuevo', null, 25, 6499.00, 'Mostrador'],
            ['Redmi 12C', 'Xiaomi', 'Redmi 12C', '351234567891008', '671234500456', 64, 'Verde', 'Nuevo', null, 30, 2999.00, 'Mostrador'],
            ['Pixel 8', 'Google Pixel', 'Pixel 8', '351234567891010', '842776700123', 128, 'Obsidiana', 'Nuevo', null, 6, 14999.00, 'Almacén'],
            ['Pixel 7', 'Google Pixel', 'Pixel 7', '351234567891011', '842776700456', 128, 'Blanco Nieve', 'Usado', 88, 4, 9999.00, 'Bodega'],
            ['Moto G Power', 'Motorola', 'Moto G Power', '351234567891012', '840247500123', 128, 'Azul Marino', 'Nuevo', null, 15, 4999.00, 'Mostrador'],
            ['Huawei P60 Pro', 'Huawei', 'P60 Pro', '351234567891014', '694814700123', 256, 'Dorado', 'Nuevo', null, 2, 16999.00, 'Bodega'],
            ['Oppo Reno 10', 'Oppo', 'Reno 10', '351234567891016', '695412300123', 256, 'Plata Glaciar', 'Nuevo', null, 11, 9999.00, 'Almacén'],
            ['iPhone 13 (Usado)', 'Apple', 'iPhone 13', '351234567891018', '194252099901', 128, 'Rojo', 'Usado', 91, 3, 11999.00, 'Bodega'],
            ['Poco X6 Pro', 'Xiaomi', 'Poco X6 Pro', '351234567891009', '671234500789', 512, 'Amarillo', 'Nuevo', null, 0, 9499.00, 'Bodega'],
            ['Huawei Nova 11', 'Huawei', 'Nova 11', '351234567891015', '694814700456', 128, 'Verde Menta', 'Nuevo', null, 0, 7499.00, 'Bodega'],
        ];

        $stmt = $pdo->prepare("
            INSERT INTO celulares
                (nombre, marca, modelo, imei, codigo_barras, capacidad_gb, color, estado_fisico, bateria_pct, stock, precio, cargo, estado, creado_por)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)
        ");

        foreach ($demo as $c) {
            $estado = $c[9] <= 0 ? 'Sin existencia' : 'Disponible';
            $stmt->execute([...$c, $estado, 'Demo Seed']);
        }

        echo "Se sembraron " . count($demo) . " celulares de demo.\n";
    }
}
