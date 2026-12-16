<?php

namespace App\Http\Controllers;

use App\Services\Contest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

/**
 * Taken quadrants for the Moon Base Contest map. Briefly cached; every pick
 * is checked again on the server, so a stale map can't double-book a quadrant.
 */
class ContestMapController extends Controller
{
    public function __invoke(Contest $contest): JsonResponse
    {
        $reserved = Cache::remember('contest.reserved', 10, fn () => $contest->reservedQuadrants());

        return response()->json([
            'open' => Contest::openQuadrants(),
            'total' => Contest::totalQuadrants(),
            'reserved' => $reserved,
        ])->header('Cache-Control', 'public, max-age=10');
    }
}
