<?php

namespace Tests\Feature\Controllers\Berita;

use App\Http\Controllers\App\Berita\BeritaController;
use App\Models\BeritaModel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithoutMiddleware;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Illuminate\Support\Facades\Vite; // Tambahkan ini

class BeritaControllerTest extends TestCase
{
    use RefreshDatabase;
    use WithoutMiddleware;

    protected function setUp(): void
    {
        parent::setUp();

        // FIX: Stubbing Vite dipindahkan ke TestCase.php atau di sini untuk mengatasi ViteManifestNotFoundException
        // Jika Anda belum menambahkannya di TestCase.php, tambahkan di sini:
        // Vite::shouldReceive('__invoke')->andReturn('');

        BeritaModel::unguard();

        // 1. Sesuaikan Schema dengan BeritaController (isi, status, tanggal, author, gambar)
        if (!Schema::hasTable('m_berita')) {
            Schema::create('m_berita', function (Blueprint $table) {
                $table->id('id_berita'); // Primary Key
                $table->string('judul');
                $table->text('isi'); 
                $table->string('status');
                $table->dateTime('tanggal')->nullable();
                $table->string('author')->nullable();
                $table->string('gambar')->nullable(); 
                $table->timestamps();
            });
        }

        $this->actingAs(User::factory()->create());
    }

    #[Test]
    public function index_menampilkan_halaman_berita_dan_filter()
    {
        // Setup Data
        BeritaModel::create([
            'judul' => 'Berita A', 
            'isi' => 'Konten A', 
            'status' => 'published',
            'tanggal' => now()
        ]);
        BeritaModel::create([
            'judul' => 'Info B', 
            'isi' => 'Konten B', 
            'status' => 'draft',
            'tanggal' => now()
        ]);

        // 1. Test Index (Tanpa Filter)
        $this->get(action([BeritaController::class, 'index']))
            ->assertStatus(200)
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('app/berita/berita-page')
                ->has('berita.data', 2)
                ->has('stats')
            );

