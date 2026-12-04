<?php

namespace src\like\controller;

use InvalidArgumentException;
use src\alert\controller\AlertController;
use src\auth\dto\UserInfoDto;
use src\common\JsonResponse;
use src\like\repository\LikeRepository;

class LikeController
{
    private const TARGET_TYPE_MAP = [
        'board',
        'comment',
    ];

    public function __construct(
        private readonly LikeRepository $likeRepository = new LikeRepository(),
        private readonly AlertController $alertController = new AlertController(),
    ) {
    }


    public function post(UserInfoDto $userInfoDto): bool
    {
        $targetType = strtolower(trim($_GET['target_type'] ?? ''));
        $targetId = (int) ($_GET['target_id'] ?? 0);
        if (!in_array($targetType, self::TARGET_TYPE_MAP, true)) {
            throw new InvalidArgumentException('유효하지 않은 좋아요 대상입니다.', 400);
        }

        $result = $this->likeRepository->addLike($userInfoDto->id, $targetType, $targetId);

        if (!$result) {
            throw new InvalidArgumentException('이미 등록했습니다.', 409);
        }

        $this->alertController->notifyLike((int) $userInfoDto->id, $targetType, $targetId);

        JsonResponse::send(
            status: 200,
            message: '등록되었습니다.',
            body: [
                'userId' => $userInfoDto->id,
                'targetType' => $targetType,
                'targetId' => $targetId
            ],
        );
    }

    public function delete(UserInfoDto $userInfoDto): bool
    {
        $targetType = strtolower(trim($_GET['target_type'] ?? ''));
        $targetId = (int) ($_GET['target_id'] ?? 0);
        if (!in_array($targetType, self::TARGET_TYPE_MAP, true)) {
            throw new InvalidArgumentException('유효하지 않은 좋아요 대상입니다.', 400);
        }

        $result = $this->likeRepository->removeLike($userInfoDto->id, $targetType, $targetId);
        if (!$result) {
            throw new InvalidArgumentException('이미 삭제했습니다', 409);
        }
        JsonResponse::send(
            status: 200,
            message: '삭제되었습니다.',
            body: [
                'userId' => $userInfoDto->id,
                'targetType' => $targetType,
                'targetId' => $targetId
            ],
        );
    }

}