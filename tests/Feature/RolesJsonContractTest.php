<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Kontrak API roles: request yang membawa body JSON tetapi tanpa header
 * "Accept: application/json" (seperti fetch() bawaan browser) tetap harus
 * dibalas JSON, bukan redirect HTML. Tanpa ini resp.json() di frontend
 * gagal dengan "Unexpected token '<'".
 */
class RolesJsonContractTest extends TestCase
{
    use RefreshDatabase;

    protected User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create([
            'name' => 'Owner Uji',
            'username' => 'owner_uji',
            'password' => Hash::make('Test-Fixture-Password!9'),
            'role' => 'owner',
            'is_active' => 1,
        ]);
    }

    public function test_validation_failure_returns_json_without_accept_header(): void
    {
        $this->actingAs($this->owner);

        $response = $this->call(
            'POST',
            '/api/roles',
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_REFERER' => 'http://localhost/roles',
            ],
            json_encode([
                'name' => 'Kasir Tanpa Username',
                'username' => 'ab',
                'password' => '123',
                'role' => 'kasir',
            ])
        );

        $this->assertSame(422, $response->getStatusCode(), 'Validasi gagal harus 422, bukan redirect.');
        $this->assertStringStartsWith('application/json', $response->headers->get('content-type') ?? '');
        $response->assertJson(['success' => false]);
        $response->assertJsonStructure(['success', 'message', 'errors' => ['username', 'password']]);
    }

    public function test_successful_store_returns_json_without_accept_header(): void
    {
        $this->actingAs($this->owner);

        $response = $this->call(
            'POST',
            '/api/roles',
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_REFERER' => 'http://localhost/roles',
            ],
            json_encode([
                'name' => 'Kasir Baru',
                'username' => 'kasirbaru',
                'password' => 'rahasia123',
                'role' => 'kasir',
                'phone' => '081200000000',
            ])
        );

        $this->assertSame(200, $response->getStatusCode());
        $response->assertJson(['success' => true]);
        $this->assertDatabaseHas('users', ['username' => 'kasirbaru', 'role' => 'kasir']);
    }
}
