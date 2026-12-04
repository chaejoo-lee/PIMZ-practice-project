<?php

namespace src\common;

use mysqli;
class MySQL
{
    // 싱글톤
    private static ?mysqli $connection = null;

    private static function getConnection(): mysqli
    {
        if (self::$connection === null) {

            // 예외 로그 발생
            mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

            error_log("host : " . $_ENV['DB_HOST']);
            $mysqli = mysqli_connect(
                $_ENV['DB_HOST'],
                $_ENV['DB_USERNAME'],
                $_ENV['DB_PASSWORD'],
                $_ENV['DB_NAME'],
                (int) $_ENV['DB_PORT']
            );

            self::$connection = $mysqli;
        }

        return self::$connection;
    }

    public static function execute(string $sql, array $params): int
    {
        $mysqli = self::getConnection();
        mysqli_execute_query($mysqli, $sql, $params);

        $affectedRows = $mysqli->affected_rows;
        self::logResult(['affectedRows' => $affectedRows]);
        return $affectedRows;
    }

    public static function query(string $sql, array $params = []): array|int|string
    {

        $mysqli = self::getConnection();


        $queryResult = ($params === [])
            ? mysqli_query($mysqli, $sql)
            : mysqli_execute_query($mysqli, $sql, $params);


        // 조회 결과는 행으로 읽은 뒤 로그에 남깁니다.
        if ($queryResult instanceof \mysqli_result) {
            $result = [];
            while ($row = mysqli_fetch_assoc($queryResult)) {
                $result[] = $row;
            }
            $logRows = array_map(self::redactRow(...), $result);
            self::logResult(['rowCount' => count($result), 'rows' => $logRows]);
            return $result;
        }

        $insertId = $mysqli->insert_id;
        self::logResult(['affectedRows' => $mysqli->affected_rows, 'insertId' => $insertId]);
        return $insertId;
    }

    private static function redactRow(array $row): array
    {
        foreach (array_keys($row) as $column) {
            $name = strtolower((string) $column);
            if (
                str_contains($name, 'password')
                || str_contains($name, 'token')
                || in_array($name, ['api_key', 'authorization', 'client_secret', 'comment_preview', 'data', 'secret', 'session', 'session_id'], true)
            ) {
                $row[$column] = '[REDACTED]';
            }
        }

        return $row;
    }

    private static function logResult(array $result): void
    {
        error_log('[MySQL] ' . json_encode($result, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE));
    }
}
