<?php

use App\Http\Controllers\Api\AuthController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\Instructor\InstructorDashboardController;
use App\Http\Controllers\Api\Instructor\InstructorGuestModeController;
use App\Http\Controllers\Api\Instructor\ActivityController;
use App\Http\Controllers\Api\Instructor\ModuleController as InstructorModuleApiController;
use App\Http\Controllers\Api\Instructor\ProfileController;
use App\Http\Controllers\Api\Student\DashboardController;
use App\Http\Controllers\Api\Student\ClassController;
use App\Http\Controllers\Api\Student\StudentActivityController;
use App\Http\Controllers\Api\Student\ModuleController as StudentModuleApiController;
use App\Http\Controllers\Api\Student\StudentNotificationController;
use App\Http\Controllers\Api\Instructor\AttendanceController;
use App\Http\Controllers\Api\WorkingApiController;
use App\Http\Controllers\ContentEngagementController;
use App\Http\Controllers\EventEngagementController;
use App\Http\Controllers\DocumentEngagementController;
use App\Http\Controllers\Api\FranchisingAdminController;
use App\Http\Controllers\Api\SubAdminController;
use App\Http\Controllers\Api\AttendanceScanController;
use App\Http\Controllers\Api\ChatController;
use App\Http\Controllers\Api\GuestApiController;
use App\Http\Controllers\Api\EventRegistrationController;
use App\Http\Controllers\Api\AdminNotificationController;
use App\Http\Controllers\Api\AdminProfileController;
use App\Http\Controllers\Api\FranchiseApplicationController;
use App\Http\Controllers\Api\MemberModuleApiController;
use App\Http\Controllers\Api\MemberPostController;
use App\Http\Controllers\Api\MemberPublicProfileController;
use App\Http\Controllers\Api\MemberRepostController;
use App\Http\Controllers\Api\PostReportController;
use App\Http\Controllers\Api\AdminPostModerationController;
use App\Http\Controllers\Api\Secretary\SecretaryDashboardController as ApiSecretaryDashboardController;
use App\Http\Controllers\Api\Secretary\SecretaryDocumentController as ApiSecretaryDocumentController;
use App\Http\Controllers\Api\Secretary\SecretaryFileReportController as ApiSecretaryFileReportController;
use App\Http\Controllers\Api\Secretary\SecretaryInstructorController as ApiSecretaryInstructorController;
use App\Http\Controllers\Api\Secretary\SecretaryNotificationController as ApiSecretaryNotificationController;

use App\Http\Controllers\StudentProfileController;


Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);


Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});



