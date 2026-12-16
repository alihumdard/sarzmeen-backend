<?php

declare(strict_types=1);

use App\Http\Controllers\Api\Admin\BannerUploadController;
use App\Http\Controllers\Api\Admin\AccountController;
use App\Http\Controllers\Api\Admin\CategoryController;
use App\Http\Controllers\Api\Admin\LocationController;
use App\Http\Controllers\Api\Admin\ProjectCategoryController;
use App\Http\Controllers\Api\Admin\PropertyTypeController;
use App\Http\Controllers\Api\Admin\RoleController;
use App\Http\Controllers\Api\Admin\ActivityLogController;
use App\Http\Controllers\Api\Admin\AdminReportController;
use App\Http\Controllers\Api\Admin\AnalyticsController;
use App\Http\Controllers\Api\Admin\ReportController;
use App\Http\Controllers\Api\Admin\StatsController as AdminStatsController;
use App\Http\Controllers\Api\Admin\PropertyController as AdminPropertyController;
use App\Http\Controllers\Api\Agency\AgentController as AgencyAgentController;
use App\Http\Controllers\Api\Agency\ProfileController as AgencyProfileController;
use App\Http\Controllers\Api\Agent\ProfileController as AgentProfileController;
use App\Http\Controllers\Api\OwnerVideoCategoryController;
use App\Http\Controllers\Api\OwnerVideoController;
use App\Http\Controllers\Api\Agency\PropertyController as AgencyPropertyController;
use App\Http\Controllers\Api\Auth\EmailVerificationController;
use App\Http\Controllers\Api\Auth\LoginController;
use App\Http\Controllers\Api\Auth\MeController;
use App\Http\Controllers\Api\Auth\PasswordResetController;
use App\Http\Controllers\Api\Auth\RegisterController;
use App\Http\Controllers\Api\My\AdminReportController as MyAdminReportController;
use App\Http\Controllers\Api\My\AvatarController;
use App\Http\Controllers\Api\My\ConversationController;
use App\Http\Controllers\Api\My\NotificationController;
use App\Http\Controllers\Api\My\ProfileController as MyProfileController;
use App\Http\Controllers\Api\My\PropertyController as MyPropertyController;
use App\Http\Controllers\Api\My\PropertyAnalyticsController;
use App\Http\Controllers\Api\My\SavedPaymentPlanController;
use App\Http\Controllers\Api\My\PropertyImageController;
use App\Http\Controllers\Api\My\StatsController as MyStatsController;
use App\Http\Controllers\Api\My\SubscriptionController;
use App\Http\Controllers\Api\ComparisonController;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\PublicAgentController;
use App\Http\Controllers\Api\PublicAgencyController;
use App\Http\Controllers\Api\SubscriptionPlanController as PublicSubscriptionPlanController;
use App\Http\Controllers\Api\PropertyController;
use App\Http\Controllers\Api\PropertySchemaController;
use App\Http\Controllers\Api\ProjectController;
use App\Http\Controllers\Api\BlogController;
use App\Http\Controllers\Api\SocietyMapController;
use App\Http\Controllers\Api\SocietyMapSubmissionController;
use App\Http\Controllers\Api\VideoController as PublicVideoController;
use App\Http\Controllers\Api\InquiryController;
use App\Http\Controllers\Api\SearchController;
use App\Http\Controllers\Api\SubscriberController;
use App\Http\Controllers\Api\SitemapController;
use App\Http\Controllers\Api\ServiceController;
use App\Http\Controllers\Api\TestimonialController;
use App\Http\Controllers\Api\FaqController;
use App\Http\Controllers\Api\Admin\PaymentController as AdminPaymentController;
use App\Http\Controllers\Api\Admin\SubscriptionPlanController;
use App\Http\Controllers\Api\Admin\ProjectController as AdminProjectController;
use App\Http\Controllers\Api\Admin\ProjectImageController as AdminProjectImageController;
use App\Http\Controllers\Api\Admin\ProjectDocumentController as AdminProjectDocumentController;
use App\Http\Controllers\Api\Admin\DeveloperController as AdminDeveloperController;
use App\Http\Controllers\Api\Admin\BlogController as AdminBlogController;
use App\Http\Controllers\Api\Admin\SocietyMapController as AdminSocietyMapController;
use App\Http\Controllers\Api\Admin\SocietyMapSubmissionController as AdminSocietyMapSubmissionController;
use App\Http\Controllers\Api\Admin\VideoCategoryController as AdminVideoCategoryController;
use App\Http\Controllers\Api\Admin\VideoController as AdminVideoController;
use App\Http\Controllers\Api\Admin\BlogCategoryController as AdminBlogCategoryController;
use App\Http\Controllers\Api\Admin\BlogTagController as AdminBlogTagController;
use App\Http\Controllers\Api\Admin\InquiryController as AdminInquiryController;
use App\Http\Controllers\Api\Admin\CampaignController;
use App\Http\Controllers\Api\Admin\SubscriberController as AdminSubscriberController;
use App\Http\Controllers\Api\Admin\ServiceController as AdminServiceController;
use App\Http\Controllers\Api\Admin\TestimonialController as AdminTestimonialController;
use App\Http\Controllers\Api\Admin\FaqController as AdminFaqController;
use App\Http\Controllers\Api\Admin\SiteSettingController;
use Illuminate\Support\Facades\Route;

