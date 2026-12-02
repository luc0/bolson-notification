<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Single-use invites an admin creates with members:invite (ADR-007). Owned by Members.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('member_invites', function (Blueprint $table) {
            $table->id();
            $table->string('alias')->unique();
            $table->string('token', 64)->unique();
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_invites');
    }
};
