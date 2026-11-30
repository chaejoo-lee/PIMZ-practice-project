[서비스 바로가기](https://dev01.ezapps.co.kr/)

## 테스트 계정

- `admin@test.com` / test1234 (관리자) /
  7d689f31b3863e3d7250e32fba9991d9bb15f03d34d2774ce9220402c45e2167
- `test_2@test.com` / test1234 / 7e63def7ea7262631ba2807aafdbb0cbbb5891d436a791157a2d3f95485f8230
- `test@test.com` / test1234 / a5cf7970501e18af6e427ca240af23f5d65bb435f2dd7f4b239a084cfb45e740

## 변경점

- **게시판** — 장르별 게시판, 비밀 게시판, 제목·본문 검색
- **게시글** — 비로그인 열람, 최근 본 글, 좋아요·댓글 수, 신고
- **이미지** — 여러 장 첨부, 드래그앤드롭으로 순서 변경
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

### 메인 페이지와 검색

로그인 없이 공개 글을 볼 수 있습니다. 비밀 게시판에 들어가거나 글을 쓰려면 로그인해야 합니다.

![비로그인 메인 페이지](img/5.2.게스트.png)

선택한 게시판에서 제목이나 본문으로 글을 검색할 수 있습니다.

![게시글 검색 결과](img/5.1.검색.png)

### 좋아요와 댓글

게시글 목록에 좋아요 수와 댓글 수를 표시합니다. 좋아요를 누른 글은 상세 화면에서 확인할 수 있으며, 같은 글에 누른 좋아요가 중복 집계되지 않도록 사용자별 이력을 확인합니다.

![목록의 댓글 수와 좋아요 수](img/2.1.댓글좋아요미리보기.png)

![상세 화면의 좋아요 버튼](img/2.2.좋아요.png)

### 게시글 메뉴

게시글 메뉴에서 수정·삭제·신고 기능을 이용할 수 있습니다. 같은 사용자가 같은 글을 다시 신고하면 이미 신고한 글이라는 안내가 표시됩니다.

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
├── notification/                     # 공지 목록·상세 조회, 관리자 등록·삭제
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
admin.html                            # 관리자 페이지와 공지 관리
board.html                            # 게시글 상세 및 댓글/답글
signin.html                           # 로그인
signup.html                           # 회원가입
write.html                            # 게시글 작성 및 수정

img/                                  # 문서 이미지와 ERD
js/                                   # 프런트엔드 설정과 스크립트
css/                                  # 빌드된 CSS와 아이콘
input.css                             # Tailwind CSS 빌드 입력 파일
uploads/                              # 업로드 이미지 저장 디렉토리

composer.json                         # PHP 패키지 의존성과 자동 로딩 설정
composer.lock                         # PHP 패키지 버전 고정
vendor/                               # Composer가 설치한 패키지
.gitignore                            # Git 제외 파일 목록
```

## ERD

![ERD](img/ERD.png)
