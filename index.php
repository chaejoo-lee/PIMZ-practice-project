<?php

if (PHP_SAPI === 'cli-server') {
    $requestPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (
        is_string($requestPath)
        && preg_match('~\A/uploads/[1-9][0-9]*/[a-f0-9]{12}\.(?:jpe?g|png|gif|webp|avif|bmp|ico)\z~', $requestPath)
    ) {
        return false;
    }
}


require_once __DIR__ . '/vendor/autoload.php';



use src\account\controller\AccountController;
use src\admin\controller\AdminController;
use src\alert\controller\AlertController;
use src\auth\controller\AuthController;
use src\board\controller\BoardController;
use src\comment\controller\CommentController;
use src\excel\controller\ExcelController;
use src\common\{Session, JsonResponse};
use src\like\controller\LikeController;
use src\notification\controller\NotificationController;
use src\report\controller\ReportController;
use Dotenv\Dotenv;

header("Access-Control-Allow-Origin: *"); // CORS 
header("Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, Last-Event-ID, X-Requested-With, Community-Password, Comunity-Password");
header("Access-Control-Expose-Headers: Authorization");

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);


$method = $_SERVER['REQUEST_METHOD'];

// 브라우저의 CORS 요청 즉시 허용 및 종료
if ($method === 'OPTIONS') {
    http_response_code(204);
    exit;
}

Dotenv::createImmutable(__DIR__)->load();


// post 제외 다른 http 메서드 적용
if ($method === 'POST' && isset($_POST['_method'])) {
    $method = strtoupper($_POST['_method']);
}


$authHeader = $headers['authorization'] ?? $_SERVER['HTTP_AUTHORIZATION'] ?? '';

// 토큰값 추출
$token = preg_replace('/^Bearer\s+/i', '', trim($authHeader));
$session = new Session();

// 유저 정보 저장
$currentUser = null;

// 로그
error_log("[REQUEST] {$method} {$uri}");



$baseUrl = "/index.php";


if (in_array($uri, [$baseUrl . '/event', $baseUrl . '/event/state', $baseUrl . '/event/alerts', $baseUrl . '/event/read', $baseUrl . '/event/read/all'], true)) {
    $currentUser = $session->getUserBySession($token) ??
        throw new InvalidArgumentException('권한이 필요합니다', 401);
    $controller = new AlertController();
    $recipientId = (int) $currentUser->id;

    if ($uri === $baseUrl . '/event' && $method === 'GET') {
        $controller->subscription($recipientId);
    }
    if ($uri === $baseUrl . '/event/state' && $method === 'GET') {
        $controller->streamState($recipientId);
    }
    if ($uri === $baseUrl . '/event/alerts' && $method === 'GET') {
        $controller->getPage($recipientId);
    }
    if ($uri === $baseUrl . '/event/read') {
        if ($method === 'GET') {
            $controller->getUnread($recipientId);
        }
        if ($method === 'PATCH') {
            $controller->markRead($recipientId);
        }
    }

    if ($uri === $baseUrl . '/event/read/all' && $method === 'PATCH') {
        $controller->markAllRead($recipientId);
    }

    $allow = match ($uri) {
        $baseUrl . '/event/read' => 'GET, PATCH, OPTIONS',
        $baseUrl . '/event/read/all' => 'PATCH, OPTIONS',
        default => 'GET, OPTIONS',
    };
    header('Allow: ' . $allow);
    not_found();
    exit;
}

if (str_starts_with($uri, $baseUrl . '/account')) {
    $parts = explode($baseUrl . '/account', $uri, 2);

    $currentUser = $session->getUserBySession($token) ??
        throw new InvalidArgumentException('권한이 필요합니다', 401);


    $controller = new AccountController();
    if ($parts[1] === '/boards') {
        if ($method === 'GET') {
            $controller->getMyBoard($currentUser);
        } else {
            header('Allow: GET, OPTIONS');
            not_found();
        }
    } elseif ($parts[1] === '/password') {
        if ($method === 'PATCH') {
            $controller->patchPassword($currentUser);
        } else {
            header('Allow: PATCH, OPTIONS');
            not_found();
        }
    }
    exit;
}



// 로그인 API
if ($uri === $baseUrl . "/signin") {
    $controller = new AuthController();

    // 세션을 통한 유저 정보 발급
    if ($method === 'POST') {
        $controller->login();
    } else {
        not_found();
    }
    exit;
}

// 회원가입 API
if ($uri === $baseUrl . '/signup') {
    $controller = new AuthController();

    if ($method === 'POST') {
        $controller->signup();
    } else {
        not_found();
    }
    exit;
}


// 현재 로그인 유저 조회 API
if ($uri === $baseUrl . '/me') {
    $currentUser = $session->getUserBySession($token);

    if ($method === 'GET') {
        JsonResponse::send(200, '현재 사용자', $currentUser);
    } else {
        not_found();
    }
    exit;
}

