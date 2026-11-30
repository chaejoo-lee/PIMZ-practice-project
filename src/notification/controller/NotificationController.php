<?php

namespace src\notification\controller;

use InvalidArgumentException;
use src\common\JsonResponse;
use src\notification\repository\NotificationRepository;

class NotificationController
{
    public function __construct(
        private readonly NotificationRepository $notificationRepository = new NotificationRepository(),
    ) {
    }

    public function get()
    {

        $id = $_GET['NotiId'] ?? null;

        if (empty($id)) {
            JsonResponse::send(
                status: 200,
                message: '공지 목록 조회 완료',
                body: $this->notificationRepository->getAll()
            );
        }

        $notification = $this->notificationRepository->getOneById($id);
        if ($notification === null) {
            throw new InvalidArgumentException('공지를 찾을 수 없습니다.', 404);
        }

        JsonResponse::send(
            status: 200,
            message: '공지 조회 완료',
            body: $notification
        );
    }

    public function post()
    {
        $title = $_POST['title'] ?? null;
        $content = $_POST['content'] ?? null;
        if (empty($title) || empty($content)) {
            throw new InvalidArgumentException('제목과 본문은 필수입니다.', 400);
        }

        $id = $this->notificationRepository->create(trim($title), $content);
        JsonResponse::send(
            status: 201,
            message: '공지 등록 완료',
            body: ['id' => $id]
        );
    }

    public function delete()
    {
        (int) $id = $_GET['NotiId'] ?? null;
        if (empty($id)) {
            throw new InvalidArgumentException('유효한 공지 ID를 입력해주세요.', 400);
        }

        $this->notificationRepository->delete($id);

        JsonResponse::send(
            status: 200,
            message: '공지 삭제 완료'
        );
    }
}
