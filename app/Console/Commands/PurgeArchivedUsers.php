<?php

namespace App\Console\Commands;

use App\Services\UserArchiveService;
use Illuminate\Console\Command;

class PurgeArchivedUsers extends Command
{
    protected $signature = 'users:purge-archived';

    protected $description = 'Permanently delete users that have been in archive longer than configured days';

    public function handle(): int
    {
        $count = UserArchiveService::purgeExpired();
        $this->info("Purged {$count} archived user(s).");

        return self::SUCCESS;
    }
}
