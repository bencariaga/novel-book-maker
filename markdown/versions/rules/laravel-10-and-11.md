# New Features in Laravel 10 and 11

## Review of New Features in Laravel 10

Hello guys! So Laravel 10 is released this week officially, and in this video, let's review the new things.

Let's start with the homepage. This is what you will see on Laravel 10 if you do `laravel new` like I did in my terminal:

```bash
laravel new my-project
```

Here's a `laravel new` project—it installs Laravel 10 with this new homepage. And this homepage was a contribution of Jess Archer here on GitHub. It's not a major new breaking feature, but it does look really good, and also design credit to DesignJoy.

Now, every new version of Laravel comes with two official documents: Upgrade Guide and Release Notes. Upgrade Guide is for those of you who want to upgrade existing Laravel 9 or below versions to Laravel 10 projects, and Release Notes is just what new features and what new functionality it brings.

So let's start with the Upgrade Guide: how can you upgrade, is it a big upgrade, is it a breaking thing, and will it be a big task to upgrade existing projects?

If you are coming from Laravel 9, the answer is no, it will be very, very easy! In fact, so easy that the Laravel 10 version is the shortest version ever in terms of Upgrade Guide. I've tweeted about it and thought to specifically calculate the size of Upgrade Guide documents—which are publicly on GitHub in the docs—and 10 kilobytes is the smallest version over the last five versions, only 10 kilobytes!

And even if you look at the contents of that Upgrade Guide, high impact changes—there are only two, and those both are not about Laravel actually: updating dependencies and PHP 8.1. So this is probably the most significant change: you need to have PHP 8.1 to use Laravel 10, so you may need to upgrade your server. Then also Composer 2.2 and a few dependencies, and also `minimum-stability` should be `stable`:

```json
{
    "require": {
        "php": "^8.1",
        "laravel/framework": "^10.0"
    },
    "minimum-stability": "stable"
}
```

I'm planning to shoot a separate video about what that `minimum-stability` means for packages and in general, and why it may be important, but generally, these are all high impact changes. Everything else is medium or low, or in more cases, it's even very low, or—let me find it—there was something "none or optional".

So in general, you can run through that Upgrade Guide pretty quickly, identify what is important for your project, but in many cases, you will just need to upgrade Laravel version in the `composer.json`, rerun `composer update`, and it will just work! This was proved to me on Twitter as well by Benjamin, who just tweeted that he only needed to upgrade the dependencies—that's it.

Now let's go to the second official document, which is Release Notes, and it's about new features of Laravel 10. And looking at new features, I would probably call Laravel 10 a boring version. Maybe "boring" is not the right word, but not too many new features, to be honest. And it reminds me of another video of Brent talking about PHP 8.2 version, which he also called boring—it's a totally hilarious video, I recommend you to watch it, and I will link that in the description below.

But "boring" in a good way: boring means two things. First, stable, which is good for everyone, right? And then, in Laravel's case, they changed the logic of releasing new features and release a lot of things in minor versions. So even on this YouTube channel, you probably have seen a lot of videos about 9.x—they released things like `php artisan about`, like UUID support natively, and many more features in Laravel 9.x on general releases every Tuesday. So there were not many more features left to release separately in Laravel 10, so I would maybe even consider that as Laravel 9.52 in a way.

Even if we look at that Release Notes document, I also compared that to the older documents on my Twitter, and this is the chart: it's not the smallest, but it's the second smallest document in Release Notes—a smaller one was only 5.7.

So, not many new features released in Laravel 10, but still a few of them, and let's take a look at them.

So if we go through that same document: number one, and probably the most awaited feature since it was announced officially, it's about types. So finally, for a lot of people, when one generates controllers, we will have something like this—return types, `Response` return type here:

```php
<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;

class UserController extends Controller
{
    public function index(): Response
    {
        return response('Hello World');
    }
}
```

And also it will be the same within Laravel ecosystem, so `make:controller`, `make:model`, and everything, and also Breeze, Jetstream, and others will also support this return type thing. I have a separate video about that in detail, so I will link that in the description below. So, one of the most awaited changes!

