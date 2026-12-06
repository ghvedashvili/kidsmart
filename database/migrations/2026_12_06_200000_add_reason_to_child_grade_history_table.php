<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** კლასების ისტორიის ჩანაწერის მიზეზი: null — კლასიდან გასვლა (ძველი ქცევა), 'placement' — დონის დამდგენი ტესტის შედეგი */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('child_grade_history', function (Blueprint $table) {
            $table->string('reason', 30)->nullable()->after('tests_completed');
        });
    }

    public function down(): void
    {
        Schema::table('child_grade_history', function (Blueprint $table) {
            $table->dropColumn('reason');
        });
    }
};