Route::middleware(['auth:sanctum'])->group(function () {
    Route::prefix('instructor')->name('api.instructor.')->group(function () {
        // Dashboard
        Route::get('dashboard', [InstructorDashboardController::class, 'index'])->name('dashboard');
        Route::get('dashboard/export', [InstructorDashboardController::class, 'exportAllClasses'])->name('dashboard.export');

        // Guest mode: browse events + franchise apply (earn via MOP after approval/provision)
        Route::get('guest-mode', [InstructorGuestModeController::class, 'status'])->name('guest-mode.status');
        Route::post('guest-mode/enter', [InstructorGuestModeController::class, 'enter'])->name('guest-mode.enter');
        Route::post('guest-mode/exit', [InstructorGuestModeController::class, 'exit'])->name('guest-mode.exit');
        Route::prefix('guest')->name('guest.')->group(function () {
            Route::get('modules', [InstructorGuestModeController::class, 'modules'])->name('modules.index');
            Route::get('modules/{module}', [InstructorGuestModeController::class, 'showModule'])->whereNumber('module')->name('modules.show');
            Route::get('modules/{module}/attachments/{attachmentId}/download', [InstructorGuestModeController::class, 'downloadModuleAttachment'])->whereNumber('module')->name('modules.attachments.download');
            Route::get('events', [InstructorGuestModeController::class, 'events'])->name('events.index');
            Route::get('events/{event}', [InstructorGuestModeController::class, 'showEvent'])->name('events.show');
            Route::post('events/{event}/apply', [InstructorGuestModeController::class, 'applyPaidEvent'])->name('events.apply');
            Route::get('franchise/status', [InstructorGuestModeController::class, 'franchiseStatus'])->name('franchise.status');
            Route::post('franchise/events/{event}/request', [InstructorGuestModeController::class, 'requestFranchise'])->name('franchise.request');
            Route::post('franchise/apply', [InstructorGuestModeController::class, 'applyFranchise'])->name('franchise.apply');
            Route::delete('franchise/{id}', [InstructorGuestModeController::class, 'cancelFranchise'])->name('franchise.cancel');
        });

        // Instructor group chat (create groups with class students)
        Route::prefix('chat')->name('chat.')->group(function () {
            Route::get('/', [ChatController::class, 'index'])->name('index');
            Route::get('/permissions', [ChatController::class, 'permissions'])->name('permissions');
            Route::get('/contacts', [ChatController::class, 'getContacts'])->name('contacts');
            Route::get('/groups', [ChatController::class, 'getGroups'])->name('groups');
            Route::get('/faculty-group', [ChatController::class, 'facultyGroup'])->name('faculty-group');
            Route::get('/groups/{groupId}', [ChatController::class, 'showGroup'])->name('groups.show');
            Route::get('/eligible-members', [ChatController::class, 'eligibleGroupMembers'])->name('eligible-members');
            Route::post('/groups', [ChatController::class, 'createGroup'])->name('groups.create');
            Route::post('/groups/{groupId}/members', [ChatController::class, 'addGroupMembers'])->name('groups.members.add');
            Route::get('/groups/{groupId}/eligible-members', [ChatController::class, 'eligibleGroupMembers'])->name('groups.eligible');
            Route::delete('/groups/{groupId}/members/{memberId}', [ChatController::class, 'removeGroupMember'])->name('groups.members.remove');
            Route::post('/groups/{groupId}/leave', [ChatController::class, 'leaveGroup'])->name('groups.leave');
            Route::get('/messages/user/{userId}', [ChatController::class, 'getMessages'])->name('messages.user');
            Route::get('/messages/group/{groupId}', [ChatController::class, 'getGroupMessages'])->name('messages.group');
            Route::post('/send', [ChatController::class, 'sendMessage'])->name('send');
            Route::post('/send-image', [ChatController::class, 'sendImage'])->name('send-image');
            Route::post('/mark-read', [ChatController::class, 'markAsRead'])->name('mark-read');
            Route::get('/unread-count', [ChatController::class, 'getUnreadCount'])->name('unread-count');
            Route::delete('/messages/{messageId}', [ChatController::class, 'deleteMessage'])->name('messages.delete');
        });

        // QR Code (legacy path — now points instructors to station check-in)
        Route::get('qr-code', [InstructorDashboardController::class, 'qrCode'])->name('qr.code');

        // Self check-in by scanning admin daily station QR
        Route::post('attendance/scan', [AttendanceScanController::class, 'scan'])->name('attendance.scan');
        Route::get('attendance/today', [AttendanceScanController::class, 'today'])->name('attendance.today');

        // Academic calendar (Dean-managed; instructors select only)
        Route::get('academic-years', [InstructorDashboardController::class, 'academicYears'])->name('academic-years');

        // Classes
        Route::get('classes', [InstructorDashboardController::class, 'classList'])->name('classes.list');
        Route::get('classes/archive', [InstructorDashboardController::class, 'archivedClassList'])->name('classes.archive');
        Route::post('classes', [InstructorDashboardController::class, 'createClass'])->name('classes.create');
        Route::get('classes/{classId}', [InstructorDashboardController::class, 'showClass'])->name('classes.show');
        Route::get('classes/{classId}/chat-group', [InstructorDashboardController::class, 'classChatGroup'])->name('classes.chat-group');
        Route::put('classes/{classId}', [InstructorDashboardController::class, 'updateClass'])->name('classes.update');
        Route::delete('classes/{classId}', [InstructorDashboardController::class, 'deleteClass'])->name('classes.delete');
        Route::post('classes/{classId}/restore', [InstructorDashboardController::class, 'restoreClass'])->name('classes.restore');

        // Class Students
        Route::get('classes/{classId}/students', [InstructorDashboardController::class, 'students'])->name('classes.students');
        Route::delete('classes/{classId}/students/{studentId}', [InstructorDashboardController::class, 'removeStudent'])->name('classes.students.remove');
        Route::get('classes/{classId}/export', [InstructorDashboardController::class, 'exportClassData'])->name('classes.export');

        // QR Code Regeneration
        Route::post('classes/{classId}/regenerate-qr', [InstructorDashboardController::class, 'regenerateClassQrCode'])->name('classes.regenerate-qr');



// ─── Class-scoped modules ─────────────────────────────────────────────────────
Route::get('classes/{classId}/modules', [InstructorModuleApiController::class, 'index'])->name('modules.index');
Route::post('classes/{classId}/modules', [InstructorModuleApiController::class, 'store'])->name('modules.store');
// Guest modules: no class, audience is always "guest" (published to the member modules feed)
Route::get('guest-modules', [InstructorModuleApiController::class, 'guestIndex'])->name('guest-modules.index');
Route::post('guest-modules', [InstructorModuleApiController::class, 'storeGuest'])->name('guest-modules.store');
Route::get('modules/{id}', [InstructorModuleApiController::class, 'show'])->name('modules.show');
Route::put('modules/{id}', [InstructorModuleApiController::class, 'update'])->name('modules.update');
Route::delete('modules/{id}', [InstructorModuleApiController::class, 'destroy'])->name('modules.destroy');
Route::get('modules/{id}/attachments/{attachmentId}/download', [InstructorModuleApiController::class, 'downloadAttachment'])->name('modules.attachments.download');

// ─── Class-scoped activities ──────────────────────────────────────────────────
Route::get('classes/{classId}/activities',        [ActivityController::class, 'index'])    ->name('activities.index');
Route::post('classes/{classId}/activities',       [ActivityController::class, 'store'])    ->name('activities.store');

// ─── Single activity (not class-scoped) ───────────────────────────────────────
Route::get('activities/{id}',                     [ActivityController::class, 'show'])     ->name('activities.show');
Route::put('activities/{id}',                     [ActivityController::class, 'update'])   ->name('activities.update');
Route::delete('activities/{id}',                  [ActivityController::class, 'destroy'])  ->name('activities.destroy');

// ─── Submissions ──────────────────────────────────────────────────────────────
Route::get('activities/{activityId}/submissions',                                           [ActivityController::class, 'submissions'])                ->name('activities.submissions');
Route::get('activities/{activityId}/submissions/{submissionId}',                            [ActivityController::class, 'viewSubmission'])             ->name('activities.submissions.view');
Route::get('activities/{activityId}/grade',                                                 [ActivityController::class, 'pendingGrades'])              ->name('activities.grade');
Route::post('submissions/{submissionId}/grade',                                             [ActivityController::class, 'gradeSubmission'])            ->name('submissions.grade');

// ─── Submission downloads ─────────────────────────────────────────────────────
Route::get('activities/{activityId}/submissions/{submissionId}/download',                   [ActivityController::class, 'downloadSubmission'])         ->name('activities.submissions.download');
Route::get('activities/{activityId}/submissions/{submissionId}/attachments/{attachmentId}/download',
                                                                                            [ActivityController::class, 'downloadSubmissionAttachment'])->name('activities.submissions.attachments.download');

// ─── Activity attachments ─────────────────────────────────────────────────────
Route::get('activities/{activityId}/attachments/{attachmentId}/download',                   [ActivityController::class, 'downloadAttachment'])         ->name('activities.attachments.download');
Route::delete('activities/{activityId}/attachments/{attachmentId}',                         [ActivityController::class, 'removeAttachment'])           ->name('activities.attachments.remove');

// ─── Bulk notifications ───────────────────────────────────────────────────────
Route::post('activities/{activityId}/notify',                                               [ActivityController::class, 'sendBulkNotification'])       ->name('activities.notify');



// ─── Notifications ────────────────────────────────────────────────────────────
Route::get('notifications',                    [ActivityController::class, 'getNotifications'])      ->name('notifications.index');
Route::get('notifications/unread-count',       [ActivityController::class, 'getUnreadCount'])        ->name('notifications.unread-count');
Route::post('notifications/mark-all-read',     [ActivityController::class, 'markAllNotificationsRead'])->name('notifications.markAllRead');
Route::post('notifications/{id}/mark-read',    [ActivityController::class, 'markNotificationRead'])  ->name('notifications.markRead');


    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/instructor-info', [ProfileController::class, 'updateInstructorInfo'])->name('profile.instructor-info');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::post('/profile/avatar', [ProfileController::class, 'updateAvatar'])->name('profile.avatar.update');
    Route::delete('/profile/avatar', [ProfileController::class, 'removeAvatar'])->name('profile.avatar.remove');
    Route::get('/profile/statistics', [ProfileController::class, 'statistics'])->name('profile.statistics');
});


});
Route::prefix('instructor')
    ->middleware(['auth:sanctum', 'role:instructor,instructor_admin'])
    ->group(function () {



    Route::prefix('attendance')->controller(AttendanceController::class)->group(function () {
        Route::get('/', 'index');
        Route::get('/today', 'todayStatus');
        Route::get('/stats', 'stats');
        Route::get('/history', 'history');
        Route::get('/calendar', 'calendar');
        Route::get('/check-eligibility', 'checkEligibility');
    });

});

