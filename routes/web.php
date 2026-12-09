<?php

use Illuminate\Support\Facades\Route;

use App\Http\Livewire\Auth\ForgotPassword;
use App\Http\Livewire\Auth\ResetPassword;
use App\Http\Livewire\Auth\Register;
use App\Http\Livewire\Auth\Login;
use App\Http\Livewire\Dashboard;
use App\Http\Livewire\Billing;
use App\Http\Livewire\Tables;
use App\Http\Livewire\StaticSignIn;
use App\Http\Livewire\StaticSignUp;
use App\Http\Livewire\Rtl;

use App\Http\Livewire\LaravelExamples\UserManagement;
use App\Http\Livewire\VirtualReality;
use Illuminate\Http\Request;
use App\Http\Controllers\SuperAdminController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\Instructor\InstructorDashboardController;
use App\Http\Controllers\Instructor\InstructorGuestModeController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\Admin\DailyAttendanceQrController;
use App\Http\Controllers\Secretary\SecretaryDashboardController;
use App\Http\Controllers\Secretary\SecretaryDocumentController;
use App\Http\Controllers\Secretary\SecretaryFileReportController;
use App\Http\Controllers\Secretary\SecretaryNotificationController;
use App\Http\Controllers\Instructor\InstructorFileReportController;
use App\Http\Controllers\Admin\DocumentManagementController;
use App\Http\Controllers\Student\StudentDashboardController;
use App\Http\Controllers\Student\StudentClassController;
use App\Http\Controllers\Instructor\ActivityController;
use App\Http\Controllers\Instructor\ModuleController as InstructorModuleController;
use App\Http\Controllers\Instructor\GradesController;
use App\Http\Controllers\Student\StudentActivityController;
use App\Http\Controllers\Student\ModuleController as StudentModuleController;
use App\Http\Controllers\SubAdminController;
use App\Http\Controllers\SubAdminContentController;
use App\Http\Controllers\FranchisingAdminController;
use App\Http\Controllers\WorkingController;
use App\Http\Controllers\MemberSubmissionController;
use App\Http\Controllers\MemberRepostController;
use App\Http\Controllers\ContentEngagementController;
use App\Http\Controllers\EventEngagementController;
use App\Http\Controllers\DocumentEngagementController;
use App\Http\Controllers\UserAnnouncementController;
use App\Http\Controllers\NonWorkingController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\StudentGradesController;
use App\Http\Controllers\Instructor\ProfileController as InstructorProfileController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportsController;
use App\Http\Controllers\GuestController;
use App\Http\Controllers\StorageFileController;
use App\Http\Controllers\EventRegistrationController;

/*
|--------------------------------------------------------------------------
| Public uploaded files (works even when public/storage symlink is broken)
|--------------------------------------------------------------------------
*/
Route::get('/media/{path}', [StorageFileController::class, 'show'])
    ->where('path', '.*')
    ->name('media.show');

// Fallback for older /storage/... links when the symlink cannot serve the file.
Route::get('/storage/{path}', [StorageFileController::class, 'show'])
    ->where('path', '.*')
    ->name('storage.show');

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/', function () {
    return redirect('/welcome');
});

Route::get('/welcome', function () {
    $upcomingEvents = \App\Models\Event::where('status', 'approved')
        ->latest('event_date')
        ->take(5)
        ->get();

    $recentAds = \App\Models\Content::where('status', 'approved')
        ->with('creator')
        ->latest()
        ->take(6)
        ->get();

    return view('landing', compact('upcomingEvents', 'recentAds'));
})->name('welcome');

// Public Android APK download (sideload only — not listed on Play Store)
Route::get('/download/android', App\Http\Controllers\AppDownloadController::class)
    ->name('app.download');

Route::middleware('guest')->group(function () {
    Route::get('/register', Register::class)->name('register');
    Route::get('/login', Login::class)->name('login');
    // Remove this line if you added it:
    // Route::post('/login', [App\Http\Controllers\Auth\LoginController::class, 'login'])->name('login.post');

    Route::get('/login/forgot-password', ForgotPassword::class)->name('forgot-password');
    Route::get('/reset-password/{id}', ResetPassword::class)->name('reset-password')->middleware('signed');
});

Route::middleware(['auth', 'role:super_admin,admin'])->group(function () {

    Route::get('/dashboard', function () {
        if (auth()->user()?->role === 'super_admin') {
            return redirect()->route('super-admin.dashboard');
        }

        return redirect()->route('admin.dashboard');
    })->name('dashboard');
    Route::get('/billing', Billing::class)->name('billing');
    Route::get('/profile', [SuperAdminController::class, 'myProfile'])->name('profile');
    Route::put('/profile', [SuperAdminController::class, 'updateMyProfile'])->name('profile.update');
    Route::put('/profile/password', [SuperAdminController::class, 'changeMyPassword'])->name('profile.password');
    Route::delete('/profile/avatar', [SuperAdminController::class, 'removeMyAvatar'])->name('profile.avatar.remove');
    Route::get('/tables', Tables::class)->name('tables');
    Route::get('/rtl', Rtl::class)->name('rtl');
    Route::get('/virtual-reality', VirtualReality::class)->name('virtual-reality');
    Route::get('/user-profile', fn () => redirect()->route('profile'))->name('user-profile');
    Route::get('/user-management', UserManagement::class)->name('user-management');


    //chat Message Receives Super Admin hhaaha
    // Route::get('/chat', [ChatController::class, 'chatIndex'])->name('superadmin.chat.index');


});
Route::middleware(['auth', 'role:super_admin,admin'])->prefix('superadmin')->name('superadmin.')->group(function () {
     // ================= CHAT ROUTES =================
    Route::prefix('chat')->name('chat.')->group(function () {

        // Main chat interface - THIS IS THE IMPORTANT ROUTE
        Route::get('/', [SuperAdminController::class, 'chatIndex'])->name('index'); // This creates superadmin.chat.index

        // API endpoints for chat functionality
        Route::get('/contacts', [SuperAdminController::class, 'getChatContacts'])->name('contacts');
        Route::get('/users/available', [SuperAdminController::class, 'getAvailableUsers'])->name('users.available');
        Route::get('/users/search', [SuperAdminController::class, 'searchUsers'])->name('users.search');

        // Private messages
        Route::get('/messages/{userId}', [SuperAdminController::class, 'getMessages'])->name('messages');
        Route::post('/send', [SuperAdminController::class, 'sendMessage'])->name('send');
        Route::delete('/messages/{messageId}', [SuperAdminController::class, 'deleteMessage'])->name('delete');
        Route::post('/messages/mark-read', [SuperAdminController::class, 'markMessagesAsRead'])->name('mark-read');

        // Group messages
        Route::get('/groups/{groupId}/messages', [SuperAdminController::class, 'getGroupMessages'])->name('groups.messages');
        Route::post('/groups/create', [SuperAdminController::class, 'createChatGroup'])->name('groups.create');

        // Unread count
        Route::get('/unread-count', [SuperAdminController::class, 'getUnreadMessageCount'])->name('unread-count');

        // Block user
        Route::post('/block', [SuperAdminController::class, 'blockUser'])->name('block');

        // Clear chat
        Route::post('/clear', [SuperAdminController::class, 'clearChat'])->name('clear');
    });
});

Route::middleware(['auth'])->group(function () {
    Route::get('/super-admin/dashboard', [SuperAdminController::class, 'dashboard'])->name('super-admin.dashboard')->middleware('role:super_admin');
    Route::get('/admin/dashboard', Dashboard::class)->name('admin.dashboard')->middleware('role:admin');

    Route::prefix('account')->name('account.')->group(function () {
        Route::get('/profile', [ProfileController::class, 'settings'])->name('profile');
        Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::put('/password', [ProfileController::class, 'changePassword'])->name('password.update');
        Route::delete('/avatar', [ProfileController::class, 'removeImage'])->name('avatar.remove');
    });
});
Route::middleware(['auth', 'role:super_admin,admin'])->prefix('superadmin')->group(function () {
    Route::get('/pending-users', [SuperAdminController::class, 'pendingUsers'])
        ->name('superadmin.pending-users');
});

Route::middleware(['auth', 'role:super_admin,admin'])->prefix('superadmin')->group(function () {

    // View all users

    Route::get('/users', [SuperAdminController::class, 'allUsers'])->name('superadmin.all-users');

    // Add user (optional form/page or modal)
    Route::get('/users/create', [SuperAdminController::class, 'createUser'])->name('superadmin.add-user');
    Route::post('/users', [SuperAdminController::class, 'storeUser'])->name('superadmin.store-user');

    // Static paths must be registered before /users/{user} or "filter"/"search" become user ids (404).
    Route::get('/users/search', [SuperAdminController::class, 'search'])->name('superadmin.users.search');
    Route::get('/users/filter', [SuperAdminController::class, 'filterByRole'])->name('superadmin.users.filter');

    // Edit user role (form POST is registered below as superadmin.assign-role)
     Route::get('/users/{user}/edit-role', [SuperAdminController::class, 'editRole'])->name('superadmin.edit-role')->whereNumber('user');

    // Archive users
    Route::get('/users-archive', [SuperAdminController::class, 'archivedUsers'])->name('superadmin.users.archive');
    Route::post('/users-archive/settings', [SuperAdminController::class, 'updateArchiveSettings'])->name('superadmin.users.archive.settings');
    Route::post('/users/{user}/restore-archive', [SuperAdminController::class, 'restoreArchivedUser'])->name('superadmin.users.restore')->whereNumber('user');
    Route::delete('/users/{user}/permanent', [SuperAdminController::class, 'permanentlyDeleteArchivedUser'])->name('superadmin.users.permanent-delete')->whereNumber('user');

    // Archive user (replaces delete)
    Route::delete('/users/{user}', [SuperAdminController::class, 'deleteUser'])->name('superadmin.delete-user')->whereNumber('user');
    Route::delete('/users/{user}/archive', [SuperAdminController::class, 'archiveUser'])->name('superadmin.user.destroy')->whereNumber('user');

       Route::get('/users/{user}/edit', [SuperAdminController::class, 'editUser'])->name('superadmin.user.edit')->whereNumber('user');

    // Update user
    Route::put('/users/{user}', [SuperAdminController::class, 'updateUser'])->name('superadmin.user.update')->whereNumber('user');


        Route::get('/user/{user}/profile', [SuperAdminController::class, 'showUserProfile'])->name('superadmin.user.profile')->whereNumber('user');
            Route::get('/users/{user}', [SuperAdminController::class, 'showUser'])->name('superadmin.users.show')->whereNumber('user');
    Route::get('/user/{user}/profile/edit', [SuperAdminController::class, 'editUserProfile'])->name('superadmin.user.profile.edit')->whereNumber('user');
    Route::put('/user/{user}/profile/update', [SuperAdminController::class, 'updateUserProfile'])->name('superadmin.user.profile.update')->whereNumber('user');
    Route::post('/user/{user}/toggle-status', [SuperAdminController::class, 'toggleUserStatus'])->name('superadmin.user.toggle-status')->whereNumber('user');
    Route::post('/user/{user}/send-reset-password', [SuperAdminController::class, 'sendPasswordReset'])->name('superadmin.user.send-reset')->whereNumber('user');

       Route::get('/users/{user}/delete', [SuperAdminController::class, 'showDeleteConfirmation'])->name('user-management.delete.confirm')->whereNumber('user');

    // Archive user with POST
    Route::post('/users/{user}/delete', [SuperAdminController::class, 'destroy'])->name('user-management.destroy.post')->whereNumber('user');

    // Archive user with DELETE method (RESTful)
    Route::delete('/users/{user}', [SuperAdminController::class, 'destroy'])->name('user-management.destroy')->whereNumber('user');

    Route::get('/search', [SuperAdminController::class, 'globalSearch'])->name('superadmin.search');

    Route::get('/android-app', [SuperAdminController::class, 'androidApp'])->name('superadmin.android-app');
    Route::post('/android-app', [SuperAdminController::class, 'publishAndroidApp'])->name('superadmin.android-app.publish');
    Route::post('/android-app/from-path', [SuperAdminController::class, 'publishAndroidAppFromPath'])->name('superadmin.android-app.from-path');
    Route::delete('/android-app', [SuperAdminController::class, 'removeAndroidApp'])->name('superadmin.android-app.remove');

    Route::get('/settings', [SuperAdminController::class, 'mailSettings'])->name('superadmin.settings');
    Route::post('/settings/mail', [SuperAdminController::class, 'updateMailSettings'])->name('superadmin.settings.mail');

    Route::prefix('academic')->name('superadmin.academic.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\AcademicYearController::class, 'index'])->name('index');
        Route::get('/classes', [\App\Http\Controllers\Admin\AcademicYearController::class, 'classes'])->name('classes');
        Route::post('/years', [\App\Http\Controllers\Admin\AcademicYearController::class, 'storeYear'])->name('years.store');
        Route::put('/years/{academicYear}', [\App\Http\Controllers\Admin\AcademicYearController::class, 'updateYear'])->name('years.update');
        Route::post('/years/{academicYear}/semesters', [\App\Http\Controllers\Admin\AcademicYearController::class, 'storeSemester'])->name('semesters.store');
        Route::put('/semesters/{academicSemester}', [\App\Http\Controllers\Admin\AcademicYearController::class, 'updateSemester'])->name('semesters.update');
        Route::get('/instructors', [\App\Http\Controllers\Admin\AcademicYearController::class, 'instructors'])->name('instructors');
        Route::get('/instructors/{user}', [\App\Http\Controllers\Admin\AcademicYearController::class, 'instructorShow'])->name('instructors.show')->whereNumber('user');
        Route::get('/years/{academicYear}/semesters.json', [\App\Http\Controllers\Admin\AcademicYearController::class, 'semestersJson'])->name('years.semesters');
    });

    Route::prefix('documents')->name('superadmin.documents.')->group(function () {
        Route::get('/', [DocumentManagementController::class, 'index'])->name('index');
        Route::get('/create', [DocumentManagementController::class, 'create'])->name('create');
        Route::post('/', [DocumentManagementController::class, 'store'])->name('store');
        Route::get('/{document}', [DocumentManagementController::class, 'show'])->name('show');
        Route::get('/{document}/edit', [DocumentManagementController::class, 'edit'])->name('edit');
        Route::put('/{document}', [DocumentManagementController::class, 'update'])->name('update');
        Route::delete('/{document}', [DocumentManagementController::class, 'destroy'])->name('destroy');
        Route::get('/{document}/download', [DocumentManagementController::class, 'download'])->name('download');
        Route::get('/{document}/view', [DocumentManagementController::class, 'view'])->name('view');
        Route::post('/{document}/toggle-status', [DocumentManagementController::class, 'toggleStatus'])->name('toggle-status');
        Route::post('/{document}/toggle-featured', [DocumentManagementController::class, 'toggleFeatured'])->name('toggle-featured');
    });
});

