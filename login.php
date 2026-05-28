<?php
// ============================================================
// login.php - Página de Login
// ============================================================
require_once 'includes/config.php';
require_once 'includes/functions_user.php';

if (isLoggedIn() /*functions_user*/ ) {
    header('Location: index.php');
    exit;
}

$error = '';
$success = $_GET['registered'] ?? false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = trim($_POST['identifier'] ?? '');
    $password   = $_POST['password'] ?? '';

    if (empty($identifier) || empty($password)) {
        $error = 'Preencha todos os campos.';
    } else {
        $result = loginUser($identifier, $password); //funtions_user
        if ($result['success']) {
            $redirect = ($result['role'] === 'admin') ? 'admin/dashboard.php' : 'index.php';
            header("Location: $redirect");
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
<title>Login — MemoRyse</title>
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
      <h1>MemoRyse</h1>
      <p>Teste sua memória</p>
    </div>

    <?php if ($success): ?>
      <div class="alert alert-success">✅ Conta criada! Faça login agora.</div>
    <?php endif; ?>
    <?php if ($error): ?>
      <div class="alert alert-error">⚠️ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" class="auth-form">
      <div class="field">
        <label>Username ou Email</label>
        <input type="text" name="identifier" placeholder="Digite seu username ou email"
               value="<?= htmlspecialchars($_POST['identifier'] ?? '') ?>" required autofocus>
      </div>
      <div class="field">
        <label>Senha</label>
        <input type="password" name="password" placeholder="********" required>
      </div>
      <button type="submit" class="btn-primary btn-full">Entrar →</button>
    </form>
    <p class="auth-link">Não tem conta? <a href="register.php">Cadastre-se grátis</a></p>
  </div>
</div>
</body>
</html>
