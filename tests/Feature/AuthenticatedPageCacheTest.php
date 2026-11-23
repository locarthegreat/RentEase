<?php

use App\Models\Accounts;

test('tenant and admin routes do not cache unauthenticated redirects', function (string $path, string $loginRoute): void {
    $response = $this->get($path);

    $response->assertRedirect(route($loginRoute));
    expect($response->headers->get('Cache-Control'))->toContain('no-store')->toContain('no-cache');
    $response->assertHeader('Pragma', 'no-cache');
    $response->assertHeader('Expires', '0');
})->with([
    'tenant pages' => ['/tenant/dashboard', 'login'],
    'admin pages' => ['/admin/dashboard', 'admin.login'],
]);

test('logout invalidates the session and prevents returning to tenant pages', function (): void {
    $account = new Accounts([
        'name' => 'Test Tenant',
        'username' => 'tenant@example.test',
        'role' => 'tenant',
    ]);

    $logoutResponse = $this->actingAs($account)->post('/logout');

    $logoutResponse->assertRedirect(route('login'));
    expect($logoutResponse->headers->get('Cache-Control'))->toContain('no-store');

    $this->get('/tenant/dashboard')
        ->assertRedirect(route('login'))
        ->assertHeader('Pragma', 'no-cache');
});
