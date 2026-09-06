# Modern Framework Features and Ecosystem Updates

## New `php artisan dev` Experience and Laravel Multiplex in Laravel 13.25

Hello, guys. In this video, I want to show you something spectacular that was released in Laravel 13.25, kind of a minor version, but pretty major thing, and not only `php artisan dev` experience got better, but there's a new package under the hood, which may be a foundation for future developments in Laravel. So, presenting to you by Joe Tannenbaum, `php artisan dev` new experience, and I will link the original tweet in the description below. So, you can watch the video demo by Joe, but let me show you my version.

So, I have a totally fresh Laravel 13 project with `artisan dev.test` with Laravel Herd, but if I run in my terminal `php artisan dev`, the experience now is this. I have tabs on the left, and I can navigate through them. So, I hit `Tab`, and then I'm on the left side, then I hit down, I see the queue, down again, I see the logs, and `vite`. And for any of them, I can do certain things. So, for example, in the logs, I may create some entry in the log, and in the page of `welcome`, I added `Log::info('hello');`.

```php
<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Log;

class WelcomeController extends Controller
{
    public function __invoke()
    {
        Log::info('hello');

        return view('welcome');
    }
}
```

So, if I refresh that, and I go again to my logs, I see `hello` here. And not only that, I can search the logs. So, at the bottom, there's navigation keyboard shortcut list. So, `/`, `hello`, and then it gives me the pointer of where that `hello` is. Then I hit `Escape`, navigate, for example, into the queue. And what if I want to restart the queue? Well, there's `r` for restart. I hit `r` on my keyboard, and the queue is restarted. Also, there's clear at the bottom. So, for example, for logs, I assume we can hit `c` for clearing the logs. And yeah, under the hood, by the way, it uses `php artisan pail`. There's a package Pail to show the Laravel log in real time. But yeah, the experience is like totally new level of terminal UI, especially for those who don't use Laravel Herd.

And this is the actual pull request by Joe 5 days ago and then merged into the framework. And this reveals another new tool, Laravel Multiplex. Have you heard of that? And this is not a Laravel backend package. This is on npmjs. So now we have a new package, which is not actually that new because it already has a version of `0.4.1`. We just never really heard of that that much. It was kind of in the background, one of their internal projects, if I understand correctly. And the goal is to have terminal UI exactly the one that you saw as used in `php artisan dev`, but it can be used elsewhere with a lot of parameters and a lot of modes.

```php
<?php

namespace App\Providers;

use Illuminate\Foundation\DevCommands;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        DevCommands::register('stripe', 'stripe listen --forward-to localhost:8000/stripe/webhook');
    }
}
```

So I will briefly scroll through the docs, but it's pretty powerful and this is first-party Laravel. So you can read about Multiplex separately. I will link the npmjs page in the description below, but also Laravel Multiplex GitHub may have some more information like this. So yeah, I think we might see more terminal applications within Laravel community or by Laravel team as first party with Multiplex.

And with that, I want to also point out that the version 13.25 is pretty huge. So they released so many like minor features along the way. Some of them are even from Laravel 12, but look at this list. This is just casual weekly release of Laravel these days. And it's not just fixes or small things. It's like new feature, new feature, new feature, add global something. So yeah, a lot of small things. So I will link that in the description below as well. And maybe you will find something that is relevant for your Laravel 13 project and will kind of force you to upgrade.

So yeah, what do you think about the new `php artisan dev`? Will you use it or are you using Laravel Herd or are you using something else for Laravel local development? Let's discuss in the comments below. That's it for this time and see you guys in other videos.

---

---

## Finding the Best Laravel Packages and Using AI for Recommendations

