<?php

use Advensys\Orders\DTO\FormDataDto;
use Advensys\Orders\Enums\FormType;
use Advensys\Orders\Enums\OrderType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreateFormDataTable extends Migration
{
	/**
	 * Run the migrations.
	 *
	 * @return void
	 */
	public function up(): void
	{
		/** @var OrderType $orderTypeEnum */
		$orderTypeEnum      = config('orders.order_type_enum', OrderType::class);
		/** @var FormType $formTypeEnum */
		$formTypeEnum       = config('orders.form_type_enum', FormType::class);
		/** @var class-string<FormDataDto> $formDataDto */
		$formDataDtoClass   = config('orders.form_data_dto', FormDataDto::class);
		/** @var FormDataDto $formDataDto */
		$formDataDto        = new $formDataDtoClass();
		
		Schema::create('form_data', function (Blueprint $table) use ($orderTypeEnum, $formTypeEnum, $formDataDto) {
			$table->id();
			$table->unsignedBigInteger('client_id');
			$table->string('name');
			$table->string('phone');
			$table->jsonb('data');
			
			$table->enum('order_type', $orderTypeEnum::options())->nullable();
			$table->enum('form_type', $formTypeEnum::options())->nullable();
			
			foreach($formDataDto->getFields() as $field) {				
				$type = $formDataDto->getPropertyTypeForDb($field);
				
				if ($type === 'boolean') {
					$table->$type('virtual_' . $field)
					      ->virtualAs("IF (data->>\"$.$field\" = 'true', TRUE, FALSE)")
					      ->nullable();
					
					continue;
				}
				
				$table->$type('virtual_' . $field)
					  ->virtualAs("data->>\"$.$field\"")
				      ->nullable();
			}
			$table->enum('status', ['received', 'exported'])->default('received');
			
			$table->timestamps();
			$table->softDeletes();
			
			$table->foreign('client_id')
			      ->references('id')
			      ->on('clients')
			      ->cascadeOnUpdate()
			      ->cascadeOnDelete();
		});
	}
	
	/**
	 * Reverse the migrations.
	 *
	 * @return void
	 */
	public function down(): void
	{
		Schema::dropIfExists('form_data');
	}
}
