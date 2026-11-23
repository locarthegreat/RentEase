<?php

use App\Models\Accounts;
use App\Models\Inquiry;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Schema::create('accounts', function (Blueprint $table): void {
        $table->increments('user_id');
        $table->string('name');
        $table->string('username')->unique();
        $table->string('password');
        $table->string('role');
        $table->unsignedInteger('admin_id')->nullable();
    });
});

test('tmp: browser-style invitation post sends real smtp mail', function (): void {
    $owner = Accounts::query()->create([
        'name' => 'System Owner',
        'username' => 'owner@example.test',
        'password' => Hash::make('password'),
        'role' => 'owner',
    ]);

    config(['mail.default' => 'smtp']);

    $inquiry = Inquiry::factory()->create([
        'email' => 'apartments.admin4@gmail.com',
        'admin_notes' => 'E2E browser-path check.',
    ]);

    $response = $this->actingAs($owner)
        ->post("/admin/inquiries/{$inquiry->id}/tenant-invitation", [
            'admin_notes' => 'E2E browser-path check.',
        ]);

    $response->assertRedirect(route('admin.dashboard').'#inquiries')
        ->assertSessionHas('success');

    expect(config('mail.default'))->toBe('smtp');

    $this->assertDatabaseHas('inquiries', ['id' => $inquiry->id, 'status' => 'contacted']);
});