Hello guys. How do you find best Laravel packages? Of course, you can ask Google or ask ChatGPT, but by the way, don't do that. I will show you later in this video why ChatGPT is the worst. But in this video, I want to present you updated page on Laravel Daily called best packages. Here's the menu item, and I have a vision or a wish for this to become central hub, something like Product Hunt for package releases because now I'm tracking the new releases. So, let me show you what I have here now. This is for free without any membership. So, if you go to [laravel-daily.com/packages](https://www.google.com/search?q=https%3A%2F%2Flaravel-daily.com%2Fpackages) and search, for example, first, there is a search, there wasn't a search before. So, you want to have something with REST API, then you click into the package. And then, for each package, I added quick description, so not the full read me. Some of the packages are just too big with information on read me, and I want you to understand at a glance what the package does. So, basically, in one or two scrolls. And if I have a video review about that package, which I often do from this YouTube channel, then I will link that also below that description. So, that's one use case. Find a package and quickly understand what it does without reading the read me. And if you prefer my videos, then you can watch usually 5 to 10 minutes review. Also, latest version on the sidebar. So, I'm crawling GitHub every day to have new versions, and you can click on that new version and go directly to GitHub to see what changed in that new release. Or you can also click view on GitHub here to just go to the package GitHub.

Now, back to the package list. I have two kind of featured tables here. First, latest added packages, and I changed the logic, the system how to be added on that list. So, the list is here below. This is similar how it looked earlier on Laravel Daily with important new column, latest version. One of the problems with packages is you cannot really see if the package is active, when was the last release or version or does it support Laravel 13 or newest version at the time. So yeah, from the date of latest version you can kind of understand whether the package is active. And side note, while doing the cleanup for this page, I cleaned up also obsolete packages which were around 30 packages, sadly were not updated to even Laravel 12. So yeah, this number used to be like 240 something, now it's 214. This is what I'm also doing kind of curation of the word best packages is not just for the shiny title or SEO benefit. No, I actually am curating. So what I used to have is minimum 100 stars for new packages, so you could then email me and I could add that package. Now I will of course monitor the community myself which I'm doing on Twitter, but I will add packages even with 72 stars for example if I see that it's useful. And you can submit your package here. This is the form with just you give the URL and description, kind of a pitch to me what the package is about and what is the benefit and I will do my judgment. It's not like 100 GitHub stars minimum anymore, but some packages are just like too niche or too small or sometimes the package is created for that author from that author only by themselves and I already see I already feel that the package will not get traction or new packages sometimes are like 20th package on the same 30th CRUD generator for Laravel. We don't need more CRUD generators, I think, in 2026. So I will not really accept all the packages, but I will give the benefit of the doubt for newcomers even without many GitHub stars. And also for featured version releases, featured means something more important. Usually the version number with `.0` at the end, so not the bug fixed, not the small incremental version, but something like version 8.0 or version 1.4. So, again, I will manually curate the featured versions, the more important versions for packages.

Now, let me show you my trick how to ask AI properly for what packages you may need in your specific project. So, if you go to ChatGPT and ask for best Laravel packages for something, and that something should be based on your specific project you're working on, right? So, for example, if you have a project description like this from client in markdown or whatever. So, this was a real demo project I was working on. So, you have the business for car shipping, and let's actually copy and paste the full description into ChatGPT best Laravel packages for this project. And that's it. Paste and enter. And notice how quickly the answer arrives in like 5 seconds. And this is the basic list of packages. But from these packages, you don't see how many stars do they have, how popular are they, updated. Best PHP is just included in Laravel, so I don't think it belongs to this list. So, ChatGPT is giving general information and general recommendation from most popular packages and the packages it is trained on.

Now, let me show you what I'm doing personally if I'm searching for packages for specific project. In my AI workflows for Laravel repository, which I talked about in previous video about my Laravel workflow with AI, this is 10-minute video a few months ago, so I will link that in the description below. But basically, this is my prompt. Look at project description, whatever documents you have, and then suggest packages useful for this project with requirements here. You could technically copy and paste that into ChatGPT, but the thing is, if you have already a Laravel project installed with description, which I usually do. I do Laravel new, and then get description MD into that project already choosing the tech stack. So, what starter kit do you use? React, Vue, or Livewire, or no starter kit? That context is important for AI agent. So, if you prompt this and add the existing Laravel project context, then the result may be totally different.

So, I prompt that into Claude Code, and by the way, I'm using Solo by my friend Aaron Francis, trying to use it for multiple projects and multiple agents at the same time. Well, maybe should a separate video on that, but I'm not affiliated or don't get paid for mentioning Solo. But, this is the prompt just inside of Solo, so I can use Claude Code here. I can use Codeex in another project and stuff like that. And then, Claude Code is doing web search, but based on the information it found inside of already your code base. And there we go. In a minute, we have the answer, and one of the sources, interestingly, is the same Laravel Daily Packages website that I showed you. And now, we have top 10 recommendations with context what the package should be used for. So, these are the references to user stories document that I have inside of this project. Also, for example, Laravel Settings then recommends Filament Laravel Settings Viewer. Similarly, Filament Laravel Log for just viewing the logs.

