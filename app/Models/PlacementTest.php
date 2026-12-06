<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** დონის დამდგენი ტესტი — state: ladder (წოდებების კიბე), pos, block, verdict, fails, used, log, current */
class PlacementTest extends Model
{
    protected $fillable = ['child_id', 'start_grade_id', 'state', 'answered', 'result_grade_id', 'result_level', 'completed_at'];

    protected $casts = ['state' => 'array', 'answered' => 'integer', 'result_level' => 'integer', 'completed_at' => 'datetime'];

    public function child(): BelongsTo
    {
        return $this->belongsTo(User::class, 'child_id');
    }

    public function startGrade(): BelongsTo
    {
        return $this->belongsTo(Grade::class, 'start_grade_id');
    }

    public function resultGrade(): BelongsTo
    {
        return $this->belongsTo(Grade::class, 'result_grade_id');
    }
}
