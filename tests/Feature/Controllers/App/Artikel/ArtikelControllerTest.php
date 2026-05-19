<?php

namespace Tests\Feature\Controllers\App\Artikel;

use App\Http\Controllers\App\Artikel\ArtikelController;
use App\Models\ArtikelModel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithoutMiddleware;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Storage;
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
    public function replace_attachment_deletes_old_file()
    {
        Storage::fake('public');

        // setup existing file and artikel
        Storage::disk('public')->put('artikel_files/old_replace.pdf', 'old');
        $artikel = ArtikelModel::create([
            'title' => 'ReplaceOld',
            'content' => 'x',
            'category' => 'c',
            'attachment' => 'artikel_files/old_replace.pdf',
        ]);

        // prepare request with new file
        $newFile = UploadedFile::fake()->create('new_replace.pdf', 20);
        $req = Request::create('/artikel/change', 'POST', [
            'id' => $artikel->id,
            'title' => 'ReplaceOld',
            'content' => 'x',
            'category' => 'c',
        ]);
        $req->files->set('attachment', $newFile);

        $controller = new ArtikelController();
        $controller->postChange($req);

        $ref = ArtikelModel::find($artikel->id);
        $this->assertNotNull($ref->attachment, 'new attachment stored');
        Storage::disk('public')->assertMissing('artikel_files/old_replace.pdf');
        Storage::disk('public')->assertExists($ref->attachment);
    }

    #[Test]
    public function delete_attachment_flag_clears_and_deletes_file()
    {
        Storage::fake('public');

        Storage::disk('public')->put('artikel_files/flag_remove.pdf', 'data');
        $artikel = ArtikelModel::create([
            'title' => 'FlagDel',
            'content' => 'c',
            'category' => 'cat',
            'attachment' => 'artikel_files/flag_remove.pdf',
        ]);

        $req = Request::create('/artikel/change', 'POST', [
            'id' => $artikel->id,
            'title' => 'FlagDel',
            'content' => 'c',
            'category' => 'cat',
            'delete_attachment' => '1',
        ]);

        $controller = new ArtikelController();
        $controller->postChange($req);

        $ref = ArtikelModel::find($artikel->id);
        $this->assertNull($ref->attachment, 'attachment cleared in DB');
        Storage::disk('public')->assertMissing('artikel_files/flag_remove.pdf');
    }

    #[Test]
    public function postDelete_loop_deletes_attachments_and_records()
    {
        Storage::fake('public');

        Storage::disk('public')->put('artikel_files/del_a.pdf', 'a');
        Storage::disk('public')->put('artikel_files/del_b.pdf', 'b');

        $a = ArtikelModel::create(['title' => 'A', 'content' => 'A', 'category' => 'A', 'attachment' => 'artikel_files/del_a.pdf']);
        $b = ArtikelModel::create(['title' => 'B', 'content' => 'B', 'category' => 'B', 'attachment' => 'artikel_files/del_b.pdf']);

        $req = Request::create('/artikel/delete', 'POST', ['artikelIds' => [$a->id, $b->id]]);

        $controller = new ArtikelController();
        $controller->postDelete($req);

        $this->assertDatabaseMissing('artikels', ['id' => $a->id]);
        $this->assertDatabaseMissing('artikels', ['id' => $b->id]);
        Storage::disk('public')->assertMissing('artikel_files/del_a.pdf');
        Storage::disk('public')->assertMissing('artikel_files/del_b.pdf');
    }
}
