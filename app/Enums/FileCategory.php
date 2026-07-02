<?php

namespace App\Enums;

enum FileCategory: string
{
    case Document = 'document';
    case Image = 'image';
    case Video = 'video';
    case Audio = 'audio';
    case Archive = 'archive';
    case Other = 'other';

    /**
     * Best-effort mapping of a server-detected MIME type to a category.
     */
    public static function fromMimeType(string $mimeType): self
    {
        $mimeType = mb_strtolower(trim($mimeType));

        return match (true) {
            str_starts_with($mimeType, 'image/') => self::Image,
            str_starts_with($mimeType, 'video/') => self::Video,
            str_starts_with($mimeType, 'audio/') => self::Audio,
            in_array($mimeType, self::archiveMimeTypes(), true) => self::Archive,
            in_array($mimeType, self::documentMimeTypes(), true),
            str_starts_with($mimeType, 'text/') => self::Document,
            default => self::Other,
        };
    }

    /**
     * @return list<string>
     */
    private static function documentMimeTypes(): array
    {
        return [
            'application/pdf',
            'application/json',
            'application/csv',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ];
    }

    /**
     * @return list<string>
     */
    private static function archiveMimeTypes(): array
    {
        return [
            'application/zip',
            'application/x-rar-compressed',
            'application/vnd.rar',
            'application/x-7z-compressed',
            'application/x-tar',
            'application/gzip',
            'application/vnd.android.package-archive',
            'application/x-msdownload',
        ];
    }
}
