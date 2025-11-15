<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;
use App\Models\User;
use App\Events\UserRegistered;
use App\Http\Controllers\Reports\ReportsController;
use App\Http\Controllers\Tracking\TrackController;
use App\Http\Controllers\Discovery\DiscoveryController;
use App\Http\Controllers\Discovery\BookmarkController;
use App\Http\Controllers\Discovery\ChatController;
use App\Http\Controllers\Discovery\InquiryController;
use App\Http\Controllers\Discovery\AuctionController;
use App\Http\Controllers\Discovery\SocialController;
use App\Http\Controllers\Discovery\SupportController;
use App\Http\Controllers\Auth\SocialLoginController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});


Route::middleware(['force.json', 'throttle:60,1'])->group(function () {
    Route::get('/users', [UserController::class, 'index']);
});


Route::get('/_demo/validation', function (Request $r) {
    $r->validate(['email' => 'required|email']);
});

Route::get('/_demo/not-found', function () {
    abort(404);
});

Route::get('/demo/events/welcome/{id}', function ($id) {
    $user = User::findOrFail($id);    // lấy user có sẵn trong DB
    event(new UserRegistered($user)); // bắn sự kiện -> listener -> notif + job
    return response()->json(['ok' => true]);
});

// --- Admin APIs ---
use Illuminate\Support\Facades\Route as RouteFacade;
Route::middleware(['auth:sanctum', 'admin', 'force.json', 'throttle:60,1'])
    ->prefix('admin')
    ->group(function () {
        // User management
        RouteFacade::get('/users', [\App\Http\Controllers\Admin\UserAdminController::class, 'index']);
        RouteFacade::patch('/users/{id}/role', [\App\Http\Controllers\Admin\UserAdminController::class, 'updateRole']);
        RouteFacade::patch('/users/{id}/status', [\App\Http\Controllers\Admin\UserAdminController::class, 'updateStatus']);

        // Content moderation: trade posts
        RouteFacade::get('/content/trade-posts', [\App\Http\Controllers\Admin\ContentAdminController::class, 'listTradePosts']);
        RouteFacade::patch('/content/trade-posts/{id}/approve', [\App\Http\Controllers\Admin\ContentAdminController::class, 'approveTradePost']);
        RouteFacade::patch('/content/trade-posts/{id}/reject', [\App\Http\Controllers\Admin\ContentAdminController::class, 'rejectTradePost']);

        // Content moderation: products
        RouteFacade::get('/content/products', [\App\Http\Controllers\Admin\ContentAdminController::class, 'listProducts']);
        RouteFacade::patch('/content/products/{id}/status', [\App\Http\Controllers\Admin\ContentAdminController::class, 'updateProductStatus']);

        // Complaints
        RouteFacade::get('/complaints', [\App\Http\Controllers\Admin\ComplaintAdminController::class, 'index']);
        RouteFacade::get('/complaints/{id}', [\App\Http\Controllers\Admin\ComplaintAdminController::class, 'show']);
        RouteFacade::patch('/complaints/{id}/resolve', [\App\Http\Controllers\Admin\ComplaintAdminController::class, 'resolve']);
        RouteFacade::patch('/complaints/{id}/reject', [\App\Http\Controllers\Admin\ComplaintAdminController::class, 'reject']);
    });
Route::get('/ping', function () {
    return response()->json([
        'ok' => true,
        'time' => now()->toDateTimeString(),
    ]);
});

use App\Http\Controllers\IdentityController;

// ==== BA 3.4 / 3.6 / 3.8 — Discovery + Social + Support (Duy) ====

// Public discovery
Route::get('/discovery/search',  [DiscoveryController::class, 'search']);
Route::get('/discovery/nearby',  [DiscoveryController::class, 'nearby']);

// Public inquiry (BA 3.4)
Route::post('/inquiries', [InquiryController::class, 'store'])->middleware('throttle:20,1');

// Social login (Google)
Route::post('/auth/social/google', [SocialLoginController::class, 'google']);

Route::middleware(['auth:sanctum'])->group(function () {
    // Bookmarks
    Route::get('/discovery/bookmarks', [DiscoveryController::class, 'bookmarks']);
    Route::post('/bookmarks',          [BookmarkController::class, 'store']);
    Route::delete('/bookmarks/{id}',   [BookmarkController::class, 'destroy']);

    // Chat
    Route::get('/chat/messages',  [ChatController::class, 'index']);
    Route::post('/chat/messages', [ChatController::class, 'store']);

    // Auctions
    Route::get('/auctions',             [AuctionController::class, 'index']);
    Route::get('/auctions/{id}',        [AuctionController::class, 'show']);
    Route::post('/auctions/{id}/bids',  [AuctionController::class, 'bid']);

    // Social interactions
    Route::post('/social/listings/{id}/like',    [SocialController::class, 'like']);
    Route::delete('/social/listings/{id}/like',  [SocialController::class, 'unlike']);
    Route::get('/social/listings/{id}/comments', [SocialController::class, 'comments']);
    Route::post('/social/listings/{id}/comments',[SocialController::class, 'storeComment']);

    // Support / Tickets
    Route::get('/support/faqs',                 [SupportController::class, 'faqs']);
    Route::post('/support/tickets',             [SupportController::class, 'createTicket']);
    Route::get('/support/tickets',              [SupportController::class, 'myTickets']);
    Route::get('/support/tickets/{id}',         [SupportController::class, 'show']);
    Route::post('/support/tickets/{id}/reply',  [SupportController::class, 'reply']);
});

Route::post('/track/pageview', [TrackController::class,'pageview'])->middleware('throttle:60,1');
Route::post('/track/ad',       [TrackController::class,'ad'])->middleware('throttle:60,1');

Route::middleware(['auth:sanctum'])->get('/identity/profile', [IdentityController::class, 'profile']);
Route::middleware('auth:sanctum')->get('/me', function (Request $request) {
    return $request->user();
});
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/reports/overview',  [ReportsController::class, 'overview']);
    Route::get('/reports/top-pages', [ReportsController::class, 'topPages']);
    Route::get('/reports/funnel',    [ReportsController::class, 'funnel']);
});

Route::fallback(fn () => response()->json(['message' => 'Not Found'], 404));

