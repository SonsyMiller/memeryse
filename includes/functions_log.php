<?php
// functions_log.php - Funções de registo de atividade
// Existem dois tipos de log neste projeto:
//   1. Arquivo (.log) — para erros e acessos (login/logout)
//   2. Banco de dados  — para atividades gerais dos usuários

require_once __DIR__ . '/config.php';

// Guarda mensagens de erro num arquivo de texto diário.
// Útil para depurar problemas sem mostrar nada ao usuário.
function logError(string $message, string $context = ''): void {
    $logDir = __DIR__ . '/../logs';

    // Cria a pasta "logs" se ela ainda não existir
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }

    // O arquivo de erro muda a cada dia: ex. "error_2024-01-15.log"
    $logFile  = $logDir . '/error_' . date('Y-m-d') . '.log';
    $timestamp = date('Y-m-d H:i:s');
    $ip        = $_SERVER['REMOTE_ADDR'] ?? 'CLI'; // IP de quem acessou

    // Monta a linha de log
    $line = "[$timestamp] [ERROR] [IP: $ip] $message";
    if ($context !== '') {
        $line .= " | Contexto: $context";
    }

    // FILE_APPEND = adiciona ao final do arquivo (não apaga o que já existe)
    // LOCK_EX     = trava o arquivo para evitar conflito se dois acessos chegarem juntos
    file_put_contents($logFile, $line . PHP_EOL, FILE_APPEND | LOCK_EX);
}

// Guarda eventos de login e logout num arquivo de texto diário.
// Separado dos erros para facilitar a leitura.
function logAccess(string $type, string $username, bool $success): void {
    $logDir = __DIR__ . '/../logs';

    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }

    $logFile   = $logDir . '/access_' . date('Y-m-d') . '.log';
    $timestamp = date('Y-m-d H:i:s');
    $ip        = $_SERVER['REMOTE_ADDR'] ?? 'CLI';
    $status    = $success ? 'OK' : 'FALHOU'; // Texto legível para o status

    $line = "[$timestamp] [$type] [$status] Usuário: $username | IP: $ip";
    file_put_contents($logFile, $line . PHP_EOL, FILE_APPEND | LOCK_EX);
}

// Salva uma ação no banco de dados (tabela "activity_logs").
// Diferente dos arquivos, isso fica pesquisável na área admin.
// Exemplo: logActivity('user_login', 'Login bem-sucedido', 5)
function logActivity(string $action, string $details = '', ?int $userId = null): void {
    $db = getDB();

    // Se não passou userId, tenta pegar da sessão atual
    if ($userId === null) {
        $userId = $_SESSION['user_id'] ?? null;
    }

    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

    $stmt = $db->prepare("INSERT INTO activity_logs (user_id, action, details, ip_address) VALUES (?, ?, ?, ?)");
    $stmt->bind_param('isss', $userId, $action, $details, $ip);
    $stmt->execute();
    $stmt->close();
}

// Busca os registros de atividade do banco para exibir no admin.
// Suporta paginação (limit/offset) e filtro por usuário.
function getActivityLogs(int $limit = 50, int $offset = 0, ?int $userId = null): array {
    $db = getDB();

    // Monta o filtro de usuário, se foi passado
    $where = '';
    if ($userId !== null) {
        $where = "WHERE al.user_id = $userId";
    }

    // LEFT JOIN traz o username junto, mesmo que o usuário tenha sido apagado
    $sql = "SELECT al.*, u.username
            FROM activity_logs al
            LEFT JOIN users u ON al.user_id = u.id
            $where
            ORDER BY al.created_at DESC
            LIMIT $limit OFFSET $offset";

    $result = $db->query($sql);

    // fetch_all retorna todos os resultados de uma vez como array
    return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
}

// Lista os arquivos .log da pasta /logs com informações básicas.
// Retorna do mais recente para o mais antigo.
function getLogFiles(): array {
    $logDir = __DIR__ . '/../logs';

    // Se a pasta não existe ainda, retorna lista vazia
    if (!is_dir($logDir)) {
        return [];
    }

    // glob() encontra todos os arquivos que terminam em .log
    $files = glob($logDir . '/*.log');
    $result = [];

    foreach ($files as $filePath) {
        $result[] = [
            'name'     => basename($filePath),// Só o nome do arquivo, sem o caminho
            'size'     => filesize($filePath),// Tamanho em bytes
            'modified' => filemtime($filePath),// Data de modificação (timestamp Unix)
        ];
    }

    // Ordena do mais recente para o mais antigo pelo campo "modified"
    usort($result, function($a, $b) {
        return $b['modified'] - $a['modified'];
    });

    return $result;
}

// Lê as últimas N linhas de um arquivo de log.
// Limitar as linhas evita travar o navegador com arquivos grandes.
function readLogFile(string $filename, int $lines = 100): string {
    $logDir   = __DIR__ . '/../logs';

    // basename() remove qualquer tentativa de acessar pastas acima (segurança)
    $filePath = $logDir . '/' . basename($filename);

    if (!file_exists($filePath)) {
        return ''; // Arquivo não encontrado
    }

    // Lê todas as linhas do arquivo para um array, ignorando linhas vazias
    $allLines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

    // Pega só as últimas $lines linhas e junta de volta em texto
    $lastLines = array_slice($allLines, -$lines);

    return implode(PHP_EOL, $lastLines);
}

// Apaga arquivos de log mais antigos que N dias.
// Retorna quantos arquivos foram apagados.
function cleanOldLogs(int $days = 30): int {
    $logDir = __DIR__ . '/../logs';

    if (!is_dir($logDir)) {
        return 0;
    }

    $files   = glob($logDir . '/*.log');
    $deleted = 0;

    // Calcula o timestamp do "limite": tudo antes disso é apagado
    // 86400 = número de segundos num dia
    $cutoff = time() - ($days * 86400);

    foreach ($files as $filePath) {
        // filemtime() retorna quando o arquivo foi modificado pela última vez
        if (filemtime($filePath) < $cutoff) {
            unlink($filePath); // Apaga o arquivo
            $deleted++;
        }
    }

    return $deleted;
}
