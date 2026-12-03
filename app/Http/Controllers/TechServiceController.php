<?php

namespace App\Http\Controllers;

use App\Models\TechService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TechServiceController extends Controller
{
    public function index(): View
    {
        $techServices = TechService::latest()->paginate(10);

        return view('tech-services.index', compact('techServices'));
    }

    public function create(): View
    {
        return view('tech-services.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
        ]);

        TechService::create($validated);

        return redirect()->route('tech-services.index')
            ->with('success', 'Tech service created successfully.');
    }

    public function edit($id): View
    {
        $techService = TechService::findOrFail($id);

        return view('tech-services.edit', compact('techService'));
    }

    public function update(Request $request, $id): RedirectResponse
    {
        $techService = TechService::findOrFail($id);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
        ]);

        $techService->update($validated);

        return redirect()->route('tech-services.index')
            ->with('success', 'Tech service updated successfully.');
    }

    public function destroy($id): RedirectResponse
    {
        $techService = TechService::findOrFail($id);

        if ($techService->contractDetails()->exists()) {
            return redirect()->route('tech-services.index')
                ->with('error', 'This tech service cannot be deleted because it is used in a contract.');
        }

        $techService->delete();

        return redirect()->route('tech-services.index')
            ->with('success', 'Tech service deleted successfully.');
    }
}
