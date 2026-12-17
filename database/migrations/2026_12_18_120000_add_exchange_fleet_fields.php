<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // What each phone reports about its *277* work (portal fleet table, alerts, fair job sharing).
        Schema::table('device_statuses', function (Blueprint $table) {
            $table->string('exchange_role', 8)->nullable();
            $table->unsignedSmallInteger('chances_limit')->nullable();
            $table->unsignedSmallInteger('chances_left')->nullable();
            $table->unsignedTinyInteger('sim_count')->nullable();
            // Shilling cash the helper can pay out (*200#), all SIMs together; null = not checked.
            $table->decimal('slsh_balance', 20, 0)->nullable();
            $table->timestamp('slsh_balance_at')->nullable();
        });

        // Words in the carrier's reply that mean "this SIM reached today's *277* limit".
        Schema::table('ussd_flows', function (Blueprint $table) {
            $table->text('limit_words')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('device_statuses', function (Blueprint $table) {
            $table->dropColumn(['exchange_role', 'chances_limit', 'chances_left', 'sim_count', 'slsh_balance', 'slsh_balance_at']);
        });
        Schema::table('ussd_flows', function (Blueprint $table) {
            $table->dropColumn('limit_words');
        });
    }
};
