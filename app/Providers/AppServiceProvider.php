<?php

namespace App\Providers;

use App\Events\BookCreated;
use App\Events\BookPublished;
use App\Events\BookSubmitted;
use App\Listeners\AnalyticsListener;
use App\Listeners\ModerationListener;
use App\Listeners\NotificationListener;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Schema::defaultStringLength(191);

        Event::listen(BookCreated::class, AnalyticsListener::class);
        Event::listen(BookSubmitted::class, ModerationListener::class);
        Event::listen(BookPublished::class, NotificationListener::class);
    }
}
