# What Laravel Developers Need to Learn

## Recap of 2024: Laravel 11, Investment, and Ecosystem News

Hello guys, the year 2024 is coming to an end, and it's time for some recaps, reflections, and predictions for the future! So on the official Laravel YouTube channel, they have a playlist "What's New in Laravel," and in this video, I will try to make a list of what has been new in Laravel in 2024—the most important news, releases. And quite often, you can feel whether the news item or release was important only after a while, only after a few months or even in the full year whether that feature was adopted or not, popular or not. So I've picked seven things from 2024 which I think were important not only in Laravel, but around Laravel ecosystem. And also in tomorrow's video, so this will be a two-part series, in tomorrow's video I will talk about what's coming in 2025, what am I expecting. So let me run you through the list!

The main thing in the beginning of the year in March was `Laravel 11` release. And the main thing that was talked about after the release for months was new skeleton. So on Laravel Daily we had a tutorial at the time, main new features and slim skeleton with some changes to the structure of the files. It took some time for people to get used to it, but majority, overwhelming majority of developers accepted it as a better way when you get used to it. And by the way, I will link all those articles that I mentioned in the description below so you can read them in full. So number one in 2024 is new slim skeleton from `Laravel 11`.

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

Number two on my list of recap of 2024 is, of course, the investment. By the way, I'm putting this list not in the order of importance, in pretty random order, but this is pretty important in my opinion. This kind of shook the whole ecosystem of Laravel developers to revisit the way of thinking about Laravel as a framework. And Taylor talked about the reasons behind the investment and what is changing—basically not much. And now it's already materializing into something, so in 2025 we'll talk about Laravel Cloud and Nightwatch, and we'll talk about them as well in the second part of this video. But basically, Laravel is now backed by serious people with serious funding, while still trying to maintain the same vibe of our beloved framework. We'll see how they do down the road in like 2 to 5 years, but I think it will be okay and exciting!

Another thing that was released during Laracon is `Pest` version 3 in September. Here's the video by Nuno himself, and I've shot a few videos about the features that I thought were important, so architectural presets and mutation testing. Interestingly enough, it didn't catch as much attention as I was expecting, but I think with `Pest 3` and with `Pest` being the default testing framework in Laravel now in 2024, it grew even more with popularity.

```php
<?php

test('environment variables')
    ->expect(['ENV', 'ENVIRONMENT'])
    ->not->toBeUsed();
```

Another important thing about 2024, they released `Inertia` version 2 beta. For now, I'm not sure, maybe by the time this video airs it's already out of beta, but it's still a big thing. The combined effort by team with Jonathan and Joe and Pedro and Taylor. And interestingly, Taylor has been talking about `Inertia` as kind of like a finished product a year ago or so, but then he changed his mind after talking to Jonathan and other community members. So they decided to put extra effort in `Inertia` version 2 with the features that you can see on the screen.

The next thing I want to talk about is a few changes I've grouped them into one thing: how to install Laravel. They introduced a few changes in Laravel and in the tooling to make it even easier, especially for newcomers coming outside of Laravel ecosystem. For example, they released `php.new` with a new command to install everything you need on the fresh machine before working with Laravel. Then another new thing is a `composer run dev` command that was released in 11.28 version of Laravel, and you can see on the screen what it actually does. And with that, within the same release, Taylor made Tailwind as a core configured part within Laravel installation. I have a separate video about it, so installation of Tailwind in Laravel has been changed. Beforehand, you needed to install `Laravel Breeze` or `Jetstream` or configure that manually, now Tailwind comes with `laravel new` in `Laravel 11` with all the `tailwind.config.js` and everything preset.

```php
<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});
```

Another thing that was released in 2024 is pretty recently in November, `PHP 8.4`, which is still not widely adopted, but some people say it's the most important release in a few years with some functions like property hooks and stuff without parentheses. You can read about all the new features as usual on the blog of Brent, he's been covering PHP new versions since as long as I remember.

```php
<?php

class User
{
    public string $name {
        set => trim($value);
    }
}
```

The final kind of important new release I think in 2024, at the end of the year in November, they released `PHPStan` version 2 with new Level 10 that you can adopt. And again, I will link the original tweet by Stanislav/Ondřej here so you can read everything in full. And then as a follow-up, they released a `Larastan` version 3 that supports `PHPStan 2`, so you can use `PHPStan` underlying features in Laravel now with `Larastan 3`.

