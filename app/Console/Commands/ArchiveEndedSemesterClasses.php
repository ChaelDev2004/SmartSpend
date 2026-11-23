<?php

namespace App\Console\Commands;

use App\Services\ClassSemesterArchiveService;
use Illuminate\Console\Command;

class ArchiveEndedSemesterClasses extends Command
{
    protected $signature = 'classes:archive-ended-semesters';

    protected $description = 'Automatically archive classes whose semester end date has passed (still restorable)';

    public function handle(ClassSemesterArchiveService $service): int
    {
        $archived = $service->archiveEndedSemesters();
        $count = $archived->count();

        $this->info("Auto-archived {$count} class(es) with ended semesters.");

        return self::SUCCESS;
    }
}
