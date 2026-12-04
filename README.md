[서비스 바로가기](https://dev01.ezapps.co.kr/)

## 테스트 계정

- `admin@test.com` / 5cc3b033457e10d7291a08507c1fe8a1e6453d083bd919294ec1a6a0650df6e9
- `test_2@test.com` / dd9114a4f90e96a3539ea9440b8d693d7f1108d17563809970b6121ec6ba480e
- `test_3@test.com` / 9d3511214edc9855a8c2dbfcf5a509a784c034709d88ccfb9b9eff47859146c0
- `test_4@test.com` / 06ef1c31bfe61f1ab9f7e74744f5b9c1b5e28d9e65558d69ee8b79202df28017

## 변경점

- **게시판** — 장르별 게시판, 비밀 게시판, 제목 검색
- **게시글** — 게스트 유저 조회, 최근 본 글, 좋아요-댓글 수, 신고
- **이미지** — 여러 장 첨부, 드래그앤드롭으로 업로드 및 순서 변경
- **관리자** — 게시판 관리, 신고 처리, 공지글 작성, 게시글 엑셀 다운로드

## 작업 요약

### 공지

공지글을 조회할 수 있으며, 클릭 시 상세 내용을 모달 창으로 표시합니다.

![게시글 조회](img/7.1.공지.png)
![게시글 상세 조회](img/7.2.상세공지.png)

### 게시판

게시판마다 색을 지정하고, 게시판을 선택하면 해당 게시판의 글만 볼 수 있습니다.

![게시판 선택 화면](img/1.1.메인페이지-게시판.jpg)

### 비밀 게시판

로그인한 사용자는 비밀번호를 입력해 비밀 게시판에 들어갑니다. 입력한 비밀번호는 브라우저의 세션 스토리지에 보관해 같은 탭에서 다시 사용합니다.

![비밀 게시판 비밀번호 입력 화면](img/1.3.비밀게시판.png)

### 최근 본 게시글

최근에 본 글은 로그인 여부와 관계없이 브라우저에 저장됩니다. 기록에서 글을 선택하면 해당 글로 이동합니다.

![최근 본 게시글 목록](img/1.3.히스토리.png)

### 게스트 유저 메인 페이지와 검색

로그인 없이 공개 글을 볼 수 있습니다. 비밀 게시판에 들어가거나 글을 쓰려면 로그인해야 합니다.

![비로그인 메인 페이지](img/5.2.게스트.png)

게스트 유저가 글쓰기, 비밀글, 좋아요, 댓글 클릭시 로그인 안내

![비로그인 로그인 유도](img/5.3.게스트로그인.png)

선택한 게시판에서 제목이나 본문으로 글을 검색할 수 있습니다.

![게시글 검색 결과](img/5.1.검색.png)

### 좋아요와 댓글

게시글 목록에 좋아요 수와 댓글 수를 표시합니다. 좋아요를 누른 글은 상세 화면에서 확인할 수 있으며, 같은 글에 누른 좋아요가 중복 집계되지 않도록 사용자별 이력을 확인합니다.

![목록의 댓글 수와 좋아요 수](img/2.1.댓글좋아요미리보기.png)

![상세 화면의 좋아요 버튼](img/2.2.좋아요.png)

### 게시글 메뉴

게시글 메뉴에서 수정·삭제·신고 기능을 이용할 수 있습니다. 같은 사용자가 같은 글을 다시 신고하면 서버는 하나만 처리합니다.

![게시글 메뉴](img/6.2.게시글옵션.png)

### 이미지 첨부

이미지를 여러 장 첨부하고, 미리보기에서 카드를 드래그해 순서를 바꿀 수 있습니다.

![게시글 작성 화면의 이미지 미리보기](img/6.1.게시글작성.png)

### 관리자

게시판을 만들거나 삭제할 수 있습니다. 관리자는 비밀번호 입력 없이 비밀 게시판의 글을 열람할 수 있습니다.

![게시판 생성 화면](img/4.1.커뮤니티_생성.png)

![관리자 게시판 목록](img/4.2.게시판목록.png)

신고가 많이 접수된 글부터 확인하고, 신고를 승인해 글을 삭제하거나 반려할 수 있습니다.

![신고 관리 화면](img/4.3.신고관리.png)

기간을 선택하면 게시글과 댓글을 엑셀 파일로 내려받을 수 있습니다.

![엑셀 다운로드 화면](img/4.4.게시글다운로드.png)

공지글 작성과 조회, 삭제가 가능합니다.

![공지글 작성 화면](img/7.3.공지작성.png)

## 프로젝트 구조

```
src/                                  # 백엔드 PHP 소스 코드
├── admin/                            # 관리자 기능
│   ├── controller/
│   │   └── AdminController.php
│   └── repository/
│       └── AdminRepository.php
│
├── auth/                             # 회원 인증/인가
│   ├── controller/
│   │   └── AuthController.php
│   ├── dto/
│   │   ├── CreateUserDto.php
│   │   └── UserInfoDto.php
│   ├── entity/
│   │   └── UserEntity.php
│   └── repository/
│       └── UserRepository.php
│
├── board/                            # 게시판/커뮤니티 CRUD
│   ├── controller/
│   │   └── BoardController.php
│   ├── dto/
│   │   ├── BoardDetailDto.php
│   │   └── BoardDto.php
│   └── repository/
│       ├── BoardImageRepository.php
│       ├── BoardRepository.php
│       └── CommunityRepository.php
│
├── comment/                          # 댓글/답글
│   ├── controller/
│   │   └── CommentController.php
│   ├── dto/
│   │   └── CommentDto.php
│   └── repository/
│       └── CommentRepository.php
│
├── excel/                            # 관리자 엑셀 다운로드
│   ├── controller/
│   │   └── ExcelController.php
│   ├── dto/
│   │   ├── BoardExcelSheetDto.php
│   │   ├── ExcelBoardDto.php
│   │   └── ExcelCommentDto.php
│   └── repository/
│       └── ExcelRepository.php
│
├── like/                             # 좋아요 기능
│   ├── controller/
│   │   └── LikeController.php
│   └── repository/
│       └── LikeRepository.php
│
├── notification/                     # 공지 기능
│   ├── controller/
│   │   └── NotificationController.php
│   └── repository/
│       └── NotificationRepository.php
│
├── report/                           # 신고 기능
│   ├── controller/
│   │   └── ReportController.php
│   └── repository/
│       └── ReportRepository.php
│
├── .env                             # 로컬 환경 변수
│
└── common/                           # 공통 유틸리티/설정
    ├── Env.php
    ├── ExceptionHandler.php
    ├── FileHandler.php
    ├── JsonResponse.php
    ├── MySQL.php
    └── Session.php

index.php                             # 백엔드 API 진입점

index.html                            # 게시글 목록과 공지사항 모달
account.html                          # 계정 관리와 관리자 메뉴
board.html                            # 게시글 상세 및 댓글/답글
signin.html                           # 로그인
signup.html                           # 회원가입
write.html                            # 게시글 작성 및 수정

.gitignore                            # Git 제외 파일 목록
```

## Tailwind CSS 빌드

각 HTML 페이지는 css/output.css를 읽습니다. 개발 중에는 저장소 루트에서 아래 명령으로 이 파일을 갱신합니다.

~~~powershell
npx @tailwindcss/cli -i ./input.css -o ./css/output.css --watch
~~~

## ERD

![ERD](img/ERD.png)


## 실시간 개인 알림

메인 API는 `Event::subscription()`으로 SSE 접속 정보를 요청하고, 알림을 DB에 저장한 후 `Event::sendEvent()`로 발행합니다. 두 메서드는 알림 서버와 내부 HTTP로 통신합니다. 별도 ReactPHP 프로세스가 구독 토큰을 발급·검증하고 수신자별 SSE 연결을 메모리에 관리합니다. 알림 프로세스는 `alerts-server/` 디렉터리의 코드와 의존성으로 실행합니다.

1. 저장소 루트에서 `composer install --working-dir=alerts-server`를 실행합니다.
2. 로컬에서는 저장소 루트의 `.env`에 `ALERT_EVENT_SECRET`을 설정합니다. 32바이트 이상의 무작위 비밀값을 사용합니다. 두 서버에 같은 환경 변수를 주입해 실행할 수도 있습니다. 알림 프로세스는 자체 디렉터리에 `.env`가 있으면 그 파일을 먼저 사용합니다.
3. 저장소 루트의 서로 다른 터미널에서 알림 서버는 `php alerts-server/server.php`, 메인 API는 `php -S 127.0.0.1:3000 index.php`로 실행합니다. 로컬 알림 포트는 `8091`입니다. 화면을 별도 정적 서버로 제공할 때는 `.env`가 있는 디렉터리를 공개하지 않습니다.

| 환경 변수 | 기본값 | 설정 대상 |
| --- | --- | --- |
| `ALERT_EVENT_SECRET` | 필수 | 메인 API, 알림 프로세스 |
| `ALERT_PUBLISH_URL` | `http://127.0.0.1:8091` | 메인 API가 구독 토큰을 요청하고 알림을 발행할 내부 주소 |
| `ALERT_STREAM_URL` | `http://127.0.0.1:8091/event` | 메인 API가 브라우저에 반환할 공개 SSE 주소 |
| `ALERT_LISTEN` | `127.0.0.1:8091` | 알림 프로세스의 바인딩 주소 |

운영에서는 `ALERT_STREAM_URL`에 브라우저가 접근 가능한 HTTPS 주소를 지정합니다. 리버스 프록시에서 공개 SSE 경로만 알림 프로세스의 `/event`로 연결하고 응답 버퍼링을 끕니다. `/internal/subscriptions`와 `/internal/events`는 내부 주소로 호출합니다. 메인 PHP에는 cURL 확장이 필요합니다.

스트림 연결이나 재연결 직후 브라우저는 읽지 않은 알림 상태를 한 번 조회합니다. 실시간 전송에 실패한 알림도 DB에 남아 알림 목록에서 볼 수 있습니다.
