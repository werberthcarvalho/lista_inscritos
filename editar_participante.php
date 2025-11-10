<?php
require_once 'config.php';

// Verifica ID e permissões
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: lista_inscritos.php");
    exit;
}

$id = (int)$_GET['id'];

// Processar formulário se for POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validação e sanitização dos dados
    $dados = [
        'nome' => filter_input(INPUT_POST, 'nome', FILTER_SANITIZE_STRING),
        'email' => filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL),
        // ... outros campos
    ];
    
    try {
        $stmt = $conn->prepare("UPDATE participants SET 
                               nome = ?, email = ?, telefone = ?, 
                               cidade = ?, genero = ?, status = ?
                               WHERE id = ?");
        
        $stmt->execute([
            $dados['nome'],
            $dados['email'],
            // ... outros campos
            $id
        ]);
        
        $_SESSION['sucesso'] = 'Dados atualizados com sucesso!';
        header("Location: detalhes.php?id=" . $id);
        exit;
        
    } catch(PDOException $e) {
        $_SESSION['erro'] = 'Erro ao atualizar: ' . $e->getMessage();
    }
}

// Carrega dados atuais
try {
    $stmt = $conn->prepare("SELECT * FROM participants WHERE id = ?");
    $stmt->execute([$id]);
    $participante = $stmt->fetch();
    
    if (!$participante) {
        $_SESSION['erro'] = 'Participante não encontrado';
        header("Location: lista_inscritos.php");
        exit;
    }
} catch(PDOException $e) {
    die("Erro ao carregar dados: " . $e->getMessage());
}
?>

<!-- Formulário de edição -->
<!DOCTYPE html>
<html>
<head>
    <title>Editar Participante</title>
    <!-- Inclua seus CSS -->
</head>
<body>
    <div class="container">
        <h2>Editar Participante</h2>
        
        <form method="POST">
            <!-- Campos do formulário -->
            <div class="mb-3">
                <label class="form-label">Nome</label>
                <input type="text" name="nome" class="form-control" 
                       value="<?= htmlspecialchars($participante['nome']) ?>" required>
            </div>
            
            <!-- Adicione outros campos conforme necessário -->
            
            <button type="submit" class="btn btn-primary">Salvar Alterações</button>
        </form>
    </div>
</body>
</html>