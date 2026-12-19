<?php

namespace App;

use Illuminate\Support\Facades\DB;

class PlanSections
{
    public static function initialize(int $major, string $template): void
    {
        $labels = match ($template) {
            'standard' => config('sections'),
            'specialty' => array_intersect_key(config('sections'), array_flip(['major-required', 'major-elective'])),
            default => [],
        };
        foreach ($labels as $slug => $name) {
            DB::table('plan_sections')->insert(['major_id' => $major, 'slug' => $slug, 'name' => $name]);
        }
    }

    public static function existing(int $id, string $college, string $major): void
    {
        self::initialize($id, $college !== 'دبلومات التأهيل' ? 'standard' : ($major === 'دبلوم التأهيل التربوي' ? 'specialty' : 'direct'));
    }

    public static function forMajor(int $major): array
    {
        return DB::table('plan_sections')->where('major_id', $major)->orderBy('id')->pluck('name', 'slug')->all();
    }
}
