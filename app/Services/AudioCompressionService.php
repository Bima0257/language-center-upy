<?php

namespace App\Services;

use Illuminate\Http\File;
use Illuminate\Support\Facades\Storage;

class AudioCompressionService
{
    private ?string $binary = null;

    public function __construct()
    {
        $this->binary = config('audio.compress', false)
            ? $this->locateBinary()
            : null;
    }

    private function locateBinary(): ?string
    {
        $staticPaths = [
            'C:\ffmpeg\bin\ffmpeg.exe',
            '/usr/bin/ffmpeg',
            '/usr/local/bin/ffmpeg',
        ];

        // Deteksi via PATH hanya jika exec() tersedia (sering di-disable di shared hosting)
        if (function_exists('exec')) {
            $output = [];
            $osCmd = PHP_OS_FAMILY === 'Windows' ? 'where ffmpeg 2>NUL' : 'which ffmpeg 2>/dev/null';
            exec($osCmd, $output, $code);
            if ($code === 0 && ! empty($output)) {
                return trim($output[0]);
            }
        }

        foreach ($staticPaths as $path) {
            if (file_exists($path)) {
                return $path;
            }
        }

        return null;
    }

    public function isAvailable(): bool
    {
        return $this->binary !== null && function_exists('exec');
    }

    /**
     * Compress audio to MP3 when beneficial.
     * Returns the new stored path if replaced, null if unchanged.
     */
    public function compress(string $disk, string $path): ?string
    {
        if ($this->binary === null || ! function_exists('exec')) {
            return null;
        }

        $storage = Storage::disk($disk);
        $fullPath = $storage->path($path);

        if (! is_file($fullPath)) {
            return null;
        }

        $extension = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
        $sizeBytes = (int) filesize($fullPath);

        // Already-compressed MP3 that is small enough: keep as-is (avoid generation loss)
        if ($extension === 'mp3' && $sizeBytes <= $this->keepSmallMp3Bytes()) {
            return null;
        }

        $tmpBase = tempnam(sys_get_temp_dir(), 'audio_');

        if ($tmpBase === false) {
            return null;
        }

        @unlink($tmpBase);
        $tmpOutput = $tmpBase.'.mp3';

        $cmd = sprintf(
            '%s -y -i %s -vn -ac 1 -b:a %s -ar 44100 %s 2>&1',
            escapeshellarg($this->binary),
            escapeshellarg($fullPath),
            escapeshellarg($this->bitrate()),
            escapeshellarg($tmpOutput)
        );

        exec($cmd, $output, $exitCode);

        $tmpSize = is_file($tmpOutput) ? (int) filesize($tmpOutput) : 0;

        if ($exitCode !== 0 || $tmpSize === 0) {
            @unlink($tmpOutput);

            return null;
        }

        // Safety: only replace if the result is smaller than the original
        if ($tmpSize >= $sizeBytes) {
            @unlink($tmpOutput);

            return null;
        }

        $directory = dirname($path);
        $directory = $directory === '.' ? '' : trim($directory, '/');
        $newName = pathinfo($path, PATHINFO_FILENAME).'.mp3';
        $newPath = trim(($directory === '' ? '' : $directory.'/').$newName, '/');

        $storedPath = $storage->putFileAs($directory, new File($tmpOutput), $newName);

        if ($storedPath === false) {
            @unlink($tmpOutput);

            return null;
        }

        if ($newPath !== $path) {
            $storage->delete($path);
        }

        @unlink($tmpOutput);

        return $newPath;
    }

    private function bitrate(): string
    {
        $bitrate = trim((string) config('audio.bitrate', '128k'));

        return $bitrate !== '' ? $bitrate : '128k';
    }

    private function keepSmallMp3Bytes(): int
    {
        return max(1, (int) config('audio.keep_small_mp3_kb', 8192)) * 1024;
    }
}
