<?php

namespace Tests\Support;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

trait SharedMongoChunkSyncDatabase
{
    private string $sharedMongoChunkSyncDatabasePath;

    protected function setUpSharedMongoChunkSyncDatabase(): void
    {
        $path = tempnam('/tmp', 'shared-mongo-chunk-sync-');

        if ($path === false) {
            throw new \RuntimeException('Unable to create temporary SQLite database for Mongo chunk sync tests.');
        }

        $this->sharedMongoChunkSyncDatabasePath = $path;

        config()->set('database.default', 'sqlite');
        config()->set('database.connections.sqlite.database', $this->sharedMongoChunkSyncDatabasePath);
        config()->set('cache.default', 'array');

        DB::purge('sqlite');
        DB::reconnect('sqlite');

        Schema::create('file', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('file_src', 300)->nullable();
            $table->string('file_size', 100)->nullable();
            $table->string('file_type', 150)->nullable();
            $table->string('description', 200)->nullable();
            $table->unsignedSmallInteger('id_file_category')->nullable();
            $table->uuid('doc_id')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('file_chunks', function (Blueprint $table): void {
            $table->increments('id');
            $table->unsignedInteger('id_file');
            $table->uuid('chunk_id')->nullable();
            $table->char('mongo_object_id', 24)->nullable()->unique();
            $table->smallInteger('page_number')->nullable();
            $table->smallInteger('chunk_index')->nullable();
            $table->smallInteger('chunk_size')->nullable();
            $table->smallInteger('chunk_overlap')->nullable();
            $table->smallInteger('page_overlap_chars')->nullable();
            $table->boolean('has_page_overlap')->nullable();
            $table->text('embedding')->nullable();
            $table->timestamps();
        });
    }

    protected function tearDownSharedMongoChunkSyncDatabase(): void
    {
        DB::disconnect('sqlite');

        if (isset($this->sharedMongoChunkSyncDatabasePath) && file_exists($this->sharedMongoChunkSyncDatabasePath)) {
            unlink($this->sharedMongoChunkSyncDatabasePath);
        }
    }
}