// Public taxonomy routes (read-only, cached)
Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/property-types', [PropertyTypeController::class, 'index']);
Route::get('/property-schema', PropertySchemaController::class);
Route::get('/project-categories', [ProjectCategoryController::class, 'index']);
Route::get('/locations', [LocationController::class, 'index']);

// Public property routes
Route::get('/properties', [PropertyController::class, 'index']);
Route::get('/properties/compare', ComparisonController::class);
// Must stay above /properties/{slug}, or "facets" is read as a slug.
Route::get('/properties/facets', [PropertyController::class, 'facets']);
Route::get('/properties/{slug}', [PropertyController::class, 'show']);

// Public project routes
Route::get('/projects', [ProjectController::class, 'index']);
Route::get('/projects/{slug}', [ProjectController::class, 'show']);

// Public blog routes
Route::get('/blogs', [BlogController::class, 'index']);
Route::get('/blogs/{slug}', [BlogController::class, 'show']);

/* Society maps. `cities` is declared before `{slug}` so the word is not
   swallowed as a map's slug. */
Route::get('/society-maps/cities', [SocietyMapController::class, 'cities']);
Route::get('/society-maps/popular', [SocietyMapController::class, 'popular']);
Route::get('/society-maps', [SocietyMapController::class, 'index']);
Route::get('/society-maps/{slug}', [SocietyMapController::class, 'show']);
Route::post('/society-maps/{slug}/download', [SocietyMapController::class, 'download']);

/* A society owner offering their own map. Open to the public, so it
   carries its own, tighter limit. */
Route::post('/society-map-submissions', [SocietyMapSubmissionController::class, 'store'])
    ->middleware('throttle:submissions');
Route::get('/blog-categories', [BlogController::class, 'categories']);
Route::get('/blog-tags', [BlogController::class, 'tags']);

// Public video library
Route::get('/videos', [PublicVideoController::class, 'index']);
// Above /videos/{slug}, or "categories" is read as a slug.
Route::get('/videos/categories', [PublicVideoController::class, 'categories']);
// Above /videos/{slug}, or "related" is read as a slug.
Route::get('/videos/{slug}/related', [PublicVideoController::class, 'related']);
Route::get('/videos/{slug}', [PublicVideoController::class, 'show']);

// Public agents & agencies
Route::get('/agents', [PublicAgentController::class, 'index']);
Route::get('/agents/{slug}', [PublicAgentController::class, 'show']);
Route::get('/agencies', [PublicAgencyController::class, 'index']);
Route::get('/agencies/{slug}', [PublicAgencyController::class, 'show']);

