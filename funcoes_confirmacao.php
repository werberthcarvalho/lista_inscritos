<?php
function confirmarParticipante($id, $conn) {
    try {
        // Iniciar transação
        $conn->beginTransaction();
        
        // Atualizar status
        $stmt = $conn->prepare("UPDATE participantes SET status = 'CONFIRMADO' WHERE id = ?");
        $stmt->execute([$id]);
        
        // Obter dados atualizados
        $stmt = $conn->prepare("SELECT * FROM participantes WHERE id = ?");
        $stmt->execute([$id]);
        $participante = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$participante) {
            throw new Exception("Participante não encontrado após atualização");
        }
        
        // Enviar notificações
        $emailEnviado = enviarEmailConfirmacao($participante);
        $whatsappLink = gerarLinkWhatsApp($participante);
        
        // Confirmar transação
        $conn->commit();
        
        return [
            'success' => true,
            'whatsapp_link' => $whatsappLink,
            'message' => 'Confirmação realizada com sucesso'
        ];
        
    } catch (Exception $e) {
        $conn->rollBack();
        return [
            'success' => false,
            'message' => $e->getMessage()
        ];
    }
}

function enviarEmailConfirmacao($participante) {
    $to = $participante['email'];
    $subject = "Confirmação de Inscrição - Cursognosis";
    
    $message = "
    <html>
    <head>
        <title>Confirmação de Inscrição</title>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; }
            .header { background-color: #f8f9fa; padding: 20px; text-align: center; }
            .content { padding: 20px; }
            .footer { margin-top: 20px; padding: 10px; text-align: center; font-size: 0.9em; color: #6c757d; }
        </style>
    </head>
    <body>
        <div class='header'>
            <h2>Cursognosis</h2>
        </div>
        <div class='content'>
            <p>Olá <strong>{$participante['nome']}</strong>,</p>
            <p>Sua inscrição foi <strong>confirmada</strong> com sucesso!</p>
            <p>Agradecemos por participar e estamos ansiosos para vê-lo no evento.</p>
        </div>
        <div class='footer'>
            <p>Este é um e-mail automático, por favor não responda.</p>
        </div>
    </body>
    </html>
    ";
    
    $headers = "MIME-Version: 1.0\r\n";
    $headers .= "Content-type: text/html; charset=UTF-8\r\n";
    $headers .= "From: Cursognosis <contato@cursognosis.com>\r\n";
    $headers .= "Reply-To: contato@cursognosis.com\r\n";
    
    return mail($to, $subject, $message, $headers);
}

function gerarLinkWhatsApp($participante) {
    $telefone = preg_replace('/[^0-9]/', '', $participante['telefone']);
    $nome = urlencode($participante['nome']);
    
    $mensagem = "Olá {$nome}, sua inscrição no *Cursognosis* foi *confirmada*! 🎉\n\n";
    $mensagem .= "Estamos muito felizes por sua participação.\n\n";
    $mensagem .= "Qualquer dúvida, estamos à disposição.\n\n";
    $mensagem .= "Atenciosamente,\nEquipe Cursognosis";
    
    return "https://wa.me/55{$telefone}?text=" . urlencode($mensagem);
}
?>