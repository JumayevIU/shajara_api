<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** v2.1: kasb serverda saqlanadi; tahrirlash huquqi kartaga bog'lanadi. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('persons', fn (Blueprint $t) => $t->string('occupation', 120)->nullable());

        // Yangi qoida: kartasi yo'q a'zo tahrirlay olmaydi.
        // Kartasi bor viewer'larga tegilmaydi — bu egasining qarori bo'lishi mumkin.
        DB::table('tree_members')->where('role', 'editor')->whereNull('person_id')
            ->update(['role' => 'viewer']);
    }

    public function down(): void
    {
        Schema::table('persons', fn (Blueprint $t) => $t->dropColumn('occupation'));
    }
};
