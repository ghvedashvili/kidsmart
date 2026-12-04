<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** „დასახარისხებელი“ კლასი: მისი კითხვები მასწავლებელს ცალკე უჩანს, რომ სწორ კლასში გადაიტანოს */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('grades', function (Blueprint $table) {
            $table->boolean('is_sorting')->default(false)->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('grades', function (Blueprint $table) {
            $table->dropColumn('is_sorting');
        });
    }
};
