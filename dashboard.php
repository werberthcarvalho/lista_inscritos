<?php
require_once 'config.php';
// Nota: O arquivo 'config.php' já deve iniciar a sessão.
if (session_status() == PHP_SESSION_NONE) session_start();

// Filtro por data
$inicio = $_GET['inicio'] ?? null;
$fim = $_GET['fim'] ?? null;

// Função de contagem
function contar($conn, $status = null, $inicio = null, $fim = null) {
    $sql = "SELECT COUNT(*) FROM participantes";
    $cond = [];
    $params = [];

    if ($status) {
        $cond[] = "status = ?";
        $params[] = $status;
    }

    if ($inicio && $fim) {
        $cond[] = "DATE(data_inscricao) BETWEEN ? AND ?";
        $params[] = $inicio;
        $params[] = $fim;
    }

    if ($cond) $sql .= " WHERE " . implode(" AND ", $cond);
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchColumn();
}

// Para usar a função contar, precisamos da conexão, que é estabelecida em config.php
$conn = $GLOBALS['conn'] ?? null;
if (!$conn) {
    // Se a conexão não estiver disponível globalmente (depende da sua configuração exata), 
    // você precisará de uma forma de obtê-la, como chamar getConnection() se ela existir.
    // Assumindo que $conn está globalmente disponível via config.php.
    try {
        require_once 'conexao.php'; // Inclui a função getConnection
        $conn = getConnection();
    } catch (\Throwable $th) {
        // Fallback de erro
        die("Erro: Conexão com o banco de dados não estabelecida.");
    }
}


$total = contar($conn, null, $inicio, $fim);
$confirmados = contar($conn, 'confirmado', $inicio, $fim);
$pendentes = contar($conn, 'pendente', $inicio, $fim);
$cancelados = contar($conn, 'cancelado', $inicio, $fim);
?>
<!DOCTYPE html>
<html lang="pt-br" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - Gnosis</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <style>
        body { transition: background 0.3s, color 0.3s; }
        .theme-toggle { position: absolute; top: 1rem; right: 1rem; }
        .action-btns button { margin-right: 4px; }
    </style>
</head>
<body>

<div class="container py-4">
    <button class="btn btn-outline-dark theme-toggle">🌓 Alternar Tema</button>
    <h1 class="mb-4 text-center">📊 Painel de Inscrições</h1>

    <a href="exportar-inscritos.php?inicio=<?= $inicio ?>&fim=<?= $fim ?>" class="btn btn-success">
        📤 Exportar CSV (Excel)
    </a>

    <form method="get" class="row g-3 mb-4">
        <div class="col-md-3">
            <input type="date" name="inicio" value="<?= htmlspecialchars($inicio) ?>" class="form-control" placeholder="Início">
        </div>
        <div class="col-md-3">
            <input type="date" name="fim" value="<?= htmlspecialchars($fim) ?>" class="form-control" placeholder="Fim">
        </div>
        <div class="col-md-6 d-flex gap-2">
            <button type="submit" class="btn btn-primary">Filtrar</button>
            <a href="dashboard.php" class="btn btn-secondary">Limpar</a>
            <a href="exportar-inscritos.php?inicio=<?= $inicio ?>&fim=<?= $fim ?>" class="btn btn-success">Exportar CSV</a>
        </div>
    </form>

    <div class="row text-center g-4 mb-5">
        <div class="col-md-3"><div class="card border-primary shadow-sm"><div class="card-body"><h5 class="text-primary">Total</h5><p class="display-6"><?= $total ?></p></div></div></div>
        <div class="col-md-3"><div class="card border-success shadow-sm"><div class="card-body"><h5 class="text-success">Confirmados</h5><p class="display-6"><?= $confirmados ?></p></div></div></div>
        <div class="col-md-3"><div class="card border-warning shadow-sm"><div class="card-body"><h5 class="text-warning">Pendentes</h5><p class="display-6"><?= $pendentes ?></p></div></div></div>
        <div class="col-md-3"><div class="card border-danger shadow-sm"><div class="card-body"><h5 class="text-danger">Cancelados</h5><p class="display-6"><?= $cancelados ?></p></div></div></div>
    </div>

    <div class="row mb-5 justify-content-center">
        <div class="col-md-6">
            <canvas id="graficoStatus"></canvas>
        </div>
    </div>

    <table id="tabela" class="table table-bordered table-striped">
        <thead>
        <tr>
            <th>Nome</th>
            <th>Status</th>
            <th>Telefone</th>
            <th>Data</th>
            <th>Ações</th>
        </tr>
        </thead>
        <tbody>
        <?php
        $sql = "SELECT id, nome, status, telefone, data_inscricao, email FROM participantes";
        $cond = [];
        $params = [];

        if ($inicio && $fim) {
            $cond[] = "DATE(data_inscricao) BETWEEN ? AND ?";
            $params = [$inicio, $fim];
        }

        if ($cond) $sql .= " WHERE " . implode(" AND ", $cond);
        $sql .= " ORDER BY data_inscricao DESC LIMIT 100";

        $stmt = $conn->prepare($sql);
        $stmt->execute($params);

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row):
            $tel = preg_replace('/[^0-9]/', '', $row['telefone']);
            $msg = rawurlencode("Olá *{$row['nome']}*, confirmamos sua inscrição no evento da Gnosis Brasil.");
            $linkZap = "https://wa.me/55{$tel}?text={$msg}";
        ?>
        <tr data-id="<?= $row['id'] ?>">
            <td><?= htmlspecialchars($row['nome']) ?></td>
            <td><span class="badge bg-<?= match($row['status']) {
                'confirmado' => 'success', 'pendente' => 'warning', 'cancelado' => 'danger', default => 'secondary'
            } ?>"><?= ucfirst($row['status']) ?></span></td>
            <td><a href="<?= $linkZap ?>" target="_blank">📱 WhatsApp</a></td>
            <td><?= date('d/m/Y', strtotime($row['data_inscricao'])) ?></td>
            
            <td class="action-btns">
                <button class="btn btn-outline-success btn-sm btn-confirmar" title="Confirmar">✔️</button>
                <button class="btn btn-outline-danger btn-sm btn-cancelar" title="Cancelar">❌</button>
                <button class="btn btn-outline-secondary btn-sm btn-desmarcar" title="Marcar como Pendente">↩️</button>
                
                <button class="btn btn-danger btn-sm btn-excluir" title="Excluir Participante">🗑️</button> 
                
                <a href="mailto:<?= htmlspecialchars($row['email'] ?? '') ?>" class="btn btn-outline-info btn-sm" title="Enviar Email">📧</a>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script> 
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

