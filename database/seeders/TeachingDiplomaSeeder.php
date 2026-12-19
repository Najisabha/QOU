<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TeachingDiplomaSeeder extends Seeder
{
    public function run(): void
    {
        $required = [
            '0101' => 'تعلم كيف تتعلم',
            '5103' => 'المنهاج التربوي',
            '5111' => 'علم النفس التطوري',
            '5114' => 'علم النفس التربوي',
            '5300' => 'تكنولوجيا التعليم',
            '5301' => 'ادارة الصف وتنظيمه',
            '5302' => 'تصميم التدريس',
            '5303' => 'مناهج البحث العلمي',
            '5320' => 'القياس والتقويم في التعلم والتعليم',
            '5420' => 'تربية عملية (1)',
            '5425' => 'تربية عملية (2)',
        ];
        $elective = [
            '5204' => 'طرائق التدريس والتدريب العامة',
            '5382' => 'أساليب تدريس التكنولوجيا',
            '5406' => 'التربية الرياضية وطرائق تدريسها',
            '5407' => 'التربية الفنية وطرائق تدريسها',
            '5424' => 'أساليب تدريس التربية الإسلامية',
            '5438' => 'أساليب تدريس العلوم الاجتماعية',
            '5449' => 'أساليب تدريس اللغة العربية',
            '5469' => 'أساليب تدريس الرياضيات',
            '5498' => 'أساليب تدريس العلوم',
            '8388' => 'أساليب تدريس اللغة العبرية',
        ];
        DB::transaction(function () use ($required, $elective) {
            $major = DB::table('majors')->where('name', 'دبلوم التأهيل التربوي')->whereIn('college_id', DB::table('colleges')->where('name', 'دبلومات التأهيل')->select('id'))->firstOrFail();
            foreach (['major-required' => $required, 'major-elective' => $elective] as $section => $courses) {
                foreach ($courses as $code => $name) {
                    $code = (string) $code;
                    $id = DB::table('subjects')->where('code', $code)->value('id') ?? DB::table('subjects')->insertGetId(compact('name', 'code'));
                    DB::table('subjects')->where('id', $id)->update(['credit_hours' => $code === '5420' ? 2 : 3]);
                    DB::table('major_subject')->updateOrInsert(['major_id' => $major->id, 'subject_id' => $id], compact('section'));
                }
            }
        });
    }
}