// Public content routes
Route::get('/testimonials', [TestimonialController::class, 'index']);
Route::get('/services', [ServiceController::class, 'index']);
Route::get('/services/{slug}', [ServiceController::class, 'show']);
Route::get('/faqs', [FaqController::class, 'index']);

// Public site settings (homepage config)
Route::get('/site-settings/{group}', [SiteSettingController::class, 'index']);

// Subscription plans (public pricing page)
Route::get('/plans', PublicSubscriptionPlanController::class);

// Health check
Route::get('/health', HealthController::class);

// Search & SEO
Route::get('/search', SearchController::class)->middleware('throttle:search');
Route::get('/sitemap.xml', SitemapController::class);

// Public inquiry submission
Route::post('/inquiries', [InquiryController::class, 'store'])
    ->middleware('throttle:5,1');

// Newsletter sign-up from the strip on the homepage and the blog
Route::post('/subscribers', [SubscriberController::class, 'store'])
    ->middleware('throttle:5,1');

// From the link in a newsletter, so it carries no session.
Route::post('/subscribers/unsubscribe', [SubscriberController::class, 'unsubscribe'])
    ->middleware('throttle:10,1');

// Guest routes
// No 'guest' middleware: it redirects authenticated users to an HTML page,
// which breaks the SPA's JSON fetch. Controllers return JSON in all cases.
Route::post('/register', RegisterController::class)
    ->middleware('throttle:3,1');

Route::post('/login', [LoginController::class, 'login'])
    ->middleware('throttle:5,1');

Route::post('/forgot-password', [PasswordResetController::class, 'forgotPassword'])
    ->middleware('throttle:3,1');

Route::post('/reset-password', [PasswordResetController::class, 'resetPassword']);

// The link sent by the verification mail — signed, and reachable while logged out.
Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verifyLink'])
    ->middleware(['signed', 'throttle:6,1'])
    ->name('verification.verify.link');

