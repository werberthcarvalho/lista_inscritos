<?php
require_once 'config.php';

// Função auxiliar para mensagens do WhatsApp (necessária pois o JavaScript também a usa)
function getMensagemLembrete($nome) {
    return "Olá $nome! ✨\n\nLembrete sobre o evento:\nData: ".date('d/m/Y')."\nLocal: [INSIRA O LOCAL AQUI]\n\nContamos com você!";
}

function getMensagemMotivacional($nome) {
    $frases = [
        "Grandes jornadas começam com pequenos passos!",
        "Sua evolução espiritual é nossa maior recompensa.",
        "O autoconhecimento é a chave para a transformação."
    ];
    return "Olá $nome! 🌟\n\n".$frases[array_rand($frases)]."\n\nTe esperamos no evento!";
}

if(session_status() == PHP_SESSION_NONE) {
    session_start();
}

$status = $_GET['status'] ?? '';
$busca = $_GET['busca'] ?? '';
$pagina = max(1, (int)($_GET['pagina'] ?? 1));
$itensPorPagina = 20;
$offset = ($pagina - 1) * $itensPorPagina;

// Adiciona a coluna 'observacao' à query SQL
$sql = "SELECT id, nome, email, telefone, status, data_inscricao, observacao FROM participantes";
$where = [];
$params = [];

if($status) {
    $where[] = "status = ?";
    $params[] = $status;
}

if($busca) {
    $where[] = "(nome LIKE ? OR email LIKE ? OR telefone LIKE ? OR observacao LIKE ?)";
    $params[] = "%$busca%";
    $params[] = "%$busca%";
    $params[] = "%$busca%";
    $params[] = "%$busca%";
}

if($where) {
    $sql .= " WHERE " . implode(" AND ", $where);
}

// Contagem total para paginação
$sqlCount = "SELECT COUNT(*) FROM participantes" . ($where ? " WHERE " . implode(" AND ", $where) : "");
$stmtCount = $conn->prepare($sqlCount);
$stmtCount->execute($params);
$totalItens = $stmtCount->fetchColumn();
$totalPaginas = ceil($totalItens / $itensPorPagina);

// Adiciona LIMIT e OFFSET para a query principal
$sql .= " ORDER BY data_inscricao DESC LIMIT ? OFFSET ?";
$params[] = $itensPorPagina;
$params[] = $offset;

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$participantes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Lista de Inscritos</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body { background-color: #f8f9fa; }
        .card { border-radius: 1rem; box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.05); }
        .btn { border-radius: 0.5rem; }
        .btn-whatsapp { min-width: 100px; margin: 2px; }
        .email-btn { padding: 0.25rem 0.5rem; font-size: 0.875rem; }
        .table td, .table th { vertical-align: middle; }
        .table-responsive { overflow-x: auto; }
        @media (max-width: 768px) {
            .btn-whatsapp { display: block; width: 100%; margin-bottom: 5px; }
        }
    </style>
