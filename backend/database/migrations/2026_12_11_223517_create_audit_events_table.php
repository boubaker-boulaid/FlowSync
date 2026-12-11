<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // idx_audit_ws_created (workspace_id, created_at): the Activity tab and recent-activity panel.
    // •
    // idx_audit_subject (subject_type, subject_id): "history of this Workflow".
    // •
    // fk_audit_workspace, fk_audit_actor: RESTRICT.
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('audit_events', function (Blueprint $table) {
            $table->id();
            $table->ulidColumn('workspace_id');
            $table->ulidColumn('actor_user_id');
            $table->string('action', 64);
            $table->string('subject_type', 32);
            $table->string('subject_id', 26)->collation('ascii_bin');
            $table->json('metadata')->nullable();
            $table->dateTime('created_at', 3);
            $table->foreign('workspace_id', 'fk_audit_workspace')->references('id')->on('workspaces')->restrictOnDelete();
            $table->foreign('actor_user_id', 'fk_audit_actor')->references('id')->on('users')->restrictOnDelete();
            $table->index(['workspace_id', 'created_at'], 'idx_audit_ws_created');
            $table->index(['subject_type', 'subject_id'], 'idx_audit_subject');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('audit_events');
    }
};