```php
<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Example: Registering third-party package services or settings
    }

    public function boot(): void
    {
        //
    }
}
```

Some of the recommendations are generic, and some you may skip. Usually, out of 10, there are only five like good recommendations, but with context, this is important. So, Claude Code or Codeex would explain what you use this package for. And also importantly, it filters for latest versions, 2026 or something, so you get filtered, actively maintained, relevant packages. And that repository is free, by the way. And I'll link that in the description below, so you can just copy the prompt.

Or if you don't want to ask Claude Code, you can browse Laravel Daily Packages. This is where I started this video, updated version of the package kind of list. I want it to become kind of a replacement for Packalyst. So, I'm not sure if anyone saw that website, maybe the older generation of Laravel developers used to browse here earlier. So, 2013 is the start of that and it lists all the packages. So, 42,000 packages at the moment. There's also, of course, Packagist, but it's not really browsable easily. So, you can go for specific package like FilaCheck. Oh, wow, I haven't checked that for a while, 44,000 installs. Separate side note. So, you can browse but it's not really easily filterable for Laravel. So, yeah, I would prefer something like Product Hunt where you can search for package but also see the new releases and upvotes and stuff like that. Of course, I'm not pretending to be the same traffic source as Product Hunt, but basically this is a vision that I was trying to implement in the new updated version of this Laravel daily website page. So, visit that one, the link will be in the description below and tell me what features should I add here as well and share how you search or how do you discover new packages for Laravel for your projects. Let's discuss in the comments below. That's it for this time and see you guys in other videos.

---

## Essential Setup Steps After Creating a New Laravel Project

Hello guys. When starting a new Laravel project, are there any things that you do right away after the installation? Some global configurations, some rules, some packages you prefer? In this video, I will list quite a few things that I prefer doing in my projects, and also I asked people on Twitter and on LinkedIn, and I've picked roughly 15 things altogether that you may want to do. Those are optional, but some of them highly recommended in your new Laravel project. Let me begin the list.

So here I am in my fresh Laravel project. I've chosen Vue starter kit, I will show you why in a minute, and the first thing I usually do is install Laravel Debugbar. So we do `composer require`, and there will be a bar at the bottom to show N+1 query problems and other things for debugging. So we refresh the page, and we see Debugbar at the bottom. And the most common usage is of course looking at the SQL queries to avoid duplicated ones. If you're working with API project, which means non-visual, so there's nowhere to show Laravel Debugbar, instead you can install Laravel Telescope for debugging the queries. I have a few videos on my channel, one a bit older, one a bit newer, and I will link both in the description below.

And now I've simulated that N+1 query problem. I've generated a model `Post` with relationship, and in the same dashboard homepage, just before Inertia render, just for testing, I've done this. And as a result, we have names listed here, and then we have 12 queries. So Debugbar shows you the amount of queries, but how can we prevent the queries? In the `boot` method of `AppServiceProvider`, I always add `Model` from Eloquent and then `shouldBeStrict()`, and it should be strict only on your local, not in production. So the condition is strict if not `this->app->isProduction()`, or there's even shorter than I suggested, there's `isProduction()` like this. What does that mean? If we go inside of that `shouldBeStrict()`, there's actually three functions inside here, and I mostly care about the first one, `preventLazyLoading()`. So instead of `shouldBeStrict()`, you can also do `preventLazyLoading()` directly in the `boot`. And now look what happens if I refresh that page: I refresh and I get an error. So I don't even have to look at the Debugbar to see that too many queries. Laravel would actually flag that for me in the form of error. And this is the reason why it should not be enabled in production, because this is kind of a warning for developer that there are too many errors, but the page itself should still work. So for production environments, your users should still see the page, and you should be catching that warning locally. If you leave that without any condition, then your users would see 500 server error, which is probably not what you want for your users.

```php
<?php

namespace App\Providers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());
    }
}
```

