<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Process\Process;

class InstagramVideoDownloader
{
    public function download(string $url): string
    {
        $executable = config('signage.instagram_downloader_path');
        if (! is_string($executable) || ! is_file($executable)) {
            throw new RuntimeException('Video downloader is not installed.');
        }

        $directory = Storage::disk('public')->path('media');
        if (! is_dir($directory) && ! mkdir($directory, 0755, true) && ! is_dir($directory)) {
            throw new RuntimeException('Unable to prepare media storage.');
        }

        $filePrefix = 'media-'.Str::uuid();
        $outputTemplate = $directory.DIRECTORY_SEPARATOR.$filePrefix.'.%(ext)s';

        $args = [
            $executable,
            '--no-playlist',
            '--no-warnings',
            '--restrict-filenames',
            '--format',
            'best[ext=mp4]/best',
            '--merge-output-format',
            'mp4',
            '--output',
            $outputTemplate,
        ];

        $cookiePath = config('signage.instagram_cookies_path');
        if (is_string($cookiePath) && is_file($cookiePath)) {
            $args[] = '--cookies';
            $args[] = $cookiePath;
        }

        $args[] = $url;

        $env = [
            'SYSTEMROOT' => getenv('SYSTEMROOT') ?: 'C:\\Windows',
            'TEMP' => sys_get_temp_dir(),
            'TMP' => sys_get_temp_dir(),
            'PATH' => getenv('PATH') ?: 'C:\\Windows\\system32',
        ];

        $process = new Process($args, null, $env);
        $process->setTimeout((float) config('signage.instagram_download_timeout'));
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('Video could not be downloaded: '.$process->getErrorOutput().' '.$process->getOutput());
        }

        $files = glob($directory.DIRECTORY_SEPARATOR.$filePrefix.'.mp4');
        if ($files === false || count($files) !== 1) {
            throw new RuntimeException('Video downloader did not produce an MP4 video.');
        }

        return Storage::disk('public')->url('media/'.basename($files[0]));
    }
}
