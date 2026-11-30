<?php

use App\Domains\Members\Support\MemberAlias;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Anonymous alias of each member in users.name ("Coihue 4821", MemberAlias). Existing members get one.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('name')->nullable()->unique()->after('id');
        });

        DB::table('users')->whereNull('name')->orderBy('id')->pluck('id')->each(
            fn (int $id) => DB::table('users')->where('id', $id)->update(['name' => MemberAlias::generate()])
        );
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['name']);
            $table->dropColumn('name');
        });
    }
};
