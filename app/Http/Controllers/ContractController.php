<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Contract;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContractController extends Controller
{
    public function index(): View
    {
        $contracts = Contract::with(['company', 'user'])
            ->withCount(['contractDetails', 'contractNotes'])
            ->latest()
            ->paginate(9);

        return view('contracts.index', compact('contracts'));
    }

    public function create(): View
    {
        $users = User::orderBy('name')->get();
        $companies = Company::orderBy('name')->get();

        return view('contracts.create', compact('users', 'companies'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->rules());

        Contract::create($validated);

        return redirect()->route('contracts.index')
            ->with('success', 'Contract created successfully.');
    }

    public function show($id): View
    {
        $contract = Contract::with([
            'company',
            'user',
            'contractDetails.item',
            'contractNotes',
        ])->findOrFail($id);

        return view('contracts.show', compact('contract'));
    }

    public function edit($id): View
    {
        $contract = Contract::findOrFail($id);
        $users = User::orderBy('name')->get();
        $companies = Company::orderBy('name')->get();

        return view('contracts.edit', compact('contract', 'users', 'companies'));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $contract = Contract::findOrFail($id);
        $contract->update($request->validate($this->rules()));

        return redirect()->route('contracts.index')
            ->with('success', 'Contract updated successfully.');
    }

    public function destroy($id): RedirectResponse
    {
        $contract = Contract::findOrFail($id);
        $contract->delete();

        return redirect()->route('contracts.index')
            ->with('success', 'Contract deleted successfully.');
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function rules(): array
    {
        return [
            'type' => ['required', 'string', 'in:service,tech'],
            'final_price' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'status' => ['required', 'string', 'in:pending,completed,cancelled'],
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'company_id' => ['required', 'integer', 'exists:companies,id'],
        ];
    }
}
