<?php
// index.php - Página principal do jogo
require_once 'includes/config.php';
require_once 'includes/functions_user.php';
require_once 'includes/functions_game.php';

requireLogin('login.php');

$settings   = getGameSettings();
$userScores = getUserScores($_SESSION['user_id'], 5);
$leaderboard = getLeaderboard('all', 5);
$error = $_GET['error'] ?? '';
?>
<!DOCTYPE html>
<html lang="pt">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>MemoRyse — Jogo da Memória</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="game-page">

<!-- NAVBAR -->
<nav class="navbar">
  <div class="nav-brand">
    <span>🃏</span> MemoRyse
  </div>
  <div class="nav-links">
    <?php if (isAdmin()): ?>
      <a href="admin/dashboard.php" class="nav-link admin-link">⚙️ Admin</a>
    <?php endif; ?>
    <span class="nav-user"><?= $_SESSION['avatar'] ?> <?= htmlspecialchars($_SESSION['username']) ?></span>
    <a href="logout.php" class="nav-link">Sair</a>
  </div>
</nav>

<?php if ($error === 'access_denied'): ?>
  <div class="toast toast-error">⚠️ Acesso negado. Apenas administradores.</div>
<?php endif; ?>

<!-- HERO / LOBBY -->
<main class="game-lobby" id="lobby">
  <div class="lobby-hero">
    <h1 class="lobby-title">Jogo da <span class="accent">Memória</span></h1>
    <p class="lobby-sub">Encontre todos os pares e conquiste o topo do ranking!</p>
  </div>

  <?php if (!$settings['game_enabled']): ?>
    <div class="alert alert-error" style="text-align:center;max-width:500px;margin:0 auto">
      🚫 O jogo está temporariamente desativado pelo administrador.
    </div>
  <?php else: ?>
  <!-- DIFFICULTY SELECTOR -->
  <div class="difficulty-grid">

    <div class="diff-card" onclick="startGame('easy')">
      <div class="diff-icon">🌱</div>
      <h3>Fácil</h3>
      <p><?= $settings['easy_pairs'] ?> pares</p>
      <span class="diff-badge easy">Iniciante</span>
    </div>

    <div class="diff-card featured" onclick="startGame('medium')">
      <div class="diff-icon">🔥</div>
      <h3>Médio</h3>
      <p><?= $settings['medium_pairs'] ?> pares</p>
      <span class="diff-badge medium">Desafiador</span>
    </div>

    <div class="diff-card" onclick="startGame('hard')">
      <div class="diff-icon">💀</div>
      <h3>Difícil</h3>
      <p><?= $settings['hard_pairs'] ?> pares</p>
      <span class="diff-badge hard">Expert</span>
    </div>
  </div>
  <?php endif; ?>

  <!-- STATS ROW -->
  <div class="stats-row">
    <!-- Minhas partidas recentes -->
    <div class="stats-panel">
      <h3>📊 Minhas Partidas</h3>
      <?php if (empty($userScores)): ?>
        <p class="empty-state">Nenhuma partida ainda. Jogue agora!</p>
      <?php else: ?>
        <table class="data-table">
          <thead>
            <tr>
              <th>Dificuldade</th>
              <th>Movimentos</th>
              <th>Tempo</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($userScores as $s): ?>
            <tr>
              <td><?= ucfirst($s['difficulty']) ?></td>
              <td><?= $s['moves'] ?></td>
              <td><?= formatTime($s['time_seconds']) ?></td>
              <td><span class="badge <?= $s['completed'] ? 'badge-win' : 'badge-loss' ?>"><?= $s['completed'] ? '✅ Ganhou' : '❌ Incompleto' ?></span></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>
    <!-- Ranking -->
    <div class="stats-panel">
      <h3>🏆 Top Ranking</h3>
      <?php if (empty($leaderboard)): ?>
        <p class="empty-state">Sem scores ainda. Seja o primeiro!</p>
      <?php else: ?>
        <table class="data-table">
          <thead><tr><th>#</th><th>Jogador</th><th>Dif.</th><th>Mov.</th><th>Tempo</th></tr></thead>
          <tbody>
          <?php foreach ($leaderboard as $i => $s): ?>
            <tr class="<?= $s['username'] === $_SESSION['username'] ? 'row-highlight' : '' ?>">
              <td><?= ['🥇','🥈','🥉'][$i] ?? ($i+1) ?></td>
              <td><?= $s['avatar'] ?> <?= htmlspecialchars($s['username']) ?></td>
              <td><?= ucfirst($s['difficulty']) ?></td>
              <td><?= $s['moves'] ?></td>
              <td><?= formatTime($s['time_seconds']) ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>
  </div>
</main>

<!-- GAME BOARD (hidden until start) -->
<section class="game-area hidden" id="gameArea">
  <div class="game-hud">
    <div class="hud-item">
      <span class="hud-label">Movimentos</span>
      <span class="hud-value" id="movesCount">0</span>
    </div>
    <div class="hud-item hud-center">
      <span class="hud-diff" id="currentDiff">—</span>
      <button class="btn-ghost btn-sm" onclick="quitGame()">✕ Sair</button>
    </div>
    <div class="hud-item">
      <span class="hud-label">Tempo</span>
      <span class="hud-value" id="timerDisplay">00:00</span>
    </div>
  </div>
  <div class="pairs-progress">
    <span id="pairsCount">0</span> / <span id="totalPairs">0</span> pares encontrados
    <div class="progress-bar"><div class="progress-fill" id="progressFill"></div></div>
  </div>
  <div class="card-grid" id="cardGrid"></div>
</section>

<!-- WIN MODAL -->
<div class="modal-overlay hidden" id="winModal">
  <div class="modal-box">
    <div class="modal-icon win-icon">🏆</div>
    <h2>Você ganhou!</h2>
    <div class="modal-stats">
      <div class="mstat"><span>Movimentos</span><strong id="finalMoves">—</strong></div>
      <div class="mstat"><span>Tempo</span><strong id="finalTime">—</strong></div>
    </div>
    <div class="modal-actions">
      <button class="btn-primary" onclick="playAgain()">🔄 Jogar Novamente</button>
      <button class="btn-ghost" onclick="goLobby()">🏠 Lobby</button>
    </div>
  </div>
</div>

<script src="assets/js/game.js"></script>
</body>
</html>
