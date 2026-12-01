<?php

namespace src\excel\repository;

use src\common\MySQL;
use src\excel\dto\ExcelCommentDto;
use src\excel\dto\ExcelBoardDto;

class ExcelRepository
{
    public function __construct()
    {
    }

    // 필요한 자료 가져오기
    /**
     * Summary of getBoards
     * @param string $startDate
     * @param string $endDate
     * @return ExcelBoardDto[]
     */
    public function getBoards(string $startDate, string $endDate): array
    {

        $query =
            "SELECT b.id, u.email, b.title, b.content, b.like_count, b.created_at, b.updated_at,
                co.title AS community_title, co.color_code, co.is_secret,
                (SELECT COUNT(*) FROM report r WHERE r.board_id = b.id) AS report_count
            FROM board b
            INNER JOIN users u ON b.user_id = u.id
            INNER JOIN community co ON b.community_id = co.id
            WHERE b.created_at BETWEEN ? AND ?
            ";


        $queryResult = MySQl::query($query, [$startDate, $endDate]);


        $val = [];
        foreach ($queryResult as $qr) {
            $val[] = ExcelBoardDto::from($qr);
        }

        return $val;
    }



    /**
     * @param array $boards
     * @return ExcelCommentDto[];
     */
    public function getComments(array $boards): array
    {
        // 방어로직
        if (empty($boards)) {
            error_log("board id가 비어있습니다.");
            return [];
        }
        // $boardIds가 여러개면 "?,?" 문자열 생성
        $placeholders = implode(',', array_fill(0, count($boards), '?'));

        $query =
            "SELECT c.board_id, u.email, c.parent_id, c.content, c.like_count, c.created_at, c.updated_at,
                co.title AS community_title, co.color_code, co.is_secret
            FROM comment c
            INNER JOIN users u ON c.user_id = u.id
            INNER JOIN board b ON c.board_id = b.id
            INNER JOIN community co ON b.community_id = co.id
            WHERE c.board_id IN ($placeholders)
            ORDER BY c.id ASC
        ";


        $queryResult = MySQl::query($query, $boards);


        $val = [];
        foreach ($queryResult as $qr) {
            $val[] = ExcelCommentDto::from($qr);
        }


        return $val;
    }
}
?>