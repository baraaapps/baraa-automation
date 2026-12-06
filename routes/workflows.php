<?php

use App\Http\Controllers\TemplateController;
use App\Http\Controllers\WorkflowController;
use Illuminate\Support\Facades\Route;

// Feature routes: Workflows CRUD + visual builder + templates.
// OWNER: Workflows worker (Worker 2).

Route::middleware('auth')->group(function () {
    // Read-only routes: every authenticated role (viewer included).
    // NOTE: /workflows/create must be registered BEFORE /workflows/{workflow},
    // otherwise "create" is captured as a workflow id and the page 404s.
    Route::get('/workflows/create', [WorkflowController::class, 'create'])->middleware('role:admin,editor')->name('workflows.create');
    Route::get('/workflows', [WorkflowController::class, 'index'])->name('workflows.index');
    Route::get('/workflows/{workflow}', [WorkflowController::class, 'show'])->name('workflows.show');
    Route::get('/workflows/{workflow}/export', [WorkflowController::class, 'export'])->name('workflows.export');
    Route::get('/templates', [TemplateController::class, 'index'])->name('templates.index');
    Route::get('/templates/{template}', [TemplateController::class, 'show'])->name('templates.show');

    // Write routes: admin + editor only (viewer is read-only).
    // Delete is additionally gated in-controller (admin OR owner).
    Route::middleware('role:admin,editor')->group(function () {
        Route::post('/workflows', [WorkflowController::class, 'store'])->name('workflows.store');
        Route::post('/workflows/import', [WorkflowController::class, 'import'])->name('workflows.import');
        Route::get('/workflows/{workflow}/edit', [WorkflowController::class, 'edit'])->name('workflows.edit');
        Route::put('/workflows/{workflow}', [WorkflowController::class, 'update'])->name('workflows.update');
        Route::delete('/workflows/{workflow}', [WorkflowController::class, 'destroy'])->name('workflows.destroy');
        Route::post('/workflows/{workflow}/duplicate', [WorkflowController::class, 'duplicate'])->name('workflows.duplicate');
        Route::post('/workflows/{workflow}/toggle', [WorkflowController::class, 'toggle'])->name('workflows.toggle');
        Route::get('/workflows/{workflow}/builder', [WorkflowController::class, 'builder'])->name('workflows.builder');
        Route::put('/workflows/{workflow}/definition', [WorkflowController::class, 'updateDefinition'])->name('workflows.definition.update');
        Route::post('/templates/{template}/use', [TemplateController::class, 'use'])->name('templates.use');
    });
});
