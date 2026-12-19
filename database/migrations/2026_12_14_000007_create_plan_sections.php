<?php

use App\PlanSections;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plan_sections', function (Blueprint $t) {
            $t->id();
            $t->foreignId('major_id')->constrained();
            $t->string('slug', 32);
            $t->string('name', 150);
            $t->unique(['major_id', 'slug']);
            $t->unique(['major_id', 'name']);
        });
        DB::transaction(function () {
            foreach (DB::table('majors')->join('colleges', 'college_id', '=', 'colleges.id')->get(['majors.id', 'majors.name', 'colleges.name as college']) as $major) {
                PlanSections::existing($major->id, $major->college, $major->name);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plan_sections');
    }
};
