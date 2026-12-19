<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('colleges', function (Blueprint $t) {
            $t->id();
            $t->string('name', 150)->unique();
        });
        Schema::create('majors', function (Blueprint $t) {
            $t->id();
            $t->foreignId('college_id')->constrained();
            $t->string('name', 150);
            $t->unique(['college_id', 'name']);
        });
        Schema::create('major_subject', function (Blueprint $t) {
            $t->foreignId('major_id')->constrained();
            $t->foreignId('subject_id')->constrained();
            $t->primary(['major_id', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('major_subject');
        Schema::dropIfExists('majors');
        Schema::dropIfExists('colleges');
    }
};