Route::middleware(['auth', 'role:super_admin,admin'])->prefix('superadmin')->group(function () {
    Route::get('/events/create', [SuperAdminController::class, 'createEvent'])->name('superadmin.events.create');
    Route::post('/events', [SuperAdminController::class, 'storeEvent'])->name('superadmin.events.store');
    Route::get('/events/post', [SuperAdminController::class, 'eventsToPost'])->name('superadmin.events.post');
    Route::get('/events/members', [SuperAdminController::class, 'eventMembers'])->name('superadmin.events.members');
    Route::post('/events/{event}/post', [SuperAdminController::class, 'postEvent'])->name('superadmin.events.post.store');
    Route::post('/events/{event}/reject', [SuperAdminController::class, 'rejectEvent'])->name('superadmin.events.reject');
    Route::get('/events/{event}/members', [SuperAdminController::class, 'eventMemberShow'])->name('superadmin.events.members.show');
    Route::post('/events/{event}/members/{registration}/approve', [SuperAdminController::class, 'approveEventMember'])->name('superadmin.events.members.approve');
    Route::post('/events/{event}/members/{registration}/reject', [SuperAdminController::class, 'rejectEventMember'])->name('superadmin.events.members.reject');
    Route::post('/events/{event}/members/{registration}/remove', [SuperAdminController::class, 'removeEventMember'])->name('superadmin.events.members.remove');
    Route::get('/events/{event}', [SuperAdminController::class, 'showEvent'])->name('superadmin.events.show');
    Route::get('/events/{event}/edit', [SuperAdminController::class, 'editEvent'])->name('superadmin.events.edit');
    Route::put('/events/{event}', [SuperAdminController::class, 'updateEvent'])->name('superadmin.events.update');
    Route::delete('/events/{event}', [SuperAdminController::class, 'deleteEvent'])->name('superadmin.events.destroy');
    Route::get('/content/pending', [SuperAdminController::class, 'pendingContent'])->name('superadmin.content.pending');
    Route::post('/content/{content}/approve', [SuperAdminController::class, 'approveContent'])->name('superadmin.content.approve');
    Route::post('/content/{content}/reject', [SuperAdminController::class, 'rejectContent'])->name('superadmin.content.reject');
    Route::delete('/content/{content}', [SuperAdminController::class, 'deleteContent'])->name('superadmin.content.destroy');
    Route::get('/content/{content}', [SuperAdminController::class, 'showContent'])->name('superadmin.content.show');

    Route::get('/franchise/requests', [SuperAdminController::class, 'applyRequests'])->name('superadmin.franchise.requests');
    Route::post('/franchise/requests/{applyRequest}', [SuperAdminController::class, 'updateApplyRequest'])->name('superadmin.franchise.requests.update');
    Route::get('/franchise/applications', [SuperAdminController::class, 'franchiseApplications'])->name('superadmin.franchise.applications');
    Route::get('/franchise/applications/{application}', [SuperAdminController::class, 'showFranchiseApplication'])->name('superadmin.franchise.show');
    Route::post('/franchise/applications/{application}/start-review', [SuperAdminController::class, 'startFranchiseReview'])->name('superadmin.franchise.start-review');
    Route::post('/franchise/applications/{application}/approve', [SuperAdminController::class, 'approveFranchiseApplication'])->name('superadmin.franchise.approve');
    Route::post('/franchise/applications/{application}/activate', [SuperAdminController::class, 'activateBusinessAccount'])->name('superadmin.franchise.activate');
    Route::post('/franchise/applications/{application}/reject', [SuperAdminController::class, 'rejectFranchiseApplication'])->name('superadmin.franchise.reject');
    Route::post('/franchise/applications/{application}/request-more-info', [SuperAdminController::class, 'requestFranchiseMoreInfo'])->name('superadmin.franchise.request-more-info');
    Route::get('/franchise/applications/{application}/document/{documentType}', [SuperAdminController::class, 'viewFranchiseDocument'])->name('superadmin.franchise.view-document');
    Route::get('/franchise/applications/{application}/document/{documentType}/download', [SuperAdminController::class, 'downloadFranchiseDocument'])->name('superadmin.franchise.download-document');
});


Route::middleware('auth')->group(function () {
    Route::get('/users', [UserController::class, 'index']);
});

Route::post('/logout', function () {
    Auth::logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();
    return redirect('/login');
})->name('logout');

Route::middleware(['auth', 'role:instructor_admin'])
    ->get('/instructor/dashboard', [InstructorDashboardController::class, 'index'])
    ->name('instructor.dashboard');

Route::middleware(['auth', 'role:instructor_admin'])->group(function () {
    Route::post('/instructor/dashboard/notify-missing', [InstructorDashboardController::class, 'notifyAllMissingSubmissions'])
        ->name('instructor.dashboard.notify-missing-all');
    Route::post('/instructor/activities/{activity}/notify-missing', [InstructorDashboardController::class, 'notifyMissingSubmissions'])
        ->name('instructor.activities.notify-missing');
});



Route::middleware(['auth', 'role:super_admin,admin,sub_admin,secretary,instructor_admin,cbma_student'])->group(function () {
    Route::get('attendance/scanner', [AttendanceController::class, 'scannerPage'])
        ->name('attendance.scanner');

    // Handle QR code detection (AJAX POST)
    Route::post('attendance/scan-qr', [AttendanceController::class, 'scanQr'])
        ->name('attendance.scan');
});

Route::middleware(['auth', 'role:admin,super_admin,sub_admin,instructor_admin'])
    ->get('/attendance/logs', [AttendanceController::class, 'logs'])
    ->name('attendance.logs');

$attendanceQrRoutes = function () {
    Route::get('/attendance-qr', [DailyAttendanceQrController::class, 'show'])
        ->name('attendance-qr');
    Route::get('/attendance-qr/groups/{group}', [DailyAttendanceQrController::class, 'showGroup'])
        ->name('attendance-qr.group')
        ->where('group', 'instructors|students|sub_admins|secretaries');
    Route::post('/attendance-qr/generate', [DailyAttendanceQrController::class, 'generate'])
        ->name('attendance-qr.generate');
    Route::post('/attendance-qr/regenerate', [DailyAttendanceQrController::class, 'regenerate'])
        ->name('attendance-qr.regenerate');
};

// Admin — generate daily station QR for secretary & instructor check-in
Route::middleware(['auth', 'role:admin'])->prefix('superadmin')->name('superadmin.')->group($attendanceQrRoutes);

// Sub-admin aliases (same scanner under /subadmin)
Route::middleware(['auth', 'role:sub_admin'])->prefix('subadmin')->name('subadmin.')->group(function () use ($attendanceQrRoutes) {
    Route::get('/attendance/scanner', [AttendanceController::class, 'scannerPage'])
        ->name('attendance.scanner');
    Route::post('/attendance/scan-qr', [AttendanceController::class, 'scanQr'])
        ->name('attendance.scan');
    Route::get('/attendance/logs', [AttendanceController::class, 'logs'])
        ->name('attendance.logs');

    $attendanceQrRoutes();
});

Route::middleware(['auth', 'role:secretary'])->prefix('secretary')->name('secretary.')->group(function () {
    Route::get('/dashboard', [SecretaryDashboardController::class, 'index'])->name('dashboard');
    Route::get('/attendance/logs', [SecretaryDashboardController::class, 'logs'])->name('attendance.logs');

    Route::get('/instructors', [\App\Http\Controllers\Secretary\SecretaryInstructorController::class, 'index'])->name('instructors.index');
    Route::post('/instructors', [\App\Http\Controllers\Secretary\SecretaryInstructorController::class, 'store'])->name('instructors.store');
    Route::get('/instructors/{instructor}', [\App\Http\Controllers\Secretary\SecretaryInstructorController::class, 'show'])->name('instructors.show');
    Route::put('/instructors/{instructor}', [\App\Http\Controllers\Secretary\SecretaryInstructorController::class, 'update'])->name('instructors.update');
    Route::post('/instructors/{instructor}/classes', [\App\Http\Controllers\Secretary\SecretaryInstructorController::class, 'storeClass'])->name('instructors.classes.store');
    Route::post('/instructors/{instructor}/activities', [\App\Http\Controllers\Secretary\SecretaryInstructorController::class, 'storeActivity'])->name('instructors.activities.store');
    Route::put('/instructors/{instructor}/activities/{activity}', [\App\Http\Controllers\Secretary\SecretaryInstructorController::class, 'updateActivity'])->name('instructors.activities.update');
    Route::get('/instructors/{instructor}/activities/{activity}', [\App\Http\Controllers\Secretary\SecretaryInstructorController::class, 'showActivity'])->name('instructors.activities.show');

    Route::get('/report', [\App\Http\Controllers\Secretary\SecretaryInstructorController::class, 'report'])->name('report');
    Route::get('/report/export', [\App\Http\Controllers\Secretary\SecretaryInstructorController::class, 'exportReport'])->name('report.export');

    Route::prefix('documents')->name('documents.')->group(function () {
        Route::get('/', [SecretaryDocumentController::class, 'index'])->name('index');
        Route::get('/create', [SecretaryDocumentController::class, 'create'])->name('create');
        Route::post('/', [SecretaryDocumentController::class, 'store'])->name('store');
        Route::get('/{document}', [SecretaryDocumentController::class, 'show'])->name('show');
        Route::delete('/{document}', [SecretaryDocumentController::class, 'destroy'])->name('destroy');
        Route::get('/{document}/download', [SecretaryDocumentController::class, 'download'])->name('download');
        Route::get('/{document}/view', [SecretaryDocumentController::class, 'view'])->name('view');
    });

    Route::prefix('file-reports')->name('file-reports.')->group(function () {
        Route::get('/', [SecretaryFileReportController::class, 'index'])->name('index');
        Route::get('/create', [SecretaryFileReportController::class, 'create'])->name('create');
        Route::post('/', [SecretaryFileReportController::class, 'store'])->name('store');
        Route::get('/{fileReport}', [SecretaryFileReportController::class, 'show'])->name('show');
        Route::post('/{fileReport}/handle', [SecretaryFileReportController::class, 'handle'])->name('handle');
        Route::post('/{fileReport}/reply', [SecretaryFileReportController::class, 'reply'])->name('reply');
        Route::get('/{fileReport}/download', [SecretaryFileReportController::class, 'download'])->name('download');
        Route::get('/{fileReport}/view', [SecretaryFileReportController::class, 'view'])->name('view');
    });

    Route::prefix('notifications')->name('notifications.')->group(function () {
        Route::get('/', [SecretaryNotificationController::class, 'index'])->name('index');
        Route::get('/recent', [SecretaryNotificationController::class, 'recent'])->name('recent');
        Route::get('/unread-count', [SecretaryNotificationController::class, 'unreadCount'])->name('unread-count');
        Route::post('/mark-all-read', [SecretaryNotificationController::class, 'markAllRead'])->name('mark-all-read');
        Route::delete('/clear-all', [SecretaryNotificationController::class, 'clearAll'])->name('clear-all');
        Route::get('/{id}/read', [SecretaryNotificationController::class, 'markRead'])->name('read');
        Route::delete('/{id}', [SecretaryNotificationController::class, 'destroy'])->name('destroy');
    });

    Route::get('/chat', [ChatController::class, 'SecretaryIndex'])->name('chat');
    Route::prefix('chat')->name('chat.')->group(function () {
        Route::get('/contacts', [ChatController::class, 'getContacts'])->name('contacts');
        Route::get('/messages/{userId}', [ChatController::class, 'getMessages'])->name('messages');
        Route::get('/group/messages/{groupId}', [ChatController::class, 'getGroupMessages'])->name('group.messages');
        Route::post('/send', [ChatController::class, 'sendMessage'])->name('send');
        Route::post('/mark-read', [ChatController::class, 'markAsRead'])->name('mark.read');
        Route::delete('/message/{messageId}', [ChatController::class, 'deleteMessage'])->name('delete');
        Route::get('/unread-count', [ChatController::class, 'getUnreadCount'])->name('unread');
    });
});

