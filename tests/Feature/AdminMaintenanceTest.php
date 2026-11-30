<?php

use App\Models\Accounts;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Schema::create('maintenance', function (Blueprint $table): void {
        $table->increments('maintenance_id');
        $table->integer('complaint_id')->nullable()->unique();
        $table->string('priority');
        $table->string('maintenance_status');
        $table->string('assigned_to')->nullable();
        $table->dateTime('scheduled_at')->nullable();
        $table->dateTime('started_at')->nullable();
        $table->dateTime('completed_at')->nullable();
        $table->decimal('estimated_cost', 10, 2)->default(0);
        $table->decimal('actual_cost', 10, 2)->default(0);
        $table->text('admin_notes')->nullable();
        $table->timestamps();
    });
});

test('creates a standalone completed maintenance record for an administrator', function (): void {
    $admin = new Accounts([
        'name' => 'Property Owner',
        'username' => 'owner@example.test',
        'role' => 'owner',
    ]);

    $response = $this->actingAs($admin)->post(route('admin.maintenance.store'), [
        'priority' => 'high',
        'maintenance_status' => 'completed',
        'assigned_to' => 'Reliable Repairs',
        'scheduled_at' => '2026-11-30T14:30',
        'estimated_cost' => '1400.00',
        'actual_cost' => '1250.50',
        'admin_notes' => 'Replaced the faulty water valve.',
    ]);

    $response
        ->assertRedirect(route('admin.dashboard').'#maintenance')
        ->assertSessionHas('success', 'Maintenance record created.');
    $this->assertDatabaseHas('maintenance', [
        'complaint_id' => null,
        'priority' => 'high',
        'maintenance_status' => 'completed',
        'assigned_to' => 'Reliable Repairs',
        'actual_cost' => 1250.50,
    ]);

    expect(DB::table('maintenance')->whereNull('complaint_id')->value('completed_at'))->not->toBeNull();
});
