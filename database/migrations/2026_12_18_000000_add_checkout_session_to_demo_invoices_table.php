<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('demo_invoices', function (Blueprint $table): void {
            $table->string('checkout_session_id')->nullable()->after('public_token')->index();
            $table->timestamp('checkout_session_created_at')->nullable()->after('checkout_session_id');
        });
    }

    public function down(): void
    {
        Schema::table('demo_invoices', function (Blueprint $table): void {
            $table->dropIndex(['checkout_session_id']);
            $table->dropColumn(['checkout_session_id', 'checkout_session_created_at']);
        });
    }
};
