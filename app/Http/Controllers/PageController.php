<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Facades\Auth;
use App\Models\Server;
use Core\Request;
use Core\Response;

final class PageController
{
    public function __construct(private readonly Request $request)
    {
    }

    public function home(): Response
    {
        $servers = Server::all();

        return view('home', [
            'title' => 'Accueil',
            'servers' => $servers,
            'gameCount' => count(array_unique(array_column($servers, 'game'))),
            'datacenterCount' => count(array_unique(array_column($servers, 'datacenter'))),
            'stockCount' => array_sum(array_map(fn (array $server) => max(0, $server['available']), $servers)),
            'minPrice' => $servers === [] ? null : min(array_column($servers, 'price_per_month')),
        ]);
    }

    public function servers(): Response
    {
        return view('servers.index', [
            'title' => 'Serveurs',
            'servers' => Server::all(),
        ]);
    }

    public function server(string $id): Response
    {
        $server = Server::find((int) $id);

        if ($server === null) {
            return $this->notFound();
        }

        return view('servers.show', [
            'title' => $server['name'],
            'server' => $server,
            'loggedIn' => Auth::check(),
        ]);
    }

    public function legalNotice(): Response
    {
        return view('legal.notice', ['title' => 'Mentions légales']);
    }

    public function terms(): Response
    {
        return view('legal.terms', ['title' => 'Conditions générales']);
    }

    public function privacy(): Response
    {
        return view('legal.privacy', ['title' => 'Politique de confidentialité']);
    }

    public function notFound(): Response
    {
        if ($this->request->isApi()) {
            json(['error' => 'Route introuvable.'], 404);
        }

        return view('errors.404', ['title' => 'Page introuvable'], 404);
    }
}