Finally, not as news in 2024, but as an important part of what's Laravel in 2024, the State of Laravel survey by Tobias over the years has become a pretty good indicator what is happening in the ecosystem and in the community of Laravel. So if we're talking about trends of 2024 versus 2023 and other years, to be honest, not much has changed. For example, PhpStorm versus VS Code, it's roughly on the same numbers. For example, databases are roughly at the same numbers, you can probably see the MySQL drop a bit in favor of SQLite. You could probably qualify SQLite rise as news in 2024 as a trend.

But the most significantly changed number in that State of Laravel survey is this for me: Vue.js drop is pretty significant in my opinion, and it is dropping every year. Still going strong, but not as strong as in previous years. And `Livewire` is, I would say, skyrocketing! So my prediction is that we will see more content on `Livewire` in 2025, more people adopting it, partially with the help of `Filament`. So I see a trend that Laravel developers try `Filament`, and then they realize there's TALL stack under the hood and they need to understand the `Livewire` layer to customize it, and then they come into `Livewire` ecosystem. Apart from that, 2024 was roughly the same according to State of Laravel survey, but again, you can read that in full, I will link that in the description below!

---

## Looking Ahead: What to Expect in Laravel 2025

Hello guys! Yesterday on this channel, we talked about the most important things that happened with Laravel ecosystem in 2024. Now, kind of a follow-up, part two of this video: what are we expecting and what are we waiting for in 2025?

So on the official Laravel YouTube channel, there's a playlist "What's New in Laravel," so in the same fashion, I will list the things what will be new in Laravel and around Laravel in 2025. And I've picked six things!

First is VS Code extension. It was announced in Laracon that they would be shipping that later this fall. They didn't deliver—it's December—but no big deal, we will wait until 2025 I guess, or maybe by the time this video airs, they would surprise the community and release it after all in 2024. But I think VS Code will be a pretty important topic for 2025 in Laravel in general, and I think I will create a special course or YouTube video series on that. Because as I see in my audience, not everyone can afford PhpStorm or other editors, and also VS Code is tightly coupled with GitHub Copilot, and also there's Cursor AI editor for VS Code. So a lot of things will be happening around VS Code in general in 2025, and extension for Laravel will be part of it.

Then, of course, in 2025 we're waiting for Laravel Cloud, and they started releasing that in 2024 for some internal invitations. I recently received an official email from waiting list with the dates, so here's my tweet. There are a few people already trying that I saw on Twitter, like Matt Stauffer for example, but there will be another batch of Early Access in December, another batch in mid-January, and then generally will be available, should be available in February. And the first impressions from Laravel Cloud from those people who actually started using that are overwhelmingly positive and exciting!

Also in 2025, we will have another second secret project—or not secret anymore, it's Nightwatch, the dashboard to monitor pretty much everything in your Laravel project. There's this Laravel News article, and there's also a demo from Laracon AU by Jess from Australia, so you can watch that. It also looks pretty impressive! For now, all we know is that Early Access is in Q1 2025, so roughly after Laravel Cloud release I think.

And Taylor briefly touched on `Laravel 12`, which should be released in March of 2025 according to the schedule of yearly release. And this is a tweet by Taylor himself replying to another tweet about `Laravel 12`, and this is the main thing you need to know: the goal is no breaking changes! So I don't think there will be any changes in skeleton or anything major, it will be just for stability, especially around other tools that already exist and coming to Laravel ecosystem, like Cloud, Nightwatch, VS Code extension, `Inertia 2`, and others.

```php
<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});
```

And by the way, you can already look at what has been merged into `Laravel 12`. There's a specific branch on `laravel/framework` on GitHub, everything is public. At the time when I was tweeting that, there were already 90 things merged into `Laravel 12`, and there will be probably even more week after week.

The next thing expecting alongside `Laravel 12`—I said no breaking changes, but this will be pretty interesting, not sure if it comes with `Laravel 12` or afterwards—Taylor and the team is starting to work on new Laravel starter kits that would replace current `Laravel Breeze`, `Jetstream`, and even earlier `Laravel UI`. Here's a tweet—and again, I will link that in the description below—which received more than 1,000 likes with general thoughts for now what is coming, and you can read all the replies with ideas and answers by Taylor himself. So this is kind of the general direction, and the first kind of teaser of that was on GitHub when someone tried to suggest some functionality for `Inertia` in `Jetstream`, and this was the reply back in September that Taylor would be focused on rebuilding the starter kits this fall. So we will see the result of that in 2025!

