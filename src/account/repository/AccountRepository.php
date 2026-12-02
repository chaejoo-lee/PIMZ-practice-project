<?php

namespace src\account\repository;

use src\common\MySQL;

final class AccountRepository
{
    public function findMyBoards(string $userId, ?string $cursor, int $limit, string $search = ''): array
    {
        $sql = 'SELECT 
                    b.id, 
                    b.title, 
                    b.community_id AS communityId,
                    c.title AS communityTitle, 
                    c.color_code AS colorCode,
                    b.created_at AS createdAt,
                    b.updated_at AS updatedAt
                FROM board b
                INNER JOIN community c ON c.id = b.community_id
                WHERE b.user_id = ?';

        $params = [$userId];

        if ($search !== '') {
            $sql .= ' AND (b.title LIKE ? OR b.content LIKE ?)';
            $keyword = '%' . $search . '%';
            array_push($params, $keyword, $keyword);
        }

        if ($cursor !== null) {
            $sql .= ' AND b.id < ?';
            $params[] = $cursor;
        }

        $sql .= ' ORDER BY b.id DESC LIMIT ?';
        $params[] = $limit;

        return MySQL::query($sql, $params);
    }


    public function findPasswordHash(string $userId): ?string
    {
        $rows = MySQL::query('SELECT password FROM users WHERE id = ?', [$userId]);
        return $rows[0]['password'] ?? null;
    }

    public function updatePasswordHash(string $userId, string $existingHash, string $newHash): bool
    {
        return MySQL::execute(
            'UPDATE users
             SET password = ?, updated_at = CURRENT_TIMESTAMP
             WHERE id = ? AND CAST(password AS BINARY) = CAST(? AS BINARY)',
            [$newHash, $userId, $existingHash],
        ) === 1;
    }
}
