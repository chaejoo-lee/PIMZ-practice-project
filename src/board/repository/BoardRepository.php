<?php

namespace src\board\repository;

use InvalidArgumentException;
use src\auth\dto\UserInfoDto;
use src\board\dto\BoardDetailDto;
use src\board\dto\BoardDto;
use src\common\MySQL;

class BoardRepository
{
    public function __construct(
        private readonly BoardImageRepository $boardImageRepository = new BoardImageRepository(),
        private readonly CommunityRepository $communityRepository = new CommunityRepository(),
    ) {
    }

    public function countNotices(int $communityId, ?string $communityPassword, ?UserInfoDto $userInfoDto): int
    {
        $condition = 'c.is_secret = 0';
        $params = ['NOTI'];
        if ($communityId > 0) {
            $this->communityRepository->verifyPassword($communityId, $communityPassword, $userInfoDto);
            $condition = 'c.id = ?';
            $params[] = $communityId;
        }

        $rows = MySQL::query(
            "SELECT COUNT(*) AS total
             FROM board b
             INNER JOIN community c ON c.id = b.community_id
             WHERE b.is_delete = 0 AND b.type = ? AND {$condition}",
            $params,
        );
        return (int) $rows[0]['total'];
    }

    /**
     * 게시글 한 페이지와 다음 커서를 반환한다.
     *
     * @return array{boards: list<BoardDto>, nextCursor: ?string}
     */
    public function findPage(
        int $communityId = 0,
        ?string $communityPassword = null,
        ?UserInfoDto $userInfoDto = null,
        string $search = '',
        mixed $cursor = '',
        int $limit = 5,
        mixed $sort = 'latest',
        string $type = 'POST',
    ): array {
        if ($communityId > 0) {
            $community = $this->communityRepository->findByIdOrFail($communityId);
            $this->communityRepository->assertCanRead($community, $communityPassword, $userInfoDto);
        }

        // 한 건 더 조회해서 다음 페이지가 있는지 확인
        $limit = max(1, $limit);
        $queryLimit = $limit + 1;
        $rows = match ($sort) {
            'popular' => $this->findByLikes($communityId, $search, $cursor, $queryLimit, $type),
            'comments' => $this->findByComments($communityId, $search, $cursor, $queryLimit, $type),
            default => $this->findLatest($communityId, $search, $cursor, $queryLimit, $type),
        };

        $nextCursor = null;
        if (count($rows) > $limit) {
            array_pop($rows);
            $lastRow = $rows[array_key_last($rows)];
            $nextCursor = match ($sort) {
                'popular' => $lastRow['id'] . ':' . $lastRow['like_count'],
                'comments' => $lastRow['id'] . ':' . $lastRow['comment_count'],
                default => (string) $lastRow['id'],
            };
        }

        $publicRows = array_filter($rows, static fn(array $row): bool => !$row['is_secret']);
        $imagesByBoard = $this->boardImageRepository->findByBoardIds(array_column($publicRows, 'id'));

        $boards = [];
        foreach ($rows as $row) {
            $id = $row['id'];
            $boards[] = BoardDto::from($row, $imagesByBoard[$id] ?? []);
        }

        return [
            'boards' => $boards,
            'nextCursor' => $nextCursor,
        ];
    }

    /**
     * 게시글 단건 상세 조회
     */
    public function findOneById(
        int $id,
        ?string $communityPassword = null,
        ?UserInfoDto $userInfoDto = null
    ): BoardDetailDto {
        $rows = MySQL::query(
            "SELECT
                b.id,
                b.user_id,
                u.email,
                u.role,
                b.title,
                b.content,
                b.like_count,
                b.comment_count,
                c.id AS community_id,
                c.title AS type,
                c.color_code,
                c.is_secret,
                c.password AS community_password,
                b.created_at,
                b.updated_at,
                CASE WHEN l.id IS NOT NULL THEN 1 ELSE 0 END AS is_liked
            FROM board b
            INNER JOIN users u ON b.user_id = u.id
            INNER JOIN community c ON b.community_id = c.id
            LEFT JOIN likes l
                ON l.target_type = 'board'
               AND l.target_id = b.id
               AND l.user_id = ?
            WHERE b.id = ?",
            [$userInfoDto->id ?? 0, $id]
        );

        $boardRow = $rows[0] ?? null;
        if ($boardRow === null) {
            throw new InvalidArgumentException('게시글이 존재하지 않습니다.', 404);
        }

        $this->communityRepository->assertCanRead($boardRow, $communityPassword, $userInfoDto);
        unset($boardRow['community_password']);

        $images = $this->boardImageRepository->findByBoardId($id);

        return BoardDetailDto::from($boardRow, $images);
    }

