<?php
// functions_game.php - Funções do Jogo da Memória

// Tudo relacionado ao jogo em si:
//   - Configurações (pares por dificuldade, jogo ativo/inativo)
//   - Geração e embaralhamento das cartas
//   - Salvar e buscar scores
//   - Ranking e estatísticas

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions_log.php';

// Busca todas as configurações do jogo no banco.
// Retorna um array associativo: ['easy_pairs' => '6', ...]
function getGameSettings(): array {
    $db = getDB();

    $result   = $db->query("SELECT setting_key, setting_value FROM game_settings");
    $settings = [];

    // Converte as linhas do banco em um array simples chave => valor
    while ($row = $result->fetch_assoc()) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }

    return $settings;
}

// Atualiza um valor de configuração no banco.
// Exemplo: updateGameSetting('easy_pairs', '8')
function updateGameSetting(string $key, string $value): bool {
    $db = getDB();

    $stmt = $db->prepare("UPDATE game_settings SET setting_value = ? WHERE setting_key = ?");
    $stmt->bind_param('ss', $value, $key);
    $sucesso = $stmt->execute();
    $stmt->close();

    if ($sucesso) {
        logActivity('config_atualizada', "Chave '$key' agora vale '$value'");
    }

    return $sucesso;
}

// Retorna a lista de emojis disponíveis para usar nas cartas.
// Temos mais emojis do que pares possíveis, então sempre sobra.
function getCardEmojis(): array {
    return [
        '🦊','🐼','🦋','🌺','🎸','🚀','🏔️','🌊',
        '🔥','⚡','🌙','☀️','🎭','🦄','🐉','🌈',
        '🎯','💎','🗝️','🔮','🎪','🏝️','🌸','🦅',
        '🐬','🌴','🎨','🦁','🐺','🐸','🌵','🍄',
        '🦜','🐙','🦈','🌻','🎃','🦉','🌠','🎋',
        '🏵️','🦚','🐾','🌍','🎑','🦩','🎠','🌟',
    ];
}

// Gera o conjunto de cartas para uma partida.
// Funciona assim:
//   1. Pega N emojis aleatórios (onde N = número de pares)
//   2. Duplica a lista (cada emoji aparece 2 vezes)
//   3. Embaralha tudo
function generateCards(string $difficulty): array {
    $settings = getGameSettings();

    // Define quantos pares usar por dificuldade
    $pares = [
        'easy'   => (int)($settings['easy_pairs']   ?? 6),
        'medium' => (int)($settings['medium_pairs'] ?? 10),
        'hard'   => (int)($settings['hard_pairs']   ?? 15),
    ];

    // Usa a dificuldade para saber quantos pares, padrão 6 se inválida
    $totalPares = $pares[$difficulty] ?? 6;

    // Pega todos os emojis e embaralha
    $emojis = getCardEmojis();
    shuffle($emojis); // shuffle() embaralha o array aleatoriamente

    // Pega apenas os primeiros $totalPares emojis
    $selecionados = array_slice($emojis, 0, $totalPares);

    // array_merge junta a lista consigo mesma, criando os pares
    // Ex: ['🦊','🐼'] vira ['🦊','🐼','🦊','🐼']
    $cartas = array_merge($selecionados, $selecionados);

    // Embaralha novamente para misturar os pares
    shuffle($cartas);

    // array_values reindexar o array (0, 1, 2, 3...) após o shuffle
    return array_values($cartas);
}

