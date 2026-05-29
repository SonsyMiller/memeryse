<?php
// functions_user.php - Funções de gestão de usuários

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions_log.php';

// Retorna um array com ['success' => true/false, 'message' => '...']
function registerUser(string $username, string $email, string $password): array {
    $db = getDB();

    //Verificar se novos cadastros estão permitidos (por rever)
    $setting = $db->query("SELECT setting_value FROM game_settings WHERE setting_key = 'allow_registration'")->fetch_assoc();
    if ($setting['setting_value'] === '0') {
        return ['success' => false, 'message' => 'Novos cadastros estão desativados.'];
    }

    // >Validar os dados recebidos<
    // Username deve ter entre 3 e 50 caracteres
    if (strlen($username) < 3 || strlen($username) > 50) {
        return ['success' => false, 'message' => 'Username deve ter entre 3 e 50 caracteres.'];
    }
    // Username só pode ter letras, números e underscore
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        return ['success' => false, 'message' => 'Username só pode ter letras, números e _.'];
    }
    // Verifica se é um email válido (ex: teste@gmail.com)
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['success' => false, 'message' => 'Email inválido.'];
    }
    // Senha mínima de 6 caracteres
    if (strlen($password) < 6) {
        return ['success' => false, 'message' => 'A senha deve ter pelo menos 6 caracteres.'];
    }

    //Verificar se username ou email já estão em uso
    $stmt = $db->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
    $stmt->bind_param('ss', $username, $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        $stmt->close();
        return ['success' => false, 'message' => 'Username ou email já estão em uso.'];
    }
    $stmt->close();

    // >Criar o usuário no banco<

    // PASSWORD_BCRYPT (algoritmo de incript). O custo 12 define o quão lento (mais lento = mais seguro).
    $hashSenha = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

    // Escolhe um avatar aleatório para o novo usuário
    $avatares = ['🎮', '🃏', '🎯', '🏆', '⭐', '🎲', '🔮', '🎪'];
    $avatar   = $avatares[array_rand($avatares)]; // array_rand pega um índice aleatório

    $stmt = $db->prepare(
        "INSERT INTO users (username, email, password, avatar) VALUES (?, ?, ?, ?)"
    );
    $stmt->bind_param('ssss', $username, $email, $hashSenha, $avatar);

    if ($stmt->execute()) {
        $novoId = $stmt->insert_id; // ID gerado automaticamente pelo banco
        $stmt->close();

        // Registra nos logs
        logAccess('CADASTRO', $username, true);
        logActivity('user_registered', "Novo usuário: $username", $novoId);

        return ['success' => true, 'message' => 'Conta criada com sucesso!', 'user_id' => $novoId];
    }

    // Se chegou aqui, houve um erro no INSERT
    logError('Falha ao criar usuário', $db->error);
    return ['success' => false, 'message' => 'Erro ao criar conta. Tente novamente.'];
}

// Verifica as credenciais e cria a sessão do usuário.
function loginUser(string $usernameOrEmail, string $password): array {
    $db = getDB();

    // Busca o usuário pelo username OU pelo email (permite os dois no login)
    $stmt = $db->prepare("SELECT id, username, email, password, role, is_active, avatar FROM users WHERE username = ? OR email = ?");
    $stmt->bind_param('ss', $usernameOrEmail, $usernameOrEmail);
    $stmt->execute();
    $usuario = $stmt->get_result()->fetch_assoc(); // Pega a linha como array associativo
    $stmt->close();

    // Usuário não encontrado
    if (!$usuario) {
        logAccess('LOGIN', $usernameOrEmail, false);
        return ['success' => false, 'message' => 'Usuário ou senha incorretos.'];
    }

    // Conta desativada pelo admin
    if (!$usuario['is_active']) {
        return ['success' => false, 'message' => 'Conta desativada. Contacte o administrador.'];
    }

    // password_verify() compara a senha digitada com o hash guardado no banco
    if (!password_verify($password, $usuario['password'])) {
        logAccess('LOGIN', $usernameOrEmail, false);
        logActivity('login_falhou', "Tentativa falhou para: $usernameOrEmail");
        return ['success' => false, 'message' => 'Usuário ou senha incorretos.'];
    }

    // Registra a data/hora do último login
    $db->query("UPDATE users SET last_login = NOW() WHERE id = {$usuario['id']}");
    // session_regenerate_id() troca o ID da sessão — previne um ataque chamado "session fixation"
    session_regenerate_id(true);

    // Guarda as informações do usuário na sessão (acessíveis em qualquer página)
    $_SESSION['user_id'] = $usuario['id'];
    $_SESSION['username'] = $usuario['username'];
    $_SESSION['role'] = $usuario['role'];
    $_SESSION['avatar'] = $usuario['avatar'];
    $_SESSION['logged_in'] = true;
    $_SESSION['login_time'] = time(); // Momento do login (para calcular o timeout)(por verificar)

    logAccess('LOGIN', $usuario['username'], true);
    logActivity('user_login', 'Login realizado', $usuario['id']);

    return ['success' => true, 'message' => 'Login realizado!', 'role' => $usuario['role']];
}

