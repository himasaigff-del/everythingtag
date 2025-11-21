<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateApiResponsesTable extends Migration
{
    public function up()
    {
        Schema::create('api_responses', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();          // lookup key
            $table->string('source')->nullable();     // optional: which API/service
            $table->json('payload');                  // raw JSON
            $table->timestamp('expires_at')->nullable(); // optional TTL
            $table->timestamps();

            $table->index('key');
        });
    }

    public function down()
    {
        Schema::dropIfExists('api_responses');
    }
};
