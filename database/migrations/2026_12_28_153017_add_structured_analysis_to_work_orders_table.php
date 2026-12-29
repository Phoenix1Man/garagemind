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
        Schema::table('work_orders', function (Blueprint $table) {
            $table->json('ai_causes')->nullable()->after('ai_diagnosis'); // probable causes
            $table->json('ai_checks')->nullable()->after('ai_causes'); // checks to confirm
            $table->string('ai_recommendation')->nullable()->after('ai_checks'); // computed by the code
            $table->dateTime('proposed_appointment_at')->nullable()->after('attachment_name');
            $table->string('proposal_reason')->nullable()->after('proposed_appointment_at');
            // "proposed": suggested by the AI, waiting for the mechanic; "confirmed": validated by a human
            $table->string('proposal_status')->nullable()->after('proposal_reason');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('work_orders', function (Blueprint $table) {
            $table->dropColumn(['ai_causes', 'ai_checks', 'ai_recommendation', 'proposed_appointment_at', 'proposal_reason', 'proposal_status']);
        });
    }
};
