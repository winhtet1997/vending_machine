<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\Repositories\TransactionRepository;
use App\Request;
use App\Route;
use App\View;

final class PurchasesController
{
    public function __construct(private TransactionRepository $transactions)
    {
    }

    #[Route('GET', '/purchases')]
    public function index(Request $request): void
    {
        Auth::requireLogin();

        $isAdmin = Auth::isAdmin();
        View::render('purchases/index', [
            'title' => $isAdmin ? 'All sales' : 'My purchases',
            'purchases' => $isAdmin
                ? $this->transactions->all()
                : $this->transactions->forUser((int) Auth::id()),
            'showBuyer' => $isAdmin,
        ]);
    }
}
