<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('geocode_sessions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('place')->index();
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->text('response')->nullable(); // raw API JSON response
            $table->boolean('api_called')->default(false); // whether we actually called external API
            $table->timestamp('api_called_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'place']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('geocode_sessions');
    }
};
