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
        Schema::create(Tables::name('documents'), function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            // Morph columns rather than a foreign key: the host's user model
            // and its key type are its own.
            $table->string('user_type')->nullable();
            $table->string('user_id')->nullable();
            $table->string('name');
            $table->string('mime_type', 128);
            // Null is the application's default disk when the document was stored.
            $table->string('disk', 64)->nullable();
            $table->string('path', 1024);
            $table->unsignedBigInteger('bytes');
            $table->char('sha256', 64);
            $table->timestamps();

            $table->index(['user_type', 'user_id', 'id']);
            $table->index('sha256');
        });

        Schema::create(Tables::name('parses'), function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('document_id')->constrained(Tables::name('documents'))->cascadeOnDelete();
            // The key of the parser in `tarmac.parsers`.
            $table->string('parser', 64);
            // pending, running, completed, failed.
            $table->string('status', 16);
            $table->unsignedInteger('page_count')->nullable();
            $table->longText('markdown')->nullable();
            $table->text('failure')->nullable();
            $table->json('usage')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['document_id', 'id']);
        });

        Schema::create(Tables::name('blocks'), function (Blueprint $table): void {
            $table->id();
            $table->foreignId('parse_id')->constrained(Tables::name('parses'))->cascadeOnDelete();
            // What an extraction cites: `p{page}-b{n}`, unique in its parse.
            $table->string('reference', 32);
            $table->unsignedInteger('page');
            $table->unsignedInteger('position');
            $table->string('type', 16);
            $table->longText('text');
            // The box on the page, as fractions of its width and height.
            $table->decimal('left', 8, 6)->nullable();
            $table->decimal('top', 8, 6)->nullable();
            $table->decimal('width', 8, 6)->nullable();
            $table->decimal('height', 8, 6)->nullable();
            // measured (by OCR) or estimated (by a model).
            $table->string('grounding', 16);
            $table->decimal('confidence', 6, 5)->nullable();
            $table->timestamp('created_at')->nullable();

            $table->unique(['parse_id', 'reference']);
            $table->index(['parse_id', 'position']);
        });

        Schema::create(Tables::name('extractions'), function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('parse_id')->constrained(Tables::name('parses'))->cascadeOnDelete();
            // pending, running, completed, failed.
            $table->string('status', 16);
            $table->json('schema');
            $table->text('instructions')->nullable();
            // The pages read, for one document of a split file; null is the whole parse.
            $table->unsignedInteger('first_page')->nullable();
            $table->unsignedInteger('last_page')->nullable();
            // The extracted values, shaped as the schema.
            $table->json('result')->nullable();
            // One entry per field: its path, value, the blocks it cites, its
            // confidence and why it needs review.
            $table->json('fields')->nullable();
            $table->boolean('needs_review')->default(false);
            $table->text('failure')->nullable();
            $table->json('usage')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['parse_id', 'id']);
        });

        Schema::create(Tables::name('analyses'), function (Blueprint $table): void {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('parse_id')->constrained(Tables::name('parses'))->cascadeOnDelete();
            // split, outline, schema.
            $table->string('kind', 16);
            // pending, running, completed, failed.
            $table->string('status', 16);
            // What it was asked with: a split's types, a schema's instructions.
            $table->json('input')->nullable();
            $table->json('result')->nullable();
            $table->boolean('needs_review')->default(false);
            $table->text('failure')->nullable();
            $table->json('usage')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['parse_id', 'kind', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(Tables::name('analyses'));
        Schema::dropIfExists(Tables::name('extractions'));
        Schema::dropIfExists(Tables::name('blocks'));
        Schema::dropIfExists(Tables::name('parses'));
        Schema::dropIfExists(Tables::name('documents'));
    }
};
