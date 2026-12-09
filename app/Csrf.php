<?php

declare(strict_types=1);

final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['csrf']) || !is_string($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf'];
    }

    public static function check(bool $json = false): void
    {
        $sent = (string) ($_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        $real = (string) ($_SESSION['csrf'] ?? '');
        if ($real === '' || $sent === '' || !hash_equals($real, $sent)) {
            if ($json) {
                json_out(['error' => 'csrf'], 419);
            }
            http_response_code(419);
            layout(t('error_csrf_title'), '', '<div class="login"><p class="flash err">' . e(t('error_csrf')) . '</p><p><a class="btn primary" href="' . href('index.php') . '">' . e(t('back_home')) . '</a></p></div>');
            exit;
        }
    }
}
