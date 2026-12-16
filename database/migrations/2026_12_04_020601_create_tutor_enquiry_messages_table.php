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
        Schema::create('tutor_enquiry_messages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('enquiry_id');
            $table->string('sender_type', 20);
            $table->string('direction', 20);
            $table->longText('message_body');
            $table->string('provider_message_id', 255)->nullable()->unique();
            $table->string('delivery_status', 30)->default('queued');
            $table->string('validation_status', 30)->default('pending_review');
            $table->foreign('enquiry_id')->references('id')->on('tutor_enquiries')->onDelete('cascade');
            $table->index('sender_type');
            $table->index('direction');
            $table->index('delivery_status');
            $table->index('validation_status');
            $table->timestamps();

        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('tutor_enquiry_messages');
    }
};
