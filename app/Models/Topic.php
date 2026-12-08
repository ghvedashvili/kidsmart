<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Topic extends Model
{
    protected $fillable = ['grade_id', 'name', 'sequence', 'is_active'];

    protected $casts = ['sequence' => 'integer', 'is_active' => 'boolean'];

    /** @deprecated თემა ყველა კლასისთვის საერთოა — კლასი კითხვას აქვს (QuestionTemplate::grade) */
    public function grade(): BelongsTo
    {
        return $this->belongsTo(Grade::class);
    }

    /**
     * თემები, რომლებშიც ამ კლასისთვის (და დონისთვის, თუ მითითებულია) აქტიური კითხვა არის.
     * ბავშვს მხოლოდ ასეთი თემები უჩანს.
     */
    public function scopeForGrade($query, $gradeId, ?int $difficulty = null)
    {
        return $query->where('topics.is_active', true)
            ->whereHas('questionTemplates', fn ($q) => $q->where('grade_id', $gradeId)->where('is_active', true)
                ->when($difficulty, fn ($q) => $q->where('difficulty', $difficulty)));
    }

    /** ერთი, საერთო რიგი ყველა კლასისთვის */
    public function scopeOrdered($query)
    {
        return $query->orderByRaw('topics.sequence IS NULL')->orderBy('topics.sequence')->orderBy('topics.name');
    }

    public function questionTemplates(): HasMany
    {
        return $this->hasMany(QuestionTemplate::class);
    }

    public function videos(): HasMany
    {
        return $this->hasMany(TopicVideo::class)->orderBy('order');
    }
}
