<?php
// Configurações do banco de dados
define('DB_HOST', 'localhost');
define('DB_NAME', 'cursognosis');
define('DB_USER', 'root');
define('DB_PASS', '');

// Conexão PDO com tratamento avançado de erros
function getConnection() {
    try {
        $conn = new PDO(
            "mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=utf8",
            DB_USER, 
            DB_PASS,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]
        );
        return $conn;
    } catch (PDOException $e) {
        // Log do erro em produção (remova em desenvolvimento)
        error_log("Erro de conexão: " . $e->getMessage());
        
        // Mensagem amigável
        die("Não foi possível conectar ao banco de dados. Por favor, tente novamente mais tarde.");
    }
}

// Função auxiliar para debug (remova em produção)
function debugPDO($sql, $params = []) {
    echo "<pre>";
    echo "SQL: " . $sql . "\n";
    if (!empty($params)) {
        echo "PARAMS: " . print_r($params, true);
    }
    echo "</pre>";
}
?>