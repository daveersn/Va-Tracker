<?php

namespace App\Http\Controllers;

use App\Models\Instrument;
use App\Models\Plan;
use App\Services\PortfolioOverview;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PortfolioController extends Controller
{
    public function overview(Request $request, PortfolioOverview $portfolio): View
    {
        return view('dashboard', $portfolio->forUser($request->user()));
    }

    public function plans(Request $request, PortfolioOverview $portfolio): View
    {
        return view('plans.index', [
            ...$portfolio->forUser($request->user()),
            'closedPlans' => Plan::query()->whereBelongsTo($request->user())->where('status', 'closed')
                ->with(['instrument', 'latestInvestment', 'latestSale'])->orderByDesc('closed_period')->orderByDesc('id')->get(),
        ]);
    }

    public function instruments(): View
    {
        return view('instruments.index', [
            'instruments' => Instrument::query()->orderBy('ticker')->get(),
        ]);
    }
}
