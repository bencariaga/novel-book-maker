# Vendor Packages in Laravel

## Composer Update Tips – Updating Specific Packages and Checking Outdated Versions

Hello guys, today I want to share a short video answering a question from a tweet which I think could be relevant for many of you. So while discussing one of the issues, I received this concern that if you run `composer update`, it may update not only the packages you intend to update, but also others which you may not want to update. So in this case, the solution was updating one package, and that comment author is afraid that Livewire would update. And let me answer it from a few different angles and show a few tricks.

So it's all in `composer.json` of your Laravel project, and this is an example from my Filament 3 course project, and PHPStorm automatically shows you the exact version that I have. So this is the rule for the version, and this is what was actually installed in the latest `composer update` or `composer install`:

```json
{
    "require": {
        "laravel/framework": "^11.0",
        "laravel/sanctum": "^3.2",
        "livewire/livewire": "^3.0"
    }
}
```

And it all depends on the syntax: which sign do you use, this one (`^`), or `~`, or asterisk (`*`). But in all of those cases, you can quickly check if there are new versions for certain packages with `composer outdated`. This command—it will show you if there are new versions of the packages compared to your current versions, and in two groups: these are kind of the main versions, the main packages that you `require`, and these are the dependencies which you would not specifically specify as required, but those would be automatically updated.

So this was one trick I wanted to show you: `composer outdated`. And then, for example, if you want to update certain package, but not touch others—for example, you want to update `laravel/sanctum` to 3.3, and your rule says 3.2 or higher—so let's try to run `composer update` for a specific package:

```bash
composer update laravel/sanctum
```

Only specific one package, and let's see what it does. It's upgrading only `laravel/sanctum`, not touching any other Filament or other packages that were still outdated. And now in my PHPStorm, I should get a refresh, and this is what it shows now: `sanctum` is on 3.3, and others were not touched.

So these are two tricks with Composer I wanted to show you: `composer outdated` and `composer update` with a specific package, which would kind of solve the problem in this question on Twitter.

And also, what I replied to this tweet is we have an article, a premium article on Laravel Daily: "9 Useful Features of Composer", which will also explain the differences between these three syntax versions. I will link that article in the description below. That's it for this time and see you guys in other videos!

---

## Creating Laravel Packages – A Course Overview and First Steps

Hello guys, today I want to present to you my new online course about creating packages. It was released last week on Laravel Daily. I just didn't have time to create a video version on YouTube because of Laracon; I've been traveling, so now I'm back and I want to present this to you and read a few chapters with you together as a free YouTube kind of portion of the course. If you want the full course, it's online on Laravel Daily for premium members.

It is a course for those of you who want to create packages, and typically it's a very small number of developers who would actually need to create packages, but it also could be an answer to those of you who ask, "How could I have some kind of helper and then reuse it in other projects?" It doesn't necessarily have to be a public package for everyone else; you could create packages for yourself to reuse the same functionality in your multiple projects.

For this example, I'm creating a real package which is actually released—it is on GitHub, `laravel-permission-editor`, which has already 30 (18) stars at this point. So during that text-form course, I'm creating exactly that step by step, so we have a kind of admin panel on top of the Spatie Laravel Permission package to manage roles and permissions. So let's take a look at how to create it from the very beginning and let's read the first lessons from this course.

By the way, I'm enjoying more and more creating text-based content and courses because it's easier for me to create, easier for you to consume, and easier for me to edit in the future for Laravel 10 and beyond. So in total, it's 12 lessons with 6,000 words with examples. Let's begin with lesson one, which is just the starting point.

The first thing I did: I've created this as a project, not as a package, but with routes, controllers, views (MVC), so it was as a part of a different Laravel project, like a dashboard with a URL. So this is our starting point: resource routes, then a `RoleController` with just simple CRUD, and then the same with permissions, but it's a roles index as well, in Blade. The design was taken from Tailwind UI, but it doesn't really matter for the package in this case. And we have the create form to store a role. So a typical Laravel application is the starting point:

