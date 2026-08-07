<?php

namespace App\Http\Controllers;

use App\Models\GameServer;
use App\Models\Link;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        return view('dashboard', [
            'links' => Link::orderBy('sort_order')->orderBy('label')->get(),
            'gameServersByGame' => GameServer::where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get()
                ->groupBy('game'),
        ]);
    }
}
