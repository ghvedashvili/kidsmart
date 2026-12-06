<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Grade extends Model
{
    protected $fillable = ['number', 'name', 'is_active', 'is_sorting', 'max_level', 'level_names'];

    protected $casts = ['is_active' => 'boolean', 'is_sorting' => 'boolean', 'max_level' => 'integer', 'level_names' => 'array'];

    public const DEFAULT_MAX_LEVEL = 3;

    /**
     * წოდება — ბავშვს კლასი/დონე არ უჩანს, უჩანს წოდება: კლასი × 10 + დონე (2 კლასი, დონე 1 → 21).
     */
    public function rankNumber(int $level): int
    {
        return (int) $this->number * 10 + $level;
    }

    /** ადმინის დარქმეული სახელი (თუ აქვს) */
    public function rankName(int $level): ?string
    {
        $n = trim((string) (($this->level_names ?? [])[(string) $level] ?? ''));
        return $n !== '' ? $n : null;
    }

    /** ['number' => 23, 'name' => 'მკვლევარი'|null, 'label' => '23 · მკვლევარი' | '23'] */
    public function rank(int $level): array
    {
        $num = $this->rankNumber($level);
        $name = $this->rankName($level);
        return ['number' => $num, 'name' => $name, 'label' => $name ? $num . ' · ' . $name : (string) $num];
    }

    public function topics(): HasMany
    {
        return $this->hasMany(Topic::class);
    }
}
