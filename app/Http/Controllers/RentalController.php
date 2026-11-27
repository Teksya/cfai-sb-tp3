<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Facades\Auth;
use App\Facades\Mail;
use App\Models\AuditLog;
use App\Models\Rental;
use App\Models\Server;
use Core\Request;
use Core\Response;
use DateTimeImmutable;

// Routes protégées par le middleware « auth » : Auth::user() n'est jamais null ici.
final class RentalController
{
    public function __construct(private readonly Request $request)
    {
    }

    public function indexPage(): Response
    {
        $rentals = Rental::forUser(Auth::id());
        $activeRentals = array_filter($rentals, fn (array $rental) => $rental['state'] === 'active');

        return view('rentals.index', [
            'title' => 'Mes locations',
            'rentals' => $rentals,
            'activeCount' => count($activeRentals),
            'totalSpent' => array_sum(array_column($rentals, 'total_price')),
            'nextEndDate' => $activeRentals === [] ? null : min(array_column($activeRentals, 'end_date')),
        ]);
    }

    public function showPage(string $id): Response
    {
        $rental = Rental::find((int) $id, Auth::id());

        if ($rental === null) {
            return view('errors.404', ['title' => 'Page introuvable'], 404);
        }

        return view('rentals.show', [
            'title' => $rental['server_name'],
            'rental' => $rental,
        ]);
    }

    public function index(): Response
    {
        json(['rentals' => Rental::forUser(Auth::id())]);
    }

    public function show(string $id): Response
    {
        $rental = Rental::find((int) $id, Auth::id());

        if ($rental === null) {
            json(['error' => 'Location introuvable.'], 404);
        }

        json(['rental' => $rental]);
    }

    public function cancel(string $id): Response
    {
        $user = Auth::user();
        $rental = Rental::find((int) $id, $user['id']);

        if ($rental === null) {
            json(['error' => 'Location introuvable.'], 404);
        }

        if ($rental['state'] !== 'active') {
            json(['error' => 'Cette location n\'est plus active.'], 409);
        }

        Rental::cancel($rental['id']);
        AuditLog::record($user['id'], 'rental_cancelled', "Location n° {$rental['id']}");
        Mail::send($user['email'], $user['name'], 'Résiliation de votre location', 'cancellation', [
            'name' => $user['name'],
            'serverName' => $rental['server_name'],
        ]);

        json(['redirect' => "/rentals/{$rental['id']}"]);
    }

    public function store(): Response
    {
        $user = Auth::user();
        $data = $this->request->input();
        $serverId = (int) ($data['server_id'] ?? 0);
        $months = (int) ($data['months'] ?? 0);

        if ($months < 1 || $months > 12) {
            json(['error' => 'La durée doit être comprise entre 1 et 12 mois.'], 422);
        }

        $server = Server::find($serverId);

        if ($server === null) {
            json(['error' => 'Serveur introuvable.'], 404);
        }

        $start = new DateTimeImmutable('today');
        $end = Rental::endDate($start, $months);
        $total = round((float) $server['price_per_month'] * $months, 2);

        $rentalId = Rental::create($serverId, $user['id'], $start->format('Y-m-d'), $end->format('Y-m-d'), $total);

        if ($rentalId === null) {
            json(['error' => 'Cette offre est en rupture de stock.'], 409);
        }

        Mail::send($user['email'], $user['name'], 'Confirmation de votre location', 'rental', [
            'name' => $user['name'],
            'serverName' => $server['name'],
            'months' => $months,
            'startDate' => $start->format('d/m/Y'),
            'endDate' => $end->format('d/m/Y'),
            'total' => $total,
        ]);

        json([
            'rental' => [
                'id' => $rentalId,
                'end_date' => $end->format('Y-m-d'),
                'total_price' => $total,
            ],
            'redirect' => '/rentals',
        ], 201);
    }
}
