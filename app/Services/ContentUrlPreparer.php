<?php

namespace App\Services;

class ContentUrlPreparer
{
    public function __construct(private readonly InstagramVideoDownloader $instagramVideoDownloader) {}

    /**
     * @return array{url: string, type: string, source: string}|null
     */
    public function prepare(string $contentUrl): ?array
    {
        $url = trim($contentUrl);
        $type = $this->contentType($url);
        if (! in_array($type, ['youtube', 'facebook', 'instagram', 'video'], true)) {
            return null;
        }

        $source = $type;
        if (in_array($type, ['instagram', 'youtube', 'facebook'], true)) {
            try {
                $url = $this->instagramVideoDownloader->download($url);
                $type = 'video';
            } catch (\RuntimeException $exception) {
                report($exception);
            }
        }

        return ['url' => $url, 'type' => $type, 'source' => $source];
    }

    private function contentType(string $url): string
    {
        $url = mb_strtolower($url);

        return match (true) {
            str_contains($url, 'youtube.com'), str_contains($url, 'youtu.be') => 'youtube',
            str_contains($url, 'facebook.com') => 'facebook',
            str_contains($url, 'instagram.com') => 'instagram',
            str_ends_with($url, '.mp4'), str_contains($url, '/media/'), str_ends_with($url, '.mov'), str_ends_with($url, '.mkv'), str_ends_with($url, '.webm') => 'video',
            default => 'other',
        };
    }
}