Another thing that I do immediately is `DB` facade autocomplete, prohibit destructive commands, and also with the same condition of `this->app->isProduction()`. So let's return those here as well. What does it mean, destructive commands? What if you run `php artisan migrate:fresh`? That would remigrate and reseed the database, right? But what if it happens on production? Now look what happens if I run `migrate:fresh --seed` on my local database: it all works, right? But now in my `.env`, I would change that to production, simulating the production environment. And now if I try to rerun that, there's a warning: "This command is prohibited from running in this environment", and it cancels the command. So basically, that method is preventing from anyone to run these commands like `migrate:fresh`, `refresh`, `reset`, `rollback`, and `wipe` the database.

```php
<?php

namespace App\Providers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        DB::prohibitDestructiveCommands($this->app->isProduction());
    }
}
```

And then the final thing I do with every Laravel project is prepare testing environment for automated test. Even if you don't have tests right away, but in this case we do have them with starter kit, and this was the reason why I install starter kit. Any starter kit doesn't really matter—Vue or Livewire or React—they both have tests inside. So for example, there's dashboard test for testing that guests are redirected to login or authenticated users are redirected to dashboard. And as you can see, those tests use `RefreshDatabase`, which means that if you blindly run `php artisan test` right away, your whole database would be refreshed, and if you had some testing data, then you lose it. So immediately, right away, we need to separate the database that test would run on. This may be configured by default, so in Laravel 12, from what I understand, those two lines—`phpunit.xml` lines—are activated automatically. Before Laravel 12, it was commented out, so by default tests were running on your live database. So now for run `php artisan test`, it would be executed on SQLite database in memory. But you may also want to set up a separate MySQL database if you're working with MySQL, so connection would be `mysql`, and then for example, you create a separate database with `_test` suffix. You create that database manually and run test on that one. But basically, no matter what you do, configure the testing database to avoid accidentally running the test and wiping your current database.

And now let me read what people said on Twitter and LinkedIn, what they suggested, what they're doing in the beginning of their projects. One common theme was something related to IDE, so Laravel IDE Helper, or for example John optimized LLM instructions because he's probably using Cursor as primary editor. Also there could be Xdebug configuration, maybe some VS Code configuration. Personally, I don't do that. I'm quite satisfied with default PhpStorm with Laravel IDE plugin, but basically your goal is to prepare your IDE for more convenient work with the project.

Next, many people mentioned Pint or it could be `php-cs-fixer` to apply the code styling for the project for yourself and for future developers. Pint is installed by default in Laravel, so you can go to `composer.json` and see that Pint is somewhere here, yep, so you can run it right away and configure it right away. But you may want to change the configuration, so by default the preset of Pint is called `laravel`, but maybe you want to create your own `pint.json` and apply other rules or other styling standard.

Next, quite a few people mentioned PHPStan or Larastan to perform static analysis locally or remotely with GitHub Actions. So this is another thing I do set up on almost every project, but not in the beginning, but a bit later when I push the first version of the project somewhere remotely. And I have a few videos about GitHub Actions on my channel, the stories from our own team how we use them for testing and CI/CD, so I will link those in the description below. Getting back to static analysis, it was mentioned as I said by quite a few people like PHPStan, and if you want to learn Larastan in practice, we have a course on Laravel Daily, I will also link that in the description below.

Also, if we talked about GitHub Actions when the code is running remotely, so let me mention two more things I do when I upload the project somewhere to staging server or live server. So I set up the bug tracking software. We used Honeybadger in our team historically, now it was renamed to InsightHub, but also popular solutions are Sentry and Flare by Spatie. They all will help to detect bugs, debug with all the information around that bug, and notify you when something bad happens. Those all are not free things, but totally pay off for peace of mind. And also when I plan to have real data on staging or live server, I immediately install Laravel Backup and configure that to be running daily, and also after running it at least once, I test whether that backup actually works. And then I configure the backups to be on a separate server than the original application, usually somewhere on S3, which is easy to configure.

