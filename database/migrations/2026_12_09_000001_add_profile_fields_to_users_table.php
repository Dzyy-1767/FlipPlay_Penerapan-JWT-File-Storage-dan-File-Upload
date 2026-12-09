<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->text('bio')->nullable()->after('password');
            $table->string('avatar_path')->nullable()->after('bio');
            $table->string('avatar_original_name')->nullable()->after('avatar_path');
            $table->unsignedBigInteger('avatar_size')->nullable()->after('avatar_original_name');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['bio', 'avatar_path', 'avatar_original_name', 'avatar_size']);
        });
    }
};