    /**
     * 게시글 생성 후 생성된 ID 반환
     */
    public function save(int $userId, string $title, string $content, int $communityId, string $notice): int
    {
        return MySQL::query(
            "INSERT INTO board (user_id, title, content, community_id, type)
            VALUES (?, ?, ?, ?, ?)",
            [$userId, $title, $content, $communityId, $notice]
        );
    }

    /**
     * 게시글 수정
     */
    public function update(int $boardId, string $title, string $content): bool
    {
        return MySQL::query(
            "UPDATE board
            SET title = ?, content = ?
            WHERE id = ?",
            [$title, $content, $boardId]
        );
    }

    /**
     * 게시글 및 연관 데이터(좋아요, 신고) 삭제
     */
    public function delete(int $userId, int $boardId): bool
    {
        $row = MySQL::query(
            "SELECT id
            FROM board
            WHERE id = ? AND user_id = ?
            FOR UPDATE",
            [$boardId, $userId]
        );

        if (empty($row)) {
            return false;
        }

        // MySQL::query(
        //     "DELETE FROM likes
        //     WHERE (target_type = 'board' AND target_id = ?)
        //        OR (target_type = 'comment' AND target_id IN (
        //            SELECT id FROM comment WHERE board_id = ?
        //        ))",
        //     [$boardId, $boardId]
        // );

        // MySQL::query("DELETE FROM report WHERE board_id = ?", [$boardId]);

        return MySQL::query(
            "UPDATE board 
            SET board.is_delete = 1 
            WHERE id = ? AND user_id = ?",
            [$boardId, $userId]
        ) > 0;
    }

    private function findLatest(
        int $communityId,
        string $search,
        mixed $cursor,
        int $limit,
        string $type,
    ): array {
        $cursorParams = ($cursor === '' || $cursor === '0') ? [] : [$cursor];

        return $this->fetchPageRows(
            $communityId,
            $search,
            'b.id DESC',
            'b.id < ?',
            $cursorParams,
            $limit,
            $type,
        );

    }

    private function findByLikes(int $communityId, string $search, mixed $cursor, int $limit, string $type): array
    {
        return $this->fetchPageRows(
            $communityId,
            $search,
            'b.like_count DESC, b.id DESC',
            '(b.like_count, b.id) < (?, ?)',
            $this->countCursorParams($cursor),
            $limit,
            $type,
        );
    }

    private function findByComments(int $communityId, string $search, mixed $cursor, int $limit, string $type): array
    {
        return $this->fetchPageRows(
            $communityId,
            $search,
            'b.comment_count DESC, b.id DESC',
            '(b.comment_count, b.id) < (?, ?)',
            $this->countCursorParams($cursor),
            $limit,
            $type,
        );
    }

    private function countCursorParams(mixed $cursor): array
    {
        if ($cursor === '' || $cursor === '0') {
            return [];
        }
        [$id, $count] = is_string($cursor) ? sscanf($cursor, '%d:%d') : [null, null];
        if ($id <= 0 || $count === null || $cursor !== "$id:$count") {
            throw new InvalidArgumentException('올바른 게시글 커서를 입력해주세요.', 400);
        }

        return [$count, $id];
    }


    private function fetchPageRows(
        int $communityId,
        string $search,
        string $orderBy,
        string $cursorCondition,
        array $cursorParams,
        int $limit,
        string $type,
    ): array {
        $conditions = ['b.is_delete = 0', 'b.type = ?'];
        $params = [$type];
        if ($communityId > 0) {
            $conditions[] = 'c.id = ?';
            $params[] = $communityId;
        } else {
            $conditions[] = 'c.is_secret = 0';
        }

        $search = trim($search);
        if ($search !== '') {
            $conditions[] = '(b.title LIKE ? OR b.content LIKE ?)';
            $keyword = '%' . $search . '%';
            array_push($params, $keyword, $keyword);
        }

        if ($cursorParams !== []) {
            $conditions[] = $cursorCondition;
            array_push($params, ...$cursorParams);
        }

        $whereSql = implode(' AND ', $conditions);
        return MySQL::query(
            "SELECT
                b.id,
                b.user_id,
                u.email,
                u.role,
                b.title,
                b.content,
                b.like_count,
                b.comment_count,
                b.type,
                b.is_delete,
                c.title AS community_type,
                c.color_code,
                c.is_secret,
                b.created_at,
                b.updated_at
            FROM board b
            INNER JOIN users u ON b.user_id = u.id
            INNER JOIN community c ON b.community_id = c.id
            WHERE {$whereSql}
            ORDER BY {$orderBy}
            LIMIT ?",
            [...$params, $limit]
        );
    }

}
