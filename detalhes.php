<?php
require_once 'config.php';
$conn = getConnection();

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['erro'] = 'ID inválido.';
    header("Location: lista_inscritos.php");
    exit;
}

$id = (int)$_GET['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dados = [
        'nome'           => filter_input(INPUT_POST, 'nome', FILTER_SANITIZE_STRING),
        'email'          => filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL),
        'telefone'       => filter_input(INPUT_POST, 'telefone', FILTER_SANITIZE_STRING),
        'cidade'         => filter_input(INPUT_POST, 'cidade', FILTER_SANITIZE_STRING),
        'genero'         => filter_input(INPUT_POST, 'genero', FILTER_SANITIZE_STRING),
        'participou_antes' => filter_input(INPUT_POST, 'participou_antes', FILTER_SANITIZE_STRING),
        'detalhe_evento' => filter_input(INPUT_POST, 'detalhe_evento', FILTER_SANITIZE_STRING),
        'status'         => filter_input(INPUT_POST, 'status', FILTER_SANITIZE_STRING),
        'mensagem'       => filter_input(INPUT_POST, 'mensagem', FILTER_SANITIZE_SPECIAL_CHARS),
        'como_soube'     => filter_input(INPUT_POST, 'como_soube', FILTER_SANITIZE_STRING)
    ];

    try {
        $stmt = $conn->prepare("UPDATE participantes SET 
            nome = ?, email = ?, telefone = ?, cidade = ?, genero = ?, 
            participou_antes = ?, detalhe_evento = ?, status = ?, 
            mensagem = ?, como_soube = ?
            WHERE id = ?");

        $stmt->execute([
            $dados['nome'],
            $dados['email'],
            $dados['telefone'],
            $dados['cidade'],
            $dados['genero'],
            $dados['participou_antes'],
            $dados['detalhe_evento'],
            $dados['status'],
            $dados['mensagem'],
            $dados['como_soube'],
            $id
        ]);

        $_SESSION['sucesso'] = 'Dados atualizados com sucesso!';
        header("Location: detalhes.php?id=$id");
        exit;

    } catch (PDOException $e) {
        $_SESSION['erro'] = 'Erro ao atualizar: ' . $e->getMessage();
    }
}

try {
    $stmt = $conn->prepare("SELECT * FROM participantes WHERE id = ?");
    $stmt->execute([$id]);
    $participante = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$participante) {
        $_SESSION['erro'] = 'Participante não encontrado.';
        header("Location: lista_inscritos.php");
        exit;
    }
} catch (PDOException $e) {
    die("Erro ao carregar dados: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Editar Participante</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container my-5">
    <div class="card shadow p-4 mx-auto" style="max-width: 720px;">
        <h2 class="text-center mb-4">Editar Participante</h2>

        <?php
            $statusAtual = $participante['status'] ?? 'pendente';
            $classeBadge = match ($statusAtual) {
                'confirmado' => 'success',
                'cancelado' => 'danger',
                default      => 'warning'
            };
            $icone = match ($statusAtual) {
                'confirmado' => '✅',
                'cancelado' => '❌',
                default      => '⏳'
            };
        ?>
        <div class="text-center mb-4">
            <span class="badge bg-<?= $classeBadge ?> px-3 py-2 fs-6">
                <?= $icone ?> Status atual: <?= ucfirst($statusAtual) ?>
            </span>
        </div>

        <?php if (isset($_SESSION['sucesso'])): ?>
            <div class="alert alert-success"> <?= $_SESSION['sucesso']; unset($_SESSION['sucesso']); ?> </div>
        <?php endif; ?>
        <?php if (isset($_SESSION['erro'])): ?>
            <div class="alert alert-danger"> <?= $_SESSION['erro']; unset($_SESSION['erro']); ?> </div>
        <?php endif; ?>

        <form method="POST" class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Nome</label>
                <input type="text" name="nome" class="form-control" required value="<?= htmlspecialchars($participante['nome']) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($participante['email']) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">Telefone</label>
                <input type="text" name="telefone" class="form-control" value="<?= htmlspecialchars($participante['telefone']) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">Cidade</label>
                <input type="text" name="cidade" class="form-control" value="<?= htmlspecialchars($participante['cidade']) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">Gênero</label>
                <select name="genero" class="form-select">
                    <option value="">Selecionar</option>
                    <option <?= $participante['genero'] === 'Masculino' ? 'selected' : '' ?>>Masculino</option>
                    <option <?= $participante['genero'] === 'Feminino' ? 'selected' : '' ?>>Feminino</option>
                    <option <?= $participante['genero'] === 'Outro' ? 'selected' : '' ?>>Outro</option>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Já participou antes?</label>
                <select name="participou_antes" class="form-select">
                    <option value="">Selecionar</option>
                    <option <?= $participante['participou_antes'] === 'Sim' ? 'selected' : '' ?>>Sim</option>
                    <option <?= $participante['participou_antes'] === 'Não' ? 'selected' : '' ?>>Não</option>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Como soube do evento?</label>
                <input type="text" name="como_soube" class="form-control" value="<?= htmlspecialchars($participante['como_soube']) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">Detalhe do evento</label>
                <input type="text" name="detalhe_evento" class="form-control" value="<?= htmlspecialchars($participante['detalhe_evento']) ?>">
            </div>
            <div class="col-12">
                <label class="form-label">Mensagem</label>
                <textarea name="mensagem" class="form-control" rows="3"><?= htmlspecialchars($participante['mensagem']) ?></textarea>
            </div>
            <div class="col-md-6">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="pendente" <?= $participante['status'] === 'pendente' ? 'selected' : '' ?>>Pendente</option>
                    <option value="confirmado" <?= $participante['status'] === 'confirmado' ? 'selected' : '' ?>>Confirmado</option>
                    <option value="cancelado" <?= $participante['status'] === 'cancelado' ? 'selected' : '' ?>>Cancelado</option>
                </select>
            </div>
            <div class="col-12 d-flex justify-content-between">
                <a href="lista_inscritos.php" class="btn btn-secondary">Voltar</a>
                <button type="submit" class="btn btn-primary">Salvar</button>
            </div>
        </form>
    </div>
</div>
</body>
</html>
