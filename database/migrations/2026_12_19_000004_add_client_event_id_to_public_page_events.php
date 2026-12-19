<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('public_page_events')) {
            return;
        }

        Schema::table('public_page_events', function (Blueprint $table): void {
            if (! Schema::hasColumn('public_page_events', 'client_event_id')) {
                $table->string('client_event_id', 191)
                    ->nullable()
                    ->index('public_page_events_client_event_id_idx')
                    ->after('id');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('public_page_events')) {
            return;
        }

        Schema::table('public_page_events', function (Blueprint $table): void {
            if (Schema::hasColumn('public_page_events', 'client_event_id')) {
                $table->dropIndex('public_page_events_client_event_id_idx');
                $table->dropColumn('client_event_id');
            }
        });
    }
};
