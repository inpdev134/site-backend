<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateClientsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up(): void
    {
	    Schema::create('clients', function (Blueprint $table) {
		    $table->id();
		    $table->string('cookie_token')->index()->unique();
		    $table->string('ym_id')->index()->unique()->nullable();
		    $table->string('referer')->nullable();
		    $table->string('entry_point')->nullable();
		    $table->string('ip')->nullable();
		    $table->timestamps();
	    });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
	    Schema::dropIfExists('clients');
    }
}