</head>
<body>
<div class="container py-5">
    <div class="card p-4">
        <h2 class="mb-4 text-primary"><i class="bi bi-list-check"></i> Lista de Inscritos</h2>

        <form method="get" class="row g-3 mb-4">
            <div class="col-md-3">
                <select name="status" class="form-select">
                    <option value="">Todos status</option>
                    <option value="pendente" <?= $status === 'pendente' ? 'selected' : '' ?>>Pendente</option>
                    <option value="confirmado" <?= $status === 'confirmado' ? 'selected' : '' ?>>Confirmado</option>
                    <option value="cancelado" <?= $status === 'cancelado' ? 'selected' : '' ?>>Cancelado</option>
                </select>
            </div>
            <div class="col-md-6">
                <input type="text" name="busca" class="form-control" placeholder="Buscar por nome, e-mail, telefone ou observação..." value="<?= htmlspecialchars($busca) ?>">
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-funnel"></i> Filtrar</button>
                <a href="lista_inscritos.php" class="btn btn-outline-secondary"><i class="bi bi-x-circle"></i></a>
                <a href="exportar_inscritos.php?<?= http_build_query($_GET) ?>" class="btn btn-success"><i class="bi bi-file-earmark-arrow-down"></i> Exportar</a>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Nome / Telefone</th>
                        <th>E-mail</th>
                        <th>Observação</th>
                        <th>Status</th>
                        <th>Data Inscrição</th>
                        <th class="text-center">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($participantes as $p): ?>
                    <tr>
                        <td><?= $p['id'] ?></td>
                        <td>
                            <strong><?= htmlspecialchars($p['nome']) ?></strong><br>
                            <a href="https://wa.me/55<?= preg_replace('/[^0-9]/', '', $p['telefone']) ?>" target="_blank" class="text-success text-decoration-none">
                                <i class="bi bi-whatsapp me-1"></i><?= htmlspecialchars($p['telefone']) ?>
                            </a>
                        </td>
                        <td>
                            <?php if (!empty($p['email'])): ?>
                                <button class="btn btn-sm btn-outline-dark email-btn" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#emailModal"
                                        data-nome="<?= htmlspecialchars($p['nome']) ?>" 
                                        data-email="<?= htmlspecialchars($p['email']) ?>">
                                    <i class="bi bi-envelope"></i>
                                </button>
                            <?php else: ?>
                                <span class="text-muted">Sem email</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="input-group">
                                <textarea class="form-control form-control-sm" data-id="<?= $p['id'] ?>" rows="2" placeholder="Adicionar observação..."><?= htmlspecialchars($p['observacao']) ?></textarea>
                                <button class="btn btn-sm btn-primary save-obs-btn" data-id="<?= $p['id'] ?>" type="button">
                                    <i class="bi bi-save"></i>
                                </button>
                            </div>
                        </td>
                        <td>
                            <span class="badge bg-<?= match($p['status']) {
                                'confirmado' => 'success',
                                'pendente' => 'warning',
                                'cancelado' => 'danger',
                                default => 'secondary'
                            } ?>">
                                <?= ucfirst($p['status']) ?>
                            </span>
                        </td>
                        <td><?= date('d/m/Y H:i', strtotime($p['data_inscricao'])) ?></td>
                        <td>
                            <div class="d-flex flex-wrap gap-2 justify-content-center">
                                <a href="detalhes.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-outline-primary" title="Editar Detalhes">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                
                                <button class="btn btn-sm btn-danger excluir-btn" data-id="<?= $p['id'] ?>" title="Excluir Participante">
                                    <i class="bi bi-trash"></i>
                                </button>
                                
                                <button class="btn btn-sm btn-success whatsapp-btn" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#whatsappModal"
                                        data-nome="<?= htmlspecialchars($p['nome']) ?>"
                                        data-telefone="<?= preg_replace('/[^0-9]/', '', $p['telefone']) ?>"
                                        data-tipo="custom"
                                        title="Mensagem Customizada">
                                    <i class="bi bi-whatsapp"></i>
                                </button>
                                <button class="btn btn-sm btn-warning whatsapp-btn"
                                        data-bs-toggle="modal"
                                        data-bs-target="#whatsappModal"
                                        data-nome="<?= htmlspecialchars($p['nome']) ?>"
                                        data-telefone="<?= preg_replace('/[^0-9]/', '', $p['telefone']) ?>"
                                        data-tipo="lembrete"
                                        title="Lembrete de Evento">
                                    <i class="bi bi-bell-fill"></i>
                                </button>
                                <button class="btn btn-sm btn-info whatsapp-btn"
                                        data-bs-toggle="modal"
                                        data-bs-target="#whatsappModal"
                                        data-nome="<?= htmlspecialchars($p['nome']) ?>"
                                        data-telefone="<?= preg_replace('/[^0-9]/', '', $p['telefone']) ?>"
                                        data-tipo="motivacional"
                                        title="Mensagem Motivacional">
                                    <i class="bi bi-stars"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalPaginas > 1): ?>
        <nav class="mt-4">
            <ul class="pagination justify-content-center">
                <?php for ($i = 1; $i <= $totalPaginas; $i++): ?>
                <li class="page-item <?= $i === $pagina ? 'active' : '' ?>">
                    <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['pagina' => $i])) ?>"><?= $i ?></a>
                </li>
                <?php endfor; ?>
            </ul>
        </nav>
        <?php endif; ?>
    </div>
</div>

<div class="modal fade" id="emailModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Detalhes do Email</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <p><strong>Nome:</strong> <span id="modalNome"></span></p>
        <p><strong>Email:</strong> <span id="modalEmail"></span></p>
      </div>
      <div class="modal-footer">
        <a href="#" id="modalLinkEmail" class="btn btn-primary">
            <i class="bi bi-envelope"></i> Enviar Email
        </a>
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
            <i class="bi bi-x"></i> Fechar
        </button>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="whatsappModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="whatsappModalTitle">Enviar Mensagem WhatsApp</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <p><strong>Destinatário:</strong> <span id="whatsappModalNome"></span></p>
        <div class="mb-3">
          <label for="whatsappMessageTextarea" class="form-label">Mensagem:</label>
          <textarea class="form-control" id="whatsappMessageTextarea" data-tipo="" rows="6"></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <a href="#" id="whatsappSendButton" class="btn btn-success">
            <i class="bi bi-whatsapp"></i> Enviar WhatsApp
        </a>
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
            <i class="bi bi-x"></i> Cancelar
        </button>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script>
