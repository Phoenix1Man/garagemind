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
            $table->enum('analysis_status', ['queued', 'processing', 'done', 'failed'])->nullable()->after('report');
            $table->unsignedTinyInteger('ai_confidence')->nullable()->after('analysis_status');
            $table->text('ai_diagnosis')->nullable()->after('ai_confidence');
            $table->timestamp('analyzed_at')->nullable()->after('ai_diagnosis');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('work_orders', function (Blueprint $table) {
            $table->dropColumn(['analysis_status', 'ai_confidence', 'ai_diagnosis', 'analyzed_at']);
        });
    }
};
