<?php

namespace App\Models;

class User
{
    private int $id;
    private string $username;
    private string $password;
    private string $role;
    private string $fullName;

    public function __construct(int $id = 0, string $username = '', string $password = '',
                                string $role = 'Penghuni', string $fullName = '')
    {
        $this->setId($id);
        $this->setUsername($username);
        $this->setPassword($password);
        $this->setRole($role);
        $this->setFullName($fullName);
    }

    public function getId(): int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }

    public function getUsername(): string { return $this->username; }
    public function setUsername(string $username): void
    {
        if (trim($username) === '') {
            throw new \InvalidArgumentException('Username tidak boleh kosong.');
        }
        $this->username = trim($username);
    }

    public function getPassword(): string { return $this->password; }
    public function setPassword(string $password): void { $this->password = $password; }

    public function getRole(): string { return $this->role; }
    public function setRole(string $role): void
    {
        if (!in_array($role, ['Admin', 'Penghuni'], true)) {
            throw new \InvalidArgumentException('Role pengguna tidak valid.');
        }
        $this->role = $role;
    }

    public function getFullName(): string { return $this->fullName; }
    public function setFullName(string $fullName): void
    {
        $this->fullName = trim($fullName);
    }
}
