<?php

namespace App\Support;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Throwable;

class DashboardOrderChanges
{
    public static function version(): ?string
    {
        if (! config('dashboard.events_enabled')) {
            return null;
        }

        $path = config('dashboard.signal_path');

        return File::exists($path) ? File::sharedGet($path) : '';
    }

    public static function publish(): void
    {
        if (! config('dashboard.events_enabled')) {
            return;
        }

        try {
            File::put(config('dashboard.signal_path'), Str::uuid()->toString(), true);
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