```php
<?php

use App\Http\Controllers\RoleController;
use Illuminate\Support\Facades\Route;

Route::resource('roles', RoleController::class);
```

```blade
<form action="{{ route('roles.store') }}" method="POST">
    @csrf
    <input type="text" name="name" class="rounded border-gray-300" />
    <button type="submit" class="bg-blue-500 text-white px-4 py-2">Save</button>
</form>
```

Now, how to package it as a Laravel package to publish on GitHub? Our goal is to have this `composer require our-name/package-name`. So let me click on lesson two and start packaging the package.

It feels pretty weird for me to read the text as you can read yourself, but I will basically summarize it for you in a video format. So to create a package, first you need to create a Laravel project, and the package will live inside of that project in some folder, which you can provide. The starting point of the package could be created with a few boilerplates and starting packages—there's one from Spatie (and here's the link) and a few more packages—but I wanted to do it manually to show you how it works without any boilerplate.

So basically, you create a folder inside of your Laravel project: `packages/your-vendor-name/package-name`. Then after you have that inside, you need to create a `composer.json` in that folder, so you `cd` to that folder and do `composer init`. There will be a wizard with questions about what to name this and that; it doesn't matter that much until you actually decide to publish. I started with this structure: name is important, everything else not so much, and it could be changed anytime later even after publishing the package:

```json
{
    "name": "your-vendor/package-name",
    "autoload": {
        "psr-4": {
            "YourVendor\\PackageName\\": "src/"
        }
    }
}
```

Then we need to add that package into the `composer.json` of the project, so there will be two `composer.json` files: the Laravel project's and our package's inside of that project. The project should load the package like this and kind of override the package's GitHub URL with a repository like this:

```json
"repositories": [
    {
        "type": "path",
        "url": "packages/your-vendor-name/package-name"
    }
]
```

This basically says that this will be loaded not from GitHub yet, but instead from a local folder. Then we run `composer update`, and if we have no errors, the package is ready to be consumed in the Laravel project. Nothing visual yet; we've just registered and prepared our package to be consumed.

Now let's actually create the service provider, which is the next step. The next lesson is about the service provider. You need to create a service provider for your package in your folder `packages/vendor/package-name/src/` (which stands for source) and then your provider name, typically it's `PackageNameServiceProvider`. You can create that manually or you can use the Artisan command `php artisan make:provider`, which would generate the provider inside of the Laravel application, but then you just move it into the folder, changing the namespace. This is very important: the namespace should come from the package, and not something like `App\Providers`. Every service provider has two methods: `register` and `boot`. In our case we will be interested in the `boot` method. But to use that service provider, basically a service provider is a place where you register various bindings, configurations—kind of like a global config. If you need a separate tutorial about service providers—what they are and how to use them—I will link that in the description below separately.

So we register our service provider and the namespace, PSR-4 autoloading of the `src/` folder with the exact namespace that we will provide in the service provider (this one). So you will repeat that in all of your files inside of the package, and then we register that provider:

```php
<?php

namespace YourVendor\PackageName;

use Illuminate\Support\ServiceProvider;

class PackageServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        //
    }
}
```

Okay, now we have a service provider, and even then nothing visual yet. So in the next lesson, let's create a controller and a route—the actual functionality of the package. The registration of everything, the configuration, is kind of ready. Now let's create the functionality and implementation, so we'll see the first visual result.

First we create the controller: `RoleController` with just returning "it works" without any views for now. So our next goal is to create something that works to show this on the page. We create the controller inside of `src/`, and that source `src/` you can call that as an `app` folder in your Laravel application. So `app/Http/Controllers` in the package becomes `src/Http/Controllers`. You create this file—you can do that manually or create it with `make:controller` in the Laravel app and then move it, with a namespace again. Namespace is very important: should be `PackageNamespace\Http\Controllers`. And then you have a method returning anything:

```php
<?php

namespace YourVendor\PackageName\Http\Controllers;

class RoleController
{
    public function index(): string
    {
        return 'It works!';
    }
}
```

Then you create the route for that route. The route is also within that package, but outside of `src/`; as in a Laravel application there's `app` and there's one level above `routes/web.php`. Same here: above `src/` folder, there's `routes/web.php`. You use that controller again with the namespace, and you have `Route::resource`:

```php
<?php

use Illuminate\Support\Facades\Route;
use YourVendor\PackageName\Http\Controllers\RoleController;

Route::resource('roles', RoleController::class);
```

Then we'll register the routes in our service provider. Actually, the default service provider from Laravel, the `RouteServiceProvider`, is the place where they register routes (API and web). So this is exactly what we're doing here: in the `boot` method we do a route group and we load routes from `routes/web.php`, which is one level above the service provider, and also for all those routes we set the prefix and the route naming:

```php
<?php

namespace YourVendor\PackageName;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class PackageServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Route::prefix('permission-editor')
            ->as('permission-editor.')
            ->group(function () {
                $this->loadRoutesFrom(__DIR__ . '/../routes/web.php');
            });
    }
}
```

Then we launch `composer update` to update everything.

Now if we hit `/permission-editor/roles`—so this `permission-editor` is the prefix from the route group in the service provider, and then the URL is `/roles`, which already comes from the route file itself—then we see it works in the browser. So this is the first working page of our new package, which is locally for now. But then step by step, inside of the course I will explain how to, for example, load Blade views in the next lesson and then more functionality, and then how to actually publish it on GitHub and Packagist. So this will be the end of the YouTube kind of trailer, you can call it. So you see the first step how to create the package.

If you want the full course, it's unlockable on Laravel Daily for premium members, so subscribe to that if you want to get this course, also more than 25 more courses, premium tutorials, and everything to come in 2023 and beyond. As a proof that it actually works, I can quote a comment from Gavin, who went through that course and actually released his own new package. It's a great motivation for me that my tutorial actually converted to something created by someone else. So I will keep doing more tutorials on Laravel Daily and here on YouTube, and see you guys in other videos.

---

**Folder structure for the package:**

```txt
packages/
└── your-vendor/
    └── package-name/
        ├── composer.json
        ├── src/
        │   └── (service provider, controllers, etc.)
        └── routes/
            └── web.php
```

**Example `composer.json` inside the package:**

```json
{
    "name": "your-vendor/package-name",
    "autoload": {
        "psr-4": {
            "YourVendor\\PackageName\\": "src/"
        }
    },
    "extra": {
        "laravel": {
            "providers": [
                "YourVendor\\PackageName\\PackageServiceProvider"
            ]
        }
    }
}
```

**Adding the local repository to the project's `composer.json`:**

```json
"repositories": [
    {
        "type": "path",
        "url": "packages/your-vendor/package-name"
    }
],
"require": {
    "your-vendor/package-name": "@dev"
}
```

**Service provider skeleton (`src/PackageServiceProvider.php`):**

```php
<?php

namespace YourVendor\PackageName;

use Illuminate\Support\ServiceProvider;

class PackageServiceProvider extends ServiceProvider
{
    public function register()
    {
        //
    }

    public function boot()
    {
        // Load routes
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
    }
}
```

**Route registration inside `routes/web.php`:**

```php
<?php

use YourVendor\PackageName\Http\Controllers\RoleController;

Route::resource('roles', RoleController::class);
```

**Controller example (`src/Http/Controllers/RoleController.php`):**

```php
<?php

namespace YourVendor\PackageName\Http\Controllers;

use Illuminate\Http\Request;

class RoleController
{
    public function index()
    {
        return 'It works!';
    }
}
```

---

## Contributing to a Package – Optimizing Database Queries and Creating a Pull Request

