<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')->where('role', 'user')->update(['role' => 'player']);

        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('player')->change();
        });
    }

    public function down(): void
    {
        DB::table('users')->whereIn('role', ['coach', 'player', 'manager'])->update(['role' => 'user']);
    }
};
