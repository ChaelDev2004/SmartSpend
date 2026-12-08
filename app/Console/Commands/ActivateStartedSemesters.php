<?php

namespace App\Console\Commands;

use App\Models\AcademicSemester;
use Illuminate\Console\Command;

class ActivateStartedSemesters extends Command
{
    protected $signature = 'academic:activate-semesters';

    protected $description = 'Set semester open/closed status from their start and end dates';

    public function handle(): int
    {
        $count = AcademicSemester::activateDue();

        $this->info($count === 0
            ? 'No semesters needed activating.'
            : "Activated {$count} semester(s) that started today or earlier.");

        return self::SUCCESS;
    }
}
