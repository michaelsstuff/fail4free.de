<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GameServer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class GameServerController extends Controller
{
    public function index(): View
    {
        return view('admin.server.index', [
            'gameServers' => GameServer::orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    /**
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $data['sort_order'] ??= (int) (GameServer::max('sort_order') + 1);
        $data['is_active'] = $request->boolean('is_active');

        GameServer::create($data);

        return back()->with('status', 'Server angelegt.');
    }

    /**
     * @throws ValidationException
     */
    public function update(Request $request, GameServer $gameServer): RedirectResponse
    {
        $data = $this->validated($request);
        $data['is_active'] = $request->boolean('is_active');

        $gameServer->update($data);

        return back()->with('status', 'Server aktualisiert.');
    }

    public function destroy(GameServer $gameServer): RedirectResponse
    {
        $gameServer->delete();

        return back()->with('status', 'Server gelöscht.');
    }

    /**
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'game' => ['required', 'string', 'max:255'],
            'host' => ['required', 'string', 'max:255'],
            'port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'password' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
            'sort_order' => ['nullable', 'integer'],
        ]);
    }
}
