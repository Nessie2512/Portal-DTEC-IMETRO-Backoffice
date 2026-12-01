<?php
/**
 * Funções auxiliares: sessão, escape de saída (XSS), CSRF, mensagens flash,
 * formatação de datas, slugs e upload seguro de imagens.
 */
declare(strict_types=1);

/* ---------- Sessão ---------- */

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_name('PORTALDTECSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']),
        'httponly' => true,       // JavaScript não lê o cookie de sessão
        'samesite' => 'Lax',      // mitiga CSRF entre sites
    ]);
    session_start();
}

/* ---------- Escape de saída (XSS) ---------- */

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Escapa texto e converte quebras de linha em <br> (para texto longo vindo da BD). */
function nl2br_e(?string $value): string
{
    return nl2br(e($value), false);
}

/* ---------- Pedidos / redirecionamento ---------- */

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
}

/** Lê um campo de texto do POST, sem espaços nas pontas. */
function post_str(string $key): string
{
    $v = $_POST[$key] ?? '';
    return is_string($v) ? trim($v) : '';
}

function get_int(string $key): int
{
    $v = filter_input(INPUT_GET, $key, FILTER_VALIDATE_INT);
    return ($v === false || $v === null) ? 0 : (int) $v;
}

function str_len(string $s): int
{
    return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : strlen($s);
}

/* ---------- CSRF ---------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valid(): bool
{
    $sent = $_POST['csrf'] ?? '';
    return is_string($sent) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $sent);
}

/* ---------- Mensagens flash ---------- */

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function flash_render(): string
{
    if (empty($_SESSION['flash'])) {
        return '';
    }
    $html = '';
    foreach ($_SESSION['flash'] as $f) {
        $role = $f['type'] === 'erro' ? 'alert' : 'status';
        $html .= '<div class="alerta alerta--' . e($f['type']) . '" role="' . $role . '">' . e($f['message']) . '</div>';
    }
    unset($_SESSION['flash']);
    return $html;
}

/* ---------- Datas ---------- */

const MESES_PT = [1 => 'janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];

function format_date(?string $date): string
{
    if (!$date) {
        return '';
    }
    $t = strtotime($date);
    return $t ? date('j', $t) . ' de ' . MESES_PT[(int) date('n', $t)] . ' de ' . date('Y', $t) : '';
}

function format_datetime(?string $date): string
{
    $t = $date ? strtotime($date) : false;
    return $t ? format_date($date) . ', ' . date('H:i', $t) : '';
}

function format_time(?string $time): string
{
    return $time ? substr($time, 0, 5) : '';
}

/* ---------- Slug ---------- */

function slugify(string $text): string
{
    $map = ['á'=>'a','à'=>'a','â'=>'a','ã'=>'a','ä'=>'a','é'=>'e','è'=>'e','ê'=>'e','ë'=>'e','í'=>'i','ì'=>'i','î'=>'i','ï'=>'i',
            'ó'=>'o','ò'=>'o','ô'=>'o','õ'=>'o','ö'=>'o','ú'=>'u','ù'=>'u','û'=>'u','ü'=>'u','ç'=>'c','ñ'=>'n'];
    $text = strtr(mb_strtolower($text, 'UTF-8'), $map);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    return trim($text, '-') ?: 'curso';
}

/* ---------- Upload seguro de imagens ---------- */

/**
 * Processa o upload de uma imagem (JPEG, PNG ou WebP até 2 MB).
 * - Valida o tipo MIME real com finfo (não confia na extensão enviada).
 * - Confirma que é mesmo uma imagem com getimagesize().
 * - Gera um nome aleatório (evita sobrescrever e nomes maliciosos).
 *
 * @param string[] $errors  recebe mensagens de erro
 * @return string|null      nome do ficheiro a guardar na BD ($current se nada foi enviado)
 */
function save_uploaded_image(string $field, ?string $current, array &$errors): ?string
{
    if (empty($_FILES[$field]) || !is_array($_FILES[$field]) || ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return $current;
    }
    $file = $_FILES[$field];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Não foi possível enviar a imagem (código ' . (int) $file['error'] . '). Verifique o tamanho máximo de 2 MB.';
        return $current;
    }
    if ($file['size'] > UPLOAD_MAX_BYTES) {
        $errors[] = 'A imagem excede o tamanho máximo de 2 MB.';
        return $current;
    }
    if (!is_uploaded_file($file['tmp_name'])) {
        $errors[] = 'Ficheiro de upload inválido.';
        return $current;
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($allowed[$mime]) || @getimagesize($file['tmp_name']) === false) {
        $errors[] = 'Formato de imagem inválido. Use JPEG, PNG ou WebP.';
        return $current;
    }

    $name = bin2hex(random_bytes(12)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $name)) {
        $errors[] = 'Falha ao guardar a imagem no servidor.';
        return $current;
    }

    delete_image($current); // remove a imagem anterior (se existir)
    return $name;
}

function delete_image(?string $name): void
{
    if ($name) {
        $path = UPLOAD_DIR . basename($name); // basename evita path traversal
        if (is_file($path)) {
            @unlink($path);
        }
    }
}

function image_url(?string $name): string
{
    return $name ? UPLOAD_URL . rawurlencode(basename($name)) : '';
}

/* ---------- Validações reutilizáveis ---------- */

function valid_email(string $email): bool
{
    return strlen($email) <= 150 && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function valid_phone(string $phone): bool
{
    return (bool) preg_match('/^\+?[0-9 ()-]{7,20}$/', $phone);
}

function valid_date(string $date): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d !== false && $d->format('Y-m-d') === $date;
}

function valid_datetime_local(string $value): ?string
{
    $d = DateTime::createFromFormat('Y-m-d\TH:i', $value);
    return ($d !== false && $d->format('Y-m-d\TH:i') === $value) ? $d->format('Y-m-d H:i:s') : null;
}

/* ---------- Auxiliares do backoffice ---------- */

/** Aborta o pedido POST (e volta a $back) se o token CSRF for inválido. */
function require_csrf(string $back): void
{
    if (!csrf_valid()) {
        flash('erro', 'O pedido expirou ou é inválido. Tente novamente.');
        redirect($back);
    }
}

function selected(bool $cond): string
{
    return $cond ? ' selected' : '';
}

function checked(bool $cond): string
{
    return $cond ? ' checked' : '';
}

/** Lista de erros de validação (servidor) com role="alert". */
function errors_render(array $errors): string
{
    if (!$errors) {
        return '';
    }
    $html = '<div class="alerta alerta--erro" role="alert" tabindex="-1" id="resumo-erros"><p>Corrija os seguintes pontos:</p><ul>';
    foreach ($errors as $err) {
        $html .= '<li>' . e($err) . '</li>';
    }
    return $html . '</ul></div>';
}
