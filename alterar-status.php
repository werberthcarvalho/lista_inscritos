<?php
require_once 'config.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? null;
    $acao = $_POST['acao'] ?? null;

    if (!$id || !$acao) {
        echo json_encode(['erro' => 'Dados inválidos.']);
        exit;
    }

    $status = match ($acao) {
        'confirmar' => 'confirmado',
        'cancelar' => 'cancelado',
        'desmarcar' => 'pendente',
        default => null
    };

    if (!$status) {
        echo json_encode(['erro' => 'Ação inválida.']);
        exit;
    }

    try {
        $stmt = $conn->prepare("UPDATE participantes SET status = ? WHERE id = ?");
        $stmt->execute([$status, $id]);
        echo json_encode(['sucesso' => true, 'novoStatus' => $status]);
    } catch (PDOException $e) {
        echo json_encode(['erro' => 'Erro no banco de dados.']);
    }
} else {
    echo json_encode(['erro' => 'Método não permitido.']);
}
