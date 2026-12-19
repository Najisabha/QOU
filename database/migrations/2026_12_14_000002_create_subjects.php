<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subjects', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->string('code', 32)->nullable()->unique();
        });
        Schema::table('exams', fn (Blueprint $t) => $t->foreignId('subject_id')->nullable()->constrained());
        foreach (DB::table('exams')->distinct()->pluck('subject') as $name) {
            $id = DB::table('subjects')->insertGetId(['name' => $name]);
            DB::table('exams')->where('subject', $name)->update(['subject_id' => $id]);
        }
    }

    public function down(): void
    {
        Schema::table('exams', fn (Blueprint $t) => $t->dropConstrainedForeignId('subject_id'));
        Schema::dropIfExists('subjects');
    }
};
