<?php

namespace App\Http\Controllers;

use App\Services\VisitTracker;
use Illuminate\Http\Request;

/** Menerima kata kunci pencarian yang diketik pengunjung di Katalog (pencarian berjalan di browser, bukan lewat URL). */
class TrackController extends Controller
{
    public function search(Request $request, VisitTracker $tracker)
    {
        $keyword = VisitTracker::cleanKeyword($request->input('keyword'));

        if ($keyword && VisitTracker::shouldTrack($request)) {
            $tracker->record($request, 'search', ['page' => 'Katalog Menu', 'keyword' => $keyword]);
        }

        return response()->noContent();
    }
}
