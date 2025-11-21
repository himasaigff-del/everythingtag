<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Image\Enums\Fit;

class Blog extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia;

    protected $fillable = [
        'user_id',
        'title',
        'slug',
        'content',
        'published','image', 'video_path', /* other fields... */
        'video_mime','video_filesize','video_width','video_height',
        'video_duration','video_codec','audio_codec','video_bitrate','video_metadata',
    ];
    protected $casts = [
        'published' => 'boolean',
        'published_at' => 'datetime',
        'video_filesize' => 'integer',
        'video_width' => 'integer',
        'video_height' => 'integer',
        'video_duration' => 'float',
        'video_bitrate' => 'integer',
        'video_metadata' => 'array',
    ];
    
    

    /**
     * Define collection for additional images
     */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('additional_images')
            ->useDisk('public')
            ->withResponsiveImages();

        // New collection for videos
        $this->addMediaCollection('videos')
             ->acceptsFile(function ($file) {
                 return in_array($file->mimeType, [
                     'video/mp4', 'video/mpeg', 'video/ogg', 'video/webm'
                 ]);
             })
             ->singleFile(); // ensure only one video per blog
    }

    /**
     * Define conversions (thumbnail, medium, large)
     */
    public function registerMediaConversions(?Media $media = null): void
{
    

    $this->addMediaConversion('thumb')
        ->fit(Fit::Crop, 300, 300)   // Capitalized enum value
        ->nonQueued();

    $this->addMediaConversion('medium')
        ->fit(Fit::Max, 800, 800)
        ->nonQueued();

    $this->addMediaConversion('large')
        ->fit(Fit::FillMax, 1600, 1600)
        ->nonQueued();
}


    /**
     * Relationship to media (helper)
     */
    public function additionalImages()
    {
        return $this->media()->where('collection_name', 'additional_images');
    }

    public function getRouteKeyName()
    {
        return 'slug';
    }

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class);
    }
}
