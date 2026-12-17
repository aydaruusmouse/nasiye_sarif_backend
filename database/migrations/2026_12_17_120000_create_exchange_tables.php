<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Nasiye Sarif: a deposit the main phone could not exchange itself (its SIM used up today's
        // *277* chances), waiting for a helper phone on the same account to dial it.
        Schema::create('exchange_jobs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('app_account_id')->constrained('app_accounts')->cascadeOnDelete();
            $table->string('main_device_id', 128);
            // Phone-side id: the same hand-off re-sent after a lost response is stored once.
            $table->string('client_id', 64);
            $table->decimal('usd', 16, 2);
            $table->decimal('slsh', 20, 0);
            $table->decimal('rate', 16, 0);
            $table->string('exchanger', 32);
            $table->string('tixraac', 64)->nullable();
            // pending → claimed → done | failed | unconfirmed (retry puts it back to pending)
            $table->string('status', 16)->default('pending');
            $table->unsignedTinyInteger('tries')->default(0);
            $table->string('helper_device_id', 128)->nullable();
            $table->string('message', 255)->nullable();
            $table->dateTime('claimed_at')->nullable();
            $table->dateTime('finished_at')->nullable();
            $table->timestamps();

            $table->unique(['app_account_id', 'client_id']);
            $table->index(['app_account_id', 'status', 'id']);
        });

        // Every *277* attempt a phone made (each one uses one of the SIM's daily chances).
        Schema::create('exchange_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('app_account_id')->constrained('app_accounts')->cascadeOnDelete();
            $table->string('device_id', 128);
            $table->string('client_attempt_id', 64);
            $table->decimal('usd', 16, 2);
            $table->decimal('slsh', 20, 0);
            // success | failed | unconfirmed | insufficient
            $table->string('status', 16);
            // sms = the phone's own deposit, job = handed over by the main phone
            $table->string('source', 8);
            $table->foreignId('exchange_job_id')->nullable()->constrained('exchange_jobs')->nullOnDelete();
            $table->string('message', 255)->nullable();
            $table->dateTime('attempted_at');
            $table->dateTime('received_at');

            $table->unique(['app_account_id', 'device_id', 'client_attempt_id']);
            $table->index(['app_account_id', 'attempted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exchange_attempts');
        Schema::dropIfExists('exchange_jobs');
    }
};
