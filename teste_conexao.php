<?php
require_once __DIR__ . '/config.php';

try {
    $stmt = $conn->query("SELECT 1");
    echo "Conexão bem-sucedida!";
} catch (PDOException $e) {
    echo "Erro: " . $e->getMessage();
}