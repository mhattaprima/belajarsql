<?php

namespace App\Providers;

use App\Contracts\CurriculumRepositoryInterface;
use App\Contracts\ProgressRepositoryInterface;
use App\Contracts\ResultComparatorInterface;
use App\Contracts\SandboxExecutorInterface;
use App\Contracts\SqlGuardInterface;
use App\Repositories\EloquentCurriculumRepository;
use App\Repositories\EloquentProgressRepository;
use App\Services\Grading\DmlQueryGradingStrategy;
use App\Services\Grading\ExplainGradingStrategy;
use App\Services\Grading\GradingStrategyRegistry;
use App\Services\Grading\QuizGradingStrategy;
use App\Services\Grading\ReadQueryGradingStrategy;
use App\Services\Sql\MySqlGuardService;
use App\Services\Sql\MySqlSandboxExecutor;
use App\Services\Sql\SqlResultComparator;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(SqlGuardInterface::class, MySqlGuardService::class);
        $this->app->singleton(SandboxExecutorInterface::class, MySqlSandboxExecutor::class);
        $this->app->singleton(ResultComparatorInterface::class, SqlResultComparator::class);

        $this->app->bind(CurriculumRepositoryInterface::class, EloquentCurriculumRepository::class);
        $this->app->bind(ProgressRepositoryInterface::class, EloquentProgressRepository::class);

        $this->app->singleton(GradingStrategyRegistry::class, function ($app): GradingStrategyRegistry {
            return new GradingStrategyRegistry([
                $app->make(ReadQueryGradingStrategy::class),
                $app->make(DmlQueryGradingStrategy::class),
                $app->make(ExplainGradingStrategy::class),
                $app->make(QuizGradingStrategy::class),
            ]);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (config('app.env') === 'production' && str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }
    }
}