// Encerra completamente a sessão do usuário.
function logoutUser(): void {
    // Registra o logout antes de destruir a sessão
    if (isset($_SESSION['user_id'])) {
        logActivity('user_logout', 'Logout', $_SESSION['user_id']);
        logAccess('LOGOUT', $_SESSION['username'] ?? 'desconhecido', true);
    }

    $_SESSION = [];// Limpa todos os dados da sessão

    // Remove o cookie de sessão do navegador
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        // Define o cookie com data de expiração no passado, forçando o navegador a apagá-lo
        setcookie(
            session_name(), '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();// Destrói os dados da sessão no servidor
}

// Verifica se há um usuário logado na sessão atual.
// Também expira a sessão se ficou inativa por tempo demais.(por revisar)
function isLoggedIn(): bool {
    // Verifica se a flag "logged_in" existe e é verdadeira
    if (empty($_SESSION['logged_in'])) {
        return false;
    }

    //(por revisar)
    // Calcula quanto tempo passou desde o login
    $tempoInativo = time() - ($_SESSION['login_time'] ?? 0);
    // Se passou do limite, desloga automaticamente
    /*if ($tempoInativo > SESSION_TIMEOUT) {
        logoutUser();
        return false;
    }*/

    return true;
}

// Verifica se o usuário logado é "admin".
function isAdmin(): bool {
    // Só pode ser admin se estiver logado E tiver o role certo
    if (!isLoggedIn()) {
        return false;
    }
    return $_SESSION['role'] === 'admin';
}

// Protege uma página: se não estiver logado, redireciona.(por verificar)
// Uso: colocar requireLogin() no topo das páginas protegidas.
function requireLogin(string $redirect = 'login.php'): void {
    if (!isLoggedIn()) {
        header("Location: $redirect");
        exit; // Para a execução da página imediatamente
    }
}
// Protege páginas do admin: redireciona se não for admin.
function requireAdmin(): void {
    if (!isAdmin()) {
        header('Location: ../index.php?error=access_denied');
        exit;
    }
}

// Busca todos os usuários com contagem de partidas.
// Suporta busca por texto e paginação (limit/offset).
function getAllUsers(int $limit = 50, int $offset = 0, string $search = ''): array {
    $db = getDB();

    // Monta o filtro de busca, se foi informado algum texto
    $where = '';
    if ($search !== '') {
        // Usa LIKE para busca parcial (ex: buscar "jo" encontra "joao", "john")
        // O $search já foi limpo antes de chegar aqui, mas em produção use prepared statements
        $where = "WHERE u.username LIKE '%$search%' OR u.email LIKE '%$search%'";
    }

    // LEFT JOIN com scores para contar as partidas de cada usuário
    // COUNT e SUM trabalham junto com GROUP BY(por rever esse limite e offset)
    $sql = "SELECT u.*, COUNT(s.id) AS total_games, SUM(s.completed) AS games_won FROM users u 
     LEFT JOIN scores s ON u.id = s.user_id $where GROUP BY u.id ORDER BY u.created_at DESC LIMIT $limit OFFSET $offset";

    $result = $db->query($sql);
    return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
}

// Busca um único usuário pelo ID, com suas estatísticas.
function getUserById(int $id): ?array {
    $db = getDB();

    $stmt = $db->prepare("SELECT u.*, COUNT(s.id) AS total_games, SUM(s.completed) AS games_won FROM users u
     LEFT JOIN scores s ON u.id = s.user_id
     WHERE u.id = ?
     GROUP BY u.id"
    );
    $stmt->bind_param('i', $id);
    $stmt->execute();

    $usuario = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    // O operador "?: null" retorna null se $usuario for false/vazio
    return $usuario ?: null;
}

//(Esse daqui tá gato irmão)
// Atualiza campos específicos de um usuário.
// Recebe um array $data com apenas os campos que devem mudar.
// Exemplo: updateUser(5, ['role' => 'admin', 'is_active' => 1])
function updateUser(int $id, array $data): array {
    $db = getDB();

    // Lista de campos que podem ser alterados (evita alterar campos proibidos)
    $camposPermitidos = ['username', 'email', 'role', 'is_active', 'avatar'];

    // Monta a parte "SET campo = ?" da query dinamicamente
    $sets   = []; // Ex: ["username = ?", "email = ?"]
    $valores = []; // Valores a substituir nos "?"
    $tipos   = ''; // String de tipos para bind_param: 's', 'i', etc.

    foreach ($data as $campo => $valor) {
        if (in_array($campo, $camposPermitidos)) {
            $sets[]   = "$campo = ?";
            $valores[] = $valor;
            $tipos    .= 's'; // Tratamos todos como string por simplicidade
        }
    }

    // Senha é tratada separadamente porque precisa ser hasheada
    if (!empty($data['password'])) {
        $sets[]   = "password = ?";
        $valores[] = password_hash($data['password'], PASSWORD_BCRYPT, ['cost' => 12]);
        $tipos    .= 's';
    }

    // Se não há nada para atualizar, encerra
    if (empty($sets)) {
        return ['success' => false, 'message' => 'Nenhum campo para atualizar.'];
    }

    // Adiciona o ID no final (para o WHERE id = ?)
    $tipos   .= 'i';
    $valores[] = $id;

    // Junta: "UPDATE users SET username = ?, email = ? WHERE id = ?"
    $sql  = "UPDATE users SET " . implode(', ', $sets) . " WHERE id = ?";
    $stmt = $db->prepare($sql);
    $stmt->bind_param($tipos, ...$valores);// O "..." (spread operator) expande o array como argumentos individuais

    if ($stmt->execute()) {
        $stmt->close();
        logActivity('user_atualizado', "Usuário ID $id atualizado");
        return ['success' => true, 'message' => 'Usuário atualizado com sucesso!'];
    }

    return ['success' => false, 'message' => 'Erro ao atualizar usuário.'];
}

// Apaga um usuário do banco.
// Tem verificações de segurança para não apagar o único admin nem o próprio usuário que está logado.
function deleteUser(int $id): array {
    $db = getDB();

    if ($id === ($_SESSION['user_id'] ?? 0)) {// Impede de apagar a si mesmo
        return ['success' => false, 'message' => 'Você não pode apagar sua própria conta.'];
    }

    $usuario = getUserById($id);//Busca um usua´rio para verificar se existe
    if (!$usuario) {
        return ['success' => false, 'message' => 'Usuário não encontrado.'];
    }

    // Se é admin, verifica se é o único — não podemos ficar sem admin
    if ($usuario['role'] === 'admin') {
        $totalAdmins = $db->query("SELECT COUNT(*) AS total FROM users WHERE role = 'admin'")->fetch_assoc()['total'];

        if ($totalAdmins <= 1) {
            return ['success' => false, 'message' => 'Não é possível apagar o único administrador.'];
        }
    }

    // Apaga o usuário (os scores são apagados automaticamente pelo CASCADE no banco, num se preocupa)
    $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
    $stmt->bind_param('i', $id);

    if ($stmt->execute()) {
        $stmt->close();
        logActivity('user_apagado', "Usuário '{$usuario['username']}' (ID $id) apagado");
        return ['success' => true, 'message' => "Usuário '{$usuario['username']}' apagado."];
    }

    return ['success' => false, 'message' => 'Erro ao apagar usuário.'];
}

// Ativa ou desativa um usuário (inverte o estado atual) serve para bloquear usuários (só meti por ostentação mesmo).
function toggleUserStatus(int $id): array {
    $usuario = getUserById($id);

    if (!$usuario) {
        return ['success' => false, 'message' => 'Usuário não encontrado.'];
    }

    // Se estava ativo (1), passa para inativo (0) e vice-versa
    $novoStatus = $usuario['is_active'] ? 0 : 1;
    $result = updateUser($id, ['is_active' => $novoStatus]);

    if ($result['success']) {
        $texto = $novoStatus ? 'ativado' : 'desativado';
        return ['success' => true, 'message' => "Usuário $texto.", 'status' => $novoStatus];
    }

    return $result;
}

// Retorna o total de usuários (com filtro opcional de busca).
// Usada para calcular o número de páginas na paginação.
function countUsers(string $search = ''): int {
    $db = getDB();

    $where = '';
    if ($search !== '') {
        $where = "WHERE username LIKE '%$search%' OR email LIKE '%$search%'";
    }

    $result = $db->query("SELECT COUNT(*) AS total FROM users $where")->fetch_assoc();
    return (int)($result['total'] ?? 0);
}
