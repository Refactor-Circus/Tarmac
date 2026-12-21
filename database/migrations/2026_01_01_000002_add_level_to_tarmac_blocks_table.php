<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use RefactorCircus\Tarmac\Support\Tables;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table(Tables::name('blocks'), function (Blueprint $table): void {
            // A title's or heading's depth (1-6), when its parser knows it.
            $table->unsignedTinyInteger('level')->nullable()->after('type');
        });
    }

    public function down(): void
    {
        Schema::table(Tables::name('blocks'), function (Blueprint $table): void {
            $table->dropColumn('level');
        });
    }
};
