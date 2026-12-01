<?php

namespace src\board\repository;

use src\common\MySQL;

class BoardImageRepository
{
    public function findByBoardId(int $boardId): array
    {
        return MySQL::query(
            "SELECT path, sort_order
            FROM board_images
            WHERE board_id = ?
            ORDER BY sort_order ASC",
            [$boardId]
        );
    }

    public function findByBoardIds(array $boardIds): array
    {
        if ($boardIds === []) {
            return [];
        }

        $placeholders = implode(', ', array_fill(0, count($boardIds), '?'));
        $rows = MySQL::query(
            "SELECT board_id, path
            FROM board_images
            WHERE board_id IN ({$placeholders}) AND path IS NOT NULL AND path <> ''
            ORDER BY board_id, sort_order, id",
            $boardIds
        );

        $imagesByBoard = [];
        foreach ($rows as $row) {
            $imagesByBoard[$row['board_id']][] = $row['path'];
        }

        return $imagesByBoard;
    }

    public function saveAll(int $boardId, array $paths): array
    {
        $results = [];
        foreach ($paths as $index => $path) {
            $results[] = MySQL::query(
                "INSERT INTO board_images (board_id, path, sort_order)
                VALUES (?, ?, ?)",
                [$boardId, $path, $index]
            );
        }

        return $results;
    }

    public function deleteByBoardId(int $boardId): mixed
    {
        return MySQL::query(
            "DELETE FROM board_images WHERE board_id = ?",
            [$boardId]
        );
    }
}