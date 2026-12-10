<?php

use App\Http\Controllers\Admin\AdminMetricsController;
use App\Http\Controllers\Admin\AdvertPlacementController;
use App\Http\Controllers\Admin\AuditController;
use App\Http\Controllers\Admin\CompetitionAdminController;
use App\Http\Controllers\Admin\ContactListController;
use App\Http\Controllers\Admin\DataSalesController;
use App\Http\Controllers\Admin\EmailBrandingController;
use App\Http\Controllers\Admin\EmailCampaignController;
use App\Http\Controllers\Admin\EmailConfigurationController;
use App\Http\Controllers\Admin\EmailLogController;
use App\Http\Controllers\Admin\EmailTemplateController;
use App\Http\Controllers\Admin\FraudController;
use App\Http\Controllers\Admin\GatewayController;
use App\Http\Controllers\Admin\LanguageController;
use App\Http\Controllers\Admin\OrganizationController;
use App\Http\Controllers\Admin\PlanController as AdminPlanController;
use App\Http\Controllers\Admin\PromoCodeController;
use App\Http\Controllers\Admin\ReferralCodeController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SchoolLeadController as AdminSchoolLeadController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\SettlementController;
use App\Http\Controllers\Admin\SupportController;
use App\Http\Controllers\Admin\UserController;
/*
|--------------------------------------------------------------------------
| Mahadum.360 API (v1)
|--------------------------------------------------------------------------
| Auth = Sanctum (cookie for web SPA, bearer for mobile).
| Middleware chain on protected routes: auth:sanctum → identify.tenant → can:* .
|
| Two guard styles are used below:
|   • can:<permission>            → coarse capability (spatie permission string),
|                                   evaluated for the ACTIVE org (teams scope).
|   • can:<ability>,<binding>     → policy check w/ role + tenant ownership.
|
| Controllers referenced here are the "next layer" — generate them to match.
| Idempotency is required on money POSTs (wallet, subscriptions, payouts).
*/

