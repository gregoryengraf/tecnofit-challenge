<?php

use Hyperf\Database\Schema\Schema;
use Hyperf\Database\Schema\Blueprint;
use Hyperf\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Check if version column already exists
        if (!Schema::hasColumn('accounts', 'version')) {
            Schema::table('accounts', function (Blueprint $table) {
                $table->unsignedBigInteger('version')->default(1)->after('balance');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            if (Schema::hasColumn('accounts', 'version')) {
                $table->dropColumn('version');
            }
        });
    }
};

