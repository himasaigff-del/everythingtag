<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateUserDetailsTable extends Migration
{
    public function up()
    {
        Schema::create('user_details', function (Blueprint $table) {
            $table->bigIncrements('id');

            // link to user (one-to-one)
            $table->unsignedBigInteger('user_id')->unique()->index();

            // Basic profile/additional fields
            $table->string('occupation')->nullable(); // dropdown stored as string
            $table->text('bio')->nullable(); // "Free entry (write more about yourself here)"

            // Height / Weight (store both units for convenience)
            $table->unsignedSmallInteger('height_cm')->nullable();
            $table->decimal('height_in', 5, 2)->nullable(); // inches with 2 decimals

            $table->decimal('weight_kg', 6, 2)->nullable();
            $table->decimal('weight_lbs', 6, 2)->nullable();

            // Participation Criteria
            $table->boolean('has_medical_condition')->nullable(); // Q10 yes/no
            $table->text('medical_condition_note')->nullable(); // optional text if you want to capture details

            // Fitness Activity
            $table->unsignedTinyInteger('fitness_level')->nullable(); // 1 - 10 dropdown

            $table->boolean('weight_change_5kg')->nullable(); // Q12 yes/no

            // Q13 - sport frequency enumeration
            $table->enum('sport_frequency', ['never','1-2','3-4','5+'])->nullable();

            // Q14 - motivations (multi-select) stored as JSON array
            $table->json('motivations')->nullable();

            // Nutrition & Substances
            $table->enum('eating_habits', ['very_healthy','moderately_healthy','unhealthy'])->nullable();
            $table->enum('alcohol_frequency', ['never','weekly','daily_one_two','many_days'])->nullable();
            $table->enum('smoking_frequency', ['never','occasionally','daily'])->nullable();
            $table->enum('caffeine_frequency', ['never','occasionally','daily'])->nullable();
            $table->boolean('protein_supplements')->nullable(); // yes/no

            // Sleep & Energy
            $table->boolean('enough_sleep')->nullable();
            $table->boolean('often_tired')->nullable();

            // Legal / privacy
            $table->boolean('profile_private')->default(false);
            $table->boolean('consent_anonymized_data')->default(false);

            // optional: record IP / agent of last update
            $table->string('last_ip', 45)->nullable();
            $table->text('last_user_agent')->nullable();

            $table->timestamps();

            // Foreign key (optional - keep nullable cascade options if you prefer)
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('user_details');
    }
}
