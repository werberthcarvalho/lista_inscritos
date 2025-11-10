<?php
session_start();

// Verifica se já está logado
if (isset($_SESSION['usuario_autenticado'])) {
    header('Location: lista_inscritos.php');
    exit;
}

// Simulação de autenticação (substitua por consulta ao banco)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    // Em produção, use password_verify() com hash do banco
    if ($username === 'admin' && $password === 'senha_segura') {
        $_SESSION['usuario_autenticado'] = true;
        $_SESSION['usuario_id'] = 1; // ID do usuário no banco
        $_SESSION['usuario_nome'] = 'Administrador';
        
        // Redireciona para a página inicial
        header('Location: lista_inscritos.php');
        exit;
    } else {
        $erro = 'Credenciais inválidas';
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Login - Cursognosis</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-4">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white text-center">
                        <h4>Acesso Restrito</h4>
                    </div>
                    <div class="card-body">
                        <?php if (isset($erro)): ?>
                            <div class="alert alert-danger"><?= htmlspecialchars($erro) ?></div>
                        <?php endif; ?>
                        
                        <form method="POST">
                            <div class="mb-3">
                                <label for="username" class="form-label">Usuário</label>
                                <input type="text" class="form-control" id="username" name="username" required>
                            </div>
                            <div class="mb-3">
                                <label for="password" class="form-label">Senha</label>
                                <input type="password" class="form-control" id="password" name="password" required>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">Entrar</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>