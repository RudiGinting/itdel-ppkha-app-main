<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $survey_id
 * @property int|null $user_id
 * @property string|null $respondent_name
 * @property \Illuminate\Support\Carbon|null $submitted_at
 * @property \Illuminate\Database\Eloquent\Collection|ResponseItem[] $items
 */
class SurveyResponse extends Model
{
    protected $table = 'survey_responses';
    protected $guarded = [];

    public function items(): HasMany
    {
        return $this->hasMany(ResponseItem::class, 'response_id');
    }

    public function survey(): BelongsTo
    {
        return $this->belongsTo(Survey::class, 'survey_id');
    }
}
