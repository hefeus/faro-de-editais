<?php

namespace App\Models;

use App\Enums\SyncRunStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property SyncRunStatus $status
 * @property CarbonImmutable $window_start
 * @property CarbonImmutable $window_end
 * @property int $fetched
 * @property int $skipped
 * @property string|null $error
 * @property CarbonImmutable $started_at
 * @property CarbonImmutable|null $finished_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['status', 'window_start', 'window_end', 'fetched', 'skipped', 'error', 'started_at', 'finished_at'])]
class SyncRun extends Model
{
    public static function lastSucceededAt(): ?CarbonImmutable
    {
        return static::query()
            ->where('status', SyncRunStatus::Succeeded)
            ->latest('finished_at')
            ->first(['finished_at'])
            ?->finished_at;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => SyncRunStatus::class,
            'window_start' => 'immutable_date',
            'window_end' => 'immutable_date',
            'fetched' => 'integer',
            'skipped' => 'integer',
            'started_at' => 'immutable_datetime',
            'finished_at' => 'immutable_datetime',
        ];
    }
}
