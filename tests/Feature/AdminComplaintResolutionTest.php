<?php

use App\Models\Accounts;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

test('persists a complaint resolution', function (): void {
    Schema::create('complaints', function (Blueprint $table): void {
        $table->increments('complaint_id');
        $table->string('status');
        $table->dateTime('fixed_at')->nullable();
    });

    DB::table('complaints')->insert([
        'complaint_id' => 17,
        'status' => 'pending',
        'fixed_at' => null,
    ]);

    $admin = new Accounts([
        'name' => 'Property Owner',
        'username' => 'owner@example.test',
        'role' => 'owner',
    ]);

    $response = $this->actingAs($admin)
        ->patch(route('admin.complaints.resolved', 17));

    $response
        ->assertRedirect(route('admin.dashboard').'#complaints')
        ->assertSessionHas('success', 'Complaint marked as resolved.');

    $this->assertDatabaseHas('complaints', [
        'complaint_id' => 17,
        'status' => 'resolved',
    ]);

    expect(DB::table('complaints')->where('complaint_id', 17)->value('fixed_at'))->not->toBeNull();
});