Route::prefix('student')->middleware(['auth:sanctum', 'role:cbma_student'])->group(function () {

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index']);
    Route::get('/statistics', [DashboardController::class, 'statistics']);
    Route::get('/upcoming-deadlines', [DashboardController::class, 'upcomingDeadlines']);
    Route::get('/recent-grades', [DashboardController::class, 'recentGrades']);
    Route::get('/weekly-timeline', [DashboardController::class, 'weeklyTimeline']);

    // Classes
    Route::get('/classes', [ClassController::class, 'index']);
    Route::post('/classes/join', [ClassController::class, 'join']);
    Route::post('/classes/join-qr', [ClassController::class, 'joinViaQr']);
    Route::get('/classes/{id}', [ClassController::class, 'show']);
    Route::get('/classes/{classId}/chat-group', [ClassController::class, 'chatGroup']);
    Route::get('/classes/{classId}/classmates', [ClassController::class, 'classmates']);
    Route::delete('/classes/{classId}/leave', [ClassController::class, 'leave']);

    // Modules (learning materials from instructors)
    Route::get('/modules', [StudentModuleApiController::class, 'index']);
    Route::get('/classes/{classId}/modules/{moduleId}', [StudentModuleApiController::class, 'show']);
    Route::get('/modules/{moduleId}/attachments/{attachmentId}/download', [StudentModuleApiController::class, 'downloadAttachment']);

    // Activities
    Route::get('/activities', [StudentActivityController::class, 'index']);
    Route::get('/activities/calendar', [StudentActivityController::class, 'calendar']);
    Route::get('/classes/{classId}/activities', [StudentActivityController::class, 'forClass']);
    Route::get('/classes/{classId}/activities/{activityId}', [StudentActivityController::class, 'show']);
    Route::get('/classes/{classId}/activities/{activityId}/submit', [StudentActivityController::class, 'createSubmission']);
    Route::post('/classes/{classId}/activities/{activityId}/submit', [StudentActivityController::class, 'storeSubmission']);
    Route::delete('/activities/{activityId}/draft', [StudentActivityController::class, 'deleteDraft']);
    Route::post('/activities/{activityId}/resubmit', [StudentActivityController::class, 'resubmit']);

    // Submissions
    Route::get('/submissions/{submissionId}', [StudentActivityController::class, 'viewSubmission']);
    Route::get('/activities/{activityId}/attachments/{attachmentId}/download', [StudentActivityController::class, 'downloadActivityAttachment']);
    Route::get('/submissions/{submissionId}/attachments/{attachmentId}/download', [StudentActivityController::class, 'downloadSubmissionAttachment']);
    Route::delete('/submissions/{submissionId}/attachments/{attachmentId}', [StudentActivityController::class, 'removeSubmissionAttachment']);
    Route::delete('/submissions/{submissionId}/file', [StudentActivityController::class, 'removeSubmissionAttachment']);

Route::get('notifications/unread-count',       [StudentNotificationController::class, 'unreadCount']);
    Route::get('notifications',                    [StudentNotificationController::class, 'index']);
    Route::post('notifications/read-all',          [StudentNotificationController::class, 'markAllRead']);
    Route::post('notifications/{id}/read',         [StudentNotificationController::class, 'markRead']);
    Route::delete('notifications/{id}',            [StudentNotificationController::class, 'destroy']);
    Route::delete('notifications',                 [StudentNotificationController::class, 'destroyAll']);
        Route::put('/profile', [StudentProfileController::class, 'update']);
    });
        //working api routes hahahahah awit

    // Franchise application — guest, working, and non-working
    Route::prefix('franchise')->middleware(['auth:sanctum', 'role:working'])->group(function () {
        Route::get('status', [FranchiseApplicationController::class, 'status']);
        Route::post('events/{event}/request', [FranchiseApplicationController::class, 'requestApply']);
        Route::post('apply', [FranchiseApplicationController::class, 'apply']);
        Route::delete('{id}', [FranchiseApplicationController::class, 'cancel']);
    });

    Route::prefix('posts')->middleware(['auth:sanctum', 'role:working'])->group(function () {
        Route::get('/', [MemberPostController::class, 'index']);
        Route::get('contents', [MemberPostController::class, 'contents']);
        Route::post('contents', [MemberPostController::class, 'storeContent']);
        Route::get('contents/{content}', [MemberPostController::class, 'showContent']);
        Route::post('contents/{content}/report', [PostReportController::class, 'store']);
        Route::match(['put', 'post'], 'contents/{content}', [MemberPostController::class, 'updateContent']);
        Route::delete('contents/{content}', [MemberPostController::class, 'destroyContent']);
        Route::get('events', [MemberPostController::class, 'events']);
        Route::post('events', [MemberPostController::class, 'storeEvent']);
        Route::get('events/{event}', [MemberPostController::class, 'showEvent']);
        Route::match(['put', 'post'], 'events/{event}', [MemberPostController::class, 'updateEvent']);
        Route::delete('events/{event}', [MemberPostController::class, 'destroyEvent']);
    });

    Route::prefix('working')->middleware(['auth:sanctum', 'role:working'])->group(function () {
    Route::get('modules', [MemberModuleApiController::class, 'index']);
    Route::get('modules/{module}', [MemberModuleApiController::class, 'show'])->whereNumber('module');
    Route::get('modules/{module}/attachments/{attachmentId}/download', [MemberModuleApiController::class, 'downloadAttachment'])->whereNumber('module');
    Route::get('dashboard', [WorkingApiController::class, 'dashboard']);
    Route::get('ads', [WorkingApiController::class, 'adsIndex']);
    Route::get('ads/saved', [WorkingApiController::class, 'savedAds']);
    Route::get('ads/category/{categoryId}', [WorkingApiController::class, 'adsByCategory']);
    Route::get('ads/{id}', [WorkingApiController::class, 'showAd']);
    Route::post('ads/{content}/like', [ContentEngagementController::class, 'toggleLike']);
    Route::get('ads/{content}/comments', [ContentEngagementController::class, 'indexComments']);
    Route::post('ads/{content}/comments', [ContentEngagementController::class, 'storeComment']);
    Route::delete('ads/comments/{comment}', [ContentEngagementController::class, 'destroyComment']);
    Route::post('ads/{content}/repost', [MemberRepostController::class, 'toggleContent']);
    Route::post('ads/{id}/toggle-save', [WorkingApiController::class, 'toggleSaveAd']);
    Route::post('ads/{id}/contact', [WorkingApiController::class, 'contactAdPoster']);
    Route::post('ads/{id}/report', [WorkingApiController::class, 'reportAd']);

    Route::get('events', [WorkingApiController::class, 'eventsIndex']);
    Route::get('events/my-events', [WorkingApiController::class, 'myEvents']);
    Route::get('events/my-registrations', [EventRegistrationController::class, 'myRegistrations']);
    Route::delete('events/comments/{comment}', [EventEngagementController::class, 'destroyComment']);
    Route::get('events/{event}', [WorkingApiController::class, 'showEvent']);
    Route::post('events/{event}/register', [WorkingApiController::class, 'registerEvent']);
    Route::post('events/{event}/apply', [EventRegistrationController::class, 'apply']);
    Route::get('events/{event}/ticket', [EventRegistrationController::class, 'myTicket']);
    Route::post('events/{event}/like', [EventEngagementController::class, 'toggleLike']);
    Route::get('events/{event}/comments', [EventEngagementController::class, 'indexComments']);
    Route::post('events/{event}/comments', [EventEngagementController::class, 'storeComment']);
    Route::post('events/{event}/repost', [MemberRepostController::class, 'toggleEvent']);

    Route::delete('documents/comments/{comment}', [DocumentEngagementController::class, 'destroyComment']);
    Route::post('documents/{document}/like', [DocumentEngagementController::class, 'toggleLike']);
    Route::get('documents/{document}/comments', [DocumentEngagementController::class, 'indexComments']);
    Route::post('documents/{document}/comments', [DocumentEngagementController::class, 'storeComment']);

    Route::get('profile', [WorkingApiController::class, 'profile']);
    Route::put('profile', [WorkingApiController::class, 'updateProfile']);
    Route::get('members/{user}', [MemberPublicProfileController::class, 'show'])->whereNumber('user');

    Route::post('franchise/events/{event}/request', [FranchiseApplicationController::class, 'requestApply']);
    Route::post('franchise/apply', [FranchiseApplicationController::class, 'apply']);
    Route::get('franchise/status', [FranchiseApplicationController::class, 'status']);
    Route::delete('franchise/{id}', [FranchiseApplicationController::class, 'cancel']);

    Route::get('posts', [MemberPostController::class, 'index']);
    Route::get('posts/contents', [MemberPostController::class, 'contents']);
    Route::post('posts/contents', [MemberPostController::class, 'storeContent']);
    Route::get('posts/contents/{content}', [MemberPostController::class, 'showContent']);
    Route::post('posts/contents/{content}/report', [PostReportController::class, 'store']);
    Route::match(['put', 'post'], 'posts/contents/{content}', [MemberPostController::class, 'updateContent']);
    Route::delete('posts/contents/{content}', [MemberPostController::class, 'destroyContent']);
    Route::get('posts/events', [MemberPostController::class, 'events']);
    Route::post('posts/events', [MemberPostController::class, 'storeEvent']);
    Route::get('posts/events/{event}', [MemberPostController::class, 'showEvent']);
    Route::match(['put', 'post'], 'posts/events/{event}', [MemberPostController::class, 'updateEvent']);
    Route::delete('posts/events/{event}', [MemberPostController::class, 'destroyEvent']);

    Route::get('notifications', [WorkingApiController::class, 'getNotifications']);
    Route::post('notifications/{id}/read', [WorkingApiController::class, 'markNotificationRead']);
    Route::post('notifications/read-all', [WorkingApiController::class, 'markAllNotificationsRead']);

    Route::get('stats', [WorkingApiController::class, 'getUserStats']);
});

