<?php

namespace App\Http\Controllers\Api;

use App\Enums\DealStage;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDealRequest;
use App\Http\Requests\UpdateDealStageRequest;
use App\Http\Resources\DealResource;
use App\Models\Deal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

class DealController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $deals = $request->user()->deals()
            ->with(['company', 'contact'])
            ->when($request->stage, fn ($q, $s) => $q->where('stage', $s))
            ->when($request->company_id, fn ($q, $id) => $q->where('company_id', $id))
            ->when($request->min_value, fn ($q, $v) => $q->where('value', '>=', $v))
            ->latest()
            ->paginate(15);

        return DealResource::collection($deals);
    }

    public function store(StoreDealRequest $request): JsonResponse
    {
        $deal = $request->user()->deals()->create($request->validated())->refresh();

        return (new DealResource($deal->load(['company', 'contact'])))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Deal $deal): DealResource
    {
        $this->authorize('view', $deal);

        return new DealResource($deal->load(['company', 'contact', 'activities']));
    }

    public function update(StoreDealRequest $request, Deal $deal): DealResource
    {
        $this->authorize('update', $deal);

        $deal->update($request->validated());

        return new DealResource($deal->load(['company', 'contact']));
    }

    public function updateStage(UpdateDealStageRequest $request, Deal $deal): DealResource
    {
        $this->authorize('update', $deal);

        $next = DealStage::from($request->validated('stage'));

        if (! $deal->stage->canTransitionTo($next)) {
            throw ValidationException::withMessages([
                'stage' => "Cannot move a deal from {$deal->stage->value} to {$next->value}.",
            ]);
        }

        $deal->stage = $next;
        $deal->save();

        return new DealResource($deal->load(['company', 'contact']));
    }

    public function destroy(Deal $deal): Response
    {
        $this->authorize('delete', $deal);

        $deal->delete();

        return response()->noContent();
    }
}