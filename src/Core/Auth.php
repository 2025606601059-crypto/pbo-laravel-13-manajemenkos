<?php

namespace App\Core;

use App\Models\User;

class Auth
{
    private Database $database;
    private ?User $currentUser = null;

    public function __construct(Database $database)
    {
        $this->database = $database;
        if (isset($_SESSION['user_id'])) {
            $this->currentUser = $this->findUserById((int) $_SESSION['user_id']);
        }
    }

    public function login(string $username, string $password): bool
    {
        $row = $this->database->fetchOne(
            'SELECT * FROM users WHERE username = :username LIMIT 1',
            ['username' => $username]
        );

        if (!$row || !password_verify($password, $row['password'])) {
            return false;
        }

        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $row['id'];
        $_SESSION['role'] = $row['role'];
        $this->currentUser = new User(
            (int) $row['id'],
            $row['username'],
            $row['password'],
            $row['role'],
            $row['full_name']
        );
        return true;
    }

    public function logout(): void
    {
        session_unset();
        session_destroy();
        $this->currentUser = null;
    }

    public function isLoggedIn(): bool
    {
        return $this->currentUser !== null;
    }

    public function requireLogin(): void
    {
        if (!$this->isLoggedIn()) {
            header('Location: login.php');
            exit;
        }
    }

    public function isAdmin(): bool
    {
        return $this->currentUser !== null && $this->currentUser->getRole() === 'Admin';
    }

    public function requireAdmin(): void
    {
        if (!$this->isAdmin()) {
            http_response_code(403);
            exit('Akses ditolak.');
        }
    }

    public function getCurrentUser(): ?User
    {
        return $this->currentUser;
    }

    private function findUserById(int $id): ?User
    {
        $row = $this->database->fetchOne(
            'SELECT * FROM users WHERE id = :id LIMIT 1',
            ['id' => $id]
        );
        if (!$row) {
            return null;
        }

        return new User(
            (int) $row['id'],
            $row['username'],
            $row['password'],
            $row['role'],
            $row['full_name']
        );
    }
}
