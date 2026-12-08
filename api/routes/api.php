<?php

use App\Http\Controllers\Api\Admin\MessageController as AdminMessageController;
use App\Http\Controllers\Api\Admin\ModerationController as AdminModerationController;
use App\Http\Controllers\Api\Admin\NewsController as AdminNewsController;
use App\Http\Controllers\Api\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Api\Admin\ReviewController as AdminReviewController;
use App\Http\Controllers\Api\Admin\UserController as AdminUserController;
use App\Http\Controllers\Api\Admin\VerificationController;
use App\Http\Controllers\Api\Admin\VideoController as AdminVideoController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BoardController;
use App\Http\Controllers\Api\CommentController;
use App\Http\Controllers\Api\ContactRequestController;
use App\Http\Controllers\Api\DocumentController;
use App\Http\Controllers\Api\EmailVerificationController;
use App\Http\Controllers\Api\GuardianConsentController;
use App\Http\Controllers\Api\PrivacyPolicyController;
use App\Http\Controllers\Api\PrivacyRightsController;
use App\Http\Controllers\Api\JoinRoomController;
use App\Http\Controllers\Api\LikeController;
use App\Http\Controllers\Api\MessageController;
use App\Http\Controllers\Api\PaperSubmissionController;
use App\Http\Controllers\Api\PasswordController;
use App\Http\Controllers\Api\PostController;
use App\Http\Controllers\Api\PostFileController;
use App\Http\Controllers\Api\PostVersionController;
use App\Http\Controllers\Api\PublicContentController;
use App\Http\Controllers\Api\PublicInteractionController;
use App\Http\Controllers\Api\PublicPostController;
use App\Http\Controllers\Api\RatingController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\RepostController;
use App\Http\Controllers\Api\ResourceController;
use App\Http\Controllers\Api\ResourceFileController;
use App\Http\Controllers\Api\ReviewController;
use App\Http\Controllers\Api\RoomApprovedEmailController;
use App\Http\Controllers\Api\RoomController;
use App\Http\Controllers\Api\RoomMemberController;
use App\Http\Controllers\Api\VerificationVideoController;
use Illuminate\Support\Facades\Route;

Route::get('/ping', fn () => response()->json(['app' => 'ONENI', 'status' => 'ok']));

// Public
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:register');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
Route::post('/forgot-password', [PasswordController::class, 'forgot'])->middleware('throttle:password-reset');
Route::post('/reset-password', [PasswordController::class, 'reset'])->middleware('throttle:password-reset');
Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
    ->middleware(['signed', 'throttle:6,1'])
    ->name('verification.verify');


// Privacy policy text and guardian consent (public, rate limited)
Route::get('/privacy-policy', [PrivacyPolicyController::class, 'show'])->middleware('throttle:public-content');
Route::get('/guardian-consent/{token}', [GuardianConsentController::class, 'show'])->middleware('throttle:10,1');
Route::post('/guardian-consent/{token}', [GuardianConsentController::class, 'store'])->middleware('throttle:10,1');

// Public content for the landing page (no login at all, read-only, rate limited per IP)
Route::middleware('throttle:public-content')->group(function () {
    Route::get('/public/landing', [PublicContentController::class, 'landing']);
    Route::get('/public/news', [PublicContentController::class, 'news']);
    Route::get('/public/news/{newsItem}', [PublicContentController::class, 'newsShow']);
});

// Files: only reachable through short-lived signed links that the API hands to authorised viewers
Route::middleware(['signed', 'throttle:60,1'])->group(function () {
    Route::get('/files/post-images/{image}', [PostFileController::class, 'image'])->name('post-files.image');
    Route::get('/files/post-versions/{version}/abstract', [PostFileController::class, 'abstract'])->name('post-files.abstract');
    Route::get('/files/room-resources/{resource}', [ResourceFileController::class, 'show'])->name('room-files.resource'); // NEW
});

Route::get('/admin/videos/{video}/file', [AdminVideoController::class, 'file'])
    ->name('admin.video-file')
    ->middleware('signed');

