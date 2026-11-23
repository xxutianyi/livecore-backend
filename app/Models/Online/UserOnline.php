<?php

namespace App\Models\Online;

use App\Models\Live\LiveEvent;
use App\Models\Live\LiveRoom;
use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\UniqueConstraintViolationException;

class UserOnline extends Model
{
    use HasUuids;

    /**
     * A viewer is still in the room while heartbeats arrive inside this window.
     * Mobile browsers often throttle timers to about once a minute.
     */
    public const STALE_AFTER_SECONDS = 150;

    protected $fillable = [
        'living',
        'user_id',
        'room_id',
        'event_id',
        'joined_at',
        'leaving_at',
    ];

    protected $casts = [
        'joined_at' => 'datetime',
        'leaving_at' => 'datetime',
        'living' => 'boolean',
    ];

    public static function heartbeat(array $data): UserOnline
    {
        $online = static::openSession($data);

        if ($online) {
            $online->touch();

            return $online;
        }

        try {
            return static::create($data);
        } catch (UniqueConstraintViolationException) {
            $online = static::openSession($data);
            $online?->touch();

            return $online ?? static::create($data);
        }
    }

    public static function openSession(array $data): ?self
    {
        return static::query()
            ->where('user_id', $data['user_id'])
            ->where('event_id', $data['event_id'])
            ->where('living', $data['living'])
            ->whereNull('leaving_at')
            ->latest('joined_at')
            ->latest('id')
            ->first();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(LiveRoom::class, 'room_id');
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(LiveEvent::class, 'event_id');
    }
}
