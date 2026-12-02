<?php

declare(strict_types=1);

namespace Kasumi\Laravel;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use Kasumi\Base36Encoder;
use Kasumi\ChecksumEncoder;
use Kasumi\Encoder;
use Kasumi\Laravel\Console\SaltGenerateCommand;
use Kasumi\Scrambler;

class KasumiServiceProvider extends ServiceProvider
{
    #[\Override]
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../../config/kasumi.php', 'kasumi');

        // Decorators such as ChecksumEncoder wrap the default Base36Encoder.
        $this->app->when(ChecksumEncoder::class)->needs(Encoder::class)->give(Base36Encoder::class);

        $this->app->singleton(Encoder::class, static function (Application $app): Encoder {
            $encoderClass = KasumiConfig::encoderClass(
                $app->make(Repository::class)->get('kasumi.encoder', Base36Encoder::class)
            );

            return $app->make($encoderClass);
        });

        $this->app->singleton(Scrambler::class, static function (Application $app): Scrambler {
            $salt = KasumiConfig::salt($app->make(Repository::class)->get('kasumi.scramble_salt'));

            return Scrambler::fromSalt($salt, $app->make(Encoder::class));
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
}