// Authenticated routes
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', MeController::class);
    Route::post('/logout', [LoginController::class, 'logout']);

    // Email verification
    Route::post('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');

    Route::post('/email/verification-notification', [EmailVerificationController::class, 'resend'])
        ->middleware('throttle:6,1')
        ->name('verification.send');

    // Owner-scoped routes (any authenticated user)
    Route::prefix('my')->middleware('approved')->group(function () {
        Route::get('/stats', MyStatsController::class);
        Route::post('/avatar', [AvatarController::class, 'store'])->middleware('throttle:uploads');
        Route::delete('/avatar', [AvatarController::class, 'destroy']);

        // Own profile
        Route::put('/profile', [MyProfileController::class, 'update']);
        Route::post('/profile', [MyProfileController::class, 'update']);
        Route::put('/profile/password', [MyProfileController::class, 'updatePassword']);

        // Notifications
        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);
        Route::patch('/notifications/{id}/read', [NotificationController::class, 'markAsRead']);
        Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllAsRead']);
        Route::delete('/notifications/{id}', [NotificationController::class, 'destroy']);

        // Conversations & Messages
        Route::get('/conversations', [ConversationController::class, 'index']);
        Route::get('/conversations/unread-count', [ConversationController::class, 'totalUnread']);
        Route::post('/conversations', [ConversationController::class, 'store']);
        Route::get('/conversations/{conversation}', [ConversationController::class, 'show']);
        Route::post('/conversations/{conversation}/messages', [ConversationController::class, 'sendMessage']);
        Route::get('/properties', [MyPropertyController::class, 'index']);
        Route::get('/properties/{property}', [MyPropertyController::class, 'show']);
        Route::post('/properties', [MyPropertyController::class, 'store']);
        Route::put('/properties/{property}', [MyPropertyController::class, 'update']);
        Route::delete('/properties/{property}', [MyPropertyController::class, 'destroy']);
        Route::post('/properties/{property}/images', [PropertyImageController::class, 'store'])->middleware('throttle:uploads');
        Route::patch('/properties/{property}/images/{image}/cover', [PropertyImageController::class, 'setCover']);
        Route::patch('/properties/{property}/images/reorder', [PropertyImageController::class, 'reorder']);
        Route::delete('/properties/{property}/images/{image}', [PropertyImageController::class, 'destroy']);
        Route::get('/properties/{property}/analytics', PropertyAnalyticsController::class);

        /*
         * Reports, suggestions and change requests sent to the admin. Open to
         * any signed-in account: an agent or agency is the expected sender,
         * but an owner listing their own property has the same need.
         */
        Route::get('/reports', [MyAdminReportController::class, 'index']);
        Route::post('/reports', [MyAdminReportController::class, 'store'])
            ->middleware('throttle:uploads');
        Route::get('/reports/{id}', [MyAdminReportController::class, 'show']);

        // Payment plans kept from the calculator.
        Route::get('/payment-plans', [SavedPaymentPlanController::class, 'index']);
        Route::post('/payment-plans', [SavedPaymentPlanController::class, 'store']);
        Route::get('/payment-plans/{id}', [SavedPaymentPlanController::class, 'show']);
        Route::put('/payment-plans/{id}', [SavedPaymentPlanController::class, 'update']);
        Route::delete('/payment-plans/{id}', [SavedPaymentPlanController::class, 'destroy']);

        // Subscriptions & Payments
        Route::get('/subscription/plans', [SubscriptionController::class, 'plans']);
        Route::get('/subscription/current', [SubscriptionController::class, 'current']);
        Route::get('/subscription/history', [SubscriptionController::class, 'history']);
        Route::post('/subscription/subscribe', [SubscriptionController::class, 'subscribe']);
        Route::post('/subscription/cancel', [SubscriptionController::class, 'cancel']);
        Route::get('/payments', [SubscriptionController::class, 'payments']);
    });

    // Agency routes (agency role only)
    Route::middleware('role:agency')->prefix('agency')->group(function () {
        Route::get('/agents', [AgencyAgentController::class, 'index']);
        Route::post('/agents', [AgencyAgentController::class, 'store']);
        Route::put('/agents/{agent}', [AgencyAgentController::class, 'update']);
        Route::delete('/agents/{agent}', [AgencyAgentController::class, 'destroy']);
        Route::get('/properties', [AgencyPropertyController::class, 'index']);

        /*
         * The agency's own profile. The logo column and the public page that
         * shows it both existed, but nothing could set it.
         */
        Route::get('/profile', [AgencyProfileController::class, 'show']);
        Route::post('/profile', [AgencyProfileController::class, 'update'])
            ->middleware('throttle:uploads');

        /* Its own videos, shown on its page and never in the library. */
        Route::get('/videos', [OwnerVideoController::class, 'index']);
        Route::post('/videos', [OwnerVideoController::class, 'store']);
        Route::put('/videos/{video}', [OwnerVideoController::class, 'update']);
        Route::delete('/videos/{video}', [OwnerVideoController::class, 'destroy']);

        /* Their own groupings for those videos. */
        Route::get('/video-categories', [OwnerVideoCategoryController::class, 'index']);
        Route::post('/video-categories', [OwnerVideoCategoryController::class, 'store']);
        Route::put('/video-categories/{category}', [OwnerVideoCategoryController::class, 'update']);
        Route::delete('/video-categories/{category}', [OwnerVideoCategoryController::class, 'destroy']);
    });

    /*
     * Agent routes (agent role only). An agency could write its own
     * description; an agent could not, so a bio reached a public page only
     * if an administrator typed it there.
     */
    Route::middleware('role:agent')->prefix('agent')->group(function () {
        Route::get('/profile', [AgentProfileController::class, 'show']);
        Route::post('/profile', [AgentProfileController::class, 'update'])
            ->middleware('throttle:uploads');

        /* Their own videos, shown on their page and never in the library. */
        Route::get('/videos', [OwnerVideoController::class, 'index']);
        Route::post('/videos', [OwnerVideoController::class, 'store']);
        Route::put('/videos/{video}', [OwnerVideoController::class, 'update']);
        Route::delete('/videos/{video}', [OwnerVideoController::class, 'destroy']);

        /* Their own groupings for those videos. */
        Route::get('/video-categories', [OwnerVideoCategoryController::class, 'index']);
        Route::post('/video-categories', [OwnerVideoCategoryController::class, 'store']);
        Route::put('/video-categories/{category}', [OwnerVideoCategoryController::class, 'update']);
        Route::delete('/video-categories/{category}', [OwnerVideoCategoryController::class, 'destroy']);
    });

    /*
     * Admin area. The group itself only requires *some* admin-area permission —
     * each route below enforces the specific one it needs, so a non-admin role
     * granted e.g. `blogs.manage` can use exactly that section and nothing else.
     */
    Route::middleware(
        'role_or_permission:admin|users.view|users.approve|roles.manage|categories.manage'
        .'|properties.edit.own|properties.edit.any|properties.publish'
        .'|projects.edit.own|projects.edit.any|blogs.manage'
        .'|inquiries.view.own|inquiries.view.any|testimonials.manage|faqs.manage|settings.manage'
        .'|services.manage|society_maps.manage'
    )->prefix('admin')->group(function () {
        // Dashboard figures; the controller scopes them to the caller's role.
        Route::get('/stats', AdminStatsController::class);
        Route::get('/accounts', [AccountController::class, 'index'])
            ->middleware('permission:users.view');
        Route::patch('/accounts/{user}/status', [AccountController::class, 'updateStatus'])
            ->middleware('permission:users.approve');
        // Creating an account is an approval in itself, so it sits with that.
        Route::post('/accounts', [AccountController::class, 'store'])
            ->middleware('permission:users.approve');
        Route::middleware('permission:roles.manage')->group(function () {
            Route::get('/roles', [RoleController::class, 'index']);
            Route::get('/roles/{role}', [RoleController::class, 'show']);
            Route::put('/roles/{role}/permissions', [RoleController::class, 'updatePermissions']);
            Route::get('/permissions', [RoleController::class, 'permissions']);
        });

        Route::middleware('permission:users.view')->group(function () {
            Route::get('/activity-logs', [ActivityLogController::class, 'index']);
            Route::get('/activity-logs/filters', [ActivityLogController::class, 'filters']);
        });

        // Taxonomy CRUD
        Route::middleware('permission:categories.manage')->group(function () {
            Route::apiResource('categories', CategoryController::class)->except('index');
            Route::apiResource('property-types', PropertyTypeController::class)->except('index');
            Route::apiResource('project-categories', ProjectCategoryController::class)->except('index');
        });

        /*
         * Locations are shared by every account, so editing or removing one
         * reaches other people's listings. Agents and agencies were granted
         * locations.manage so they could add a missing area while listing a
         * property; that must not also let them rename or delete the 3,400
         * locations everyone else depends on.
         *
         * So the write verbs are split: adding needs locations.manage, while
         * changing or removing an existing row is admin-only.
         */
        Route::middleware('permission:locations.manage')->group(function () {
            Route::post('/locations', [LocationController::class, 'store']);
            Route::get('/locations/{location}', [LocationController::class, 'show']);
        });

        Route::middleware('role:admin')->group(function () {
            Route::put('/locations/{location}', [LocationController::class, 'update']);
            Route::patch('/locations/{location}', [LocationController::class, 'update']);
            Route::delete('/locations/{location}', [LocationController::class, 'destroy']);
        });

        // Property moderation
        Route::get('/properties', [AdminPropertyController::class, 'index'])
            ->middleware('permission:properties.edit.own|properties.edit.any');
        Route::patch('/properties/{property}/status', [AdminPropertyController::class, 'updateStatus'])
            ->middleware('permission:properties.publish');
        Route::patch('/properties/{property}/featured', [AdminPropertyController::class, 'updateFeatured'])
            ->middleware('permission:properties.publish');

        // Project CRUD
        Route::middleware('permission:projects.edit.any')->group(function () {
            Route::apiResource('projects', AdminProjectController::class);

            // One stored image at a time; uploading goes through the project.
            Route::delete('/projects/{project}/images/{image}', [AdminProjectImageController::class, 'destroy']);
            Route::patch('/projects/{project}/images/{image}/cover', [AdminProjectImageController::class, 'setCover']);

            // Documents are named one at a time, so they upload on their own.
            Route::post('/projects/{project}/documents', [AdminProjectDocumentController::class, 'store'])
                ->middleware('throttle:uploads');
            Route::delete('/projects/{project}/documents/{document}', [AdminProjectDocumentController::class, 'destroy']);
            Route::apiResource('developers', AdminDeveloperController::class);
        });

        // Blog CRUD
        Route::apiResource('blogs', AdminBlogController::class)
            ->middleware('permission:blogs.manage');

        Route::apiResource('society-maps', AdminSocietyMapController::class)
            ->parameters(['society-maps' => 'society_map'])
            ->middleware('permission:society_maps.manage');

        Route::middleware('permission:society_maps.manage')->group(function () {
            Route::get('/society-map-submissions', [AdminSocietyMapSubmissionController::class, 'index']);
            Route::post('/society-map-submissions/{submission}/approve', [AdminSocietyMapSubmissionController::class, 'approve']);
            Route::post('/society-map-submissions/{submission}/reject', [AdminSocietyMapSubmissionController::class, 'reject']);
            Route::delete('/society-map-submissions/{submission}', [AdminSocietyMapSubmissionController::class, 'destroy']);
        });

        // Videos are content, so they sit with the blog permission.
        /* Review, before an owner's video reaches their page. */
        /* The site's own video categories; an owner's are theirs. */
        Route::get('/video-categories', [AdminVideoCategoryController::class, 'index']);
        Route::post('/video-categories', [AdminVideoCategoryController::class, 'store']);
        Route::put('/video-categories/{category}', [AdminVideoCategoryController::class, 'update']);
        Route::delete('/video-categories/{category}', [AdminVideoCategoryController::class, 'destroy']);

        Route::post('/videos/{video}/approve', [AdminVideoController::class, 'approve']);
        Route::post('/videos/{video}/reject', [AdminVideoController::class, 'reject']);
        Route::apiResource('videos', AdminVideoController::class)
            ->middleware('permission:blogs.manage');

        // Blog taxonomy CRUD (index is public, under /blog-categories and /blog-tags)
        Route::middleware('permission:blogs.manage')->group(function () {
            Route::apiResource('blog-categories', AdminBlogCategoryController::class)
                ->except('show');
            Route::apiResource('blog-tags', AdminBlogTagController::class)
                ->except('show');
        });

        // Newsletter list
        Route::middleware('permission:inquiries.view.any')->group(function () {
            Route::get('/subscribers', [AdminSubscriberController::class, 'index']);
            Route::delete('/subscribers/{subscriber}', [AdminSubscriberController::class, 'destroy']);

            Route::get('/campaigns', [CampaignController::class, 'index']);
            Route::post('/campaigns', [CampaignController::class, 'store']);
            Route::put('/campaigns/{campaign}', [CampaignController::class, 'update']);
            Route::delete('/campaigns/{campaign}', [CampaignController::class, 'destroy']);
            Route::post('/campaigns/{campaign}/test', [CampaignController::class, 'test'])
                ->middleware('throttle:10,1');
            Route::post('/campaigns/{campaign}/send', [CampaignController::class, 'send']);
        });

        // Inquiry management
        Route::middleware('permission:inquiries.view.own|inquiries.view.any')->group(function () {
            Route::get('/inquiries', [AdminInquiryController::class, 'index']);
            Route::get('/inquiries/stats', [AdminInquiryController::class, 'stats']);
            Route::get('/inquiries/{inquiry}', [AdminInquiryController::class, 'show']);
            Route::patch('/inquiries/{inquiry}/status', [AdminInquiryController::class, 'updateStatus']);
            Route::delete('/inquiries/{inquiry}', [AdminInquiryController::class, 'destroy']);
        });

        /*
         * Reports agents and agencies send in. Grouped with inquiries, which
         * these most resemble: something arrives, the admin works it through
         * a status and answers.
         */
        Route::middleware('permission:inquiries.view.any')->group(function () {
            Route::get('/reports', [AdminReportController::class, 'index']);
            Route::get('/reports/stats', [AdminReportController::class, 'stats']);
            /*
             * Numbers only: the CSV exports above live on /reports/properties
             * and the like, so an unconstrained {report} would shadow any new
             * named export added after this line.
             */
            Route::get('/reports/{report}', [AdminReportController::class, 'show'])
                ->whereNumber('report');
            Route::patch('/reports/{report}', [AdminReportController::class, 'update'])
                ->whereNumber('report');
            Route::delete('/reports/{report}', [AdminReportController::class, 'destroy'])
                ->whereNumber('report');
        });

        // Testimonial CRUD
        Route::apiResource('testimonials', AdminTestimonialController::class)->except('show')
            ->middleware('permission:testimonials.manage');

        // Service CRUD, for the public Services page
        Route::apiResource('services', AdminServiceController::class)
            ->middleware('permission:services.manage');

        // FAQ CRUD
        Route::apiResource('faqs', AdminFaqController::class)->except('show')
            ->middleware('permission:faqs.manage');

        // Analytics
        Route::get('/analytics/overview', [AnalyticsController::class, 'overview']);
        Route::get('/analytics/properties-by-city', [AnalyticsController::class, 'propertiesByCity']);
        Route::get('/analytics/properties-by-type', [AnalyticsController::class, 'propertiesByType']);
        Route::get('/analytics/inquiries-trend', [AnalyticsController::class, 'inquiriesTrend']);
        Route::get('/analytics/registrations-trend', [AnalyticsController::class, 'registrationsTrend']);
        Route::get('/analytics/views-trend', [AnalyticsController::class, 'viewsTrend']);
        Route::get('/analytics/top-properties', [AnalyticsController::class, 'topProperties']);
        Route::get('/analytics/top-blogs', [AnalyticsController::class, 'topBlogs']);
        Route::get('/analytics/blog-views-trend', [AnalyticsController::class, 'blogViewsTrend']);
        Route::get('/analytics/price-distribution', [AnalyticsController::class, 'priceDistribution']);

        // Reports (CSV export)
        Route::get('/reports/properties', [ReportController::class, 'properties']);
        Route::get('/reports/inquiries', [ReportController::class, 'inquiries']);
        Route::get('/reports/users', [ReportController::class, 'users']);

        // Subscription plans CRUD
        Route::apiResource('subscription-plans', SubscriptionPlanController::class)
            ->parameters(['subscription-plans' => 'plan'])
            ->middleware('permission:settings.manage');

        // Payment management
        Route::middleware('permission:settings.manage')->group(function () {
            Route::get('/payments', [AdminPaymentController::class, 'index']);
            Route::get('/payments/{payment}', [AdminPaymentController::class, 'show']);
            Route::patch('/payments/{payment}/status', [AdminPaymentController::class, 'updateStatus']);
        });

        // Site settings
        Route::middleware('permission:settings.manage')->group(function () {
            // Banner/section images for the Homepage CMS.
            Route::post('/banners', [BannerUploadController::class, 'store'])
                ->middleware('throttle:uploads');

            Route::get('/settings/{group}', [SiteSettingController::class, 'index']);
            Route::get('/settings/{group}/{key}', [SiteSettingController::class, 'show']);
            Route::put('/settings/{group}', [SiteSettingController::class, 'update']);
            Route::put('/settings/{group}/{key}', [SiteSettingController::class, 'updateKey']);
        });
    });
});