Route::middleware(['auth', 'role:instructor_admin,instructor'])->prefix('instructor')->name('instructor.')->group(function () {
    Route::post('/guest-mode/enter', [InstructorGuestModeController::class, 'enter'])->name('guest-mode.enter');
    Route::post('/guest-mode/exit', [InstructorGuestModeController::class, 'exit'])->name('guest-mode.exit');

    Route::prefix('file-reports')->name('file-reports.')->group(function () {
        Route::get('/', [InstructorFileReportController::class, 'index'])->name('index');
        Route::get('/create', [InstructorFileReportController::class, 'create'])->name('create');
        Route::post('/', [InstructorFileReportController::class, 'store'])->name('store');
        Route::get('/{fileReport}', [InstructorFileReportController::class, 'show'])->name('show');
        Route::get('/{fileReport}/download', [InstructorFileReportController::class, 'download'])->name('download');
        Route::get('/{fileReport}/view', [InstructorFileReportController::class, 'view'])->name('view');
    });
});

//instructor activity routes

Route::middleware(['auth', 'role:instructor_admin'])
    ->prefix('instructor')
    ->group(function () {
        Route::get('/grades', [GradesController::class, 'index'])
            ->name('instructor.grades.index');
        Route::get('/grades/export', [GradesController::class, 'export'])
            ->name('instructor.grades.export');

        Route::get('/instructorQr', [InstructorDashboardController::class, 'qrCode'])
            ->name('instructor.qr');

                Route::get('/announcements', [UserAnnouncementController::class, 'index'])
        ->name('user.announcements.index');

    Route::get('/announcements/{announcement}', [UserAnnouncementController::class, 'show'])
        ->name('user.announcements.show');
        Route::get('/activities/{activity}',
                    [ActivityController::class, 'show']
                )->name('instructor.activities.show');

        Route::put('/activities/{activity}',
    [ActivityController::class, 'update']
)->name('instructor.activities.update');
    Route::get('/activities/{activity}/download-attachment/{attachment}',
            [ActivityController::class, 'downloadAttachment']
        )->name('instructor.activities.download.attachment');

             Route::get(
            '/activities/{activity}/submissions',
            [ActivityController::class, 'submissions']
        )->name('instructor.activities.submissions');

    Route::get('/activities/{activity}/submissions/{submission}/download-attachment/{attachmentId}',
    [App\Http\Controllers\Instructor\ActivityController::class, 'downloadSubmissionAttachment'])
    ->name('instructor.activities.download-submission-attachment');

        //notification haha
            Route::post('/activities/{activity}/notify', [App\Http\Controllers\Instructor\ActivityController::class, 'sendBulkNotification'])
        ->name('activities.notify');

    // Notification settings
Route::get('/instructor/notifications', [ActivityController::class, 'notificationSettings'])
    ->name('instructor.notifications.settings');

    Route::post('/instructor/notifications/mark-all-read', [ActivityController::class, 'markAllNotificationsRead'])
    ->name('instructor.notifications.markAllRead');

Route::post('/instructor/notifications/{id}/read', [ActivityController::class, 'markNotificationRead'])
    ->name('instructor.notifications.markRead');


        //ATTENDANCES HAHA

        Route::get('/instructor/my-attendance', [AttendanceController::class, 'myAttendance'])->name('instructor.attendance.mine');
Route::get('/instructor/attendance/today', [AttendanceController::class, 'todayStatus'])->name('instructor.attendance.today');



//profile



Route::get   ('/instructor/profile',                [InstructorProfileController::class, 'show'])               ->name('instructor.profile');
Route::patch ('/instructor/profile',                [InstructorProfileController::class, 'update'])              ->name('instructor.profile.update');
Route::patch ('/instructor/profile/instructor',     [InstructorProfileController::class, 'updateInstructorInfo'])->name('instructor.profile.instructor');
Route::patch ('/instructor/profile/password',       [InstructorProfileController::class, 'updatePassword'])      ->name('instructor.profile.password');
Route::patch ('/instructor/profile/avatar',         [InstructorProfileController::class, 'updateAvatar'])        ->name('instructor.profile.avatar');
Route::delete('/instructor/profile/avatar',         [InstructorProfileController::class, 'removeAvatar'])        ->name('instructor.profile.avatar.remove');
    });

Route::middleware(['auth'])->prefix('instructor')->name('instructor.')->group(function () {
    Route::get('/notifications', [App\Http\Controllers\NotificationController::class, 'index'])
        ->name('notifications.index');

    Route::delete('/notifications/{id}', [App\Http\Controllers\NotificationController::class, 'destroy'])
        ->name('notifications.destroy');

    Route::delete('/notifications/clear/all', [App\Http\Controllers\NotificationController::class, 'clearAll'])
        ->name('notifications.clearAll');

    Route::get('/notifications/unread-count', [App\Http\Controllers\NotificationController::class, 'unreadCount'])
        ->name('notifications.unreadCount');

    Route::get('/notifications/recent', [App\Http\Controllers\NotificationController::class, 'recent'])
        ->name('notifications.recent');
});


Route::middleware(['auth', 'role:cbma_student'])
    ->prefix('student')
    ->group(function () {
        Route::get('/dashboard', [StudentDashboardController::class, 'index'])
            ->name('student.dashboard');
    });

    Route::post('/instructor/class/create',
    [InstructorDashboardController::class, 'createClass']
)->name('instructor.class.create');

Route::post('/student/join-class',
    [StudentClassController::class, 'join']
)->name('student.join.class');

Route::get('/instructor/class/create',
    [InstructorDashboardController::class, 'showCreateClassForm']
)->name('instructor.class.create.form');

Route::put('/instructor/class/{class}',
    [InstructorDashboardController::class, 'updateClass']
)->name('instructor.class.update');

Route::post('/instructor/class/{class}/regenerate-qr',
    [InstructorDashboardController::class, 'regenerateClassQr']
)->name('instructor.class.regenerate-qr');

Route::delete('/instructor/class/{class}/student/{student}',
    [InstructorDashboardController::class, 'removeStudent']
)->name('instructor.class.student.remove');

Route::delete('/instructor/class/{class}',
    [InstructorDashboardController::class, 'deleteClass']
)->name('instructor.class.destroy');

Route::post('/instructor/class/{classId}/restore',
    [InstructorDashboardController::class, 'restoreClass']
)->name('instructor.class.restore');

Route::middleware(['auth', 'role:instructor_admin'])
    ->prefix('instructor')
    ->name('instructor.')
    ->group(function () {

        Route::get('/classes',
            [InstructorDashboardController::class, 'classList']
        )->name('class.list');

        Route::get('/classes/archive',
            [InstructorDashboardController::class, 'archivedClassList']
        )->name('class.archive');

        Route::get('/class/{classId}/students',
            [InstructorDashboardController::class, 'students']
        )->name('class.students');

        Route::get('/class/{classId}/export',
            [InstructorDashboardController::class, 'exportClassData']
        )->name('class.export');

        Route::get('/expenses', [\App\Http\Controllers\MemberExpenseController::class, 'index'])->name('expenses.index');
        Route::post('/expenses', [\App\Http\Controllers\MemberExpenseController::class, 'store'])->name('expenses.store');
        Route::post('/expenses/limits', [\App\Http\Controllers\MemberExpenseController::class, 'storeLimit'])->name('expenses.limits.store');
        Route::delete('/expenses/limits/{spendingLimit}', [\App\Http\Controllers\MemberExpenseController::class, 'destroyLimit'])->name('expenses.limits.destroy');
        Route::post('/expenses/goals', [\App\Http\Controllers\MemberExpenseController::class, 'storeGoal'])->name('expenses.goals.store');
        Route::post('/expenses/goals/{savingGoal}/add', [\App\Http\Controllers\MemberExpenseController::class, 'addToGoal'])->name('expenses.goals.add');
        Route::delete('/expenses/goals/{savingGoal}', [\App\Http\Controllers\MemberExpenseController::class, 'destroyGoal'])->name('expenses.goals.destroy');
        Route::put('/expenses/{expense}', [\App\Http\Controllers\MemberExpenseController::class, 'update'])->name('expenses.update');
        Route::delete('/expenses/{expense}', [\App\Http\Controllers\MemberExpenseController::class, 'destroy'])->name('expenses.destroy');
});



Route::middleware(['auth', 'role:cbma_student'])
    ->prefix('student')
    ->name('student.')
    ->group(function () {

        Route::get('/classes', [StudentClassController::class, 'list'])
            ->name('class.list');
        Route::get('/class/{classId}/classmates',
            [StudentClassController::class, 'classmates']
        )->name('class.classmates');

        Route::get('/grades', [StudentGradesController::class, 'index'])
            ->name('grades.index');


        Route::get('/schedule', [App\Http\Controllers\Student\ActivityController::class, 'calendar'])
        ->name('schedule');

    // AJAX route for calendar events
        Route::get('/schedule/events', [App\Http\Controllers\Student\ActivityController::class, 'getActivitiesByDateRange'])
        ->name('schedule.events');


            Route::get('/notifications', [App\Http\Controllers\Student\ActivityController::class, 'getNotifications'])
        ->name('notifications.index');
    Route::post('/notifications/{notification}/read', [App\Http\Controllers\Student\ActivityController::class, 'markNotificationAsRead'])
        ->name('notifications.mark-read');
    Route::post('/notifications/mark-all-read', [App\Http\Controllers\Student\ActivityController::class, 'markAllNotificationsAsRead'])
        ->name('notifications.mark-all-read');
    Route::get('/notifications/unread-count', [App\Http\Controllers\Student\ActivityController::class, 'getUnreadNotificationsCount'])
        ->name('notifications.unread-count');

    // Forced pop-up alerts (new activities / approaching deadlines)
    Route::get('/alerts/pending', [App\Http\Controllers\Student\ActivityController::class, 'pendingAlerts'])
        ->name('alerts.pending');

        Route::get('/activities', [App\Http\Controllers\Student\ActivityController::class, 'index'])
            ->name('activities.index');

        Route::get('/classes/{class}/activities/{activity}', [App\Http\Controllers\Student\ActivityController::class, 'show'])
            ->name('activities.show');

        Route::get('/modules', [StudentModuleController::class, 'index'])
            ->name('modules.index');

        Route::get('/classes/{class}/modules/{module}', [StudentModuleController::class, 'show'])
            ->name('modules.show')
            ->whereNumber('class')
            ->whereNumber('module');

        Route::get('/modules/{module}/attachments/{attachmentId}/download', [StudentModuleController::class, 'downloadAttachment'])
            ->name('modules.download-attachment');

        Route::get('/expenses', [\App\Http\Controllers\MemberExpenseController::class, 'index'])->name('expenses.index');
        Route::post('/expenses', [\App\Http\Controllers\MemberExpenseController::class, 'store'])->name('expenses.store');
        Route::post('/expenses/limits', [\App\Http\Controllers\MemberExpenseController::class, 'storeLimit'])->name('expenses.limits.store');
        Route::delete('/expenses/limits/{spendingLimit}', [\App\Http\Controllers\MemberExpenseController::class, 'destroyLimit'])->name('expenses.limits.destroy');
        Route::post('/expenses/goals', [\App\Http\Controllers\MemberExpenseController::class, 'storeGoal'])->name('expenses.goals.store');
        Route::post('/expenses/goals/{savingGoal}/add', [\App\Http\Controllers\MemberExpenseController::class, 'addToGoal'])->name('expenses.goals.add');
        Route::delete('/expenses/goals/{savingGoal}', [\App\Http\Controllers\MemberExpenseController::class, 'destroyGoal'])->name('expenses.goals.destroy');
        Route::put('/expenses/{expense}', [\App\Http\Controllers\MemberExpenseController::class, 'update'])->name('expenses.update');
        Route::delete('/expenses/{expense}', [\App\Http\Controllers\MemberExpenseController::class, 'destroy'])->name('expenses.destroy');
    });