And a few more things mentioned on Twitter and LinkedIn in a rapid fire way: so use class `CarbonImmutable`. It is probably a good thing, but personally I very rarely touch with a situation where that would be practically useful, but if you work a lot with dates and you're afraid to perform wrong operation, you can configure that globally. Also, some developers use `Model::unguard()` globally in `AppServiceProvider`, which means that you don't need to provide fillables in every model; for all the models, all the fields would be unguarded. This is kind of unsafe because if you're not careful with your Eloquent operations, some hacker may technically pass more fields and you would not guard them, but if you trust your Eloquent operations, this may be a more convenient way, so-called lazy way, to avoid writing fillables.

Also, a few people mentioned Rector scripts and Rector in general here along with PHPStan. I don't have any videos on Rector on this channel. If you're interested in that, then put in the comments below, I will schedule that topic. Also, interesting part: update stub files to match my preferences. So you can publish Laravel stubs for like `make:model`, `make:controller`, and others, and edit them according to your preferences in your projects, and then all the other Artisan commands will use your stubs instead of default Laravel. I also have a video about how that works, and I will link that in the description below.

These are probably the main things. There are more, so I will link the tweet and LinkedIn post in the description below as well, so you can read all the comments about people's preferences. What are yours? Is there something that you do that I didn't mention in this video? Did I miss something important? We can as always discuss in the comments below. That's it for this time, and see you guys in other videos.

---

## Laracon US 2026 Highlights: LSP, Pint Blade Support, and Laravel Doctor

Hello guys. Greetings from Boston, where I attended Laracon US 2026, and from my hotel, I decided to shoot this quick video about my personal highlights about what was announced from stage in open source and around open source of Laravel. So, I've picked three of my favorite to show you, and number three was not even announced on stage, but it is in this article, "Everything We Announced at Laracon US," which I will link in the description below. And also at the end of this video, I will show you a game, a PHP game that I vibe-coded while flying to Laracon US and in my downtime, which I deployed on Laravel Cloud, and I will show you that at the end of this video, so stay tuned.

Now, let's see three of my favorite things from Laracon. The first thing is Laravel LSP. Here's a tweet by Dan Johnson, and this was how it was presented on stage by Taylor. Basically, it allows the same functionality as VS Code extension in, well, other editors. So, Dan Johnson is happy as a Zed editor user, but also Paul Redmond is happy as a Neovim user, and this is powered by this new package, Laravel LSP, and you can see the list of editors here. So, Sublime, Zed, VS Code was always on the list, and then Cursor, and then Neovim, and even Open Code. So, basically, you get autocompletes and clickability of everything that is in this list. Very, very exciting. I remember the times when people were waiting passionately for VS Code extension, and VS Code is out for quite a while, and I actually am proud that Titus Gaileus is working at Laravel, but he is Lithuanian as I am. So, kind of a Lithuanian footprint in the core of Laravel. So, I'm kind of silently proud of that. Anyway, if you're using one of those editors mentioned below, you have to be more happy. Side note, with Zed extension, for example, it's not officially released yet on the marketplace, so just check the documentation, check the instructions how to get it.

The second thing I'm excited about is in Laravel Pint, now it supports Blade. So, historically, it didn't reformat Blade, and Blade is kind of a mess sometimes. So, let's see, I will try it out in this video in kind of live mode. So, in the source code of my website AI Coding Daily, I have Laravel Pint with a bit older version. So, version 1.30 is what supports Blade, and let's try to do `composer update` and run it. So, `composer update` specifically package of Laravel Pint. Now, it goes to 1.30, and now when following the documentation, running Pint, I will do test, so `vendor/bin/pint --test`, but will add Blade at the end. To be honest, I'm running that for the first time, so I'm not sure what will be the result, whether it even works, and how bad is my Blade code, but let's find out together. Okay, I need to install a few NPM dependencies. Okay, I'm fine with that, let me do it. And now, what do we have? A lot of Blade files are marked as failures, but without more details, and also the model and controller, so maybe I haven't run Pint for a while in this project, I don't even remember, actually. And I think we can run it with verbose flag with `-v`, so it will show more details, from what I remember. Oh, yeah, right. So, this is, for example, one of the changes: instead of one-line long link, it suggests something like this. Makes perfect sense. Then, here adds space at the end of SVG. Okay, what else? Text with paragraph on a separate line. Okay, that is more readable. So, basically, a lot of rules about readability of Blade files. So, yep, it works.

