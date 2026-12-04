<?php

namespace src\alert\controller;

use InvalidArgumentException;
use src\alert\repository\AlertRepository;
use src\common\Event;
use src\common\JsonResponse;
use Throwable;

class AlertController
{
    public function __construct(
        private readonly AlertRepository $repository = new AlertRepository(),
    ) {
    }

    public function subscription(int $recipientId): never
    {
        header('Cache-Control: no-store');
        JsonResponse::send(200, '알림 구독 정보 발급 완료', Event::subscription($recipientId));
    }

    public function streamState(int $recipientId): never
    {
        header('Cache-Control: no-store');
        JsonResponse::send(200, '읽지 않은 알림 상태 조회 완료', $this->initialEvent($recipientId));
    }

    public function getPage(int $recipientId): never
    {
        $limit = filter_var($_GET['limit'] ?? 5, FILTER_VALIDATE_INT);
        $cursor = isset($_GET['cursor'])
            ? filter_var($_GET['cursor'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
            : null;
        if ($limit === false || $cursor === false) {
            throw new InvalidArgumentException('유효한 알림 조회 개수와 커서를 입력해주세요.', 400);
        }

        $page = $this->repository->findPage($recipientId, max(5, min(10, $limit)), $cursor);
        $page['alerts'] = array_map($this->format(...), $page['alerts']);
        JsonResponse::send(200, '알림 목록 조회 완료', $page);
    }

    public function getUnread(int $recipientId): never
    {
        $alerts = array_map($this->format(...), $this->repository->findUnread($recipientId));
        JsonResponse::send(200, '읽지 않은 알림 조회 완료', $alerts);
    }

    public function markAllRead(int $recipientId): never
    {
        $readState = $this->repository->markAllRead($recipientId);
        JsonResponse::send(200, '모든 알림 읽음 처리 완료', $readState);
    }

    public function markRead(int $recipientId): never
    {
        $alertId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($alertId === false) {
            throw new InvalidArgumentException('유효한 알림 ID를 입력해주세요.', 400);
        }
        if (!$this->repository->markRead($recipientId, $alertId)) {
            throw new InvalidArgumentException('알림을 찾을 수 없습니다.', 404);
        }

        JsonResponse::send(200, '알림 읽음 처리 완료', ['id' => $alertId, 'isRead' => true]);
    }

    public function notifyComment(int $actorId, int $boardId, int $commentId, ?int $parentId): void
    {
        try {
            $recipientId = $parentId === null
                ? $this->repository->findBoardOwner($boardId)
                : $this->repository->findCommentOwner($parentId, $boardId);
            $type = $parentId === null ? 'board.comment' : 'comment.reply';
            $this->notify($actorId, $recipientId, $type, $commentId);
        } catch (Throwable $exception) {
            error_log('[Alert] ' . $exception->getMessage());
        }
    }

    public function notifyLike(int $actorId, string $targetType, int $targetId): void
    {
        try {
            $recipientId = $targetType === 'board'
                ? $this->repository->findBoardOwner($targetId)
                : $this->repository->findCommentOwner($targetId);
            $this->notify($actorId, $recipientId, $targetType . '.like', $targetId);
        } catch (Throwable $exception) {
            error_log('[Alert] ' . $exception->getMessage());
        }
    }

    private function initialEvent(int $recipientId): ?array
    {
        $latestUnreadId = $this->repository->latestUnreadId($recipientId);
        return $latestUnreadId === null ? null : [
            'event' => 'alert.unread',
            'data' => ['hasUnread' => true, 'latestAlertId' => $latestUnreadId],
        ];
    }

    private function notify(int $actorId, ?int $recipientId, string $type, int $targetId): void
    {
        if ($recipientId === null || $actorId === $recipientId) {
            return;
        }

        $alert = $this->repository->create($type, $targetId, $actorId, $recipientId);
        Event::sendEvent($recipientId, 'alert.created', $this->format($alert));
    }

    private function format(array $alert): array
    {
        $actor = $alert['actor_email'];
        $message = match ($alert['type']) {
            'board.comment' => "{$actor}님이 회원님의 게시글에 댓글을 남겼습니다.",
            'comment.reply' => "{$actor}님이 회원님의 댓글에 답글을 남겼습니다.",
            'board.like' => "{$actor}님이 회원님의 게시글을 좋아합니다.",
            'comment.like' => "{$actor}님이 회원님의 댓글을 좋아합니다.",
            default => '새 알림이 있습니다.',
        };

        $preview = trim(preg_replace('/\s+/u', ' ', $alert['comment_preview'] ?? '') ?? '');

        return [
            'id' => (int) $alert['id'],
            'type' => $alert['type'],
            'targetId' => (int) $alert['target_id'],
            'boardId' => $alert['board_id'] === null ? null : (int) $alert['board_id'],
            'communityId' => isset($alert['community_id']) ? (int) $alert['community_id'] : null,
            'actorId' => (int) $alert['actor_id'],
            'actorEmail' => $actor,
            'message' => $message,
            'preview' => $preview === '' ? null : mb_strimwidth($preview, 0, 100, '…', 'UTF-8'),
            'isRead' => (bool) $alert['is_read'],
            'createdAt' => $alert['created_at'],
        ];
    }
}
