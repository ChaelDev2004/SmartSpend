<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\File;

class MakeService extends Command
{
    protected $signature = 'make:service {name}';
    protected $description = 'Create a new Service class';

    public function handle()
    {
        $name = $this->argument('name');
        $className = Str::studly($name);
        $path = app_path("Services/{$className}.php");

        if (File::exists($path)) {
            $this->error('Service already exists!');
            return;
        }

        File::ensureDirectoryExists(app_path('Services'));

        File::put($path, $this->getTemplate($className));

        $this->info("Service {$className} created successfully.");
    }

    protected function getTemplate($className)
    {
        return <<<PHP
<?php

namespace App\Services;

class {$className}
{
    //
}
PHP;
    }
}
