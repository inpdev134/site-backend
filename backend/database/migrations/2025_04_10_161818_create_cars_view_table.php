<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
	/**
	 * Run the migrations.
	 */
	public function up(): void
	{
		$dropViewQuery    = "DROP VIEW IF EXISTS virtual_view;";
		$createTableQuery = "CREATE TABLE virtual_view LIKE cars;";
		$alterTableQuery  = "ALTER TABLE virtual_view ADD COLUMN rn SMALLINT UNSIGNED DEFAULT 1 AFTER updated_at";
		
		DB::unprepared($dropViewQuery);
		DB::unprepared($createTableQuery);
		DB::unprepared($alterTableQuery);
		DB::statement('CALL fill_virtual_view()');
	}
	
	/**
	 * Reverse the migrations.
	 */
	public function down(): void
	{
		Schema::dropIfExists('cars_view');
	}
};
