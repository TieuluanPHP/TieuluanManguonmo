<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (! DB::table('contact_messages')->exists()) {
            return;
        }

        DB::table('contact_messages')
            ->whereIn('status', ['read', 'processing'])
            ->whereNotNull('admin_reply')
            ->where('admin_reply', '!=', '')
            ->update(['status' => 'responded']);

        DB::table('contact_messages')
            ->whereIn('status', ['read', 'processing'])
            ->update(['status' => 'unread']);
    }

    public function down(): void
    {
        // Normalization of obsolete intermediate support states does not require rollback.
    }
};
