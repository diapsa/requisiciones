<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Balances\ListPendingBalances;
use Illuminate\Container\Attributes\CurrentUser;
use Inertia\Inertia;
use Inertia\Response;

class BalanceController extends Controller
{
    /**
     * Advances the manager still has to deposit and balances ready to settle.
     */
    public function index(#[CurrentUser] User $user, ListPendingBalances $listPendingBalances): Response
    {
        return Inertia::render('balances/index', $listPendingBalances->handle($user));
    }
}