Hello guys, in this a bit longer video I want to show you step by step how to create a pull request to some Laravel package, a real pull request to a real package. So I've been working on a few videos about `laravel-translations` package and then I've noticed one thing that could be optimized. So one of the classes in that package is `ImportTranslationsCommand`, and it has a feature called or function called `importLanguages()`. So if we navigate to that, there's an array of languages, and if we scroll down at the end of that function, there is this: so `create()` language for each of the language in that array, which fires too many queries to the database.

```php
<?php

namespace Package\Translations\Console;

use Illuminate\Console\Command;
use Package\Translations\Models\Language;

class ImportTranslationsCommand extends Command
{
    protected function importLanguages(array $languages): void
    {
        collect($languages)->each(function ($language) {
            Language::create($language);
        });
    }
}
```

So in this video, I will optimize that so you will learn how to fire two queries instead of 100 queries here, and then by the end of this video, we will have a pull request, a real pull request to real package. I've just done it seven minutes ago as you can see, so you will learn step by step how to do that. I will fork the package, I will clone and make the changes, and then submit a pull request.

And also along the way, I will show you two tools how to measure the amount of queries, database queries in a non-visual environment. So on a visual web page, you will probably use something like Laravel Debugbar, but how to measure the amount of queries on Artisan command? I will show you two ways to do that. All of that and more along the way in this video in a detailed way. Let's go!

So first, to make any changes to the package and to submit a pull request later, we need to fork the package into our own GitHub, which is in my case `povilaskorop`. So I click Fork, GitHub suggests to me that it should be `povilaskorop/translations`, and I'm fine with that. Copy the `main` branch only—it may depend on the package settings—and I click Create Fork.

Great, now I have the fork here, and now I need to clone the fork of the package into my repository. So here I am in my main `composer.json` of my Laravel project where I use the `laravel-translations` package, the original one, and I need to replace this with my own cloned one. How to do that? We need to clone it down from `povilaskorop` again, and to do that, I click Code and I get the URL of the package. I copy that one and then I go into terminal on my own project—this is the terminal on the left hand side—and then I go `git clone`, paste the URL, and then provide the folder to clone to, and in this case, I will do `packages/laravel-translations` like this. And look what happens: now it is cloned into a folder called `packages/laravel-translations`.

Let's close the terminal for now, open the file tree, and we have `packages/laravel-translations` here. Next, every package should have a service provider, and we need to add that to our own service providers into `config/app.php` of our Laravel application. So I've opened the packages, and here we have `LaravelTranslationsServiceProvider`. So let's add exactly that: `LaravelTranslationsServiceProvider`, autocompleted by my PHPStorm. But here's an important thing: we need to replace this thing with our own source, and we can do that in our `composer.json`. If we scroll down, there is `autoload` `psr-4` here, and in here we need to add that the namespace of out-the-box `laravel-translations`—this one—would actually point to another folder:

```json
{
    "autoload": {
        "psr-4": {
            "App\\": "app/",
            "Database\\Factories\\": "database/factories/",
            "Database\\Seeders\\": "database/seeders/",
            "Package\\Translations\\": "packages/laravel-translations/src/"
        }
    }
}
```

So out-of-the-box `Package\Translations\` like this would actually mean our own folder of `packages/laravel-translations/src/`. So now we're using our own forked version of the package instead of the original one. To finalize the switch, we need to run `composer dump-autoload`.

Great! Now as a proof that I'm actually using the local version, let me try to change something here in the console commands of `ImportTranslationsCommand`. For example, in the `handle()` method, let's do `dd('working')` something like this:

```php
<?php

namespace Package\Translations\Console;

use Illuminate\Console\Command;