```blade
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                {{ __("You're logged in!") }}
            </div>
        </div>
    </div>
</x-app-layout>
```

The next thing coming to 2025, not directly to Laravel, but since Tailwind is so popular now, Tailwind version 4 may be a part of the 2025 ecosystem with Laravel, and Adam tweeted that it's already in beta phase. I'm not sure about the dates of the official release—it should be probably in early 2025, I'm not sure if they release that on Christmas—but as with everything, whenever they actually release it, the adoption will come in waves. So more and more things would get adopted to Tailwind 4 in later months of 2025.

And the last thing I want to mention on this list, in 2025 I'm waiting for `Filament` version 4 as well, which was teased back in April of 2024. They hoped to release that in 2024, but it got delayed partially because, as Dan Harrin said, they are waiting for Tailwind 4 release, which makes sense, so they wouldn't rebuild the same thing again after Tailwind 4 is released. So I guess we should expect `Filament 4` in roughly Q1 2025 at the end, or maybe even Q2 2025. You can find the features already on GitHub, already there's a milestone V4, so you can see what is closed, what is open, and will they accomplish actually anything until V4. You can read it all on GitHub and engage in discussions!

```php
<?php

namespace App\Filament\Resources;

use Filament\Resources\Resource;
use Filament\Tables\Table;

class UserResource extends Resource
{
    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                //
            ]);
    }
}
```

So yeah, these are the things I'm personally waiting for in 2025 around Laravel ecosystem. What would you add to that list?

And also, of course, I will be creating content around all those new features, tools, and releases, as well as I will create courses around them. I will update older courses—so this is one of the benefits of having text-based courses mostly. As soon as `Laravel 12` is released, I will be pretty quick with update with the team, so we'll have testing for `Laravel 12`, `Filament 4` from scratch, and others! So join our premium membership on Laravel Daily to get all of that in 2025. That's it for this time, and see you guys in other videos!

---

## What Laravel Developers Need to Learn in 2025: Tech Stack, Projects, and Challenges

Hello guys! What do Laravel developers need to learn in 2025 in order to find jobs or create their own projects?

I'm currently doing an experiment called personal roadmap on Laravel Daily for premium members, asking them what they think they should learn. For example, I'm asking their tech stack, their experience, and ask them to describe the next project they want to create, their career goals, and what they're struggling with. And in this video, I will summarize the answers because I see the pattern now after like 72 people filling in this form and also I had a private testing. So it's almost 100 people for now, and I see the patterns what people think they need to learn, and I will summarize it in this video.

So we'll talk about three things:

1. What is the typical or desired tech stack in addition to Laravel for a full-stack developer?
2. Then we'll discuss the typical projects you would need to build to showcase your knowledge.
3. And finally, what are the Laravel topics people are struggling with and you should probably get familiar with as well.

And by the way, still 28 spots available for yearly and lifetime members of Laravel Daily, and there's currently 40% off while it's Black Friday campaign until December 1st.

Now, what are the patterns of tech stack that people currently have or want to learn? And I asked ChatGPT to summarize some of the parts of the answers for me, of course anonymized. So with ChatGPT, I wanted to check whether my gut feeling from the answers is the same as kind of the numbers suggest.

And the first topic that clearly went spot on is that there are two basically tribes in Laravel community: TALL stack fans and JavaScript fans. Maybe "fans" is the wrong word, but actually what's important and interesting is that what they're using the stack for, and this is the correlation. TALL and `Filament` users—`Filament` was mentioned quite a lot—is the group that are building their own or smaller/medium projects, prototypes, dashboards. And those who mentioned Vue or React with API or without API with `Inertia`, their goal is to look for jobs, create complex front-ends, which in itself actually gives better chance to land a job.

```php
<?php

namespace App\Livewire;

use Livewire\Component;

class Dashboard extends Component
{
    public function render()
    {
        return view('livewire.dashboard');
    }
}
```

So if you're thinking what to learn, for example Vue, React, or `Livewire` for the full-stack, it depends on what you want to do. If you want to create your own project fast, then go with `Livewire` and `Filament`, especially if you're a back-end developer historically. But if you want to get job positions and work on bigger full-stack dynamic projects, then choose JavaScript. And the most interesting part is that ChatGPT identified that those two groups are nearly equal! So yeah, this is my first takeaway: the choice of stack is not about stack only, but what you use it for.

