<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $survey_id
 * @property string $question
 * @property string $type
 * @property bool $required
 * @property int $order
 * @property \Illuminate\Database\Eloquent\Collection|Option[] $options
 */
class Question extends Model
{
    protected $table = 'questions';
    protected $guarded = [];

    public function options(): HasMany
    {
        return $this->hasMany(Option::class);
    }

    public function survey(): BelongsTo
    {
        return $this->belongsTo(Survey::class, 'survey_id');
    }
}
