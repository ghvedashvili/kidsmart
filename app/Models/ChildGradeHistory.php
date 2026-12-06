<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChildGradeHistory extends Model
{
    protected $table = 'child_grade_history';

    protected $fillable = ['user_id', 'grade_id', 'difficulty', 'tests_completed', 'reason'];

    /** მხოლოდ ნამდვილი კლასიდან გასვლები — დონის დამდგენი ტესტის ჩანაწერების გარეშე */
    public function scopeReal($q)
    {
        return \Illuminate\Support\Facades\Schema::hasColumn($this->getTable(), 'reason')
            ? $q->where(fn ($w) => $w->whereNull('reason')->orWhere('reason', '!=', 'placement'))
            : $q;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function grade(): BelongsTo
    {
        return $this->belongsTo(Grade::class);
    }
}
