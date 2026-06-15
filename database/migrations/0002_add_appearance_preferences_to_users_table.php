<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users') === false || Schema::hasColumn('users', 'appearance_theme')) {
            return;
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->string('appearance_theme', 20)->nullable();
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('users') === false || Schema::hasColumn('users', 'appearance_theme') === false) {
            return;
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('appearance_theme');
        });
    }
};
