<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Models\TechService;
use Illuminate\View\View;

class ServiceCatalogController extends Controller
{
    public function index(): View
    {
        return view('service-catalog.index', [
            'servicesCount' => Service::count(),
            'techServicesCount' => TechService::count(),
        ]);
    }
}
