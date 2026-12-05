<?php

namespace App\Console\Commands;

use App\Services\ClassSemesterArchiveService;
use Illuminate\Console\Command;

class ArchiveEndedSemesterClasses extends Command
{
    protected $signature = 'classes:archive-ended-semesters';

    protected $description = 'Automatically archive classes when semester end date has passed (still restorable)';

    public function handle(ClassSemesterArchiveService $service): int
    {
        $archived = $service->archiveEndedSemesters();
        $count = $archived->count();

        if ($count === 0) {
            $this->info('No classes needed auto-archiving.');
        } else {
            $this->info("Auto-archived {$count} class(es) with ended semesters.");
            foreach ($archived as $class) {
                $this->line(" - #{$class->id} {$class->name}");
            }
        }

        return self::SUCCESS;
    }
}
