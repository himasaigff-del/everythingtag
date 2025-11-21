<?php
namespace App\Jobs;
use App\Services\VideoMetadataService;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessVideoMetadata implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    public int $tries = 3;
    public int $timeout = 120;
    protected int $mediaId;
    public function __construct($mediaOrId) { $this->mediaId = $mediaOrId instanceof Media ? $mediaOrId->id : (int)$mediaOrId; }
    public function handle(VideoMetadataService $svc)
    {
        $media = Media::find($this->mediaId);
        if (! $media) { Log::warning('ProcessVideoMetadata: media not found', ['media_id'=>$this->mediaId]); return; }
        $path = $media->getPath();
        if (empty($path) || ! file_exists($path)) { Log::warning('ProcessVideoMetadata: file not local', ['media_id'=>$media->id,'path'=>$path]); return; }
        $meta = $svc->probe($path);
        if (! $meta) { Log::warning('ProcessVideoMetadata: no metadata', ['media_id'=>$media->id,'path'=>$path]); return; }
        try {
            $media->setCustomProperty('video_metadata', $meta['raw'] ?? $meta);
            $media->setCustomProperty('video_duration', $meta['duration'] ?? null);
            $media->setCustomProperty('video_width', $meta['video']['width'] ?? null);
            $media->setCustomProperty('video_height', $meta['video']['height'] ?? null);
            $media->setCustomProperty('video_codec', $meta['video']['codec_name'] ?? ($meta['video']['codec'] ?? null));
            $media->setCustomProperty('audio_codec', $meta['audio']['codec_name'] ?? ($meta['audio']['codec'] ?? null));
            $media->setCustomProperty('video_bitrate', $meta['bitrate'] ?? null);
            $media->save();
            try {
                $model = $media->model;
                if ($model && method_exists($model,'update')) {
                    $model->update(['video_path'=>$media->getUrl(),'video_duration'=>$media->getCustomProperty('video_duration'),'video_width'=>$media->getCustomProperty('video_width'),'video_height'=>$media->getCustomProperty('video_height')]);
                }
            } catch (\Throwable $e) {
                Log::warning('ProcessVideoMetadata: update model failed', ['media_id'=>$media->id,'error'=>$e->getMessage()]);
            }
        } catch (\Throwable $e) {
            Log::error('ProcessVideoMetadata: exception', ['media_id'=>$this->mediaId,'error'=>$e->getMessage()]);
            throw $e;
        }
    }
}
