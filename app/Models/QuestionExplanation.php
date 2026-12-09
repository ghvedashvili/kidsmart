<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * კითხვის ახსნა — მელას ანიმაცია (resources/views/partials/ks-explain.blade.php).
 * params-ში ველები ან პირდაპირი მნიშვნელობაა („ფორთოხალი“), ან კითხვის ცვლადი („{{A}}“) —
 * ვარჯიშის დროს ცვლადები იმ რიცხვებით/სახელებით იცვლება, რაც ბავშვს ამ კითხვაში შეხვდა.
 */
class QuestionExplanation extends Model
{
    protected $fillable = ['type', 'title', 'params', 'is_active'];

    protected $casts = ['params' => 'array', 'is_active' => 'boolean'];

    /** ანიმაციის ტიპები და მათი ველები: [ველი => [სახელი, რიცხვია?, მაგალითი]] */
    public const TYPES = [
        'equalize' => [
            'label'  => 'გათანაბრება — რამდენი უნდა მისცეს ერთმა მეორეს, რომ თანაბრად ჰქონდეთ',
            'fields' => [
                'name_a' => ['პირველი ბავშვის სახელი', false, '{{N1}} ან თეკლა'],
                'a'      => ['პირველის რაოდენობა', true, '{{A}}'],
                'name_b' => ['მეორე ბავშვის სახელი', false, '{{N2}} ან ალექსანდრე'],
                'b'      => ['მეორის რაოდენობა', true, '{{B}}'],
                'item'   => ['რა ნივთია', false, 'ფორთოხალი ან {{ITEM}}'],
            ],
        ],
        'equalize_back' => [
            'label'  => 'გათანაბრება უკუღმა — ერთმა მეორეს მისცა და თანაბრად აქვთ; რამდენი ჰქონდა მეორეს',
            'fields' => [
                'name_a' => ['ვინ აძლევს (სახელი)', false, '{{N1}} ან სანდრო'],
                'a'      => ['რამდენი აქვს მიმცემს', true, '{{A}}'],
                'g'      => ['რამდენი მისცა', true, '{{G}}'],
                'name_b' => ['ვინ იღებს (სახელი)', false, '{{N2}} ან ელენე'],
                'item'   => ['რა ნივთია', false, 'ატამი ან {{ITEM}}'],
            ],
        ],
    ];

    public function templates(): BelongsToMany
    {
        return $this->belongsToMany(QuestionTemplate::class, 'question_explanation_template');
    }

    /** ცვლადების ჩასმა; ბრუნდება ['type' => …, 'params' => […]] ან null, თუ რამე ვერ ამოიხსნა */
    public function resolve(array $vars): ?array
    {
        $def = self::TYPES[$this->type] ?? null;
        if (! $def) return null;
        $out = [];
        foreach ($def['fields'] as $key => [$label, $numeric]) {
            $raw = (string) ($this->params[$key] ?? '');
            $val = trim(preg_replace_callback('/\{\{\s*(\w+)\s*\}\}/u', fn ($m) => array_key_exists($m[1], $vars) ? (string) $vars[$m[1]] : $m[0], $raw));
            if (str_contains($val, '{{')) return null; // ცვლადი ამ კითხვაში არ არის
            if ($numeric) {
                if (! is_numeric($val)) return null;
                $val = (int) $val;
            }
            $out[$key] = $val;
        }
        return ['type' => $this->type, 'params' => $out];
    }

    /** ვარჯიშისთვის: ამ კითხვის აქტიური ახსნა, ამ ცვლადებით */
    public static function forTemplate(?int $templateId, ?array $vars): ?array
    {
        if (! $templateId || ! $vars) return null;
        try {
            $e = static::where('is_active', true)
                ->whereHas('templates', fn ($q) => $q->where('question_templates.id', $templateId))
                ->first();
            return $e?->resolve($vars);
        } catch (\Throwable $ex) {
            return null; // მაგ. migrate ჯერ არ გაშვებულა — ვარჯიში ახსნის გარეშე გაგრძელდეს
        }
    }
}
