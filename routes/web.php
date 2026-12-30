<?php

use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminEmailController;
use App\Http\Controllers\Admin\AdminHomepageController;
use App\Http\Controllers\Admin\AdminInquiryController;
use App\Http\Controllers\Admin\AdminPeopleController;
use App\Http\Controllers\Admin\AdminSiteController;
use App\Http\Controllers\Admin\AdminSurveyController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\HomepageController;
use App\Http\Controllers\SurveyController;
use App\Http\Middleware\AdminAccess;
use App\Models\HomepageItem;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::get('/', [HomepageController::class, 'show'])->name('home');
Route::view('/about', 'pages.about')->name('about');
Route::view('/services', 'pages.services')->name('services');
Route::view('/for-families', 'pages.families')->name('families');
Route::view('/careers', 'pages.careers')->name('careers');
Route::get('/updates/{item}', [HomepageController::class, 'update'])->whereNumber('item')->name('updates.show');
Route::get('/contact', [ContactController::class, 'show'])->name('contact');
Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:6,10')->name('contact.store');

Route::prefix('community-survey')->group(function (): void {
    Route::get('/', [SurveyController::class, 'index'])->name('survey');
    Route::get('/privacy', [SurveyController::class, 'privacy'])->name('survey.privacy');
    Route::get('/{survey}', [SurveyController::class, 'show'])->name('survey.show');
    Route::post('/{survey}', [SurveyController::class, 'store'])->middleware('throttle:30,10,survey')->name('survey.store');
    Route::get('/{survey}/thank-you', [SurveyController::class, 'thanks'])->name('survey.thanks');
});

Route::get('/media/homepage/{video}.mp4', function (string $video, SiteSetting $site) {
    abort_unless($site->setting('video_enabled') || request()->user()?->is_admin, 404);

    if (isset(HomepageItem::STOCK_VIDEO[$video])) {
        $path = public_path('video/'.HomepageItem::STOCK_VIDEO[$video]);
    } else {
        $disk = Storage::disk('local');
        $filename = 'homepage/'.$video.'.mp4';
        abort_unless($site->hero_video === $video && $disk->exists($filename), 404);
        $path = $disk->path($filename);
    }

    return response()->file($path, [
        'Content-Type' => 'video/mp4',
        'Cache-Control' => 'public, max-age=300',
    ]);
})->where('video', 'companion|meal-preparation|daily-support|[0-9a-f-]{36}')->name('media.hero');

Route::get('/media/homepage-content/{item}/{field}/{file}', [HomepageController::class, 'media'])
    ->whereNumber('item')->whereIn('field', ['image', 'video'])->where('file', '[0-9a-f-]{36}\.(webp|mp4)')->name('media.home-item');