And the third thing that got my interest wasn't even announced on the stage of Laracon US, but it is in the article in the official blog. Did you know that there's a thing called `artisan doctor`, a new package? So `artisan doctor` is a package, well, `laravel/doctor` actually, for checking basically the health of your Laravel project. Let's install it together in the same project, and let's see what it's actually checking and whether I will have some errors in the same project. So, `composer require laravel/doctor`, it's version 0.1, so early days, probably it will be improved over the months, and let's clear and let's run that doctor with command `php artisan doctor`, obviously. So, we go `php artisan doctor`, and it will do what? So, it will check `.env`, application key, time zones, and stuff like that. So, quite a big list, and it got something to tell me. So, `composer audit`. As a part of that doctor thing, it runs `composer audit`, and we have four security issues, also notices. Okay, so this is not like errors or something, but just in case, it informs me that I have cached views here and queue jobs, something here. So, yeah, this is just advice like don't forget to run scheduler and a few more related things. But what are those security things? Let me run `composer audit` separately. So, `composer audit`, and it's Guzzle. So, Guzzle version 7 has something reported pretty recently on July 20th, so 10 days ago. So, yeah, I probably do need to upgrade Guzzle, and from what I remember, there was version 8 recently released, so major version of Guzzle. So, I will just take a look at that separately after that video. But, yeah, this is `php artisan doctor`. So, you can run it manually or probably instruct your AI agent to run it periodically or something like that.

```php
<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Laravel\Doctor\Facades\Doctor;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Example: Registering custom health checks with Laravel Doctor
        if (class_exists(Doctor::class)) {
            // Custom diagnostic registration logic
        }
    }
}
```

So, yeah, these are three things that caught my attention in the open source releases of Laracon. But, also, what I want to show you is on Laravel Cloud, now they have MySQL as part of scale to zero, which means that MySQL goes to sleep if your app is not active, if your database is not triggered. And I tried it out with my new application, new game I wrote in PHP. Or, in fact, I vibe-coded it. But, here's my tweet about it that vibe-coded in a weekend. In my case, it was on a flight, in a hotel room, while waiting. So, I was kind of burning tokens along the way, but it was 86 commits. It was far from one-shot. And on the conference, during one of the talks, I actually deployed it to Laravel Cloud with MySQL database. And as you can see, it is sleeping for 13 hours because I haven't touched that game, I haven't visited it since then.

And now, let me show you the game, and maybe you will be interested in that. That game is the URL AI software or AI business tycoon. So, in my teenage years, I was a fan of tycoons, business tycoons, like business management systems, city management systems, like theme park tycoons, and there were various types of tycoons. So, I thought, why don't I build my own tycoon, but for AI software? So, how it works, you start a company, and you make decisions. You have 24 months to get to profitability. You have 100K in cash. At first, here are some instructions, and then you select, for example, build a feature, set a marketing budget, and two actions per month. Then, you submit them, and then go to second month, do more decisions, hire engineer, for example, or invest in automated testing. So, then your cash goes down, but MRR goes up. And from time to time you have to make also decisions like customer hallucination complaint about your AI model. So, yeah, this is kind of a fun game alpha version. I vibe-coded in a sense that I didn't review code as much. I didn't have time for that at the conference, and it was actually mostly built by GPT 5.6 Luna model on high effort level, which is, in my opinion, currently the best value for money if you want to build something pretty simple, but the plan and the review was made by GPT 5.6 Sol high effort as well. So, plan with more expensive model, and then you can afford to implement with cheaper model.

So, yeah, you may play that game already. Now, AI business tycoon Laravel Cloud, again, alpha version, but with that, like, give me feedback. Just email me back. Here's a contact page with my email, or just put a comment on this video, and I'll also shoot separate videos about the codebase of that project. So, one of the ideas was to have some kind of bigger codebase. This codebase is like 50,000 lines of code, majority of them being PHP, not even Laravel. This is Laravel and Livewire on the front end, but PHP game engine is like the core of that thing, which is huge in terms of various events that could happen during the game. So, yeah, I'll shoot separate videos on that, but if we get back to Laracon announcements, I'm excited that Laravel Cloud now supports MySQL, which is now awake in my case for 3 minutes. So, at the end of the month, I will be excited to see what's on invoice. Is it still on my starter plan within $5? And again, I will probably shoot a separate video about my next Laravel Cloud invoice, which kind of becomes a monthly tradition. So, yeah, Zero to Scale now also supports not only PostgreSQL, but MySQL.

