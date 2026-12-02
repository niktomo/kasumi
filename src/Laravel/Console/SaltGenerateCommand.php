<?php

declare(strict_types=1);

namespace Kasumi\Laravel\Console;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;

class SaltGenerateCommand extends Command
{
    protected $signature = 'kasumi:salt:generate
                            {--show : Display the salt instead of writing to .env}
                            {--force : Overwrite an existing salt without confirmation}';

    protected $description = 'Generate a new Kasumi scramble salt and write it to .env';

    public function handle(): int
    {
        $salt = random_int(1, 0xFFFFFFFF) | 1;

        if ($this->option('show')) {
            $this->line('KASUMI_SCRAMBLE_SALT='.$salt);

            return self::SUCCESS;
        }

        $files = $this->laravel->make(Filesystem::class);
        $envPath = $this->laravel->basePath('.env');

        if (! $files->exists($envPath)) {
            $this->error('.env file not found: '.$envPath);

            return self::FAILURE;
        }

        $current = $files->get($envPath);

        if (EnvFile::hasSalt($current)) {
            $this->warn('WARNING: Changing the salt will invalidate all existing scrambled values.');

            if (! $this->option('force') && ! $this->confirm('KASUMI_SCRAMBLE_SALT already exists in .env. Overwrite?')) {
                $this->info('Aborted.');

                return self::SUCCESS;
            }
        }

        $files->put($envPath, EnvFile::withSalt($current, $salt));

        $this->info('KASUMI_SCRAMBLE_SALT set successfully.');

        return self::SUCCESS;
    }
}
