<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_names', function (Blueprint $t) {
            $t->id();
            $t->string('name', 120)->unique();
        });
        DB::table('exam_names')->insert([['name' => 'امتحان نصفي'], ['name' => 'امتحان نهائي']]);
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_names');
    }
};