// Non-working API — events, content (ads), documents + engagement
Route::prefix('non-working')->middleware(['auth:sanctum', 'role:non_working'])->group(function () {
    Route::get('modules', [MemberModuleApiController::class, 'index']);
    Route::get('modules/{module}', [MemberModuleApiController::class, 'show'])->whereNumber('module');
    Route::get('modules/{module}/attachments/{attachmentId}/download', [MemberModuleApiController::class, 'downloadAttachment'])->whereNumber('module');
    Route::get('events', [EventRegistrationController::class, 'eventsIndex']);
    Route::get('events/my-registrations', [EventRegistrationController::class, 'myRegistrations']);
    Route::delete('events/comments/{comment}', [EventEngagementController::class, 'destroyComment']);
    Route::get('events/{event}', [EventRegistrationController::class, 'showEvent']);
    Route::post('events/{event}/apply', [EventRegistrationController::class, 'apply']);
    Route::get('events/{event}/ticket', [EventRegistrationController::class, 'myTicket']);
    Route::post('events/{event}/like', [EventEngagementController::class, 'toggleLike']);
    Route::get('events/{event}/comments', [EventEngagementController::class, 'indexComments']);
    Route::post('events/{event}/comments', [EventEngagementController::class, 'storeComment']);

    Route::post('contents/{content}/like', [ContentEngagementController::class, 'toggleLike']);
    Route::get('contents/{content}/comments', [ContentEngagementController::class, 'indexComments']);
    Route::post('contents/{content}/comments', [ContentEngagementController::class, 'storeComment']);
    Route::delete('contents/comments/{comment}', [ContentEngagementController::class, 'destroyComment']);
    Route::post('contents/{content}/repost', [MemberRepostController::class, 'toggleContent']);

    Route::delete('documents/comments/{comment}', [DocumentEngagementController::class, 'destroyComment']);
    Route::post('documents/{document}/like', [DocumentEngagementController::class, 'toggleLike']);
    Route::get('documents/{document}/comments', [DocumentEngagementController::class, 'indexComments']);
    Route::post('documents/{document}/comments', [DocumentEngagementController::class, 'storeComment']);

    Route::post('events/{event}/repost', [MemberRepostController::class, 'toggleEvent']);

    Route::post('franchise/events/{event}/request', [FranchiseApplicationController::class, 'requestApply']);
    Route::post('franchise/apply', [FranchiseApplicationController::class, 'apply']);
    Route::get('franchise/status', [FranchiseApplicationController::class, 'status']);
    Route::delete('franchise/{id}', [FranchiseApplicationController::class, 'cancel']);

    Route::get('members/{user}', [MemberPublicProfileController::class, 'show'])->whereNumber('user');

    Route::get('posts', [MemberPostController::class, 'index']);
    Route::get('posts/contents', [MemberPostController::class, 'contents']);
    Route::post('posts/contents', [MemberPostController::class, 'storeContent']);
    Route::get('posts/contents/{content}', [MemberPostController::class, 'showContent']);
    Route::post('posts/contents/{content}/report', [PostReportController::class, 'store']);
    Route::match(['put', 'post'], 'posts/contents/{content}', [MemberPostController::class, 'updateContent']);
    Route::delete('posts/contents/{content}', [MemberPostController::class, 'destroyContent']);
    Route::get('posts/events', [MemberPostController::class, 'events']);
    Route::post('posts/events', [MemberPostController::class, 'storeEvent']);
    Route::get('posts/events/{event}', [MemberPostController::class, 'showEvent']);
    Route::match(['put', 'post'], 'posts/events/{event}', [MemberPostController::class, 'updateEvent']);
    Route::delete('posts/events/{event}', [MemberPostController::class, 'destroyEvent']);

    Route::get('notifications', [WorkingApiController::class, 'getNotifications']);
    Route::post('notifications/{id}/read', [WorkingApiController::class, 'markNotificationRead']);
    Route::post('notifications/read-all', [WorkingApiController::class, 'markAllNotificationsRead']);
});


// Shared member modules — guest / working / non_working / business
Route::prefix('member')->middleware(['auth:sanctum', 'role:guest,working,non_working,business'])->group(function () {
    Route::get('modules', [MemberModuleApiController::class, 'index']);
    Route::get('modules/{module}', [MemberModuleApiController::class, 'show'])->whereNumber('module');
    Route::get('modules/{module}/attachments/{attachmentId}/download', [MemberModuleApiController::class, 'downloadAttachment'])->whereNumber('module');
});

// Business API — Super Admin modules for business accounts
Route::prefix('business')->middleware(['auth:sanctum', 'role:business'])->group(function () {
    Route::get('modules', [MemberModuleApiController::class, 'index']);
    Route::get('modules/{module}', [MemberModuleApiController::class, 'show'])->whereNumber('module');
    Route::get('modules/{module}/attachments/{attachmentId}/download', [MemberModuleApiController::class, 'downloadAttachment'])->whereNumber('module');
});

require __DIR__ . '/api_expenses.php';


// Content / events CMS — Super Admin only (Franchising Admin / dean removed)

