<?php

use Psr\Http\Message\ServerRequestInterface;
use React\EventLoop\Loop;
use React\Http\HttpServer;
use React\Http\Message\Response;
use React\Socket\SocketServer;
use React\Stream\ThroughStream;
use Dotenv\Dotenv;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/vendor/autoload.php';

Dotenv::createImmutable([__DIR__, dirname(__DIR__)])->safeLoad();

function subscriptionRecipient(string $ticket, string $secret): ?int
{
    if (!preg_match('/\A([1-9]\d{0,18})\.(\d{1,12})\.([a-f0-9]{64})\z/', $ticket, $parts)) {
        return null;
    }

    [, $recipientId, $expires, $signature] = $parts;
    $expected = hash_hmac('sha256', "subscribe:$recipientId.$expires", $secret);
    $id = filter_var($recipientId, FILTER_VALIDATE_INT);
    if ($id === false || (int) $expires <= time() || !hash_equals($expected, $signature)) {
        return null;
    }

    return $id;
}

$secret = getenv('ALERT_EVENT_SECRET') ?: ($_ENV['ALERT_EVENT_SECRET'] ?? '');
if (strlen($secret) < 32) {
    throw new RuntimeException('Set ALERT_EVENT_SECRET to at least 32 characters.');
}
$internalAuthorization = 'Bearer ' . hash_hmac('sha256', 'publish', $secret);
$subscribers = [];
$cors = [
    'Access-Control-Allow-Origin' => '*',
    'Access-Control-Allow-Headers' => 'Authorization',
    'Access-Control-Allow-Methods' => 'GET, OPTIONS',
];

$server = new HttpServer(
    static function (ServerRequestInterface $request) use (&$subscribers, $cors, $secret, $internalAuthorization): Response {
        $path = $request->getUri()->getPath();
        $method = $request->getMethod();
        $authorization = $request->getHeaderLine('Authorization');

        if ($path === '/event') {
            if ($method === 'OPTIONS') {
                return new Response(204, $cors);
            }
            if ($method !== 'GET') {
                return new Response(405, $cors + ['Allow' => 'GET, OPTIONS']);
            }
            $ticket = str_starts_with($authorization, 'Bearer ') ? substr($authorization, 7) : '';
            $recipientId = subscriptionRecipient($ticket, $secret);
            if ($recipientId === null) {
                return new Response(401, $cors);
            }

            $stream = new ThroughStream();
            $connectionId = spl_object_id($stream);
            $subscribers[$recipientId][$connectionId] = $stream;
            $stream->on('close', static function () use (&$subscribers, $recipientId, $connectionId): void {
                unset($subscribers[$recipientId][$connectionId]);
                if ($subscribers[$recipientId] === []) {
                    unset($subscribers[$recipientId]);
                }
            });
            Loop::futureTick(static function () use ($stream): void {
                $stream->write(": connected\n\n");
            });

            return new Response(200, $cors + [
                'Content-Type' => 'text/event-stream; charset=UTF-8',
                'Cache-Control' => 'no-cache, no-transform',
                'X-Accel-Buffering' => 'no',
            ], $stream);
        }

        if ($path !== '/internal/events' && $path !== '/internal/subscriptions') {
            return new Response(404);
        }
        if ($method !== 'POST') {
            return new Response(405, ['Allow' => 'POST']);
        }
        if (!hash_equals($internalAuthorization, $authorization)) {
            return new Response(401);
        }

        try {
            $body = (string) $request->getBody();
            if (strlen($body) > 16_384) {
                return new Response(413);
            }
            $message = json_decode($body, true, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return new Response(400);
        }
        $recipientId = $message['recipientId'] ?? null;
        if (!is_int($recipientId) || $recipientId < 1) {
            return new Response(400);
        }

        if ($path === '/internal/subscriptions') {
            $claims = $recipientId . '.' . (time() + 30);
            $ticket = $claims . '.' . hash_hmac('sha256', 'subscribe:' . $claims, $secret);
            return Response::json(['ticket' => $ticket])->withHeader('Cache-Control', 'no-store');
        }

        $event = $message['event'] ?? null;
        $data = $message['data'] ?? null;
        if (!is_string($event) || !preg_match('/\A[a-z][a-z0-9.]*\z/', $event) || !is_array($data)) {
            return new Response(400);
        }

        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $id = is_int($data['id'] ?? null) ? "id: {$data['id']}\n" : '';
        $frame = $id . "event: $event\ndata: $json\n\n";
        foreach ($subscribers[$recipientId] ?? [] as $stream) {
            if (!$stream->write($frame)) {
                $stream->end();
            }
        }
        return new Response(204);
    },
);

// 네트워크가 끊길경우 
Loop::addPeriodicTimer(15, static function () use (&$subscribers): void {
    foreach ($subscribers as $connections) {
        foreach ($connections as $stream) {
            if (!$stream->write(": heartbeat\n\n")) {
                $stream->end();
            }
        }
    }
});

$listen = $_ENV['ALERT_LISTEN'] ?? '127.0.0.1:8091';
$socket = new SocketServer($listen);
$server->listen($socket);
fwrite(STDOUT, "SSE server listening on {$socket->getAddress()}\n");
