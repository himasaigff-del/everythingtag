<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddVideoMetadataToBlogsTable extends Migration
{
    public function up()
    {
        Schema::table('blogs', function (Blueprint $table) {
            // don't rely on "after" for portability — just add columns
            $table->string('video_path')->nullable();

            $table->string('video_mime')->nullable();
            $table->unsignedBigInteger('video_filesize')->nullable(); // bytes
            $table->unsignedInteger('video_width')->nullable();
            $table->unsignedInteger('video_height')->nullable();
            $table->decimal('video_duration', 10, 3)->nullable(); // seconds
            $table->string('video_codec')->nullable();
            $table->string('audio_codec')->nullable();
            $table->unsignedBigInteger('video_bitrate')->nullable();

            $table->json('video_metadata')->nullable(); // full ffprobe output

            // index for quick queries
            $table->index(['video_width','video_height']);
        });
    }

    public function down()
    {
        Schema::table('blogs', function (Blueprint $table) {
            // drop index if exists, then drop columns
            $sm = Schema::getConnection()->getDoctrineSchemaManager();
            $indexes = collect($sm->listTableIndexes('blogs'))->keys()->all();
            if (in_array('blogs_video_width_video_height_index', $indexes, true)) {
                $table->dropIndex(['video_width','video_height']);
            }
            $table->dropColumn([
                'video_path','video_mime','video_filesize','video_width','video_height',
                'video_duration','video_codec','audio_codec','video_bitrate','video_metadata'
            ]);
        });
    }
}
