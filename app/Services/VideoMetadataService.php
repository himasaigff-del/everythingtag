<?php

namespace App\Services;

use Symfony\Component\Process\Process;
use Illuminate\Support\Facades\Log;

class VideoMetadataService
{
    /**
     * Probe a local filesystem path with ffprobe and return parsed metadata.
     *
     * @param string $absolutePath Absolute filesystem path to the video file
     * @return array|null
     */
    public function probe(string $absolutePath): ?array
    {
        if (empty($absolutePath) || ! file_exists($absolutePath)) {
            Log::warning('VideoMetadataService::probe - file not found', ['path' => $absolutePath]);
            return null;
        }

        $ffprobe = env('FFPROBE_PATH', 'ffprobe'); // set in .env if needed (e.g. /usr/bin/ffprobe)

        $cmd = [
            $ffprobe,
            '-v', 'error',
            '-show_format',
            '-show_streams',
            '-print_format', 'json',
            $absolutePath
        ];

        $proc = new Process($cmd);
        // Increase timeout if you have very large files. Set null to disable.
        $proc->setTimeout(60);

        try {
            $proc->run();
        } catch (\Throwable $e) {
            Log::error('ffprobe process exception', ['message' => $e->getMessage(), 'path' => $absolutePath]);
            return null;
        }

        if (! $proc->isSuccessful()) {
            Log::warning('ffprobe failed', [
                'path' => $absolutePath,
                'stderr' => $proc->getErrorOutput(),
                'stdout' => $proc->getOutput(),
            ]);
            return null;
        }

        $json = $proc->getOutput();
        $data = json_decode($json, true) ?: [];

        $format = $data['format'] ?? [];
        $streams = $data['streams'] ?? [];

        $video = null;
        $audio = null;
        foreach ($streams as $s) {
            if (($s['codec_type'] ?? '') === 'video' && $video === null) $video = $s;
            if (($s['codec_type'] ?? '') === 'audio' && $audio === null) $audio = $s;
        }

        $duration = isset($format['duration']) ? (float)$format['duration'] : null;
        $bitrate = isset($format['bit_rate']) ? (int)$format['bit_rate'] : null;

        return [
            'raw' => $data,
            'format' => $format,
            'video' => $video,
            'audio' => $audio,
            'duration' => $duration,
            'bitrate' => $bitrate,
        ];
    }
}
