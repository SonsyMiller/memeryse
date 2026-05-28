<?php
// ============================================================
// admin/users.php - Gestão de Usuários (área admin)
// ============================================================
require_once '../includes/config.php';
require_once '../includes/functions_user.php';
require_once '../includes/functions_game.php';

// Garante que só admins acessam esta página
requireAdmin();

$message = '';

// ============================================================
// Processamento de ações (formulários POST)
// Lê qual ação foi enviada e chama a função correspondente.
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $userId = (int)($_POST['user_id'] ?? 0);

    if ($action === 'delete' && $userId > 0) {
        $result  = deleteUser($userId);
        $message = ($result['success'] ? '✅ ' : '❌ ') . $result['message'];

    } elseif ($action === 'toggle' && $userId > 0) {
        $result  = toggleUserStatus($userId);
        $message = ($result['success'] ? '✅ ' : '❌ ') . $result['message'];

    } elseif ($action === 'update' && $userId > 0) {
        // Monta array só com os campos que foram preenchidos no formulário
        $data = [];
        if (!empty($_POST['role']))     $data['role']     = $_POST['role'];
        if (!empty($_POST['username'])) $data['username'] = trim($_POST['username']);
        if (!empty($_POST['email']))    $data['email']    = trim($_POST['email']);
        if (!empty($_POST['password'])) $data['password'] = $_POST['password'];

        $result  = updateUser($userId, $data);
        $message = ($result['success'] ? '✅ ' : '❌ ') . $result['message'];

    } elseif ($action === 'delete_scores' && $userId > 0) {
        $result  = deleteUserScores($userId);
        $message = ($result['success'] ? '✅ ' : '❌ ') . $result['message'];

    } elseif ($action === 'create') {
        // Cria novo usuário usando a mesma função do cadastro público
        $result = registerUser(
            trim($_POST['username'] ?? ''),
            trim($_POST['email']    ?? ''),
            $_POST['password']      ?? ''
        );
        // Se pediu para ser admin, atualiza o role depois do cadastro
        if ($result['success'] && ($_POST['role'] ?? '') === 'admin') {
            updateUser($result['user_id'], ['role' => 'admin']);
        }
        $message = ($result['success'] ? '✅ Criado! ' : '❌ ') . $result['message'];
    }
}

// ============================================================
// Paginação — como funciona:
// - "page" indica qual página está sendo vista (começa em 1)
// - "limit" é quantos usuários aparecem por página
// - "offset" é quantos pular para chegar na página certa
//   Ex: página 3 com limit 15 → offset = (3-1) * 15 = 30
// ============================================================
$search = trim($_GET['search'] ?? '');
$page   = max(1, (int)($_GET['page'] ?? 1)); // Mínimo 1
$limit  = 15;
$offset = ($page - 1) * $limit;

$total  = countUsers($search);                     // Total de usuários (para calcular páginas)
$pages  = (int)ceil($total / $limit);              // ceil() arredonda pra cima
$users  = getAllUsers($limit, $offset, $search);   // Usuários da página atual

