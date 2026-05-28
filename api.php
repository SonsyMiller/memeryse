<?php
// api.php - Endpoint da API do jogo (AJAX)
//Serve para pegar as funções do jogo enre os códigos, principalmente js
require_once 'includes/config.php';
require_once 'includes/functions_user.php';
require_once 'includes/functions_game.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['error' => 'Não autorizado']);
    exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'get_cards':
        $difficulty = $_POST['difficulty'] ?? 'easy';
        if (!in_array($difficulty, ['easy','medium','hard'])) {
            echo json_encode(['error' => 'Dificuldade inválida']);
            break;
        }
        $settings = getGameSettings();
        if (!$settings['game_enabled']) {
            echo json_encode(['error' => 'Jogo desativado']);
            break;
        }
        $cards = generateCards($difficulty);
        $pairsMap = ['easy' => $settings['easy_pairs'], 'medium' => $settings['medium_pairs'], 'hard' => $settings['hard_pairs']];
        echo json_encode([
            'cards'      => $cards,
            'total_pairs'=> (int)$pairsMap[$difficulty],
        ]);
        break;

    case 'save_score':
        $difficulty   = $_POST['difficulty']    ?? '';
        $moves        = (int)($_POST['moves']        ?? 0);
        $time         = (int)($_POST['time']         ?? 0);
        $pairsFound   = (int)($_POST['pairs_found']  ?? 0);
        $totalPairs   = (int)($_POST['total_pairs']  ?? 0);

        if (!in_array($difficulty, ['easy','medium','hard']) || $moves < 0 || $time < 0) {
            echo json_encode(['error' => 'Dados inválidos']);
            break;
        }
        $result = saveScore($_SESSION['user_id'], $difficulty, $moves, $time, $pairsFound, $totalPairs);
        echo json_encode($result);
        break;

    case 'get_leaderboard':
        $difficulty = $_GET['difficulty'] ?? 'all';
        echo json_encode(getLeaderboard($difficulty, 10));
        break;

    default:
        echo json_encode(['error' => 'Ação desconhecida']);
}
