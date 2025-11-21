<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateActivityLogsTable extends Migration
{
    public function up()
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            //$table->bigIncrements('id');
            $table->unsignedBigInteger('user_id')->nullable()->index();
            //$table->string('action', 100); // e.g. created, updated, deleted, viewed
            $table->string('model_type')->nullable()->index(); // App\Models\Blog
            $table->unsignedBigInteger('model_id')->nullable()->index(); // id of the model
            //$table->json('changes')->nullable(); // optional field level changes or payload
            //$table->string('ip_address', 45)->nullable();
            //$table->text('user_agent')->nullable();
            //$table->string('meta')->nullable(); // optional short meta string if needed
            //$table->timestamps();

            // FK is optional — keep nullable so logs remain if user deleted.
            $table->foreign('user_id')
                  ->references('id')
                  ->on('users')
                  ->nullOnDelete()
                  ->cascadeOnUpdate();
        });
    }

    public function down()
    {
        Schema::dropIfExists('activity_logs');
    }
};
