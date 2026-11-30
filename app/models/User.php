<?php

class User
{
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
