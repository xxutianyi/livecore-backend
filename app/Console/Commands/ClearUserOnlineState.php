<?php

namespace App\Console\Commands;

use App\Models\Online\UserOnline;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('app:clear-online')]
#[Description('清除掉线用户在线状态')]
class ClearUserOnlineState extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): void
    {
        DB::table('user_onlines')
            ->whereNull('leaving_at')
            ->where('updated_at', '<', now()->subSeconds(UserOnline::STALE_AFTER_SECONDS))
            ->update(['leaving_at' => DB::raw('updated_at')]);
    }
}
