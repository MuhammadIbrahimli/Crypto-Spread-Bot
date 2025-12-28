<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void {
        Schema::create('alerts', function (Blueprint $table) {
            $table->id();
            $table->string('symbol', 20);
            $table->string('buy_exchange', 50);
            $table->string('sell_exchange', 50);
            $table->decimal('buy_price', 20, 8);
            $table->decimal('sell_price', 20, 8);
            $table->decimal('profit_percent', 8, 4);
            $table->boolean('notified')->default(false);
            $table->timestamps();

            $table->index(['symbol', 'created_at']);
            $table->index('notified');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void {
        Schema::dropIfExists('alerts');
    }
};
