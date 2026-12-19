<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('major_subject', fn (Blueprint $table) => $table->string('section', 32)->nullable());
    }

    public function down(): void
    {
        Schema::table('major_subject', fn (Blueprint $table) => $table->dropColumn('section'));
    }
};
