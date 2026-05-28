<?php
// ============================================================
// admin/dashboard.php - Painel do Administrador
// ============================================================
require_once '../includes/config.php';
require_once '../includes/functions_user.php';
require_once '../includes/functions_game.php';
require_once '../includes/functions_log.php';

requireAdmin();

$stats    = getGameStats();
$settings = getGameSettings();
$logs     = getActivityLogs(10);

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['admin_action'] ?? '';
    if ($action === 'update_settings') {
        foreach (['easy_pairs','medium_pairs','hard_pairs','game_enabled','allow_registration'] as $key) {
            if (isset($_POST[$key])) {
                updateGameSetting($key, $_POST[$key]);
            }
        }
        $message = '✅ Configurações salvas!';
        $settings = getGameSettings(); // reload
    } elseif ($action === 'reset_scores') {
        $result = resetAllScores();
        $message = $result['success'] ? '✅ '.$result['message'] : '❌ '.$result['message'];
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin — MemoryQuest</title>
<link rel="stylesheet" href="../assets/css/style.css">
<link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="admin-page">

<!-- SIDEBAR -->
<aside class="sidebar">
  <div class="sidebar-brand">
    <span>🃏</span>
    <span>MemoryQuest</span>
  </div>
  <nav class="sidebar-nav">
    <a href="dashboard.php" class="slink active">📊 Dashboard</a>
    <a href="users.php" class="slink">👥 Usuários</a>
    <a href="logs.php" class="slink">📋 Logs</a>
    <a href="../index.php" class="slink">🎮 Jogar</a>
    <a href="../logout.php" class="slink slink-danger">🚪 Sair</a>
  </nav>
  <div class="sidebar-user">
    <?= $_SESSION['avatar'] ?> <?= htmlspecialchars($_SESSION['username']) ?>
    <span class="badge-admin">ADMIN</span>
  </div>
</aside>

<!-- CONTENT -->
<main class="admin-content">
  <header class="admin-header">
    <h1>Dashboard</h1>
    <span class="admin-date"><?= date('d/m/Y H:i') ?></span>
  </header>

  <?php if ($message): ?>
    <div class="alert <?= str_starts_with($message,'✅') ? 'alert-success' : 'alert-error' ?>"><?= $message ?></div>
  <?php endif; ?>

  <!-- STATS CARDS -->
  <div class="stat-cards">
    <div class="stat-card">
      <div class="sc-icon">👥</div>
      <div class="sc-value"><?= $stats['total_users'] ?></div>
      <div class="sc-label">Usuários</div>
    </div>
    <div class="stat-card">
      <div class="sc-icon">🎮</div>
      <div class="sc-value"><?= $stats['total_games'] ?></div>
      <div class="sc-label">Partidas</div>
    </div>
    <div class="stat-card">
      <div class="sc-icon">🏆</div>
      <div class="sc-value"><?= $stats['completed_games'] ?></div>
      <div class="sc-label">Completas</div>
    </div>
    <div class="stat-card">
      <div class="sc-icon">📅</div>
      <div class="sc-value"><?= $stats['games_today'] ?></div>
      <div class="sc-label">Hoje</div>
    </div>
    <div class="stat-card">
      <div class="sc-icon">🎯</div>
      <div class="sc-value"><?= $stats['avg_moves'] ?></div>
      <div class="sc-label">Méd. Movimentos</div>
    </div>
  </div>

  <div class="admin-grid">
    <!-- CONFIGURAÇÕES DO JOGO -->
    <div class="admin-panel">
      <h2>⚙️ Configurações do Jogo</h2>
      <form method="POST">
        <input type="hidden" name="admin_action" value="update_settings">
        <div class="form-row">
          <div class="field">
            <label>Pares — Fácil</label>
            <input type="number" name="easy_pairs" value="<?= $settings['easy_pairs'] ?>" min="2" max="20">
          </div>
          <div class="field">
            <label>Pares — Médio</label>
            <input type="number" name="medium_pairs" value="<?= $settings['medium_pairs'] ?>" min="4" max="30">
          </div>
          <div class="field">
            <label>Pares — Difícil</label>
            <input type="number" name="hard_pairs" value="<?= $settings['hard_pairs'] ?>" min="6" max="48">
          </div>
        </div>
        <div class="form-row">
          <div class="field toggle-field">
            <label>Jogo Ativo</label>
            <label class="toggle">
              <input type="checkbox" name="game_enabled" value="1" <?= $settings['game_enabled'] ? 'checked' : '' ?>>
              <span class="toggle-slider"></span>
            </label>
          </div>
          <div class="field toggle-field">
            <label>Permitir Cadastros</label>
            <label class="toggle">
              <input type="checkbox" name="allow_registration" value="1" <?= $settings['allow_registration'] ? 'checked' : '' ?>>
              <span class="toggle-slider"></span>
            </label>
          </div>
        </div>
        <button type="submit" class="btn-primary">Salvar Configurações</button>
      </form>
    </div>

    <!-- PARTIDAS RECENTES -->
    <div class="admin-panel">
      <h2>🎮 Partidas Recentes</h2>
      <table class="data-table">
        <thead><tr><th>Jogador</th><th>Dif.</th><th>Mov.</th><th>Tempo</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($stats['recent_scores'] as $s): ?>
          <tr>
            <td><?= $s['avatar'] ?> <?= htmlspecialchars($s['username']) ?></td>
            <td><?= ucfirst($s['difficulty']) ?></td>
            <td><?= $s['moves'] ?></td>
            <td><?= formatTime($s['time_seconds']) ?></td>
            <td><span class="badge <?= $s['completed'] ? 'badge-win' : 'badge-loss' ?>"><?= $s['completed'] ? 'Completo' : 'Parcial' ?></span></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <!-- LOGS RECENTES -->
    <div class="admin-panel">
      <h2>📋 Atividade Recente <a href="logs.php" class="link-sm">Ver todos →</a></h2>
      <table class="data-table">
        <thead><tr><th>Usuário</th><th>Ação</th><th>Data</th></tr></thead>
        <tbody>
        <?php foreach ($logs as $log): ?>
          <tr>
            <td><?= htmlspecialchars($log['username'] ?? 'Sistema') ?></td>
            <td><?= htmlspecialchars($log['action']) ?></td>
            <td><?= date('d/m H:i', strtotime($log['created_at'])) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <!-- ZONA DE PERIGO -->
    <div class="admin-panel danger-zone">
      <h2>⚠️ Zona de Perigo</h2>
      <p>Ações irreversíveis. Tome cuidado!</p>
      <form method="POST" onsubmit="return confirm('Tem certeza? Esta ação é irreversível!')">
        <input type="hidden" name="admin_action" value="reset_scores">
        <button type="submit" class="btn-danger">🗑️ Apagar Todos os Scores</button>
      </form>
    </div>
  </div>
</main>

</body>
</html>
