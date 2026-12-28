<?php

namespace App\Http\Middleware;

use App\Models\Area;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;

/** Shows the site in the language the visitor picked. Runs before routing, so error pages follow it too. */
class SetLocale
{
    public const LANGUAGES = ['en', 'bn'];

    public function handle(Request $request, Closure $next)
    {
        $lang = $request->cookie('lang');

        app()->setLocale(in_array($lang, self::LANGUAGES, true) ? $lang : 'en');

        if (app()->getLocale() === 'bn' && $names = Area::newNames()) {
            app('translator')->addLines(collect($names)->mapWithKeys(fn ($bn, $name) => ["*.$name" => $bn])->all(), 'bn');
            View::share('areaNames', $names);
        }

        return $next($request);
    }
}
