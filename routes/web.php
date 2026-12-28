<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LeaveDashboardController;
use App\Http\Controllers\MyLeavesController;
use App\Http\Controllers\MyUsageRecordsController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\AppraisalController;
use Modules\Employee\Http\Controllers\EmployeeController;
use Modules\Attendance\Http\Controllers\AttendanceController;
use Modules\Payroll\Http\Controllers\PayrollController;
use Modules\Recruitment\Http\Controllers\RecruitmentController;
use Modules\Payroll\Http\Controllers\LoanController;
use Modules\Payroll\Http\Controllers\OvertimeController;
use Modules\Payroll\Http\Controllers\SalaryAdvanceController;

Route::middleware(['auth'])->group(function () {
// Notification System API
Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
Route::post('/notifications/clear-all', [NotificationController::class, 'clearAll'])->name('notifications.clear-all');
Route::delete('/notifications/{id}', [NotificationController::class, 'destroy'])->name('notifications.destroy');

// Crew Executive Dashboard (Global Search & Snooze)
Route::get('/', [\App\Http\Controllers\CrewDashboardController::class, 'index'])->name('home');
Route::get('/dashboard', [\App\Http\Controllers\CrewDashboardController::class, 'index'])->name('dashboard');
Route::get('/dashboard/search', [\App\Http\Controllers\CrewDashboardController::class, 'search'])->name('dashboard.search');
Route::post('/dashboard/snooze', [\App\Http\Controllers\CrewDashboardController::class, 'snooze'])->name('dashboard.snooze');

// Leave Management Dashboard (preserved at /leave-management)
Route::get('/leave-management', [LeaveDashboardController::class, 'index'])->name('leave.dashboard');
Route::post('/leave/store', [LeaveDashboardController::class, 'storeLeaveRequest'])->name('leave.store');
Route::post('/leave/company-holiday', [LeaveDashboardController::class, 'storeCompanyLeave'])->name('leave.company_holiday');
Route::post('/lieu-claims/store', [LeaveDashboardController::class, 'storeLieuClaim'])->name('lieu-claims.store');

// My Leaves Module
Route::get('/my-leaves', [MyLeavesController::class, 'index'])->name('my-leaves.index');
Route::post('/my-leaves/{id}/cancel', [MyLeavesController::class, 'cancel'])->name('my-leaves.cancel');

// My Usage Records
Route::get('/my-usage-records', [MyUsageRecordsController::class, 'index'])->name('my-usage-records.index');

// Employees Directory
Route::resource('employees', EmployeeController::class)->names('employee');

// Departments Submodule
Route::get('/departments', [\App\Http\Controllers\DepartmentController::class, 'index'])->name('departments.index');
Route::post('/departments', [\App\Http\Controllers\DepartmentController::class, 'store'])->name('departments.store');
Route::put('/departments/{id}', [\App\Http\Controllers\DepartmentController::class, 'update'])->name('departments.update');
Route::post('/departments/{id}/assign-member', [\App\Http\Controllers\DepartmentController::class, 'assignMember'])->name('departments.assign-member');
Route::delete('/departments/{id}/remove-member/{employeeId}', [\App\Http\Controllers\DepartmentController::class, 'removeMember'])->name('departments.remove-member');
Route::post('/departments/{id}/teams', [\App\Http\Controllers\DepartmentController::class, 'storeTeam'])->name('departments.teams.store');
Route::delete('/departments/{id}/teams/{teamId}', [\App\Http\Controllers\DepartmentController::class, 'destroyTeam'])->name('departments.teams.destroy');
Route::post('/departments/{id}/teams/{teamId}/members', [\App\Http\Controllers\DepartmentController::class, 'addTeamMember'])->name('departments.teams.members.store');
Route::delete('/departments/{id}/teams/{teamId}/members/{employeeId}', [\App\Http\Controllers\DepartmentController::class, 'removeTeamMember'])->name('departments.teams.members.destroy');
Route::delete('/departments/{id}', [\App\Http\Controllers\DepartmentController::class, 'destroy'])->name('departments.destroy');
Route::get('/designations', [App\Http\Controllers\DesignationController::class, 'index'])->name('designations.index');
Route::post('/designations', [App\Http\Controllers\DesignationController::class, 'store'])->name('designations.store');
Route::put('/designations/{id}', [App\Http\Controllers\DesignationController::class, 'update'])->name('designations.update');
Route::delete('/designations/{id}', [App\Http\Controllers\DesignationController::class, 'destroy'])->name('designations.destroy');

// Attendance Tracking & Multi-View Engine
Route::get('/attendances', [AttendanceController::class, 'index'])->name('attendance.index');
Route::get('/attendances/sync-hub', fn () => redirect()->route('attendance.index'));
Route::post('/attendances/sync-hub', [AttendanceController::class, 'syncFromHub'])->name('attendance.sync_hub');
Route::get('/attendances/employee/{employee}', [AttendanceController::class, 'showEmployee'])->name('attendance.employee_show');
Route::post('/attendance/clock', [AttendanceController::class, 'clockToggle'])->name('attendance.clock_toggle');
Route::post('/attendance/manual', [AttendanceController::class, 'storeManual'])->name('attendance.manual_store');
Route::put('/attendance/{id}', [AttendanceController::class, 'update'])->name('attendance.update');
Route::delete('/attendance/{id}', [AttendanceController::class, 'destroy'])->name('attendance.destroy');
Route::post('/attendance/adjustments', [AttendanceController::class, 'storeAdjustment'])->name('attendance.adjustments.store');
Route::post('/attendance/adjustments/{id}/review', [AttendanceController::class, 'reviewAdjustment'])->name('attendance.adjustments.review');
Route::get('/attendance/export-monthly', [AttendanceController::class, 'exportMonthly'])->name('attendance.export_monthly');
Route::get('/attendance/sample-csv', [AttendanceController::class, 'downloadSampleCsv'])->name('attendance.sample_csv');
Route::post('/attendance/import', [AttendanceController::class, 'bulkImport'])->name('attendance.import');
Route::post('/attendance/sync-leaves', [AttendanceController::class, 'syncLeaves'])->name('attendance.sync_leaves');

// Payroll & Payslips
Route::get('/payrolls', [PayrollController::class, 'index'])->name('payroll.index');
Route::post('/payrolls/process', [PayrollController::class, 'process'])->name('payroll.process');
Route::post('/payrolls/advances', [PayrollController::class, 'storeAdvance'])->name('payroll.advances.store');
Route::get('/payrolls/export/{id}', [PayrollController::class, 'exportReport'])->name('payroll.export_report');
Route::get('/payrolls/export-master-register/{id}', [PayrollController::class, 'exportMasterRegister'])->name('payroll.export_master_register');
Route::get('/payrolls/export-epf-cform/{id}', [PayrollController::class, 'exportEpfCForm'])->name('payroll.export_epf_cform');
Route::get('/payrolls/export-journal/{id}', [PayrollController::class, 'exportJournalEntry'])->name('payroll.export_journal');
Route::get('/payrolls/export-bank-advice/{id}', [PayrollController::class, 'exportBankAdvice'])->name('payroll.export_bank_advice');
Route::get('/payrolls/export-cash-denomination/{id}', [PayrollController::class, 'exportCashDenomination'])->name('payroll.export_cash_denomination');
Route::get('/payrolls/payslip-details/{id}', [PayrollController::class, 'getPayslipDetails'])->name('payroll.payslip_details');
Route::get('/my-payslips', [PayrollController::class, 'myPayslips'])->name('payroll.my_payslips');

// Loan Management Sub-Module
Route::get('/payrolls/loans', [LoanController::class, 'index'])->name('payroll.loans.index');
Route::post('/payrolls/loans/apply', [LoanController::class, 'apply'])->name('payroll.loans.apply');
Route::post('/payrolls/loans/{id}/approve', [LoanController::class, 'approve'])->name('payroll.loans.approve');
Route::post('/payrolls/loans/{id}/reject', [LoanController::class, 'reject'])->name('payroll.loans.reject');
Route::post('/payrolls/loans/types', [LoanController::class, 'storeType'])->name('payroll.loans.types.store');
Route::post('/payrolls/loans/{id}/payment', [LoanController::class, 'recordPayment'])->name('payroll.loans.payment');
Route::get('/payrolls/loans/export-report', [LoanController::class, 'exportReport'])->name('payroll.loans.export');

// Overtime Management Sub-Module
Route::get('/payrolls/overtime', [OvertimeController::class, 'index'])->name('payroll.overtime.index');
Route::post('/payrolls/overtime', [OvertimeController::class, 'store'])->name('payroll.overtime.store');
Route::post('/payrolls/overtime/{id}/approve', [OvertimeController::class, 'approve'])->name('payroll.overtime.approve');
Route::post('/payrolls/overtime/{id}/reject', [OvertimeController::class, 'reject'])->name('payroll.overtime.reject');
Route::post('/payrolls/overtime/{id}/cancel', [OvertimeController::class, 'cancel'])->name('payroll.overtime.cancel');
Route::get('/payrolls/overtime/export', [OvertimeController::class, 'export'])->name('payroll.overtime.export');

// Salary Advances Sub-Module
Route::get('/payrolls/advances', [SalaryAdvanceController::class, 'index'])->name('payroll.advances.index');
Route::post('/payrolls/advances/apply', [SalaryAdvanceController::class, 'apply'])->name('payroll.advances.apply');
Route::post('/payrolls/advances/{id}/approve', [SalaryAdvanceController::class, 'approve'])->name('payroll.advances.approve');
Route::post('/payrolls/advances/{id}/reject', [SalaryAdvanceController::class, 'reject'])->name('payroll.advances.reject');
Route::post('/payrolls/advances/{id}/cancel', [SalaryAdvanceController::class, 'cancel'])->name('payroll.advances.cancel');
Route::get('/payrolls/advances/export', [SalaryAdvanceController::class, 'export'])->name('payroll.advances.export');

// Recruitment ATS (DB-backed pipeline)
Route::get('/recruitments', [\App\Http\Controllers\RecruitmentHubController::class, 'index'])->name('recruitment.index');
Route::post('/recruitments/vacancies', [\App\Http\Controllers\RecruitmentHubController::class, 'storeVacancy'])->name('recruitment.vacancies.store');
Route::post('/recruitments/candidates', [\App\Http\Controllers\RecruitmentHubController::class, 'storeCandidate'])->name('recruitment.candidates.store');
Route::post('/recruitments/candidates/{id}/stage', [\App\Http\Controllers\RecruitmentHubController::class, 'updateCandidateStage'])->name('recruitment.candidates.stage');
Route::post('/recruitments/interviews', [\App\Http\Controllers\RecruitmentHubController::class, 'scheduleInterview'])->name('recruitment.interviews.store');

// Clients, Placements, Cost Centres & Entities
Route::get('/clients', [\App\Http\Controllers\ClientPlacementController::class, 'index'])->name('clients.index');
Route::post('/clients', [\App\Http\Controllers\ClientPlacementController::class, 'storeClient'])->name('clients.store');
Route::post('/clients/placements', [\App\Http\Controllers\ClientPlacementController::class, 'storePlacement'])->name('clients.placements.store');
Route::post('/clients/cost-centres', [\App\Http\Controllers\ClientPlacementController::class, 'storeCostCentre'])->name('clients.cost-centres.store');
Route::post('/clients/entities', [\App\Http\Controllers\ClientPlacementController::class, 'storeEntity'])->name('clients.entities.store');

// Shifts, Timesheets & Leave Register Export
Route::get('/attendance-ops', [\App\Http\Controllers\CrewAttendanceOpsController::class, 'index'])->name('attendance.ops');
Route::post('/attendance-ops/shifts', [\App\Http\Controllers\CrewAttendanceOpsController::class, 'storeShiftPattern'])->name('attendance.ops.shifts.store');
Route::post('/attendance-ops/auto-close', [\App\Http\Controllers\CrewAttendanceOpsController::class, 'autoCloseMissedClockOuts'])->name('attendance.ops.auto-close');
Route::post('/attendance-ops/timesheets', [\App\Http\Controllers\CrewAttendanceOpsController::class, 'storeTimesheet'])->name('attendance.ops.timesheets.store');
Route::post('/attendance-ops/timesheets/{id}/lock', [\App\Http\Controllers\CrewAttendanceOpsController::class, 'lockTimesheet'])->name('attendance.ops.timesheets.lock');
Route::get('/attendance-ops/leave-register/export', [\App\Http\Controllers\CrewAttendanceOpsController::class, 'exportLeaveRegister'])->name('attendance.ops.leave-export');

// Payroll Operations (Approval Lock, SLIPS/ABA, Statutory Returns, Gratuity, Off-Cycle)
Route::get('/payroll-ops', [\App\Http\Controllers\CrewPayrollOpsController::class, 'index'])->name('payroll.ops');
Route::post('/payroll-ops/{id}/approve', [\App\Http\Controllers\CrewPayrollOpsController::class, 'approveRun'])->name('payroll.ops.approve');
Route::get('/payroll-ops/{id}/slips', [\App\Http\Controllers\CrewPayrollOpsController::class, 'exportSlipsCsv'])->name('payroll.ops.slips');
Route::get('/payroll-ops/{id}/aba', [\App\Http\Controllers\CrewPayrollOpsController::class, 'exportAbaFile'])->name('payroll.ops.aba');
Route::post('/payroll-ops/statutory', [\App\Http\Controllers\CrewPayrollOpsController::class, 'storeStatutoryReturn'])->name('payroll.ops.statutory.store');
Route::post('/payroll-ops/off-cycle', [\App\Http\Controllers\CrewPayrollOpsController::class, 'storeOffCycleRun'])->name('payroll.ops.off-cycle');

// Learning & Development (L&D)
Route::get('/ld', [\App\Http\Controllers\LearningDevelopmentController::class, 'index'])->name('ld.index');
Route::post('/ld/courses', [\App\Http\Controllers\LearningDevelopmentController::class, 'storeCourse'])->name('ld.courses.store');
Route::post('/ld/assign', [\App\Http\Controllers\LearningDevelopmentController::class, 'assignCourse'])->name('ld.assign');
Route::post('/ld/assignments/{id}/complete', [\App\Http\Controllers\LearningDevelopmentController::class, 'completeAssignment'])->name('ld.assignments.complete');
Route::post('/ld/requests', [\App\Http\Controllers\LearningDevelopmentController::class, 'storeRequest'])->name('ld.requests.store');
Route::post('/ld/requests/{id}/decide', [\App\Http\Controllers\LearningDevelopmentController::class, 'decideRequest'])->name('ld.requests.decide');
Route::post('/ld/certifications', [\App\Http\Controllers\LearningDevelopmentController::class, 'storeCertification'])->name('ld.certifications.store');
Route::get('/ld/export', [\App\Http\Controllers\LearningDevelopmentController::class, 'exportCsv'])->name('ld.export');

// Asset Management & Software Licences
Route::get('/assets', [\App\Http\Controllers\AssetManagementController::class, 'index'])->name('assets.index');
Route::post('/assets', [\App\Http\Controllers\AssetManagementController::class, 'store'])->name('assets.store');
Route::post('/assets/{id}/status', [\App\Http\Controllers\AssetManagementController::class, 'updateStatus'])->name('assets.status');
Route::post('/assets/licences', [\App\Http\Controllers\AssetManagementController::class, 'storeLicence'])->name('assets.licences.store');
Route::get('/assets/export', [\App\Http\Controllers\AssetManagementController::class, 'exportCsv'])->name('assets.export');

// Employee Portal, Onboarding, Client Manager View, Security & Audit Log
Route::get('/portal', [\App\Http\Controllers\EmployeePortalController::class, 'myHub'])->name('portal.index');
Route::get('/portal/onboarding', [\App\Http\Controllers\EmployeePortalController::class, 'onboarding'])->name('portal.onboarding');
Route::post('/portal/onboarding', [\App\Http\Controllers\EmployeePortalController::class, 'saveOnboardingStep'])->name('portal.onboarding.save');
Route::post('/portal/change-requests', [\App\Http\Controllers\EmployeePortalController::class, 'storeChangeRequest'])->name('portal.change-requests.store');
Route::post('/portal/change-requests/{id}/decide', [\App\Http\Controllers\EmployeePortalController::class, 'decideChangeRequest'])->name('portal.change-requests.decide');
Route::post('/portal/letters', [\App\Http\Controllers\EmployeePortalController::class, 'storeLetterRequest'])->name('portal.letters.store');
Route::get('/portal/client-view', [\App\Http\Controllers\EmployeePortalController::class, 'clientView'])->name('portal.client-view');
Route::get('/portal/export-data', [\App\Http\Controllers\EmployeePortalController::class, 'exportMyData'])->name('portal.export-data');
Route::post('/portal/mfa/toggle', [\App\Http\Controllers\EmployeePortalController::class, 'toggleMfa'])->name('portal.mfa.toggle');

// Approvals & Workflow
Route::get('/approvals', [ApprovalController::class, 'index'])->name('approvals.index');
Route::post('/approvals/{id}/action', [ApprovalController::class, 'action'])->name('approvals.action');
Route::post('/approvals/lieu-claims/{id}/action', [ApprovalController::class, 'actionLieuClaim'])->name('approvals.lieu-action');

// Analytics & Reports
Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics.index');
Route::get('/analytics/export', [AnalyticsController::class, 'export'])->name('analytics.export');

// System Settings
Route::get('/settings/{module?}', [SettingsController::class, 'index'])->name('settings.index');
Route::post('/settings/save', [SettingsController::class, 'save'])->name('settings.save');
Route::post('/settings/logo/reset', [SettingsController::class, 'resetLogo'])->name('settings.logo.reset');
Route::post('/settings/compensation/toggle', [SettingsController::class, 'toggleCompensation'])->name('settings.compensation.toggle');
Route::post('/settings/module/toggle', [SettingsController::class, 'toggleSettingsModule'])->name('settings.module.toggle');
Route::post('/settings/cache-clear', [SettingsController::class, 'clearCache'])->name('settings.cache.clear');
Route::post('/settings/profile', [SettingsController::class, 'updateProfile'])->name('settings.profile.update');
Route::post('/settings/password', [SettingsController::class, 'updatePassword'])->name('settings.password.update');
Route::post('/settings/leave-type', [SettingsController::class, 'storeLeaveType'])->name('settings.leave_type.store');
Route::put('/settings/leave-type/{id}', [SettingsController::class, 'updateLeaveType'])->name('settings.leave_type.update');
Route::post('/settings/leave-type/{id}/toggle', [SettingsController::class, 'toggleLeaveType'])->name('settings.leave_type.toggle');
Route::delete('/settings/leave-type/{id}', [SettingsController::class, 'destroyLeaveType'])->name('settings.leave_type.destroy');

// Holiday & Day Types Calendar Engine
Route::get('/settings/holidays/json', [SettingsController::class, 'getHolidaysJson'])->name('settings.holidays.json');
Route::post('/settings/holidays/assign', [SettingsController::class, 'assignHoliday'])->name('settings.holidays.assign');
Route::delete('/settings/holidays/{id}', [SettingsController::class, 'destroyHoliday'])->name('settings.holidays.destroy');

// Day Types Custom CRUD
Route::get('/settings/day-types/json', [SettingsController::class, 'getDayTypesJson'])->name('settings.day_types.json');
Route::post('/settings/day-types', [SettingsController::class, 'storeDayType'])->name('settings.day_types.store');
Route::put('/settings/day-types/{id}', [SettingsController::class, 'updateDayType'])->name('settings.day_types.update');
Route::delete('/settings/day-types/{id}', [SettingsController::class, 'destroyDayType'])->name('settings.day_types.destroy');

Route::post('/settings/allowance-type', [SettingsController::class, 'storeAllowanceType'])->name('settings.allowance_type.store');
Route::put('/settings/allowance-type/{id}', [SettingsController::class, 'updateAllowanceType'])->name('settings.allowance_type.update');
Route::post('/settings/allowance-type/{id}/toggle', [SettingsController::class, 'toggleAllowanceType'])->name('settings.allowance_type.toggle');
Route::delete('/settings/allowance-type/{id}', [SettingsController::class, 'destroyAllowanceType'])->name('settings.allowance_type.destroy');

Route::get('/settings/department/{id}', [SettingsController::class, 'editDepartment'])->name('settings.department.edit');
Route::post('/settings/department', [SettingsController::class, 'storeDepartment'])->name('settings.department.store');
Route::put('/settings/department/{id}', [SettingsController::class, 'updateDepartment'])->name('settings.department.update');
Route::delete('/settings/department/{id}', [SettingsController::class, 'destroyDepartment'])->name('settings.department.destroy');

Route::post('/settings/designation', [SettingsController::class, 'storeDesignation'])->name('settings.designation.store');
Route::put('/settings/designation/{id}', [SettingsController::class, 'updateDesignation'])->name('settings.designation.update');
Route::delete('/settings/designation/{id}', [SettingsController::class, 'destroyDesignation'])->name('settings.designation.destroy');
Route::post('/settings/module', [SettingsController::class, 'storeModule'])->name('settings.module.store');
Route::put('/settings/module/{key}', [SettingsController::class, 'updateModule'])->name('settings.module.update');
Route::delete('/settings/module/{key}', [SettingsController::class, 'destroyModule'])->name('settings.module.destroy');
Route::post('/role/switch', [SettingsController::class, 'switchRole'])->name('role.switch');

// Appraisal System
Route::get('/appraisal-system', [AppraisalController::class, 'index'])->name('appraisal.index');
Route::get('/review-appraisals', [AppraisalController::class, 'reviewAppraisals'])->name('appraisal.review');
Route::get('/appraisal/{id}', [AppraisalController::class, 'show'])->name('appraisal.show');
Route::post('/appraisal/{id}/draft', [AppraisalController::class, 'saveDraft'])->name('appraisal.draft');
Route::post('/appraisal/{id}/submit-self', [AppraisalController::class, 'submitSelfEvaluation'])->name('appraisal.submit-self');
Route::post('/appraisal/{id}/submit-manager', [AppraisalController::class, 'submitManagerEvaluation'])->name('appraisal.submit-manager');
Route::post('/appraisal/{id}/submit-hod', [AppraisalController::class, 'submitHodEvaluation'])->name('appraisal.submit-hod');
Route::post('/appraisal/{id}/increment-promotion', [AppraisalController::class, 'updateIncrementPromotion'])->name('appraisal.increment-promotion');
Route::post('/appraisal/{id}/request-change', [AppraisalController::class, 'requestChange'])->name('appraisal.request-change');
Route::post('/appraisal/{id}/unlock', [AppraisalController::class, 'unlockAppraisal'])->name('appraisal.unlock');

// Change Requests Center
Route::get('/appraisal-change-requests', [AppraisalController::class, 'changeRequestsIndex'])->name('appraisal.change-requests.index');
Route::post('/appraisal-change-requests/{id}/action', [AppraisalController::class, 'actionChangeRequest'])->name('appraisal.change-requests.action');

// Templates Management
Route::get('/appraisal-templates', [AppraisalController::class, 'templatesIndex'])->name('appraisal.templates.index');
Route::post('/appraisal-templates', [AppraisalController::class, 'storeTemplate'])->name('appraisal.templates.store');
Route::put('/appraisal-templates/{id}', [AppraisalController::class, 'updateTemplate'])->name('appraisal.templates.update');
Route::delete('/appraisal-templates/{id}', [AppraisalController::class, 'destroyTemplate'])->name('appraisal.templates.destroy');
Route::post('/appraisal-templates/{id}/toggle', [AppraisalController::class, 'toggleTemplate'])->name('appraisal.templates.toggle');

// Cycles Management
Route::post('/appraisal-cycles', [AppraisalController::class, 'storeCycle'])->name('appraisal.cycles.store');
Route::post('/appraisal-cycles/quick-send', [AppraisalController::class, 'quickSendCycle'])->name('appraisal.cycles.quick-send');
Route::post('/appraisal-cycles/{id}/toggle-status', [AppraisalController::class, 'toggleCycleStatus'])->name('appraisal.cycles.toggle-status');

// Letters & E-Signatures
Route::post('/appraisal/{id}/generate-letter', [AppraisalController::class, 'generateLetter'])->name('appraisal.generate-letter');
Route::post('/appraisal-letters/{id}/sign', [AppraisalController::class, 'signLetter'])->name('appraisal.letters.sign');
Route::post('/appraisal-letters/{id}/acknowledge', [AppraisalController::class, 'acknowledgeLetter'])->name('appraisal.letters.acknowledge');
Route::get('/appraisal-letters/{id}/pdf', [AppraisalController::class, 'downloadLetterPdf'])->name('appraisal.letters.pdf');

// Reminders & Analytics
Route::post('/appraisal/reminders/send', [AppraisalController::class, 'sendReminder'])->name('appraisal.reminders.send');
Route::get('/appraisal-analytics', [AppraisalController::class, 'analytics'])->name('appraisal.analytics');
});

require __DIR__.'/auth.php';
