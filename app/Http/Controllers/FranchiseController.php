<?php

namespace App\Http\Controllers;

use App\Models\Franchise;
use Illuminate\View\View;

class FranchiseController extends Controller
{
    public function show(Franchise $franchise): View
    {
        $franchise->load(['novels' => fn ($query) => $query->withCount('chapters')->latest()]);

        return view('franchises.show', compact('franchise'));
    }
}
