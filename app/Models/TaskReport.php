<?php

namespace App\Models;

use Database\Factories\TaskReportFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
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
 * @property float|null $latitude
 * @property float|null $longitude
 * @property float|null $accuracy
 * @property int|null $distance_m
 * @property bool $is_mock_location
 * @property bool $location_flagged
 * @property list<string>|null $photos
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class TaskReport extends Model implements HasMedia
{
    /** @use HasFactory<TaskReportFactory> */
    use HasFactory;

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
        'latitude',
        'longitude',
        'accuracy',
        'distance_m',
        'is_mock_location',
        'location_flagged',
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
            'latitude' => 'float',
            'longitude' => 'float',
            'accuracy' => 'float',
            'distance_m' => 'integer',
            'is_mock_location' => 'boolean',
            'location_flagged' => 'boolean',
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
     * Recompute the report's distance to the task location and flag it
     * when the GPS fix is mocked, missing, or outside the task geofence.
     */
    public function evaluateLocation(Task $task): void
    {
        $this->is_mock_location = (bool) $this->is_mock_location;
        $this->distance_m = null;
        $this->location_flagged = $this->is_mock_location;

        if ($task->location_lat === null || $task->location_lng === null) {
            return;
        }

        if ($this->latitude === null || $this->longitude === null) {
            $this->location_flagged = true;

            return;
        }

        $distance = $task->distanceTo($this->latitude, $this->longitude);
        $this->distance_m = $distance === null ? null : (int) round($distance);

        $threshold = $task->location_radius ?? 1000;
        $this->location_flagged = $this->location_flagged || $this->distance_m > $threshold;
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
