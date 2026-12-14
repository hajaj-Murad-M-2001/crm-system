<?php

use App\Enums\DealStage;
use App\Models\Company;
use App\Models\Deal;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->user = User::factory()->create();
    Sanctum::actingAs($this->user);
    $this->company = Company::factory()->create(['user_id' => $this->user->id]);
});

function makeDeal($test, DealStage $stage, float $value): Deal
{
    $deal = Deal::factory()->create([
        'user_id' => $test->user->id,
        'company_id' => $test->company->id,
        'value' => $value,
    ]);
    $deal->stage = $stage;
    $deal->save();

    return $deal;
}

it('summarizes the pipeline by stage', function () {
    makeDeal($this, DealStage::Lead, 100);
    makeDeal($this, DealStage::Lead, 200);

    $response = $this->getJson('/api/reports/pipeline')->assertOk();

    $lead = collect($response->json('data'))->firstWhere('stage', 'lead');
    expect($lead['deals_count'])->toBe(2);
    expect($lead['total_value'])->toBe('300.00');
});

it('calculates the win rate', function () {
    makeDeal($this, DealStage::Won, 1000);
    makeDeal($this, DealStage::Lost, 500);
    makeDeal($this, DealStage::Qualified, 250);

    $this->getJson('/api/reports/conversion')
        ->assertOk()
        ->assertJsonPath('won', 1)
        ->assertJsonPath('lost', 1)
        ->assertJsonPath('win_rate', 50)
        ->assertJsonPath('open_pipeline_value', '250.00');
});

it('ignores other users deals in reports', function () {
    Deal::factory()->create();

    $this->getJson('/api/reports/conversion')->assertOk()->assertJsonPath('open_pipeline_value', '0.00');
});