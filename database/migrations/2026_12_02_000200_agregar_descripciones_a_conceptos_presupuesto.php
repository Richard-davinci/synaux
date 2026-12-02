<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('budget_items', function (Blueprint $table) {
            $table->text('catalog_description')->nullable();
            $table->text('additional_description')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('budget_items', function (Blueprint $table) {
            $table->dropColumn(['catalog_description', 'additional_description']);
        });
    }
};
