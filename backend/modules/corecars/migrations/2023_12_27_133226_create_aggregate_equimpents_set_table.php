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
        Schema::create('aggregate_equipments_set', function (Blueprint $table) {
            $table->string('model_version_key')->index();
            $table->string('equipment_set_key');
            $table->json('equipment_items');
			
			$table->primary(['model_version_key', 'equipment_set_key']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('aggregate_equimpents_set');
    }
};