Then also a new feature—but it's not a feature of Laravel 10 itself—is Laravel Pennant, a new package for feature flags. There were packages for feature flags in Laravel ecosystem even before, but now we have a first-party official package, and I will review that in a separate video next week, probably here on YouTube, so subscribe to the channel to not miss anything. But basically, you can define some kind of feature and enable that, for example, for 10% of your customers or for specific roles or for a specific segment of users while you are in testing mode, and then enable it for everyone when it's working properly:

```php
use App\Models\User;
use Laravel\Pennant\Feature;

Feature::define('new-api', function (User $user) {
    return $user->isInternal();
});
```

So that's the second new thing.

Then, Process interaction. This thing is kind of a big deal for those who actually use processes—in my experience, it would be a very small portion of developers, but that very small portion would highly appreciate that big change. So personally, I don't do anything like `Process::run()` ever in my project or something like this:

```php
use Illuminate\Support\Facades\Process;

$result = Process::run('ls -la');

return $result->output();
```

So I cannot comment too much on that. You can read more in the official documentation and see if that Process change is a big thing for you for Laravel 10.

And also for testing, now along with running the test, you can also profile, which means how much time it takes to run specific tests, so you can identify the slower tests.

And basically, that's it for Laravel 10 new features—again, not a lot, right? But at the same time, a lot of things were released, again, in Laravel 9 already.

But that's not all! In this video, I want to mention a few more changes, not from the Laravel framework itself, but from Laravel ecosystem packages.

For example, Laravel Installer has two quite interesting new small features, but pretty important for me personally. So when you do `laravel new` with the installer, now you can do `--breeze`:

```bash
laravel new my-project --breeze
```

Which will install Laravel Breeze for you. For me personally, it's a huge thing because for every demo project, I do `laravel new`, `composer require laravel/breeze`. So if you are like me, that could be a small time-saver for you.

And another time-saver if you use Pest instead of default PHPUnit: within the same Laravel Installer, you can do `--pest`:

```bash
laravel new my-project --pest
```

What would it do? If we go to file changes, it will install Pest—basically, it would replace test feature `ExampleTest` with Pest feature, Pest unit, will do `pest:install` and `composer require pestphp/pest` for you automatically.

That said, with Pest, there's a gotcha for Laravel 10: if you want to install Pest 1, you need to do some manual changes for it all to work, so I just wanted to mention that. It's mentioned on the official Pest PHP Twitter.

Finally, I want to mention two more changes which may come as a surprise to you if you use those particular features, so I want to help you avoid any of those surprises.