The second takeaway is about common projects people want to build, whether for themselves or to showcase their knowledge for applying for jobs. And it's still about the same old classic SaaS and also same old classic multi-tenancy. Those two keywords are still on top, still mentioned. The project ideas may be different, like marketplace, job board, CRM, Product Hunt clone, or clone of something else, but basically it comes down to the same things listed here by ChatGPT. Which means if you have practical knowledge covering those items, you're probably powerful enough to create projects with Laravel and full-stack, and also apply for jobs.

```php
<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'tenant'])->group(function () {
    Route::get('/dashboard', function () {
        return view('dashboard');
    });
});
```

So what I would advise is create your own SaaS multi-tenancy, put it on GitHub to showcase your knowledge, and move on from there. I'm actually planning to create a typical SaaS with this list of items. And if you want me to add something to that list, let me know in the comments. We can discuss what is the typical SaaS that could showcase the developer skills for Laravel and ecosystem around.

And the final takeaway, what people are struggling with and what they want to improve their knowledge in. So `queues` are always on top, and with `queues`, it's relatively easy to start with. So like automatically send the email into the queue, especially locally or on smaller project. But imagine the scenario: you're applying for a job in a company with existing project handling like thousands of queue jobs every hour or every day, and then the challenge is totally different.

I even tweeted recently that almost for any topic in web development or development in general, there are levels. Like you can learn by reading or watching a tutorial, then you can practice something locally. But this is level one, and this is not where you actually learn, in my opinion, fully. The actual learning comes from practical real project deployed on live server or staging server. Ideally, it's your own like SaaS business or something. It doesn't necessarily even have to be successful financially, but then you have a feeling of managing real users, real traffic, real data, struggling with real challenges. If you do that in a team, it's even better. This is what the employers need when they say "job practical experience" in the job descriptions.

So yeah, especially with `queues`, real-life learning comes when you're trying to handle thousands of emails in the queue or something like that.

```php
<?php

namespace App\Jobs;

use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendInvoiceJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public User $user) {}

    public function handle(): void
    {
        // Process invoice delivery
    }
}
```

Which leads us to the second struggle: deployment. And the word "deployment" is pretty big, but what I see people struggling with, what they mentioned, is about basically getting out of their cave of local server or small projects and work with deploying the project and configuring it with CI/CD and sometimes scaling. So these are the things that you cannot really learn without actually doing that yourself in practice.

So even on Laravel Daily courses, if we search for `queues`, there are two separate courses:

* First course: Queues in Laravel 12 for beginners (how they work, the syntax, the `batches`, the `chains`, and all of that)
* And then separate course: Practical Queues on Live Server (where we talk about Horizon, Redis, and other queue drivers, and handling failed jobs)

Which are the things you actually need to deal with on live projects! So yeah, with those `queues` and deployment, I do emphasize that you need to practice on some live project, and this would count as practical experience. I cannot teach you that myself in full. I can show you the path, show you the tutorials, show you the examples, and I will on this channel for upcoming future. But it's still your job to practice and to showcase your skills.

And finally, good old classic complex `Eloquent` and data management and big data. If it's a big database, advanced relationships, query optimization, that didn't go anywhere either. It's still a trend, but again, it comes to practice. So simulate the situations with complex databases with millions of records, and then practice the queries, practice caching, practice optimizations. And this is well summarized by ChatGPT in the end: look for real-world production problems!

```php
<?php

use App\Models\Order;
use Illuminate\Database\Eloquent\Collection;

$orders = Order::with(['user', 'items.product'])
    ->where('status', 'completed')
    ->whereDate('created_at', '>=', now()->subDays(30))
    ->get();
```

So don't just learn `queues`—try to mimic the situation of sending, for example, thousand invoices. Don't just learn `Eloquent` relationships—try to create a database for e-commerce, for example, with a lot of features and options.

So yeah, all in all, it's all about practice. And this is why in that personal roadmap I sent emails to people emphasizing that: what project do you want to create? So my focus is on this question. Basically, I push people to decide, or sometimes they do have already the project that they will work on, and then along the way they will learn and practice the skills that they need.

So yeah, what do you think about all that summary and takeaways and highlights? Do you agree with the trends or what would you add to that list of skills kind of must-haves in 2025 to get a full-stack developer job for Laravel and its ecosystem, or to create your own projects like business startup project or just something for your own community?

Let's discuss all of that in the comments below! That's it for this time, and see you guys in other videos!

---
