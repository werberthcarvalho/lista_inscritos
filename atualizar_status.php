<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: lista_inscritos.php');
    exit;
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$acao = $_POST['acao'] ?? '';
$csrf = $_POST['csrf_token'] ?? '';

if (!$id || $csrf !== $_SESSION['csrf_token']) {
    $_SESSION['erro'] = 'Requisição inválida.';
    header('Location: lista_inscritos.php');
    exit;
}

$statusMap = [
    'confirmar' => 'CONFIRMADO',
    'cancelar'  => 'CANCELADO',
    'desfazer'  => 'PENDENTE'
];

if (!array_key_exists($acao, $statusMap)) {
    $_SESSION['erro'] = 'Ação inválida.';
    header('Location: lista_inscritos.php');
    exit;
}

try {
    $conn = getConnection();
    $stmt = $conn->prepare("UPDATE participantes SET status = ? WHERE id = ?");
    $stmt->execute([$statusMap[$acao], $id]);

    $_SESSION['sucesso'] = "Status atualizado para: " . $statusMap[$acao];
    header('Location: lista_inscritos.php');
    exit;

} catch (PDOException $e) {
    error_log("Erro ao atualizar status: " . $e->getMessage());
    $_SESSION['erro'] = "Erro ao atualizar status.";
    header('Location: lista_inscritos.php');
    exit;
}
