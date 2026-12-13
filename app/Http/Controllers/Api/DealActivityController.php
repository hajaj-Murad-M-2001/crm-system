<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreActivityRequest;
use App\Models\Deal;
use Illuminate\Http\JsonResponse;

class DealActivityController extends Controller
{
    public function store(StoreActivityRequest $request, Deal $deal): JsonResponse
    {
        $this->authorize('update', $deal);

        $activity = $deal->activities()->make($request->validated());
        $activity->user_id = $request->user()->id;
        $activity->save();

        return response()->json([
            'data' => [
                'id' => $activity->id,
                'type' => $activity->type,
                'body' => $activity->body,
                'created_at' => $activity->created_at,
            ],
        ], 201);
    }
}