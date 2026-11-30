<?php

namespace src\notification\repository;

use src\common\MySQL;

class NotificationRepository
{
    public function getAll(): array
    {
        return MySQL::query(
            'SELECT id, title, content, created_at FROM notification ORDER BY id DESC'
        );
    }

    public function getOneById(int $id): ?array
    {
        $rows = MySQL::query(
            'SELECT id, title, content, created_at FROM notification WHERE id = ?',
            [$id]
        );

        return $rows[0] ?? null;
    }

    public function create(string $title, string $content): int
    {
        return (int) MySQL::query(
            'INSERT INTO notification (title, content) VALUES (?, ?)',
            [$title, $content]
        );
    }

    public function delete(int $id): void
    {
        MySQL::query('DELETE FROM notification WHERE id = ?', [$id]);
    }
}
