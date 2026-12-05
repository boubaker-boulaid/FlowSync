<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
    Route::prefix('workspaces/{workspace}')->middleware(['verified', 'workspace.member'])->scopeBindings()->group(function () {
        // Nested models are looked up through the workspace, so another tenant's ID returns 404
    });
});
