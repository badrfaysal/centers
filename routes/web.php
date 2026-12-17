<?php

use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\ChildController;
use App\Http\Controllers\DoctorSessionController;
use App\Http\Controllers\ParentPortalController;
use App\Http\Controllers\AdminParentNoteController;
use App\Http\Controllers\SpecialistController;
use App\Http\Controllers\WebsiteController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\DebtController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\WaitlistController;
use App\Http\Controllers\AiController;

// 1. الموقع الإلكتروني العام ومتابعة الحجز (Public)
Route::get('/site', [WebsiteController::class, 'index'])->name('website');
Route::post('/site/book', [WebsiteController::class, 'bookConsultation'])->name('website.book');
Route::get('/parent/my-bookings', [ParentPortalController::class, 'trackBookings'])->name('parent.bookings.track');
Route::post('/parent/my-bookings', [ParentPortalController::class, 'trackBookings'])->name('parent.bookings.lookup');

// مسار تسجيل الحضور بالـ QR للآباء (مفتوح للآباء بالكود أو الجلسة)
Route::get('/attendance/check-in', [\App\Http\Controllers\AttendanceController::class, 'parentCheckIn'])->name('attendance.parent_checkin');

// 2. Auth Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');

    Route::get('/register/portal', [\App\Http\Controllers\Auth\PortalRegisterController::class, 'showRegistrationForm'])->name('portal.register');
    Route::post('/register/portal', [\App\Http\Controllers\Auth\PortalRegisterController::class, 'register'])->name('portal.register.post');

    Route::get('/forgot-password', [\App\Http\Controllers\Auth\ForgotPasswordController::class, 'showForgotForm'])->name('forgot.password');
    Route::post('/forgot-password', [\App\Http\Controllers\Auth\ForgotPasswordController::class, 'resetPassword'])->name('forgot.password.post');
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// ==================== مسارات مشتركة لجميع المسجلين ====================
Route::middleware(['auth'])->group(function () {
    // الصفحة الرئيسية (توجّه كل دور لبوابته تلقائياً)
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // محرك إشعارات الدايناميك آيلاند الموحد لجميع الأدوار + تأكيد القراءة + التزامن المباشر للجلسات
    Route::get('/api/live-notifications', [DashboardController::class, 'getLiveNotifications'])->name('api.live-notifications');
    Route::get('/api/urgent-notifications', [DashboardController::class, 'getUrgentNotifications'])->name('api.urgent-notifications');
    Route::post('/api/notifications/ack', [DashboardController::class, 'acknowledgeNotification'])->name('api.notifications.ack');
    Route::get('/api/schedules/live', [ScheduleController::class, 'liveEvents'])->name('api.schedules.live');
});

