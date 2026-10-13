<?php

if (! defined('FILEINFO_NONE')) {
    define('FILEINFO_NONE', 0);
}
if (! defined('FILEINFO_MIME_TYPE')) {
    define('FILEINFO_MIME_TYPE', 16);
}
if (! defined('FILEINFO_MIME_ENCODING')) {
    define('FILEINFO_MIME_ENCODING', 1024);
}
if (! defined('FILEINFO_MIME')) {
    define('FILEINFO_MIME', 1040);
}

if (! class_exists('finfo', false)) {
    /**
     * Lightweight fallback for environments where ext-fileinfo is not enabled.
     */
    class finfo
    {
        public function __construct(int $flags = FILEINFO_NONE, ?string $magic_database = null) {}

        public function set_flags(int $flags): bool
        {
            return true;
        }

        public function file(string $filename, int $flags = FILEINFO_NONE, $context = null): string|false
        {
            if (! is_file($filename) || ! is_readable($filename)) {
                return false;
            }

            $head = (string) @file_get_contents($filename, false, null, 0, 4096);
            $mime = $this->detectFromBuffer($head);
            if ($mime !== 'application/octet-stream') {
                return $mime;
            }

            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

            return match ($ext) {
                'png'          => 'image/png',
                'jpg', 'jpeg'  => 'image/jpeg',
                'gif'          => 'image/gif',
                'webp'         => 'image/webp',
                'svg'          => 'image/svg+xml',
                'pdf'          => 'application/pdf',
                'json'         => 'application/json',
                'csv'          => 'text/csv',
                'txt', 'log'   => 'text/plain',
                'html', 'htm'  => 'text/html',
                'css'          => 'text/css',
                'js'           => 'application/javascript',
                default        => 'application/octet-stream',
            };
        }

        public function buffer(string $string, int $flags = FILEINFO_NONE, $context = null): string|false
        {
            return $this->detectFromBuffer($string);
        }

        private function detectFromBuffer(string $bytes): string
        {
            if ($bytes === '') {
                return 'application/x-empty';
            }
            if (str_starts_with($bytes, "\x89PNG\r\n\x1a\n")) {
                return 'image/png';
            }
            if (str_starts_with($bytes, "\xff\xd8\xff")) {
                return 'image/jpeg';
            }
            if (str_starts_with($bytes, 'GIF87a') || str_starts_with($bytes, 'GIF89a')) {
                return 'image/gif';
            }
            if (str_starts_with($bytes, 'RIFF') && substr($bytes, 8, 4) === 'WEBP') {
                return 'image/webp';
            }
            if (str_starts_with($bytes, '%PDF-')) {
                return 'application/pdf';
            }
            if (str_starts_with($bytes, "PK\x03\x04")) {
                return 'application/zip';
            }
            if (function_exists('getimagesizefromstring')) {
                $info = @getimagesizefromstring($bytes);
                if (is_array($info) && ! empty($info['mime'])) {
                    return (string) $info['mime'];
                }
            }

            return 'application/octet-stream';
        }
    }
}

if (! function_exists('finfo_open')) {
    function finfo_open(int $flags = FILEINFO_NONE, ?string $magic_database = null): finfo
    {
        return new finfo($flags, $magic_database);
    }
}

if (! function_exists('finfo_file')) {
    function finfo_file(finfo $finfo, string $filename, int $flags = FILEINFO_NONE, $context = null): string|false
    {
        return $finfo->file($filename, $flags, $context);
    }
}

if (! function_exists('finfo_buffer')) {
    function finfo_buffer(finfo $finfo, string $string, int $flags = FILEINFO_NONE, $context = null): string|false
    {
        return $finfo->buffer($string, $flags, $context);
    }
}

if (! function_exists('finfo_close')) {
    function finfo_close(finfo $finfo): bool
    {
        return true;
    }
}
