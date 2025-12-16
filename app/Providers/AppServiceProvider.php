<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Models\Group;
use App\Models\File;
use App\Policies\GroupPolicy;
use App\Policies\GroupFilePolicy;
use Illuminate\Support\Facades\Gate;

class AppServiceProvider extends ServiceProvider
{
    public $policies = [
        Group::class => GroupPolicy::class,
        File::class => GroupFilePolicy::class,
    ];

    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->registerPolicies();
    }

    private function registerPolicies(): void
    {
        foreach ($this->policies as $model => $policy) {
            Gate::policy($model, $policy);
        }
    }
}