First, `$dates` property: if you still use `$dates` on Eloquent, it was deprecated in Laravel 9 or even 8, and now it's completely removed! So instead of `$dates`, you should use `$casts`:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    // Old (removed in Laravel 10):
    // protected $dates = ['paid_at'];

    // New (use casts instead):
    protected $casts = [
        'paid_at' => 'datetime',
    ];
}
```

That was the thing for a very long time, but in Laravel 10, it became officially removed, so that's one thing.

Then, language directory: by default, `laravel/laravel` skeleton will not contain `lang` folder anymore. So if I open the project in PhpStorm, as you can see, there's no `lang` by default. There's a commit by Taylor Otwell removing `lang` directory by default. Taylor tried to simplify and clean up the folder structure, and `lang` was kind of a natural change because not everyone is using `lang` default files directly. So they remained in `laravel/framework` internally, and if you want to publish them in the console, you can do:

```bash
php artisan lang:publish
```

Let's try it out: "Language files published successfully." And now you do have those `lang` files, but by default, they are not present.

Also, I want to remind you of a tool that can help you with upgrades of Laravel versions—not only 10, but below, and a few versions in a row—which is Laravel Shift. It is mentioned in the documentation as well, so if you go to laravelshift.com, click "Run Shift", and there's a list of shifts, one of them is from Laravel 9 to Laravel 10.

And if you're watching this video in the week of the release of Laravel 10, I have a giveaway of that particular shift until Sunday, February 19th! You can participate in that giveaway by answering one question. So if you haven't seen it, I will link that in the description below—the video about the giveaway.

But by the way, I'm not affiliated with Laravel Shift in any way, I don't get paid for mentioning it—I'm just a happy user and recommend it to everyone!

And that's it! That's new Laravel 10: pretty simple, very stable, with not a lot of new features, but I'm sure there will be many more to come in 10.x minor versions, like it was in Laravel 9.

So subscribe to my YouTube channel to get all the news, and share in the comments below: which feature of Laravel 10 is important to you, what do you think about the new version, and what surprised you maybe? Let's discuss in the comments below!

Congratulations everyone on the new release, and see you guys in other videos!

If you want to see how to quickly set up testing in a fresh Laravel project using Pest, check out this [Laravel Pest setup tutorial](https://www.youtube.com/watch?v=ZKaGYvgLtwA). This video is relevant because it demonstrates the hands-on process of configuring the Pest testing framework in Laravel.

---

---

## Overview of New Features in Laravel 11

Hello guys! So Laravel 11 is finally out after all those talks on Twitter and elsewhere about all the upcoming new changes, and it's time for a review! In this video, I will briefly talk about new changes and features, so it will be kind of a quick overview for you to get up to speed, and then later on this channel, I will shoot deeper dives into various topics.

So if you install Laravel now, this is how your homepage will look like. Now let's see what's inside. And in addition to this video, a few more announcements: this video is also available in text form on our website Laravel Daily, so we publish the text version first on the day of the release and then video now, so I will link that one in the description below. And also, we re-released our course for beginners, which is free for everyone without any registration or membership. So on our courses page, there's the *Laravel 11 for Beginners* free course—your first project in 17,000 words, text-based course. It is a refreshed text-based version of our older free course, which was for Laravel 9, which was video. So I will link that one in the description below as well. I'm pretty sure that on this channel there are not many beginners, but you can send this course to anyone who wants to start with Laravel from scratch.

Now let's see what's inside the new Laravel 11!

So here I am; I installed a new Laravel project, and the first thing is the so-called "slim skeleton," which I would personally call a "Spring Cleanup." So I talked to Taylor during Laracon EU, and he told me it was overdue to clean up all the massive amount of files which were added over the years in the Laravel framework, like a lot of providers, a lot of middlewares, and stuff like that.

So in the new Laravel 11 skeleton, this is how the `app` folder looks like. Do you see a lot of files and folders kind of missing? So there are no things like `app/Http/Middleware` at all. There's only one provider instead of five providers that used to be here, and more things are kind of missing, but actually, they are optimized and hidden inside of the framework for the majority of features which you almost never need to touch or edit anyway. So it's not removal of the feature; it's simplification of the skeleton for the most common usage.

And the majority of the configuration was actually moved to a file which was less important over the years, but now it is very important, which is `bootstrap/app.php`. So this kind of takes over the role of service providers. So there was `RouteServiceProvider`, `ViewServiceProvider`, and others; now a lot of things are configured here, like routing files, middlewares, exceptions, and stuff like that:

```php
<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        //
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
```

And also part of the cleanup was the `routes` folder. So you can see only `routes/web.php` and `routes/console.php` here. And on the left, you can see the `routes` folder, but there's no `routes/api.php` here.

And this is actually our next topic: by default, API is not installed in Laravel. You need to install it separately. By default, Laravel assumes that you're working with a web project and not an API. If you want to work with an API, you run the `php artisan install:api` command:

```bash
php artisan install:api
```

Which will update your `composer.json` to install `laravel/sanctum`, which is not installed by default, and also publish the `routes/api.php` file.

For now, let's not run the migration. So the only thing you need to do manually is add that trait to your `User` model, as it used to be before Laravel 11:

```php
<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens;
}
```

But now we have `routes/api.php` here generated by that Artisan command, with middleware `auth:sanctum`, which was also installed by that Artisan command:

```php
<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');
```

The next change which was supposed to be pretty big but ended up pretty small is config files and folder structure. So the backstory is this: when Taylor introduced the slim skeleton the first time in June '23, all configuration files were not present by default. So they were all moved either to the `.env` file or other places in the framework. And to be honest, that scared me personally, especially when thinking about beginner developers who would have trouble finding what is where.

But then in February, Taylor rethought that decision and kept the majority of the configuration files there, just made a spring cleanup and removed five of the files compared to Laravel 10. So the lesser important ones, or for example `config/sanctum.php`, is also installed by that `install:api` which we did earlier. So there's no file like `config/cors.php` anymore or `config/view.php` anymore. But have you ever needed to actually edit them? And that's exactly the point of that cleanup.

Next, there were a few changes to defaults in Laravel 11 which were introduced actually in the latest versions of Laravel 10 already, which is Pest and SQLite. So now if you do `laravel new` with the Laravel installer, let's choose "no starter kit," and Pest is the default choice. But also, Laravel is now smart enough to detect whether you use Pest or not based on the files that you have in your system, whether there are certain Pest files.

And side note: we recently re-released our older course *Testing in Laravel 11 for Beginners*, updated with examples for both Pest first and PHPUnit as a secondary option. So I will link that course as well in the description below.

So now if we continue, let's choose Pest, no Git repository, and later you will see the database choice—this one: migrations. And by default, Laravel will suggest choosing SQLite, not MySQL, just for a quicker start to have the database in memory first, because maybe you don't even need the database in the very beginning of the project, and then you later will configure it when you need it. Or maybe you would choose SQLite as the default driver anyway—even on production projects for smaller projects, it's totally fine!

Next, Laravel 11 adds three new commands to the `make` family: `make:enum`, `make:class`, and `make:interface`. So for example, `make:class SomeService` would generate `app/SomeService.php`, or probably I should have `app/Services/SomeService.php` like this:

```bash
php artisan make:class Services/SomeService
```

And it would generate just any Laravel class:

```php
<?php