And then, also, I'm excited about Pest version 5, which was the very first talk of Laracon, and I will review Pest in a separate video. This will take too long, so I don't have enough time here in my hotel. So, after I get back, I will test it out and shoot either one longer video or even a series of videos because Pest 5 has a lot to show in the new version. So, yeah, these are my short highlights from Laracon US from what was announced. If you were at the conference or if you watched the live stream, what were your personal highlights or favorite things or maybe things that you expected but were not announced? Let's discuss all of that in the comments below. That's it for this time, and see you guys in other videos.

---

## Laravel Native Image Manipulation: First-Party Support and Comparison

Hello guys. So, in this week's Laravel new minor version, I saw this pull request merged: first-party support for image processing. And now it's also in the docs and the menu item image manipulation. And I was really intrigued by that because, well, we have tools for image manipulation in Laravel ecosystem. Of course, many people use popular Laravel Media Library by Spatie, which under the hood uses Spatie Image for image manipulation. Also, for PHP general users, there's Intervention Image. So, why? That was my first question and what is the difference between first-party support and those libraries? This is exactly what I will show you in this video because I tried it out. I asked Claude Code to build me a demo with comparison of Intervention Image, Laravel native, and Media Library. And let's dive in and I will show you the difference.

So, let's try to upload some kind of image with Intervention Image first and I will show you the code and then I will show you the code of the new Laravel native way. And speaking of native, the screenshot will be about super native of NativePHP, which I will test separately on my NativePHP Daily channel. So, the result of that is original image and WebP thumbnail. And this is the code of the controller using that Intervention Image package without first-party support, without Spatie Media Library, without any other packages. So, there's `ImageManager`, then you have a lot of choices to make basically and functions to call like WebP encoder. So, this is the typical code of Intervention Image, which is not really a bad code, but look at how many manual decisions we have to make. We have to generate random file name. We have to have the image manager and driver here and driver is GD in this case. So, we need to define what driver do you use. We need to call encoder and we need to actually know what that is. So, the flow is that we call Laravel functions to upload the file, then we call Intervention Image in the middle to process the file, and then again Laravel functions to store the thumbnail. And this was exactly the multi-step flow which Laravel image first-party is trying to solve. It's not exactly a problem, but more like a convenience thing.

So, if we try to upload an image with Laravel native, the functionality will be roughly the same. So, let's upload another image, and we have the original and the WebP thumbnail, but the code is different. So, this is the code when using the new Laravel native another controller. So, we have this chained functions with first-party support for everything that, in case of Intervention Image, is a little bit more manual. It's kind of less friction and fewer intermediate steps. So, for example, in case of Intervention Image, we need two variables here, the photo itself and the path, because the photo then is used here, and path is used down below. In case of Laravel first-party support, we don't need the original image object. It's just `$request->file('photo')`, and `$request->image()` is what is doing the most of the work.

```php
<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ImageController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'photo' => 'required|image',
        ]);

        $path = $request->file('photo')->store('photos', 'public');

        // New Laravel native image manipulation chain
        $thumbnailPath = 'photos/thumbnails/' . basename($path);
        
        $request->file('photo')
            ->image()
            ->resize(300, 300)
            ->encode('webp')
            ->store($thumbnailPath, 'public');

        return back();
    }
}
```

So, this is one of the examples of quite a few Laravel functionality that they took as first-party solution, like for example, recent Laravel AI SDK. It's first-party solution for a lot of functions that were scattered all over packages previously. Or it also remind me of Pest, for example, which was released as kind of a wrapper over PHPUnit, and a lot of people were questioning that at the time. So, why separate framework in addition to PHPUnit? But over the time, of course, Pest evolved into something much bigger, but the main idea was basically PHPUnit, but just more native for Laravel first party. Well, in case of Pest, technically it's not first party, but you get the idea. Basically, the goal is to have more convenience using already native first party Laravel functions under the hood like file manipulation, file system, and stuff like that instead of creating driver manually like in this case.