// ==================== 1. مسارات الإدارة والاستقبال (admin, user) ====================
Route::middleware(['auth', 'role:admin,user'])->group(function () {
    // شاشة الانتظار والنداء الآلي للمركز
    Route::get('/center-screen', fn () => view('center-screen'))->name('center.screen');

    Route::get('/api/center-screen/notifications', function () {
        $notification = \Illuminate\Support\Facades\Cache::get('center_screen_notification');
        return response()->json($notification);
    })->name('api.center.screen');

    Route::get('/api/center-screen/waitlist', [WaitlistController::class, 'apiCenterScreenWaitlist']);

    // جدول وكالندر الجلسات العام وتوزيع الغرف
    Route::get('/calendar', [ScheduleController::class, 'index'])->name('calendar.index');
    Route::post('/schedules', [ScheduleController::class, 'store'])->name('schedules.store');
    Route::post('/schedule/{schedule}/attend-pay', [ScheduleController::class, 'storeAttendanceAndPayment'])->name('schedule.attend_pay');
    Route::post('/schedules/{schedule}/postpone-credit', [ScheduleController::class, 'postponeWithCredit'])->name('schedules.postpone_credit');
    Route::get('/api/check-prepaid', [ScheduleController::class, 'checkPrepaid'])->name('api.check_prepaid');
    Route::put('/schedules/{schedule}', [ScheduleController::class, 'update'])->name('schedules.update');
    Route::post('/api/schedules/{schedule}/quick-reassign', [ScheduleController::class, 'quickReassign'])->name('api.schedules.quick_reassign');
    Route::post('/schedules/transfer', [ScheduleController::class, 'transferSessions'])->name('schedules.transfer');
    Route::delete('/schedules/{schedule}', [ScheduleController::class, 'destroy'])->name('schedules.destroy');

    // إدارة وتأكيد طلبات الحجز والمواعيد
    Route::get('/bookings', [BookingController::class, 'index'])->name('bookings.index');
    Route::post('/bookings/{booking}/approve', [BookingController::class, 'approve'])->name('bookings.approve');
    Route::post('/bookings/{booking}/status', [BookingController::class, 'updateStatus'])->name('bookings.status');
    Route::delete('/bookings/{booking}', [BookingController::class, 'destroy'])->name('bookings.destroy');
    Route::get('/api/new-bookings', [BookingController::class, 'checkNewBookings'])->name('api.new-bookings');

    // إدارة وإنشاء وتعديل ملفات الأطفال
    Route::get('/children/create', [ChildController::class, 'create'])->name('children.create');
    Route::post('/children', [ChildController::class, 'store'])->name('children.store');
    Route::get('/children/{child}/edit', [ChildController::class, 'edit'])->name('children.edit');
    Route::get('/children/{child}/print', [ChildController::class, 'print'])->name('children.print');
    Route::put('/children/{child}', [ChildController::class, 'update'])->name('children.update');
    Route::post('/children/{child}/upload-medications', [ChildController::class, 'uploadMedications'])->name('children.upload_medications');
    Route::post('/children/{child}/tests', [ChildController::class, 'storeTest'])->name('children.tests.store');
    Route::delete('/children/tests/{test}', [ChildController::class, 'destroyTest'])->name('children.tests.destroy');

    // إدارة وتسجيل الأخصائيين
    Route::resource('specialists', SpecialistController::class);

    // شاشة ملاحظات وشكاوى أولياء الأمور لإدارة المركز
    Route::get('/admin/parent-notes', [AdminParentNoteController::class, 'index'])->name('admin.parent-notes.index');
    Route::post('/admin/parent-notes/{message}/reply', [AdminParentNoteController::class, 'reply'])->name('admin.parent-notes.reply');
    Route::post('/admin/parent-notes/{message}/urgent', [AdminParentNoteController::class, 'toggleUrgent'])->name('admin.parent-notes.urgent');
    Route::delete('/admin/parent-notes/{message}', [AdminParentNoteController::class, 'destroy'])->name('admin.parent-notes.destroy');

    // المالية والفواتير والديون والمصروفات والمرتبات
    Route::get('/finances', [FinanceController::class, 'index'])->name('finances.index');
    Route::get('/finances/create', [FinanceController::class, 'create'])->name('finances.create');
    Route::post('/finances', [FinanceController::class, 'store'])->name('finances.store');
    Route::get('/finances/{invoice}', [FinanceController::class, 'show'])->name('finances.show');
    Route::get('/finances/{invoice}/print', [FinanceController::class, 'print'])->name('invoices.print');
    Route::post('/finances/{invoice}/refund', [FinanceController::class, 'refund'])->name('finances.refund');
    Route::get('/api/specialist-price/{specialist}', [FinanceController::class, 'getSpecialistPrice'])->name('api.specialist.price');

    Route::get('/debts', [DebtController::class, 'index'])->name('debts.index');
    Route::post('/debts/{invoice}/pay', [DebtController::class, 'payDebt'])->name('debts.pay');

    Route::get('/expenses', [ExpenseController::class, 'index'])->name('expenses.index');
    Route::post('/expenses', [ExpenseController::class, 'store'])->name('expenses.store');
    Route::delete('/expenses/{expense}', [ExpenseController::class, 'destroy'])->name('expenses.destroy');

    Route::get('/payroll', [\App\Http\Controllers\PayrollController::class, 'index'])->name('payroll.index');
    Route::post('/payroll/pay', [\App\Http\Controllers\PayrollController::class, 'payAll'])->name('payroll.payAll');
    Route::post('/employees', [\App\Http\Controllers\EmployeeController::class, 'store'])->name('employees.store');
    Route::delete('/employees/{employee}', [\App\Http\Controllers\EmployeeController::class, 'destroy'])->name('employees.destroy');

    // قائمة الانتظار ومسح QR
    Route::get('/waitlists', [WaitlistController::class, 'index'])->name('waitlists.index');
    Route::post('/waitlists', [WaitlistController::class, 'store'])->name('waitlists.store');
    Route::patch('/waitlists/{waitlist}/status', [WaitlistController::class, 'updateStatus'])->name('waitlists.updateStatus');

    Route::get('/attendance/screen', [\App\Http\Controllers\AttendanceController::class, 'centerScreen'])->name('attendance.screen');
    Route::get('/attendance/scanner', [\App\Http\Controllers\AttendanceController::class, 'scanner'])->name('attendance.scanner');
    Route::get('/attendance/scan/{code}', [\App\Http\Controllers\AttendanceController::class, 'scan'])->name('attendance.scan');

    // مساعد الإدارة الذكي (Gemini AI Copilot)
    Route::post('/ai/admin/chat', [AiController::class, 'adminChat'])->name('ai.admin.chat');
});

