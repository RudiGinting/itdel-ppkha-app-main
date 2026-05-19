<?php

namespace Tests\Feature\Controllers\Api;

use App\Http\Controllers\Api\SurveyController;
use App\Models\Option;
use App\Models\Question;
use App\Models\ResponseItem;
use App\Models\Survey;
use App\Models\SurveyResponse;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SurveyControllerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Mockery::getConfiguration()->allowMockingNonExistentMethods(true);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    // ============================================================
    // INDEX
    // ============================================================
    #[Test]
    public function index_berhasil_mengambil_daftar_survey()
    {
        $request = Request::create('/api/surveys', 'GET', ['per_page' => 10]);

        $surveyMock = Mockery::mock('alias:'.Survey::class);
        $surveyMock->shouldReceive('withCount')->with('questions')->andReturnSelf();
        $surveyMock->shouldReceive('with')->with('questions')->andReturnSelf();
        $surveyMock->shouldReceive('orderBy')->with('created_at', 'desc')->andReturnSelf();

        $paginator = Mockery::mock(LengthAwarePaginator::class);
        $paginator->shouldReceive('items')->andReturn([]);
        $paginator->shouldReceive('total')->andReturn(0);
        $paginator->shouldReceive('perPage')->andReturn(10);
        $paginator->shouldReceive('currentPage')->andReturn(1);
        $paginator->shouldReceive('lastPage')->andReturn(1);

        $surveyMock->shouldReceive('paginate')->with(10)->andReturn($paginator);

        $controller = new SurveyController;
        $response = $controller->index($request);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertTrue(json_decode($response->getContent(), true)['success']);
    }

    // ============================================================
    // STORE
    // ============================================================
    #[Test]
    public function store_berhasil_membuat_survey_baru()
    {
        $request = Request::create('/api/surveys', 'POST', [
            'title' => 'Survey Baru',
            'description' => 'Deskripsi',
            'is_active' => true,
        ]);

        // Mock auth user
        $user = new \stdClass();
        $user->id = 1;
        Auth::shouldReceive('id')->andReturn(1);

        $surveyMock = Mockery::mock('alias:'.Survey::class);
        $createdSurvey = new \stdClass();
        $createdSurvey->id = 1;
        $createdSurvey->title = 'Survey Baru';
        $createdSurvey->description = 'Deskripsi';
        $createdSurvey->is_active = true;

        $surveyMock->shouldReceive('create')
            ->once()
            ->andReturn($createdSurvey);

        $controller = new SurveyController;
        $response = $controller->store($request);

        $this->assertEquals(201, $response->getStatusCode());
        $data = json_decode($response->getContent(), true);
        $this->assertEquals('Survey created successfully', $data['message']);
    }

    #[Test]
    public function store_gagal_validasi()
    {
        $request = Request::create('/api/surveys', 'POST', []);
        $controller = new SurveyController;
        $response = $controller->store($request);
        $this->assertEquals(422, $response->getStatusCode());
    }

    // ============================================================
    // SHOW
    // ============================================================
    #[Test]
    public function show_berhasil_menampilkan_survey()
    {
        $surveyData = new \stdClass();
        $surveyData->id = 1;
        $surveyData->title = 'Test Survey';

        $surveyMock = Mockery::mock('alias:'.Survey::class);
        $surveyMock->shouldReceive('with')
            ->with(Mockery::any())
            ->andReturnSelf();
        $surveyMock->shouldReceive('findOrFail')->with(1)->andReturn($surveyData);

        $controller = new SurveyController;
        $response = $controller->show(1);

        $this->assertEquals(200, $response->getStatusCode());
    }

    #[Test]
    public function show_gagal_data_tidak_ditemukan()
    {
        $surveyMock = Mockery::mock('alias:'.Survey::class);
        $surveyMock->shouldReceive('with')->andReturnSelf();
        $surveyMock->shouldReceive('findOrFail')
            ->with(99)
            ->andThrow(new \Illuminate\Database\Eloquent\ModelNotFoundException);

        $controller = new SurveyController;
        $response = $controller->show(99);

        $this->assertEquals(404, $response->getStatusCode());
    }

    // ============================================================
    // UPDATE
    // ============================================================
    #[Test]
    public function update_berhasil()
    {
        $request = Request::create('/api/surveys/1', 'PUT', [
            'title' => 'Judul Baru',
            'description' => 'Desc',
            'is_active' => true
        ]);

        Auth::shouldReceive('id')->andReturn(1);

        $surveyData = Mockery::mock();
        $surveyData->shouldReceive('update')->once()->andReturn(true);
        $surveyData->shouldReceive('fresh')->andReturn($surveyData);
        $surveyData->id = 1;
        $surveyData->title = 'Judul Baru';

        $surveyMock = Mockery::mock('alias:'.Survey::class);
        $surveyMock->shouldReceive('findOrFail')->with(1)->andReturn($surveyData);

        $controller = new SurveyController;
        $response = $controller->update($request, 1);

        $this->assertEquals(200, $response->getStatusCode());
    }

    #[Test]
    public function update_gagal_data_tidak_ditemukan()
    {
        $request = Request::create('/api/surveys/99', 'PUT', ['title' => 'Judul Baru']);
        
        $surveyMock = Mockery::mock('alias:'.Survey::class);
        $surveyMock->shouldReceive('findOrFail')
            ->with(99)
            ->andThrow(new \Illuminate\Database\Eloquent\ModelNotFoundException);

        $controller = new SurveyController;
        $response = $controller->update($request, 99);

        $this->assertEquals(404, $response->getStatusCode());
    }

    // ============================================================
    // DESTROY
    // ============================================================
    #[Test]
    public function destroy_berhasil_menghapus_survey()
    {
        DB::shouldReceive('transaction')->once()->andReturnUsing(function ($callback) {
            return $callback();
        });

        $responses = Mockery::mock();
        $responses->shouldReceive('each')->andReturnUsing(function ($callback) {
            return collect();
        });

        $questions = Mockery::mock();
        $questions->shouldReceive('each')->andReturnUsing(function ($callback) {
            return collect();
        });

        $surveyData = Mockery::mock();
        $surveyData->shouldReceive('responses')->andReturn($responses);
        $surveyData->shouldReceive('questions')->andReturn($questions);
        $surveyData->shouldReceive('delete')->once()->andReturn(true);

        $surveyMock = Mockery::mock('alias:'.Survey::class);
        $surveyMock->shouldReceive('findOrFail')->with(1)->andReturn($surveyData);

        $controller = new SurveyController;
        $response = $controller->destroy(1);

        $this->assertEquals(200, $response->getStatusCode());
    }

    #[Test]
    public function destroy_gagal_data_tidak_ditemukan()
    {
        $surveyMock = Mockery::mock('alias:'.Survey::class);
        $surveyMock->shouldReceive('findOrFail')
            ->with(99)
            ->andThrow(new \Illuminate\Database\Eloquent\ModelNotFoundException);

        $controller = new SurveyController;
        $response = $controller->destroy(99);

        $this->assertEquals(404, $response->getStatusCode());
    }

    // ============================================================
    // SHARE
    // ============================================================
    #[Test]
    public function share_berhasil_membuat_token_baru()
    {
        $surveyData = Mockery::mock();
        $surveyData->share_token = null;
        $surveyData->is_public = false;
        $surveyData->id = 1;
        $surveyData->shouldReceive('save')->once()->andReturn(true);
        $surveyData->shouldReceive('getAttribute')->with('share_token')->andReturn('abc123');
        $surveyData->shouldReceive('getAttribute')->with('is_public')->andReturn(true);

        $surveyMock = Mockery::mock('alias:'.Survey::class);
        $surveyMock->shouldReceive('findOrFail')->with(1)->andReturn($surveyData);

        $request = Request::create('/api/surveys/1/share', 'POST');
        $controller = new SurveyController;
        $response = $controller->share($request, 1);

        $this->assertEquals(200, $response->getStatusCode());
    }

    #[Test]
    public function share_gagal_survey_tidak_ditemukan()
    {
        $surveyMock = Mockery::mock('alias:'.Survey::class);
        $surveyMock->shouldReceive('findOrFail')
            ->with(99)
            ->andThrow(new \Illuminate\Database\Eloquent\ModelNotFoundException);

        $request = Request::create('/api/surveys/99/share', 'POST');
        $controller = new SurveyController;
        $response = $controller->share($request, 99);

        $this->assertEquals(500, $response->getStatusCode());
    }

    // ============================================================
    // ADD QUESTION
    // ============================================================
    #[Test]
    public function add_question_berhasil()
    {
        $request = Request::create('/api/surveys/1/questions', 'POST', [
            'question' => 'Pertanyaan baru',
            'type' => 'single',
            'required' => true,
        ]);

        DB::shouldReceive('beginTransaction')->once();
        DB::shouldReceive('commit')->once();

        $questionsMock = Mockery::mock();
        $questionsMock->shouldReceive('max')->with('order')->andReturn(0);

        $surveyData = Mockery::mock();
        $surveyData->shouldReceive('questions')->andReturn($questionsMock);
        $surveyData->id = 1;

        $surveyMock = Mockery::mock('alias:'.Survey::class);
        $surveyMock->shouldReceive('findOrFail')->with(1)->andReturn($surveyData);

        // Use overload mock that will be returned when 'new Question' is called
        $questionMock = Mockery::mock('overload:'.Question::class);
        $questionMock->shouldReceive('save')->once()->andReturn(true);
        $questionMock->shouldReceive('load')->with('options')->andReturnSelf();
        $questionMock->shouldReceive('getAttribute')->andReturn(null);
        $questionMock->shouldReceive('setAttribute')->andReturnSelf();
        $questionMock->id = 1;

        $controller = new SurveyController;
        $response = $controller->addQuestion($request, 1);

        $this->assertEquals(201, $response->getStatusCode());
    }

    #[Test]
    public function add_question_gagal_validasi()
    {
        $request = Request::create('/api/surveys/1/questions', 'POST', []);
        $controller = new SurveyController;
        $response = $controller->addQuestion($request, 1);

        $this->assertEquals(422, $response->getStatusCode());
    }

    // ============================================================
    // UPDATE QUESTION
    // ============================================================
    #[Test]
    public function update_question_berhasil()
    {
        $request = Request::create('/api/questions/1', 'PUT', [
            'question' => 'Update Pertanyaan',
            'type' => 'single',
            'required' => true,
        ]);

        DB::shouldReceive('beginTransaction')->once();
        DB::shouldReceive('commit')->once();

        $questionData = Mockery::mock();
        $questionData->order = 1;
        $questionData->shouldReceive('update')->once()->andReturn(true);
        $questionData->shouldReceive('fresh')->andReturnSelf();
        $questionData->shouldReceive('load')->with('options')->andReturnSelf();

        $questionMock = Mockery::mock('overload:'.Question::class);
        $questionMock->shouldReceive('findOrFail')->with(1)->andReturn($questionData);

        $controller = new SurveyController;
        $response = $controller->updateQuestion($request, 1);

        $this->assertEquals(200, $response->getStatusCode());
    }

    #[Test]
    public function update_question_gagal_validasi()
    {
        $request = Request::create('/api/questions/1', 'PUT', []);
        $controller = new SurveyController;
        $response = $controller->updateQuestion($request, 1);

        $this->assertEquals(422, $response->getStatusCode());
    }

    // ============================================================
    // DELETE QUESTION
    // ============================================================
    #[Test]
    public function delete_question_berhasil()
    {
        DB::shouldReceive('transaction')->once()->andReturnUsing(function ($callback) {
            return $callback();
        });

        $optionsMock = Mockery::mock();
        $optionsMock->shouldReceive('delete')->once()->andReturn(true);

        $responseItemMock = Mockery::mock('overload:'.ResponseItem::class);
        $responseItemMock->shouldReceive('where')->with('question_id', 1)->andReturnSelf();
        $responseItemMock->shouldReceive('delete')->once()->andReturn(true);

        $questionData = Mockery::mock();
        $questionData->id = 1;
        $questionData->shouldReceive('options')->andReturn($optionsMock);
        $questionData->shouldReceive('delete')->once()->andReturn(true);

        $questionMock = Mockery::mock('overload:'.Question::class);
        $questionMock->shouldReceive('findOrFail')->with(1)->andReturn($questionData);

        $controller = new SurveyController;
        $response = $controller->deleteQuestion(1);

        $this->assertEquals(200, $response->getStatusCode());
    }

    #[Test]
    public function delete_question_gagal_data_tidak_ditemukan()
    {
        $questionMock = Mockery::mock('overload:'.Question::class);
        $questionMock->shouldReceive('findOrFail')
            ->with(99)
            ->andThrow(new \Illuminate\Database\Eloquent\ModelNotFoundException);

        $controller = new SurveyController;
        $response = $controller->deleteQuestion(99);

        $this->assertEquals(404, $response->getStatusCode());
    }

    // ============================================================
    // SUBMIT RESPONSE
    // ============================================================
    #[Test]
    public function submit_response_berhasil()
    {
        $request = Request::create('/api/surveys/1/response', 'POST', [
            'answers' => [
                ['question_id' => 1, 'option_id' => 1, 'value' => 'Jawaban'],
            ],
        ]);

        Auth::shouldReceive('id')->andReturn(null);

        DB::shouldReceive('beginTransaction')->once();
        DB::shouldReceive('commit')->once();

        $questionsMock = Mockery::mock();
        $questionsMock->shouldReceive('where')->with('required', true)->andReturnSelf();
        $questionsMock->shouldReceive('pluck')->with('id')->andReturn(collect([1]));

        $surveyData = Mockery::mock();
        $surveyData->is_active = true;
        $surveyData->shouldReceive('questions')->andReturn($questionsMock);

        $surveyMock = Mockery::mock('alias:'.Survey::class);
        $surveyMock->shouldReceive('findOrFail')->with(1)->andReturn($surveyData);

        $responseData = Mockery::mock();
        $responseData->id = 1;
        $responseData->shouldReceive('load')->andReturnSelf();

        $surveyResponseMock = Mockery::mock('alias:'.SurveyResponse::class);
        $surveyResponseMock->shouldReceive('create')->andReturn($responseData);

        $responseItemMock = Mockery::mock('alias:'.ResponseItem::class);
        $responseItemMock->shouldReceive('create')->andReturn(true);

        // Mock validator to bypass DB 'exists' checks
        $validator = Mockery::mock();
        $validator->shouldReceive('fails')->andReturn(false);
        $validator->shouldReceive('validated')->andReturn($request->all());
        Validator::shouldReceive('make')->andReturn($validator);

        $controller = new SurveyController;
        $response = $controller->submitResponse($request, 1);

        $this->assertEquals(201, $response->getStatusCode());
    }

    #[Test]
    public function submit_response_gagal_validasi()
    {
        $request = Request::create('/api/surveys/1/response', 'POST', []);
        $controller = new SurveyController;
        $response = $controller->submitResponse($request, 1);

        $this->assertEquals(422, $response->getStatusCode());
    }

    // ============================================================
    // GET RESPONSES
    // ============================================================
    #[Test]
    public function get_responses_berhasil()
    {
        $request = Request::create('/api/surveys/1/responses', 'GET');

        $surveyData = Mockery::mock();
        $surveyData->id = 1;

        $surveyMock = Mockery::mock('alias:'.Survey::class);
        $surveyMock->shouldReceive('findOrFail')->with(1)->andReturn($surveyData);

        $paginator = Mockery::mock(LengthAwarePaginator::class);
        $paginator->shouldReceive('items')->andReturn([]);
        $paginator->shouldReceive('total')->andReturn(0);
        $paginator->shouldReceive('perPage')->andReturn(15);
        $paginator->shouldReceive('currentPage')->andReturn(1);
        $paginator->shouldReceive('lastPage')->andReturn(1);

        $surveyResponseMock = Mockery::mock('alias:'.SurveyResponse::class);
        $surveyResponseMock->shouldReceive('where')->with('survey_id', 1)->andReturnSelf();
        $surveyResponseMock->shouldReceive('with')->andReturnSelf();
        $surveyResponseMock->shouldReceive('orderBy')->with('submitted_at', 'desc')->andReturnSelf();
        $surveyResponseMock->shouldReceive('paginate')->with(15)->andReturn($paginator);

        $controller = new SurveyController;
        $response = $controller->getResponses($request, 1);

        $this->assertEquals(200, $response->getStatusCode());
    }

    // ============================================================
    // EXPORT
    // ============================================================
    #[Test]
    public function export_berhasil()
    {
        $surveyData = Mockery::mock();
        $surveyData->id = 1;
        $surveyData->questions = collect([]);

        $surveyMock = Mockery::mock('alias:'.Survey::class);
        $surveyMock->shouldReceive('with')->with('questions.options')->andReturnSelf();
        $surveyMock->shouldReceive('findOrFail')->with(1)->andReturn($surveyData);

        $controller = new SurveyController;
        $response = $controller->export(1);

        $this->assertEquals(200, $response->getStatusCode());
    }
}