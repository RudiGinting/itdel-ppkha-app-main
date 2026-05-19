<?php

namespace Tests\Feature\Controllers\Artikel;

use App\Http\Controllers\App\Artikel\ArtikelController;
use App\Models\ArtikelModel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithoutMiddleware;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;
use Illuminate\Http\Request;

class ArtikelControllerTest extends TestCase
{
    use RefreshDatabase;
    use WithoutMiddleware;

    protected function setUp(): void
    {
        parent::setUp();

        ArtikelModel::unguard();

        if (!Schema::hasTable('artikels')) {
            Schema::create('artikels', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('title');
                $table->text('content');
                $table->string('category');
                $table->boolean('is_published')->default(false);
                $table->string('user_id')->nullable();
                $table->string('attachment')->nullable();
                $table->timestamps();
            });
        }

        $this->actingAs(User::factory()->create());
    }

    #[Test]
    public function index_menampilkan_halaman_artikel_dan_data()
    {
        ArtikelModel::create([
            'title' => 'Artikel Pertama',
            'content' => 'Isi konten pertama',
            'category' => 'Umum'
        ]);

        $response = $this->get(route('artikel'));

        $response->assertStatus(200)
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('app/artikel/artikel-page')
                ->has('artikelList.data', 1)
                ->where('artikelList.data.0.title', 'Artikel Pertama')
            );
    }

    #[Test]
    public function index_filter_pencarian_berfungsi()
    {
        ArtikelModel::create(['title' => 'Belajar Laravel', 'content' => 'Coding', 'category' => 'IT']);
        ArtikelModel::create(['title' => 'Resep Masakan', 'content' => 'Dapur', 'category' => 'Food']);

        $response = $this->get(route('artikel', ['search' => 'Laravel']));

        $response->assertStatus(200)
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('artikelList.data', 1)
                ->where('artikelList.data.0.title', 'Belajar Laravel')
            );
    }

    #[Test]
    public function show_menampilkan_detail_artikel_tanpa_attachment()
    {
        $artikel = ArtikelModel::create([
            'title' => 'Detail Title',
            'content' => 'Detail Content',
            'category' => 'News',
            'attachment' => null // Tidak ada file
        ]);

        $response = $this->get(route('artikel.detail', ['id' => $artikel->id]));

        $response->assertStatus(200)
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('app/artikel/artikeldetailpage')
                ->where('artikel.title', 'Detail Title')
                ->where('artikel.attachment_url', null) // Cek else block
            );
    }

    /** * TEST BARU: Cek logic jika ada attachment (Coverage 100%)
     */
    #[Test]
    public function show_menampilkan_detail_artikel_dengan_attachment()
    {
        $artikel = ArtikelModel::create([
            'title' => 'With File',
            'content' => 'Content',
            'category' => 'News',
            'attachment' => 'dummy.pdf' // Pura-pura ada file
        ]);

        $this->get(route('artikel.detail', ['id' => $artikel->id]))
            ->assertStatus(200)
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('artikel.title', 'With File')
                ->whereNot('artikel.attachment_url', null) // Pastikan URL ter-generate (if block)
            );
    }

    #[Test]
    public function change_post_bisa_membuat_artikel_baru_dengan_attachment()
    {
        Storage::fake('public');
        $file = UploadedFile::fake()->create('document.pdf', 100);

        $data = [
            'title' => 'Artikel Baru',
            'content' => 'Isi Artikel Baru',
            'category' => 'Teknologi',
            'attachment' => $file
        ];

        $response = $this->post(route('artikel.change-post'), $data);

        $response->assertRedirect();
        $response->assertSessionHas('success', 'Artikel berhasil disimpan.');

        $this->assertDatabaseHas('artikels', [
            'title' => 'Artikel Baru',
            'category' => 'Teknologi'
        ]);

        $artikel = ArtikelModel::where('title', 'Artikel Baru')->first();
        $this->assertNotNull($artikel->attachment);
        Storage::disk('public')->assertExists($artikel->attachment);
    }

    #[Test]
    public function change_post_bisa_update_artikel()
    {
        $artikel = ArtikelModel::create([
            'title' => 'Judul Lama',
            'content' => 'Isi Lama',
            'category' => 'Old'
        ]);

        $data = [
            'id' => $artikel->id,
            'title' => 'Judul Update',
            'content' => 'Isi Update',
            'category' => 'New'
        ];

        $response = $this->post(route('artikel.change-post'), $data);

        $response->assertRedirect();
        $this->assertDatabaseHas('artikels', [
            'id' => $artikel->id,
            'title' => 'Judul Update'
        ]);
    }

    #[Test]
    public function change_post_validasi_error()
    {
        $response = $this->post(route('artikel.change-post'), []);
        $response->assertSessionHasErrors(['title', 'content', 'category']);
    }

    #[Test]
    public function delete_post_menghapus_banyak_data_sekaligus()
    {
        $artikel1 = ArtikelModel::create(['title' => 'A', 'content' => 'A', 'category' => 'A']);
        $artikel2 = ArtikelModel::create(['title' => 'B', 'content' => 'B', 'category' => 'B']);
        $artikel3 = ArtikelModel::create(['title' => 'C', 'content' => 'C', 'category' => 'C']);

        $response = $this->post(route('artikel.delete-post'), [
            'artikelIds' => [$artikel1->id, $artikel2->id]
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success', 'Artikel berhasil dihapus.');

        $this->assertDatabaseMissing('artikels', ['id' => $artikel1->id]);
        $this->assertDatabaseMissing('artikels', ['id' => $artikel2->id]);
        $this->assertDatabaseHas('artikels', ['id' => $artikel3->id]);
    }

    /**
     * TEST BARU: Cek logic jika tidak ada ID yang dikirim (Coverage 100%)
     */
    #[Test]
    public function delete_post_tanpa_memilih_data()
    {
        // Kirim request tanpa artikelIds atau array kosong
        $response = $this->post(route('artikel.delete-post'), [
            'artikelIds' => [] 
        ]);

        $response->assertRedirect();
        // Pastikan tidak error, hanya redirect balik
    }

    #[Test]
    public function change_post_replace_attachment_and_remove_old_file()
    {
        Storage::fake('public');

        // create existing file
        Storage::disk('public')->put('artikel_files/old.pdf', 'old');

        $artikel = ArtikelModel::create([
            'title' => 'Old',
            'content' => 'Old',
            'category' => 'Old',
            'attachment' => 'artikel_files/old.pdf',
        ]);

        $newFile = UploadedFile::fake()->create('new.pdf', 50);

        $data = [
            'id' => $artikel->id,
            'title' => 'Old',
            'content' => 'Old',
            'category' => 'Old',
            'attachment' => $newFile,
        ];

        $response = $this->post(route('artikel.change-post'), $data);

        $response->assertRedirect();

        $artikelRefreshed = ArtikelModel::find($artikel->id);
        $this->assertNotNull($artikelRefreshed->attachment);
        $this->assertStringContainsString('artikel_files/', $artikelRefreshed->attachment);

        Storage::disk('public')->assertMissing('artikel_files/old.pdf');
        Storage::disk('public')->assertExists($artikelRefreshed->attachment);
    }

    #[Test]
    public function change_post_delete_attachment_flag_clears_attachment()
    {
        Storage::fake('public');

        Storage::disk('public')->put('artikel_files/to_delete.pdf', 'x');

        $artikel = ArtikelModel::create([
            'title' => 'WithFile',
            'content' => 'C',
            'category' => 'Cat',
            'attachment' => 'artikel_files/to_delete.pdf',
        ]);

        $data = [
            'id' => $artikel->id,
            'title' => 'WithFile',
            'content' => 'C',
            'category' => 'Cat',
            'delete_attachment' => '1',
        ];

        $response = $this->post(route('artikel.change-post'), $data);

        $response->assertRedirect();

        $this->assertDatabaseHas('artikels', ['id' => $artikel->id, 'attachment' => null]);
        Storage::disk('public')->assertMissing('artikel_files/to_delete.pdf');
    }

    #[Test]
    public function post_delete_removes_articles_and_attachments()
    {
        Storage::fake('public');

        Storage::disk('public')->put('artikel_files/a.pdf', 'a');
        Storage::disk('public')->put('artikel_files/b.pdf', 'b');

        $a = ArtikelModel::create(['title' => 'A', 'content' => 'A', 'category' => 'A', 'attachment' => 'artikel_files/a.pdf']);
        $b = ArtikelModel::create(['title' => 'B', 'content' => 'B', 'category' => 'B', 'attachment' => 'artikel_files/b.pdf']);

        $response = $this->post(route('artikel.delete-post'), ['artikelIds' => [$a->id, $b->id]]);

        $response->assertRedirect();
        $response->assertSessionHas('success', 'Artikel berhasil dihapus.');

        $this->assertDatabaseMissing('artikels', ['id' => $a->id]);
        $this->assertDatabaseMissing('artikels', ['id' => $b->id]);

        Storage::disk('public')->assertMissing('artikel_files/a.pdf');
        Storage::disk('public')->assertMissing('artikel_files/b.pdf');
    }

    #[Test]
    public function controller_postChange_and_postDelete_direct_calls_execute_storage_branches()
    {
        Storage::fake('public');

        // create files that should be deleted by controller
        Storage::disk('public')->put('artikel_files/old_direct.pdf', 'old');
        Storage::disk('public')->put('artikel_files/a_direct.pdf', 'a');
        Storage::disk('public')->put('artikel_files/b_direct.pdf', 'b');

        // create artikel with old attachment
        $artikel = ArtikelModel::create([
            'title' => 'DirectOld',
            'content' => 'Old',
            'category' => 'Direct',
            'attachment' => 'artikel_files/old_direct.pdf',
        ]);

        // Prepare a request with a new file to trigger replacement logic
        $newFile = UploadedFile::fake()->create('new_direct.pdf', 20);
        $req = Request::create('/artikel/change', 'POST', [
            'id' => $artikel->id,
            'title' => 'DirectOld',
            'content' => 'Old',
            'category' => 'Direct',
        ]);
        $req->files->set('attachment', $newFile);

        $controller = new ArtikelController();
        $resp = $controller->postChange($req);

        // verify old removed and new stored
        $ref = ArtikelModel::find($artikel->id);
        $this->assertNotNull($ref->attachment);
        Storage::disk('public')->assertMissing('artikel_files/old_direct.pdf');
        Storage::disk('public')->assertExists($ref->attachment);

        // Now test postDelete loop
        $a = ArtikelModel::create(['title' => 'A_direct', 'content' => 'A', 'category' => 'A', 'attachment' => 'artikel_files/a_direct.pdf']);
        $b = ArtikelModel::create(['title' => 'B_direct', 'content' => 'B', 'category' => 'B', 'attachment' => 'artikel_files/b_direct.pdf']);

        $delReq = Request::create('/artikel/delete', 'POST', ['artikelIds' => [$a->id, $b->id]]);
        $controller->postDelete($delReq);

        $this->assertDatabaseMissing('artikels', ['id' => $a->id]);
        $this->assertDatabaseMissing('artikels', ['id' => $b->id]);
        Storage::disk('public')->assertMissing('artikel_files/a_direct.pdf');
        Storage::disk('public')->assertMissing('artikel_files/b_direct.pdf');
    }

    #[Test]
    public function controller_postChange_delete_attachment_flag_executes_storage_delete()
    {
        Storage::fake('public');

        // create file to be deleted
        Storage::disk('public')->put('artikel_files/flag_delete.pdf', 'x');

        $artikel = ArtikelModel::create([
            'title' => 'FlagDelete',
            'content' => 'C',
            'category' => 'Cat',
            'attachment' => 'artikel_files/flag_delete.pdf',
        ]);

        $req = Request::create('/artikel/change', 'POST', [
            'id' => $artikel->id,
            'title' => 'FlagDelete',
            'content' => 'C',
            'category' => 'Cat',
            'delete_attachment' => '1',
        ]);

        $controller = new ArtikelController();
        $controller->postChange($req);

        $ref = ArtikelModel::find($artikel->id);
        $this->assertNull($ref->attachment);
        Storage::disk('public')->assertMissing('artikel_files/flag_delete.pdf');
    }

    #[Test]
    public function postChange_delete_old_attachment_exception_is_caught_on_replace()
    {
        // simulate exception when deleting old attachment during replace
        $oldPath = 'artikel_files/ex_old.pdf';
        $artikel = ArtikelModel::create(['title' => 'E1', 'content' => 'c', 'category' => 'c', 'attachment' => $oldPath]);

        // prepare uploaded file
        $newFile = UploadedFile::fake()->create('ex_new.pdf', 10);
        $req = Request::create('/artikel/change', 'POST', [
            'id' => $artikel->id,
            'title' => 'E1',
            'content' => 'c',
            'category' => 'c',
        ]);
        $req->files->set('attachment', $newFile);

        // mock Storage disk to throw on delete but allow putFile
        $mockDisk = Mockery::mock();
        $mockDisk->shouldReceive('delete')->once()->andThrow(new \Exception('disk delete fail'));
        $mockDisk->shouldReceive('putFile')->andReturn('artikel_files/ex_stored.pdf');
        $mockDisk->shouldReceive('putFileAs')->andReturn('artikel_files/ex_stored.pdf');
        Storage::shouldReceive('disk')->with('public')->andReturn($mockDisk);

        $controller = new ArtikelController();
        $controller->postChange($req);

        $ref = ArtikelModel::find($artikel->id);
        $this->assertNotNull($ref->attachment);

        Mockery::close();
    }

    #[Test]
    public function postChange_delete_old_attachment_exception_is_caught_on_delete_flag()
    {
        // simulate exception when deleting old attachment via delete_attachment flag
        $oldPath = 'artikel_files/ex_flag.pdf';
        $artikel = ArtikelModel::create(['title' => 'F1', 'content' => 'c', 'category' => 'c', 'attachment' => $oldPath]);

        $req = Request::create('/artikel/change', 'POST', [
            'id' => $artikel->id,
            'title' => 'F1',
            'content' => 'c',
            'category' => 'c',
            'delete_attachment' => '1',
        ]);

        $mockDisk = Mockery::mock();
        $mockDisk->shouldReceive('delete')->once()->andThrow(new \Exception('disk delete fail'));
        Storage::shouldReceive('disk')->with('public')->andReturn($mockDisk);

        $controller = new ArtikelController();
        $controller->postChange($req);

        $ref = ArtikelModel::find($artikel->id);
        $this->assertNull($ref->attachment);

        Mockery::close();
    }

    #[Test]
    public function postDelete_delete_attachment_exception_is_caught_in_loop()
    {
        Storage::fake('public');
        // create two artikels with attachments
        $a = ArtikelModel::create(['title' => 'X', 'content' => 'X', 'category' => 'X', 'attachment' => 'artikel_files/x.pdf']);
        $b = ArtikelModel::create(['title' => 'Y', 'content' => 'Y', 'category' => 'Y', 'attachment' => 'artikel_files/y.pdf']);

        // mock delete to throw
        $mockDisk = Mockery::mock();
        $mockDisk->shouldReceive('delete')->twice()->andThrow(new \Exception('disk delete fail'));
        Storage::shouldReceive('disk')->with('public')->andReturn($mockDisk);

        $req = Request::create('/artikel/delete', 'POST', ['artikelIds' => [$a->id, $b->id]]);
        $controller = new ArtikelController();
        $controller->postDelete($req);

        $this->assertDatabaseMissing('artikels', ['id' => $a->id]);
        $this->assertDatabaseMissing('artikels', ['id' => $b->id]);

        Mockery::close();
    }
}