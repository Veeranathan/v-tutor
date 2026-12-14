<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('tutor_enquiries', function (Blueprint $table) {
            $table->id();
            $table->string('reference_id', 30)->unique();
            $table->string('routing_token_hash', 64)->unique();
            $table->unsignedBigInteger('tutor_id');
            $table->unsignedBigInteger('parent_user_id')->nullable();
            $table->string('sender_name');
            $table->string('sender_email');
            $table->string('subject');
            $table->timestamp('email_verified_at')->nullable();
            $table->string('status', 30)->default('pending_verification');
            $table->timestamp('last_message_at')->nullable();
            $table->timestamps();
            $table->index('tutor_id');
            $table->index('parent_user_id');
            $table->index('sender_email');
            $table->index('status');
            $table->index('last_message_at');
            $table->string('verification_token_hash', 64)->nullable();
            $table->timestamp('verification_expires_at')->nullable();
            $table->unique('verification_token_hash');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('tutor_enquiries');
    }
};
