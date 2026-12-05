<?php

namespace App\Providers;

use App\Models\Course;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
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
        // Admin can manage any course; a regular user only the courses they own.
        Gate::define('manage-course', function (User $user, Course $course) {
            return $user->isAdmin()
                || $user->id === $course->user_id;
        });
    }
}
