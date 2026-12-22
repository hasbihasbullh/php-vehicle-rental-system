<?php

date_default_timezone_set('Asia/Jakarta');

const MAX_RENTAL_DAYS = 30;

function e($value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

function formatRupiah($amount): string
{
    return 'Rp ' . number_format(
        (float) $amount,
        0,
        ',',
        '.'
    );
}

function rupiah($amount): string
{
    return formatRupiah($amount);
}

function formatDate(?string $date, string $format = 'd M Y'): string
{
    if (!$date) {
        return '-';
    }
    $ts = strtotime($date);
    if (!$ts) {
        return e($date);
    }

    $formatted = date($format, $ts);

    if (currentLang() === 'id') {
        $enShort = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        $idShort = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $enLong = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
        $idLong = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

        if (str_contains($format, 'F')) {
            $formatted = str_replace($enLong, $idLong, $formatted);
        } elseif (str_contains($format, 'M')) {
            $formatted = str_replace($enShort, $idShort, $formatted);
        }
    }

    return $formatted;
}

function formatDateLong(?string $date): string
{
    return formatDate($date, 'd F Y');
}

function input(string $name, string $default = ''): string
{
    $value = $_POST[$name] ?? $default;
    return is_string($value) ? trim($value) : $default;
}

function redirect(string $url): void
{
    if (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Location: ' . $url);
    exit;
}

// --- Multi-language (i18n) helpers (Default: Indonesian 'id') ---

function initLanguage(): string
{
    $supported = ['id', 'en'];

    if (isset($_GET['lang']) && in_array($_GET['lang'], $supported, true)) {
        $lang = $_GET['lang'];
        $_SESSION['lang'] = $lang;
        if (!headers_sent()) {
            setcookie('app_lang', $lang, time() + (86400 * 30), '/');
        }

        if (PHP_SAPI !== 'cli' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
            $query = $_GET;
            unset($query['lang']);
            $script = basename($_SERVER['PHP_SELF'] ?? 'index.php');
            $target = $script . (!empty($query) ? '?' . http_build_query($query) : '');
            redirect($target);
        }

        return $lang;
    }

    if (isset($_SESSION['lang']) && in_array($_SESSION['lang'], $supported, true)) {
        return $_SESSION['lang'];
    }

    if (isset($_COOKIE['app_lang']) && in_array($_COOKIE['app_lang'], $supported, true)) {
        $_SESSION['lang'] = $_COOKIE['app_lang'];
        return $_COOKIE['app_lang'];
    }

    $_SESSION['lang'] = 'id';
    return 'id';
}

function currentLang(): string
{
    $lang = $_SESSION['lang'] ?? 'id';
    return in_array($lang, ['id', 'en'], true) ? $lang : 'id';
}

function __(string $key, array $replace = []): string
{
    static $cache = [];
    $lang = currentLang();

    if (!isset($cache[$lang])) {
        $path = dirname(__DIR__) . '/lang/' . $lang . '.php';
        $cache[$lang] = file_exists($path) ? require $path : [];
    }

    $text = $cache[$lang][$key] ?? null;

    if ($text === null && $lang !== 'id') {
        if (!isset($cache['id'])) {
            $idPath = dirname(__DIR__) . '/lang/id.php';
            $cache['id'] = file_exists($idPath) ? require $idPath : [];
        }
        $text = $cache['id'][$key] ?? $key;
    }

    if ($text === null) {
        $text = $key;
    }

    foreach ($replace as $k => $v) {
        $text = str_replace(':' . $k, (string) $v, $text);
    }

    return $text;
}

function langSwitchUrl(string $lang): string
{
    $query = $_GET;
    $query['lang'] = $lang;
    $script = basename($_SERVER['PHP_SELF'] ?? 'index.php');
    return $script . '?' . http_build_query($query);
}

function tStatus(string $status): string
{
    return __('status.' . strtolower($status));
}

function tVehicleType(string $type): string
{
    return __('vehicle.type.' . strtolower($type));
}

function tLicense(string $license): string
{
    return __('license.' . strtolower($license));
}

// --- CSRF & Flash helpers ---

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

function verifyCsrf(): bool
{
    $token = $_POST['csrf_token'] ?? '';
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    return $token !== '' && $sessionToken !== '' && hash_equals($sessionToken, $token);
}

function requireCsrf(string $redirectUrl): void
{
    if (!verifyCsrf()) {
        setFlash('error', __('msg.csrf_invalid'));
        redirect($redirectUrl);
    }
}

function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message,
    ];
}

function getFlash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function statusBadgeClass(string $status): string
{
    return match (strtolower($status)) {
        'available', 'completed', 'active' => 'ui-badge ui-badge-success',
        'rented', 'ongoing', 'maintenance' => 'ui-badge ui-badge-warning',
        'overdue', 'cancelled', 'inactive' => 'ui-badge ui-badge-danger',
        default => 'ui-badge ui-badge-neutral',
    };
}

function vehicleTypeBadgeClass(string $type): string
{
    return match (strtolower($type)) {
        'car' => 'ui-badge ui-badge-info',
        'motorcycle' => 'ui-badge ui-badge-neutral',
        'bus' => 'ui-badge ui-badge-warning',
        default => 'ui-badge ui-badge-neutral',
    };
}
