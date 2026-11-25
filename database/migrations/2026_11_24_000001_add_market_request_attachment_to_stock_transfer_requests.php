<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_transfer_requests', function (Blueprint $table) {
            $table->string('market_request_path')->nullable()->after('review_note');
            $table->string('market_request_name')->nullable()->after('market_request_path');
        });
    }

    public function down(): void
    {
        Schema::table('stock_transfer_requests', function (Blueprint $table) {
            $table->dropColumn(['market_request_path', 'market_request_name']);
        });
    }
};