Route::prefix('franchising-admin')
    ->middleware(['auth:sanctum', 'role:exact:super_admin'])
    ->group(function () {

        // Dashboard
        Route::get('/dashboard', [FranchisingAdminController::class, 'dashboard']);

        // Content Management
        Route::prefix('content')->group(function () {
            Route::get('/', [FranchisingAdminController::class, 'contentIndex']);
            Route::post('/', [FranchisingAdminController::class, 'storeContent']);
            Route::get('/pending', [FranchisingAdminController::class, 'pendingContent']);
            Route::get('/export/csv', [FranchisingAdminController::class, 'exportContent']);
            Route::post('/bulk-approve', [FranchisingAdminController::class, 'bulkApproveContent']);
            Route::post('/bulk-reject', [FranchisingAdminController::class, 'bulkRejectContent']);
            Route::get('/{content}', [FranchisingAdminController::class, 'showContent']);
            Route::post('/{content}', [FranchisingAdminController::class, 'updateContent']); // multipart update
            Route::put('/{content}', [FranchisingAdminController::class, 'updateContent']);
            Route::delete('/{content}', [FranchisingAdminController::class, 'destroyContent'])
                ->name('api.franchising-admin.content.destroy');
            Route::post('/{content}/approve', [FranchisingAdminController::class, 'approveContent']);
            Route::post('/{content}/reject', [FranchisingAdminController::class, 'rejectContent']);
        });

        // Event Management
        Route::prefix('events')->group(function () {
            Route::get('/', [FranchisingAdminController::class, 'eventsIndex']);
            Route::post('/', [FranchisingAdminController::class, 'storeEvent']);
            Route::get('/create', [FranchisingAdminController::class, 'createEvent']);
            Route::get('/export/csv', [FranchisingAdminController::class, 'exportEvents']);
            Route::get('/{event}', [FranchisingAdminController::class, 'showEvent']);
            Route::get('/{event}/edit', [FranchisingAdminController::class, 'editEvent']);
            Route::put('/{event}', [FranchisingAdminController::class, 'updateEvent']);
            Route::post('/{event}', [FranchisingAdminController::class, 'updateEvent']); // multipart update
            Route::delete('/{event}', [FranchisingAdminController::class, 'deleteEvent'])
                ->name('api.franchising-admin.events.destroy');
            Route::post('/{event}/approve', [FranchisingAdminController::class, 'approveEvent']);
            Route::post('/{event}/cancel', [FranchisingAdminController::class, 'cancelEvent']);
            Route::get('/{event}/attendance', [FranchisingAdminController::class, 'eventAttendance']);
            Route::get('/{event}/registrations', [FranchisingAdminController::class, 'eventAttendance']);
            Route::post('/{event}/registrations/{registration}/approve', [FranchisingAdminController::class, 'approveEventRegistration']);
            Route::post('/{event}/registrations/{registration}/reject', [FranchisingAdminController::class, 'rejectEventRegistration']);

            // View / moderate likes & comments
            Route::get('/{event}/comments', [FranchisingAdminController::class, 'eventComments']);
            Route::get('/{event}/likes', [FranchisingAdminController::class, 'eventLikes']);
            Route::delete('/comments/{comment}', [FranchisingAdminController::class, 'destroyEventComment']);
            Route::delete('/likes/{like}', [FranchisingAdminController::class, 'destroyEventLike']);
        });

        // Content engagement (view + moderate)
        Route::get('/content/{content}/comments', [FranchisingAdminController::class, 'contentComments']);
        Route::get('/content/{content}/likes', [FranchisingAdminController::class, 'contentLikes']);
        Route::delete('/content/comments/{comment}', [FranchisingAdminController::class, 'destroyContentComment']);
        Route::delete('/content/likes/{like}', [FranchisingAdminController::class, 'destroyContentLike']);

        // Document engagement (view + moderate)
        Route::get('/documents/{document}/comments', [FranchisingAdminController::class, 'documentComments']);
        Route::get('/documents/{document}/likes', [FranchisingAdminController::class, 'documentLikes']);
        Route::delete('/documents/comments/{comment}', [FranchisingAdminController::class, 'destroyDocumentComment']);
        Route::delete('/documents/likes/{like}', [FranchisingAdminController::class, 'destroyDocumentLike']);

        // Engagement overview
        Route::get('/engagement', [FranchisingAdminController::class, 'engagementIndex']);

        // Reports
        Route::prefix('reports')->group(function () {
            Route::get('/', [FranchisingAdminController::class, 'reports']);
        });

        // Franchise applications → approve converts applicant to business
        Route::prefix('franchise')->group(function () {
            Route::get('/applications', [FranchisingAdminController::class, 'franchiseApplications']);
            Route::get('/applications/{application}', [FranchisingAdminController::class, 'showFranchiseApplication']);
            Route::get('/applications/{application}/documents/{documentType}', [FranchisingAdminController::class, 'viewFranchiseDocument']);
            Route::get('/applications/{application}/documents/{documentType}/download', [FranchisingAdminController::class, 'downloadFranchiseDocument']);
            Route::post('/applications/{application}/start-review', [FranchisingAdminController::class, 'startFranchiseReview']);
            Route::post('/applications/{application}/approve', [FranchisingAdminController::class, 'approveFranchiseApplication']);
            Route::post('/applications/{application}/activate', [FranchisingAdminController::class, 'activateBusinessAccount']);
            Route::post('/applications/{application}/reject', [FranchisingAdminController::class, 'rejectFranchiseApplication']);
            Route::post('/applications/{application}/request-info', [FranchisingAdminController::class, 'requestFranchiseMoreInfo']);
        });
    });

Route::prefix('sub-admin')
    ->middleware(['auth:sanctum', 'role:sub_admin'])
    ->group(function () {
        Route::get('/dashboard', [SubAdminController::class, 'dashboard']);

        Route::prefix('content')->group(function () {
            Route::get('/', [SubAdminController::class, 'contentIndex']);
            Route::get('/pending', [SubAdminController::class, 'pendingContent']);
            Route::post('/bulk-approve', [SubAdminController::class, 'bulkApproveContent']);
            Route::post('/bulk-reject', [SubAdminController::class, 'bulkRejectContent']);
            Route::get('/{content}', [SubAdminController::class, 'showContent']);
            Route::post('/{content}/approve', [SubAdminController::class, 'approveContent']);
            Route::post('/{content}/reject', [SubAdminController::class, 'rejectContent']);
            Route::delete('/{content}', [SubAdminController::class, 'destroyContent'])
                ->name('api.sub-admin.content.destroy');
        });

        Route::prefix('events')->group(function () {
            Route::get('/', [SubAdminController::class, 'eventsIndex']);
            Route::post('/', [SubAdminController::class, 'storeEvent']);
            Route::get('/{event}', [SubAdminController::class, 'showEvent']);
            Route::put('/{event}', [SubAdminController::class, 'updateEvent']);
            Route::post('/{event}', [SubAdminController::class, 'updateEvent']);
            Route::delete('/{event}', [SubAdminController::class, 'deleteEvent'])
                ->name('api.sub-admin.events.destroy');
            Route::post('/{event}/approve', [SubAdminController::class, 'approveEvent']);
            Route::post('/{event}/cancel', [SubAdminController::class, 'cancelEvent']);
        });

        Route::prefix('documents')->group(function () {
            Route::get('/', [SubAdminController::class, 'documentsIndex']);
            Route::post('/', [SubAdminController::class, 'storeDocument']);
            Route::get('/{document}', [SubAdminController::class, 'showDocument']);
            Route::put('/{document}', [SubAdminController::class, 'updateDocument']);
            Route::post('/{document}', [SubAdminController::class, 'updateDocument']);
            Route::delete('/{document}', [SubAdminController::class, 'destroyDocument']);
        });

        Route::prefix('users')->group(function () {
            Route::get('/', [SubAdminController::class, 'usersIndex']);
            Route::post('/', [SubAdminController::class, 'storeUser']);
            Route::get('/{user}', [SubAdminController::class, 'showUser']);
            Route::put('/{user}', [SubAdminController::class, 'updateUser']);
            Route::post('/{user}/toggle-status', [SubAdminController::class, 'toggleUserStatus']);
        });

        Route::prefix('franchise')->group(function () {
            Route::get('/applications', [SubAdminController::class, 'franchiseIndex']);
            Route::get('/applications/{application}', [SubAdminController::class, 'showFranchiseApplication']);
        });

        Route::get('/notifications', [SubAdminController::class, 'notifications']);
        Route::post('/notifications/read-all', [SubAdminController::class, 'markAllNotificationsRead']);
        Route::post('/notifications/{id}/read', [SubAdminController::class, 'markNotificationRead']);

        // Daily station QR + scanner helpers
        Route::prefix('attendance')->group(function () {
            Route::get('/station-qr', [AttendanceScanController::class, 'stationQr']);
            Route::post('/station-qr/generate', [AttendanceScanController::class, 'stationQr']);
            Route::post('/station-qr/regenerate', [AttendanceScanController::class, 'regenerateStationQr']);
            Route::get('/roster', [AttendanceScanController::class, 'roster']);
            Route::post('/scan', [AttendanceScanController::class, 'scan']);
            Route::get('/logs', [AttendanceScanController::class, 'logs']);
            Route::get('/today', [AttendanceScanController::class, 'today']);
        });
    });