// Salva o resultado de uma partida no banco de dados.
// Determina automaticamente se a partida foi completada.
function saveScore(int $userId, string $difficulty, int $moves, int $timeSeconds, int $pairsFound, int $totalPairs): array {
    $db = getDB();

    // Partida completa = encontrou todos os pares
    $completed = ($pairsFound === $totalPairs) ? 1 : 0;

    $stmt = $db->prepare("INSERT INTO scores (user_id, difficulty, moves, time_seconds, pairs_found, total_pairs, completed) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param('isiiiii', $userId, $difficulty, $moves, $timeSeconds, $pairsFound, $totalPairs, $completed);

    if ($stmt->execute()) {
        $stmt->close();
        logActivity('score_salvo', "Dificuldade: $difficulty | Movimentos: $moves | Tempo: {$timeSeconds}s", $userId);
        return ['success' => true, 'message' => 'Partida salva!'];
    }

    return ['success' => false, 'message' => 'Erro ao salvar a partida.'];
}

// Retorna o ranking de melhores jogadores.
// Ordena por menos movimentos e, em caso de empate, menor tempo.
function getLeaderboard(string $difficulty = 'all', int $limit = 10): array {
    $db = getDB();

    // Filtro de dificuldade: se não for 'all', adiciona a condição
    $where = '';
    if ($difficulty !== 'all') {
        $where = "AND s.difficulty = '$difficulty'";
    }

    $sql = "SELECT u.username, u.avatar, s.difficulty, s.moves, s.time_seconds, s.created_at
        FROM scores s
        JOIN users u ON s.user_id = u.id
        WHERE s.completed = 1 $where
        ORDER BY s.moves ASC, s.time_seconds ASC
        LIMIT $limit";

    $result = $db->query($sql);
    return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
}

// Busca o histórico de partidas de um usuário específico.
// As mais recentes aparecem primeiro.
function getUserScores(int $userId, int $limit = 20): array {
    $db   = getDB();
    $stmt = $db->prepare("SELECT * FROM scores WHERE user_id = ? ORDER BY created_at DESC LIMIT ?");
    $stmt->bind_param('ii', $userId, $limit);
    $stmt->execute();

    $partidas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return $partidas;
}

// Retorna um conjunto de estatísticas para o painel admin.
// Cada query responde uma pergunta diferente sobre o sistema.
function getGameStats(): array {
    $db = getDB();

    // Faz cada consulta separada para clareza e facilidade de manutenção
    $totalPartidas = (int)$db->query("SELECT COUNT(*) AS total FROM scores")->fetch_assoc()['total'];

    $partidasCompletas = (int)$db->query("SELECT COUNT(*) AS total FROM scores WHERE completed = 1")->fetch_assoc()['total'];

    $totalUsuarios = (int)$db->query("SELECT COUNT(*) AS total FROM users WHERE role = 'user'")->fetch_assoc()['total'];

    $usuariosAtivos = (int)$db->query("SELECT COUNT(*) AS total FROM users WHERE is_active = 1")->fetch_assoc()['total'];

    $partidasHoje = (int)$db->query("SELECT COUNT(*) AS total FROM scores WHERE DATE(created_at) = CURDATE()")->fetch_assoc()['total'];

    // AVG() calcula a média. round() arredonda para 1 casa decimal.
    $mediaMov = round(
        (float)$db->query("SELECT AVG(moves) AS media FROM scores WHERE completed = 1")->fetch_assoc()['media'],
        1
    );

    // Partidas agrupadas por dificuldade
    $porDificuldade = $db->query("SELECT difficulty, COUNT(*) AS total FROM scores GROUP BY difficulty")->fetch_all(MYSQLI_ASSOC);

    // Últimas 10 partidas de qualquer usuário
    $scoresRecentes = $db->query(
        "SELECT u.username, u.avatar, s.difficulty, s.moves, s.time_seconds, s.completed, s.created_at
         FROM scores s
         JOIN users u ON s.user_id = u.id
         ORDER BY s.created_at DESC
         LIMIT 10"
    )->fetch_all(MYSQLI_ASSOC);

    // Agrupa tudo num único array para retornar
    return [
        'total_games'      => $totalPartidas,
        'completed_games'  => $partidasCompletas,
        'total_users'      => $totalUsuarios,
        'active_users'     => $usuariosAtivos,
        'games_today'      => $partidasHoje,
        'avg_moves'        => $mediaMov,
        'by_difficulty'    => $porDificuldade,
        'recent_scores'    => $scoresRecentes,
    ];
}

// Apaga todos os scores de um usuário específico.
// Útil para o admin "resetar" um jogador sem apagar a conta.
function deleteUserScores(int $userId): array {
    $db   = getDB();
    $stmt = $db->prepare("DELETE FROM scores WHERE user_id = ?");
    $stmt->bind_param('i', $userId);

    if ($stmt->execute()) {
        $apagados = $stmt->affected_rows; // Quantas linhas foram apagadas
        $stmt->close();
        logActivity('scores_apagados', "$apagados partidas apagadas do usuário ID $userId");
        return ['success' => true, 'message' => "$apagados partida(s) apagada(s)."];
    }

    return ['success' => false, 'message' => 'Erro ao apagar partidas.'];
}

// Apaga TODAS as partidas do sistema (reset geral).
// TRUNCATE é mais rápido que DELETE para esvaziar tabelas inteiras.
function resetAllScores(): array {
    $db = getDB();

    if ($db->query("TRUNCATE TABLE scores")) {
        logActivity('scores_resetados', 'Todos os scores foram apagados pelo admin');
        return ['success' => true, 'message' => 'Todos os scores foram apagados.'];
    }

    return ['success' => false, 'message' => 'Erro ao resetar os scores.'];
}

// Converte segundos em formato mm:ss legível.
// Exemplo: 90 segundos vira "01:30"
function formatTime(int $seconds): string {
    $minutos  = intdiv($seconds, 60); // intdiv() faz divisão inteira (sem decimais)
    $segundos = $seconds % 60;        // % (módulo) é o resto da divisão

    // sprintf() formata: %02d = número com 2 dígitos, preenchendo com zero à esquerda
    return sprintf('%02d:%02d', $minutos, $segundos);
}
