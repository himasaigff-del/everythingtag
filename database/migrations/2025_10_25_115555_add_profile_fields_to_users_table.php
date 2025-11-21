<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // nullable because existing users may not have these values yet
            $table->string('phone_no', 30)->nullable()->after('email');
            $table->enum('gender', ['male', 'female', 'other'])->nullable()->after('phone_no');
            $table->date('date_of_birth')->nullable()->after('gender');
            $table->string('city', 120)->nullable()->after('date_of_birth');
            $table->string('country', 120)->nullable()->after('city');
            // store the relative path (e.g. "profile_pictures/12345.jpg")
            $table->string('profile_picture')->nullable()->after('country');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'phone_no',
                'gender',
                'date_of_birth',
                'city',
                'country',
                'profile_picture',
            ]);
        });
    }
};
