<?php

use App\Models\Company;
use App\Models\Deal;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->user = User::factory()->create();
    Sanctum::actingAs($this->user);
    $this->company = Company::factory()->create(['user_id' => $this->user->id]);
});

it('creates a deal in the lead stage', function () {
    $this->postJson('/api/deals', [
        'title' => 'Website', 'value' => 5000, 'company_id' => $this->company->id,
    ])->assertCreated()->assertJsonPath('data.stage', 'lead');
});

it('rejects a company that belongs to another user', function () {
    $foreign = Company::factory()->create();

    $this->postJson('/api/deals', ['title' => 'X', 'company_id' => $foreign->id])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['company_id']);
});

it('lists only my deals', function () {
    Deal::factory()->count(2)->create(['user_id' => $this->user->id, 'company_id' => $this->company->id]);
    Deal::factory()->count(3)->create();

    $this->getJson('/api/deals')->assertOk()->assertJsonCount(2, 'data');
});

it('forbids viewing another user deal', function () {
    $other = Deal::factory()->create();

    $this->getJson("/api/deals/{$other->id}")->assertForbidden();
});

it('blocks deleting a company that has deals', function () {
    Deal::factory()->create(['user_id' => $this->user->id, 'company_id' => $this->company->id]);

    $this->deleteJson("/api/companies/{$this->company->id}")->assertStatus(409);
});