use App\Http\Controllers\AdvertController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Billing\DataBundleController;
use App\Http\Controllers\Billing\InvoiceController;
use App\Http\Controllers\Billing\PlanController;
use App\Http\Controllers\Billing\StoryPurchaseController;
use App\Http\Controllers\Billing\FutureLanguagePurchaseController;
use App\Http\Controllers\Billing\SubscriptionController;
use App\Http\Controllers\Billing\TelcoController;
use App\Http\Controllers\Competition\CompetitionController;
use App\Http\Controllers\Competition\EntryController as CompetitionEntryController;
use App\Http\Controllers\Competition\VoteController as CompetitionVoteController;
use App\Http\Controllers\ConfigController;
use App\Http\Controllers\Content\CourseController;
use App\Http\Controllers\Content\CourseLevelController;
use App\Http\Controllers\Content\CoursePerformanceController;
use App\Http\Controllers\Content\LessonAnalyticsController;
use App\Http\Controllers\Content\LessonComponentController;
use App\Http\Controllers\Content\LessonController;
use App\Http\Controllers\Content\LibraryCollectionController;
use App\Http\Controllers\Content\LibrarySetController;
use App\Http\Controllers\Content\MediaController;
use App\Http\Controllers\Content\QuizImportController;
use App\Http\Controllers\Content\StoryController;
use App\Http\Controllers\Content\VideoMediaController;
use App\Http\Controllers\DeviceController;
use App\Http\Controllers\Family\ChoreController;
use App\Http\Controllers\Family\FamilyController;
use App\Http\Controllers\Family\FamilyGoalsController;
use App\Http\Controllers\Family\PracticePartnerController;
use App\Http\Controllers\Family\ReviewController;
use App\Http\Controllers\Family\WalletController;
use App\Http\Controllers\Gamification\AdController;
use App\Http\Controllers\Gamification\BadgeController;
use App\Http\Controllers\Gamification\HeartController;
use App\Http\Controllers\Gamification\LeaderboardController;
use App\Http\Controllers\Gamification\StreakController;
use App\Http\Controllers\GuideLibraryController;
use App\Http\Controllers\Identity\WebPushController;
use App\Http\Controllers\LanguageVoteController;
use App\Http\Controllers\Learning\AnswerController;
use App\Http\Controllers\Learning\AssessmentController;
use App\Http\Controllers\Learning\AssignmentSubmissionController;
use App\Http\Controllers\Learning\CoursePracticeInvitationController;
use App\Http\Controllers\Learning\EnrollmentController;
use App\Http\Controllers\Learning\LearnerAvatarController;
use App\Http\Controllers\Learning\LearnerTasksController;
use App\Http\Controllers\Learning\LessonCompletionController;
use App\Http\Controllers\Learning\LessonPlayController;
use App\Http\Controllers\Learning\LibraryLessonController;
use App\Http\Controllers\Learning\PathController;
use App\Http\Controllers\Learning\PracticeContactController;
use App\Http\Controllers\Learning\ProgressController;
use App\Http\Controllers\Learning\SpeakingSubmissionController;
use App\Http\Controllers\Learning\StoryCatalogController;
use App\Http\Controllers\Learning\StudyRewardController;
use App\Http\Controllers\Learning\TonePracticeInvitationController;
use App\Http\Controllers\MeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PricingController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Referral\PayoutController;
use App\Http\Controllers\Referral\ReferralController;
use App\Http\Controllers\School\ClassAssignmentController;
use App\Http\Controllers\School\ClassBadgeController;
use App\Http\Controllers\School\ClassCourseController;
use App\Http\Controllers\School\ClassLearnerInvitationController;
use App\Http\Controllers\School\ClassQuizReportController;
use App\Http\Controllers\School\RosterController;
use App\Http\Controllers\School\SchoolClassController;
use App\Http\Controllers\School\SchoolDashboardController;
use App\Http\Controllers\School\SchoolDirectoryController;
use App\Http\Controllers\School\SchoolJoinLinkController;
use App\Http\Controllers\School\SchoolReferralController;
use App\Http\Controllers\School\SeatController;
use App\Http\Controllers\School\TeacherCompensationController;
use App\Http\Controllers\School\TeacherProfileController;
use App\Http\Controllers\SchoolLeadController;
use App\Http\Controllers\Support\TicketController;
use App\Http\Controllers\Webhooks\PaymentWebhookController;
use App\Http\Controllers\Webhooks\SendgridWebhookController;
use App\Http\Controllers\Webhooks\TelcoWebhookController;
use App\Http\Controllers\WebsiteEditorController;
use App\Http\Middleware\RequireVerifiedEmail;
use App\Http\Middleware\RestrictChildProfile;
use App\Models\Course;
use App\Models\Payout;
use App\Models\SchoolClass;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {

    /* ---------------------------------------------------------------- public */
    Route::get('config', [ConfigController::class, 'show']);
    Route::get('pricing', [PricingController::class, 'index']);
    Route::get('public/competitions', [CompetitionController::class, 'index']);
    Route::get('public/competitions/{slug}', [CompetitionController::class, 'publicShow']);
    Route::get('adverts/active', [AdvertController::class, 'active']);
    Route::middleware('throttle:60,1')->group(function () {
        Route::post('adverts/{advertPlacement}/impression', [AdvertController::class, 'impression']);
        Route::post('adverts/{advertPlacement}/click', [AdvertController::class, 'click']);
    });

    Route::middleware('throttle:auth')->group(function () {
        Route::post('auth/register', [AuthController::class, 'register']);
        Route::post('auth/login', [AuthController::class, 'login']);
        Route::post('auth/google', [AuthController::class, 'google']);
        Route::post('auth/password/forgot', [PasswordController::class, 'forgot']);
        Route::post('auth/password/reset', [PasswordController::class, 'reset']);
        Route::post('leads/school', [SchoolLeadController::class, 'store']);
    });
    Route::get('class-invitations/{token}', [ClassLearnerInvitationController::class, 'show'])
        ->middleware('throttle:60,1');
    Route::get('teacher-invitations/{token}', [SchoolDirectoryController::class, 'showInvitation'])->middleware('throttle:60,1');
    Route::get('school-join/{token}', [SchoolJoinLinkController::class, 'preview'])->middleware('throttle:60,1');

    // Email verification link (clicked from the inbox; proven by the signature
    // + hash, so no bearer token is required).
    Route::get('email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');

    // Inbound webhooks — signature-verified + idempotent inside the controller.
    Route::post('webhooks/paystack', [PaymentWebhookController::class, 'paystack']);
    Route::post('webhooks/flutterwave', [PaymentWebhookController::class, 'flutterwave']);
    Route::post('webhooks/monnify', [PaymentWebhookController::class, 'monnify']);
    Route::get('stories/{story}/asset', [StoryCatalogController::class, 'asset'])
        ->middleware('throttle:120,1')->name('stories.asset');
    Route::get('stories/{story}/author-asset', [StoryController::class, 'asset'])
        ->middleware('throttle:120,1')->name('stories.authorAsset');
    Route::post('webhooks/telco/dlr', [TelcoWebhookController::class, 'dlr']);
    // SendGrid Event Webhook (token in the URL) — bounces/complaints → suppression.
    Route::post('webhooks/sendgrid/{token}', [SendgridWebhookController::class, 'handle']);

    // Recovery/session endpoints must remain available before verification.
    Route::middleware(['auth:sanctum', 'identify.tenant', 'min.app.version'])->group(function () {
        Route::get('me', [MeController::class, 'show']);
        Route::post('auth/refresh', [AuthController::class, 'refresh']);
        Route::delete('auth/token', [AuthController::class, 'logout']);
        Route::post('email/verification-notification', [EmailVerificationController::class, 'resend'])
            ->middleware([RestrictChildProfile::class, 'throttle:6,1']);
    });

    /* ------------------------------------------------------------- protected */
    Route::middleware(['auth:sanctum', RequireVerifiedEmail::class, 'identify.tenant', 'min.app.version', RestrictChildProfile::class])->group(function () {
        Route::post('future-languages/{slug}/checkout', [FutureLanguagePurchaseController::class, 'store'])->middleware('throttle:10,1');
        Route::get('future-language-purchases/{purchase}', [FutureLanguagePurchaseController::class, 'show']);
        Route::post('future-language-purchases/{purchase}/confirm', [FutureLanguagePurchaseController::class, 'confirm'])->middleware('throttle:10,1');
        Route::post('language-votes', [LanguageVoteController::class, 'store'])->middleware('throttle:10,1');
        Route::post('me/learner-profile', [MeController::class, 'ensureLearnerProfile']);
        Route::post('me/devices', [DeviceController::class, 'store']);
        Route::post('profiles/{learner}/switch', [ProfileController::class, 'switch'])
            ->can('view', 'learner');
        Route::post('profiles/exit', [ProfileController::class, 'exit']);
        Route::post('class-invitations/{token}/accept', [ClassLearnerInvitationController::class, 'accept'])
            ->middleware('throttle:20,1');

        // In-app notifications (database channel).
        Route::get('me/notifications', [NotificationController::class, 'index']);
        Route::post('me/notifications/read-all', [NotificationController::class, 'markAllRead']);
        Route::post('me/notifications/{id}/read', [NotificationController::class, 'markRead']);
        Route::post('teacher-invitations/{token}/accept', [SchoolDirectoryController::class, 'acceptInvitation'])->middleware('throttle:10,1');
        Route::get('me/push', [WebPushController::class, 'show']);
        Route::post('me/push', [WebPushController::class, 'store'])->middleware('throttle:10,1');
        Route::delete('me/push', [WebPushController::class, 'destroy']);

        /* ---- Content / CMS (content_owner) ---- */
        Route::get('website/documents', [WebsiteEditorController::class, 'index']);
        Route::get('website/guide-videos', [GuideLibraryController::class, 'videos']);
        Route::post('website/guide-videos', [GuideLibraryController::class, 'saveVideo']);
        Route::post('website/guide-videos/{video}', [GuideLibraryController::class, 'saveVideo']);
        Route::delete('website/guide-videos/{video}', [GuideLibraryController::class, 'deleteVideo']);
        Route::get('website/guide-faqs', [GuideLibraryController::class, 'faqs']);
        Route::post('website/guide-faqs', [GuideLibraryController::class, 'saveFaq']);
        Route::put('website/guide-faqs/{faq}', [GuideLibraryController::class, 'saveFaq']);
        Route::delete('website/guide-faqs/{faq}', [GuideLibraryController::class, 'deleteFaq']);
        Route::post('website/documents', [WebsiteEditorController::class, 'store']);
        Route::put('website/documents/{document}', [WebsiteEditorController::class, 'update']);
        Route::get('website/reports', [WebsiteEditorController::class, 'reports']);
        Route::get('website/votes.csv', [WebsiteEditorController::class, 'votesCsv']);
        Route::get('website/future-language-purchases', [WebsiteEditorController::class, 'futureLanguagePurchases']);
        Route::get('website/future-language-purchases.csv', [WebsiteEditorController::class, 'futureLanguagePurchasesCsv']);
        Route::get('courses', [CourseController::class, 'index']);
        Route::get('library-lessons', [LibraryLessonController::class, 'index']);
        Route::get('library-sets', [LibraryCollectionController::class, 'index']);
        Route::get('library-sets/{set}', [LibraryCollectionController::class, 'show']);
        Route::post('library-sets', [LibraryCollectionController::class, 'store'])->middleware('can:content.lessons.manage');
        Route::patch('library-sets/{set}', [LibraryCollectionController::class, 'update'])->middleware('can:content.lessons.manage');
        Route::delete('library-sets/{set}', [LibraryCollectionController::class, 'destroy'])->middleware('can:content.lessons.manage');
        Route::post('library-sets/{set}/publish', [LibraryCollectionController::class, 'publish'])->middleware('can:content.courses.publish');
        Route::post('library-sets/{set}/unpublish', [LibraryCollectionController::class, 'unpublish'])->middleware('can:content.courses.publish');
        Route::post('library-sets/{set}/archive', [LibraryCollectionController::class, 'archive'])->middleware('can:content.courses.publish');
        Route::post('library-sets/{set}/levels', [LibraryCollectionController::class, 'addLevel'])->middleware('can:content.lessons.manage');
        Route::post('library-sets/{set}/levels/reorder', [LibraryCollectionController::class, 'reorderLevels'])->middleware('can:content.lessons.manage');
        Route::patch('library-set-levels/{level}', [LibraryCollectionController::class, 'updateLevel'])->middleware('can:content.lessons.manage');
        Route::delete('library-set-levels/{level}', [LibraryCollectionController::class, 'deleteLevel'])->middleware('can:content.lessons.manage');
        Route::post('library-set-levels/{level}/lessons', [LibraryCollectionController::class, 'addLesson'])->middleware('can:content.lessons.manage');
        Route::post('library-set-levels/{level}/lessons/reorder', [LibraryCollectionController::class, 'reorderLessons'])->middleware('can:content.lessons.manage');
        Route::get('content/stories', [StoryController::class, 'index'])->middleware('can:content.courses.view');
        Route::post('content/stories', [StoryController::class, 'store'])->middleware('can:content.lessons.manage');
        Route::get('content/stories/{story}', [StoryController::class, 'show'])->middleware('can:content.courses.view');
        Route::patch('content/stories/{story}', [StoryController::class, 'update'])->middleware('can:content.lessons.manage');
        Route::delete('content/stories/{story}', [StoryController::class, 'destroy'])->middleware('can:content.lessons.manage');
        Route::post('content/stories/{story}/publish', [StoryController::class, 'publish'])->middleware('can:content.courses.publish');
        Route::post('content/stories/{story}/unpublish', [StoryController::class, 'unpublish'])->middleware('can:content.courses.publish');
        Route::post('content/stories/{story}/pages', [StoryController::class, 'addPage'])->middleware('can:content.lessons.manage');
        Route::post('content/stories/{story}/questions', [StoryController::class, 'addQuestion'])->middleware('can:content.quizzes.manage');
        Route::delete('content/stories/{story}/questions/{question}', [StoryController::class, 'deleteQuestion'])->middleware('can:content.quizzes.manage');
        Route::patch('content/stories/{story}/pages/{page}', [StoryController::class, 'updatePage'])->middleware('can:content.lessons.manage');
        Route::delete('content/stories/{story}/pages/{page}', [StoryController::class, 'deletePage'])->middleware('can:content.lessons.manage');
        Route::post('content/stories/{story}/upload', [StoryController::class, 'upload'])->middleware('can:content.media.upload');
        Route::get('courses/{course}', [CourseController::class, 'show'])->can('view', 'course');
        Route::post('courses', [CourseController::class, 'store'])->can('create', Course::class);
        Route::match(['put', 'patch'], 'courses/{course}', [CourseController::class, 'update'])->can('update', 'course');
        Route::delete('courses/{course}', [CourseController::class, 'destroy'])->can('delete', 'course');
        Route::post('courses/{course}/publish', [CourseController::class, 'publish'])->middleware('can:content.courses.publish');
        Route::post('courses/{course}/unpublish', [CourseController::class, 'unpublish'])->middleware('can:content.courses.publish');
        Route::post('courses/{course}/archive', [CourseController::class, 'archive'])->can('update', 'course');
        Route::post('courses/{course}/unarchive', [CourseController::class, 'unarchive'])->can('update', 'course');

        // course structure: levels → lessons → components
        Route::get('courses/{course}/levels', [CourseController::class, 'levels']);
        Route::post('courses/{course}/levels', [CourseLevelController::class, 'store'])
            ->middleware('can:content.lessons.manage');
        Route::post('courses/{course}/levels/reorder', [CourseLevelController::class, 'reorder'])
            ->middleware('can:content.lessons.manage');
        Route::match(['put', 'patch'], 'levels/{level}', [CourseLevelController::class, 'update'])
            ->middleware('can:content.lessons.manage');
        Route::delete('levels/{level}', [CourseLevelController::class, 'destroy'])
            ->middleware('can:content.lessons.manage');
        Route::get('levels/{level}/lessons', [LessonController::class, 'index']);
        Route::post('levels/{level}/lessons', [LessonController::class, 'store'])
            ->middleware('can:content.lessons.manage');
        Route::post('library-lessons', [LibrarySetController::class, 'store'])
            ->middleware('can:content.lessons.manage');
        Route::post('levels/{level}/lessons/reorder', [LessonController::class, 'reorder'])
            ->middleware('can:content.lessons.manage');
        Route::get('lessons/{lesson}', [LessonController::class, 'show'])->middleware('can:content.courses.view');
        Route::match(['put', 'patch'], 'lessons/{lesson}', [LessonController::class, 'update'])
            ->middleware('can:content.lessons.manage');
        Route::delete('lessons/{lesson}', [LessonController::class, 'destroy'])
            ->middleware('can:content.lessons.manage');

        Route::post('quiz-imports/parse', [QuizImportController::class, 'parse'])
            ->middleware('can:content.lessons.manage');
        Route::post('lessons/{lesson}/components', [LessonComponentController::class, 'store'])
            ->middleware('can:content.lessons.manage');
        Route::post('lessons/{lesson}/components/reorder', [LessonComponentController::class, 'reorder'])
            ->middleware('can:content.lessons.manage');
        Route::match(['put', 'patch'], 'components/{component}', [LessonComponentController::class, 'update'])
            ->middleware('can:content.lessons.manage');
        Route::delete('components/{component}', [LessonComponentController::class, 'destroy'])
            ->middleware('can:content.lessons.manage');
        Route::post('lessons/{lesson}/publish', [LessonController::class, 'publish'])
            ->middleware('can:content.courses.publish');
        Route::get('lessons/{lesson}/analytics', [LessonAnalyticsController::class, 'show'])
            ->middleware('can:analytics.lesson.view');
        Route::get('courses-performance', [CoursePerformanceController::class, 'index'])
            ->middleware('can:analytics.lesson.view');

        // Simple local-disk media upload (video/audio/image) → MediaAsset.
        Route::get('media', [MediaController::class, 'index'])
            ->middleware('can:content.media.upload');
        Route::get('media/orphans', [MediaController::class, 'orphans'])
            ->middleware('can:content.media.upload');
        Route::post('media/orphans/purge', [MediaController::class, 'purgeOrphans'])
            ->middleware('can:content.media.upload');
        Route::post('media/upload', [MediaController::class, 'upload'])
            ->middleware('can:content.media.upload');
        Route::post('content/videos/{video}/captions', [VideoMediaController::class, 'caption'])
            ->middleware('can:content.media.upload');
        Route::post('content/videos/{video}/transcode', [VideoMediaController::class, 'transcode'])
            ->middleware('can:content.media.upload');
        Route::patch('media/{asset}', [MediaController::class, 'update'])
            ->middleware('can:content.media.upload');
        Route::delete('media/{asset}', [MediaController::class, 'destroy'])
            ->middleware('can:content.media.upload');

        /* ---- Learning loop (learner / parent) ---- */
        Route::get('assessments/questions', [AssessmentController::class, 'questions']);
        Route::post('assessments', [AssessmentController::class, 'store']);
        // Record-level policy permits a learner to enroll themselves and a
        // parent to enroll only their own child. It deliberately excludes
        // staff who merely have progress-view access.
        Route::post('enrollments', [EnrollmentController::class, 'store']);
        Route::get('learning/stories', [StoryCatalogController::class, 'index']);
        Route::get('learning/stories/continue', [StoryCatalogController::class, 'continueReading']);
        Route::get('learning/stories/{story}', [StoryCatalogController::class, 'show']);
        Route::post('learning/stories/{story}/progress', [StoryCatalogController::class, 'saveProgress']);
        Route::post('learning/stories/{story}/answer', [StoryCatalogController::class, 'answer']);
        Route::post('learning/stories/{story}/purchase', [StoryPurchaseController::class, 'store'])->middleware('idempotency');
        Route::post('learning/story-purchases/{purchase}/confirm', [StoryPurchaseController::class, 'confirm']);
        Route::get('learners/{learner}/path', [PathController::class, 'show'])->can('view', 'learner');
        Route::get('learners/{learner}/progress', [ProgressController::class, 'show'])->can('view', 'learner');
        Route::put('learners/{learner}/learning-goal', [ProfileController::class, 'learningGoal'])->can('update', 'learner');
        Route::get('learners/{learner}/practice-contacts', [PracticeContactController::class, 'index'])->can('view', 'learner');
        Route::post('learning/study/heartbeat', [StudyRewardController::class, 'heartbeat'])->middleware('throttle:120,1');
        Route::post('learners/{learner}/avatar', [LearnerAvatarController::class, 'update'])->can('update', 'learner');
        Route::get('lessons/{lesson}/play', [LessonPlayController::class, 'show']);
        Route::post('lessons/{lesson}/progress', [ProgressController::class, 'store']);
        Route::post('components/{component}/answer', [AnswerController::class, 'store']);
        Route::post('lessons/{lesson}/complete', [LessonCompletionController::class, 'complete']);
        Route::post('speaking-submissions', [SpeakingSubmissionController::class, 'store']);
        Route::post('tone-practice/invitations', [TonePracticeInvitationController::class, 'store'])
            ->middleware('throttle:10,1');
        Route::get('tone-practice/invitations/{token}', [TonePracticeInvitationController::class, 'show'])
            ->middleware('throttle:30,1');
        Route::post('tone-practice/invitations/{token}/accept', [TonePracticeInvitationController::class, 'accept'])
            ->middleware('throttle:20,1');
        Route::post('course-practice/invitations', [CoursePracticeInvitationController::class, 'store'])
            ->middleware('throttle:10,1');
        Route::get('course-practice/invitations/{token}', [CoursePracticeInvitationController::class, 'show'])
            ->middleware('throttle:30,1');
        Route::post('course-practice/invitations/{token}/accept', [CoursePracticeInvitationController::class, 'accept'])
            ->middleware('throttle:20,1');
        Route::post('assignment-submissions', [AssignmentSubmissionController::class, 'store']);

        /* ---- Gamification ---- */
        Route::get('learners/{learner}/streak', [StreakController::class, 'show'])->can('view', 'learner');
        Route::post('streak/shield', [StreakController::class, 'shield']);
        Route::get('hearts', [HeartController::class, 'show']);
        Route::post('hearts/refill', [HeartController::class, 'refill']);
        Route::post('ads/request', [AdController::class, 'request']);
        Route::post('ads/{impression}/complete', [AdController::class, 'complete']);
        Route::post('ads/{impression}/progress', [AdController::class, 'progress']);
        Route::get('leagues/current', [LeaderboardController::class, 'current']);
        Route::get('leaderboard', [LeaderboardController::class, 'index']);
        Route::get('learners/{learner}/badges', [BadgeController::class, 'index'])->can('view', 'learner');

        /* ---- Family & wallet (parent) ---- */
        Route::get('family', [FamilyController::class, 'show'])->middleware('can:family.manage');
        Route::get('family/goals', [FamilyGoalsController::class, 'index'])->middleware('can:family.manage');
        Route::post('family/challenges', [FamilyGoalsController::class, 'createChallenge'])->middleware('can:family.manage');
        Route::post('family/pools', [FamilyGoalsController::class, 'createPool'])->middleware('can:family.manage');
        Route::post('family/pools/{pool}/movements', [FamilyGoalsController::class, 'movePool'])->middleware('can:family.wallet.fund');
        Route::put('family/alerts', [FamilyGoalsController::class, 'preferences'])->middleware('can:family.manage');
        Route::post('family/learners/{learner}/cheers', [FamilyGoalsController::class, 'cheer'])->middleware('can:family.manage');
        Route::get('learners/{learner}/cheers', [FamilyGoalsController::class, 'cheers']);
        Route::post('family/children', [FamilyController::class, 'addChild'])->middleware('can:family.manage');
        Route::get('family/children/{learner}/practice-partners', [PracticePartnerController::class, 'index'])->middleware('can:family.manage');
        Route::post('family/children/{learner}/practice-partners', [PracticePartnerController::class, 'store'])->middleware('can:family.manage');
        Route::delete('family/children/{learner}/practice-partners/{partner}', [PracticePartnerController::class, 'destroy'])->middleware('can:family.manage');
        Route::get('family/children/{learner}', [FamilyController::class, 'child'])
            ->middleware('can:family.manage');
        Route::put('family/children/{learner}/starting-level', [FamilyController::class, 'setStartingLevel'])
            ->middleware('can:family.manage');
        Route::put('family/children/{learner}/pin', [FamilyController::class, 'setChildPin'])
            ->middleware('can:family.manage');
        Route::get('wallet', [WalletController::class, 'show'])->middleware('can:family.wallet.view');
        Route::post('wallet/coins', [WalletController::class, 'buyCoins'])->middleware('can:family.wallet.fund');
        Route::post('wallet/fundings/{funding}/confirm', [WalletController::class, 'confirm'])
            ->middleware(['can:family.wallet.view', 'throttle:20,1']);
        Route::get('chores', [ChoreController::class, 'index'])->middleware('can:family.chores.manage');
        Route::get('learners/{learner}/tasks', [LearnerTasksController::class, 'index']);
        Route::post('chores/{chore}/submissions', [LearnerTasksController::class, 'submitChore']);
        Route::post('chores', [ChoreController::class, 'store'])->middleware('can:family.chores.manage');
        Route::post('chores/{chore}/review', [ChoreController::class, 'review'])->middleware('can:family.chores.review');
        Route::get('reviews/pending', [ReviewController::class, 'pending'])->middleware('can:family.reviews.handle');
        Route::post('assignment-submissions/{submission}/review', [ReviewController::class, 'review'])->middleware('can:family.reviews.handle');
        Route::post('class-assignment-submissions/{submission}/review', [ReviewController::class, 'reviewClassAssignment'])->middleware('can:family.reviews.handle');

        // money POSTs → idempotent
        Route::middleware('idempotency')->group(function () {
            Route::post('wallet/fund', [WalletController::class, 'fund'])->middleware('can:family.wallet.fund');
            Route::post('wallet/transfer', [WalletController::class, 'transfer'])->middleware('can:family.wallet.fund');
        });

        /* ---- Billing ---- */
        Route::get('plans', [PlanController::class, 'index']);
        Route::get('subscriptions', [SubscriptionController::class, 'index'])
            ->middleware('can:billing.subscriptions.manage');
        Route::get('subscriptions/gateways', [SubscriptionController::class, 'gateways'])
            ->middleware('can:billing.subscriptions.manage');
        Route::get('telco/status', [TelcoController::class, 'status'])->middleware('can:billing.telco.view');
        Route::post('telco/otp/request', [TelcoController::class, 'requestOtp'])
            ->middleware(['can:billing.telco.manage', 'throttle:6,1']);
        Route::post('telco/otp/verify', [TelcoController::class, 'verifyOtp'])
            ->middleware(['can:billing.telco.manage', 'throttle:10,1']);
        Route::post('telco/subscribe', [TelcoController::class, 'subscribe'])->middleware('can:billing.telco.manage');
        Route::post('subscriptions/{subscription}/cancel', [SubscriptionController::class, 'cancel'])
            ->middleware('can:billing.subscriptions.manage');
        Route::post('subscriptions/{subscription}/confirm', [SubscriptionController::class, 'confirm'])
            ->middleware('can:billing.subscriptions.manage');
        Route::get('data-bundles', [DataBundleController::class, 'index']);
        Route::get('data-bundles/providers', [DataBundleController::class, 'providers']);
        Route::get('data-bundles/networks', [DataBundleController::class, 'networks']);
        Route::get('data-bundles/offers', [DataBundleController::class, 'offers']);
        Route::get('data-bundles/billers', [DataBundleController::class, 'billers']);
        Route::post('data-bundles/events', [DataBundleController::class, 'event'])->middleware('throttle:120,1');
        Route::get('data-bundles/purchases', [DataBundleController::class, 'history'])
            ->middleware('can:billing.databundles.manage');
        Route::get('data-bundles/purchases/verify', [DataBundleController::class, 'verify'])
            ->middleware('can:billing.databundles.manage');
        Route::get('data-bundles/purchases/{purchase}', [DataBundleController::class, 'show'])
            ->middleware('can:billing.databundles.manage');

        // Preview a promo code against a plan (no side effects) before checkout.
        Route::post('subscriptions/promo-preview', [SubscriptionController::class, 'promoPreview'])
            ->middleware('can:billing.subscriptions.manage');

        Route::middleware('idempotency')->group(function () {
            Route::post('subscriptions', [SubscriptionController::class, 'store'])
                ->middleware('can:billing.subscriptions.manage');
            Route::post('subscriptions/{subscription}/change', [SubscriptionController::class, 'change'])
                ->middleware('can:billing.subscriptions.manage');
            Route::post('subscriptions/{subscription}/retry', [SubscriptionController::class, 'retry'])
                ->middleware('can:billing.subscriptions.manage');
            Route::post('data-bundles/purchase', [DataBundleController::class, 'purchase'])
                ->middleware('can:billing.databundles.manage');
        });

        /* ---- Referrals & payouts ---- */
        Route::get('referral-code', [ReferralController::class, 'code'])->middleware('can:referrals.view');
        Route::get('referrals/summary', [ReferralController::class, 'summary'])->middleware('can:referrals.view');
        // Any authenticated account may read activity from its own codes.
        // Code issuance, invitations and school access retain their role guards.
        Route::get('referrals/activations', [ReferralController::class, 'activations']);
        Route::get('referrals/invitations', [ReferralController::class, 'invitations'])->middleware('can:referrals.view');
        Route::post('referrals/invitations', [ReferralController::class, 'invite'])->middleware('can:referrals.view');
        Route::get('payouts', [PayoutController::class, 'index'])->can('viewAny', Payout::class);
        Route::middleware('idempotency')->group(function () {
            Route::post('payouts/request', [PayoutController::class, 'store'])->can('create', Payout::class);
        });

        /* ---- Teacher class compensation (own accrual; distinct from referrals) ---- */
        Route::get('teacher-compensation/summary', [TeacherCompensationController::class, 'summary'])
            ->middleware('can:commissions.view');
        Route::middleware('idempotency')->group(function () {
            Route::post('teacher-compensation/payouts/request', [TeacherCompensationController::class, 'requestPayout'])
                ->middleware('can:payouts.request');
        });

        /* ---- School operations (org-scoped) ---- */
        Route::get('teacher/profile', [TeacherProfileController::class, 'show']);
        Route::put('teacher/profile', [TeacherProfileController::class, 'update']);
        Route::prefix('schools/{organization}')->group(function () {
            Route::get('dashboard', [SchoolDashboardController::class, 'show'])->middleware('can:schools.dashboard.view');
            Route::get('teachers', [SchoolClassController::class, 'teachers'])->middleware('can:schools.classes.manage');
            Route::get('students', [SchoolDirectoryController::class, 'students'])->middleware('can:schools.roster.view');
            Route::get('teacher-directory', [SchoolDirectoryController::class, 'teachers'])->middleware('can:schools.classes.manage');
            Route::post('teacher-invitations', [SchoolDirectoryController::class, 'invite'])->middleware('can:schools.classes.manage');
            Route::post('teachers/import', [SchoolDirectoryController::class, 'importTeachers'])->middleware('can:schools.classes.manage');
            Route::post('teacher-invitations/{invitation}/revoke', [SchoolDirectoryController::class, 'revoke'])->middleware('can:schools.classes.manage');
            Route::post('students/import', [RosterController::class, 'import'])->middleware('can:schools.roster.import');
            Route::get('join-link', [SchoolJoinLinkController::class, 'show'])->middleware('can:schools.roster.import');
            Route::post('join-link', [SchoolJoinLinkController::class, 'rotate'])->middleware('can:schools.roster.import');
            Route::delete('join-link', [SchoolJoinLinkController::class, 'revoke'])->middleware('can:schools.roster.import');
            Route::get('seats', [SeatController::class, 'index'])->middleware('can:schools.seats.view');
            Route::get('seats/inactive', [SeatController::class, 'inactive'])->middleware('can:schools.seats.view');
            Route::post('seats/inactive/{learner}/release', [SeatController::class, 'release'])->middleware('can:schools.seats.purchase');
            Route::post('seats/purchase', [SeatController::class, 'purchase'])->middleware('can:schools.seats.purchase');
            Route::get('invoices', [InvoiceController::class, 'index'])->middleware('can:billing.invoices.view');
            Route::get('invoices/gateways', [InvoiceController::class, 'gateways'])->middleware('can:billing.invoices.manage');
            Route::get('invoices/{invoice}/pdf', [InvoiceController::class, 'download'])->middleware('can:billing.invoices.view');
            Route::post('invoices/{invoice}/confirm', [InvoiceController::class, 'confirm'])->middleware('can:billing.invoices.view');
            Route::post('invoices/{invoice}/promo', [InvoiceController::class, 'applyPromo'])->middleware('can:billing.invoices.manage');
            Route::post('invoices/{invoice}/pay', [InvoiceController::class, 'pay'])->middleware('can:billing.invoices.manage');
            Route::get('referrals/summary', [SchoolReferralController::class, 'summary'])->middleware('can:referrals.view');
            Route::get('referrals/activations', [SchoolReferralController::class, 'activations'])->middleware('can:referrals.view');
            Route::middleware('idempotency')->group(function () {
                Route::post('referrals/payouts/request', [SchoolReferralController::class, 'requestPayout'])
                    ->middleware('can:payouts.request');
            });
        });
        Route::get('classes', [SchoolClassController::class, 'index'])->can('viewAny', SchoolClass::class);
        Route::post('school-join/{token}', [SchoolJoinLinkController::class, 'join'])->middleware('throttle:20,1');
        Route::get('classes/{class}', [SchoolClassController::class, 'show'])->can('view', 'class');
        Route::get('classes/{class}/analytics', [SchoolClassController::class, 'analytics'])
            ->can('view', 'class')
            ->middleware('can:schools.analytics.view');
        Route::get('classes/{class}/analytics/{learner}', [SchoolClassController::class, 'studentAnalytics'])
            ->can('view', 'class')->middleware('can:schools.analytics.view');
        Route::post('classes', [SchoolClassController::class, 'store'])->can('create', SchoolClass::class);
        Route::match(['put', 'patch'], 'classes/{class}', [SchoolClassController::class, 'update'])->can('update', 'class');
        Route::get('classes/{class}/available-learners', [SchoolClassController::class, 'availableLearners'])->can('update', 'class');
        Route::post('classes/{class}/learners', [SchoolClassController::class, 'addLearner'])->can('update', 'class');
        Route::post('classes/{class}/invitations', [ClassLearnerInvitationController::class, 'store'])->can('update', 'class');
        Route::get('classes/{class}/invitations', [ClassLearnerInvitationController::class, 'index'])->can('view', 'class');
        Route::post('classes/{class}/invitations/{invitation}/resend', [ClassLearnerInvitationController::class, 'resend'])->can('update', 'class');
        Route::post('classes/{class}/invitations/{invitation}/cancel', [ClassLearnerInvitationController::class, 'cancel'])->can('update', 'class');

        /* ---- Teacher course assignment (own class; current + future learners) ---- */
        Route::get('classes/{class}/courses', [ClassCourseController::class, 'index'])->can('view', 'class');
        Route::get('classes/{class}/courses/{course}/outline', [ClassCourseController::class, 'outline'])->can('view', 'class');
        Route::post('classes/{class}/courses/{course}', [ClassCourseController::class, 'store'])->can('update', 'class');
        Route::delete('classes/{class}/courses/{course}', [ClassCourseController::class, 'destroy'])->can('update', 'class');

        /* ---- Class assignments (teacher → own class; schools.assignments.{create,review}) ---- */
        Route::get('classes/{class}/assignments', [ClassAssignmentController::class, 'index'])->can('view', 'class');
        Route::get('classes/{class}/quizzes', [ClassQuizReportController::class, 'index'])->can('view', 'class');
        Route::get('classes/{class}/quiz-attempts/{attempt}', [ClassQuizReportController::class, 'show'])->can('view', 'class');
        Route::get('classes/{class}/assignment-lessons', [ClassAssignmentController::class, 'lessons'])->can('view', 'class');
        Route::get('classes/{class}/assignments/completion', [ClassAssignmentController::class, 'completion'])->can('view', 'class');
        Route::post('classes/{class}/assignments', [ClassAssignmentController::class, 'store'])
            ->middleware('can:schools.assignments.create');
        Route::get('classes/{class}/assignments/{assignment}', [ClassAssignmentController::class, 'show'])->can('view', 'class');
        Route::post('class-assignments/{assignment}/submissions', [ClassAssignmentController::class, 'submit']);
        Route::post('classes/{class}/assignments/{assignment}/submissions/{submission}/grade', [ClassAssignmentController::class, 'grade'])
            ->middleware('can:schools.assignments.review');
        Route::post('classes/{class}/students/{learner}/badges', [ClassBadgeController::class, 'award'])
            ->middleware('can:schools.badges.award');

        /* ---- Language & Culture competition ---- */
        // Browsing + voting are open to any signed-in user; entering is permissioned.
        Route::get('competitions', [CompetitionController::class, 'index']);
        Route::get('competitions/mine', [CompetitionEntryController::class, 'mine']);
        Route::get('competitions/{competition}', [CompetitionController::class, 'show']);
        Route::post('competitions/{competition}/entries', [CompetitionEntryController::class, 'store'])
            ->middleware('can:competitions.enter');
        Route::post('competitions/{competition}/entries/{entry}/guardian-approve', [CompetitionEntryController::class, 'approveAsGuardian'])
            ->middleware('can:competitions.enter');
        Route::post('competitions/{competition}/entries/{entry}/vote', [CompetitionVoteController::class, 'store']);

        /* ---- Support (any authenticated user) ---- */
        Route::get('support/tickets', [TicketController::class, 'index']);
        Route::post('support/tickets', [TicketController::class, 'store']);
        Route::post('support/tickets/{ticket}/messages', [TicketController::class, 'reply']);

        /* ---- Super Admin (global, unscoped) ---- */
        Route::prefix('admin')->group(function () {
            Route::get('metrics', [AdminMetricsController::class, 'index'])->middleware('can:analytics.platform.view');
            Route::get('billing/health', [AdminMetricsController::class, 'billingHealth'])->middleware('can:billing.health.view');
            Route::get('settlements', [SettlementController::class, 'index'])->middleware('can:settlements.view');
            Route::get('payouts', [PayoutController::class, 'adminIndex'])->middleware('can:payouts.view');
            Route::post('payouts/{payout}/approve', [PayoutController::class, 'approve'])->can('approve', 'payout');
            Route::post('payouts/{payout}/reject', [PayoutController::class, 'reject'])->middleware('can:payouts.approve');
            Route::get('promo-codes', [PromoCodeController::class, 'index'])->middleware('can:promocodes.manage');
            Route::post('promo-codes', [PromoCodeController::class, 'store'])->middleware('can:promocodes.manage');
            Route::delete('promo-codes/{promoCode}', [PromoCodeController::class, 'destroy'])->middleware('can:promocodes.manage');
            Route::get('organizations', [OrganizationController::class, 'index'])->middleware('can:organizations.view');
            Route::get('organizations/{organization}', [OrganizationController::class, 'show'])->middleware('can:organizations.view');
            Route::post('organizations', [OrganizationController::class, 'store'])->middleware('can:organizations.manage');
            Route::post('organizations/{organization}/invite-admin', [OrganizationController::class, 'inviteAdmin'])
                ->middleware('can:organizations.manage');
            Route::get('leads/school', [AdminSchoolLeadController::class, 'index'])->middleware('can:organizations.leads.view');
            Route::match(['put', 'patch'], 'organizations/{organization}', [OrganizationController::class, 'update'])
                ->middleware('can:organizations.manage');
            Route::post('organizations/{organization}/activate', [OrganizationController::class, 'activate'])
                ->middleware('can:organizations.activate');
            Route::post('organizations/{organization}/status', [OrganizationController::class, 'setStatus'])
                ->middleware('can:organizations.manage');

            // Adverts (banner-ad placements)
            Route::get('adverts', [AdvertPlacementController::class, 'index'])->middleware('can:adverts.view');
            Route::get('adverts/{advertPlacement}', [AdvertPlacementController::class, 'show'])->middleware('can:adverts.view');
            Route::post('adverts', [AdvertPlacementController::class, 'store'])->middleware('can:adverts.manage');
            Route::match(['put', 'patch'], 'adverts/{advertPlacement}', [AdvertPlacementController::class, 'update'])
                ->middleware('can:adverts.manage');
            Route::post('adverts/{advertPlacement}/toggle', [AdvertPlacementController::class, 'toggleActive'])
                ->middleware('can:adverts.manage');
            Route::delete('adverts/{advertPlacement}', [AdvertPlacementController::class, 'destroy'])
                ->middleware('can:adverts.manage');

            // Users & access control
            Route::get('users', [UserController::class, 'index'])->middleware('can:users.view');
            Route::post('users', [UserController::class, 'store'])->middleware('can:users.manage');
            Route::get('users/{user}', [UserController::class, 'show'])->middleware('can:users.view');
            Route::get('users/{user}/referrals', [UserController::class, 'referrals'])->middleware('can:users.view');
            Route::post('users/{user}/roles', [UserController::class, 'assignRole'])->middleware('can:roles.assign');
            Route::post('users/{user}/status', [UserController::class, 'setStatus'])->middleware('can:users.manage');
            Route::get('roles', [RoleController::class, 'index'])->middleware('can:roles.view');
            Route::get('audit-logs', [AuditController::class, 'index'])->middleware('can:audit.view');

            // Support triage
            Route::get('support-tickets', [SupportController::class, 'index'])->middleware('can:support.handle');
            Route::match(['put', 'patch'], 'support-tickets/{ticket}', [SupportController::class, 'update'])->middleware('can:support.handle');
            Route::post('support-tickets/{ticket}/messages', [SupportController::class, 'addMessage'])->middleware('can:support.handle');

            // Subscription plan pricing
            Route::get('plans', [AdminPlanController::class, 'index'])->middleware('can:billing.plans.manage');
            Route::post('plans', [AdminPlanController::class, 'store'])->middleware('can:billing.plans.manage');
            Route::match(['put', 'patch'], 'plans/{plan}', [AdminPlanController::class, 'update'])->middleware('can:billing.plans.manage');

            // Language & Culture competition (organise / moderate / judge)
            Route::get('competitions', [CompetitionAdminController::class, 'index'])->middleware('can:competitions.manage');
            Route::get('competitions/{competition}', [CompetitionAdminController::class, 'show'])->middleware('can:competitions.manage');
            Route::post('competitions', [CompetitionAdminController::class, 'store'])->middleware('can:competitions.manage');
            Route::match(['put', 'patch'], 'competitions/{competition}', [CompetitionAdminController::class, 'update'])->middleware('can:competitions.manage');
            Route::post('competitions/{competition}/status', [CompetitionAdminController::class, 'setStatus'])->middleware('can:competitions.manage');
            Route::post('competitions/{competition}/entries/{entry}/moderate', [CompetitionAdminController::class, 'moderateEntry'])->middleware('can:competitions.manage');
            Route::post('competitions/{competition}/judge', [CompetitionAdminController::class, 'judge'])->middleware('can:competitions.manage');

            // Language activation
            Route::get('languages', [LanguageController::class, 'index'])->middleware('can:content.languages.manage');
            Route::post('languages/reorder', [LanguageController::class, 'reorder'])->middleware('can:content.languages.manage');
            Route::match(['put', 'patch'], 'languages/{language}', [LanguageController::class, 'update'])->middleware('can:content.languages.manage');

            // Referral fraud review (FR-7.5 velocity flags)
            Route::get('referrals/codes', [ReferralCodeController::class, 'index'])->middleware('can:analytics.platform.view');
            Route::get('referrals/flagged', [FraudController::class, 'index'])->middleware('can:referrals.fraud.review');
            Route::post('referrals/{referralCode}/clear', [FraudController::class, 'clear'])->middleware('can:referrals.fraud.review');
            Route::post('referrals/{referralCode}/freeze', [FraudController::class, 'freeze'])->middleware('can:referrals.fraud.review');

            // System settings (DB-backed overrides of config defaults)
            Route::get('settings', [SettingsController::class, 'index'])->middleware('can:system.settings.manage');
            Route::match(['put', 'patch'], 'settings', [SettingsController::class, 'update'])->middleware('can:system.settings.manage');
            Route::get('email-configuration', [EmailConfigurationController::class, 'show'])->middleware('can:system.settings.manage');
            Route::put('email-configuration', [EmailConfigurationController::class, 'update'])->middleware('can:system.settings.manage');
            Route::post('email-configuration/test', [EmailConfigurationController::class, 'test'])->middleware('can:system.settings.manage');
            Route::get('email-branding', [EmailBrandingController::class, 'show'])->middleware('can:emails.templates.view');
            Route::put('email-branding', [EmailBrandingController::class, 'update'])->middleware('can:emails.templates.manage');

            // Reports
            Route::get('reports/data-sales', [DataSalesController::class, 'index'])->middleware('can:analytics.platform.view');
            Route::get('reports/income', [ReportController::class, 'income'])->middleware('can:analytics.platform.view');
            Route::get('reports/growth', [ReportController::class, 'growth'])->middleware('can:analytics.platform.view');
            Route::get('reports/subscriptions', [ReportController::class, 'subscriptions'])->middleware('can:analytics.platform.view');
            Route::get('reports/subscriptions/records', [ReportController::class, 'subscriptionRecords'])->middleware('can:analytics.platform.view');
            Route::get('reports/referrals', [ReportController::class, 'referrals'])->middleware('can:analytics.platform.view');
            Route::get('reports/org-activity', [ReportController::class, 'orgActivity'])->middleware('can:analytics.platform.view');
            Route::get('reports/renewals', [ReportController::class, 'renewals'])->middleware('can:analytics.platform.view');
            Route::get('reports/users/export', [ReportController::class, 'usersExport'])->middleware('can:analytics.platform.view');

            // Email — campaigns (compose / target / send / schedule)
            Route::get('email-campaigns', [EmailCampaignController::class, 'index'])->middleware('can:emails.campaigns.manage');
            Route::post('email-campaigns', [EmailCampaignController::class, 'store'])->middleware('can:emails.campaigns.manage');
            Route::get('email-campaigns/{emailCampaign}', [EmailCampaignController::class, 'show'])->middleware('can:emails.campaigns.manage');
            Route::post('email-campaigns/{emailCampaign}/test', [EmailCampaignController::class, 'test'])->middleware('can:emails.campaigns.manage');
            Route::post('email-campaigns/{emailCampaign}/send', [EmailCampaignController::class, 'send'])->middleware('can:emails.campaigns.manage');
            Route::post('email-campaigns/{emailCampaign}/cancel', [EmailCampaignController::class, 'cancel'])->middleware('can:emails.campaigns.manage');
            Route::get('email-campaigns/{emailCampaign}/recipients', [EmailCampaignController::class, 'recipients'])->middleware('can:emails.campaigns.manage');

            // Email — log of every outbound message (§7)
            Route::get('email-log', [EmailLogController::class, 'index'])->middleware('can:emails.log.view');
            Route::get('email-log/{emailLog}', [EmailLogController::class, 'show'])->middleware('can:emails.log.view');

            // Email — transactional template registry, live preview, and customization
            Route::get('email-templates', [EmailTemplateController::class, 'index'])->middleware('can:emails.templates.view');
            Route::get('email-templates/{key}', [EmailTemplateController::class, 'show'])->middleware('can:emails.templates.view');
            Route::get('email-templates/{key}/preview', [EmailTemplateController::class, 'preview'])->middleware('can:emails.templates.view');
            Route::put('email-templates/{key}', [EmailTemplateController::class, 'update'])->middleware('can:emails.templates.manage');
            Route::delete('email-templates/{key}', [EmailTemplateController::class, 'destroy'])->middleware('can:emails.templates.manage');

            // Email — contact lists + upload pipeline (super-admin-only)
            Route::get('contact-lists', [ContactListController::class, 'index'])->middleware('can:emails.contacts.manage');
            Route::post('contact-lists', [ContactListController::class, 'store'])->middleware('can:emails.contacts.manage');
            Route::get('contact-lists/{contactList}', [ContactListController::class, 'show'])->middleware('can:emails.contacts.manage');
            Route::post('contact-lists/{contactList}/import/preview', [ContactListController::class, 'previewImport'])->middleware('can:emails.contacts.manage');
            Route::post('contact-lists/{contactList}/import', [ContactListController::class, 'import'])->middleware('can:emails.contacts.manage');
            Route::get('contact-lists/{contactList}/uploads', [ContactListController::class, 'uploads'])->middleware('can:emails.contacts.manage');
            Route::post('contact-lists/{contactList}/uploads/{batch}/rollback', [ContactListController::class, 'rollbackUpload'])->middleware('can:emails.contacts.manage');
            Route::post('contact-lists/{contactList}/contacts', [ContactListController::class, 'storeContact'])->middleware('can:emails.contacts.manage');
            Route::match(['put', 'patch'], 'contact-lists/{contactList}/contacts/{contact}', [ContactListController::class, 'updateContact'])->middleware('can:emails.contacts.manage');
            Route::delete('contact-lists/{contactList}/contacts/{contact}', [ContactListController::class, 'destroyContact'])->middleware('can:emails.contacts.manage');

            // Payment gateway console (env-configured; secrets never leave the server)
            Route::get('payment-gateways', [GatewayController::class, 'index'])->middleware('can:system.settings.manage');
            Route::put('payment-gateways/monnify', [GatewayController::class, 'updateMonnify'])->middleware('can:system.settings.manage');
            Route::put('payment-gateways/flutterwave', [GatewayController::class, 'updateFlutterwave'])->middleware('can:system.settings.manage');
            Route::put('payment-gateways/data-default', [GatewayController::class, 'updateDataDefault'])->middleware('can:system.settings.manage');
            Route::put('payment-gateways/subscription-default', [GatewayController::class, 'updateSubscriptionDefault'])->middleware('can:system.settings.manage');
            Route::post('payment-gateways/{provider}/test', [GatewayController::class, 'test'])->middleware('can:system.settings.manage');
        });
    });
});
