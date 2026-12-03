<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\VisitorAnalytics;
use Illuminate\Http\Request;

/** Halaman Admin: Analitik Pengunjung (halaman terpopuler, menu paling dilihat, pencarian, perangkat, corong checkout). */
class AdminVisitorController extends Controller
{
    public function index(Request $request, VisitorAnalytics $analytics)
    {
        $period = VisitorAnalytics::normalizePeriod($request->query('periode'));

        return view('pages.admin.pengunjung', [
            'data' => $analytics->summary($period),
            'periods' => VisitorAnalytics::PERIODS,
        ]);
    }
}
