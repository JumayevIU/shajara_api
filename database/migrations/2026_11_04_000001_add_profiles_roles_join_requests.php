<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * API v2: foydalanuvchi profili, a'zo rollari (owner/editor/viewer),
 * qo'shilish so'rovlari va kartadagi tug'ilgan joy (moslik qidiruvi uchun).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            // first_name Telegram'dan keladi va har kirishda yangilanadi —
            // profil ismi alohida ustunda saqlanadi.
            $t->string('profile_first_name', 100)->nullable();
            $t->string('last_name', 100)->nullable();
            $t->string('patronymic', 100)->nullable(); // otasining ismi
            $t->string('gender', 1)->nullable();       // m | f
            $t->smallInteger('birth_year')->nullable();
            $t->string('birth_place', 150)->nullable();
            $t->timestamp('profile_filled_at')->nullable();
        });

        Schema::table('tree_members', function (Blueprint $t) {
            $t->string('role', 10)->default('viewer'); // owner | editor | viewer
        });

        Schema::table('persons', function (Blueprint $t) {
            $t->string('birth_place', 150)->nullable();
        });

        Schema::create('join_requests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tree_id')->constrained('trees')->cascadeOnDelete();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('person_id')->nullable()->constrained('persons')->nullOnDelete();
            $t->string('status', 10)->default('pending'); // pending | approved | rejected | cancelled
            $t->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('decided_at')->nullable();
            $t->timestamps();
            $t->index(['tree_id', 'status']);
            $t->index(['user_id', 'status']);
        });

        // Mavjud a'zolar: yaratgan odam → owner, qolganlar → editor
        // (ular hozir ham tahrirlay oladi — xatti-harakat o'zgarmaydi).
        $owners = DB::table('trees')->pluck('owner_id', 'id');
        foreach (DB::table('tree_members')->get() as $m) {
            DB::table('tree_members')->where('id', $m->id)->update([
                'role' => ($owners[$m->tree_id] ?? null) === $m->user_id ? 'owner' : 'editor',
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('join_requests');
        Schema::table('persons', fn (Blueprint $t) => $t->dropColumn('birth_place'));
        Schema::table('tree_members', fn (Blueprint $t) => $t->dropColumn('role'));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn([
            'profile_first_name', 'last_name', 'patronymic', 'gender',
            'birth_year', 'birth_place', 'profile_filled_at',
        ]));
    }
};
