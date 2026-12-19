<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Exam extends Model
{
    public function scopeCatalog($query)
    {
        $length = $this->getConnection()->getDriverName() === 'sqlite' ? 'json_array_length' : 'JSON_LENGTH';

        return $query->select('id', 'subject', 'title', 'demo')->addSelect(['code' => DB::table('subjects')->select('code')->whereColumn('subjects.id', 'exams.subject_id')])->selectRaw("$length(questions) as question_count");
    }

    public $timestamps = false;

    protected $fillable = ['subject_id', 'subject', 'title', 'questions', 'demo'];

    protected $casts = ['questions' => 'array'];

    protected $hidden = ['questions'];
}
