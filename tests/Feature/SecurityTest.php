<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

// Uji OWASP API Security Top 10 (2023) yang butuh login: BOLA, hak fungsi, isian titipan, sesi.
class SecurityTest extends TestCase
{
    use DatabaseMigrations;

    private User $auditor;   // pembuat temuan

    private User $pic;       // departemen tujuan

    private User $lain;      // departemen lain

    private string $foto;    // path foto temuan

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake();
        $dept = fn ($n) => DB::table('departments')->insertGetId(['name' => $n]);
        [$prod, $mtc, $qa] = [$dept('Produksi'), $dept('Maintenance'), $dept('Quality')];
        $this->auditor = User::factory()->create(['dept_id' => $prod]);
        $this->pic = User::factory()->create(['dept_id' => $mtc]);
        $this->lain = User::factory()->create(['dept_id' => $qa]);

        Sanctum::actingAs($this->auditor);
        $this->postJson('/api/findings', [
            'type' => '5s', 'area_id' => DB::table('areas')->insertGetId(['name' => 'Gudang']), 'description' => 'Barang berserakan', 'four_m' => ['man'], 'sqcdm' => ['S'],
            'target_dept_id' => $mtc, 'five_r' => 3, 'auditors' => 'yudha', 'kaizen_note' => 'Rapikan',
            'created_by' => $this->lain->id,   // dititipkan: harus diabaikan
            'photo' => UploadedFile::fake()->image('a.jpg'),
        ])->assertNoContent();
        $this->foto = DB::table('findings')->value('photo_before');
    }

    // API1: foto hanya untuk yang boleh melihat temuannya.
    public function test_foto_hanya_untuk_yang_boleh_melihat_temuannya(): void
    {
        foreach ([$this->auditor, $this->pic, User::factory()->create(['role' => 'admin'])] as $boleh) {
            Sanctum::actingAs($boleh);
            $this->get("/api/foto/$this->foto")->assertOk();
        }
        Sanctum::actingAs($this->lain);
        $this->get("/api/foto/$this->foto")->assertNotFound();
    }

    public function test_file_di_luar_foto_temuan_tidak_bisa_diambil(): void
    {
        Storage::put('rahasia/catatan.txt', 'rahasia');
        Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
        $this->get('/api/foto/rahasia/catatan.txt')->assertNotFound();
        $this->get('/api/foto/findings/../rahasia/catatan.txt')->assertNotFound();
    }

    // API5: user biasa tidak bisa memakai fungsi superadmin.
    public function test_user_biasa_tidak_bisa_fungsi_superadmin(): void
    {
        Sanctum::actingAs($this->auditor);
        $this->getJson('/api/users')->assertForbidden();
        $this->postJson('/api/users', ['name' => 'x', 'password' => 'rahasia123', 'role' => 'superadmin'])->assertForbidden();
        $this->patchJson("/api/users/{$this->auditor->id}", ['role' => 'superadmin'])->assertForbidden();
        $this->deleteJson("/api/users/{$this->lain->id}")->assertForbidden();
        $this->postJson('/api/master/areas', ['name' => 'x'])->assertForbidden();
        $this->assertSame('user', $this->auditor->fresh()->role);
    }

    // API3: kolom milik server tidak bisa dititipkan lewat isian.
    public function test_pembuat_dan_penutup_diambil_dari_akun_login(): void
    {
        $this->assertSame($this->auditor->id, DB::table('findings')->value('created_by'));
        Sanctum::actingAs($this->pic);
        $this->postJson('/api/resolutions', [
            'finding_id' => DB::table('findings')->value('id'), 'closed_by' => $this->lain->id, 'photo' => UploadedFile::fake()->image('b.jpg'),
        ])->assertNoContent();
        $this->assertSame($this->pic->id, DB::table('resolutions')->value('closed_by'));
    }

    public function test_upload_bukan_gambar_ditolak(): void
    {
        Sanctum::actingAs($this->auditor);
        foreach ([UploadedFile::fake()->create('x.svg', 1, 'image/svg+xml'), UploadedFile::fake()->create('x.php', 1, 'image/jpeg')] as $f) {
            $this->postJson('/api/findings', ['photo' => $f])->assertStatus(422);
        }
    }

    // API2: perubahan akun langsung memutus sesi yang berjalan.
    public function test_reset_password_memutus_sesi(): void
    {
        $this->pic->createToken('web');
        Sanctum::actingAs(User::factory()->create(['role' => 'superadmin']));
        $this->patchJson("/api/users/{$this->pic->id}", ['password' => 'gantibaru1'])->assertNoContent();
        $this->assertSame(0, $this->pic->tokens()->count());
    }

    public function test_token_akun_nonaktif_ditolak(): void
    {
        $token = $this->lain->createToken('web')->plainTextToken;
        $this->lain->update(['active' => false]);   // mis. lewat impor/DB, bukan menu Kelola
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/me')->assertUnauthorized();
    }

    public function test_token_punya_umur_maksimal_12_jam(): void
    {
        $token = $this->pic->createToken('web');
        \Laravel\Sanctum\PersonalAccessToken::whereKey($token->accessToken->id)->update(['created_at' => now()->subHours(13), 'last_used_at' => now()]);
        $this->app['auth']->forgetGuards();
        $this->withToken($token->plainTextToken)->getJson('/api/me')->assertUnauthorized();
    }

    // API8: tidak ada CORS untuk situs lain (SPA dilayani dari origin yang sama).
    public function test_cors_tidak_mengizinkan_situs_lain(): void
    {
        $this->call('OPTIONS', '/api/login', [], [], [], ['HTTP_ORIGIN' => 'https://evil.example', 'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST'])
            ->assertHeaderMissing('Access-Control-Allow-Origin');
    }
}
