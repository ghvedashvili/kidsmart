<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** წოდებების სახელები: კლასის თითო დონეს (წოდება = კლასი×10 + დონე) შეიძლება სახელი ჰქონდეს — {"1": "...", "2": "..."} */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('grades', function (Blueprint $table) {
            $table->json('level_names')->nullable()->after('max_level');
        });
    }

    public function down(): void
    {
        Schema::table('grades', function (Blueprint $table) {
            $table->dropColumn('level_names');
        });
    }
};
