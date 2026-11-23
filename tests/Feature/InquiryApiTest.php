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

function ownerAccount(): Accounts
{
    return Accounts::query()->create([
        'name' => 'System Owner',
        'username' => 'owner@example.test',
        'password' => Hash::make('password'),
        'role' => 'owner',
    ]);
}

test('a visitor can submit a sanitized inquiry', function (): void {
    $response = $this->post('/inquiries', [
        'name' => '<b>Juan Dela Cruz</b>',
        'email' => 'JUAN@EXAMPLE.TEST',
        'phone' => '09123456789',
        'subject' => '<script>Pricing</script> Pricing inquiry',
        'message' => 'I would like to know more about <em>pricing</em>.',
    ]);

    $response->assertRedirect(route('home').'#inquiry');

    $this->assertDatabaseHas('inquiries', [
        'name' => 'Juan Dela Cruz',
        'email' => 'juan@example.test',
        'subject' => 'Pricing Pricing inquiry',
        'status' => 'new',
    ]);
});

test('an inquiry requires valid visitor details', function (): void {
    $this->post('/inquiries', ['name' => 'Only a name'])
        ->assertSessionHasErrors(['email', 'message']);
});

test('only an administrator can manage inquiries', function (): void {
    $inquiry = Inquiry::factory()->create();
    $owner = ownerAccount();

    $this->get('/admin/dashboard')->assertRedirect(route('admin.login'));

    $this->actingAs($owner)
        ->patch("/admin/inquiries/{$inquiry->id}", [
            'status' => 'contacted',
            'admin_notes' => '<b>Called</b> and contacted the prospect.',
        ])
        ->assertRedirect(route('admin.dashboard').'#inquiries');

    $this->assertDatabaseHas('inquiries', [
        'id' => $inquiry->id,
        'status' => 'contacted',
    ]);

    $this->actingAs($owner)
        ->delete("/admin/inquiries/{$inquiry->id}")
        ->assertRedirect(route('admin.dashboard').'#inquiries');

    $this->assertDatabaseMissing('inquiries', ['id' => $inquiry->id]);
});