//for admin

// Super Admin Routes
Route::middleware(['auth', 'role:super_admin,admin'])->prefix('superadmin')->name('superadmin.')->group(function () {
    // users/search + users/filter are registered earlier (before /users/{user}) as superadmin.users.*
    Route::delete('/users/{user}/remove-image', [SuperAdminController::class, 'removeUserImage'])->name('user.remove-image')->whereNumber('user');
    Route::get('/users/{user}/change-password', [SuperAdminController::class, 'showChangePasswordForm'])->name('user.change-password')->whereNumber('user');
    Route::put('/users/{user}/change-password', [SuperAdminController::class, 'changePassword'])->name('user.update-password')->whereNumber('user');
    Route::get('/users/{user}/assign-role', [SuperAdminController::class, 'showAssignRole'])->name('assign-role.form')->whereNumber('user');
    Route::post('/users/{user}/assign-role', [SuperAdminController::class, 'assignRole'])->name('assign-role')->whereNumber('user');

    Route::get('/notifications', [SuperAdminController::class, 'notifications'])->name('notifications.index');
    Route::get('/notifications/counts', [SuperAdminController::class, 'getNotificationCounts'])->name('notifications.counts');
    Route::get('/notifications/recent', [SuperAdminController::class, 'getRecentNotifications'])->name('notifications.recent');
    Route::post('/notifications/{notification}/read', [SuperAdminController::class, 'markNotificationAsRead'])->name('notifications.mark-read');
    Route::post('/notifications/mark-all-read', [SuperAdminController::class, 'markAllNotificationsAsRead'])->name('notifications.mark-all-read');
    Route::delete('/notifications/{notification}', [SuperAdminController::class, 'deleteNotification'])->name('notifications.delete');
    Route::delete('/notifications', [SuperAdminController::class, 'clearAllNotifications'])->name('notifications.clear-all');
});

// Student class QR join (camera scan opens this URL)
// Public GET so guests can land here, then be sent to /login on the same host.
Route::get('/student/join/qr/{join_code}', [StudentClassController::class, 'joinFromQr'])
    ->name('student.join.qr');

Route::middleware(['auth'])->group(function () {
    Route::get('/student/scan-qr', [StudentClassController::class, 'showScanner'])
        ->name('student.scan-qr')
        ->middleware('role:cbma_student');

    Route::post('/student/join-qr', [StudentClassController::class, 'joinViaQr'])
        ->name('student.join.qr.submit')
        ->middleware('role:cbma_student');
});

// Instructor — keep old class-scoped URL, but send to the dedicated Activities create page
Route::middleware(['auth', 'role:instructor_admin', 'class.exists'])->group(function () {
    Route::get('/instructor/class/{class}/activities', function ($class) {
        $classId = is_object($class) ? $class->id : $class;

        return redirect()->route('instructor.activities.index', ['class_id' => $classId]);
    })->name('instructor.class.activities.index');
});

// Notification / bookmark links often point here. Send each role to the right page.
Route::middleware('auth')->get('/classes/{class}/activities/{activity}', function ($class, $activity) {
    $role = \App\Services\ChatService::canonicalRole(auth()->user()->role ?? '');

    if ($role === 'instructor_admin') {
        return redirect()->route('instructor.activities.show', $activity);
    }

    if ($role === 'cbma_student') {
        return redirect()->route('student.activities.show', [
            'class' => $class,
            'activity' => $activity,
        ]);
    }

    abort(403);
})->whereNumber('class')->whereNumber('activity');

// Student Routes
Route::middleware(['auth', 'role:cbma_student'])->group(function () {
    // Activities listing
    Route::get('/activities', [App\Http\Controllers\Student\ActivityController::class, 'index']);

    Route::get(
        '/classes/{class}/activities/{activity}/my-submission',
        [App\Http\Controllers\Student\ActivityController::class, 'show']
    )->name('student.activities.submission.view');

    Route::get('/classes/{class}/activities/{activity}/submit', [StudentActivityController::class, 'createSubmission'])
        ->name('student.activities.submit')
        ->whereNumber('activity');

    Route::post('/classes/{class}/activities/{activity}/submit',
        [App\Http\Controllers\Student\StudentActivityController::class, 'storeSubmission']
    )->name('student.activities.submit.store');

    Route::get('/activities/{activity}/draft/delete',
        [App\Http\Controllers\Student\ActivityController::class, 'deleteDraft']
    )->name('student.activities.delete-draft');

    // Download activity attachments
    Route::get('/activities/{activity}/attachments/{attachmentId}/download',
        [App\Http\Controllers\Student\ActivityController::class, 'downloadActivityAttachment'])
        ->name('student.activities.download-attachment');

    // Download primary submission file (file_path / image_path) or a specific attachment.
    // attachmentId is optional so views can link the main file without a dummy id.
    Route::get('/submissions/{submission}/download/{attachmentId?}',
        [App\Http\Controllers\Student\ActivityController::class, 'downloadSubmissionAttachment'])
        ->name('student.activities.download-submission-attachment');

    // Legacy path (still used by some hardcoded fetch URLs).
    Route::get('/submissions/{submission}/attachments/{attachmentId}/download',
        [App\Http\Controllers\Student\ActivityController::class, 'downloadSubmissionAttachment']);

    // Remove submission attachments
    Route::delete('/submissions/{submission}/attachments/{attachmentId?}/remove',
        [App\Http\Controllers\Student\ActivityController::class, 'removeSubmissionAttachment'])
        ->name('student.submissions.remove-attachment');
});

Route::middleware(['auth','role:instructor_admin'])->group(function () {
    Route::get('/instructor/activities',
        [ActivityController::class, 'index']
    )->name('instructor.activities.index');

    Route::post('/instructor/activities',
        [ActivityController::class, 'store']
    )->name('instructor.activities.store');

    Route::delete('/instructor/activities/{activity}',
        [ActivityController::class, 'destroy']
    )->name('instructor.activities.destroy');

    Route::get('/instructor/modules', [InstructorModuleController::class, 'index'])
        ->name('instructor.modules.index');
    Route::post('/instructor/modules', [InstructorModuleController::class, 'store'])
        ->name('instructor.modules.store');
    Route::get('/instructor/modules/{module}', [InstructorModuleController::class, 'show'])
        ->name('instructor.modules.show');
    Route::put('/instructor/modules/{module}', [InstructorModuleController::class, 'update'])
        ->name('instructor.modules.update');
    Route::delete('/instructor/modules/{module}', [InstructorModuleController::class, 'destroy'])
        ->name('instructor.modules.destroy');
    Route::get('/instructor/modules/{module}/download-attachment/{attachment}', [InstructorModuleController::class, 'downloadAttachment'])
        ->name('instructor.modules.download.attachment');





// View a specific submission
Route::get('instructor/activities/{activity}/submissions/{submission}', [ActivityController::class, 'viewSubmission'])
    ->name('instructor.activities.view-submission');



// Download a student's submitted file
Route::get('instructor/submissions/{submission}/download', [ActivityController::class, 'downloadSubmission'])
    ->name('instructor.activities.download-submission');


    Route::get('instructor/activities/{activity}/submissions/{submission}/grade',
        [ActivityController::class, 'showGradeForm'])
        ->name('instructor.activities.grade-submission');

    Route::patch('instructor/activities/{activity}/submissions/{submission}/grade',
        [ActivityController::class, 'gradeSubmission'])
        ->name('instructor.activities.grade-submission.store');


});

// routes/web.php
// Student
Route::middleware(['auth','role:cbma_student'])->group(function () {
        Route::get('/assignments', [StudentActivityController::class, 'dashboard'])
            ->name('student.assignments.dashboard');

        // Class-specific assignments
        Route::get('/classes/{class}/assignments', [StudentActivityController::class, 'index'])
            ->name('student.assignments.index');

        // Keep existing activity routes

        // ... other routes
    });


// Student activity submission routes
Route::prefix('auth')->middleware(['auth', 'role:cbma_student'])->group(function () {


    Route::get('/submissions/{submission}', [\App\Http\Controllers\Student\SubmissionController::class, 'show'])
        ->name('student.submissions.show');

    Route::get('/submissions/{submission}/download', [\App\Http\Controllers\Student\SubmissionController::class, 'downloadFile'])
        ->name('student.submissions.download');

    Route::get('/submissions/{submission}/download-attachment/{index}', [\App\Http\Controllers\Student\SubmissionController::class, 'downloadAttachment'])
        ->name('student.submissions.download.attachment');
});
Route::get('/search', function (Request $request) {
    $query = $request->get('q');

    $results = [];

    // Search users
    $users = \App\Models\User::where('name', 'like', "%{$query}%")
        ->orWhere('email', 'like', "%{$query}%")
        ->limit(5)
        ->get()
        ->map(function ($user) {
            return [
                'type' => 'user',
                'title' => $user->name,
                'description' => $user->email . ' • ' . ucfirst($user->role),
                'url' => route('superadmin.user.show', $user)
            ];
        });

    $results = array_merge($results, $users->toArray());

    return response()->json(['results' => $results]);
})->middleware('auth');



Route::middleware(['auth', 'role:sub_admin,super_admin,admin'])
    ->prefix('subadmin')
    ->name('subadmin.')
    ->group(function () {

        // Dashboard
        Route::get('/dashboard', [SubAdminController::class, 'dashboard'])
            ->name('dashboard');

        // Content approval
        Route::prefix('content')->name('content.')->group(function () {
            Route::get('/pending', [SubAdminController::class, 'pendingContent'])->name('pending');
            Route::post('/{content}/approve', [SubAdminController::class, 'approveContent'])->name('approve');
            Route::post('/{content}/reject', [SubAdminController::class, 'rejectContent'])->name('reject');
                Route::get('/{content}/show-content', [SubAdminController::class, 'showContent'])->name('show');

            // Additional content view routes
            Route::get('/{content}/preview', [SubAdminController::class, 'previewContent'])->name('preview');
            Route::get('/{content}/history', [SubAdminController::class, 'contentHistory'])->name('history');

                   Route::get('/{content}/edit', [SubAdminController::class, 'editContent'])->name('edit');
            Route::put('/{content}', [SubAdminController::class, 'updateContent'])->name('update');

                  // Delete route
            Route::delete('/{content}', [SubAdminController::class, 'deleteContent'])->name('delete');
        });



        // Events
        Route::prefix('events')->name('events.')->group(function () {
            Route::get('/', [SubAdminController::class, 'events'])->name('index');
            Route::get('/create', [SubAdminController::class, 'createEvent'])->name('create');
             Route::get('/Edit/{event}', [SubAdminController::class, 'editEvent'])->name('edit');
                Route::put('/{event}', [SubAdminController::class, 'updateEvent'])->name('update');
    Route::delete('/{event}', [SubAdminController::class, 'deleteEvent'])->name('delete');
             Route::post('/', [SubAdminController::class, 'storeEvent'])->name('store');
            Route::get('/{event}', [SubAdminController::class, 'showEvent'])->name('show');
            Route::post('/{event}/cancel', [SubAdminController::class, 'cancelEvent'])->name('cancel');

            });

        // Documents ✅
        Route::prefix('documents')->name('documents.')->group(function () {

            Route::get('/', [SubAdminController::class, 'documentManagement'])->name('index');
            Route::get('/create', [SubAdminController::class, 'createDocument'])->name('create');
            Route::post('/', [SubAdminController::class, 'storeDocument'])->name('store');

            Route::get('/{document}', [SubAdminController::class, 'showDocument'])->name('show');
            Route::get('/{document}/edit', [SubAdminController::class, 'editDocument'])->name('edit');
            Route::put('/{document}', [SubAdminController::class, 'updateDocument'])->name('update');
            Route::delete('/{document}', [SubAdminController::class, 'deleteDocument'])->name('delete');

            Route::get('/{document}/download', [SubAdminController::class, 'downloadDocument'])->name('download');
            Route::get('/{document}/view', [SubAdminController::class, 'viewDocuments'])->name('view');

            Route::post('/{document}/toggle-status', [SubAdminController::class, 'toggleDocumentStatus'])->name('toggle-status');
            Route::post('/{document}/toggle-featured', [SubAdminController::class, 'toggleDocumentFeatured'])->name('toggle-featured');

            Route::post('/bulk-actions', [SubAdminController::class, 'bulkDocumentActions'])->name('bulk-actions');
            Route::get('/statistics', [SubAdminController::class, 'documentStatistics'])->name('statistics');
        });
    });


