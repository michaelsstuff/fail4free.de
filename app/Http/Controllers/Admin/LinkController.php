<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Link;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LinkController extends Controller
{
    public function index(): View
    {
        return view('admin.verbindungen.index', [
            'links' => Link::orderBy('sort_order')->orderBy('label')->get(),
        ]);
    }

    /**
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $data['sort_order'] ??= (int) (Link::max('sort_order') + 1);

        Link::create($data);

        return back()->with('status', 'Verbindung angelegt.');
    }

    /**
     * @throws ValidationException
     */
    public function update(Request $request, Link $link): RedirectResponse
    {
        $link->update($this->validated($request));

        return back()->with('status', 'Verbindung aktualisiert.');
    }

    public function destroy(Link $link): RedirectResponse
    {
        $link->delete();

        return back()->with('status', 'Verbindung gelöscht.');
    }

    /**
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'type' => ['required', 'in:teamspeak,discord,other'],
            'label' => ['required', 'string', 'max:255'],
            'value' => ['required', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer'],
        ]);
    }
}
