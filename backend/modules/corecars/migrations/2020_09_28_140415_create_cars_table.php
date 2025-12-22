<?php

use Advensys\Corecar\Enums\Availability;
use Advensys\Corecar\Models\Car;
use AutoDB\Enums\ColorsEnum;
use AutoDB\Enums\TechDetailsTitle;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class CreateCarsTable extends Migration
{
	/**
	 * Run the migrations.
	 *
	 * @return void
	 */
	public function up(): void
	{
		Schema::create('cars', function (Blueprint $table) {
			$table->string('car_id')->primary();
			$table->enum('type',['moulage', 'real', 'virtual'])->index();
			$table->string('brand')->charset('latin1')->collation('latin1_bin')->index();
			$table->string('brand_name');
			$table->string('model')->charset('latin1')->collation('latin1_bin')->index();;
			$table->string('model_name');
			$table->string('model_version_key')->charset('latin1')->collation('latin1_bin')->index();
			$table->string('generation')->charset('latin1')->collation('latin1_bin')->index();
			$table->string('generation_name');
			$table->string('edition')->charset('latin1')->collation('latin1_bin')->nullable();
			$table->string('modification')->charset('latin1')->collation('latin1_bin');
			$table->string('modification_name')->default('');
			$table->string('equipment_set')->charset('latin1')->collation('latin1_bin');
			$table->string('equipment_set_name');
			$table->string('body')->charset('latin1')->collation('latin1_bin')->index();
			$table->string('body_name');
			$table->string('class');
			$table->year('year_start')->index();
			$table->year('year_end')->index()->nullable();
			$table->jsonb('colors')->nullable();
			$table->jsonb('gallery')->nullable();
			$table->enum('availability', Availability::options())->default(Availability::UNKNOWN->value);
			
			$colorsArray = ColorsEnum::options();
			
			$table->string('vin')->nullable()->unique();
			$table->year('year')->nullable()->index();
			$table->enum('color', $colorsArray)->nullable()->index();
			$table->unsignedTinyInteger('owners')->default(0)->index();
			$table->unsignedInteger('run')->index()->default(0);
			$table->jsonb('images');
			
			$table->unsignedInteger('base_price')->index();
			$table->unsignedInteger('price')->index();
			
			$table->string('source_name');
			$table->string('source_id');
			$table->timestamp('source_update_date')->nullable()->comment('Дата обновления данных в источнике');
			
			$table->unsignedTinyInteger('seats');
			$table->unsignedTinyInteger('doors');
			$table->unsignedSmallInteger('width');
			$table->unsignedSmallInteger('height');
			$table->unsignedSmallInteger('front_track_width')->nullable();
			$table->unsignedSmallInteger('back_track_width')->nullable();
			
			foreach (TechDetailsTitle::cases() as $techDetail)
			{
				$dbType = $techDetail->type()['type'];
				if ($dbType === 'unsignedFloat') {
					$dbType = 'float';
				}
				$table->{$dbType}($techDetail->value, ...$techDetail->type()['params'])
				      ->nullable()
				      ->comment($techDetail->label());
			}
			
			$table->unique(['source_name', 'source_id']);
			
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
		Schema::dropIfExists('cars');
	}
}