Route::prefix('secretary')
    ->middleware(['auth:sanctum', 'role:secretary'])
    ->group(function () {
        // Dashboard
        Route::get('/dashboard', [ApiSecretaryDashboardController::class, 'index']);

        // Attendance (self check-in + logs/roster)
        Route::prefix('attendance')->group(function () {
            Route::get('/roster', [AttendanceScanController::class, 'roster']);
            Route::post('/scan', [AttendanceScanController::class, 'scan']);
            Route::get('/logs', [ApiSecretaryDashboardController::class, 'logs']);
            Route::get('/today', [AttendanceScanController::class, 'today']);
        });

        // Instructors + classes + activities
        Route::get('/instructors', [ApiSecretaryInstructorController::class, 'index']);
        Route::post('/instructors', [ApiSecretaryInstructorController::class, 'store']);
        Route::get('/instructors/{instructor}', [ApiSecretaryInstructorController::class, 'show']);
        Route::put('/instructors/{instructor}', [ApiSecretaryInstructorController::class, 'update']);
        Route::post('/instructors/{instructor}/classes', [ApiSecretaryInstructorController::class, 'storeClass']);
        Route::post('/instructors/{instructor}/activities', [ApiSecretaryInstructorController::class, 'storeActivity']);
        Route::put('/instructors/{instructor}/activities/{activity}', [ApiSecretaryInstructorController::class, 'updateActivity']);
        Route::get('/instructors/{instructor}/activities/{activity}', [ApiSecretaryInstructorController::class, 'showActivity']);

        // Instructor performance report
        Route::get('/report', [ApiSecretaryInstructorController::class, 'report']);
        Route::get('/report/export', [ApiSecretaryInstructorController::class, 'exportReport']);

        // Documents
        Route::prefix('documents')->group(function () {
            Route::get('/', [ApiSecretaryDocumentController::class, 'index']);
            Route::get('/meta', [ApiSecretaryDocumentController::class, 'meta']);
            Route::post('/', [ApiSecretaryDocumentController::class, 'store']);
            Route::get('/{document}', [ApiSecretaryDocumentController::class, 'show']);
            Route::delete('/{document}', [ApiSecretaryDocumentController::class, 'destroy']);
            Route::get('/{document}/download', [ApiSecretaryDocumentController::class, 'download']);
            Route::get('/{document}/view', [ApiSecretaryDocumentController::class, 'view']);
        });

        // Instructor file reports (inbox / send / handle / reply)
        Route::prefix('file-reports')->group(function () {
            Route::get('/', [ApiSecretaryFileReportController::class, 'index']);
            Route::get('/instructors', [ApiSecretaryFileReportController::class, 'instructors']);
            Route::post('/', [ApiSecretaryFileReportController::class, 'store']);
            Route::get('/{fileReport}', [ApiSecretaryFileReportController::class, 'show']);
            Route::post('/{fileReport}/handle', [ApiSecretaryFileReportController::class, 'handle']);
            Route::post('/{fileReport}/reply', [ApiSecretaryFileReportController::class, 'reply']);
            Route::get('/{fileReport}/download', [ApiSecretaryFileReportController::class, 'download']);
            Route::get('/{fileReport}/view', [ApiSecretaryFileReportController::class, 'view']);
        });

        // Notifications
        Route::prefix('notifications')->group(function () {
            Route::get('/', [ApiSecretaryNotificationController::class, 'index']);
            Route::get('/recent', [ApiSecretaryNotificationController::class, 'recent']);
            Route::get('/unread-count', [ApiSecretaryNotificationController::class, 'unreadCount']);
            Route::post('/mark-all-read', [ApiSecretaryNotificationController::class, 'markAllRead']);
            Route::delete('/', [ApiSecretaryNotificationController::class, 'clearAll']);
            Route::post('/{id}/read', [ApiSecretaryNotificationController::class, 'markRead']);
            Route::delete('/{id}', [ApiSecretaryNotificationController::class, 'destroy']);
        });

        // All Faculty group chat
        Route::prefix('chat')->group(function () {
            Route::get('/faculty-group', [ChatController::class, 'facultyGroup']);
            Route::get('/groups', [ChatController::class, 'getGroups']);
            Route::get('/messages/group/{groupId}', [ChatController::class, 'getGroupMessages']);
            Route::post('/send', [ChatController::class, 'sendMessage']);
            Route::post('/mark-read', [ChatController::class, 'markAsRead']);
            Route::get('/unread-count', [ChatController::class, 'getUnreadCount']);
        });
    });

// Admin / Super Admin notifications (mobile AppBar bell)
Route::prefix('admin')
    ->middleware(['auth:sanctum', 'role:admin,super_admin'])
    ->group(function () {
        Route::get('/notifications', [AdminNotificationController::class, 'index']);
        Route::get('/notifications/unread-count', [AdminNotificationController::class, 'unreadCount']);
        Route::post('/notifications/read-all', [AdminNotificationController::class, 'markAllRead']);
        Route::post('/notifications/{id}/read', [AdminNotificationController::class, 'markRead']);

        // Own profile (edit + avatar) — admin & super_admin
        Route::get('/profile', [AdminProfileController::class, 'show']);
        Route::put('/profile', [AdminProfileController::class, 'update']);
        Route::post('/profile', [AdminProfileController::class, 'update']); // multipart + _method=PUT
        Route::delete('/profile/avatar', [AdminProfileController::class, 'removeAvatar']);

        // Member post moderation (reports → suspend / remove)
        Route::prefix('posts')->group(function () {
            Route::get('/reports', [AdminPostModerationController::class, 'reports']);
            Route::get('/reported', [AdminPostModerationController::class, 'reportedPosts']);
            Route::post('/reports/{report}/dismiss', [AdminPostModerationController::class, 'dismissReport']);
            Route::post('/contents/{content}/suspend', [AdminPostModerationController::class, 'suspend']);
            Route::post('/contents/{content}/unsuspend', [AdminPostModerationController::class, 'unsuspend']);
            Route::delete('/contents/{content}', [AdminPostModerationController::class, 'destroy']);
        });

        // Daily station QR (admin generates for secretary & instructor check-in) + roster/logs
        Route::prefix('attendance')->group(function () {
            Route::get('/station-qr', [AttendanceScanController::class, 'stationQr']);
            Route::post('/station-qr/generate', [AttendanceScanController::class, 'stationQr']);
            Route::post('/station-qr/regenerate', [AttendanceScanController::class, 'regenerateStationQr']);
            Route::get('/roster', [AttendanceScanController::class, 'roster']);
            Route::get('/logs', [AttendanceScanController::class, 'logs']);
            Route::get('/today', [AttendanceScanController::class, 'today']);
        });
    });

