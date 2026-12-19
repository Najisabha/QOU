<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subjects', function (Blueprint $t) {
            $t->dropUnique(['name']);
            $t->unsignedTinyInteger('credit_hours')->default(3);
        });
    }

    public function down(): void
    {
        Schema::table('subjects', fn (Blueprint $t) => $t->unique('name'));
        Schema::table('subjects', fn (Blueprint $t) => $t->dropColumn('credit_hours'));
    }
};
