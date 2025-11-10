<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    $csrf_token = $_POST['csrf_token'] ?? '';

    if (!$id || $csrf_token !== $_SESSION['csrf_token']) {
        $_SESSION['erro'] = 'Acesso inválido.';
        header("Location: lista_inscritos.php");
        exit;
    }

    try {
        $conn = getConnection();

        $stmt = $conn->prepare("UPDATE participantes SET status = 'CONFIRMADO' WHERE id = ?");
        $stmt->execute([$id]);

        $_SESSION['sucesso'] = "Participante confirmado com sucesso!";
        header("Location: lista_inscritos.php");
        exit;

    } catch (PDOException $e) {
        error_log("Erro ao confirmar inscrição: " . $e->getMessage());
        $_SESSION['erro'] = "Erro ao confirmar inscrição.";
        header("Location: lista_inscritos.php");
        exit;
    }
} else {
    header("Location: lista_inscritos.php");
    exit;
}