$(document).ready(function() {
    // Apenas para remover o "DataTables warning" em tabelas com paginação PHP customizada.
    // O JS de paginação e filtro será feito via PHP/GET.
    $('table').removeClass('dataTable'); 
    
    // Seu código de inicialização do DataTables original (comentado ou removido se a paginação for manual)
    /*
    $('table').DataTable({
        paging: false,
        searching: false,
        info: false,
        ordering: false,
        language: {
            url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/pt-BR.json'
        }
    });
    */

    // Lógica para o modal de e-mail
    const emailButtons = document.querySelectorAll('.email-btn');
    emailButtons.forEach(button => {
        button.addEventListener('click', function() {
            const nome = this.getAttribute('data-nome');
            const email = this.getAttribute('data-email');
            document.getElementById('modalNome').textContent = nome;
            document.getElementById('modalEmail').textContent = email;
            document.getElementById('modalLinkEmail').href = `mailto:${email}?subject=Contato sobre o evento&body=Prezado(a) ${nome},`;
        });
    });

    // Lógica para o modal de WhatsApp
    function getMessageText(tipo, nome) {
        switch (tipo) {
            case 'lembrete':
                // Utiliza a variável PHP diretamente no JS pois está dentro do script no mesmo arquivo
                return `Olá ${nome}! ✨\n\nLembrete sobre o evento:\nData: <?= date('d/m/Y') ?>\nLocal: [INSIRA O LOCAL AQUI]\n\nContamos com você!`;
            case 'motivacional':
                const frases = [
                    "Grandes jornadas começam com pequenos passos!",
                    "Sua evolução espiritual é nossa maior recompensa.",
                    "O autoconhecimento é a chave para a transformação."
                ];
                const fraseAleatoria = frases[Math.floor(Math.random() * frases.length)];
                return `Olá ${nome}! 🌟\n\n${fraseAleatoria}\n\nTe esperamos no evento!`;
            case 'custom':
            default:
                return `Olá ${nome}, tudo bem?`;
        }
    }

    const whatsappButtons = document.querySelectorAll('.whatsapp-btn');
    const messageTextarea = document.getElementById('whatsappMessageTextarea');
    const whatsappSendButton = document.getElementById('whatsappSendButton');

    document.getElementById('whatsappModal').addEventListener('show.bs.modal', function (event) {
        const button = event.relatedTarget;
        const nome = button.getAttribute('data-nome');
        const telefone = button.getAttribute('data-telefone');
        const tipo = button.getAttribute('data-tipo');
        document.getElementById('whatsappModalNome').textContent = nome;
        messageTextarea.setAttribute('data-tipo', tipo);
        const storedMessage = localStorage.getItem(`whatsapp_message_${tipo}`);
        messageTextarea.value = storedMessage || getMessageText(tipo, nome);
        updateWhatsappLink(telefone, messageTextarea.value);
    });
    
    messageTextarea.addEventListener('input', function() {
        const tipo = messageTextarea.getAttribute('data-tipo');
        localStorage.setItem(`whatsapp_message_${tipo}`, messageTextarea.value);
        // Busca o telefone do link atual para atualizar a mensagem.
        const currentPhoneMatch = whatsappSendButton.href.match(/phone=55(\d+)/);
        const currentPhone = currentPhoneMatch ? currentPhoneMatch[1] : '';
        if (currentPhone) {
            updateWhatsappLink(currentPhone, messageTextarea.value);
        }
    });

    function updateWhatsappLink(telefone, mensagem) {
        // Usa o prefixo https://wa.me/ para ser compatível com desktop e mobile.
        whatsappSendButton.href = `https://wa.me/55${telefone}?text=${encodeURIComponent(mensagem)}`;
    }

    // --- LÓGICA PARA SALVAR OBSERVAÇÕES ---
    $('.save-obs-btn').on('click', function() {
        const button = $(this);
        const id = button.data('id');
        const observacao = $(`textarea[data-id="${id}"]`).val();

        // Envia a requisição AJAX
        $.ajax({
            url: 'salvar_observacao.php', // Este arquivo precisa ser criado!
            method: 'POST',
            dataType: 'json',
            data: {
                id: id,
                observacao: observacao
            },
            beforeSend: function() {
                button.html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>');
            },
            success: function(response) {
                if (response.success) {
                    button.html('<i class="bi bi-check-circle-fill text-success"></i>');
                    setTimeout(() => button.html('<i class="bi bi-save"></i>'), 2000);
                } else {
                    alert('Erro ao salvar a observação: ' + response.message);
                    button.html('<i class="bi bi-x-circle-fill text-danger"></i>');
                }
            },
            error: function() {
                alert('Ocorreu um erro na comunicação com o servidor.');
                button.html('<i class="bi bi-exclamation-triangle-fill text-danger"></i>');
            }
        });
    });

    // --- NOVA LÓGICA PARA EXCLUSÃO ---
    $('.excluir-btn').on('click', function() {
        const button = $(this);
        const id = button.data('id');
        const row = button.closest('tr');
        // Pega o nome do participante (2ª coluna, dentro da tag <strong>)
        const nome = row.find('td:eq(1) strong').text().trim(); 

        // Confirmação antes de prosseguir com a exclusão
        if (confirm(`Tem certeza que deseja EXCLUIR permanentemente o participante ${nome} (ID: ${id})? Esta ação é irreversível.`)) {
            $.ajax({
                url: 'excluir_participante.php',
                method: 'POST',
                dataType: 'json',
                data: { id: id },
                success: function(response) {
                    if (response.sucesso) {
                        alert(response.mensagem || 'Participante excluído com sucesso!');
                        // Remove a linha da tabela
                        row.remove(); 
                    } else {
                        alert(response.erro || 'Erro desconhecido ao excluir participante.');
                    }
                },
                error: function() {
                    alert('Erro na comunicação com o servidor ao tentar excluir.');
                }
            });
        }
    });
});
</script>
</body>
</html>