        // 2. Test Filter Search
        $this->get(action([BeritaController::class, 'index'], ['search' => 'Info']))
            ->assertStatus(200) // Tambahkan assertStatus 200
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('berita.data', 1)
                ->where('berita.data.0.judul', 'Info B')
            );

        // 3. Test Filter Status
        $this->get(action([BeritaController::class, 'index'], ['status' => 'published']))
            ->assertStatus(200) // Tambahkan assertStatus 200
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('berita.data', 1)
                ->where('berita.data.0.status', 'published')
            );
    }

    #[Test]
    public function post_change_simpan_berita_baru()
    {
        Storage::fake('public');
        $file = UploadedFile::fake()->image('news.jpg');

        $data = [
            'judul' => 'Judul Baru',
            'isi' => 'Isi Berita',
            'status' => 'published',
            'tanggal' => now()->format('Y-m-d'),
            'author' => 'Tester',
            'gambar' => $file
        ];

        $response = $this->post(action([BeritaController::class, 'postChange']), $data);

        $response->assertRedirect();
        $response->assertSessionHas('message', 'Data berhasil disimpan');

        $this->assertDatabaseHas('m_berita', ['judul' => 'Judul Baru']);
        
        $berita = BeritaModel::where('judul', 'Judul Baru')->first();
        $this->assertNotNull($berita->gambar);
        Storage::disk('public')->assertExists($berita->gambar);
    }

    // SCENARIO BARU 1: Simpan Berita Baru tanpa Gambar
    #[Test]
    public function post_change_simpan_berita_baru_tanpa_gambar()
    {
        // Pastikan alur penyimpanan tanpa file gambar berfungsi
        $data = [
            'judul' => 'Tanpa Gambar',
            'isi' => 'Konten Tanpa Gambar',
            'status' => 'published',
            'tanggal' => now()->format('Y-m-d'),
            'author' => 'NoPic',
            // 'gambar' is absent or null
        ];

        $response = $this->post(action([BeritaController::class, 'postChange']), $data);

        $response->assertRedirect();
        $this->assertDatabaseHas('m_berita', ['judul' => 'Tanpa Gambar', 'gambar' => null]);
    }

    #[Test]
    public function post_change_update_berita_dan_hapus_gambar()
    {
        Storage::fake('public');
        $path = UploadedFile::fake()->image('old.jpg')->store('berita', 'public');

        $berita = BeritaModel::create([
            'judul' => 'Lama',
            'isi' => 'Isi',
            'status' => 'draft',
            'gambar' => $path
        ]);

        $data = [
            'id' => $berita->id_berita, 
            'judul' => 'Baru',
            'isi' => 'Isi Baru',
            'status' => 'published',
            'delete_gambar' => true // Trigger hapus gambar
        ];

        $this->post(action([BeritaController::class, 'postChange']), $data);

        Storage::disk('public')->assertMissing($path);
        $this->assertDatabaseHas('m_berita', ['id_berita' => $berita->id_berita, 'gambar' => null]);
    }

    // SCENARIO BARU 2: Update Berita tanpa mengubah file Gambar
    #[Test]
    public function post_change_update_berita_tanpa_mengubah_gambar()
    {
        Storage::fake('public');
        $path = UploadedFile::fake()->image('keep.jpg')->store('berita', 'public');

        $berita = BeritaModel::create([
            'judul' => 'Judul Lama',
            'isi' => 'Isi Lama',
            'status' => 'draft',
            'gambar' => $path
        ]);

        $data = [
            'id' => $berita->id_berita, 
            'judul' => 'Judul Diperbarui', // Hanya mengubah judul
            'isi' => 'Isi Lama', 
            'status' => 'draft',
            // Gambar field diabaikan
        ];

        $this->post(action([BeritaController::class, 'postChange']), $data);

        // Pastikan data diperbarui dan path gambar tetap sama
        $this->assertDatabaseHas('m_berita', [
            'id_berita' => $berita->id_berita, 
            'judul' => 'Judul Diperbarui', 
            'gambar' => $path
        ]);
        Storage::disk('public')->assertExists($path);
    }

    #[Test]
    public function post_change_upload_gambar_baru_saat_edit()
    {
        Storage::fake('public');
        $oldPath = UploadedFile::fake()->image('old.jpg')->store('berita', 'public');
        
        $berita = BeritaModel::create([
            'judul' => 'Lama', 'isi' => 'Isi', 'status' => 'draft', 'gambar' => $oldPath
        ]);

        $newFile = UploadedFile::fake()->image('new.jpg');
        $data = [
            'id' => $berita->id_berita,
            'judul' => 'Lama', 'isi' => 'Isi', 'status' => 'draft',
            'gambar' => $newFile
        ];

        $this->post(action([BeritaController::class, 'postChange']), $data);

        // Pastikan gambar lama terhapus
        Storage::disk('public')->assertMissing($oldPath);
        $berita->refresh();
        // Pastikan gambar baru tersimpan
        Storage::disk('public')->assertExists($berita->gambar);
    }

    #[Test]
    public function post_delete_menghapus_data()
    {
        Storage::fake('public');
        $path = UploadedFile::fake()->image('del.jpg')->store('berita', 'public');

        $berita = BeritaModel::create([
            'judul' => 'Hapus', 'isi' => 'x', 'status' => 'draft', 'gambar' => $path
        ]);

        // Panggil method postDelete (sesuai controller)
        $this->post(action([BeritaController::class, 'postDelete']), ['id' => $berita->id_berita])
            ->assertRedirect();

        $this->assertModelMissing($berita);
        // Pastikan file terhapus
        Storage::disk('public')->assertMissing($path);
    }

    // SCENARIO BARU 3: Hapus Berita tanpa Gambar
    #[Test]
    public function post_delete_menghapus_data_tanpa_gambar()
    {
        // Pastikan alur penghapusan berjalan lancar meskipun tidak ada file gambar
        $berita = BeritaModel::create([
            'judul' => 'Hapus No Pic', 'isi' => 'x', 'status' => 'draft', 'gambar' => null
        ]);

        $this->post(action([BeritaController::class, 'postDelete']), ['id' => $berita->id_berita])
            ->assertRedirect();

        $this->assertModelMissing($berita);
        // Karena tidak ada gambar, tidak ada assertion storage yang diperlukan
    }
}