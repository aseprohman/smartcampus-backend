<?php

use App\Modules\Akademik\Presentation\Http\Controllers\SelfService\LecturerSelfServiceController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/lecturer')
    ->name('lecturer.')
    ->middleware(['api', 'force.json', 'request.id', 'security.headers', 'auth:api'])
    ->group(function (): void {
        Route::get('me/context', [LecturerSelfServiceController::class, 'context'])
            ->name('me.context.show')
            ->middleware('permission:lecturer.me.context.show');
        Route::get('me/profile', [LecturerSelfServiceController::class, 'profile'])
            ->name('me.profile.show')
            ->middleware('permission:lecturer.me.profile.show');
        Route::get('me/calendar/records', [LecturerSelfServiceController::class, 'calendarRecords'])
            ->name('me.calendar.records')
            ->middleware('permission:lecturer.me.calendar.index');
        Route::get('me/teaching-history', [LecturerSelfServiceController::class, 'teachingHistory'])
            ->name('me.teaching-history.index')
            ->middleware('permission:lecturer.me.teaching_history.index');
        Route::get('me/academic/workload', [LecturerSelfServiceController::class, 'academicWorkload'])->middleware('permission:lecturer.me.academic_workload.show');
        Route::get('me/academic/courses', [LecturerSelfServiceController::class, 'academicCourses'])->middleware('permission:lecturer.me.academic_courses.index');
        Route::get('me/academic/rps', [LecturerSelfServiceController::class, 'academicRps'])->middleware('permission:lecturer.me.academic_rps.index');
        Route::get('me/academic/rps/{rpsId}', [LecturerSelfServiceController::class, 'academicRpsDetail'])->whereNumber('rpsId')->middleware('permission:lecturer.me.academic_rps.index');
        Route::post('me/academic/rps', [LecturerSelfServiceController::class, 'storeAcademicRps'])->middleware('permission:lecturer.me.academic_rps.manage');
        Route::put('me/academic/rps/{rpsId}', [LecturerSelfServiceController::class, 'updateAcademicRps'])->whereNumber('rpsId')->middleware('permission:lecturer.me.academic_rps.manage');
        Route::post('me/academic/rps/{rpsId}/submit', [LecturerSelfServiceController::class, 'submitAcademicRps'])->whereNumber('rpsId')->middleware('permission:lecturer.me.academic_rps.submit');
        Route::delete('me/academic/rps/{rpsId}', [LecturerSelfServiceController::class, 'deleteAcademicRps'])->whereNumber('rpsId')->middleware('permission:lecturer.me.academic_rps.manage');
        Route::post('me/academic/rps/{rpsId}/meetings', [LecturerSelfServiceController::class, 'storeAcademicRpsMeeting'])->whereNumber('rpsId')->middleware('permission:lecturer.me.academic_rps.manage');
        Route::put('me/academic/rps/{rpsId}/meetings/{meetingId}', [LecturerSelfServiceController::class, 'updateAcademicRpsMeeting'])->whereNumber('rpsId')->whereNumber('meetingId')->middleware('permission:lecturer.me.academic_rps.manage');
        Route::delete('me/academic/rps/{rpsId}/meetings/{meetingId}', [LecturerSelfServiceController::class, 'deleteAcademicRpsMeeting'])->whereNumber('rpsId')->whereNumber('meetingId')->middleware('permission:lecturer.me.academic_rps.manage');
        Route::post('me/academic/rps/{rpsId}/assessments', [LecturerSelfServiceController::class, 'storeAcademicRpsAssessment'])->whereNumber('rpsId')->middleware('permission:lecturer.me.academic_rps.manage');
        Route::put('me/academic/rps/{rpsId}/assessments/{assessmentId}', [LecturerSelfServiceController::class, 'updateAcademicRpsAssessment'])->whereNumber('rpsId')->whereNumber('assessmentId')->middleware('permission:lecturer.me.academic_rps.manage');
        Route::delete('me/academic/rps/{rpsId}/assessments/{assessmentId}', [LecturerSelfServiceController::class, 'deleteAcademicRpsAssessment'])->whereNumber('rpsId')->whereNumber('assessmentId')->middleware('permission:lecturer.me.academic_rps.manage');
        Route::get('me/academic/history', [LecturerSelfServiceController::class, 'academicHistory'])->middleware('permission:lecturer.me.academic_history.index');
        Route::post('me/advisory-chat/resolve', [LecturerSelfServiceController::class, 'resolveAdvisoryChat'])->middleware('permission:lecturer.me.advisory_chat.resolve');
        Route::get('me/class-forums', [LecturerSelfServiceController::class, 'classForums'])->middleware('permission:lecturer.me.class_forums.index');
        Route::post('me/class-forums', [LecturerSelfServiceController::class, 'storeClassForum'])->middleware('permission:lecturer.me.class_forums.create');
        Route::get('me/advisory-study-plans', [LecturerSelfServiceController::class, 'advisoryStudyPlans'])->middleware('permission:lecturer.me.advisory_study_plans.index');
        Route::get('me/advisory-study-plans/{studyPlanId}', [LecturerSelfServiceController::class, 'advisoryStudyPlan'])->whereNumber('studyPlanId')->middleware('permission:lecturer.me.advisory_study_plans.index');
        Route::patch('me/advisory-study-plans/{studyPlanId}', [LecturerSelfServiceController::class, 'reviewAdvisoryStudyPlan'])->whereNumber('studyPlanId')->middleware('permission:lecturer.me.advisory_study_plans.review');
        Route::patch('me/advisory-study-plans/{studyPlanId}/courses/{courseId}', [LecturerSelfServiceController::class, 'reviewAdvisoryStudyPlanCourse'])->whereNumber('studyPlanId')->whereNumber('courseId')->middleware('permission:lecturer.me.advisory_study_plans.review');
    });
