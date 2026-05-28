<?php
// ============================================================
// admin/logs.php - Visualização de Logs do Sistema
// ============================================================
require_once '../includes/config.php';
require_once '../includes/functions_user.php';
require_once '../includes/functions_log.php';

requireAdmin();

// Qual aba está ativa: 'activity' (banco) ou 'files' (arquivos)
$tab    = $_GET['tab'] ?? 'activity';
$page   = max(1, (int)($_GET['page'] ?? 1));
$limit  = 30;
$offset = ($page - 1) * $limit;
$userId = (int)($_GET['user_id'] ?? 0); // Filtro opcional por usuário

$message = '';

// Processar limpeza de logs antigos
if (($_POST['action'] ?? '') === 'clean_logs') {
    $days    = (int)($_POST['days'] ?? 30);
    $deleted = cleanOldLogs($days);
    $message = "✅ $deleted arquivo(s) de log apagado(s).";
}

// Dados para a aba de atividade (banco de dados)
$activityLogs = getActivityLogs($limit, $offset, $userId ?: null);

// Dados para a aba de arquivos
$logFiles     = getLogFiles();
$selectedFile = $_GET['file'] ?? '';
$fileContent  = $selectedFile ? readLogFile($selectedFile, 200) : '';
?>
<!DOCTYPE html>
<html lang="pt">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Logs — Admin MemoryQuest</title>
<link rel="stylesheet" href="../assets/css/style.css">
<link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="admin-page">

<aside class="sidebar">
  <div class="sidebar-brand"><span>🃏</span><span>MemoryQuest</span></div>
  <nav class="sidebar-nav">
    <a href="dashboard.php" class="slink">📊 Dashboard</a>
    <a href="users.php" class="slink">👥 Usuários</a>
    <a href="logs.php" class="slink active">📋 Logs</a>
    <a href="../index.php" class="slink">🎮 Jogar</a>
    <a href="../logout.php" class="slink slink-danger">🚪 Sair</a>
  </nav>
  <div class="sidebar-user"><?= $_SESSION['avatar'] ?> <?= htmlspecialchars($_SESSION['username']) ?> <span class="badge-admin">ADMIN</span></div>
</aside>

<main class="admin-content">
  <header class="admin-header">
    <h1>📋 Logs do Sistema</h1>
  </header>

  <?php if ($message): ?>
    <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
  <?php endif; ?>

  <!-- Abas de navegação -->
  <div class="tabs">
    <a href="?tab=activity" class="tab <?= $tab === 'activity' ? 'active' : '' ?>">📊 Atividade</a>
    <a href="?tab=files"    class="tab <?= $tab === 'files'    ? 'active' : '' ?>">📁 Arquivos de Log</a>
  </div>

  <?php if ($tab === 'activity'): ?>
  <!-- ABA: Atividade do banco de dados -->
  <div class="admin-panel">
    <div class="panel-toolbar">
      <h2>Atividade Recente</h2>
      <!-- Filtro opcional por ID de usuário -->
      <form method="GET" class="search-bar inline">
        <input type="hidden" name="tab" value="activity">
        <input type="number" name="user_id" placeholder="Filtrar por User ID"
               value="<?= $userId ?: '' ?>" min="1">
        <button type="submit" class="btn-primary btn-sm">Filtrar</button>
        <?php if ($userId): ?>
          <a href="?tab=activity" class="btn-ghost btn-sm">Limpar</a>
        <?php endif; ?>
      </form>
    </div>

    <table class="data-table">
      <thead>
        <tr><th>ID</th><th>Usuário</th><th>Ação</th><th>Detalhes</th><th>IP</th><th>Data/Hora</th></tr>
      </thead>
      <tbody>
      <?php if (empty($activityLogs)): ?>
        <tr><td colspan="6" class="empty-state">Nenhuma atividade registrada.</td></tr>
      <?php else: ?>
        <?php foreach ($activityLogs as $log): ?>
          <tr>
            <td>#<?= $log['id'] ?></td>
            <td><?= htmlspecialchars($log['username'] ?? 'Sistema') ?></td>
            <td><code><?= htmlspecialchars($log['action']) ?></code></td>
            <td class="td-truncate"><?= htmlspecialchars($log['details'] ?? '—') ?></td>
            <td><code><?= htmlspecialchars($log['ip_address'] ?? '—') ?></code></td>
            <td><?= date('d/m/Y H:i:s', strtotime($log['created_at'])) ?></td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
      </tbody>
    </table>

    <!-- Paginação simples: anterior / próxima -->
    <div class="pagination">
      <?php if ($page > 1): ?>
        <a href="?tab=activity&page=<?= $page - 1 ?>&user_id=<?= $userId ?>" class="page-link">← Anterior</a>
      <?php endif; ?>
      <span class="page-info">Página <?= $page ?></span>
      <?php if (count($activityLogs) === $limit): ?>
        <a href="?tab=activity&page=<?= $page + 1 ?>&user_id=<?= $userId ?>" class="page-link">Próxima →</a>
      <?php endif; ?>
    </div>
  </div>

  <?php else: ?>
  <!-- ABA: Arquivos de log (.log) -->
  <div class="admin-grid log-grid">

    <!-- Coluna da esquerda: lista de arquivos + botão de limpeza -->
    <div class="admin-panel">
      <div class="panel-toolbar">
        <h2>Arquivos</h2>
        <!-- Formulário de limpeza de arquivos antigos -->
        <form method="POST">
          <input type="hidden" name="action" value="clean_logs">
          <select name="days" class="select-sm">
            <option value="7">Mais de 7 dias</option>
            <option value="30" selected>Mais de 30 dias</option>
            <option value="60">Mais de 60 dias</option>
          </select>
          <button type="submit" class="btn-danger btn-sm"
                  onclick="return confirm('Apagar logs antigos selecionados?')">
            🗑️ Limpar
          </button>
        </form>
      </div>

      <div class="log-file-list">
        <?php if (empty($logFiles)): ?>
          <p class="empty-state">Nenhum arquivo de log encontrado.</p>
        <?php else: ?>
          <?php foreach ($logFiles as $f): ?>
            <!-- Clicar num arquivo carrega seu conteúdo na coluna direita -->
            <a href="?tab=files&file=<?= urlencode($f['name']) ?>"
               class="log-file-item <?= $selectedFile === $f['name'] ? 'active' : '' ?>">
              <span class="lf-name"><?= htmlspecialchars($f['name']) ?></span>
              <span class="lf-meta">
                <?= number_format($f['size'] / 1024, 1) ?> KB ·
                <?= date('d/m H:i', $f['modified']) ?>
              </span>
            </a>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>

    <!-- Coluna da direita: conteúdo do arquivo selecionado -->
    <?php if ($fileContent): ?>
    <div class="admin-panel">
      <h2>📄 <?= htmlspecialchars($selectedFile) ?></h2>
      <pre class="log-content"><?= htmlspecialchars($fileContent) ?></pre>
    </div>
    <?php elseif ($selectedFile): ?>
    <div class="admin-panel">
      <p class="empty-state">Arquivo não encontrado ou vazio.</p>
    </div>
    <?php endif; ?>

  </div>
  <?php endif; ?>

</main>
</body>
</html>
