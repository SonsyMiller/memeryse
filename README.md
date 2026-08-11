# MemoryQuest — Jogo da Memória em PHP

Sistema completo de jogo da memória com autenticação, ranking e painel administrativo.

---

## 📁 Estrutura de Arquivos

```
memory_game/
│
├── index.php              ← Página principal / jogo
├── login.php              ← Página de login
├── register.php           ← Página de cadastro
├── logout.php             ← Handler de logout
├── api.php                ← API AJAX (gerar cartas, salvar score)
├── setup.php              ← Script de instalação (apagar após usar)
│
├── includes/
│   ├── config.php         ← Configurações e conexão MySQLi
│   ├── database.sql       ← Script SQL de criação do banco
│   ├── functions_user.php ← Funções de usuários (CRUD, auth)
│   ├── functions_game.php ← Funções do jogo (cartas, scores, ranking)
│   └── functions_log.php  ← Funções de logging (arquivo e BD)
│
├── admin/
│   ├── dashboard.php      ← Painel admin principal
│   ├── users.php          ← Gestão de usuários
│   └── logs.php           ← Visualização de logs
│
├── assets/
│   ├── css/
│   │   ├── style.css      ← Estilos do jogo e auth
│   │   └── admin.css      ← Estilos do painel admin
│   └── js/
│       └── game.js        ← Lógica do jogo (JS puro)
│
└── logs/                  ← Logs gerados automaticamente (auto-criado)
    ├── access_YYYY-MM-DD.log
    └── error_YYYY-MM-DD.log
```

---

## ⚡ Instalação

### Requisitos
- PHP 8.1+
- MySQL 5.7+ / MariaDB 10.3+
- Servidor web (Apache/Nginx) ou PHP built-in server

### Passos

1. **Copiar arquivos** para a raiz do servidor web (ex: `htdocs/memory_game/`)

2. **Configurar o banco** em `includes/config.php`:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_USER', 'seu_usuario');
   define('DB_PASS', 'sua_senha');
   define('DB_NAME', 'memory_game');
   ```

3. **Instalar o banco** acessando no browser:
   ```
   http://localhost/memory_game/setup.php?secret=setup_memoryquest_2024
   ```
   Ou via CLI:
   ```bash
   php setup.php
   ```

4. **Apagar o setup.php** após a instalação!

5. Acessar `http://localhost/memory_game/`

---

## 👤 Credenciais Padrão

| Campo    | Valor     |
|----------|-----------|
| Username | `admin`   |
| Senha    | `memorysepass`|

> ⚠️ **Altere a senha do admin imediatamente após o primeiro login!**

---

## 🔧 Funções Disponíveis

### `functions_user.php`
| Função | Descrição |
|--------|-----------|
| `registerUser($username, $email, $password)` | Cadastra novo usuário |
| `loginUser($identifier, $password)` | Autentica e cria sessão |
| `logoutUser()` | Encerra sessão |
| `isLoggedIn()` | Verifica autenticação |
| `isAdmin()` | Verifica se é admin |
| `requireLogin($redirect)` | Protege páginas |
| `requireAdmin()` | Protege área admin |
| `getAllUsers($limit, $offset, $search)` | Lista usuários |
| `getUserById($id)` | Busca usuário por ID |
| `updateUser($id, $data)` | Atualiza usuário |
| `deleteUser($id)` | Apaga usuário |
| `toggleUserStatus($id)` | Ativa/desativa usuário |
| `countUsers($search)` | Total de usuários |

### `functions_game.php`
| Função | Descrição |
|--------|-----------|
| `getGameSettings()` | Retorna configurações |
| `updateGameSetting($key, $value)` | Atualiza configuração |
| `generateCards($difficulty)` | Gera cartas embaralhadas |
| `saveScore($userId, $diff, $moves, $time, $pairs, $total)` | Salva resultado |
| `getLeaderboard($difficulty, $limit)` | Ranking global |
| `getUserScores($userId, $limit)` | Histórico do usuário |
| `getGameStats()` | Estatísticas gerais (admin) |
| `deleteUserScores($userId)` | Apaga scores de um usuário |
| `resetAllScores()` | Reseta todos os scores |
| `formatTime($seconds)` | Formata mm:ss |

### `functions_log.php`
| Função | Descrição |
|--------|-----------|
| `logError($message, $context)` | Registra erros em arquivo |
| `logActivity($action, $details, $userId)` | Registra atividade no BD |
| `logAccess($type, $username, $success)` | Registra login/logout |
| `getActivityLogs($limit, $offset, $userId)` | Busca logs do BD |
| `getLogFiles()` | Lista arquivos de log |
| `readLogFile($filename, $lines)` | Lê arquivo de log |
| `cleanOldLogs($days)` | Remove logs antigos |

---

## 🎮 Dificuldades

| Modo   | Pares padrão | Configurável via Admin |
|--------|-------------|----------------------|
| Fácil  | 6 pares     | ✅ |
| Médio  | 10 pares    | ✅ |
| Difícil| 15 pares    | ✅ |

---

## 🛡️ Segurança

- Senhas com `password_hash()` (bcrypt, custo 12)
- Prepared statements em todas as queries
- Proteção CSRF via verificação de sessão
- Session regeneration no login
- Timeout de sessão configurável
- Sanitização de outputs com `htmlspecialchars()`

---

## 📊 Painel Admin

Acessível em `/admin/dashboard.php` por usuários com `role = 'admin'`.

**Funcionalidades:**
- Dashboard com estatísticas em tempo real
- Gestão completa de usuários (criar, editar, apagar, ativar/desativar)
- Configurar dificuldades e ativar/desativar o jogo
- Apagar scores individuais ou resetar tudo
- Visualizar logs de atividade e arquivos de log
- Limpeza automática de logs antigos
