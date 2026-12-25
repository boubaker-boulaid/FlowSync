<?php

use App\Http\Controllers\InvitationController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\WorkspaceController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
    // No {workspace} in this URL, so it sits outside the membership group
    Route::get('workspaces', [WorkspaceController::class, 'index']);
    Route::post('workspaces', [WorkspaceController::class, 'store'])->middleware('verified');

    Route::prefix('workspaces/{workspace}')->middleware(['verified', 'workspace.member'])->scopeBindings()->group(function () {
        // Nested models are looked up through the workspace (scopeBindings), so another tenant's ID returns 404
        Route::get('/', [WorkspaceController::class, 'show']);
        Route::patch('/', [WorkspaceController::class, 'update']);

        Route::get('members', [MemberController::class, 'index']);
        Route::patch('members/{member}', [MemberController::class, 'update']);
        Route::delete('members/{member}', [MemberController::class, 'destroy']);
        Route::post('transfer-ownership', [MemberController::class, 'transferOwnership']);

        Route::get('invitations', [InvitationController::class, 'index']);
        Route::post('invitations', [InvitationController::class, 'store']);
        Route::delete('invitations/{invitation}', [InvitationController::class, 'destroy']);
    });

    Route::post('invitations/{token}/accept', [InvitationController::class, 'accept'])->middleware('verified');
});

Route::get('invitations/{token}', [InvitationController::class, 'preview'])->middleware('throttle:api');
