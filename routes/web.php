<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/
App::setLocale('ja');

Route::get('/', 'WelcomeController@index')->name('welcome');

Route::get('/sitemap.xml', 'SitemapController@sitemap')->name('sitemap.xml');
Route::get('/sitemap', 'SitemapController@sitemap')->name('sitemap');
Route::get('/llms.txt', 'SitemapController@llmsTxt')->name('llms.txt');

Route::get('/guide', 'StaticController@guide')->name('guide');
Route::get('/terms', 'StaticController@terms')->name('terms');
Route::get('/privacypolicy', 'StaticController@privacypolicy')->name('privacypolicy');
Route::get('/company', 'StaticController@company')->name('company');

Route::get('/contact', 'ContactController@contact')->name('contact');
Route::post('/contact', 'ContactController@send')->name('contact.send');
Route::get('/contact/result', 'ContactController@result')->name('contact.result');

Route::get('/category/{slug}', 'SearchController@category')->name('categoryPortfolio');
Route::get('/columns', 'ColumnController@index')->name('columns.index');
Route::get('/columns/{slug}', 'ColumnController@show')->name('columns.show');
Route::get('/search', 'SearchController@search')->name('search');
Route::post('/search', 'SearchController@search')->name('globalSearch');

Route::get('/portfolio/{id}', 'PortfolioController@viewPortfolio')->name('viewPortfolio');
Route::post('/portfolio/{id}', 'PortfolioController@clickPortfolio')->name('clickPortfolio');

Route::get('/profile/{id}', 'ProfileController@viewProfile')->name('viewProfile');

Auth::routes(['verify' => true]);

Route::get('login/google', 'Auth\LoginController@redirectToGoogle');
Route::get('login/google/callback', 'Auth\LoginController@handleGoogleCallback');

Route::group(['middleware' => 'auth'], function () {
    Route::get('/portfolio/mod/{id}', 'PortfolioController@viewEditPortfolio')->name('viewEditPortfolio');
    Route::post('/portfolio/mod/{id}', 'PortfolioController@editPortfolio')->name('editPortfolio');
});

Route::middleware(['verified'])->group(function () {
    Route::get('/myprofile', 'MyProfileController@myprofile')->name('myprofile');
    Route::post('/myprofile', 'MyProfileController@update')->name('editProfile');

    Route::get('/revoke_request', 'MyProfileController@revoke_request')->name('revoke_request');
    Route::post('/revoke_request', 'MyProfileController@revoke_consent')->name('revoke_consent');
});
