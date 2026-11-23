<?php

use App\Models\Live\LiveEvent;
use App\Models\Live\LiveRoom;
use App\Models\Online\UserOnline;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function viewingFixture(bool $living = false): array
{
    $user = User::factory()->create(['role' => 'audience']);
    $room = LiveRoom::factory()->create();
    $event = LiveEvent::factory()->create(['room_id' => $room->id]);

    return [$user, $room, $event, $living];
}

function presencePayload(LiveRoom $room, LiveEvent $event, bool $living): array
{
    return [
        'living' => $living,
        'room_id' => $room->id,
        'event_id' => $event->id,
    ];
}

test('heartbeats during one visit keep a single viewing record', function () {
    [$user, $room, $event] = viewingFixture();
    $payload = presencePayload($room, $event, false);

    $joined = $this->actingAs($user)
        ->postJson('/api/presence/joined', $payload)
        ->assertOk();

    $onlineId = $joined->json();

    foreach (range(1, 6) as $minute) {
        $this->travel($minute)->minutes();
        $this->actingAs($user)->postJson('/api/presence/heartbeat', $payload)->assertOk();
    }

    $record = UserOnline::query()->where('user_id', $user->id)->first();

    expect(UserOnline::query()->where('user_id', $user->id)->count())->toBe(1)
        ->and($record->id)->toBe($onlineId)
        ->and($record->leaving_at)->toBeNull()
        ->and($record->joined_at->eq($record->created_at))->toBeTrue();
});

test('leaving closes the same viewing record', function () {
    [$user, $room, $event] = viewingFixture(true);
    $payload = presencePayload($room, $event, true);

    $onlineId = $this->actingAs($user)->postJson('/api/presence/joined', $payload)->json();

    $this->travel(7)->minutes();
    $this->actingAs($user)->postJson('/api/presence/heartbeat', $payload)->assertOk();
    $this->actingAs($user)->postJson('/api/presence/leaving', ['online_id' => $onlineId])->assertOk();

    $record = UserOnline::find($onlineId);

    expect(UserOnline::count())->toBe(1)
        ->and($record->leaving_at)->not->toBeNull()
        ->and($record->leaving_at->greaterThan($record->joined_at))->toBeTrue()
        ->and($record->joined_at->diffInSeconds($record->leaving_at, true))->toBeGreaterThanOrEqual(7 * 60);

    $this->actingAs($user)->postJson('/api/presence/joined', $payload)->assertOk();

    expect(UserOnline::count())->toBe(2);
});

test('live and playback visits are separate records', function () {
    [$user, $room, $event] = viewingFixture();

    $this->actingAs($user)->postJson('/api/presence/joined', presencePayload($room, $event, true))->assertOk();
    $this->actingAs($user)->postJson('/api/presence/joined', presencePayload($room, $event, false))->assertOk();
    $this->actingAs($user)->postJson('/api/presence/heartbeat', presencePayload($room, $event, true))->assertOk();

    expect(UserOnline::count())->toBe(2);
});

test('stale open sessions close at the last heartbeat', function () {
    [$user, $room, $event] = viewingFixture();
    $payload = presencePayload($room, $event, false);

    $onlineId = $this->actingAs($user)->postJson('/api/presence/joined', $payload)->json();
    $seenAt = now()->subSeconds(UserOnline::STALE_AFTER_SECONDS + 5);

    UserOnline::query()->whereKey($onlineId)->update([
        'updated_at' => $seenAt,
        'created_at' => $seenAt,
        'joined_at' => $seenAt,
    ]);

    $this->artisan('app:clear-online')->assertOk();

    $record = UserOnline::find($onlineId);

    expect($record->leaving_at)->not->toBeNull()
        ->and(abs($record->leaving_at->diffInSeconds($seenAt, false)))->toBeLessThan(1)
        ->and(abs($record->updated_at->diffInSeconds($seenAt, false)))->toBeLessThan(1);
});

test('a recent heartbeat is not closed by the sweeper', function () {
    [$user, $room, $event] = viewingFixture();

    $onlineId = $this->actingAs($user)
        ->postJson('/api/presence/joined', presencePayload($room, $event, false))
        ->json();

    $this->travel(60)->seconds();
    $this->artisan('app:clear-online')->assertOk();

    expect(UserOnline::find($onlineId)->leaving_at)->toBeNull();
});
