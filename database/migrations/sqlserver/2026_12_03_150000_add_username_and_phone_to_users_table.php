<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username')->nullable()->after('name');
            $table->string('phone', 30)->nullable()->after('email');
            $table->dateTime('phone_verified_at')->nullable()->after('email_verified_at');
        });

        DB::statement('CREATE UNIQUE INDEX users_username_unique ON users (username) WHERE username IS NOT NULL');
        DB::statement('CREATE UNIQUE INDEX users_phone_unique ON users (phone) WHERE phone IS NOT NULL');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('DROP INDEX users_username_unique ON users');
        DB::statement('DROP INDEX users_phone_unique ON users');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['username', 'phone', 'phone_verified_at']);
        });
    }
};
