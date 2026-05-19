<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string|null $title
 * @property bool $is_public
 * @property bool $is_active
 * @property string|null $share_token
 * @property \Illuminate\Database\Eloquent\Collection|Question[] $questions
 * @property \Illuminate\Database\Eloquent\Collection|SurveyResponse[] $responses
 */
class Survey extends Model
{
    protected $table = 'surveys';
    protected $guarded = [];

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class);
    }

    public function responses(): HasMany
    {
        return $this->hasMany(SurveyResponse::class, 'survey_id');
    }
}
