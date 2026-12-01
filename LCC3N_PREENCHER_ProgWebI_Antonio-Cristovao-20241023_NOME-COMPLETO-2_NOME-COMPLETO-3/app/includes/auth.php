<?php
/**
 * Autenticação do backoffice: password_verify, session_regenerate_id,
 * expiração por inatividade e limitação simples de tentativas falhadas.
 */
declare(strict_types=1);

const LOGIN_MAX_FAILS = 5;
const LOGIN_LOCK_SECONDS = 60;

function admin_logged_in(): bool
{
    return !empty($_SESSION['admin_id'])
        && (($_SESSION['last_activity'] ?? 0) + ADMIN_IDLE_SECONDS) >= time();
}

/** Garante sessão de administrador ativa; caso contrário envia para o login. */
function require_admin(): void
{
    if (!admin_logged_in()) {
        admin_clear_session();
        redirect('/admin/login.php?sessao=expirada');
    }
    $_SESSION['last_activity'] = time();
}

function admin_clear_session(): void
{
    unset($_SESSION['admin_id'], $_SESSION['admin_nome'], $_SESSION['last_activity']);
}

function login_locked_seconds(): int
{
    $until = (int) ($_SESSION['login_lock_until'] ?? 0);
    return max(0, $until - time());
}

/** Tenta autenticar. Devolve true em caso de sucesso. */
function admin_attempt_login(string $email, string $password): bool
{
    if (login_locked_seconds() > 0) {
        return false;
    }

    $stmt = db()->prepare('SELECT id, nome, password_hash FROM admins WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => $email]);
    $admin = $stmt->fetch();

    // Hash fictício para que o tempo de resposta seja semelhante quando o e-mail não existe
    $hash = $admin['password_hash'] ?? '$2y$10$dRFb94Tcl0qvLQ/aojp6ruONfUymBUJJpPj3Odyt6IaVCfXhhTH52';
    $ok = password_verify($password, $hash) && $admin;

    if (!$ok) {
        $_SESSION['login_fails'] = (int) ($_SESSION['login_fails'] ?? 0) + 1;
        if ($_SESSION['login_fails'] >= LOGIN_MAX_FAILS) {
            $_SESSION['login_lock_until'] = time() + LOGIN_LOCK_SECONDS;
            $_SESSION['login_fails'] = 0;
        }
        return false;
    }

    session_regenerate_id(true);     // evita fixação de sessão
    unset($_SESSION['login_fails'], $_SESSION['login_lock_until']);
    $_SESSION['admin_id'] = (int) $admin['id'];
    $_SESSION['admin_nome'] = $admin['nome'];
    $_SESSION['last_activity'] = time();
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return true;
}

function admin_logout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'] ?? '', (bool) $p['secure'], (bool) $p['httponly']);
    }
    session_destroy();
}
