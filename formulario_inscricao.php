<?php
session_start();

// Gerar token CSRF se não existir
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Verificar token CSRF
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("Token CSRF inválido");
    }

    $conn = new mysqli("localhost", "root", "", "cursognosis");
    if ($conn->connect_error) {
        die("Erro de conexão: " . $conn->connect_error);
    }

    // Validar e sanitizar entradas
    $nome = filter_var($_POST['nome'] ?? '', FILTER_SANITIZE_STRING);
    $email = filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL);
    $telefone = filter_var($_POST['telefone'] ?? '', FILTER_SANITIZE_STRING);
    $cidade = filter_var($_POST['cidade'] ?? '', FILTER_SANITIZE_STRING);
    $genero = filter_var($_POST['genero'] ?? '', FILTER_SANITIZE_STRING);
    $participou_antes = filter_var($_POST['participou_antes'] ?? '', FILTER_SANITIZE_STRING);
    $detalhe_evento = filter_var($_POST['detalhe_evento'] ?? '', FILTER_SANITIZE_STRING);
    $mensagem = filter_var($_POST['mensagem'] ?? '', FILTER_SANITIZE_STRING);
    $como_soube = isset($_POST['como_soube']) ? implode(', ', array_map('filter_var', $_POST['como_soube'])) : '';

    // Iniciar transação
    $conn->begin_transaction();

    try {
        $stmt = $conn->prepare("INSERT INTO participantes (nome, email, telefone, cidade, genero, participou_antes, detalhe_evento, mensagem, como_soube) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssssss", $nome, $email, $telefone, $cidade, $genero, $participou_antes, $detalhe_evento, $mensagem, $como_soube);
        $stmt->execute();

        if ($stmt->affected_rows > 0) {
            $conn->commit();
            // Enviar e-mail de confirmação (simulado)
            mail($email, "Confirmação de Inscrição", "Obrigado por se inscrever no Cursognosis!");
            header("Location: https://werberthcarvalho.github.io/gnosisjgs/obrigado.html");
            exit();
        } else {
            throw new Exception("Erro ao salvar inscrição: " . $stmt->error);
        }
    } catch (Exception $e) {
        $conn->rollback();
        error_log($e->getMessage());
        $error_message = "Erro ao processar sua inscrição. Por favor, tente novamente.";
    }

    $stmt->close();
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscrição Moderna - Cursognosis</title>
    
    <!-- Meta tags para SEO -->
    <meta name="description" content="Formulário de inscrição para o Cursognosis em Jaraguá do Sul">
    <meta name="keywords" content="gnosis, curso, espiritualidade, jaraguá do sul">
    
    <!-- Fontes do Google -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    
    <!-- Tailwind CSS via CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Ícones do Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --primary: #4f46e5;
            --primary-hover: #4338ca;
            --secondary: #f9fafb;
        }
        
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f3f4f6;
            line-height: 1.6;
        }
        
        .form-container {
            backdrop-filter: blur(10px);
            background: rgba(255, 255, 255, 0.9);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .animate-fade-in {
            animation: fadeIn 0.5s ease-in-out;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .navbar-brand img {
            height: 60px;
         
        
        }
        
        /* Melhorias de acessibilidade */
        [aria-invalid="true"] {
            border-color: #ef4444 !important;
        }
        
        .sr-only {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border-width: 0;
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4">
    <div class="form-container w-full max-w-2xl rounded-xl shadow-2xl overflow-hidden animate-fade-in">
        <div class="bg-indigo-900 from-indigo-600 to-purple-600 p-6 text-white">
            <h1 class="text-2xl font-bold flex items-center gap-2">
                <a class="navbar-brand" href="#" aria-label="Gnosis Jaraguá do Sul">
                    <img src="img/cropped-logo-sol-7.webp" alt="Logo Gnosis" class="me-2">
                    Gnosis Jaraguá do Sul |<span>Inscrição - Cursognosis</span>
                </a>
                
            </h1>
            <p class="text-indigo-100 mt-1">Preencha o formulário para garantir sua vaga</p>
        </div>
        
        <?php if (!empty($error_message)): ?>
            <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mx-6 mt-4" role="alert">
                <p><?php echo htmlspecialchars($error_message); ?></p>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="" novalidate class="p-6 md:p-8 space-y-6" id="inscricaoForm">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

            <!-- Seção de Dados Pessoais -->
            <fieldset class="border border-gray-200 rounded-lg p-4">
                <legend class="px-2 font-medium text-gray-700">Dados Pessoais</legend>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Nome -->
                    <div>
                        <label for="nome" class="block text-sm font-medium text-gray-700 mb-1">
                            Nome Completo <span class="text-red-500">*</span>
                        </label>
                        <div class="relative">
                            <input type="text" id="nome" name="nome" required
                                   class="w-full px-4 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition"
                                   placeholder="Seu nome completo"
                                   aria-required="true">
                            <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                                <i class="fas fa-user text-gray-400" aria-hidden="true"></i>
                            </div>
                        </div>
                        <p id="nome-error" class="mt-1 text-sm text-red-600 hidden"></p>
                    </div>
                    
                    <!-- Email -->
                    <div>
                        <label for="email" class="block text-sm font-medium text-gray-700 mb-1">
                            Email <span class="text-red-500">*</span>
                        </label>
                        <div class="relative">
                            <input type="email" id="email" name="email" required
                                   class="w-full px-4 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition"
                                   placeholder="seu@email.com"
                                   aria-required="true">
                            <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                                <i class="fas fa-envelope text-gray-400" aria-hidden="true"></i>
                            </div>
                        </div>
                        <p id="email-error" class="mt-1 text-sm text-red-600 hidden"></p>
                    </div>
                    
                    <!-- Telefone -->
                    <div>
                        <label for="telefone" class="block text-sm font-medium text-gray-700 mb-1">
                            Telefone <span class="text-red-500">*</span>
                        </label>
                        <div class="relative">
                            <input type="tel" id="telefone" name="telefone" required
                                   class="w-full px-4 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition"
                                   placeholder="(00) 00000-0000"
                                   aria-required="true">
                            <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                                <i class="fas fa-phone text-gray-400" aria-hidden="true"></i>
                            </div>
                        </div>
                        <p id="telefone-error" class="mt-1 text-sm text-red-600 hidden"></p>
                    </div>
                    
                    <!-- Cidade -->
                    <div>
                        <label for="cidade" class="block text-sm font-medium text-gray-700 mb-1">Cidade</label>
                        <div class="relative">
                            <input type="text" id="cidade" name="cidade"
                                   class="w-full px-4 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 transition"
                                   placeholder="Sua cidade">
                            <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                                <i class="fas fa-city text-gray-400" aria-hidden="true"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </fieldset>

            <!-- Seção de Informações Adicionais -->
            <fieldset class="border border-gray-200 rounded-lg p-4">
                <legend class="px-2 font-medium text-gray-700">Informações Adicionais</legend>
                
                <!-- Gênero -->
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Gênero</label>
                    <div class="flex flex-wrap gap-4">
                        <label class="inline-flex items-center">
                            <input type="radio" name="genero" value="Masculino" 
                                   class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300">
                            <span class="ml-2 text-gray-700">Masculino</span>
                        </label>
                        <label class="inline-flex items-center">
                            <input type="radio" name="genero" value="Feminino" 
                                   class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300">
                            <span class="ml-2 text-gray-700">Feminino</span>
                        </label>
                        <label class="inline-flex items-center">
                            <input type="radio" name="genero" value="Outro" 
                                   class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300">
                            <span class="ml-2 text-gray-700">Outro</span>
                        </label>
                    </div>
                </div>
                
                <!-- Participação Anterior -->
                <div class="mb-4">
                    <label for="participou_antes" class="block text-sm font-medium text-gray-700 mb-2">
                        Já participou de nossos eventos antes?
                    </label>
                    <select id="participou_antes" name="participou_antes"
                            class="mt-1 block w-full pl-3 pr-10 py-2 text-base border-gray-300 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 rounded-lg">
                        <option value="">Selecione...</option>
                        <option value="Sim">Sim</option>
                        <option value="Não">Não</option>
                    </select>
                </div>
                
                <!-- Detalhe do Evento Anterior (condicional) -->
                <div id="detalhe_evento_box" class="hidden mb-4 transition-all duration-300">
                    <label for="detalhe_evento" class="block text-sm font-medium text-gray-700 mb-2">
                        Qual evento você participou anteriormente?
                    </label>
                    <input type="text" id="detalhe_evento" name="detalhe_evento"
                           class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500">
                </div>
                
                <!-- Como soube do evento -->
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Como você soube do evento? (Marque todas as opções aplicáveis)
                    </label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <label class="inline-flex items-center">
                            <input type="checkbox" name="como_soube[]" value="Instagram" 
                                   class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300 rounded">
                            <span class="ml-2 text-gray-700">Instagram</span>
                        </label>
                        <label class="inline-flex items-center">
                            <input type="checkbox" name="como_soube[]" value="Facebook" 
                                   class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300 rounded">
                            <span class="ml-2 text-gray-700">Facebook</span>
                        </label>
                        <label class="inline-flex items-center">
                            <input type="checkbox" name="como_soube[]" value="WhatsApp" 
                                   class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300 rounded">
                            <span class="ml-2 text-gray-700">WhatsApp</span>
                        </label>
                        <label class="inline-flex items-center">
                            <input type="checkbox" name="como_soube[]" value="Amigos/Conhecidos" 
                                   class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300 rounded">
                            <span class="ml-2 text-gray-700">Amigos/Conhecidos</span>
                        </label>
                        <label class="inline-flex items-center">
                            <input type="checkbox" name="como_soube[]" value="Outro" 
                                   class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300 rounded">
                            <span class="ml-2 text-gray-700">Outro</span>
                        </label>
                    </div>
                </div>
                
                <!-- Mensagem -->
                <div>
                    <label for="mensagem" class="block text-sm font-medium text-gray-700 mb-2">
                        Mensagem ou Observações
                    </label>
                    <textarea id="mensagem" name="mensagem" rows="3"
                              class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500"
                              placeholder="Alguma informação adicional que queira compartilhar..."></textarea>
                </div>
            </fieldset>
            
            <!-- Termos e Condições -->
            <div class="flex items-start">
                <div class="flex items-center h-5">
                    <input id="termos" name="termos" type="checkbox" required
                           class="focus:ring-indigo-500 h-4 w-4 text-indigo-600 border-gray-300 rounded"
                           aria-required="true">
                </div>
                <div class="ml-3">
                    <label for="termos" class="text-sm text-gray-700">
                        Concordo com os <a href="#" class="text-indigo-600 hover:text-indigo-500">Termos de Serviço</a> e 
                        <a href="#" class="text-indigo-600 hover:text-indigo-500">Política de Privacidade</a>
                        <span class="text-red-500">*</span>
                    </label>
                    <p id="termos-error" class="mt-1 text-sm text-red-600 hidden">Você deve aceitar os termos para continuar</p>
                </div>
            </div>
            
            <!-- Botão de Envio -->
            <div>
                <button type="submit"
                        class="w-full flex justify-center items-center py-3 px-4 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 transition-colors"
                        aria-label="Enviar inscrição">
                    <i class="fas fa-paper-plane mr-2" aria-hidden="true"></i>
                    Enviar Inscrição
                </button>
            </div>
        </form>
    </div>

    <!-- Scripts -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.16/jquery.mask.min.js"></script>
    
    <script>
        $(document).ready(function(){
            // Máscara para telefone
            $('#telefone').mask('(00) 00000-0000');
            
            // Mostrar/ocultar campo de detalhe do evento
            $('#participou_antes').change(function(){
                if($(this).val() === 'Sim') {
                    $('#detalhe_evento_box').removeClass('hidden').addClass('block');
                } else {
                    $('#detalhe_evento_box').removeClass('block').addClass('hidden');
                }
            });
            
            // Validação em tempo real
            $('input[required], textarea[required], select[required]').on('input change', function(){
                validateField(this);
            });
            
            // Validação do formulário
            $('#inscricaoForm').submit(function(e){
                let isValid = true;
                
                // Validar todos os campos obrigatórios
                $('input[required], textarea[required], select[required]').each(function(){
                    if(!validateField(this)) {
                        isValid = false;
                    }
                });
                
                // Validar e-mail
                const email = $('#email').val();
                if(email && !isValidEmail(email)) {
                    $('#email-error').text('Por favor, insira um e-mail válido').removeClass('hidden');
                    $('#email').addClass('border-red-500').removeClass('border-gray-300');
                    isValid = false;
                }
                
                if(!isValid) {
                    e.preventDefault();
                    $('html, body').animate({
                        scrollTop: $("[aria-invalid='true']").first().offset().top - 100
                    }, 500);
                }
            });
            
            function validateField(field) {
                const $field = $(field);
                const value = $field.val().trim();
                const $error = $('#' + field.id + '-error');
                
                if(value === '') {
                    $field.attr('aria-invalid', 'true');
                    $error.text('Este campo é obrigatório').removeClass('hidden');
                    return false;
                } else {
                    $field.removeAttr('aria-invalid');
                    $error.addClass('hidden');
                    return true;
                }
            }
            
            function isValidEmail(email) {
                const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                return re.test(email);
            }
        });
    </script>
</body>
</html>