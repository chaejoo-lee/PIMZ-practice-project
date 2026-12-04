<?php

namespace src\alert\repository;

use src\common\MySQL;

class AlertRepository
{
    private const SELECT_ALERT = <<<'SQL'
        SELECT a.id, a.type, a.target_id, a.actor_id, u.email AS actor_email,
               a.is_read, a.created_at,
               CASE WHEN b.is_delete = 0 THEN b.id END AS board_id,
               CASE WHEN b.is_delete = 0 THEN b.community_id END AS community_id,
               CASE WHEN a.type IN ('board.comment', 'comment.reply')
                     AND c.status = 1 AND b.is_delete = 0 AND cm.is_secret = 0
                    THEN c.content END AS comment_preview
        FROM alert a
        INNER JOIN users u ON u.id = a.actor_id
        LEFT JOIN comment c ON c.id = a.target_id
            AND a.type IN ('board.comment', 'comment.reply', 'comment.like')
        LEFT JOIN board b ON b.id = CASE WHEN a.type = 'board.like' THEN a.target_id ELSE c.board_id END
        LEFT JOIN community cm ON cm.id = b.community_id
    SQL;

    public function create(string $type, int $targetId, int $actorId, int $recipientId): array
    {
        $id = MySQL::query(
            'INSERT INTO alert (type, target_id, actor_id, recipient_id, is_read) VALUES (?, ?, ?, ?, 0)',
            [$type, $targetId, $actorId, $recipientId],
        );

        return MySQL::query(self::SELECT_ALERT . ' WHERE a.id = ?', [$id])[0];
    }

    public function latestUnreadId(int $recipientId): ?int
    {
        $latest = MySQL::query(
            'SELECT id FROM alert WHERE recipient_id = ? AND COALESCE(is_read, 0) = 0 ORDER BY id DESC LIMIT 1',
            [$recipientId],
        )[0] ?? null;
        return $latest === null ? null : (int) $latest['id'];
    }

    public function findPage(int $recipientId, int $limit, ?int $cursor): array
    {
        $query = self::SELECT_ALERT . ' WHERE a.recipient_id = ?';
        $params = [$recipientId];
        if ($cursor !== null) {
            $query .= ' AND a.id < ?';
            $params[] = $cursor;
        }
        $query .= ' ORDER BY a.id DESC LIMIT ?';
        $params[] = $limit + 1;
        $rows = MySQL::query($query, $params);

        $nextCursor = null;
        if (count($rows) > $limit) {
            array_pop($rows);
            $nextCursor = (string) $rows[array_key_last($rows)]['id'];
        }

        return ['alerts' => $rows, 'nextCursor' => $nextCursor];
    }

    public function findUnread(int $recipientId): array
    {
        return MySQL::query(
            self::SELECT_ALERT . ' WHERE a.recipient_id = ? AND COALESCE(a.is_read, 0) = 0 ORDER BY a.id DESC',
            [$recipientId],
        );
    }

    /** @return array{throughId: ?int, unreadIds: list<int>} */
    public function markAllRead(int $recipientId): array
    {
        $latest = $this->findLatest($recipientId);
        if ($latest === null) {
            return ['throughId' => null, 'unreadIds' => []];
        }

        $throughId = (int) $latest['id'];
        $condition = ' WHERE recipient_id = ? AND id <= ? AND COALESCE(is_read, 0) = 0';
        $params = [$recipientId, $throughId];
        $unread = MySQL::query('SELECT id FROM alert' . $condition, $params);
        if ($unread !== []) {
            MySQL::execute('UPDATE alert SET is_read = 1' . $condition, $params);
        }
        return [
            'throughId' => $throughId,
            'unreadIds' => array_map('intval', array_column($unread, 'id')),
        ];
    }

    private function findLatest(int $recipientId): ?array
    {
        return MySQL::query(
            'SELECT id, is_read FROM alert WHERE recipient_id = ? ORDER BY id DESC LIMIT 1',
            [$recipientId],
        )[0] ?? null;
    }

    public function markRead(int $recipientId, int $alertId): bool
    {
        $updated = MySQL::execute(
            'UPDATE alert SET is_read = 1 WHERE id = ? AND recipient_id = ? AND COALESCE(is_read, 0) = 0',
            [$alertId, $recipientId],
        );
        if ($updated > 0) {
            return true;
        }

        return MySQL::query(
            'SELECT id FROM alert WHERE id = ? AND recipient_id = ?',
            [$alertId, $recipientId],
        ) !== [];
    }

    public function findBoardOwner(int $boardId): ?int
    {
        $board = MySQL::query('SELECT user_id FROM board WHERE id = ?', [$boardId])[0] ?? null;
        return $board === null ? null : (int) $board['user_id'];
    }

    public function findCommentOwner(int $commentId, ?int $boardId = null): ?int
    {
        $sql = 'SELECT user_id FROM comment WHERE id = ?';
        $params = [$commentId];
        if ($boardId !== null) {
            $sql .= ' AND board_id = ?';
            $params[] = $boardId;
        }
        $comment = MySQL::query($sql, $params)[0] ?? null;
        return $comment === null ? null : (int) $comment['user_id'];
    }
}
