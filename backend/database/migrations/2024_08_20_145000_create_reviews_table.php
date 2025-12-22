<?php
declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateReviewsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
	    DB::statement("DROP TABLE IF EXISTS reviews;");
		
        Schema::create('reviews', function (Blueprint $table) {
			$table->unsignedBigInteger('source_id')->primary();
	        $table->string('car_id')->charset('latin1')->collation('latin1_bin')->nullable();
			$table->unsignedBigInteger('version_id');
	        $table->string('car_name');
            $table->string('client_name');
            $table->string('image');
            $table->string('image_preview');
            $table->date('published_at');
	        $table->longText('content');
	        $table->string('video')->nullable();
	        $table->timestamps();

			$table->foreign('car_id')
				  ->on('cars')
				  ->references('car_id')
				  ->nullOnDelete()
				  ->cascadeOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('reviews');
    }
}
