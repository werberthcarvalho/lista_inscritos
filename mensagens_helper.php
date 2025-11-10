<?php
function getMensagemLembrete($nome) {
    return "Olá $nome! ✨\n\nLembrete importante sobre o evento Gnosis Brasil:\n\n" .
           "📅 Data: " . date('d/m/Y', strtotime('+3 days')) . "\n" .
           "🏛 Local: Centro de Convenções\n\n" .
           "Sua presença é muito importante para nós!";
}

function getMensagemMotivacional($nome) {
    $frases = [
        "A sabedoria começa no autoconhecimento.",
        "Cada passo na jornada espiritual é uma conquista.",
        "A transformação começa quando nos permitimos evoluir."
    ];
    
    $frase = $frases[array_rand($frases)];
    
    return "Olá $nome! 🌟\n\nMensagem especial para você:\n\n" .
           "\"$frase\"\n\n" .
           "Estamos ansiosos para compartilhar esta jornada com você no evento!";
}
?>