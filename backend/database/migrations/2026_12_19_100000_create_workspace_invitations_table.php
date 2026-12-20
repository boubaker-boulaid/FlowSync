<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('workspace_invitations', function (Blueprint $table) {
            $table->ulidColumn('id')->primary();
            $table->ulidColumn('workspace_id');
            $table->string('email', 255); // stored lowercased by the action, not by the database
            $table->string('role', 16);
            // sha256 hex digest of the emailed token; the token itself is never stored
            $table->char('token_hash', 64)->charset('ascii')->collation('ascii_bin');
            $table->ulidColumn('invited_by_user_id');
            $table->dateTime('expires_at', 3);
            $table->dateTime('accepted_at', 3)->nullable();
            $table->ulidColumn('accepted_user_id')->nullable();
            $table->dateTime('revoked_at', 3)->nullable();
            // Holds the email only while the invitation is open. NULLs never collide in a unique
            // index, so closed invitations stop blocking a new invite to the same email.
            $table->string('pending_email', 255)->nullable()
                ->storedAs('IF(accepted_at IS NULL AND revoked_at IS NULL, email, NULL)');
            $table->datetimes(3);
            $table->unique('token_hash', 'uq_invitations_token_hash');
            $table->unique(['workspace_id', 'pending_email'], 'uq_invitations_pending'); // one open invitation per email per Workspace
            $table->foreign('workspace_id')->references('id')->on('workspaces')->restrictOnDelete();
            $table->foreign('invited_by_user_id')->references('id')->on('users')->restrictOnDelete();
            $table->foreign('accepted_user_id')->references('id')->on('users')->restrictOnDelete();
        });

        // 'owner' is deliberately missing: ownership only moves through the transfer action.
        DB::statement("ALTER TABLE workspace_invitations ADD CONSTRAINT ck_invitations_role CHECK (role IN ('admin','builder','operator','viewer'))");
        // An invitation ends one way: accepted or revoked, never both.
        DB::statement('ALTER TABLE workspace_invitations ADD CONSTRAINT ck_invitations_not_both CHECK (NOT (accepted_at IS NOT NULL AND revoked_at IS NOT NULL))');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('workspace_invitations');
    }
};