<script>
    // Inicialização do DataTables
    new DataTable('#tabela', {
        language: { url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/pt-BR.json' }
    });

    // Lógica do Gráfico
    new Chart(document.getElementById('graficoStatus'), {
        type: 'pie',
        data: {
            labels: ['Confirmados', 'Pendentes', 'Cancelados'],
            datasets: [{
                data: [<?= $confirmados ?>, <?= $pendentes ?>, <?= $cancelados ?>],
                backgroundColor: ['#198754aa', '#ffc107aa', '#dc3545aa'],
                borderColor: ['#198754', '#ffc107', '#dc3545'],
                borderWidth: 1
            }]
        },
        options: {
            plugins: {
                legend: { position: 'bottom' },
                title: { display: true, text: 'Distribuição por Status' }
            }
        }
    });

    // Tema escuro/claro
    document.querySelector('.theme-toggle').onclick = () => {
        const html = document.documentElement;
        html.setAttribute('data-bs-theme', html.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark');
    };

    // ----------------------------------------------------
    // LÓGICAS DE AÇÃO (Status e Exclusão) - CORRIGIDAS
    // ----------------------------------------------------
    $(document).ready(function () {
        
        // 1. LÓGICA DE ALTERAÇÃO DE STATUS (SEM CONFLITO DE EXCLUSÃO)
        $('.btn-confirmar, .btn-cancelar, .btn-desmarcar').click(function () {
            const btn = $(this);
            const row = btn.closest('tr');
            const id = row.data('id');
            const acao = btn.hasClass('btn-confirmar') ? 'confirmar' :
                         btn.hasClass('btn-cancelar') ? 'cancelar' : 'desmarcar';

            $.post('alterar-status.php', { id, acao }, function (res) {
                if (res.sucesso) {
                    // Atualiza o badge
                    const badge = row.find('td:nth-child(2) span');
                    const statusNovo = res.novoStatus;
                    const cor = {
                        'confirmado': 'success',
                        'pendente': 'warning',
                        'cancelado': 'danger'
                    }[statusNovo];

                    badge
                        .removeClass('bg-success bg-warning bg-danger bg-secondary')
                        .addClass('bg-' + cor)
                        .text(statusNovo.charAt(0).toUpperCase() + statusNovo.slice(1));
                } else {
                    alert(res.erro || 'Erro ao alterar status.');
                }
            }, 'json');
        });

        // 2. LÓGICA DE EXCLUSÃO (DEDICADA)
        $('.btn-excluir').click(function () {
            const row = $(this).closest('tr');
            const id = row.data('id');
            const nome = row.find('td:eq(0)').text(); // Pega o nome

            // Confirmação antes de prosseguir com a exclusão
            if (confirm(`Tem certeza que deseja EXCLUIR permanentemente o participante ${nome} (ID: ${id})? Esta ação é irreversível.`)) {
                
                // Requisição AJAX para o arquivo de exclusão (excluir_participante.php)
                $.post('excluir_participante.php', { id: id }, function (res) {
                    if (res.sucesso) {
                        alert(res.mensagem);
                        // Remove a linha da tabela do DOM após a exclusão
                        row.remove();
                    } else {
                        alert(res.erro || 'Erro desconhecido ao excluir.');
                    }
                }, 'json').fail(function() {
                    alert('Erro na comunicação com o servidor ao tentar excluir.');
                });
            }
        });
    });
</script>

</body>
</html>