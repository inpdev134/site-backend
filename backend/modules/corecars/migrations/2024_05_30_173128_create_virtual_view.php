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
//		$tmpQuery = "
//			SELECT *
//			FROM cars c
//			JOIN (
//			    SELECT model_version_key, MIN(price) AS min_price
//			    FROM cars
//			    WHERE type = 'virtual'
//			    GROUP BY model_version_key
//			) AS subquery
//			ON c.model_version_key = subquery.model_version_key AND c.price = subquery.min_price
//			WHERE c.type = 'virtual';
//		";
		
		
		$dropQuery   = "DROP VIEW IF EXISTS virtual_view;";
		$createQuery = "CREATE VIEW virtual_view AS
						WITH RankedCars AS (
						    SELECT
						        c.*,
						        ROW_NUMBER() OVER (PARTITION BY c.model_version_key ORDER BY c.price ASC) AS rn
						    FROM
						        cars c
						    WHERE
						        c.type = 'virtual'
						)
						SELECT
						    *
						FROM
						    RankedCars
						WHERE
						    rn = 1;
			    ";
		
		DB::statement($dropQuery);
		DB::statement($createQuery);
	}
	
	/**
	 * Reverse the migrations.
	 */
	public function down(): void
	{
		Schema::dropIfExists('virtual_view');
	}
};