class ImportTranslationsCommand extends Command
{
    public function handle(): void
    {
        dd('working');
    }
}
```

And let's run Artisan command: `php artisan translations:import`. Again, console, let's clear it up: `php artisan translations:import` and "working", great! So now we can work on improving the package within our own fork, test it, and then push to the repository.

Now it's time to get to the actual optimization to Eloquent thing, and let's remove that `dd()` and in the `handle()` method of that translation command, there's `importLanguages()`. And that `importLanguages()` has a big array of languages, and at the bottom of that does this: so putting that into collection and then `each()` creating a language, which fires as many Eloquent queries to the database as there are languages. In current case, it's 127 languages from what I remember, so 127 queries to the database. We can of course optimize that.

First, how did I find out that there are many queries in database? I will show you two tools to test the amount of queries from Artisan command. Typically, if it was a website, a web page, I would suggest to use Laravel Debugbar, which shows the debugbar with the amount of queries, but in this case, it's Artisan command. So how do you measure the queries here?

The first tool is free, and the second one is not free. The first tool is, if we scroll up our `composer.json`, it's Laravel Telescope. It's the official first-party package from Laravel team themselves, and it shows a lot of things, among those the queries. So here I am in my Telescope dashboard, queries are empty, I've emptied that intentionally. And we will launch that command of `translations:import`, intentionally deleting all the other or commenting out all the other functionality—it's irrelevant for us for now. `importLanguages()` is what we're focusing on, and let's launch it and see what Telescope shows us. Successful command in the database, we'll refresh, and we have the languages here, and in the Telescope, we have this. So as you can see, there are hundreds of queries, or one query for every language. But the downside of Telescope here, it doesn't show the amount, the total count of queries.

That's why I went to another tool called Spatie Laravel Ray, which is not free—I'm not affiliated with that, I don't get paid for this video, but I sometimes use Ray myself locally. It's just for debugging, so you can debug a lot of stuff into your local application on my MacBook, and I think there's Windows version as well. So I've installed that Ray already here in my `composer.json`, and then I can do, in the command I can do `ray()->countQueries()`, and then inside function with whatever you want to count. In this case, that count will count just this one function, it may be more functions here:

```php
<?php

ray()->countQueries(function () {
    $this->importLanguages($languages);
});
```

And now if we launch `translations:import` again, and actually let's put the Ray on the screen and enable "float on top" so it would be visible all the time. I launch `translations:import` and Ray immediately shows the amount of queries and total time: 105 queries in total! This is the thing that we need to optimize.

So now we'll get to the actual optimization, and what can we optimize here? I will show you two optimizations. First thing is instead of using `Language::create()`, you can use `Language::insert()` and provide the array of values, which is exactly this one. So instead of collecting and doing `each()`, we can do just `$languages` here outside of that `collect()`, and this would do the same thing as this collection method. Model `create()` function does not accept the array, there's no `create()` with the array, but there is `insert()` with array:

```php
<?php

namespace Package\Translations\Console;

use Package\Translations\Models\Language;

class ImportTranslationsCommand
{
    protected function importLanguages(array $languages): void
    {
        Language::insert($languages);
    }
}
```

That said, important difference: `insert()` is a database query builder function, `create()` is an Eloquent function. So in database query builder, there won't be any events of Eloquent automatically fired, like for example, it would not automatically set `created_at` and `updated_at`, it would not fire any observers, events, or any Eloquent magic that you have. It's just a query to the database, but in our case, it's totally fine because in the `languages` table we don't have `created_at` and `updated_at`. Auto increments happens on the database level, so we don't need Eloquent for that. So in our case, `insert()` is a great optimization!

Let's comment this out, save, and relaunch our command `translations:import` again. It is successful in the database. So we had 104 rows, refresh 208, which means it is successful, and in Ray, we have two queries. So instead of hundreds of queries, we have two! Well, it's not one query because there's also a query before that `insert()`, if we scroll up, there was `Schema::hasTable()` check, so this is one query, and then `insert()` is second query.

So at this point, some of you would say, "Great, optimized! Let's just push that change and move on." But what I've noticed here in the package in the main `handle()` method, if we scroll up, there's no check of whether the languages are already imported. So whenever you launch `translations:import`, it will import languages every single time, 100 languages. That's why actually we have currently 208 rows in the database and not 104, so we have duplicate languages. This is a bug in the package, but I will fix it along the way with this optimization.

But how do we exactly do that? Let's scroll down again. So `Language::insert()`, there is no `insertOrCreate()` or `updateOrCreate()` or something. We need to check each record whether it is in the database or not. And you could of course do again go back to `collect()` and then check if that is in the database and then insert or not, but that would be even worse optimization: two queries for each language.

So in this case, I came up with this method—I would just copy and paste it from my notes to save you some time pasting the code, and this is what I came up with:

```php
<?php

