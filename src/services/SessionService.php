<?php

namespace services;

use models\User;

class SessionService
{
    private static ?SessionService $instance = null;
    private int $expireAfterSeconds = 3600; // 1 hora de inactividad

    private function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if ($this->isLoggedIn()) {
            if (time() - ($_SESSION['lastActivity'] ?? time()) > $this->expireAfterSeconds) {
                $this->clearLogin();
                $this->setFlash('warning', 'Tu sesión ha caducado por inactividad');
            } else {
                $_SESSION['lastActivity'] = time();
            }
        }
    }

    public static function getInstance(): SessionService
    {
        if (self::$instance === null) {
            self::$instance = new SessionService();
        }
        return self::$instance;
    }

    private function clearLogin(): void
    {
        unset($_SESSION['loggedIn'], $_SESSION['username'], $_SESSION['roles'], $_SESSION['ultimo_login'], $_SESSION['lastActivity']);
    }

    public function login(User $user): void
    {
        session_regenerate_id(true);
        $_SESSION['loggedIn'] = true;
        $_SESSION['username'] = $user->username;
        $_SESSION['roles'] = array_map('strtoupper', $user->roles);
        $_SESSION['lastActivity'] = time();
        // Último login anterior (cookie) para mostrarlo en el listado
        $_SESSION['ultimo_login'] = $_COOKIE['ultimo_login'] ?? date('Y-m-d H:i:s');
        setcookie('ultimo_login', date('Y-m-d H:i:s'), time() + 60 * 60 * 24 * 365, '/');
    }

    public function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }

    public function isLoggedIn(): bool
    {
        return !empty($_SESSION['loggedIn']);
    }

    public function isAdmin(): bool
    {
        return $this->isLoggedIn() && in_array('ADMIN', $_SESSION['roles'] ?? [], true);
    }

    public function getUsername(): string
    {
        return $this->isLoggedIn() ? $_SESSION['username'] : 'Invitado';
    }

    public function countVisit(): void
    {
        $_SESSION['visitas'] = ($_SESSION['visitas'] ?? 0) + 1;
    }

    public function getVisitas(): int
    {
        return $_SESSION['visitas'] ?? 0;
    }

    public function getUltimoLogin(): ?string
    {
        return $_SESSION['ultimo_login'] ?? null;
    }

    /** Mensajes de éxito/error que se muestran una sola vez (tras una redirección) */
    public function setFlash(string $type, string $message): void
    {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }

    public function popFlash(): ?array
    {
        $f = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $f;
    }
}
