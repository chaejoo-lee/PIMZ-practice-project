<?php

namespace src\common;

use InvalidArgumentException;

class Event
{
    public static function subscription(int $recipientId): array
    {
        if ($recipientId < 1) {
            throw new InvalidArgumentException('불가능한 유저 id 입니다.', 400);
        }

        $response = self::request('/internal/subscriptions', [
            'recipientId' => $recipientId
        ], 200);

        $ticket = json_decode($response, true)['ticket'] ?? null;
        if (!is_string($ticket) || $ticket === '') {
            throw new InvalidArgumentException('불가능한 구독입니다.', 503);
        }

        return [
            'url' => $_ENV['ALERT_INTERNAL_URL'] . '/event',
            'ticket' => $ticket,
        ];
    }

    public static function sendEvent(int $recipientId, string $event, array $data): void
    {
        if ($recipientId < 1 || !preg_match('/\A[a-z][a-z0-9.]*\z/', $event)) {
            throw new InvalidArgumentException('유저 id 혹은 이벤트 이름이 유효하지 않습니다.', 400);
        }

        self::request('/internal/events', [
            'recipientId' => $recipientId,
            'event' => $event,
            'data' => $data,
        ], 204);
    }

    private static function request(string $path, array $payload, int $expectedStatus): string
    {
        $secret = $_ENV['ALERT_EVENT_SECRET'];
        if (strlen($secret) < 32) {
            throw new InvalidArgumentException('ALERT_EVENT_SECRET 값이 유효하지 않습니다.', 503);
        }

        $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR, 32);
        if (strlen($body) > 16_384) {
            throw new InvalidArgumentException('알림 응답이 너무 큽니다.', 500);
        }

        $baseUrl = $_ENV['ALERT_INTERNAL_URL'];
        $token = hash_hmac('sha256', 'publish', $secret);
        $request = curl_init(rtrim($baseUrl, '/') . $path);
        curl_setopt_array($request, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer ' . $token],
            CURLOPT_CONNECTTIMEOUT_MS => 200,
            CURLOPT_TIMEOUT_MS => 500,
            CURLOPT_RETURNTRANSFER => true,
        ]);

        $response = curl_exec($request);
        $status = curl_getinfo($request, CURLINFO_RESPONSE_CODE);
        if ($response === false || $status !== $expectedStatus) {
            $detail = $status ? " (HTTP $status)." : '.';
            throw new InvalidArgumentException('알림을 전송하는데 실패했습니다.' . $detail, 503);
        }

        return $response;
    }
}
