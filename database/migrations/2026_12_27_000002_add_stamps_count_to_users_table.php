<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'stamps_count')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->unsignedInteger('stamps_count')->default(0)->after('role');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'stamps_count')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropColumn('stamps_count');
            });
        }
    }
};
