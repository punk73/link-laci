<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PageController extends Controller
{
    public function settings(Request $request): Response
    {
        return Inertia::render('Settings', [
            'counts' => [
                'products' => Product::count(),
                'trash' => Product::onlyTrashed()->count(),
            ],
        ]);
    }

    public function terms(): Response
    {
        return Inertia::render('Legal/Terms');
    }

    public function privacy(): Response
    {
        return Inertia::render('Legal/Privacy');
    }
}
