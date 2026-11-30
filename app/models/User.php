<?php

class User
{
    public function register(string $name, string $email, string $password, ?string $phone): bool
    {
        global $pdo;

        try {
            $stmt = $pdo->prepare(
                'INSERT INTO users (nama, email, password, no_hp) VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([
                $name,
                $email,
                password_hash($password, PASSWORD_BCRYPT),
                $phone,
            ]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000' && (int) ($e->errorInfo[1] ?? 0) === 1062) {
                return false;
            }
            throw $e;
        }

        return true;
    }

    public function authenticate(string $identifier, string $password): ?array
    {
        global $pdo;

        $stmt = $pdo->prepare(
            "SELECT id, 'admin' AS role, password FROM admin WHERE username = ?
             UNION ALL
             SELECT id, 'user' AS role, password FROM users WHERE email = ?"
        );
        $stmt->execute([$identifier, $identifier]);

        $authenticatedAccount = null;
        foreach ($stmt->fetchAll() as $account) {
            if (password_verify($password, $account['password'])) {
                if ($authenticatedAccount !== null) {
                    return null;
                }
                $authenticatedAccount = $account;
            }
        }

        if ($authenticatedAccount === null) {
            return null;
        }

        return [
            'id' => (int) $authenticatedAccount['id'],
            'role' => $authenticatedAccount['role'],
        ];
    }
}