Route::middleware(['auth', 'role:sub_admin'])->group(function () {

      Route::get('/content', [SubAdminContentController::class, 'index'])
        ->name('subadmin.content.index');

    Route::get('/subadmin/content/create', [SubAdminContentController::class, 'create'])
        ->name('subadmin.content.create');

    Route::post('/subadmin/content', [SubAdminContentController::class, 'store'])
        ->name('subadmin.content.store');

         Route::post('/save-draft', [SubAdminContentController::class, 'saveDraft'])->name('subadmin.content.save-draft');
Route::post('/Delete', [SubAdminContentController::class, 'destroy'])->name('subadmin.content.destroy');

    Route::get('/SubAdmin/content/Events', [SubAdminController::class, 'events'])->name('subadmin.events');
      Route::post('/SubAdmin/content/Create-Events', [SubAdminController::class, 'createEvent'])->name('subadmin.events.create');
       Route::post('/SubAdmin/content/Create-Events', [SubAdminController::class,
       'storeEvent'])->name('store');


      // Content Approval
    Route::get('/approval', [SubAdminController::class, 'contentApproval'])->name('subadmin.content.approval');
        Route::post('/{content}/approve', [SubAdminController::class, 'approveContent'])->name('approve');
        Route::post('/{content}/reject', [SubAdminController::class, 'rejectContent'])->name('reject');

           // User Management

        Route::get('/Subadmin/User-Management', [SubAdminController::class, 'userManagement'])->name('subadmin.users.index');
        Route::get('/Subadmin/create-user', [SubAdminController::class, 'createUser'])->name('subadmin.users.create');
        Route::get('/Subadmin/users-archive', [SubAdminController::class, 'archivedUsers'])->name('subadmin.users.archive');
        Route::post('/Subadmin/users-archive/settings', [SubAdminController::class, 'updateArchiveSettings'])->name('subadmin.users.archive.settings');
        Route::post('/Subadmin/users-archive/{user}/restore', [SubAdminController::class, 'restoreArchivedUser'])->name('subadmin.users.restore');
        Route::delete('/Subadmin/users-archive/{user}/permanent', [SubAdminController::class, 'permanentlyDeleteArchivedUser'])->name('subadmin.users.permanent-delete');
        Route::post('/', [SubAdminController::class, 'storeUser'])->name('subadmin.users.store');
        Route::get('/export', [SubAdminController::class, 'exportUsers'])->name('subadmin.users.export');
        Route::post('/bulk-actions', [SubAdminController::class, 'bulkUserActions'])->name('subadmin.users.bulk-actions');
          Route::post('/bulk-actions', [SubAdminController::class, 'bulkUserActions'])->name('subadmin.users.bulk-actions');
        // Single user routes
        // These sit at the site root (this group has no prefix), so they must be
        // constrained to numeric ids or they swallow every single-segment URL.
        Route::get('/{user}', [SubAdminController::class, 'showUser'])->whereNumber('user')->name('subadmin.users.show');
        Route::get('/{user}/edit', [SubAdminController::class, 'editUser'])->whereNumber('user')->name('subadmin.users.edit');
        Route::put('/{user}', [SubAdminController::class, 'updateUser'])->whereNumber('user')->name('subadmin.users.update');
        Route::get('/{user}/change-password', [SubAdminController::class, 'showChangePasswordForm'])->name('subadmin.users.change-password');
        Route::post('/{user}/change-password', [SubAdminController::class, 'changePassword'])->name('subadmin.users.update-password');
        Route::post('/{user}/remove-image', [SubAdminController::class, 'removeUserImage'])->name('subadmin.users.remove-image');

        Route::post('/{user}/send-reset', [SubAdminController::class, 'sendPasswordReset'])->name('subadmin.users.send-reset');
        Route::get('/{user}/activity', [SubAdminController::class, 'userActivity'])->name('activity');
        Route::delete('/{user}', [SubAdminController::class, 'deleteUser'])->whereNumber('user')->name('subadmin.users.delete');
         Route::post(
            '/users/change-password',
            [SubAdminController::class, 'changePassword']
        )->name('subadmin.users.change-password.post');

});

Route::middleware(['auth', 'role:sub_admin'])
->prefix('subadmin/users')
->group(function () {

    Route::post('/{user}/toggle-status', [SubAdminController::class, 'toggleUserStatus'])
        ->name('subadmin.users.toggle-status');
});
Route::middleware(['auth', 'role:exact:super_admin'])
    ->prefix('franchising-admin')
    ->name('franchisingAdmin.')
    ->group(function () {

        Route::get('/dashboard', [FranchisingAdminController::class, 'dashboard'])->name('dashboard');

            Route::get('/contents', [FranchisingAdminController::class, 'index'])
    ->name('content.index');

        Route::get('/contents/create', [FranchisingAdminController::class, 'createContent'])
            ->name('content.create');

        Route::post('/contents', [FranchisingAdminController::class, 'storeContent'])
            ->name('content.store');

        Route::get('/contents/{content}/edit', [FranchisingAdminController::class, 'editContent'])
            ->name('content.edit');

        Route::put('/contents/{content}', [FranchisingAdminController::class, 'updateContent'])
            ->name('content.update');

        Route::delete('/contents/{content}', [FranchisingAdminController::class, 'destroyContent'])
            ->name('content.destroy');

        Route::get('/contents/{content}', [FranchisingAdminController::class, 'show'])
            ->name('contents.show');

        Route::post('/contents/{content}/approve', [FranchisingAdminController::class, 'approve'])
            ->name('contents.approve');

        Route::post('/contents/{content}/reject', [FranchisingAdminController::class, 'reject'])
            ->name('contents.reject');


            Route::get('/pending', [FranchisingAdminController::class, 'pendingContent'])->name('pending');


     Route::prefix('events')->name('events.')->group(function () {
        Route::get('/', [FranchisingAdminController::class, 'eventsIndex'])->name('index');
        Route::get('/create', [FranchisingAdminController::class, 'createEvent'])->name('create');
        Route::post('/', [FranchisingAdminController::class, 'storeEvent'])->name('store');
        Route::get('/{event}', [FranchisingAdminController::class, 'showEvent'])->name('show');
        Route::get('/{event}/edit', [FranchisingAdminController::class, 'editEvent'])->name('edit');
        Route::put('/{event}', [FranchisingAdminController::class, 'updateEvent'])->name('update');
        Route::delete('/{event}', [FranchisingAdminController::class, 'deleteEvent'])->name('destroy');
        Route::post('/{event}/approve', [FranchisingAdminController::class, 'approveEvent'])->name('approve');
        Route::post('/{event}/cancel', [FranchisingAdminController::class, 'cancelEvent'])->name('cancel');
        Route::get('/{event}/attendance', [FranchisingAdminController::class, 'eventAttendance'])->name('attendance');
        Route::get('/{event}/registrations', [FranchisingAdminController::class, 'eventAttendance'])->name('registrations');
        Route::post('/{event}/registrations/{registration}/approve', [FranchisingAdminController::class, 'approveEventRegistration'])->name('registrations.approve');
        Route::post('/{event}/registrations/{registration}/reject', [FranchisingAdminController::class, 'rejectEventRegistration'])->name('registrations.reject');
        Route::get('/export', [FranchisingAdminController::class, 'exportEvents'])->name('export');


        });
        // Reports Routes
Route::get('/reports', [FranchisingAdminController::class, 'reports'])->name('reports');
Route::get('/export/content', [FranchisingAdminController::class, 'exportContent'])->name('export.content');
Route::get('/export/events', [FranchisingAdminController::class, 'exportEvents'])->name('export.events');

        });


// Notification routes for franchising admin hahaha
Route::middleware(['auth', 'role:exact:super_admin'])->prefix('franchising')->name('franchising.')->group(function () {
    Route::get('/notifications', [FranchisingAdminController::class, 'notifications'])->name('notifications.index');
    Route::post('/notifications/{notificationId}/mark-read', [FranchisingAdminController::class, 'markNotificationAsRead'])->name('notifications.mark-read');
    Route::post('/notifications/mark-all-read', [FranchisingAdminController::class, 'markAllNotificationsAsRead'])->name('notifications.mark-all-read');
    Route::delete('/notifications/{notificationId}', [FranchisingAdminController::class, 'deleteNotification'])->name('notifications.delete');
    Route::get('/notifications/unread-count', [FranchisingAdminController::class, 'getUnreadCount'])->name('notifications.unread-count');
    Route::get('/notifications/recent', [FranchisingAdminController::class, 'getRecentNotifications'])->name('notifications.recent');
});

Route::middleware(['auth', 'role:exact:super_admin'])
    ->prefix('franchising')
    ->name('franchising.')
    ->group(function () {

        Route::get('/content', [FranchisingAdminController::class, 'contentIndex'])
            ->name('content.index');

        Route::get('/content/pending', [FranchisingAdminController::class, 'pendingContent'])
            ->name('content.pending');

        Route::get('/content/create', [FranchisingAdminController::class, 'createContent'])
            ->name('content.create');

        Route::post('/content', [FranchisingAdminController::class, 'storeContent'])
            ->name('content.store');

        // ✅ SHOW CONTENT (FIX)
        Route::get('/content/{content}', [FranchisingAdminController::class, 'showContent'])
            ->name('content.show');

        Route::get('/content/{content}/edit', [FranchisingAdminController::class, 'editContent'])
            ->name('content.edit');

        Route::put('/content/{content}', [FranchisingAdminController::class, 'updateContent'])
            ->name('content.update');

        Route::delete('/content/{content}', [FranchisingAdminController::class, 'destroyContent'])
            ->name('content.destroy');

        Route::post('/content/{content}/approve', [FranchisingAdminController::class, 'approveContent'])
            ->name('content.approve');

        Route::post('/content/{content}/reject', [FranchisingAdminController::class, 'rejectContent'])
            ->name('content.reject');

        Route::delete('/content/comments/{comment}', [FranchisingAdminController::class, 'destroyContentComment'])
            ->name('content.comments.destroy');

        Route::delete('/content/likes/{like}', [FranchisingAdminController::class, 'destroyContentLike'])
            ->name('content.likes.destroy');

        Route::delete('/events/comments/{comment}', [FranchisingAdminController::class, 'destroyEventComment'])
            ->name('events.comments.destroy');

        Route::delete('/events/likes/{like}', [FranchisingAdminController::class, 'destroyEventLike'])
            ->name('events.likes.destroy');

        Route::delete('/documents/comments/{comment}', [FranchisingAdminController::class, 'destroyDocumentComment'])
            ->name('documents.comments.destroy');

        Route::delete('/documents/likes/{like}', [FranchisingAdminController::class, 'destroyDocumentLike'])
            ->name('documents.likes.destroy');

        Route::get('/engagement', [FranchisingAdminController::class, 'engagementIndex'])
            ->name('engagement.index');

        Route::get('/engagement/events/{event}', [FranchisingAdminController::class, 'engagementShowEvent'])
            ->name('engagement.events.show');

        Route::get('/engagement/documents/{document}', [FranchisingAdminController::class, 'engagementShowDocument'])
            ->name('engagement.documents.show');

        Route::get('/engagement/contents/{content}', [FranchisingAdminController::class, 'showContent'])
            ->name('engagement.contents.show');

        Route::post('/content/bulk-approve', [FranchisingAdminController::class, 'bulkApproveContent'])
            ->name('content.bulk.approve');

        Route::post('/content/bulk-reject', [FranchisingAdminController::class, 'bulkRejectContent'])
            ->name('content.bulk.reject');

// Profile Routes
Route::prefix('profile')->name('profile.')->group(function () {
    Route::get('/', [FranchisingAdminController::class, 'profile'])->name('index');
    Route::get('/edit', [FranchisingAdminController::class, 'editProfile'])->name('edit');
    Route::put('/update', [FranchisingAdminController::class, 'updateProfile'])->name('update');
    Route::post('/change-password', [FranchisingAdminController::class, 'changePassword'])->name('change-password');
    Route::post('/upload-image', [FranchisingAdminController::class, 'uploadProfileImage'])->name('upload-image');
    Route::delete('/remove-image', [FranchisingAdminController::class, 'removeProfileImage'])->name('remove-image');
    Route::get('/settings', [FranchisingAdminController::class, 'accountSettings'])->name('settings');
    Route::put('/update-status', [FranchisingAdminController::class, 'updateAccountStatus'])->name('update-status');
});
    });

        // Working Role Routes