namespace Package\Translations\Console;

use Package\Translations\Models\Language;

class ImportTranslationsCommand
{
    protected function importLanguages(array $languages): void
    {
        $dbLanguages = Language::pluck('code')->toArray();

        $newLanguages = collect($languages)
            ->reject(fn ($language) => in_array($language['code'], $dbLanguages))
            ->toArray();

        if (! empty($newLanguages)) {
            Language::insert($newLanguages);
        }
    }
}
```

First we get all the languages from the database, then we have the languages as array, we turn that into a collection, and we use two collection methods: we `reject()` all the records, all the languages that exist inside of `$dbLanguages` contained. So we have one database query to get all languages, then process the filter with collections, and then getting it back to the array, and then getting back to our original optimization of `Language::insert()`. But the thing is that languages are already filtered.

So let's try it out! Let's comment that out, and now if we launch that, I assume they should stay the same 208 languages in the database, nothing should be imported because of that filter in the code result. Refreshing the database: 208, so no languages were duplicated! As a proof that it actually works, let's change one of the languages, for example, to `zz` Zulu. So change the code and try to re-import again, and refresh the database, and we have 209 rows. So ordering by `id` descending, we have Zulu with `zz`, so the filter is working correctly.

So let's change it back to `zu`, and let's totally remove the old collection method in favor of the new one, and let's clean up before we would do a push and a pull request. So I'll return everything that it was commented out and remove our `ray()` like this.

As a final check of the code changes before pushing, I'm using SourceTree—you can use any other Git client. I will open the file folder of `packages/laravel-translations`, open and see what changes are actually made. So what we will push here, what we will commit is just instead of the collection, we will have our own new code. So we didn't change anything else, didn't accidentally delete anything, we can just push our code.

I am used to doing that via terminal, so let's do `cd packages/laravel-translations`, then do `git status` just to check if everything is okay, then we do `git add .` all the changes, let's clear it up, `git commit -m "Optimized languages import"`, and we push to our `main` branch: `git push origin main`. Now we're pushing to our fork, not to the original package yet. So we're pushing, it is successful.

Now if we refresh the page on GitHub with our own fork, we just reload it, now it says "1 commit ahead". And now you can click "Contribute" and "Open pull request". I click that. Every package should have its own contributing guidelines, so you should read that before committing the pull requests. GitHub would tell you automatically whether there are no conflicts with the main code; in my case, there are no conflicts here.

It is important to explain your pull request to the author so it would take minimum amount of time for them to review and test and actually merge the changes. So I will just leave a friendly message: "I've noticed that language import can be optimized from 100+ DB queries to just one, or in fact, it's not one, just a few." And that's it, "Create pull request". I click "Pull request", and now I'm redirected to the original package, which has pull requests, and my pull request is on the list.

Now it's down to the author whether to merge my pull request, or maybe comment something, or maybe reject my pull request if they wish—that is on their side. Let's see what happens! Actually, you can visit the package, maybe by the time this video airs, that optimization is already merged and deployed to the new version of the package, we'll see.

But for now, this is what I wanted to show you: how to contribute to some package, then how to optimize Eloquent query, and a few things you have hopefully learned along the way. If you want to learn more about database optimization specifically, I have at least a few courses on my Laravel Daily website. I can mention a few, like "Better Eloquent Performance" is one, "Laravel Refactoring Examples", "How to Structure Databases in Laravel", and also recently re-shot "Eloquent: Expert Level". So subscribe to the Laravel Daily membership to get all of those courses and more premium tutorials, and also you support this YouTube channel so I can shoot these videos for free. And see you guys in other videos!

---
