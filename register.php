<?php
// register.php - Página de Cadastro
require_once 'includes/config.php';
require_once 'includes/functions_user.php';

if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$error = '';
$fieldValues = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username  = trim($_POST['username'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $password  = $_POST['password'] ?? '';
    $password2 = $_POST['password2'] ?? '';
    $fieldValues = compact('username', 'email');

    if ($password !== $password2) {
        $error = 'As senhas não coincidem.';
    } else {
        $result = registerUser($username, $email, $password);
        if ($result['success']) {
            header('Location: login.php?registered=1');
            exit;
        } else {
            $error = $result['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Cadastro — MemoryQuest</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-page">
<div class="auth-bg">
  <div class="floating-cards">
    <?php $emojis = ['🃏','🎮','⭐','🔮','🎯','💎','🌟','🎪'];
    for($i=0;$i<12;$i++) echo '<span class="fc" style="--d:'.$i*0.4.'s;--x:'.rand(5,95).'%">'.$emojis[$i%8].'</span>'; ?>
  </div>
  <div class="auth-card">
    <div class="auth-logo">
      <span class="logo-icon">🃏</span>
      <h1>MemoryQuest</h1>
      <p>Crie sua conta</p>
    </div>

    <?php if ($error): ?>
      <div class="alert alert-error">⚠️ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <form method="POST" class="auth-form">
      <div class="field">
        <label>Username</label>
        <input type="text" name="username" placeholder="Seu nome de jogador"
               value="<?= htmlspecialchars($fieldValues['username'] ?? '') ?>" required autofocus
               minlength="3" maxlength="50" pattern="[a-zA-Z0-9_]+">
        <small>Apenas letras, números e underscore (3–50 chars)</small>
      </div>

      <div class="field">
        <label>Email</label>
        <input type="email" name="email" placeholder="seu@email.com"
               value="<?= htmlspecialchars($fieldValues['email'] ?? '') ?>" required>
      </div>

      <div class="field">
        <label>Senha</label>
        <input type="password" name="password" placeholder="Mínimo 6 caracteres" required minlength="6">
      </div>

      <div class="field">
        <label>Confirmar Senha</label>
        <input type="password" name="password2" placeholder="Repita a senha" required minlength="6">
      </div>
      
      <button type="submit" class="btn-primary btn-full">Criar Conta →</button>
    </form>
    <p class="auth-link">Já tem conta? <a href="login.php">Faça login</a></p>
  </div>
</div>
</body>
</html>
