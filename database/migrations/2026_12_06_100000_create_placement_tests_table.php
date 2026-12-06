<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * დონის დამდგენი ტესტი: ახალი ბავშვი ჯერ ამას წერს (10 კითხვა, ადაპტური „კიბე“) —
 * შედეგი ადგენს კლასს და დონეს. child_settings.needs_placement = სანამ არ დაწერს, დღის ტესტი დაკეტილია.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('placement_tests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('start_grade_id')->nullable()->constrained('grades')->nullOnDelete();
            $table->json('state')->nullable();
            $table->unsignedTinyInteger('answered')->default(0);
            $table->foreignId('result_grade_id')->nullable()->constrained('grades')->nullOnDelete();
            $table->unsignedTinyInteger('result_level')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->index(['child_id', 'completed_at']);
        });

        Schema::table('child_settings', function (Blueprint $table) {
            $table->boolean('needs_placement')->default(false)->after('difficulty');
            $table->foreignId('placement_grade_id')->nullable()->after('needs_placement')->constrained('grades')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('child_settings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('placement_grade_id');
            $table->dropColumn('needs_placement');
        });
        Schema::dropIfExists('placement_tests');
    }
};
