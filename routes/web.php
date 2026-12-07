<?php

use App\Http\Controllers\AboutController;
use App\Http\Controllers\AnimalController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\HelpController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LlmsTxtController;
use App\Http\Controllers\SitemapController;
use App\Http\Middleware\SetLocale;
use App\Livewire\Admin;
use App\Livewire\AdoptionForm;
use App\Livewire\AnimalCatalog;
use App\Livewire\Cabinet;
use App\Support\LocaleUrls;
use Illuminate\Support\Facades\Route;

/* ---------- Публічна частина ---------- */

/*
 * Сторінки, які мають українську й англійську версії з окремими адресами:
 * українська – без префікса, англійська – з /en (назви маршрутів en.*).
 * Окремі адреси потрібні пошуковикам: так англійська версія теж потрапляє в пошук (теги hreflang).
 * Шаблонам нічого міняти не треба – route('animals.index') на англійській сторінці сам веде на /en/pets.
 */
$localizedPages = function () {
    Route::get('/', HomeController::class)->name('home');

    Route::get('/pets', AnimalCatalog::class)->name('animals.index');
    // Розділ каталогу для виду (/pets/cat): окрема сторінка зі своїм заголовком і SEO-текстом.
    // Адреса тварини завжди закінчується її номером (leo-3), адреса виду – без цифр, тож вони не плутаються.
    Route::get('/pets/{speciesSlug}', AnimalCatalog::class)->where('speciesSlug', '[a-z]+(?:-[a-z]+)*')->name('animals.species');
    Route::get('/pets/{animal}', [AnimalController::class, 'show'])->name('animals.show');
    Route::get('/pets/{animal}/adopt', AdoptionForm::class)->name('animals.adopt');

    Route::get('/favorites', [FavoriteController::class, 'index'])->name('favorites.index');

    Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
    Route::get('/blog/{post}', [BlogController::class, 'show'])->name('blog.show');

    Route::get('/help', HelpController::class)->name('help');
    Route::get('/about', AboutController::class)->name('about');

    Route::view('/privacy', 'pages.privacy')->name('privacy');
};
Route::group(['localized' => 'uk'], $localizedPages);
Route::group(['localized' => 'en', 'prefix' => 'en', 'as' => 'en.'], $localizedPages);

Route::get('/favorites/cards', [FavoriteController::class, 'cards'])->name('favorites.cards')->middleware('throttle:60,1');
Route::middleware('auth')->group(function () {
    Route::post('/favorites/sync', [FavoriteController::class, 'sync'])->name('favorites.sync');
    Route::post('/favorites/{animalId}', [FavoriteController::class, 'toggle'])->whereNumber('animalId')->name('favorites.toggle')->middleware('throttle:120,1');
});

Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('/llms.txt', LlmsTxtController::class)->name('llms');

// Перемикач мови для сторінок без окремих мовних адрес (кабінет, вхід): запамʼятовує вибір на рік
// і повертає назад; якщо попередня сторінка має мовні версії – одразу на її відповідник
Route::get('/lang/{locale}', function (string $locale) {
    abort_unless(in_array($locale, SetLocale::SUPPORTED, true), 404);
    $back = url()->previous();
    if (! str_starts_with($back, url('/')) || str_contains($back, '/lang/')) {
        $back = route('home');
    }
    $route = LocaleUrls::routeForUrl($back);
    if (LocaleUrls::isLocalized($route)) {
        $query = parse_url($back, PHP_URL_QUERY);
        $back = app('url')->routeIn($locale, $route->getName(), $route->parameters()).($query ? '?'.$query : '');
    }

    return redirect($back)->withCookie(cookie()->forever(SetLocale::COOKIE, $locale, httpOnly: false));
})->name('locale.switch');
// robots.txt формується застосунком, бо адреса sitemap має бути абсолютною (з доменом сайту)
Route::get('/robots.txt', fn () => response(implode("\n", [
    'User-agent: *',
    'Disallow: /admin',
    'Disallow: /account',
    'Disallow: /lang/',
    '',
    'Sitemap: '.route('sitemap'),
])."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']))->name('robots');

/* ---------- Кабінет користувача (волонтера) ---------- */

Route::middleware(['auth', 'verified'])->prefix('account')->name('cabinet')->group(function () {
    Route::get('/', Cabinet\Dashboard::class);
    Route::get('/profile', Cabinet\Profile::class)->name('.profile');
    Route::get('/pets/new', Cabinet\AnimalForm::class)->name('.animals.create');
    Route::get('/pets/{animal}/edit', Cabinet\AnimalForm::class)->name('.animals.edit');
});

/* ---------- Панель адміністратора притулку ---------- */

Route::middleware(['auth', 'verified', 'can:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', Admin\Dashboard::class)->name('dashboard');

    Route::get('/applications', Admin\ApplicationIndex::class)->name('applications.index');
    Route::get('/applications/{application}', Admin\ApplicationShow::class)->name('applications.show');

    Route::get('/pets', Admin\AnimalIndex::class)->name('animals.index');
    Route::get('/pets/new', Admin\AnimalEditor::class)->name('animals.create');
    Route::get('/pets/{animal}', Admin\AnimalEditor::class)->name('animals.edit');
    Route::get('/moderation', Admin\ModerationQueue::class)->name('moderation');

    Route::get('/posts', Admin\PostIndex::class)->name('posts.index');
    Route::get('/posts/new', Admin\PostEditor::class)->name('posts.create');
    Route::get('/posts/{post}', Admin\PostEditor::class)->name('posts.edit');

    Route::get('/dictionaries', Admin\Dictionaries::class)->name('dictionaries');
    Route::get('/seo', Admin\Seo::class)->name('seo');
    Route::get('/donations', Admin\Donations::class)->name('donations');
    Route::get('/about', Admin\About::class)->name('about');
    Route::get('/settings', Admin\Settings::class)->name('settings');
});
