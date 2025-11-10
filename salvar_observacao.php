<?php
require_once 'config.php';

header('Content-Type: application/json');

$response = [
    'success' => false,
    'message' => 'Ocorreu um erro inesperado.'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id']) && isset($_POST['observacao'])) {
    $id = $_POST['id'];
    $observacao = $_POST['observacao'];

    try {
        $sql = "UPDATE participantes SET observacao = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$observacao, $id]);

        $response['success'] = true;
        $response['message'] = 'Observação salva com sucesso.';
    } catch (PDOException $e) {
        $response['message'] = 'Erro no banco de dados: ' . $e->getMessage();
    }
} else {
    $response['message'] = 'Dados inválidos na requisição.';
}

echo json_encode($response);
?>