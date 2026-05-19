<?php

namespace Tests\Feature\Controllers\App\UserSurvey;

use App\Http\Controllers\App\UserSurvey\UserSurveyController;
use App\Models\SoalModel;
use App\Models\UserSurveyModel;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Tests\TestCase;

class UserSurveyControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $userSurveyModelMock;

    protected $soalModelMock;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. BUAT SKEMA TABEL MANUAL (Agar tersedia di SQLite Memory)
        if (! Schema::hasTable('m_soal')) {
            Schema::create('m_soal', function (Blueprint $table) {
                $table->id('id_soal');
                $table->string('judul_soal');
                $table->json('jenis_soal');
                $table->enum('status_soal', ['belum', 'sudah'])->default('belum');
                $table->timestamp('tanggal_dibuat')->nullable();
                $table->timestamp('tanggal_diedit')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('t_user_survey')) {
            Schema::create('t_user_survey', function (Blueprint $table) {
                $table->id('id_user_survey');
                $table->string('nama_penilai');
                $table->string('nama_perusahaan');
                $table->string('tingkat_perusahaan');
                $table->string('jabatan_saat_ini')->nullable();
                $table->string('nama_dinilai');
                $table->string('nim_dinilai');
                $table->string('foto_dinilai')->nullable();
                $table->string('prodi')->nullable();
                $table->string('tahun_lulus')->nullable();
                $table->string('masa_kerja')->nullable();
                $table->string('dari');
                $table->unsignedBigInteger('id_soal');
                $table->string('token')->unique();
                $table->enum('status_survey', ['belum', 'sudah'])->default('belum');
                $table->json('jawaban_detail')->nullable();
                $table->integer('total_skor')->default(0);
                $table->timestamp('tanggal_dibuat')->nullable();
                $table->timestamp('tanggal_diedit')->nullable();
                $table->timestamps();
            });
        }

        Mockery::close();

        Inertia::shouldReceive('always')
            ->andReturnUsing(function ($value) {
                return Mockery::mock('overload:Inertia\AlwaysProp', [
                    'getValue' => $value,
                ]);
            });

        // Kita mock model tapi biarkan query builder-nya bekerja (spy/partial mock)
        // Atau kita bisa tidak mock modelnya jika ingin end-to-end test ke SQLite
        // Di sini saya pakai pendekatan HYBRID:
        // 1. Buat tabel di SQLite (real DB test)
        // 2. Mocking hanya untuk method yang sulit di test atau external service

        // Karena kita sudah pakai RefreshDatabase dan buat tabel manual,
        // sebaiknya kita TIDAK MOCK Modelnya agar query Eloquent jalan normal.
        // Namun untuk konsistensi dengan kode Anda sebelumnya yang pakai Mockery:

        $this->userSurveyModelMock = Mockery::mock('alias:'.UserSurveyModel::class);
        $this->soalModelMock = Mockery::mock('alias:'.SoalModel::class);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    #[Test]
    public function index_berhasil_render_halaman_admin_survey_dengan_filter()
    {
        // Test dengan parameter pencarian dan filter
        $auth = (object) ['name' => 'Admin Tester', 'akses' => ['Admin'], 'roles' => ['Admin']];
        $request = Request::create('/app/user-survey', 'GET', [
            'search' => 'Manager',
            'prodi' => 'TI',
        ]);
        $request->attributes->set('auth', $auth);

        // Mock Query Statistik
        $this->userSurveyModelMock->shouldReceive('with')->with('soal')->andReturnSelf();
        $this->userSurveyModelMock->shouldReceive('where')->with('status_survey', 'sudah')->andReturnSelf();
        $this->userSurveyModelMock->shouldReceive('get')->andReturn(collect([]));

        // Mock Query Utama (Pagination & Filter)
        $this->userSurveyModelMock->shouldReceive('with')->with('soal')->andReturnSelf();

        // Mock when() untuk search
        $this->userSurveyModelMock->shouldReceive('when')
            ->with('Manager', Mockery::any())
            ->andReturnUsing(function ($arg, $callback) {
                $callback($this->userSurveyModelMock);

                return $this->userSurveyModelMock;
            });

        // Mock when() untuk prodi
        $this->userSurveyModelMock->shouldReceive('when')
            ->with('TI', Mockery::any())
            ->andReturnUsing(function ($arg, $callback) {
                $callback($this->userSurveyModelMock);

                return $this->userSurveyModelMock;
            });

        // Mock method chain di dalam when()
        $this->userSurveyModelMock->shouldReceive('where')->andReturnSelf();
        $this->userSurveyModelMock->shouldReceive('whereRaw')->andReturnSelf();
        $this->userSurveyModelMock->shouldReceive('orWhereRaw')->andReturnSelf();

        // Mock orderBy
        $this->userSurveyModelMock->shouldReceive('orderByDesc')->with('tanggal_dibuat')->andReturnSelf();

        $paginatorMock = Mockery::mock(\Illuminate\Pagination\LengthAwarePaginator::class);
        $paginatorMock->shouldReceive('through')->andReturnSelf();

        $this->userSurveyModelMock->shouldReceive('paginate')->andReturn($paginatorMock);

        // Mock Soal Options
        $this->soalModelMock->shouldReceive('where')->with('status_soal', 'sudah')->andReturnSelf();
        $this->soalModelMock->shouldReceive('select')->andReturnSelf();
        $this->soalModelMock->shouldReceive('get')->andReturn(collect([]));

        $mockResponse = Mockery::mock(Response::class);
        Inertia::shouldReceive('render')->once()->with('app/user-survey/user-survey-page', Mockery::any())->andReturn($mockResponse);

        $controller = new UserSurveyController;
        $response = $controller->index($request);

        $this->assertSame($mockResponse, $response);
    }

    #[Test]
    public function store_berhasil_membuat_survey_baru()
    {
        Storage::fake('public');
        $file = UploadedFile::fake()->image('alumni.jpg');

        $auth = (object) ['name' => 'Admin Tester'];

        $requestData = [
            'nama_penilai' => 'Manager A',
            'nama_perusahaan' => 'PT Maju',
            'tingkat_perusahaan' => 'Nasional',
            'nama_dinilai' => 'Alumni B',
            'nim_dinilai' => '11320001',
            'prodi' => 'D3 TI',
            'tahun_lulus' => '2023',
            'jabatan_saat_ini' => 'Staff',
            'masa_kerja' => '1 Tahun',
            'id_soal' => 1,
        ];

        $request = Request::create('/app/user-survey/store', 'POST', $requestData, [], ['foto_dinilai' => $file]);
        $request->attributes->set('auth', $auth);

        // INSERT DUMMY SOAL (Wajib untuk validasi exists:m_soal)
        DB::table('m_soal')->insert([
            'id_soal' => 1,
            'judul_soal' => 'Test Soal',
            'jenis_soal' => json_encode([]),
            'status_soal' => 'sudah',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Mock Create
        $this->userSurveyModelMock
            ->shouldReceive('create')
            ->once()
            ->with(Mockery::on(function ($data) {
                // Verifikasi data yang akan disimpan
                return $data['nama_penilai'] === 'Manager A' &&
                       ! empty($data['foto_dinilai']) && // Foto terupload
                       ! empty($data['token']);
            }))
            ->andReturnTrue();

        $controller = new UserSurveyController;
        $response = $controller->store($request);

        $this->assertEquals(302, $response->getStatusCode());
        $this->assertEquals('Survey berhasil dibuat.', $response->getSession()->get('success'));
    }

    #[Test]
    public function store_gagal_validasi()
    {
        $auth = (object) ['name' => 'Admin Tester'];

        $request = Request::create('/app/user-survey/store', 'POST', []);
        $request->attributes->set('auth', $auth);

        // Gunakan Session Symfony (Wajib)
        $session = new \Symfony\Component\HttpFoundation\Session\Session(
            new \Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage
        );
        $request->setSession($session);

        $controller = new UserSurveyController;

        $this->expectException(\Illuminate\Validation\ValidationException::class);

        $controller->store($request);
    }

    #[Test]
    public function destroy_berhasil_menghapus_survey()
    {
        $request = Request::create('/app/user-survey/delete', 'POST', [
            'ids' => [1, 2],
        ]);

        $this->userSurveyModelMock
            ->shouldReceive('whereIn')
            ->with('id_user_survey', [1, 2])
            ->andReturnSelf();

        $this->userSurveyModelMock
            ->shouldReceive('delete')
            ->once()
            ->andReturn(2);

        $controller = new UserSurveyController;
        $response = $controller->destroy($request);

        $this->assertEquals(302, $response->getStatusCode());
        $this->assertEquals('Data survey berhasil dihapus.', $response->getSession()->get('success'));
    }

    #[Test]
    public function export_berhasil_download_excel()
    {
        // Mock Data Survey yang sudah selesai
        // Kita buat Mock Object manual karena UserSurveyModel di-mock 'alias'
        $mockSurvey = Mockery::mock('stdClass');
        $mockSurvey->tanggal_dibuat = now();
        $mockSurvey->tanggal_diedit = now();
        $mockSurvey->status_survey = 'sudah';
        $mockSurvey->nama_penilai = 'Tester';
        $mockSurvey->nama_perusahaan = 'PT Test';
        $mockSurvey->tingkat_perusahaan = 'Lokal';
        $mockSurvey->jabatan_saat_ini = 'HRD';
        $mockSurvey->nama_dinilai = 'Alumni';
        $mockSurvey->nim_dinilai = '123';
        $mockSurvey->prodi = 'TI';
        $mockSurvey->tahun_lulus = '2020';
        $mockSurvey->masa_kerja = '1 Thn';
        $mockSurvey->total_skor = 25;
        // Jawaban JSON
        $mockSurvey->jawaban_detail = json_encode([
            ['type' => 'skala', 'value' => 5],
            ['type' => 'teks', 'value' => 'Good'],
        ]);

        $this->userSurveyModelMock->shouldReceive('with')->with('soal')->andReturnSelf();
        $this->userSurveyModelMock->shouldReceive('orderByDesc')->with('tanggal_dibuat')->andReturnSelf();
        // Return collection dengan 1 data dummy
        $this->userSurveyModelMock->shouldReceive('get')->andReturn(collect([$mockSurvey]));

        $controller = new UserSurveyController;
        $response = $controller->export();

        // Assert Response adalah StreamedResponse (File Download)
        $this->assertInstanceOf(StreamedResponse::class, $response);
        $this->assertTrue($response->headers->contains('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'));
    }
}