Route::middleware(['auth', 'role:working'])->prefix('working')->name('working.')->group(function () {
    // Landing
    Route::redirect('/', '/working/dashboard')->name('home');

    // Dashboard
    Route::get('/dashboard', fn () => redirect()->route('nonWorking.dashboard'))->name('dashboard');

    // Top-nav browse feed
    Route::get('/feed', fn () => redirect()->route('nonWorking.feed'))->name('feed');

    // Ads/Content
    Route::get('/ads', fn () => redirect()->route('nonWorking.content.index'))->name('ads.index');
    Route::get('/ads/search', [WorkingController::class, 'searchAds'])->name('ads.search');
    Route::get('/ads/category/{categoryId}', [WorkingController::class, 'adsByCategory'])->name('ads.category');
    Route::get('/ads/{ad}', [WorkingController::class, 'showAd'])->name('ads.show');
    Route::post('/ads/{ad}/save', [WorkingController::class, 'toggleSaveAd'])->name('ads.save');
    Route::post('/ads/{ad}/contact', [WorkingController::class, 'contactAdPoster'])->name('ads.contact');
    Route::get('/ads/{ad}/download', [WorkingController::class, 'downloadAdDetails'])->name('ads.download');

    // Saved Ads
    Route::get('/saved-ads', fn () => redirect()->route('nonWorking.saved'))->name('ads.saved');

    // Events
    Route::get('/events', fn () => redirect()->route('nonWorking.events.index'))->name('events.index');
    Route::get('/events/registrations/{registration}/ticket', [EventRegistrationController::class, 'ticket'])->name('events.ticket');
    Route::get('/events/{event}', [WorkingController::class, 'showEvent'])->name('events.show');
    Route::post('/events/{event}/register', [WorkingController::class, 'registerEvent'])->name('events.register');
    Route::post('/events/{event}/apply', [EventRegistrationController::class, 'apply'])->name('events.apply');
    Route::get('/events/{event}/ticket', [EventRegistrationController::class, 'myTicket'])->name('events.my-ticket');
    Route::get('/my-events', [WorkingController::class, 'myEvents'])->name('events.my-events');
    Route::post('/events/{event}/like', [EventEngagementController::class, 'toggleLike'])->name('events.like');
    Route::post('/events/{event}/comments', [EventEngagementController::class, 'storeComment'])->name('events.comments.store');
    Route::delete('/events/comments/{comment}', [EventEngagementController::class, 'destroyComment'])->name('events.comments.destroy');
    Route::post('/events/{event}/repost', [MemberRepostController::class, 'toggleEvent'])->name('events.repost');

    Route::get('/my-posts', [MemberSubmissionController::class, 'index'])->name('posts.index');
    Route::get('/my-posts/content', [MemberSubmissionController::class, 'createContent'])->name('posts.content.create');
    Route::post('/my-posts/content', [MemberSubmissionController::class, 'storeContent'])->name('posts.content.store');
    Route::get('/my-posts/content/{content}/edit', [MemberSubmissionController::class, 'editContent'])->name('posts.content.edit');
    Route::put('/my-posts/content/{content}', [MemberSubmissionController::class, 'updateContent'])->name('posts.content.update');
    Route::delete('/my-posts/content/{content}', [MemberSubmissionController::class, 'destroyContent'])->name('posts.content.destroy');
    Route::get('/my-posts/events', [MemberSubmissionController::class, 'createEvent'])->name('posts.events.create');
    Route::post('/my-posts/events', [MemberSubmissionController::class, 'storeEvent'])->name('posts.events.store');
    Route::get('/my-posts/events/{event}/edit', [MemberSubmissionController::class, 'editEvent'])->name('posts.events.edit');
    Route::put('/my-posts/events/{event}', [MemberSubmissionController::class, 'updateEvent'])->name('posts.events.update');
    Route::delete('/my-posts/events/{event}', [MemberSubmissionController::class, 'destroyEvent'])->name('posts.events.destroy');

    // Profile
    Route::get('/profile', fn () => redirect()->route('nonWorking.profile'))->name('profile');
    Route::put('/profile', [WorkingController::class, 'updateProfile'])->name('profile.update');

    Route::post('/ads/{ad}/report', [WorkingController::class, 'reportAd'])
        ->name('ads.report');

    Route::post('/ads/{ad}/toggle-save', [WorkingController::class, 'toggleSaveAd'])
        ->name('ads.toggle-save');

    Route::post('/ads/{content}/like', [ContentEngagementController::class, 'toggleLike'])->name('ads.like');
    Route::post('/ads/{content}/comments', [ContentEngagementController::class, 'storeComment'])->name('ads.comments.store');
    Route::delete('/ads/comments/{comment}', [ContentEngagementController::class, 'destroyComment'])->name('ads.comments.destroy');
    Route::post('/ads/{content}/repost', [MemberRepostController::class, 'toggleContent'])->name('ads.repost');

    Route::get('/Pages/Index', [WorkingController::class, 'index'])->name('pages.index');

    // Notifications
    Route::get('/notifications', fn () => redirect()->route('nonWorking.notifications.index'))
        ->name('notifications');

    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount'])
        ->name('notifications.unread-count');

    Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead'])
        ->name('notifications.read');

    Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllRead'])
        ->name('notifications.mark-all-read');

    Route::delete('/notifications/clear-all', [NotificationController::class, 'clearAll'])
        ->name('notifications.clear-all');

});



//FAQ ROUTESSS ZZZZZ


// FAQ Management Routes (Sub Admin)
Route::middleware(['auth', 'role:sub_admin'])->prefix('subadmin')->name('subadmin.')->group(function () {
    // ... existing routes ...

    // FAQ Routes
    Route::get('/faqs', [SubAdminController::class, 'faqManagement'])->name('faqs.index');
    Route::get('/faqs/create', [SubAdminController::class, 'createFaq'])->name('faqs.create');
    Route::post('/faqs', [SubAdminController::class, 'storeFaq'])->name('faqs.store');
    Route::get('/faqs/{faq}', [SubAdminController::class, 'showFaq'])->name('faqs.show');
    Route::get('/faqs/{faq}/edit', [SubAdminController::class, 'editFaq'])->name('faqs.edit');
    Route::put('/faqs/{faq}', [SubAdminController::class, 'updateFaq'])->name('faqs.update');
    Route::patch('/faqs/{faq}/toggle', [SubAdminController::class, 'toggleFaqStatus'])->name('faqs.toggle');
    Route::delete('/faqs/{faq}', [SubAdminController::class, 'deleteFaq'])->name('faqs.delete');
    Route::post('/faqs/reorder', [SubAdminController::class, 'reorderFaqs'])->name('faqs.reorder');
    Route::post('/faqs/bulk-actions', [SubAdminController::class, 'bulkFaqActions'])->name('faqs.bulk-actions');


    });

Route::middleware(['auth', 'role:sub_admin'])
    ->prefix('subadmin')
    ->name('subadmin.')
    ->group(function () {

        Route::get('/reports', [ReportsController::class, 'index'])->name('reports.index');
        Route::get('/reports/export', [ReportsController::class, 'export'])->name('reports.export');

        Route::get('/settings/android-app', [SubAdminController::class, 'androidApp'])->name('settings.android-app');
        Route::post('/settings/android-app', [SubAdminController::class, 'publishAndroidApp'])->name('settings.android-app.publish');
        Route::post('/settings/android-app/from-path', [SubAdminController::class, 'publishAndroidAppFromPath'])->name('settings.android-app.from-path');
        Route::delete('/settings/android-app', [SubAdminController::class, 'removeAndroidApp'])->name('settings.android-app.remove');

});
Route::middleware(['auth', 'role:sub_admin'])
    ->prefix('subadmin/notifications')
    ->name('subadmin.notifications.')
    ->group(function () {
    Route::get('/', [SubAdminController::class, 'notificationsPage'])->name('all');
    Route::get('/counts', [SubAdminController::class, 'getNotificationCounts'])->name('counts');
    Route::post('/{notification}/read', [SubAdminController::class, 'markAsRead'])->name('mark-read');
    Route::post('/mark-all-read', [SubAdminController::class, 'markAllAsRead'])->name('mark-all-read');
    Route::delete('/{notification}', [SubAdminController::class, 'deleteNotification'])->name('delete');
    Route::delete('/', [SubAdminController::class, 'clearAllNotifications'])->name('clear-all');
});

// Announcement Management Routes (Sub Admin)
Route::middleware(['auth', 'role:sub_admin'])->prefix('subadmin')->name('subadmin.')->group(function () {
    // ... existing routes ...

    // Announcement Routes
    Route::get('/announcements', [SubAdminController::class, 'announcementManagement'])->name('announcements.index');
    Route::get('/announcements/create', [SubAdminController::class, 'createAnnouncement'])->name('announcements.create');
    Route::post('/announcements', [SubAdminController::class, 'storeAnnouncement'])->name('announcements.store');
    Route::get('/announcements/{announcement}', [SubAdminController::class, 'showAnnouncement'])->name('announcements.show');
    Route::get('/announcements/{announcement}/edit', [SubAdminController::class, 'editAnnouncement'])->name('announcements.edit');
    Route::put('/announcements/{announcement}', [SubAdminController::class, 'updateAnnouncement'])->name('announcements.update');
    Route::patch('/announcements/{announcement}/toggle', [SubAdminController::class, 'toggleAnnouncementStatus'])->name('announcements.toggle');
    Route::patch('/announcements/{announcement}/toggle-pin', [SubAdminController::class, 'toggleAnnouncementPin'])->name('announcements.toggle-pin');
    Route::delete('/announcements/{announcement}', [SubAdminController::class, 'deleteAnnouncement'])->name('announcements.delete');
    Route::post('/announcements/bulk-actions', [SubAdminController::class, 'bulkAnnouncementActions'])->name('announcements.bulk-actions');
});


//for working form

// Working user franchise application routes
Route::middleware(['auth', 'role:working'])->prefix('working')->name('working.')->group(function () {
    Route::get('/franchise/apply', [WorkingController::class, 'showFranchiseApplicationForm'])->name('franchise.apply');
    Route::post('/franchise/apply', [WorkingController::class, 'submitFranchiseApplication'])
        ->name('franchise.submit');
    Route::get('/franchise/status', [WorkingController::class, 'franchiseApplicationStatus'])->name('franchise.status');
    Route::post('/franchise/events/{event}/request', [WorkingController::class, 'requestFranchiseApply'])->name('franchise.request');
    Route::match(['get', 'post', 'delete'], '/franchise/cancel/{application}', [WorkingController::class, 'cancelFranchiseApplication'])
        ->name('franchise.cancel');
});



// Sub-admin franchise management routes
Route::middleware(['auth', 'role:sub_admin'])->prefix('subadmin')->name('subadmin.')->group(function () {

    // Franchise Applications
    Route::get('/franchise/dashboard', [SubAdminController::class, 'franchiseDashboard'])
        ->name('franchise.dashboard');

    Route::get('/franchise/applications', [SubAdminController::class, 'franchiseApplications'])
        ->name('franchise.applications');

    Route::get('/franchise/applications/{application}', [SubAdminController::class, 'showFranchiseApplication'])
        ->name('franchise.show');

    Route::get('/franchise/{application}/view/{documentType}', [SubAdminController::class, 'viewDocument'])
        ->name('franchise.view-document');

    Route::get('/franchise/export', [SubAdminController::class, 'exportFranchiseApplications'])
        ->name('franchise.export');
    Route::delete('/franchise/{application}', [SubAdminController::class, 'deleteFranchiseApplication'])->name('franchise.delete');
});



