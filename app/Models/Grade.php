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

    public const DEFAULT_RANK_ICON = '⭐';

    /** level_names: {"1": {"name": "...", "icon": "🦊"}} (ძველი ფორმატი — {"1": "სახელი"} — ისევ იკითხება) */
    private function rankEntry(int $level): array
    {
        $e = ($this->level_names ?? [])[(string) $level] ?? null;
        return is_array($e) ? $e : ['name' => $e];
    }

    /** ადმინის დარქმეული სახელი (თუ აქვს) */
    public function rankName(int $level): ?string
    {
        $n = trim((string) ($this->rankEntry($level)['name'] ?? ''));
        return $n !== '' ? $n : null;
    }

    public function rankIcon(int $level): string
    {
        $i = trim((string) ($this->rankEntry($level)['icon'] ?? ''));
        return $i !== '' ? $i : self::DEFAULT_RANK_ICON;
    }

    /**
     * ['number' => 23, 'name' => 'მკვლევარი'|null, 'icon' => '🦊', 'label' => '🦊 მკვლევარი']
     * ბავშვს უჩანს იკონი + სახელი; სანამ ადმინი სახელს არ დაარქმევს — იკონი + რიცხვი.
     */
    public function rank(int $level): array
    {
        $num = $this->rankNumber($level);
        $name = $this->rankName($level);
        $icon = $this->rankIcon($level);
        return ['number' => $num, 'name' => $name, 'icon' => $icon, 'label' => $icon . ' ' . ($name ?? $num)];
    }

    /** წოდება რიცხვით (23 → 2 კლასი, დონე 3) — ძველ ჩანაწერებში მხოლოდ რიცხვი ინახება */
    public static function rankByNumber(int $num): ?array
    {
        static $byNumber = null;
        $byNumber ??= static::all()->keyBy('number');
        $g = $byNumber[intdiv($num, 10)] ?? null;
        return $g ? $g->rank($num % 10) : null;
    }

    public function topics(): HasMany
    {
        return $this->hasMany(Topic::class);
    }
}