// Carrega usuário para edição (quando clica no botão ✏️)
$editUser = null;
$editId   = (int)($_GET['id'] ?? 0);
if ($_GET['action'] ?? '' === 'edit' && $editId > 0) {
    $editUser = getUserById($editId);
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Usuários — Admin MemoryQuest</title>
<link rel="stylesheet" href="../assets/css/style.css">
<link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="admin-page">

<aside class="sidebar">
  <div class="sidebar-brand"><span>🃏</span><span>MemoryQuest</span></div>
  <nav class="sidebar-nav">
    <a href="dashboard.php" class="slink">📊 Dashboard</a>
    <a href="users.php" class="slink active">👥 Usuários</a>
    <a href="logs.php" class="slink">📋 Logs</a>
    <a href="../index.php" class="slink">🎮 Jogar</a>
    <a href="../logout.php" class="slink slink-danger">🚪 Sair</a>
  </nav>
  <div class="sidebar-user"><?= $_SESSION['avatar'] ?> <?= htmlspecialchars($_SESSION['username']) ?> <span class="badge-admin">ADMIN</span></div>
</aside>

<main class="admin-content">
  <header class="admin-header">
    <h1>👥 Gestão de Usuários</h1>
    <button class="btn-primary btn-sm" onclick="document.getElementById('createModal').classList.remove('hidden')">+ Novo Usuário</button>
  </header>

  <?php if ($message): ?>
    <div class="alert <?= str_starts_with($message, '✅') ? 'alert-success' : 'alert-error' ?>">
      <?= htmlspecialchars($message) ?>
    </div>
  <?php endif; ?>

  <!-- Barra de busca -->
  <form method="GET" class="search-bar">
    <input type="text" name="search" placeholder="🔍 Buscar por username ou email..."
           value="<?= htmlspecialchars($search) ?>">
    <button type="submit" class="btn-primary btn-sm">Buscar</button>
    <?php if ($search): ?>
      <a href="users.php" class="btn-ghost btn-sm">Limpar</a>
    <?php endif; ?>
  </form>

  <p class="table-count"><?= $total ?> usuário(s) encontrado(s)</p>

  <div class="admin-panel">
    <table class="data-table users-table">
      <thead>
        <tr>
          <th>ID</th><th>Usuário</th><th>Email</th><th>Papel</th>
          <th>Status</th><th>Partidas</th><th>Cadastro</th><th>Ações</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($users as $u): ?>
        <tr class="<?= !$u['is_active'] ? 'row-inactive' : '' ?>">
          <td>#<?= $u['id'] ?></td>
          <td><?= $u['avatar'] ?> <strong><?= htmlspecialchars($u['username']) ?></strong></td>
          <td><?= htmlspecialchars($u['email']) ?></td>
          <td>
            <span class="badge <?= $u['role'] === 'admin' ? 'badge-admin' : 'badge-user' ?>">
              <?= ucfirst($u['role']) ?>
            </span>
          </td>
          <td>
            <span class="badge <?= $u['is_active'] ? 'badge-win' : 'badge-loss' ?>">
              <?= $u['is_active'] ? 'Ativo' : 'Inativo' ?>
            </span>
          </td>
          <td><?= $u['total_games'] ?> (<?= (int)$u['games_won'] ?> ✅)</td>
          <td><?= date('d/m/Y', strtotime($u['created_at'])) ?></td>
          <td class="actions-cell">
            <!-- Botão editar: leva para a mesma página com action=edit&id=X -->
            <a href="?action=edit&id=<?= $u['id'] ?>" class="btn-icon" title="Editar">✏️</a>

            <!-- Formulário de ativar/desativar -->
            <form method="POST" style="display:inline">
              <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
              <button type="submit" name="action" value="toggle" class="btn-icon"
                      title="<?= $u['is_active'] ? 'Desativar' : 'Ativar' ?>">
                <?= $u['is_active'] ? '🔒' : '🔓' ?>
              </button>
            </form>

            <!-- Formulário de apagar scores -->
            <form method="POST" style="display:inline"
                  onsubmit="return confirm('Apagar todas as partidas de <?= htmlspecialchars($u['username']) ?>?')">
              <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
              <button type="submit" name="action" value="delete_scores" class="btn-icon" title="Apagar scores">🗑️</button>
            </form>

            <!-- Botão apagar (não aparece para o próprio admin logado) -->
            <?php if ($u['id'] !== (int)$_SESSION['user_id']): ?>
            <form method="POST" style="display:inline"
                  onsubmit="return confirm('Apagar o usuário <?= htmlspecialchars($u['username']) ?>? Ação irreversível!')">
              <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
              <button type="submit" name="action" value="delete" class="btn-icon btn-icon-danger" title="Apagar">❌</button>
            </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>

    <!-- Paginação: só aparece se há mais de uma página -->
    <?php if ($pages > 1): ?>
    <div class="pagination">
      <?php for ($i = 1; $i <= $pages; $i++): ?>
        <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>"
           class="page-link <?= $i === $page ? 'active' : '' ?>">
          <?= $i ?>
        </a>
      <?php endfor; ?>
    </div>
    <?php endif; ?>
  </div>

  <!-- Modal de Edição (aparece ao clicar no ✏️) -->
  <?php if ($editUser): ?>
  <div class="modal-overlay" id="editModal">
    <div class="modal-box modal-md">
      <h2>✏️ Editar — <?= htmlspecialchars($editUser['username']) ?></h2>
      <form method="POST">
        <input type="hidden" name="action" value="update">
        <input type="hidden" name="user_id" value="<?= $editUser['id'] ?>">
        <div class="field">
          <label>Username</label>
          <input type="text" name="username" value="<?= htmlspecialchars($editUser['username']) ?>">
        </div>
        <div class="field">
          <label>Email</label>
          <input type="email" name="email" value="<?= htmlspecialchars($editUser['email']) ?>">
        </div>
        <div class="field">
          <label>Nova Senha <small>(deixe vazio para não alterar)</small></label>
          <input type="password" name="password" placeholder="••••••••">
        </div>
        <div class="field">
          <label>Papel</label>
          <select name="role">
            <option value="user"  <?= $editUser['role'] === 'user'  ? 'selected' : '' ?>>Usuário</option>
            <option value="admin" <?= $editUser['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
          </select>
        </div>
        <div class="modal-actions">
          <button type="submit" class="btn-primary">Salvar</button>
          <a href="users.php" class="btn-ghost">Cancelar</a>
        </div>
      </form>
    </div>
  </div>
  <?php endif; ?>

  <!-- Modal de Criar Usuário -->
  <div class="modal-overlay hidden" id="createModal">
    <div class="modal-box modal-md">
      <h2>➕ Novo Usuário</h2>
      <form method="POST">
        <input type="hidden" name="action" value="create">
        <div class="field">
          <label>Username</label>
          <input type="text" name="username" required placeholder="Nome de usuário">
        </div>
        <div class="field">
          <label>Email</label>
          <input type="email" name="email" required placeholder="email@exemplo.com">
        </div>
        <div class="field">
          <label>Senha</label>
          <input type="password" name="password" required placeholder="Mínimo 6 caracteres" minlength="6">
        </div>
        <div class="field">
          <label>Papel</label>
          <select name="role">
            <option value="user">Usuário</option>
            <option value="admin">Admin</option>
          </select>
        </div>
        <div class="modal-actions">
          <button type="submit" class="btn-primary">Criar</button>
          <button type="button" class="btn-ghost"
                  onclick="document.getElementById('createModal').classList.add('hidden')">
            Cancelar
          </button>
        </div>
      </form>
    </div>
  </div>

</main>
</body>
</html>
