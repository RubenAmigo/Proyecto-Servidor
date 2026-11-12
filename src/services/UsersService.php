<?php

namespace services;

use Exception;
use models\User;
use PDO;

require_once __DIR__ . '/../models/User.php';

class UsersService
{
    private $pdo;

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }

    public function findUserByUsername($username): ?User
    {
        $stmt = $this->pdo->prepare("SELECT * FROM usuarios WHERE username = :username AND is_deleted = false");
        $stmt->bindParam(':username', $username, PDO::PARAM_STR);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }

        $stmtRoles = $this->pdo->prepare("SELECT DISTINCT roles FROM user_roles WHERE user_id = :id");
        $stmtRoles->bindParam(':id', $row['id'], PDO::PARAM_INT);
        $stmtRoles->execute();
        $roles = $stmtRoles->fetchAll(PDO::FETCH_COLUMN);

        return new User(
            $row['id'], $row['username'], $row['password'], $row['nombre'], $row['apellidos'],
            $row['email'], $row['created_at'], $row['updated_at'], $row['is_deleted'], $roles
        );
    }

    /** Devuelve el User si las credenciales son correctas; si no, lanza una excepción */
    public function authenticate($username, $password): User
    {
        $user = $this->findUserByUsername($username);
        if ($user === null || !password_verify($password, $user->password)) {
            throw new Exception('Usuario o contraseña incorrectos');
        }
        return $user;
    }
}