// ==================== 2. مسارات الإدارة العليا فقط (admin) ====================
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
    Route::post('/settings', [SettingController::class, 'update'])->name('settings.update');
    Route::post('/settings/session-prices', [SettingController::class, 'updateSessionPrices'])->name('settings.session-prices');
    Route::post('/settings/theme-mode', [SettingController::class, 'updateThemeMode'])->name('settings.theme-mode');
    Route::post('/settings/ai', [SettingController::class, 'updateAiSettings'])->name('settings.ai.update');
    Route::post('/ai/test-connection', [AiController::class, 'testConnection'])->name('ai.test');

    Route::resource('users', \App\Http\Controllers\UserController::class)->except(['create', 'show', 'edit']);
    Route::get('/logs', [\App\Http\Controllers\AuditLogController::class, 'index'])->name('logs.index');
});

// ==================== 3. التقارير (admin, viewer) ====================
Route::middleware(['auth', 'role:admin,viewer'])->group(function () {
    Route::get('/reports', [\App\Http\Controllers\ReportController::class, 'index'])->name('reports.index');
    Route::post('/ai/reports/insights', [AiController::class, 'reportsInsights'])->name('ai.reports.insights');
});

// ==================== 4. مسارات الإدارة + الأخصائي (admin, user, specialist) ====================
Route::middleware(['auth', 'role:admin,user,specialist'])->group(function () {
    // أدوات الذكاء الاصطناعي للأخصائي وملف الطفل
    Route::post('/ai/specialist/parse-session', [AiController::class, 'parseSpecialistSession'])->name('ai.specialist.parse_session');
    Route::post('/ai/child/{child}/progress-report', [AiController::class, 'childProgressReport'])->name('ai.child.progress');
    Route::post('/ai/child/{child}/analyze-file', [AiController::class, 'analyzeMedicalFile'])->name('ai.child.analyze_file');
    // عرض قائمة وملفات الأطفال
    Route::get('/children', [ChildController::class, 'index'])->name('children.index');
    Route::get('/children/{child}', [ChildController::class, 'show'])->name('children.show');

    // بوابة الأخصائي والجدول والاعتذار والواجبات
    Route::get('/doctor-portal', [DoctorSessionController::class, 'index'])->name('doctor.portal');
    Route::get('/doctor-portal/log', [DoctorSessionController::class, 'create'])->name('doctor.sessions.create');
    Route::post('/doctor-portal/log', [DoctorSessionController::class, 'store'])->name('doctor.sessions.store');
    Route::post('/doctor-portal/reply-comment', [DoctorSessionController::class, 'replyComment'])->name('doctor.comment.reply');
    Route::post('/doctor-portal/reply-message', [DoctorSessionController::class, 'replyMessage'])->name('doctor.message.reply');

    Route::get('/doctor-portal/timetable', [ScheduleController::class, 'specialistTimetable'])->name('doctor.timetable');
    Route::post('/schedules/{schedule}/attendance', [ScheduleController::class, 'updateAttendance'])->name('schedules.attendance');
    Route::post('/doctor-portal/timetable/apologize-day', [ScheduleController::class, 'apologizeDay'])->name('doctor.timetable.apologize');
    Route::post('/doctor-portal/timetable/apologize-session/{sessionSchedule}', [ScheduleController::class, 'apologizeSession'])->name('doctor.timetable.apologizeSession');
    Route::post('/api/specialist-ready', [DashboardController::class, 'markSpecialistReady'])->name('api.specialist-ready');

    Route::get('/doctor-portal/homeworks', [\App\Http\Controllers\HomeworkController::class, 'index'])->name('doctor.homeworks.index');
    Route::post('/doctor-portal/homeworks', [\App\Http\Controllers\HomeworkController::class, 'store'])->name('doctor.homeworks.store');
    Route::get('/doctor-portal/homeworks/{homework}', [\App\Http\Controllers\HomeworkController::class, 'show'])->name('doctor.homeworks.show');
    Route::post('/doctor-portal/homeworks/{homework}/reply', [\App\Http\Controllers\HomeworkController::class, 'reply'])->name('doctor.homeworks.reply');

    // مكتبة الملفات والفيديوهات (رفع وحذف)
    Route::get('/media', [\App\Http\Controllers\MediaController::class, 'index'])->name('media.index');
    Route::post('/media', [\App\Http\Controllers\MediaController::class, 'store'])->name('media.store');
    Route::delete('/media/{id}', [\App\Http\Controllers\MediaController::class, 'destroy'])->name('media.destroy');
});