//for franchsing admin hahahaahahsdhqwqewqqe
// Route::prefix('chat')
//     ->middleware(['auth:sanctum', 'role:franchising_admin'])
//     ->group(function () {

//    // Chat endpoints
//     Route::get('/', [ChatController::class, 'index']);
//     Route::get('/contacts', [ChatController::class, 'getContacts']);
//     Route::get('/groups', [ChatController::class, 'getGroups']);
//     Route::get('/unread-count', [ChatController::class, 'getUnreadCount']);
//     Route::get('/search', [ChatController::class, 'searchUsers']);

//     // Message endpoints
//     Route::get('/messages/user/{userId}', [ChatController::class, 'getMessages']);
//     Route::get('/messages/group/{groupId}', [ChatController::class, 'getGroupMessages']);
//     Route::post('/send', [ChatController::class, 'sendMessage']);
//     Route::post('/mark-read', [ChatController::class, 'markAsRead']);
//     Route::delete('/message/{messageId}', [ChatController::class, 'deleteMessage']);
//     Route::post('/upload', [ChatController::class, 'uploadFile']);

//     // Group management
//     Route::post('/group', [ChatController::class, 'createGroup']);
//     Route::post('/group/{groupId}/members', [ChatController::class, 'addGroupMembers']);
//     Route::delete('/group/{groupId}/member/{memberId}', [ChatController::class, 'removeGroupMember']);
//     Route::post('/group/{groupId}/leave', [ChatController::class, 'leaveGroup']);
// });


// //for wORKING uSER HASDASDAS
// Route::prefix('chat')
//     ->middleware(['auth:sanctum', 'role:working'])
//     ->group(function () {



//        Route::post('/chat/send', [ChatController::class, 'sendMessage'])->name('chat.send');
// Route::get('/working/chat', [ChatController::class, 'WorkingIndex'])->name('chat');
//    // Chat endpoints
//     Route::get('/', [ChatController::class, 'index']);
//     Route::get('/contacts', [ChatController::class, 'getContacts']);
//     Route::get('/groups', [ChatController::class, 'getGroups']);
//     Route::get('/unread-count', [ChatController::class, 'getUnreadCount']);
//     Route::get('/search', [ChatController::class, 'searchUsers']);

//     // Message endpoints
//     Route::get('/messages/user/{userId}', [ChatController::class, 'getMessages']);
//     Route::get('/messages/group/{groupId}', [ChatController::class, 'getGroupMessages']);
//     Route::post('/send', [ChatController::class, 'sendMessage']);
//     Route::post('/mark-read', [ChatController::class, 'markAsRead']);
//     Route::delete('/message/{messageId}', [ChatController::class, 'deleteMessage']);
//     Route::post('/upload', [ChatController::class, 'uploadFile']);

//     // Group management
//     Route::post('/group', [ChatController::class, 'createGroup']);
//     Route::post('/group/{groupId}/members', [ChatController::class, 'addGroupMembers']);
//     Route::delete('/group/{groupId}/member/{memberId}', [ChatController::class, 'removeGroupMember']);
//     Route::post('/group/{groupId}/leave', [ChatController::class, 'leaveGroup']);
// });






// //for Instructor  HASDASDAS
// Route::prefix('chat')
//     ->middleware(['auth:sanctum', 'role:instructor_admin'])
//     ->group(function () {



//        Route::post('/chat/send', [ChatController::class, 'sendMessage'])->name('chat.send');
// Route::get('/Instructor/chat', [ChatController::class, 'InstructorIndex'])->name('chat');
//    // Chat endpoints
//     Route::get('/', [ChatController::class, 'index']);
//     Route::get('/contacts', [ChatController::class, 'getContacts']);
//     Route::get('/groups', [ChatController::class, 'getGroups']);
//     Route::get('/unread-count', [ChatController::class, 'getUnreadCount']);
//     Route::get('/search', [ChatController::class, 'searchUsers']);

//     // Message endpoints
//     Route::get('/messages/user/{userId}', [ChatController::class, 'getMessages']);
//     Route::get('/messages/group/{groupId}', [ChatController::class, 'getGroupMessages']);
//     Route::post('/send', [ChatController::class, 'sendMessage']);
//     Route::post('/mark-read', [ChatController::class, 'markAsRead']);
//     Route::delete('/message/{messageId}', [ChatController::class, 'deleteMessage']);
//     Route::post('/upload', [ChatController::class, 'uploadFile']);

//     // Group management
//     Route::post('/group', [ChatController::class, 'createGroup']);
//     Route::post('/group/{groupId}/members', [ChatController::class, 'addGroupMembers']);
//     Route::delete('/group/{groupId}/member/{memberId}', [ChatController::class, 'removeGroupMember']);
//     Route::post('/group/{groupId}/leave', [ChatController::class, 'leaveGroup']);
// });



// //for Super Admin/ Dean  HASDASDAS
// Route::prefix('chat')
//     ->middleware(['auth:sanctum', 'role:super_admin'])
//     ->group(function () {



//        Route::post('/chat/send', [ChatController::class, 'sendMessage'])->name('chat.send');
// Route::get('/Dean/chat', [ChatController::class, 'AdminIndex'])->name('chat');
//    // Chat endpoints
//     Route::get('/', [ChatController::class, 'index']);
//     Route::get('/contacts', [ChatController::class, 'getContacts']);
//     Route::get('/groups', [ChatController::class, 'getGroups']);
//     Route::get('/unread-count', [ChatController::class, 'getUnreadCount']);
//     Route::get('/search', [ChatController::class, 'searchUsers']);

//     // Message endpoints
//     Route::get('/messages/user/{userId}', [ChatController::class, 'getMessages']);
//     Route::get('/messages/group/{groupId}', [ChatController::class, 'getGroupMessages']);
//     Route::post('/send', [ChatController::class, 'sendMessage']);
//     Route::post('/mark-read', [ChatController::class, 'markAsRead']);
//     Route::delete('/message/{messageId}', [ChatController::class, 'deleteMessage']);
//     Route::post('/upload', [ChatController::class, 'uploadFile']);

//     // Group management
//     Route::post('/group', [ChatController::class, 'createGroup']);
//     Route::post('/group/{groupId}/members', [ChatController::class, 'addGroupMembers']);
//     Route::delete('/group/{groupId}/member/{memberId}', [ChatController::class, 'removeGroupMember']);
//     Route::post('/group/{groupId}/leave', [ChatController::class, 'leaveGroup']);
// });


//new

