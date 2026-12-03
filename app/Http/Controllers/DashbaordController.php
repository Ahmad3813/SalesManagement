<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoredashbaordRequest;
use App\Http\Requests\UpdatedashbaordRequest;
use App\Models\Company;
use App\Models\Contract;
use App\Models\dashbaord;
use App\Models\User;
use Illuminate\View\View;

class DashbaordController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        return view('dashboard.index', [
            'totalUsers' => User::count(),
            'totalCompanies' => Company::count(),
            'totalContracts' => Contract::count(),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoredashbaordRequest $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(dashbaord $dashbaord)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(dashbaord $dashbaord)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdatedashbaordRequest $request, dashbaord $dashbaord)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(dashbaord $dashbaord)
    {
        //
    }
}
