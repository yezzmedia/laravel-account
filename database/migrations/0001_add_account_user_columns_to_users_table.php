<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users') === false) {
            return;
        }

        Schema::table('users', function (Blueprint $table): void {
            $columns = [
                'first_name' => 'string:255',
                'last_name' => 'string:255',
                'display_name' => 'string:255',
                'title' => 'string:150',
                'company' => 'string:150',
                'locale' => 'string:10',
                'timezone' => 'string:100',
                'phone' => 'string:50',
                'avatar_url' => 'text',
                'bio' => 'text',
                'address_line_1' => 'string:255',
                'address_line_2' => 'string:255',
                'postal_code' => 'string:20',
                'city' => 'string:120',
                'state' => 'string:120',
                'country_code' => 'char:2',
            ];

            foreach ($columns as $column => $definition) {
                if (Schema::hasColumn('users', $column)) {
                    continue;
                }

                $parts = explode(':', $definition);
                $type = $parts[0];
                $hasLength = isset($parts[1]);
                $columnDef = $hasLength
                    ? $table->{$type}($column, (int) $parts[1])
                    : $table->{$type}($column);
                $columnDef->nullable();
            }
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('users') === false) {
            return;
        }

        Schema::table('users', function (Blueprint $table): void {
            $columns = [
                'first_name', 'last_name', 'display_name', 'title', 'company',
                'locale', 'timezone', 'phone', 'avatar_url', 'bio',
                'address_line_1', 'address_line_2', 'postal_code', 'city', 'state', 'country_code',
            ];

            $existing = array_values(array_filter($columns, static fn (string $column): bool => Schema::hasColumn('users', $column)));

            if ($existing === []) {
                return;
            }

            $table->dropColumn($existing);
        });
    }
};
