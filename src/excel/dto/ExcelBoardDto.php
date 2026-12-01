<?php
namespace src\excel\dto;


class ExcelBoardDto
{
    public function __construct(
        public readonly int $id,
        public readonly string $title,
        public readonly string $email,
        public readonly string $content,
        public readonly string $createdAt,
        public readonly ?string $updatedAt,
        public readonly string $communityTitle,
        public readonly ?string $colorCode,
        public readonly bool $isSecret,
        public readonly int $likeCount,
        public readonly int $reportCount
    ) {
    }

    public static function from(array $row): self
    {
        return new self(
            id: (int) $row['id'],
            title: $row['title'],
            email: $row['email'],
            content: $row['content'],
            createdAt: $row['created_at'],
            updatedAt: $row['updated_at'],
            communityTitle: $row['community_title'],
            colorCode: $row['color_code'],
            isSecret: (bool) $row['is_secret'],
            likeCount: (int) $row['like_count'],
            reportCount: (int) $row['report_count'],
        );
    }
}

?>