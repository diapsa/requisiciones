<?php

use App\Http\Controllers\AuthorizationController;
use App\Http\Controllers\BalanceController;
use App\Http\Controllers\BankAccountController;
use App\Http\Controllers\BusinessUnitController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\DepositProofController;
use App\Http\Controllers\DocumentExportController;
use App\Http\Controllers\EquipmentCalibrationController;
use App\Http\Controllers\EquipmentConfirmationController;
use App\Http\Controllers\EquipmentController;
use App\Http\Controllers\EquipmentDepartureController;
use App\Http\Controllers\EquipmentItemController;
use App\Http\Controllers\EquipmentReplacementController;
use App\Http\Controllers\EquipmentReturnController;
use App\Http\Controllers\EquipmentReviewController;
use App\Http\Controllers\ExpenseRateController;
use App\Http\Controllers\ExpenseReports\ExpenseController;
use App\Http\Controllers\ExpenseReports\ExpenseFileController;
use App\Http\Controllers\ExpenseReports\ExpenseReportController;
use App\Http\Controllers\ExpenseReports\ExpenseReportDecisionController;
use App\Http\Controllers\ExpenseReports\ExpenseReportPdfController;
use App\Http\Controllers\ExpenseReports\ExpenseReportSubmissionController;
use App\Http\Controllers\ExpenseReports\RequisitionExpenseReportController;
use App\Http\Controllers\ExpenseTypeController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\PendingEquipmentController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\RefundRejectionController;
use App\Http\Controllers\Reports\PendingBalancesController;
use App\Http\Controllers\Reports\ProjectSpendingController;
use App\Http\Controllers\RequisitionCancellationController;
use App\Http\Controllers\RequisitionController;
use App\Http\Controllers\RequisitionDecisionController;
use App\Http\Controllers\RequisitionDepositController;
use App\Http\Controllers\RequisitionEquipmentController;
use App\Http\Controllers\RequisitionItemController;
use App\Http\Controllers\RequisitionPdfController;
use App\Http\Controllers\RequisitionRefundController;
use App\Http\Controllers\RequisitionSettlementController;
use App\Http\Controllers\RequisitionSubmissionController;
use App\Http\Controllers\ScheduledServiceController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\UserDeactivationController;
use App\Http\Controllers\UserInvitationController;
use App\Http\Controllers\VehicleController;
use App\Http\Controllers\VehicleInspectionArrivalController;
use App\Http\Controllers\VehicleInspectionAssignmentController;
use App\Http\Controllers\VehicleInspectionController;
use App\Http\Controllers\VehicleInspectionDestinationController;
use App\Http\Controllers\VehicleInspectionHistoryController;
use App\Http\Controllers\VehicleInspectionPhotoController;
use App\Http\Controllers\VehicleInspectionShotController;
use App\Http\Controllers\VehicleItemController;
use App\Http\Controllers\VehicleItemReplacementController;
use App\Http\Controllers\VehicleMaintenanceController;
use App\Http\Controllers\VehicleMaintenanceReceiptController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function (Request $request): RedirectResponse {
    return to_route($request->user() ? 'dashboard' : 'login');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('invitation/{token}', [InvitationController::class, 'show'])->name('invitation.show');
    Route::post('invitation', [InvitationController::class, 'store'])->middleware('throttle:6,1')->name('invitation.store');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::middleware('can:create requisitions')->group(function () {
        Route::resource('requisitions', RequisitionController::class)->except(['create', 'edit']);
        Route::resource('requisitions.items', RequisitionItemController::class)->only(['store', 'update', 'destroy'])->scoped();
        Route::post('requisitions/{requisition}/submission', [RequisitionSubmissionController::class, 'store'])->name('requisitions.submission.store');
        Route::post('requisitions/{requisition}/cancellation', [RequisitionCancellationController::class, 'store'])->name('requisitions.cancellation.store');
        Route::post('requisitions/{requisition}/decision', [RequisitionDecisionController::class, 'store'])->name('requisitions.decision.store');
        Route::post('requisitions/{requisition}/deposits', [RequisitionDepositController::class, 'store'])->name('requisitions.deposits.store');
        Route::get('requisitions/{requisition}/deposits/{payment}/proof', [DepositProofController::class, 'show'])->scopeBindings()->name('requisitions.deposits.proof');
        Route::resource('requisitions.vehicle-inspections', VehicleInspectionController::class)->only(['store', 'update'])->parameters(['vehicle-inspections' => 'vehicleInspection'])->scoped();
        Route::put('requisitions/{requisition}/vehicle-inspections/{vehicleInspection}/assignment', [VehicleInspectionAssignmentController::class, 'update'])->scopeBindings()->name('requisitions.vehicle-inspections.assignment.update');
        Route::put('requisitions/{requisition}/vehicle-inspections/{vehicleInspection}/destination', [VehicleInspectionDestinationController::class, 'update'])->scopeBindings()->name('requisitions.vehicle-inspections.destination.update');
        Route::put('requisitions/{requisition}/vehicle-inspections/{vehicleInspection}/arrival', [VehicleInspectionArrivalController::class, 'update'])->scopeBindings()->name('requisitions.vehicle-inspections.arrival.update');
        Route::get('requisitions/{requisition}/vehicle-inspections/{vehicleInspection}/shots/{shot}', [VehicleInspectionShotController::class, 'show'])->scopeBindings()->name('requisitions.vehicle-inspections.shots.show');
        Route::get('requisitions/{requisition}/vehicle-inspections/{vehicleInspection}/items/{item}/photo', [VehicleInspectionPhotoController::class, 'show'])->scopeBindings()->name('requisitions.vehicle-inspections.items.photo');
        Route::put('requisitions/{requisition}/equipment', [RequisitionEquipmentController::class, 'update'])->name('requisitions.equipment.update');
        Route::post('equipment-loans/{equipmentLoan}/confirmation', [EquipmentConfirmationController::class, 'store'])->name('equipment-loans.confirmation.store');
        Route::post('requisitions/{requisition}/refunds', [RequisitionRefundController::class, 'store'])->name('requisitions.refunds.store');
        Route::post('requisitions/{requisition}/refunds/{payment}/rejection', [RefundRejectionController::class, 'store'])->scopeBindings()->name('requisitions.refunds.rejection.store');
        Route::post('requisitions/{requisition}/settlement', [RequisitionSettlementController::class, 'store'])->name('requisitions.settlement.store');
        Route::post('requisitions/{requisition}/pdf', [RequisitionPdfController::class, 'store'])->middleware('throttle:10,1')->name('requisitions.pdf.store');
        Route::get('authorizations', [AuthorizationController::class, 'index'])->name('authorizations.index');
    });

    Route::middleware('can:create expense reports')->group(function () {
        Route::post('requisitions/{requisition}/expense-reports', [RequisitionExpenseReportController::class, 'store'])->name('requisitions.expense-reports.store');
        Route::resource('expense-reports', ExpenseReportController::class)->only(['index', 'show', 'destroy'])->parameters(['expense-reports' => 'expenseReport']);
        Route::resource('expense-reports.expenses', ExpenseController::class)->only(['store', 'update', 'destroy'])->parameters(['expense-reports' => 'expenseReport'])->scoped();
        Route::get('expense-reports/{expenseReport}/expenses/{expense}/{file}', [ExpenseFileController::class, 'show'])->whereIn('file', ['receipt', 'xml'])->scopeBindings()->name('expense-reports.expenses.file');
        Route::post('expense-reports/{expenseReport}/submission', [ExpenseReportSubmissionController::class, 'store'])->name('expense-reports.submission.store');
        Route::post('expense-reports/{expenseReport}/decision', [ExpenseReportDecisionController::class, 'store'])->name('expense-reports.decision.store');
        Route::post('expense-reports/{expenseReport}/pdf', [ExpenseReportPdfController::class, 'store'])->middleware('throttle:10,1')->name('expense-reports.pdf.store');
    });

    Route::middleware('can:manage catalogs')->group(function () {
        Route::resource('departments', DepartmentController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('business-units', BusinessUnitController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('projects', ProjectController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('vehicles', VehicleController::class)->only(['store', 'update', 'destroy']);
        Route::resource('expense-types', ExpenseTypeController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('expense-rates', ExpenseRateController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('bank-accounts', BankAccountController::class)->only(['index', 'store', 'update', 'destroy']);
    });

    Route::middleware('can:manage vehicle maintenances')->group(function () {
        Route::get('vehicles', [VehicleController::class, 'index'])->name('vehicles.index');
        Route::get('vehicles/{vehicle}/inspections', [VehicleInspectionHistoryController::class, 'index'])->name('vehicles.inspections.index');
        Route::resource('vehicles.items', VehicleItemController::class)->only(['index', 'store', 'update', 'destroy'])->scoped();
        Route::post('vehicles/{vehicle}/items/{item}/replacement', [VehicleItemReplacementController::class, 'store'])->scopeBindings()->name('vehicles.items.replacement.store');
        Route::resource('vehicles.maintenances', VehicleMaintenanceController::class)->only(['index', 'store', 'update', 'destroy'])->scoped();
        Route::get('vehicles/{vehicle}/maintenances/{maintenance}/receipt', [VehicleMaintenanceReceiptController::class, 'show'])->scopeBindings()->name('vehicles.maintenances.receipt');
        Route::resource('vehicles.scheduled-services', ScheduledServiceController::class)->only(['store', 'update', 'destroy'])->scoped();
    });

    Route::middleware('can:manage equipment')->group(function () {
        Route::get('equipment/pending', [PendingEquipmentController::class, 'index'])->name('equipment.pending');
        Route::resource('equipment', EquipmentController::class)->only(['index', 'show', 'store', 'update', 'destroy']);
        Route::get('equipment/{equipment}/calibration', [EquipmentCalibrationController::class, 'show'])->name('equipment.calibration');
        Route::resource('equipment.items', EquipmentItemController::class)->only(['store', 'update', 'destroy'])->scoped();
        Route::post('equipment/{equipment}/items/{item}/replacement', [EquipmentReplacementController::class, 'store'])->scopeBindings()->name('equipment.items.replacement.store');
        Route::post('equipment/{equipment}/reviews', [EquipmentReviewController::class, 'store'])->name('equipment.reviews.store');
        Route::post('equipment-loans/{equipmentLoan}/departure', [EquipmentDepartureController::class, 'store'])->name('equipment-loans.departure.store');
        Route::post('equipment-loans/{equipmentLoan}/return', [EquipmentReturnController::class, 'store'])->name('equipment-loans.return.store');
    });

    Route::middleware('can:manage users')->group(function () {
        Route::resource('users', UserController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::post('users/{user}/invitation', [UserInvitationController::class, 'store'])->name('users.invitation.store');
        Route::post('users/{user}/deactivation', [UserDeactivationController::class, 'store'])->name('users.deactivation.store');
        Route::delete('users/{user}/deactivation', [UserDeactivationController::class, 'destroy'])->name('users.deactivation.destroy');
    });

    Route::get('balances', [BalanceController::class, 'index'])
        ->middleware('can:close settlements')
        ->name('balances.index');

    Route::middleware('can:view reports')->prefix('reports')->name('reports.')->group(function () {
        Route::redirect('/', '/reports/project-spending')->name('index');
        Route::get('project-spending', [ProjectSpendingController::class, 'index'])->name('project-spending.index');
        Route::get('project-spending/export', [ProjectSpendingController::class, 'export'])->name('project-spending.export');
        Route::get('pending-balances', [PendingBalancesController::class, 'index'])->name('pending-balances.index');
        Route::get('pending-balances/export', [PendingBalancesController::class, 'export'])->name('pending-balances.export');
    });

    Route::get('document-exports/{documentExport}', [DocumentExportController::class, 'show'])->name('document-exports.show');
    Route::get('document-exports/{documentExport}/download', [DocumentExportController::class, 'download'])->name('document-exports.download');
});

require __DIR__.'/settings.php';
