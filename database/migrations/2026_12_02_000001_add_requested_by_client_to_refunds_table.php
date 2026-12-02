<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Client yang mengajukan refund; mitra tetap yang memutuskan.
     */
    public function up(): void
    {
        Schema::table('refunds', function (Blueprint $table): void {
            $table->foreignUuid('requested_by_client')
                ->nullable()
                ->after('initiated_by_mitra')
                ->constrained('users')
                ->nullOnDelete();

            $table->index('requested_by_client');
        });
    }

    public function down(): void
    {
        Schema::table('refunds', function (Blueprint $table): void {
            $table->dropIndex(['requested_by_client']);
            $table->dropConstrainedForeignId('requested_by_client');
        });
    }
};
