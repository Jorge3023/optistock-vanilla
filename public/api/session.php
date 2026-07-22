<?php
require __DIR__ . '/_bootstrap.php';

if (empty($_SESSION['user'])) {
    respond(['user' => null], 200);
}

respond(['user' => $_SESSION['user']]);
