<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Facades\Log;
use Closure;
use Core\Request;
use Core\Response;
use Throwable;

final class HandleExceptions
{
    // Le détail d'une erreur va dans le journal, jamais à l'écran du visiteur.
    public function handle(Request $request, Closure $next): Response
    {
        try {
            return $next($request);
        } catch (Throwable $exception) {
            Log::error("{class} : {message} ({file}:{line})\n{trace}", [
                'class' => $exception::class,
                'message' => $exception->getMessage(),
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
                'trace' => $exception->getTraceAsString(),
            ]);

            if ($request->isApi()) {
                return Response::json(['error' => 'Une erreur interne est survenue. Réessayez dans quelques instants.'], 500);
            }

            return view('errors.500', ['title' => 'Erreur interne'], 500);
        }
    }
}
