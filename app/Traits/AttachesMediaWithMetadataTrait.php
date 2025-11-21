<?php

namespace App\Traits;

use App\Services\VideoMetadataService;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

trait AttachesMediaWithMetadataTrait
{
    public function attachFileWithMetadata($model, $file, string $collection = 'default'): ?Media
    {
        // safe filename
        $extension = $file->getClientOriginalExtension();
        $name = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) . '_' . uniqid() . '.' . $extension;

        // Save via Spatie (stores file and returns media instance)
        $media = $model->addMedia($file)
                       ->usingFileName($name)
                       ->toMediaCollection($collection);
        \App\Jobs\ProcessVideoMetadata::dispatch($media);


        // detect video
        $mime = $file->getClientMimeType() ?? '';
        $isVideo = str_starts_with($mime, 'video') || in_array(strtolower($extension), ['mp4','mov','mkv','webm','ogg','avi']);

        if (! $isVideo) {
            return $media;
        }

        // try to get absolute path on local filesystem
        $absolute = $media->getPath(); // preferred: absolute local path if media is local
        $tempLocalPath = null;

        if (empty($absolute) || ! file_exists($absolute)) {
            // Attempt to fetch a readable stream from the underlying disk (works for S3 and remote disks)
            try {
                $disk = $media->disk ?? ($media->getDiskName() ?? null);
                $disk = $disk ?: config('filesystems.default');

                // Build a temporary filename
                $tmpName = 'video_probe_' . uniqid() . '.' . $extension;
                $tempLocalPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $tmpName;

                // If media provides a path relative to disk, try that
                // Spatie stores path in 'getPath()' for local disks; for remote disks we try readStream
                $storedPath = $media->getPath(); // may be null for remote
                // If getPath is null, attempt to build a relative path from media attributes
                if (empty($storedPath)) {
                    // Try to get the path relative to the disk using media->getCustomProperty or file_name (best-effort)
                    // The safest option: use Spatie's getPath() when available; otherwise attempt readStream on "media->id" location
                    // We'll attempt a generic readStream using $media->getPath() (may be null) and rely on Storage to throw if not available.
                    $storedPath = $media->getPath() ?: $media->file_name ?? null;
                }

                // Read stream from disk and write to temp file
                $stream = Storage::disk($disk)->readStream($storedPath);
                if (! $stream) {
                    Log::warning('Could not obtain readStream for media when probing', ['media_id' => $media->id, 'disk' => $disk, 'path' => $storedPath]);
                } else {
                    $out = fopen($tempLocalPath, 'w');
                    stream_copy_to_stream($stream, $out);
                    fclose($out);
                    if (is_resource($stream)) fclose($stream);
                    $absolute = $tempLocalPath;
                }
            } catch (\Throwable $e) {
                Log::warning('Failed to fetch remote media to temp file for probing', [
                    'media_id' => $media->id,
                    'error' => $e->getMessage(),
                ]);
                // fallthrough: $absolute may still be null
            }
        }

        // If still no readable absolute path, log and return
        if (empty($absolute) || ! file_exists($absolute)) {
            Log::warning('No local file available to probe with ffprobe', ['media_id' => $media->id, 'path' => $absolute]);
            // cleanup temp if created
            if ($tempLocalPath && file_exists($tempLocalPath)) {
                @unlink($tempLocalPath);
            }
            return $media;
        }

        // Probe with the service
        $svc = new VideoMetadataService();
        $meta = $svc->probe($absolute);

        if ($meta) {
            // save useful top-level properties in custom_properties for quick access
            $media->setCustomProperty('video_metadata', $meta['raw'] ?? $meta);
            $media->setCustomProperty('video_duration', $meta['duration'] ?? null);
            $media->setCustomProperty('video_width', $meta['video']['width'] ?? null);
            $media->setCustomProperty('video_height', $meta['video']['height'] ?? null);
            $media->setCustomProperty('video_codec', $meta['video']['codec_name'] ?? ($meta['video']['codec'] ?? null));
            $media->setCustomProperty('audio_codec', $meta['audio']['codec_name'] ?? ($meta['audio']['codec'] ?? null));
            $media->setCustomProperty('video_bitrate', $meta['bitrate'] ?? null);
            $media->setCustomProperty('video_filesize', file_exists($absolute) ? filesize($absolute) : null);
            $media->save();

            // Optional: update parent model quick columns if model supports
            try {
                if (method_exists($model, 'update')) {
                    $model->update([
                        'video_path' => $media->getUrl(),
                        'video_duration' => $meta['duration'] ?? null,
                        'video_width' => $meta['video']['width'] ?? null,
                        'video_height' => $meta['video']['height'] ?? null,
                        'video_bitrate' => $meta['bitrate'] ?? null,
                    ]);
                }
            } catch (\Throwable $e) {
                Log::warning('Failed to update parent model quick video columns', ['error' => $e->getMessage()]);
            }
        } else {
            Log::warning('VideoMetadataService returned no metadata', ['media_id' => $media->id]);
        }

        // cleanup temp local copy if created
        if ($tempLocalPath && file_exists($tempLocalPath)) {
            @unlink($tempLocalPath);
        }

        return $media;
    }
}
