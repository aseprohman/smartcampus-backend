<?php

namespace Tests\Support;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

trait SharedDocumentsDatabase
{
    private string $sharedDocumentsDatabasePath;

    protected function setUpSharedDocumentsDatabase(): void
    {
        $path = tempnam('/tmp', 'shared-documents-');

        if ($path === false) {
            throw new \RuntimeException('Unable to create temporary SQLite database for shared document tests.');
        }

        $this->sharedDocumentsDatabasePath = $path;

        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', $this->sharedDocumentsDatabasePath);

        DB::purge('sqlite');
        DB::reconnect('sqlite');

        Schema::create('file_category', function (Blueprint $table): void {
            $table->smallIncrements('id');
            $table->string('category', 100)->nullable();
            $table->string('description', 200)->nullable();
            $table->string('path', 200)->nullable();
            $table->boolean('is_generated')->nullable();
            $table->boolean('need_parse')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('file', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('file_src', 300)->nullable();
            $table->string('file_size', 100)->nullable();
            $table->string('file_type', 150)->nullable();
            $table->string('description', 200)->nullable();
            $table->unsignedSmallInteger('id_file_category')->nullable();
            $table->uuid('doc_id')->nullable();
            $table->boolean('completed_parse')->nullable();
            $table->boolean('need_parse')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('file_parsed', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('id_file');
            $table->smallInteger('total_pages')->nullable();
            $table->smallInteger('total_chunks')->nullable();
            $table->string('status', 50)->nullable();
            $table->string('error_messages', 300)->nullable();
            $table->timestamp('start_time')->nullable();
            $table->timestamp('finish_time')->nullable();
            $table->uuid('doc_id')->nullable();
            $table->timestamps();
        });

        Schema::create('file_chunks', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('id_file')->nullable();
            $table->unsignedInteger('id_file_parsed')->nullable();
            $table->char('mongo_object_id', 24)->nullable()->unique();
            $table->uuid('chunk_id')->nullable();
            $table->smallInteger('page_number')->nullable();
            $table->smallInteger('chunk_index')->nullable();
            $table->smallInteger('chunk_size')->nullable();
            $table->smallInteger('chunk_overlap')->nullable();
            $table->smallInteger('page_overlap_chars')->nullable();
            $table->boolean('has_page_overlap')->nullable();
            $table->text('embedding')->nullable();
            $table->string('content', 2000)->nullable();
            $table->timestamps();
        });
    }

    protected function tearDownSharedDocumentsDatabase(): void
    {
        DB::disconnect('sqlite');

        if (isset($this->sharedDocumentsDatabasePath) && file_exists($this->sharedDocumentsDatabasePath)) {
            unlink($this->sharedDocumentsDatabasePath);
        }
    }
}
