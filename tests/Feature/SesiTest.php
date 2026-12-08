<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

// Sesi habis bila token tidak dipakai 60 menit (aturan sama di Safety, Patrol, Security).
class SesiTest extends TestCase
{
    use DatabaseMigrations;

    private function me(string $token): int
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($token)->getJson('/api/me')->status();
    }

    public function test_token_idle_lebih_dari_8_jam_ditolak(): void
    {
        $u = User::factory()->create(['nik' => '70001', 'role' => 'superadmin']);
        $token = $u->createToken('web');
        $this->assertSame(200, $this->me($token->plainTextToken));

        PersonalAccessToken::whereKey($token->accessToken->id)->update(['last_used_at' => now()->subMinutes(479)]);
        $this->assertSame(200, $this->me($token->plainTextToken));

        PersonalAccessToken::whereKey($token->accessToken->id)->update(['last_used_at' => now()->subMinutes(481)]);
        $this->assertSame(401, $this->me($token->plainTextToken));
    }

    public function test_tamu_tanpa_header_json_dapat_401(): void
    {
        // Foto diambil fetch() tanpa header Accept JSON: tetap 401, bukan 500 (tidak ada rute login).
        $this->get('/api/foto/temuan/a.jpg')->assertUnauthorized();
        $this->get('/api/me')->assertUnauthorized();
    }

    public function test_token_belum_pernah_dipakai_dihitung_dari_dibuat(): void
    {
        $u = User::factory()->create(['nik' => '70002', 'role' => 'superadmin']);
        $token = $u->createToken('web');
        PersonalAccessToken::whereKey($token->accessToken->id)->update(['created_at' => now()->subMinutes(481)]);
        $this->assertSame(401, $this->me($token->plainTextToken));
    }
}