// In routes/web.php








    //NOW WORKING DASHBOARD
    $expenseTracker = function () {
        Route::get('/expenses', [\App\Http\Controllers\MemberExpenseController::class, 'index'])->name('expenses.index');
        Route::post('/expenses', [\App\Http\Controllers\MemberExpenseController::class, 'store'])->name('expenses.store');
        Route::post('/expenses/limits', [\App\Http\Controllers\MemberExpenseController::class, 'storeLimit'])->name('expenses.limits.store');
        Route::delete('/expenses/limits/{spendingLimit}', [\App\Http\Controllers\MemberExpenseController::class, 'destroyLimit'])->name('expenses.limits.destroy');
        Route::post('/expenses/goals', [\App\Http\Controllers\MemberExpenseController::class, 'storeGoal'])->name('expenses.goals.store');
        Route::post('/expenses/goals/{savingGoal}/add', [\App\Http\Controllers\MemberExpenseController::class, 'addToGoal'])->name('expenses.goals.add');
        Route::delete('/expenses/goals/{savingGoal}', [\App\Http\Controllers\MemberExpenseController::class, 'destroyGoal'])->name('expenses.goals.destroy');
        Route::put('/expenses/{expense}', [\App\Http\Controllers\MemberExpenseController::class, 'update'])->name('expenses.update');
        Route::delete('/expenses/{expense}', [\App\Http\Controllers\MemberExpenseController::class, 'destroy'])->name('expenses.destroy');
    };

    Route::middleware(['auth', 'role:super_admin,admin,secretary'])->name('staff.')->group($expenseTracker);

    // Non-Working User Routes
