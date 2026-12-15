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

    public function changePassword(string $currentPassword, string $newPassword): void
    {
        if ($this->currentUser === null) {
            throw new \RuntimeException('Anda harus login untuk mengubah password.');
        }
        if (strlen($newPassword) < 8) {
            throw new \InvalidArgumentException('Password baru minimal 8 karakter.');
        }

        $row = $this->database->fetchOne(
            'SELECT password FROM users WHERE id = :id LIMIT 1',
            ['id' => $this->currentUser->getId()]
        );
        if (!$row) {
            throw new \RuntimeException('Akun tidak ditemukan.');
        }
        if (!password_verify($currentPassword, $row['password'])) {
            throw new \InvalidArgumentException('Password saat ini tidak sesuai.');
        }

        $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
        if ($passwordHash === false) {
            throw new \RuntimeException('Password baru tidak dapat diproses.');
        }

        $updated = $this->database->execute(
            'UPDATE users SET password = :password WHERE id = :id',
            ['password' => $passwordHash, 'id' => $this->currentUser->getId()]
        );
        if ($updated !== 1) {
            throw new \RuntimeException('Password tidak berhasil diperbarui.');
        }

        $this->currentUser->setPassword($passwordHash);
        session_regenerate_id(true);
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
