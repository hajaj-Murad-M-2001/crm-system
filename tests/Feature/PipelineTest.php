<?php

use App\Enums\DealStage;
use App\Models\Company;
use App\Models\Deal;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->user = User::factory()->create();
    Sanctum::actingAs($this->user);
    $company = Company::factory()->create(['user_id' => $this->user->id]);
    $this->deal = Deal::factory()->create(['user_id' => $this->user->id, 'company_id' => $company->id]);
});

it('moves a deal through the pipeline', function () {
    foreach (['qualified', 'proposal', 'negotiation', 'won'] as $stage) {
        $this->patchJson("/api/deals/{$this->deal->id}/stage", ['stage' => $stage])
            ->assertOk()->assertJsonPath('data.stage', $stage);
    }
});

it('rejects skipping stages', function () {
    $this->patchJson("/api/deals/{$this->deal->id}/stage", ['stage' => 'won'])
        ->assertUnprocessable()->assertJsonValidationErrors(['stage']);
});

it('does not reopen a closed deal', function () {
    $this->deal->stage = DealStage::Lost;
    $this->deal->save();

    $this->patchJson("/api/deals/{$this->deal->id}/stage", ['stage' => 'lead'])
        ->assertUnprocessable();
});

it('forbids changing the stage of another user deal', function () {
    $other = Deal::factory()->create();

    $this->patchJson("/api/deals/{$other->id}/stage", ['stage' => 'qualified'])->assertForbidden();
});

it('records an activity on a deal', function () {
    $this->postJson("/api/deals/{$this->deal->id}/activities", ['type' => 'call', 'body' => 'Intro call'])
        ->assertCreated()->assertJsonPath('data.type', 'call');
});