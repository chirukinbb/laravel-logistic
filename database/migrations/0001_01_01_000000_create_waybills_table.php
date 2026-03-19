<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('waybills', function (Blueprint $table) {
            $table->id();
            $table->string('number')->nullable();
            $table->string('date_1')->nullable();
            $table->string('date_2')->nullable();
            $table->string('city')->nullable();
            $table->string('country')->nullable();
            $table->string('price')->nullable();
            $table->string('currency')->nullable();
            $table->string('delay')->nullable();
            $table->string('path');
            $table->unsignedBigInteger('user_id');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('waybills');
    }
};