// Logged in (pending, rejected and approved users; suspended users are blocked)
Route::middleware(['auth:sanctum', 'not.suspended'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::get('/policy/status', [\App\Http\Controllers\Api\PolicyNoticeController::class, 'status'])->middleware('throttle:30,1');
    Route::post('/policy/acknowledge', [\App\Http\Controllers\Api\PolicyNoticeController::class, 'acknowledge'])->middleware('throttle:10,1');
    
    // My data: access (export) and erasure / withdrawal of consent
    Route::get('/me/data-export', [PrivacyRightsController::class, 'export'])->middleware('throttle:3,60');
    Route::delete('/me', [PrivacyRightsController::class, 'destroy'])->middleware('throttle:3,60');
    Route::post('/change-password', [PasswordController::class, 'change'])->middleware('throttle:change-password');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'resend'])
        ->middleware('throttle:verification-email');

    Route::get('/documents/requirements', [DocumentController::class, 'requirements']);
    Route::get('/documents', [DocumentController::class, 'index']);
    Route::post('/documents', [DocumentController::class, 'store'])->middleware('throttle:document-upload');

    // Verification video (pending users must reach these, so they are outside the approved group)
    Route::middleware('role:student,supervisor,industry_expert')->group(function () {
        Route::get('/verification-video', [VerificationVideoController::class, 'show']);
        Route::post('/verification-video/challenge', [VerificationVideoController::class, 'challenge'])->middleware('throttle:video-challenge');
        Route::post('/verification-video', [VerificationVideoController::class, 'store'])->middleware('throttle:video-upload');
    });

    // Approved users only
    Route::middleware('approved')->group(function () {

        // Posts, versions and paper log
        Route::middleware('role:supervisor,student')->group(function () {
            Route::get('/rooms/{room}/posts', [PostController::class, 'index']);
            Route::get('/posts/{post}', [PostController::class, 'show']);
            Route::get('/posts/{post}/versions', [PostVersionController::class, 'index']);
            Route::get('/posts/{post}/paper-submissions', [PaperSubmissionController::class, 'index']);
        });

        Route::middleware('role:student')->group(function () {
            Route::post('/rooms/{room}/posts', [PostController::class, 'store'])->middleware('throttle:post-create');
            Route::post('/posts/{post}/versions', [PostVersionController::class, 'store'])->middleware('throttle:post-create');
            Route::post('/posts/{post}/paper', [PaperSubmissionController::class, 'store'])->middleware('throttle:paper-email');
        });

        Route::middleware('role:supervisor')->group(function () {
            Route::get('/rooms/{room}/pending-versions', [PostVersionController::class, 'pending']);
            Route::post('/posts/{post}/versions/{version}/approve', [PostVersionController::class, 'approve']);
            Route::post('/posts/{post}/versions/{version}/reject', [PostVersionController::class, 'reject']);
        });

        // Rooms
        Route::post('/rooms/join', JoinRoomController::class)->middleware(['role:student', 'throttle:join-room']);

        Route::middleware('role:supervisor,student')->group(function () {
            Route::get('/rooms', [RoomController::class, 'index']);
            Route::get('/rooms/{room}', [RoomController::class, 'show']);
            Route::get('/rooms/{room}/members', [RoomMemberController::class, 'index']);
        });

        Route::middleware('role:supervisor')->group(function () {
            Route::post('/rooms', [RoomController::class, 'store'])->middleware('throttle:room-create');
            Route::put('/rooms/{room}', [RoomController::class, 'update']);
            Route::post('/rooms/{room}/archive', [RoomController::class, 'archive']);
            Route::post('/rooms/{room}/unarchive', [RoomController::class, 'unarchive']);

            Route::get('/rooms/{room}/approved-emails', [RoomApprovedEmailController::class, 'index']);
            Route::post('/rooms/{room}/approved-emails', [RoomApprovedEmailController::class, 'store']);
            Route::delete('/rooms/{room}/approved-emails/{approvedEmail}', [RoomApprovedEmailController::class, 'destroy']);

            Route::delete('/rooms/{room}/members/{user}', [RoomMemberController::class, 'destroy']);
        });

        // NEW: room resources (members and supervisor read; the supervisor manages)
        Route::get('/rooms/{room}/resources', [ResourceController::class, 'index'])
            ->middleware('role:supervisor,student');
        Route::middleware('role:supervisor')->group(function () {
            Route::post('/rooms/{room}/resources', [ResourceController::class, 'store'])->middleware('throttle:resource-upload');
            Route::delete('/rooms/{room}/resources/{resource}', [ResourceController::class, 'destroy']);
        });

        // NEW: room chat (polling)
        Route::middleware('role:supervisor,student')->group(function () {
            Route::get('/rooms/{room}/messages', [MessageController::class, 'index'])->middleware('throttle:chat-read');
            Route::post('/rooms/{room}/messages', [MessageController::class, 'store'])->middleware('throttle:chat-send');
            Route::delete('/rooms/{room}/messages/{message}', [MessageController::class, 'destroy']);
            Route::post('/rooms/{room}/messages/{message}/report', [\App\Http\Controllers\Api\MessageReportController::class, 'store'])->middleware('throttle:10,1');
        });

        // Feedback
        Route::middleware('role:supervisor,student')->group(function () {
            Route::get('/posts/{post}/comments', [CommentController::class, 'index']);
            Route::post('/posts/{post}/comments', [CommentController::class, 'store'])->middleware('throttle:comment-create');

            Route::put('/posts/{post}/like', [LikeController::class, 'store'])->middleware('throttle:like');
            Route::delete('/posts/{post}/like', [LikeController::class, 'destroy'])->middleware('throttle:like');
        });

        Route::put('/posts/{post}/rating', [RatingController::class, 'update'])->middleware('role:supervisor');

        // Public dashboard, shared by students, supervisors and industry experts
        Route::middleware('role:supervisor,student,industry_expert')->group(function () {
            Route::get('/public/posts', [PublicPostController::class, 'index']);
            Route::get('/public/posts/{post}', [PublicPostController::class, 'show']);
            Route::get('/public/posts/{post}/comments', [PublicInteractionController::class, 'comments']);
            Route::post('/public/posts/{post}/comments', [PublicInteractionController::class, 'comment'])->middleware('throttle:comment-create');
            Route::put('/public/posts/{post}/like', [PublicInteractionController::class, 'like'])->middleware('throttle:like');
            Route::delete('/public/posts/{post}/like', [PublicInteractionController::class, 'unlike'])->middleware('throttle:like');
            Route::delete('/comments/{comment}', [CommentController::class, 'destroy']); // room and public comments

            // My review of the platform
            Route::get('/my-review', [ReviewController::class, 'show']);
            Route::put('/my-review', [ReviewController::class, 'upsert'])->middleware('throttle:review');
            Route::delete('/my-review', [ReviewController::class, 'destroy']);
        });

        // Contact requests
        Route::post('/public/posts/{post}/contact-requests', [ContactRequestController::class, 'store'])
            ->middleware(['role:industry_expert', 'throttle:contact-request']);
        Route::get('/contact-requests', [ContactRequestController::class, 'index'])->middleware('role:supervisor,industry_expert');

        // Supervisor only: reposts and contact requests
        Route::middleware('role:supervisor')->group(function () {
            Route::post('/posts/{post}/repost', [RepostController::class, 'store']);
            Route::delete('/posts/{post}/repost', [RepostController::class, 'destroy']);
            Route::post('/contact-requests/{contactRequest}/accept', [ContactRequestController::class, 'accept']);
            Route::post('/contact-requests/{contactRequest}/decline', [ContactRequestController::class, 'decline']);
        });

        // Monthly boards: members and supervisors read
        Route::middleware('role:supervisor,student')->group(function () {
            Route::get('/rooms/{room}/boards', [BoardController::class, 'index']);
            Route::get('/boards/{board}', [BoardController::class, 'show']);
        });

        // Monthly boards: supervisor publishes
        Route::middleware('role:supervisor')->group(function () {
            Route::get('/rooms/{room}/board-candidates', [BoardController::class, 'candidates']);
            Route::post('/rooms/{room}/boards', [BoardController::class, 'store'])->middleware('throttle:20,1');
            Route::delete('/boards/{board}', [BoardController::class, 'destroy']);
        });

        // Users report posts and comments they can see
        Route::post('/reports', [ReportController::class, 'store'])
            ->middleware(['role:supervisor,student,industry_expert', 'throttle:report']);

        // Admin (the group adds the /admin prefix)
        Route::middleware('role:admin')->prefix('admin')->group(function () {
            // verification
            Route::get('/verifications', [VerificationController::class, 'index']);
            Route::get('/users/{user}', [VerificationController::class, 'show']);
            Route::get('/documents/{document}', [VerificationController::class, 'document']);
                        Route::post('/users/{user}/approve', [VerificationController::class, 'approve'])->middleware(['guardian.required', 'video.required']);
            Route::post('/users/{user}/reject', [VerificationController::class, 'reject']);
            Route::get('/users/{user}/video', [AdminVideoController::class, 'show']);

            // user management
            Route::get('/users', [AdminUserController::class, 'index']);
            Route::post('/users/{user}/suspend', [AdminUserController::class, 'suspend']);
            Route::post('/users/{user}/unsuspend', [AdminUserController::class, 'unsuspend']);

            // moderation
            Route::delete('/posts/{post}', [AdminModerationController::class, 'removePost']);
            Route::post('/posts/{post}/restore', [AdminModerationController::class, 'restorePost']);
            Route::delete('/comments/{comment}', [AdminModerationController::class, 'removeComment']);
            Route::delete('/messages/{message}', [AdminMessageController::class, 'destroy']); // NEW

            // reports
            Route::get('/reports', [AdminReportController::class, 'index']);
            Route::post('/reports/{report}/dismiss', [AdminReportController::class, 'dismiss']);
            Route::get('/reports/{report}/context', [\App\Http\Controllers\Api\Admin\ReportController::class, 'context'])->middleware('throttle:60,1');
            Route::post('/reports/{report}/resolve', [AdminReportController::class, 'resolve']);

            // news
            Route::get('/news', [AdminNewsController::class, 'index']);
            Route::post('/news', [AdminNewsController::class, 'store']);
            Route::put('/news/{newsItem}', [AdminNewsController::class, 'update']);
            Route::delete('/news/{newsItem}', [AdminNewsController::class, 'destroy']);
            Route::post('/news/{newsItem}/publish', [AdminNewsController::class, 'publish']);
            Route::post('/news/{newsItem}/unpublish', [AdminNewsController::class, 'unpublish']);

            // review moderation
            Route::get('/reviews', [AdminReviewController::class, 'index']);
            Route::post('/reviews/{review}/approve', [AdminReviewController::class, 'approve']);
            Route::post('/reviews/{review}/reject', [AdminReviewController::class, 'reject']);
        });
    });
});