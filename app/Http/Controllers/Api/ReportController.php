<?php

namespace App\Http\Controllers\Api;

use App\Enums\DealStage;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function pipeline(Request $request): JsonResponse
    {
        $rows = $request->user()->deals()
            ->select('stage', DB::raw('COUNT(*) as deals_count'), DB::raw('SUM(value) as total_value'))
            ->groupBy('stage')
            ->get()
            ->keyBy(fn ($row) => $row->stage->value);

        $data = collect(DealStage::cases())->map(fn (DealStage $stage) => [
            'stage' => $stage->value,
            'deals_count' => (int) ($rows[$stage->value]->deals_count ?? 0),
            'total_value' => number_format((float) ($rows[$stage->value]->total_value ?? 0), 2, '.', ''),
        ]);

        return response()->json(['data' => $data]);
    }

    public function conversion(Request $request): JsonResponse
    {
        $counts = $request->user()->deals()
            ->whereIn('stage', [DealStage::Won->value, DealStage::Lost->value])
            ->select('stage', DB::raw('COUNT(*) as c'), DB::raw('SUM(value) as v'))
            ->groupBy('stage')
            ->get()
            ->keyBy(fn ($row) => $row->stage->value);

        $won = (int) ($counts[DealStage::Won->value]->c ?? 0);
        $lost = (int) ($counts[DealStage::Lost->value]->c ?? 0);
        $closed = $won + $lost;

        $open = $request->user()->deals()
            ->whereNotIn('stage', [DealStage::Won->value, DealStage::Lost->value])
            ->sum('value');

        return response()->json([
            'won' => $won,
            'lost' => $lost,
            'win_rate' => $closed > 0 ? round($won / $closed * 100, 1) : 0,
            'won_value' => number_format((float) ($counts[DealStage::Won->value]->v ?? 0), 2, '.', ''),
            'open_pipeline_value' => number_format((float) $open, 2, '.', ''),
        ]);
    }
}




