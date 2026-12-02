<?php

declare(strict_types=1);

namespace Kasumi\Laravel;

use Illuminate\Support\ServiceProvider;
use Kasumi\Base36Encoder;
use Kasumi\ChecksumEncoder;
use Kasumi\Encoder;
use Kasumi\Laravel\Console\SaltGenerateCommand;
use Kasumi\Scrambler;

class KasumiServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../../config/kasumi.php', 'kasumi');

        $this->app->singleton(Scrambler::class, function () {
            /** @var array{scramble_salt: int, encoder?: string} $config */
            $config = config('kasumi');

            if (empty($config['scramble_salt'])) {
                throw new \RuntimeException(
                    'KASUMI_SCRAMBLE_SALT is not set. Run: php artisan kasumi:salt:generate'
                );
            }

            $encoder = $this->resolveEncoder($config['encoder'] ?? Base36Encoder::class);

            return Scrambler::fromSalt($config['scramble_salt'], $encoder);
        });

        // The same encoder the Scrambler uses, so an injected Encoder reads what it writes
        $this->app->bind(Encoder::class, function (): Encoder {
            $encoderClass = config('kasumi.encoder') ?? Base36Encoder::class;
            if (! is_string($encoderClass)) {
                throw new \RuntimeException('kasumi.encoder must be a class name.');
            }

            return $this->resolveEncoder($encoderClass);
        });
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../../config/kasumi.php' => config_path('kasumi.php'),
        ], 'kasumi-config');

        if ($this->app->runningInConsole()) {
            $this->commands([SaltGenerateCommand::class]);
        }
    }

    private function resolveEncoder(string $encoderClass): Encoder
    {
        if ($encoderClass === ChecksumEncoder::class) {
            return new ChecksumEncoder(new Base36Encoder);
        }

        $instance = new $encoderClass;

        if (! $instance instanceof Encoder) {
            throw new \RuntimeException(
                "kasumi.encoder [{$encoderClass}] must implement ".Encoder::class.'.'
            );
        }

        return $instance;
    }
}
