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
        Schema::create('reviews_images_comparison', function (Blueprint $table) {
            $table->id();
			$table->unsignedBigInteger('owner_id');
			$table->unsignedBigInteger('version_id');
			$table->string('car_id')->index()->nullable();
			$table->string('car_name')->nullable();
			$table->string('hash_content');
			$table->string('md5_image_path')->index();
			$table->string('md5_image_preview_path')->index();
			$table->string('local_image_path')->index();
			$table->string('local_image_preview_path')->index();
            $table->timestamps();
			
			$table->foreign('car_id')
				  ->references('car_id')
				  ->on('cars')
				  ->cascadeOnUpdate()
				  ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reviews_images_comparison');
    }
};