// ==================== 5. مسارات بوابة ولي الأمر (+ معاينة الإدارة) ====================
Route::middleware(['auth', 'role:parent,admin,user'])->group(function () {
    Route::get('/parent-portal/{code?}', [ParentPortalController::class, 'index'])->name('parent.portal');
    Route::post('/parent-portal/comment', [ParentPortalController::class, 'storeComment'])->name('parent.comment.store');
    Route::post('/parent-portal/message', [ParentPortalController::class, 'storeMessage'])->name('parent.message.store');
    Route::post('/parent-portal/rating', [ParentPortalController::class, 'storeRating'])->name('parent.rating.store');
    Route::post('/parent-portal/apologize/{sessionSchedule}', [ParentPortalController::class, 'apologizeSession'])->name('parent.session.apologize');

    Route::get('/parent-portal/{code}/homeworks', [\App\Http\Controllers\ParentHomeworkController::class, 'index'])->name('parent.homeworks.index');
    Route::get('/parent-portal/{code}/homeworks/{homework}', [\App\Http\Controllers\ParentHomeworkController::class, 'show'])->name('parent.homeworks.show');
    Route::post('/parent-portal/{code}/homeworks/{homework}/reply', [\App\Http\Controllers\ParentHomeworkController::class, 'reply'])->name('parent.homeworks.reply');

    Route::post('/sessions/{session}/homework-complete', [DoctorSessionController::class, 'completeHomework'])->name('homework.complete');
    Route::post('/ai/parent/chat', [AiController::class, 'parentChat'])->name('ai.parent.chat');
});

// تعليقات المكتبة متاحة لكل المسجلين (إدارة / أخصائي / ولي أمر)
Route::post('/media/{id}/comment', [\App\Http\Controllers\MediaController::class, 'comment'])
    ->name('media.comment')
    ->middleware(['auth', 'role:admin,user,specialist,parent']);

// TTS Proxy لشاشة النداء
Route::get('/api/tts', function (\Illuminate\Http\Request $request) {
    $text = $request->get('text');
    $url = "https://translate.google.com/translate_tts?ie=UTF-8&tl=ar&client=tw-ob&q=" . urlencode($text);

    $opts = [
        "http" => [
            "method" => "GET",
            "header" => "User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36\r\n"
        ]
    ];
    $context = stream_context_create($opts);
    $audio = @file_get_contents($url, false, $context);

    if ($audio) {
        return response($audio)->header('Content-Type', 'audio/mpeg');
    }
    return response('Error', 500);
})->name('api.tts')->middleware(['auth', 'role:admin,user']);