Route::prefix('chat')
    ->middleware(['auth:sanctum'])
    ->group(function () {

        // Chat index (role-aware response handled inside the controller)
        Route::get('/', [ChatController::class, 'index']);

        // Contacts & groups
        Route::get('/contacts', [ChatController::class, 'getContacts']);
        Route::get('/groups',   [ChatController::class, 'getGroups']);
        Route::get('/faculty-group', [ChatController::class, 'facultyGroup']);
        Route::get('/groups/{groupId}', [ChatController::class, 'showGroup']);
        Route::get('/permissions', [ChatController::class, 'permissions']);
        Route::get('/group/eligible-members', [ChatController::class, 'eligibleGroupMembers']);

        // Unread count & search
        Route::get('/unread-count', [ChatController::class, 'getUnreadCount']);
        Route::get('/search',       [ChatController::class, 'searchUsers']);

        // Messages
        Route::get('/messages/user/{userId}',   [ChatController::class, 'getMessages']);
        Route::get('/messages/group/{groupId}', [ChatController::class, 'getGroupMessages']);
        Route::post('/send',                    [ChatController::class, 'sendMessage']);
        Route::post('/send-image',              [ChatController::class, 'sendImage']);
        Route::post('/send-link',               [ChatController::class, 'sendLink']);
        Route::post('/mark-read',               [ChatController::class, 'markAsRead']);
        Route::delete('/message/{messageId}',   [ChatController::class, 'deleteMessage']);
        Route::post('/upload',                  [ChatController::class, 'uploadFile']);

        // Group management
        Route::post('/group',                                       [ChatController::class, 'createGroup']);
        Route::post('/group/{groupId}/members',                     [ChatController::class, 'addGroupMembers']);
        Route::get('/group/{groupId}/eligible-members',             [ChatController::class, 'eligibleGroupMembers']);
        Route::delete('/group/{groupId}/member/{memberId}',         [ChatController::class, 'removeGroupMember']);
        Route::post('/group/{groupId}/leave',                       [ChatController::class, 'leaveGroup']);
    });




    //gguest o boi HAHAH
    Route::prefix('guest')->group(function () {
    // Document endpoints
    Route::get('/documents', [GuestApiController::class, 'documents']);
    Route::get('/documents/{document}', [GuestApiController::class, 'showDocument']);
    Route::get('/documents/{document}/download', [GuestApiController::class, 'downloadDocument']);
    Route::get('/documents/{document}/view', [GuestApiController::class, 'viewDocument']);
    Route::post('/documents/{document}/verify-password', [GuestApiController::class, 'verifyDocumentPassword']);

    Route::get('/documents/{id}/download', [GuestApiController::class, 'download'])
        ->name('documents.download');
    // Content endpoints
    Route::get('/contents', [GuestApiController::class, 'contents']);
    Route::get('/contents/{content}', [GuestApiController::class, 'showContent']);
    Route::get('/contents/{content}/download', [GuestApiController::class, 'downloadContent']);

    // Notification endpoints
    Route::get('/notifications', [GuestApiController::class, 'notifications']);
    Route::get('/notifications/{id}', [GuestApiController::class, 'showNotification']);

    // Authenticated endpoints (require auth:sanctum)
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/modules', [MemberModuleApiController::class, 'index']);
        Route::get('/modules/{module}', [MemberModuleApiController::class, 'show'])->whereNumber('module');
        Route::get('/modules/{module}/attachments/{attachmentId}/download', [MemberModuleApiController::class, 'downloadAttachment'])->whereNumber('module');
        Route::get('/my-downloads', [GuestApiController::class, 'myDownloads']);
        Route::get('/my-views', [GuestApiController::class, 'myViews']);
        Route::put('/notifications/{id}/read', [GuestApiController::class, 'markNotificationRead']);
        Route::put('/notifications/read-all', [GuestApiController::class, 'markAllNotificationsRead']);
        Route::delete('/notifications', [GuestApiController::class, 'clearAllNotifications']);
        Route::post('/contents/{content}/like', [ContentEngagementController::class, 'toggleLike']);
        Route::get('/contents/{content}/comments', [ContentEngagementController::class, 'indexComments']);
        Route::post('/contents/{content}/comments', [ContentEngagementController::class, 'storeComment']);
        Route::delete('/contents/comments/{comment}', [ContentEngagementController::class, 'destroyComment']);
        Route::post('/contents/{content}/repost', [MemberRepostController::class, 'toggleContent']);
        Route::post('/contents/{content}/report', [PostReportController::class, 'store']);

        // Paid event registration + engagement
        Route::get('/events', [EventRegistrationController::class, 'eventsIndex']);
        Route::get('/events/my-registrations', [EventRegistrationController::class, 'myRegistrations']);
        Route::delete('/events/comments/{comment}', [EventEngagementController::class, 'destroyComment']);
        Route::get('/events/{event}', [EventRegistrationController::class, 'showEvent']);
        Route::post('/events/{event}/apply', [EventRegistrationController::class, 'apply']);
        Route::get('/events/{event}/ticket', [EventRegistrationController::class, 'myTicket']);
        Route::post('/events/{event}/like', [EventEngagementController::class, 'toggleLike']);
        Route::get('/events/{event}/comments', [EventEngagementController::class, 'indexComments']);
        Route::post('/events/{event}/comments', [EventEngagementController::class, 'storeComment']);
        Route::post('/events/{event}/repost', [MemberRepostController::class, 'toggleEvent']);

        Route::delete('/documents/comments/{comment}', [DocumentEngagementController::class, 'destroyComment']);
        Route::post('/documents/{document}/like', [DocumentEngagementController::class, 'toggleLike']);
        Route::get('/documents/{document}/comments', [DocumentEngagementController::class, 'indexComments']);
        Route::post('/documents/{document}/comments', [DocumentEngagementController::class, 'storeComment']);

        Route::middleware('role:guest')->group(function () {
            Route::post('/franchise/events/{event}/request', [FranchiseApplicationController::class, 'requestApply']);
            Route::post('/franchise/apply', [FranchiseApplicationController::class, 'apply']);
            Route::get('/franchise/status', [FranchiseApplicationController::class, 'status']);
            Route::delete('/franchise/{id}', [FranchiseApplicationController::class, 'cancel']);

            Route::get('/members/{user}', [MemberPublicProfileController::class, 'show'])->whereNumber('user');

            Route::get('/posts', [MemberPostController::class, 'index']);
            Route::get('/posts/contents', [MemberPostController::class, 'contents']);
            Route::post('/posts/contents', [MemberPostController::class, 'storeContent']);
            Route::get('/posts/contents/{content}', [MemberPostController::class, 'showContent']);
            Route::post('/posts/contents/{content}/report', [PostReportController::class, 'store']);
            Route::match(['put', 'post'], '/posts/contents/{content}', [MemberPostController::class, 'updateContent']);
            Route::delete('/posts/contents/{content}', [MemberPostController::class, 'destroyContent']);
            Route::get('/posts/events', [MemberPostController::class, 'events']);
            Route::post('/posts/events', [MemberPostController::class, 'storeEvent']);
            Route::get('/posts/events/{event}', [MemberPostController::class, 'showEvent']);
            Route::match(['put', 'post'], '/posts/events/{event}', [MemberPostController::class, 'updateEvent']);
            Route::delete('/posts/events/{event}', [MemberPostController::class, 'destroyEvent']);
        });
    });

    // Dashboard & search
    Route::get('/dashboard', [GuestApiController::class, 'dashboard']);
    Route::get('/search', [GuestApiController::class, 'search']);
});
