<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * @property int $id
 * @property int $task_id
 * @property int $employee_id
 * @property string $description
 * @property list<string>|null $photos
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class TaskReport extends Model implements HasMedia
{
    use InteractsWithMedia;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'task_id',
        'employee_id',
        'description',
    ];

    /**
     * The attributes that should be appended to the model's array form.
     *
     * @var list<string>
     */
    protected $appends = ['photo_urls', 'photo_thumbnails', 'photo_ids', 'audio_urls', 'audio_ids'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'photos' => 'array',
        ];
    }

    /**
     * Register the media collections and conversions for report photos.
     */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('photos');
        $this->addMediaCollection('audios');
    }

    /**
     * Register media conversions.
     */
    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->fit(Fit::Crop, 400, 400);
    }

    /**
     * Public URLs for the report's photos.
     *
     * @return list<string>
     */
    public function getPhotoUrlsAttribute(): array
    {
        $urls = $this->getMedia('photos')
            ->map(fn (Media $media) => $media->getUrl())
            ->all();

        if ($urls !== []) {
            return $urls;
        }

        return collect($this->photos ?? [])
            ->map(fn (string $path) => Storage::disk('public')->url($path))
            ->all();
    }

    /**
     * Thumbnail URLs for the report's photos.
     *
     * @return list<string>
     */
    public function getPhotoThumbnailsAttribute(): array
    {
        $urls = $this->getMedia('photos')
            ->map(fn (Media $media) => $media->hasGeneratedConversion('thumb')
                ? $media->getUrl('thumb')
                : $media->getUrl())
            ->all();

        if ($urls !== []) {
            return $urls;
        }

        return $this->photo_urls;
    }

    /**
     * Media IDs for the report's photos, aligned with photo_urls.
     *
     * @return list<int>
     */
    public function getPhotoIdsAttribute(): array
    {
        return $this->getMedia('photos')->pluck('id')->all();
    }

    /**
     * Public URLs for the report's audio recordings.
     *
     * @return list<string>
     */
    public function getAudioUrlsAttribute(): array
    {
        return $this->getMedia('audios')
            ->map(fn (Media $media) => $media->getUrl())
            ->all();
    }

    /**
     * Media IDs for the report's audio recordings, aligned with audio_urls.
     *
     * @return list<int>
     */
    public function getAudioIdsAttribute(): array
    {
        return $this->getMedia('audios')->pluck('id')->all();
    }

    /**
     * The task this report belongs to.
     */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    /**
     * The employee who submitted this report.
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
