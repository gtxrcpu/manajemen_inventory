<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_transfer_requests', function (Blueprint $table) {
            $table->foreignId('reviewed_by')->nullable()->after('picked_by')->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable()->after('requested_at');
            $table->text('review_note')->nullable()->after('notes');
        });

        Schema::table('purchase_requests', function (Blueprint $table) {
            $table->foreignId('stock_transfer_request_id')->nullable()->after('requested_by')->constrained('stock_transfer_requests')->nullOnDelete();
            $table->index('stock_transfer_request_id', 'purchase_requests_transfer_request_index');
        });
    }

    public function down(): void
    {
        Schema::table('purchase_requests', function (Blueprint $table) {
            $table->dropIndex('purchase_requests_transfer_request_index');
            $table->dropConstrainedForeignId('stock_transfer_request_id');
        });
        Schema::table('stock_transfer_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reviewed_by');
            $table->dropColumn(['reviewed_at', 'review_note']);
        });
    }
};
