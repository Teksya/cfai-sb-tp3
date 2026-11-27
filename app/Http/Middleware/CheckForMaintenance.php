<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Facades\Auth;
use App\Models\Setting;
use Closure;
use Core\Request;
use Core\Response;

final class CheckForMaintenance
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Setting::get('maintenance') !== '1' || in_array($request->path(), config('maintenance.open_paths'), true) || Auth::isAdmin()) {
            return $next($request);
        }

        if ($request->isApi()) {
            json(['error' => 'Le site est en maintenance. Réessayez dans quelques instants.'], 503);
        }

        return view('errors.maintenance', ['title' => 'Maintenance', 'message' => Setting::get('maintenance_message') ?? ''], 503);
    }
}
