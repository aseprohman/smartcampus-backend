<?php

namespace App\Core\Shared\Support;

final class FileMimeTypes
{
    public const IMAGES = [
        'jpg',
        'jpeg',
        'png',
        'gif',
        'webp',
    ];

    public const DOCUMENTS = [
        'pdf',
        'doc',
        'docx',
        'xls',
        'xlsx',
        'ppt',
        'pptx',
        'odt',
        'ods',
        'odp',
        'txt',
        'rtf',
        'csv',
    ];

    public const AUDIO = [
        'mp3',
        'wav',
        'aac',
        'm4a',
        'ogg',
        'flac',
    ];

    public const VIDEO = [
        'mp4',
        'mov',
        'avi',
        'mkv',
        'webm',
        'mpeg',
        'mpg',
        'm4v',
    ];
}