Route::get('/media/homepage-photo/{field}/{file}', [HomepageController::class, 'photo'])
    ->whereIn('field', ['approach', 'poster'])->where('file', '[0-9a-f-]{36}\.webp')->name('media.home-photo');

Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::middleware('guest')->group(function (): void {
        Route::get('/login', [AdminAuthController::class, 'show'])->name('login');
        Route::post('/login', [AdminAuthController::class, 'authenticate'])->middleware('throttle:8,1')->name('authenticate');
        Route::get('/forgot-password', [AdminAuthController::class, 'forgot'])->name('password.forgot');
        Route::post('/forgot-password', [AdminAuthController::class, 'sendReset'])->middleware('throttle:3,10,password-email')->name('password.email');
        Route::get('/reset-password/{token}', [AdminAuthController::class, 'resetForm'])->name('password.reset');
        Route::post('/reset-password', [AdminAuthController::class, 'reset'])->middleware('throttle:5,1,password-reset')->name('password.update');
    });

    Route::middleware(['auth', 'auth.session', AdminAccess::class])->group(function (): void {
        Route::get('/', [AdminSiteController::class, 'dashboard'])->name('dashboard');
        Route::get('/export/{format}', [AdminSiteController::class, 'export'])->whereIn('format', ['pdf', 'xlsx', 'csv'])->middleware('throttle:20,1')->name('export');
        Route::patch('/theme', [AdminSiteController::class, 'updateTheme'])->name('theme.update');
        Route::get('/website', [AdminSiteController::class, 'edit'])->name('website');
        Route::patch('/website', [AdminSiteController::class, 'update'])->name('website.update');
        Route::get('/services', [AdminSiteController::class, 'services'])->name('services');
        Route::patch('/services', [AdminSiteController::class, 'updateServices'])->name('services.update');

        Route::get('/homepage', [AdminHomepageController::class, 'layout'])->name('homepage');
        Route::patch('/homepage', [AdminHomepageController::class, 'saveLayout'])->name('homepage.update');
        Route::prefix('/homepage/{type}')->whereIn('type', array_keys(config('homepage.types')))->group(function (): void {
            Route::get('/', [AdminHomepageController::class, 'index'])->name('homepage.items');
            Route::get('/new', [AdminHomepageController::class, 'edit'])->name('homepage.new');
            Route::post('/', [AdminHomepageController::class, 'save'])->name('homepage.store');
            Route::get('/{item}', [AdminHomepageController::class, 'edit'])->whereNumber('item')->name('homepage.edit');
            Route::patch('/{item}', [AdminHomepageController::class, 'save'])->whereNumber('item')->name('homepage.save');
            Route::delete('/{item}', [AdminHomepageController::class, 'delete'])->whereNumber('item')->name('homepage.delete');
            Route::get('/{item}/preview', [HomepageController::class, 'preview'])->whereNumber('item')->name('homepage.preview');
        });

        Route::get('/inquiries', [AdminInquiryController::class, 'index'])->name('inquiries');
        Route::get('/inquiries/export/{format}', [AdminInquiryController::class, 'export'])->whereIn('format', ['pdf', 'xlsx', 'csv'])->middleware('throttle:20,1')->name('inquiries.export');
        Route::get('/inquiries/{inquiry}', [AdminInquiryController::class, 'show'])->whereNumber('inquiry')->name('inquiry');
        Route::patch('/inquiries/{inquiry}', [AdminInquiryController::class, 'update'])->whereNumber('inquiry')->name('inquiry.update');

        Route::post('/inquiries/{inquiry}/reply', [AdminEmailController::class, 'reply'])->whereNumber('inquiry')->middleware('throttle:20,1')->name('inquiry.reply');

        Route::prefix('/people/{kind}')->whereIn('kind', array_keys(AdminPeopleController::KINDS))->group(function (): void {
            Route::get('/', [AdminPeopleController::class, 'index'])->name('people');
            Route::get('/new', [AdminPeopleController::class, 'create'])->name('people.create');
            Route::post('/', [AdminPeopleController::class, 'store'])->name('people.store');
            Route::get('/export/{format}', [AdminPeopleController::class, 'export'])->whereIn('format', ['pdf', 'xlsx', 'csv'])->middleware('throttle:20,1')->name('people.export');
            Route::get('/{person}', [AdminPeopleController::class, 'show'])->whereNumber('person')->name('people.show');
            Route::patch('/{person}', [AdminPeopleController::class, 'update'])->whereNumber('person')->name('people.update');
            Route::delete('/{person}', [AdminPeopleController::class, 'destroy'])->whereNumber('person')->name('people.destroy');
            Route::post('/{person}/email', [AdminPeopleController::class, 'email'])->whereNumber('person')->middleware('throttle:20,1')->name('people.email');
        });

        Route::prefix('/surveys')->name('surveys.')->controller(AdminSurveyController::class)->group(function (): void {
            Route::get('/', 'dashboard')->name('dashboard');
            Route::get('/responses', 'responses')->name('responses');
            Route::get('/responses/{response}', 'show')->whereNumber('response')->name('show');
            Route::patch('/responses/{response}', 'update')->whereNumber('response')->name('update');
            Route::patch('/responses/{response}/contact', 'contact')->whereNumber('response')->name('contact');
            Route::post('/responses/{response}/withdraw', 'withdraw')->whereNumber('response')->name('withdraw');
            Route::delete('/responses/{response}', 'destroy')->whereNumber('response')->name('destroy');
            Route::get('/follow-ups', 'followUps')->name('follow-ups');
            Route::get('/export/{format}', 'export')->whereIn('format', ['pdf', 'xlsx', 'csv'])->middleware('throttle:20,1,survey-export')->name('export');
            Route::get('/questions', 'questions')->name('questions');
            Route::patch('/questions/{survey}', 'settings')->name('settings');
            Route::get('/questions/{survey}/new', 'question')->name('question.new');
            Route::post('/questions/{survey}', 'saveQuestion')->name('question.store');
            Route::get('/questions/{survey}/{key}', 'question')->where('key', '[a-z0-9_]+')->name('question.edit');
            Route::patch('/questions/{survey}/{key}', 'saveQuestion')->where('key', '[a-z0-9_]+')->name('question.update');
            Route::post('/questions/{survey}/{key}/move', 'moveQuestion')->where('key', '[a-z0-9_]+')->name('question.move');
            Route::get('/links', 'links')->name('links');
            Route::post('/links', 'storeCampaign')->name('campaign.store');
            Route::delete('/links/{campaign}', 'destroyCampaign')->whereNumber('campaign')->name('campaign.destroy');
            Route::get('/qr/{link}.{format}', 'qr')->where('link', '[a-z0-9-]+')->whereIn('format', ['svg', 'png'])->name('qr');
            Route::get('/audit', 'audit')->name('audit');
            Route::get('/audit/export/{format}', 'exportAudit')->whereIn('format', ['pdf', 'xlsx', 'csv'])->middleware('throttle:20,1')->name('audit.export');
            Route::get('/guide', 'guide')->name('guide');
        });

        Route::get('/email/summary', [AdminEmailController::class, 'summary'])->middleware('throttle:30,1,mail-summary')->name('email.summary');
        Route::get('/email', [AdminEmailController::class, 'index'])->name('email');
        Route::get('/email/export/{format}', [AdminEmailController::class, 'export'])->whereIn('format', ['pdf', 'xlsx', 'csv'])->middleware('throttle:20,1')->name('email.export');
        Route::post('/email', [AdminEmailController::class, 'send'])->middleware('throttle:20,1')->name('email.send');
        Route::post('/email/test', [AdminEmailController::class, 'test'])->middleware('throttle:5,1,mail-test')->name('email.test');
        Route::get('/email/inbox', [AdminEmailController::class, 'inbox'])->middleware('throttle:30,1')->name('email.inbox');
        Route::get('/email/inbox/{uid}', [AdminEmailController::class, 'message'])->whereNumber('uid')->middleware('throttle:30,1')->name('email.message');

        Route::get('/account', [AdminAuthController::class, 'account'])->name('account');
        Route::patch('/account', [AdminAuthController::class, 'password'])->middleware('throttle:5,1')->name('password');
        Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');
    });
});
