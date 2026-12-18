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
        Schema::table(Tables::name('documents'), function (Blueprint $table): void {
            // A file Tarmac was pointed at (Tarmac::adopt()) rather than given:
            // it stays on its disk when the document is deleted.
            $table->boolean('adopted')->default(false)->after('sha256');
        });
    }

    public function down(): void
    {
        Schema::table(Tables::name('documents'), function (Blueprint $table): void {
            $table->dropColumn('adopted');
        });
    }
};
