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
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['admin', 'user'])->default('user')->after('password');
            $table->decimal('rating', 2, 1)->default(0)->after('role');
            $table->integer('total_sales')->default(0)->after('rating');
            $table->string('phone_number')->nullable()->after('total_sales');
            $table->string('location')->nullable()->after('phone_number');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'rating', 'total_sales', 'phone_number', 'location']);
        });
    }
};