// 전체 게시판 조회 API
if ($uri === $baseUrl . '/boards') {
    $currentUser = $session->getUserBySession($token);

    $controller = new BoardController();

    if ($method === 'GET') {
        $controller->getAll($currentUser);
    } else {
        not_found();
    }
    exit;
}

if ($uri === $baseUrl . '/boards/notices') {
    $currentUser = $session->getUserBySession($token);
    if ($method === 'GET') {
        $controller = new BoardController();
        $controller->getNotices($currentUser);
    } else {
        not_found();
    }
    exit;
}

if ($uri === $baseUrl . '/community/password') {
    $currentUser = $session->getUserBySession($token);

    $controller = new BoardController();

    if ($method === 'POST') {
        $controller->communityPassword($currentUser);
    } else {
        not_found();
    }
    exit;
}

// 게시판 CRUD API
if ($uri === $baseUrl . '/board') {
    $currentUser = $session->getUserBySession($token);
    $controller = new BoardController();

    if ($method === 'GET') {
        $controller->getOne($currentUser);

    } elseif ($method === 'POST') {
        $controller->post($currentUser);

    } elseif ($method === 'PATCH') {
        $controller->patch($currentUser);

    } elseif ($method === 'DELETE') {
        $boardId = (int) $_GET['id'];
        $controller->delete($currentUser, $boardId);

    } else {
        not_found();
    }
    exit;
}


// 댓글 CRUD
if ($uri === $baseUrl . '/board/comment') {
    $currentUser = $session->getUserBySession($token);

    $controller = new CommentController();
    $boardId = (int) $_GET['boardId'];

    if ($method === 'POST') {
        $commentId = (int) ($_GET['commentId'] ?? 0);
        $content = $_POST["comment"];
        $controller->post($currentUser, $boardId, $content, $commentId);

    } elseif ($method === 'DELETE') {
        $commentId = (int) $_GET['commentId'];
        $controller->delete($currentUser, $commentId);

    } else {
        not_found();
    }
    exit;
}

// 다운로드 CRUD
if ($uri === $baseUrl . '/board/download') {
    // error_log("cookie " . $_COOKIE['SESSION_ID']);
    $currentUser = $session->getUserBySession($token);

    if (empty($currentUser)) {
        throw new InvalidArgumentException('관리자 권한이 필요합니다', 403);
    }

    $controller = new ExcelController();

    if ($method === 'GET') {
        $controller->boardAllDownload(currentUser: $currentUser, );
    } else {
        not_found();
    }
    exit;
}

// 좋아요
if ($uri === $baseUrl . '/like') {
    $currentUser = $session->getUserBySession($token);
    $controller = new LikeController();
    if ($method === 'POST') {
        $controller->post($currentUser);
    } elseif ($method === 'DELETE') {
        $controller->delete($currentUser);
    } else {
        not_found();
    }
    exit;
}


// 게시글 리포트
if ($uri === $baseUrl . '/board/report') {
    $currentUser = $session->getUserBySession($token);
    $controller = new ReportController();
    $boardId = (int) $_GET['boardId'];

    if ($method === 'POST') {
        $controller->post($currentUser, $boardId);
    } else {
        not_found();
    }

}
if ($uri === $baseUrl . '/notification') {
    $controller = new NotificationController();
    if ($method === 'GET') {
        $controller->get();
    }
    not_found();
    exit;
}

// 관리자
if (str_starts_with($uri, $baseUrl . '/admin/')) {
    $currentUser = $session->getUserBySession($token);
    if ($currentUser === null || $currentUser->role !== 'admin') {
        throw new Exception('관리자만 접근 가능합니다.', 403);
    }

    if ($uri === $baseUrl . '/admin/notification') {
        $controller = new NotificationController();
        if ($method === 'GET') {
            $controller->get();
        } elseif ($method === 'POST') {
            $controller->post();
        } elseif ($method === 'DELETE') {
            $controller->delete();
        } else {
            not_found();
        }
        exit;
    }

    $parts = explode('/', trim($uri, '/')); // split()과 동일

    $controller = new AdminController();
    if ($parts[2] === 'community') {
        if ($method === 'GET') {
            $controller->getAllCommunity();
        } elseif ($method === 'POST') {
            $controller->post($currentUser);
        } elseif ($method === 'DELETE') {
            $controller->deleteCommunity();
        } else {
            not_found();
        }
    } elseif ($parts[2] === 'report') {
        if ($method === 'GET') {
            $controller->getReports();
        } elseif ($method === 'PATCH') {
            $controller->deleteReport();
        } else {
            not_found();
        }

    }

}

function not_found()
{
    http_response_code(405);
    header("Content-Type: application/json; charset=UTF-8");
    echo json_encode(['message' => '허용되지 않는 요청 메서드입니다.'], JSON_UNESCAPED_UNICODE);
}