But in fact, interestingly, it does use the same driver under the hood. So, in the `composer.json`, you can see that Intervention Image is actually used under the hood for Laravel image manipulation. So, in the official documentation of image manipulation, you can see that Intervention Image is a prerequisite. So, before using Laravel image manipulation, you need to do `composer require` that. So, you can technically call it a wrapper, first party wrapper over Intervention Image, but again, more native to Laravel syntax.

Now, what about Spatie Media Library and Spatie Image? Is it the same or different? Do we still need Spatie Media Library? And the answer is in the name of the package of Media Library. Well, it's not only for images, and it's also building library just may or may not use images under the hood. So, for example, if we try to do the same thing as in other examples to upload the image, yes, you can use Media Library for that, and you would get the same result with a bit different code, but Media Library is so much more on top of that. So, for this specific scenario, Spatie code is probably the shortest, just this. And then in the Eloquent model, you can figure all the parameters for all possible media collections, conversions, and stuff like that with the syntax of Spatie Media Library. So, the code is actually similar to Laravel controller here, so chain of methods, it's just more geared towards, well, collections and gallery and library. So, the question, do we still need Spatie Media Library? Yes, because it does much more under the hood.

And this is for a simple example of one image. If we go Media Library plus plus, I called it, separate page. For example, let's upload multiple images, up to eight files it says. Let's choose all three, then something something, generate the gallery. This is what the Media Library is about, about the collection, the library, the gallery of images, which looks like this. So, this is one image with a lot of conversions and thumbnails and cropping stuff. This is another image and the third image. So, yeah, this is what Spatie Media Library is about, and that's why the first-party image manipulation is not in conflict with that. Image manipulation takes just small part of Spatie Media Library functionality. So, in case of that controller with Spatie Media Library, you can do something like this. Add multiple media from request, each with custom properties and stuff like that. And again, it's all defined in the model, extends model, so you register collections, you register conversions for the whole library, for the whole set of images. And then also Spatie Media Library takes care of the database structure, the `media` database table, which then contains all the information about the files. And in case of regular Laravel first-party controller, you need to take care of database yourself. This is just about the image file manipulation.

And at the end of this video, I want to discuss the original pull request a bit, what changed since March until the actual final release. But before I do that, there's a sponsor, quote unquote, to this video, which is myself. So, I've shot a separate deeper dive video demo with more functionality. I called it Laravel Native Plus Plus. So, how we built the asset set from one image, high resolution. So, a separate premium tutorial on Laravel Daily. It's not a course, but there's a section called premium tutorial for premium members. And there's a 6-minute extra video, also including the repository link. So, if you want to play around with that project yourself and see the difference, the repository will be available for premium members of Laravel Daily. The link will be in the description below.

So, if you get back to the original pull request, it's fascinating to see that the beginning, the first commit was in March. So, 4 months ago, Nuno committed that, and this was the first kind of version. The idea was quite a big introduction and explanation what that package even does, what that functionality does. And at the time, Intervention Image was at version 3. Now, it is version 4. And also, the idea was to use not only GD and Imagick, but also Cloudflare Images as a driver. And also, one of the ideas is to support multiple drivers in the future. So, one of the description points was custom image driver, if you want to use something like that. And a lot of people greeted that with likes and hearts and rockets. Not everyone, there were four down votes, but anyway, the conversation continues in April. And then after some silence, last week, it seems that Laravel core team was ready to release and push it forward, probably for Laracon US. I have a suspicion that they will talk about that on stage, where I will also participate. I'm a speaker this year. We'll talk about Filament. That's kind of a side note. But yeah, commits last week, more changes, more fixing, and then Taylor took care of polishing. And then this was the message from Taylor about the final version of that image manipulation, what he decided to change, and one of the changes was to remove, at least for now, Cloudflare driver support. So, for now, that image manipulation is local GD Imagick via intervention. But, technically, in the future, it is almost ready to support other drivers like Cloudflare, if you want to.

So, this is the final comment and final version of the thing that is actually released in 13.20 version of Laravel. So, yeah, what do you guys think? Another feature that became first-party citizen in Laravel framework itself, in the core. It was never really an issue or a problem with manipulating images because we had packages for many years for that, but now it's more convenient. So, will you use this one or will you stick with other third-party packages or do you use something else that I didn't mention in this video? As usual, let's discuss in the comments below. That's it for this time, and see you guys in other videos.
