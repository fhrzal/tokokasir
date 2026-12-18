<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cashier_logouts', function (Blueprint $table) {
            $table->string('action', 10)->default('logout');
        });

        Schema::rename('cashier_logouts', 'cashier_session_events');
    }

    public function down(): void
    {
        DB::table('cashier_session_events')->where('action', 'login')->delete();

        Schema::rename('cashier_session_events', 'cashier_logouts');

        Schema::table('cashier_logouts', function (Blueprint $table) {
            $table->dropColumn('action');
        });
    }
};