Route::middleware(['auth', 'role:non_working'])->prefix('non-working')->name('nonWorking.')->group(function () use ($expenseTracker) {
    Route::get('/dashboard', [NonWorkingController::class, 'dashboard'])->name('dashboard');

    $expenseTracker();

    // Top-nav browse feed
    Route::get('/feed', [NonWorkingController::class, 'feed'])->name('feed');

    // Content Routes
    Route::get('/content', [NonWorkingController::class, 'contentIndex'])->name('content.index');
    Route::get('/content/{content}', [NonWorkingController::class, 'showContent'])->name('content.show');
    Route::post('/content/{content}/like', [ContentEngagementController::class, 'toggleLike'])->name('content.like');
    Route::post('/content/{content}/comments', [ContentEngagementController::class, 'storeComment'])->name('content.comments.store');
    Route::delete('/content/comments/{comment}', [ContentEngagementController::class, 'destroyComment'])->name('content.comments.destroy');
    Route::post('/content/{content}/repost', [MemberRepostController::class, 'toggleContent'])->name('content.repost');

    // Event Routes
    Route::get('/events', [NonWorkingController::class, 'eventsIndex'])->name('events.index');
    Route::get('/events/registrations/{registration}/ticket', [EventRegistrationController::class, 'ticket'])->name('events.ticket');
    Route::get('/events/{event}', [NonWorkingController::class, 'showEvent'])->name('events.show');
    Route::post('/events/{event}/apply', [EventRegistrationController::class, 'apply'])->name('events.apply');
    Route::get('/events/{event}/ticket', [EventRegistrationController::class, 'myTicket'])->name('events.my-ticket');
    Route::post('/events/{event}/like', [EventEngagementController::class, 'toggleLike'])->name('events.like');
    Route::post('/events/{event}/comments', [EventEngagementController::class, 'storeComment'])->name('events.comments.store');
    Route::delete('/events/comments/{comment}', [EventEngagementController::class, 'destroyComment'])->name('events.comments.destroy');
    Route::post('/events/{event}/repost', [MemberRepostController::class, 'toggleEvent'])->name('events.repost');

    // Profile Routes
    Route::get('/profile', [NonWorkingController::class, 'profile'])->name('profile');
    Route::post('/profile', [NonWorkingController::class, 'updateProfile'])->name('profile.update');

    // // Notification Routes
    // Route::get('/notifications', [NonWorkingController::class, 'notifications'])->name('notifications');
    // Route::post('/notifications/{id}/read', [NonWorkingController::class, 'markNotificationAsRead'])->name('notifications.read');
    // Route::post('/notifications/read-all', [NonWorkingController::class, 'markAllNotificationsAsRead'])->name('notifications.read-all');

    // Password Routes
    Route::get('/change-password', [NonWorkingController::class, 'changePassword'])->name('change-password');
    Route::post('/change-password', [NonWorkingController::class, 'updatePassword'])->name('password.update');


// Public Document Routes
Route::get('/documents', [DocumentController::class, 'index'])->name('documents.public.index');
Route::get('/documents/{document}', [DocumentController::class, 'show'])->name('documents.public.show');
Route::get('/documents/{document}/download', [DocumentController::class, 'download'])->name('documents.public.download');
Route::get('/documents/{document}/view', [DocumentController::class, 'view'])->name('documents.public.view');
Route::post('/documents/{document}/verify-password', [DocumentController::class, 'verifyPassword'])->name('documents.public.verify-password');




Route::get('/notifications', [NonWorkingController::class, 'notifications'])->name('notifications.index');
Route::post('/notifications/{id}/read', [NonWorkingController::class, 'markNotificationAsRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NonWorkingController::class, 'markAllNotificationsAsRead'])->name('notifications.read-all');
    Route::delete('/notifications/{id}', [NonWorkingController::class, 'deleteNotification'])->name('notifications.delete');
    Route::post('/notifications/clear-all', [NonWorkingController::class, 'clearAllNotifications'])->name('notifications.clear-all');
    Route::get('/notifications/unread-count', [NonWorkingController::class, 'getUnreadCount'])->name('notifications.unread-count');
    Route::get('/notifications/check-new', [NonWorkingController::class, 'checkNewNotifications'])->name('notifications.check-new');

    Route::get('/chat', [ChatController::class, 'NonWorkingIndex'])->name('chat');
    Route::post('/chat/send', [ChatController::class, 'sendMessage'])->name('chat.send');
    Route::prefix('chat')->name('chat.')->group(function () {
        Route::get('/contacts', [ChatController::class, 'getContacts'])->name('contacts');
        Route::get('/messages/{userId}', [ChatController::class, 'getMessages'])->name('messages');
        Route::get('/group/messages/{groupId}', [ChatController::class, 'getGroupMessages'])->name('group.messages');
        Route::post('/send', [ChatController::class, 'sendMessage'])->name('send');
        Route::post('/group/create', [ChatController::class, 'createGroup'])->name('group.create');
        Route::post('/mark-read', [ChatController::class, 'markAsRead'])->name('mark.read');
        Route::delete('/message/{messageId}', [ChatController::class, 'deleteMessage'])->name('delete');
        Route::get('/unread-count', [ChatController::class, 'getUnreadCount'])->name('unread');
    });

    Route::get('/saved', [WorkingController::class, 'savedAds'])->name('saved');

    Route::get('/franchise/apply', [WorkingController::class, 'showFranchiseApplicationForm'])->name('franchise.apply');
    Route::post('/franchise/apply', [WorkingController::class, 'submitFranchiseApplication'])->name('franchise.submit');
    Route::get('/franchise/status', [WorkingController::class, 'franchiseApplicationStatus'])->name('franchise.status');
    Route::post('/franchise/events/{event}/request', [WorkingController::class, 'requestFranchiseApply'])->name('franchise.request');
    Route::match(['get', 'post', 'delete'], '/franchise/cancel/{application}', [WorkingController::class, 'cancelFranchiseApplication'])->name('franchise.cancel');

    Route::get('/members/{user}', [MemberSubmissionController::class, 'showMember'])->name('members.show')->whereNumber('user');

    Route::get('/my-posts', [MemberSubmissionController::class, 'index'])->name('posts.index');
    Route::get('/my-posts/content', [MemberSubmissionController::class, 'createContent'])->name('posts.content.create');
    Route::post('/my-posts/content', [MemberSubmissionController::class, 'storeContent'])->name('posts.content.store');
    Route::get('/my-posts/content/{content}/edit', [MemberSubmissionController::class, 'editContent'])->name('posts.content.edit');
    Route::put('/my-posts/content/{content}', [MemberSubmissionController::class, 'updateContent'])->name('posts.content.update');
    Route::delete('/my-posts/content/{content}', [MemberSubmissionController::class, 'destroyContent'])->name('posts.content.destroy');
    Route::get('/my-posts/events', [MemberSubmissionController::class, 'createEvent'])->name('posts.events.create');
    Route::post('/my-posts/events', [MemberSubmissionController::class, 'storeEvent'])->name('posts.events.store');
    Route::get('/my-posts/events/{event}/edit', [MemberSubmissionController::class, 'editEvent'])->name('posts.events.edit');
    Route::put('/my-posts/events/{event}', [MemberSubmissionController::class, 'updateEvent'])->name('posts.events.update');
    Route::delete('/my-posts/events/{event}', [MemberSubmissionController::class, 'destroyEvent'])->name('posts.events.destroy');

});






//for document
// Document Management Routes



//for chat Message
// routes/web.php or routes/api.php
Route::middleware('auth')->group(function () {
    // Chat routes
    Route::prefix('chat')->group(function () {
        Route::get('/contacts', [ChatController::class, 'getContacts']);
        Route::get('/messages/{userId}', [ChatController::class, 'getMessages']);
        Route::get('/group/messages/{groupId}', [ChatController::class, 'getGroupMessages']);
        Route::post('/send', [ChatController::class, 'sendMessage']);
        Route::post('/group/create', [ChatController::class, 'createGroup']);
        Route::post('/mark-read', [ChatController::class, 'markAsRead']);
        Route::delete('/message/{messageId}', [ChatController::class, 'deleteMessage']);
        Route::get('/unread-count', [ChatController::class, 'getUnreadCount']);
    });
});
// Sub Admin Chat Routes
Route::prefix('subadmin')->middleware(['auth', 'role:sub_admin'])->group(function () {
    Route::get('/chat', [SubAdminController::class, 'chat'])->name('subadmin.chat');
    Route::get('/chat/{user}', [SubAdminController::class, 'chatWithUser'])->name('subadmin.chat.user');

    // API routes
    Route::get('/api/chat/contacts', [ChatController::class, 'getContacts']);
    Route::get('/api/chat/messages/{user}', [ChatController::class, 'getMessages']);
    Route::post('/api/chat/send', [ChatController::class, 'sendMessage']);
    Route::post('/api/chat/group/create', [ChatController::class, 'createGroup']);
});




//new chat routes
// In your routes/web.php or routes/subadmin.php
Route::prefix('subadmin')->middleware(['auth', 'role:sub_admin'])->group(function () {
    // Chat routes
    Route::get('/chat', [SubAdminController::class, 'chat'])->name('subadmin.chat');

    // API routes for chat
    Route::prefix('api/chat')->group(function () {
        Route::get('/contacts', [ChatController::class, 'getContacts']);
        Route::get('/messages/{userId}', [ChatController::class, 'getMessages']);
        Route::get('/group/messages/{groupId}', [ChatController::class, 'getGroupMessages']);
        Route::post('/send', [ChatController::class, 'sendMessage']);
        Route::post('/group/create', [ChatController::class, 'createGroup']);
        Route::get('/unread-count', [ChatController::class, 'getUnreadCount']);
    });
});





// Placeholder only when the real public/images file is missing.
Route::get('/images/{name}', function ($name) {
    $safe = basename((string) $name);
    $path = public_path('images/' . $safe);

    if (is_file($path)) {
        return response()->file($path);
    }

    $width = 400;
    $height = 200;
    $text = ucfirst(str_replace(['-', '.jpg', '.png', '.webp'], [' ', '', '', ''], $safe));

    $image = imagecreate($width, $height);
    $bg = imagecolorallocate($image, 240, 240, 240);
    $textColor = imagecolorallocate($image, 100, 100, 100);

    imagestring($image, 5, 150, 90, $text, $textColor);

    ob_start();
    imagejpeg($image);
    imagedestroy($image);
    $binary = ob_get_clean();

    return response($binary, 200)->header('Content-Type', 'image/jpeg');
})->name('placeholder');



Route::middleware(['auth', 'role:working'])->prefix('working')->name('working.')->group(function () {



       Route::post('/chat/send', [ChatController::class, 'sendMessage'])->name('chat.send');
Route::get('/chat', fn () => redirect()->route('nonWorking.chat'))->name('chat');

        Route::prefix('chat')->name('chat.')->group(function () {

            Route::get('/contacts', [ChatController::class, 'getContacts'])->name('contacts');
            Route::get('/messages/{userId}', [ChatController::class, 'getMessages'])->name('messages');
            Route::get('/group/messages/{groupId}', [ChatController::class, 'getGroupMessages'])->name('group.messages');

            Route::post('/send', [ChatController::class, 'sendMessage'])->name('send');
            Route::post('/group/create', [ChatController::class, 'createGroup'])->name('group.create');
            Route::post('/mark-read', [ChatController::class, 'markAsRead'])->name('mark.read');

            Route::delete('/message/{messageId}', [ChatController::class, 'deleteMessage'])->name('delete');
            Route::get('/unread-count', [ChatController::class, 'getUnreadCount'])->name('unread');

        });

    });

    Route::middleware(['auth', 'role:cbma_student'])->prefix('student')->name('student.')->group(function () {
        Route::get('/chat', [ChatController::class, 'StudentIndex'])->name('chat');
        Route::post('/chat/send', [ChatController::class, 'sendMessage'])->name('chat.send');

        Route::prefix('chat')->name('chat.')->group(function () {
            Route::get('/contacts', [ChatController::class, 'getContacts'])->name('contacts');
            Route::get('/messages/{userId}', [ChatController::class, 'getMessages'])->name('messages');
            Route::get('/group/messages/{groupId}', [ChatController::class, 'getGroupMessages'])->name('group.messages');
            Route::post('/send', [ChatController::class, 'sendMessage'])->name('send');
            Route::post('/group/create', [ChatController::class, 'createGroup'])->name('group.create');
            Route::post('/mark-read', [ChatController::class, 'markAsRead'])->name('mark.read');
            Route::delete('/message/{messageId}', [ChatController::class, 'deleteMessage'])->name('delete');
            Route::get('/unread-count', [ChatController::class, 'getUnreadCount'])->name('unread');
        });
    });



    Route::middleware(['auth', 'role:instructor_admin,instructor'])->prefix('instructor')->name('instructor.')->group(function () {
        Route::get('/chat', [ChatController::class, 'InstructorIndex'])->name('chat');

        Route::prefix('chat')->name('chat.')->group(function () {

            Route::get('/contacts', [ChatController::class, 'getContacts'])->name('contacts');
            Route::get('/messages/{userId}', [ChatController::class, 'getMessages'])->name('messages');
            Route::get('/group/messages/{groupId}', [ChatController::class, 'getGroupMessages'])->name('group.messages');
            Route::get('/group/eligible-members', [\App\Http\Controllers\Api\ChatController::class, 'eligibleGroupMembers'])->name('group.eligible-members');

            Route::post('/send', [ChatController::class, 'sendMessage'])->name('send');
            Route::post('/group/create', [ChatController::class, 'createGroup'])->name('group.create');
            Route::post('/mark-read', [ChatController::class, 'markAsRead'])->name('mark.read');

            Route::delete('/message/{messageId}', [ChatController::class, 'deleteMessage'])->name('delete');
            Route::get('/unread-count', [ChatController::class, 'getUnreadCount'])->name('unread');

        });

    });


    Route::prefix('guest')->name('guest.')->group(function () {
    // Dashboard
    Route::get('/', [GuestController::class, 'dashboard'])->name('dashboard');
    Route::get('/search', [GuestController::class, 'search'])->name('search');

    // Document Routes
    Route::prefix('documents')->name('documents.')->group(function () {
        Route::get('/', [GuestController::class, 'documents'])->name('index');
        Route::get('/{document}', [GuestController::class, 'showDocument'])->name('show');
        Route::get('/{document}/download', [GuestController::class, 'downloadDocument'])->name('download');
        Route::get('/{document}/view', [GuestController::class, 'viewDocument'])->name('view');
        Route::get('/{document}/verify-password', [GuestController::class, 'showPasswordForm'])->name('verify-password');
        Route::post('/{document}/verify-password', [GuestController::class, 'verifyDocumentPassword'])->name('verify-password.submit');
    });

    // Content Routes
    Route::prefix('contents')->name('contents.')->group(function () {
        Route::get('/', [GuestController::class, 'contents'])->name('index');
        Route::get('/{content}', [GuestController::class, 'showContent'])->name('show');
        Route::get('/{content}/download', [GuestController::class, 'downloadContent'])->name('download');
    });

    // Events + engagement (authenticated guests)
    Route::middleware(['auth', 'role:guest'])->group(function () {
        Route::get('/modules', [GuestController::class, 'modules'])->name('modules.index');
        Route::get('/modules/{module}', [GuestController::class, 'showModule'])->name('modules.show')->whereNumber('module');
        Route::get('/modules/{module}/attachments/{attachmentId}/download', [GuestController::class, 'downloadModuleAttachment'])
            ->name('modules.download-attachment')
            ->whereNumber('module');

        Route::prefix('events')->name('events.')->group(function () {
            Route::get('/', [GuestController::class, 'eventsIndex'])->name('index');
            Route::get('/registrations/{registration}/ticket', [EventRegistrationController::class, 'ticket'])->name('ticket');
            Route::get('/{event}', [GuestController::class, 'showEvent'])->name('show');
            Route::post('/{event}/apply', [EventRegistrationController::class, 'apply'])->name('apply');
            Route::get('/{event}/ticket', [EventRegistrationController::class, 'myTicket'])->name('my-ticket');
            Route::post('/{event}/like', [EventEngagementController::class, 'toggleLike'])->name('like');
            Route::post('/{event}/comments', [EventEngagementController::class, 'storeComment'])->name('comments.store');
            Route::delete('/comments/{comment}', [EventEngagementController::class, 'destroyComment'])->name('comments.destroy');
            Route::post('/{event}/repost', [MemberRepostController::class, 'toggleEvent'])->name('repost');
        });

        Route::post('/contents/{content}/like', [ContentEngagementController::class, 'toggleLike'])->name('contents.like');
        Route::post('/contents/{content}/comments', [ContentEngagementController::class, 'storeComment'])->name('contents.comments.store');
        Route::delete('/contents/comments/{comment}', [ContentEngagementController::class, 'destroyComment'])->name('contents.comments.destroy');
        Route::post('/contents/{content}/repost', [MemberRepostController::class, 'toggleContent'])->name('contents.repost');

        Route::get('/franchise/apply', [WorkingController::class, 'showFranchiseApplicationForm'])->name('franchise.apply');
        Route::post('/franchise/apply', [WorkingController::class, 'submitFranchiseApplication'])->name('franchise.submit');
        Route::get('/franchise/status', [WorkingController::class, 'franchiseApplicationStatus'])->name('franchise.status');
        Route::post('/franchise/events/{event}/request', [WorkingController::class, 'requestFranchiseApply'])->name('franchise.request');
        Route::match(['get', 'post', 'delete'], '/franchise/cancel/{application}', [WorkingController::class, 'cancelFranchiseApplication'])->name('franchise.cancel');

        Route::get('/my-posts', [MemberSubmissionController::class, 'index'])->name('posts.index');
        Route::get('/my-posts/content', [MemberSubmissionController::class, 'createContent'])->name('posts.content.create');
        Route::post('/my-posts/content', [MemberSubmissionController::class, 'storeContent'])->name('posts.content.store');
        Route::get('/my-posts/content/{content}/edit', [MemberSubmissionController::class, 'editContent'])->name('posts.content.edit');
        Route::put('/my-posts/content/{content}', [MemberSubmissionController::class, 'updateContent'])->name('posts.content.update');
        Route::delete('/my-posts/content/{content}', [MemberSubmissionController::class, 'destroyContent'])->name('posts.content.destroy');
        Route::get('/my-posts/events', [MemberSubmissionController::class, 'createEvent'])->name('posts.events.create');
        Route::post('/my-posts/events', [MemberSubmissionController::class, 'storeEvent'])->name('posts.events.store');
        Route::get('/my-posts/events/{event}/edit', [MemberSubmissionController::class, 'editEvent'])->name('posts.events.edit');
        Route::put('/my-posts/events/{event}', [MemberSubmissionController::class, 'updateEvent'])->name('posts.events.update');
        Route::delete('/my-posts/events/{event}', [MemberSubmissionController::class, 'destroyEvent'])->name('posts.events.destroy');

        Route::post('/documents/{document}/like', [DocumentEngagementController::class, 'toggleLike'])->name('documents.like');
        Route::post('/documents/{document}/comments', [DocumentEngagementController::class, 'storeComment'])->name('documents.comments.store');
        Route::delete('/documents/comments/{comment}', [DocumentEngagementController::class, 'destroyComment'])->name('documents.comments.destroy');
    });

    // Notification Routes
    Route::prefix('notifications')->name('notifications.')->group(function () {
        Route::get('/', [GuestController::class, 'notifications'])->name('index');
        Route::get('/{id}', [GuestController::class, 'showNotification'])->name('show');
    });

    // Authenticated Guest Routes (require login)
    Route::middleware('auth')->prefix('profile')->name('profile.')->group(function () {
        Route::get('/downloads', [GuestController::class, 'myDownloads'])->name('downloads');
        Route::get('/views', [GuestController::class, 'myViews'])->name('views');
        Route::post('/notifications/{id}/read', [GuestController::class, 'markNotificationRead'])->name('notifications.mark-read');
        Route::post('/notifications/mark-all-read', [GuestController::class, 'markAllNotificationsRead'])->name('notifications.mark-all-read');
        Route::delete('/notifications/clear-all', [GuestController::class, 'clearAllNotifications'])->name('notifications.clear-all');
    });
});



Route::get('/documents/{id}', [DocumentController::class, 'show'])
    ->name('documents.show');

Route::middleware('auth')->group(function () {
    Route::post('/documents/{document}/like', [DocumentEngagementController::class, 'toggleLike'])->name('documents.like');
    Route::post('/documents/{document}/comments', [DocumentEngagementController::class, 'storeComment'])->name('documents.comments.store');
    Route::delete('/documents/comments/{comment}', [DocumentEngagementController::class, 'destroyComment'])->name('documents.comments.destroy');
});


// Add this POST route (keep it)
Route::post('/login', function (\Illuminate\Http\Request $request) {
    $credentials = $request->validate([
        'email' => 'required|email',
        'password' => 'required',
    ]);

    if (! auth()->attempt($credentials, $request->boolean('remember_me') || $request->boolean('remember'))) {
        return back()
            ->withErrors(['email' => 'Invalid email or password. Please try again.'])
            ->onlyInput('email')
            ->with('error', 'Invalid email or password. Please try again.');
    }

    $user = auth()->user();

    // Member roles (guest / working / non_working) are API-only — no web session.
    if ($user->isMemberAccount()) {
        $message = \App\Models\User::memberWebAuthBlockedMessage('login');
        auth()->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return back()
            ->withErrors(['email' => $message])
            ->onlyInput('email')
            ->with('info', $message);
    }

    if ($user->archived_at) {
        \App\Services\UserArchiveService::restore($user, true);
        $user = $user->fresh();
        $request->session()->flash('success', 'Welcome back! Your account has been restored and activated.');
    } elseif (($user->status ?? 'active') === 'inactive' || $user->is_active === false) {
        auth()->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return back()
            ->withErrors(['email' => 'Your account is inactive.'])
            ->with('warning', 'Your account is inactive. Please contact an administrator.');
    }

    $request->session()->regenerate();

    if (method_exists($user, 'recordLogin')) {
        $user->recordLogin();
    }

    $pendingJoin = $request->session()->pull('pending_class_join_code');
    if ($pendingJoin && $user->role === 'cbma_student') {
        return redirect()->to(url('/student/join/qr/' . strtoupper((string) $pendingJoin)))
            ->with('success', 'Welcome back, ' . $user->name . '!');
    }

    return redirect()->intended(route($user->dashboardRouteName()))
        ->with('success', 'Welcome back, ' . $user->name . '!');
})->middleware('guest')->name('login.post');

Route::post('/register', function (\Illuminate\Http\Request $request) {
    $message = \App\Models\User::memberWebAuthBlockedMessage('register');

    return back()
        ->withInput($request->except('password', 'password_confirmation'))
        ->withErrors(['email' => $message])
        ->with('info', $message);
})->middleware('guest')->name('register.post');
