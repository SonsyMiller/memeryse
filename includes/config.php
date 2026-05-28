<?php
// ============================================================
// config.php - Configurações gerais do projeto
// ============================================================
// Este arquivo é incluído em TODAS as páginas.
// Define as credenciais do banco e inicia a sessão do usuário.
// ============================================================

// --- Dados de conexão com o banco de dados ---
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'memory_game');

// --- Configurações gerais do site ---
define('SITE_NAME', 'MemoryQuest');
define('SESSION_TIMEOUT', 1800); // Tempo máximo de inatividade: 30 minutos (em segundos)

// --- Iniciar a sessão PHP ---
// A sessão guarda informações do usuário logado entre páginas.
// Verificamos antes para não iniciar duas vezes.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ============================================================
// Função: getDB()
// Retorna a conexão com o banco de dados.
// Usa uma variável estática para criar a conexão só uma vez
// (padrão chamado "Singleton" - evita abrir múltiplas conexões).
// ============================================================
function getDB(): mysqli {
    // "static" faz a variável $conn persistir entre chamadas da função
    static $conn = null;

    if ($conn === null) {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

        if ($conn->connect_error) {
            logError('Falha na conexão com o banco: ' . $conn->connect_error);
            die('Erro de conexão com o banco de dados. Contacte o administrador/super-supremo majoral rei excelentícimo.');
        }

        $conn->set_charset('utf8mb4');
    }

    return $conn;
}
