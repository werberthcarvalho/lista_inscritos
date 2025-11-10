<?php
require_once 'config.php';

// Verifica se o usuário tem permissão (adicione sua lógica de autenticação aqui)
// if (!usuario_autenticado()) { header('Location: login.php'); exit; }

// Obtém parâmetros de data
$inicio = $_GET['inicio'] ?? null;
$fim = $_GET['fim'] ?? null;

// Prepara a consulta
$sql = "SELECT nome, email, telefone, status, data_inscricao FROM participantes";
$params = [];

if ($inicio && $fim) {
    $sql .= " WHERE DATE(data_inscricao) BETWEEN ? AND ?";
    $params = [$inicio, $fim];
}

$sql .= " ORDER BY data_inscricao DESC";

// Executa a consulta
$stmt = $conn->prepare($sql);
$stmt->execute($params);
$participantes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Configura headers para download
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=inscritos_' . date('Y-m-d') . '.csv');

// Cria saída CSV
$output = fopen('php://output', 'w');

// Cabeçalhos do CSV
fputcsv($output, [
    'Nome', 
    'E-mail', 
    'Telefone', 
    'Status', 
    'Data Inscrição'
], ';');

// Dados
foreach ($participantes as $participante) {
    fputcsv($output, [
        $participante['nome'],
        $participante['email'],
        $participante['telefone'],
        $participante['status'],
        $participante['data_inscricao']
    ], ';');
}

fclose($output);
exit;