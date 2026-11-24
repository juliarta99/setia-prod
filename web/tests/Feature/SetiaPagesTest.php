<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Semua halaman tetap terbuka (status 200) walau ML service mati dan tabel hasil ML masih kosong. */
class SetiaPagesTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_all_pages_render_with_ml_offline(): void
    {
        Http::fake(['*' => Http::response(null, 500)]);
        $this->actingAs(User::first());
        foreach (['ringkasan', 'prioritas.index', 'pelanggan.index', 'matriks.index', 'segmen.index', 'invoice.index',
            'invoice.create', 'rekomendasi.index', 'simulasi.index', 'model.index', 'cara-kerja'] as $route) {
            $this->get(route($route))->assertOk()->assertSee('ML service offline');
        }
    }

    public function test_simulation_shows_error_when_ml_offline(): void
    {
        Http::fake(['*' => Http::response(null, 500)]);
        $this->actingAs(User::first())->get(route('simulasi.index', ['preset' => 'B']))->assertOk()->assertSee('ML service tidak merespons');
    }
}
