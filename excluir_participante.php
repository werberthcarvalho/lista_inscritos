<?php
// Arquivo: excluir_participante.php

require_once 'config.php';
// Adiciona a conexão
$conn = getConnection();
header('Content-Type: application/json');

// 1. Verifica se o método é POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['erro' => 'Método não permitido.']);
    exit;
}

// 2. Valida o ID
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    echo json_encode(['erro' => 'ID de participante inválido.']);
    exit;
}

try {
    // 3. Prepara a consulta DELETE
    // O uso de prepared statements previne SQL Injection.
    $stmt = $conn->prepare("DELETE FROM participantes WHERE id = ?");
    
    // 4. Executa a consulta
    $success = $stmt->execute([$id]);

    if ($success && $stmt->rowCount() > 0) {
        // Sucesso na exclusão
        echo json_encode(['sucesso' => true, 'mensagem' => 'Participante excluído com sucesso.']);
    } else if ($stmt->rowCount() === 0) {
        // Participante não encontrado
        echo json_encode(['erro' => 'Participante não encontrado (ID: ' . $id . ').']);
    } else {
         // Erro genérico
        echo json_encode(['erro' => 'Erro ao excluir o participante.']);
    }

} catch (PDOException $e) {
    // Loga o erro em vez de mostrar ao usuário final
    error_log("Erro ao excluir participante: " . $e->getMessage());
    echo json_encode(['erro' => 'Erro no banco de dados.']);
}
?>