namespace App\Services;

class SomeService
{
    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        //
    }
}
```

So there's a similar command for `enum` and `interface`, and I'm planning to shoot those videos separately a bit later.

The next new feature: have you noticed this line in `bootstrap/app.php`, in addition to the routes files? What is that `/up` route? This is a page for potentially any health check in your project, which by default just checks if the application is up and running and also shows that the page is rendered in 45 milliseconds in this case—so the time. And also, I'm planning to shoot a separate video on how to use that health check in more detail.

And next, to save you some time, I will actually just run through the rest of the text-based article about Laravel 11, just mentioning the features, and for some of those, I will get into those topics deeper in future videos. If you want a specific deep dive on any of those, shoot in the comments below!

So the next thing is the `Dumpable` trait. So you can make any class dumpable and then have chain `dd()` like this—a small but convenient feature:

```php
<?php

namespace App\Services;

use Illuminate\Support\Traits\Dumpable;

class InvoiceService
{
    use Dumpable;
}

// Usage:
$service->dump()->process();
```

Then limit eager loading now became a part of the Laravel core. Before that, you needed to have a package `eloquent-eager-limit` by Jonas Staudenmeir; now it is adopted into first-party Laravel itself.

Then `casts()` method allows you to build more complicated casting, so not just array, but have some logic and then return array. You can still use `$casts` as a variable, but a method `casts()` is kind of a new additional option which has priority over the variable—again, maybe a topic of a separate future video:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class User extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
```

Next small thing for convenience is the `once()` helper function. So if you need some operation multiple times in your project request lifecycle, it's kind of like an internal quick caching mechanism to avoid running that again and again. From what I remember, it used to be a package called `spatie/once`; now it is inside of Laravel itself:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class User extends Model
{
    public function stats(): array
    {
        return once(function () {
            // Expensive calculation or DB query
            return ['posts_count' => $this->posts()->count()];
        });
    }
}
```

And then the new welcome page that you already have seen.

And last but not least, to use Laravel 11, you need a minimum of PHP 8.2 now.

How to upgrade or whether it's worth to upgrade, it's your personal preference and choice, and I'm planning to shoot a separate video from my car on Friday—more philosophical one—whether it's worth to upgrade and how to think about upgrades in general. So subscribe to the channel to get that one on Friday!

Meanwhile, follow the upgrade guide or use Laravel Shift, which I'm also planning to review on this channel and test out how it performs the upgrade to Laravel 11. But historically, it's been a great tool for all the Laravel community, so totally worth the money, especially for bigger projects.

Did I miss anything important? Let me know and let's discuss in the comments below! And I'm looking forward to future videos, both about Laravel 11 new changes and also new features which will be in minor versions of the future Laravel 11.

That's it for this time, and see you guys in other videos!

---
