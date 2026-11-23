<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        $duplicates = DB::table('user_onlines')
            ->select('user_id', 'event_id', 'living')
            ->whereNull('leaving_at')
            ->groupBy('user_id', 'event_id', 'living')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        foreach ($duplicates as $group) {
            $ids = DB::table('user_onlines')
                ->where('user_id', $group->user_id)
                ->where('event_id', $group->event_id)
                ->where('living', $group->living)
                ->whereNull('leaving_at')
                ->orderByDesc('joined_at')
                ->orderByDesc('id')
                ->pluck('id');

            $ids->shift();

            if ($ids->isNotEmpty()) {
                DB::table('user_onlines')
                    ->whereIn('id', $ids)
                    ->update(['leaving_at' => DB::raw('updated_at')]);
            }
        }

        $concurrently = DB::getDriverName() === 'pgsql' ? ' CONCURRENTLY' : '';

        DB::statement(
            "CREATE UNIQUE INDEX{$concurrently} IF NOT EXISTS user_onlines_one_open_session ON user_onlines (user_id, event_id, living) WHERE leaving_at IS NULL"
        );
    }

    public function down(): void
    {
        $concurrently = DB::getDriverName() === 'pgsql' ? ' CONCURRENTLY' : '';

        DB::statement("DROP INDEX{$concurrently} IF EXISTS user_onlines_one_open_session");
    }
};
