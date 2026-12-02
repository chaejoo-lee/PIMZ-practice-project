<?php

namespace src\account\controller;

use InvalidArgumentException;
use RuntimeException;
use src\account\repository\AccountRepository;
use src\auth\dto\UserInfoDto;
use src\common\JsonResponse;

final class AccountController
{

    public function __construct(
        private readonly AccountRepository $accounts = new AccountRepository(),
    ) {
    }

    public function getMyBoard(UserInfoDto $user): void
    {
        $cursor = $_GET['cursor'] ?? null;
        if ($cursor !== null && (!is_string($cursor) || !preg_match('/^[1-9][0-9]{0,19}$/D', $cursor))) {
            throw new InvalidArgumentException('잘못된 게시글 목록 커서입니다.', 400);
        }

        $search = $_GET['search'] ?? '';
        $limit = max(1, min((int) ($_GET['limit'] ?? 5), 10));

        $boards = $this->accounts->findMyBoards($user->id, $cursor, $limit + 1, $search);
        $nextCursor = null;
        if (count($boards) > $limit) {
            array_pop($boards);
            $nextCursor = (string) $boards[array_key_last($boards)]['id'];
        }

        JsonResponse::send(
            status: 200,
            message: '내가 쓴 글을 조회했습니다.',
            body: [
                'boards' => $boards,
                'nextCursor' => $nextCursor,
            ]
        );
    }

    public function getBookmark(UserInfoDto $user): void
    {
        $cursor = $_GET['cursor'] ?? null;
        if ($cursor !== null && (!is_string($cursor) || !preg_match('/^[1-9][0-9]{0,19}$/D', $cursor))) {
            throw new InvalidArgumentException('잘못된 게시글 목록 커서입니다.', 400);
        }

        $search = $_GET['search'] ?? '';
        $limit = max(1, min((int) ($_GET['limit'] ?? 5), 10));




    }

    public function patchPassword(UserInfoDto $user): void
    {
        $input = $_POST ?: json_decode(file_get_contents('php://input'), true);
        $existingPassword = $input['existingPassword'] ?? null;
        $newPassword = $input['newPassword'] ?? null;

        if ($existingPassword === $newPassword) {
            throw new InvalidArgumentException('변경하려는 비밀번호와 현재 비밀번호가 동일합니다.', 400);
        }

        if (empty($existingPassword) || empty($existingPassword)) {
            throw new InvalidArgumentException('현재 비밀번호와 새 비밀번호를 입력해 주세요.', 400);
        }

        $existingHash = $this->accounts->findPasswordHash($user->id);
        if ($existingHash === null || !password_verify($existingPassword, $existingHash)) {
            throw new InvalidArgumentException('현재 비밀번호가 일치하지 않습니다.', 400);
        }

        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
        if (!$this->accounts->updatePasswordHash($user->id, $existingHash, $newHash)) {
            throw new RuntimeException('비밀번호가 변경되었습니다. 현재 비밀번호를 다시 확인해 주세요.', 409);
        }

        JsonResponse::send(
            status: 200,
            message: '비밀번호를 변경했습니다.'
        );
    }
}
