<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * კითხვების ახსნები (მელას ანიმაცია). ერთი ახსნა შეიძლება მიება რამდენიმე კითხვას (ტყუპ შაბლონებს),
 * ერთ კითხვას კი — მხოლოდ ერთი ახსნა.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('question_explanations', function (Blueprint $table) {
            $table->id();
            $table->string('type', 40)->default('equalize');
            $table->string('title')->nullable();
            $table->json('params')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('question_explanation_template', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_explanation_id')->constrained('question_explanations')->cascadeOnDelete();
            $table->foreignId('question_template_id')->constrained('question_templates')->cascadeOnDelete();
            $table->unique('question_template_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('question_explanation_template');
        Schema::dropIfExists('question_explanations');
    }
};
