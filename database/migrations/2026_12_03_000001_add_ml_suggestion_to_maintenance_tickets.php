<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * ML category suggestion (ML subject project). Stores what the model
     * guessed when the ticket was filed, next to the category the tenant
     * actually kept, so we can measure how often the guess was accepted.
     * Null for tenant reports and for tickets filed before this feature.
     */
    public function up(): void
    {
        Schema::table('maintenance_tickets', function (Blueprint $table) {
            $table->string('suggested_category', 50)->nullable()->after('category');
            $table->decimal('suggestion_confidence', 4, 3)->nullable()->after('suggested_category');
        });
    }

    public function down(): void
    {
        Schema::table('maintenance_tickets', function (Blueprint $table) {
            $table->dropColumn(['suggested_category', 'suggestion_confidence']);
        });
    }
};
