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
        Schema::create('discounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organizer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('event_id')->nullable()->constrained('events')->cascadeOnDelete();
            $table->string('code', 50)->unique();
            $table->unsignedTinyInteger('discount_percent'); // 1 - 100
            $table->string('discount_type', 20); // first_time, min_tickets, sponsor
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['code', 'is_active']);
        });

        Schema::create('discount_usages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('discount_id')->constrained('discounts')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->decimal('discount_amount', 12, 2);
            $table->timestamps();

            $table->unique(['discount_id', 'user_id']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('original_amount', 12, 2)->nullable()->after('event_id');
            $table->decimal('discount_amount', 12, 2)->default(0)->after('original_amount');
            $table->foreignId('discount_id')->nullable()->after('discount_amount')->constrained('discounts')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['discount_id']);
            $table->dropColumn(['original_amount', 'discount_amount', 'discount_id']);
        });

        Schema::dropIfExists('discount_usages');
        Schema::dropIfExists('discounts');
    }
};
