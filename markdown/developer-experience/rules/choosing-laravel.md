# Choosing Laravel

## Choosing Laravel Over JavaScript Frameworks: Four Reasons

Lately, all of the voices in the JavaScript framework world have been pretty loud, vocal, and opinionated, to say the least. I mean, don't get me wrong, I don't think that's a bad thing. You hear from amazing developers—people who are much better developers than I am—about why you should use Next.js, why you shouldn't use Next.js, Angular is actually a good thing now, and I guess you don't really hear about Nuxt too much, but it's actually an amazing framework. But I started taking web development seriously about six or so years ago, and I would say I came up, I learned, and I grew in the Golden Age of JavaScript. I mean, I saw Gatsby rise, I built things on top of Next.js, and I played with Firebase and Supabase and all of the wonderful tools that we have now. Ultimately, about 2 years ago, I pretty much said goodbye to the JavaScript ecosystem as a whole and started building everything in Laravel. Here's why you should just choose Laravel, too.

Okay, I got your attention. JavaScript frameworks are, you know, a dime a dozen, and PHP/Laravel has been around forever. Okay, yes, true. But you're also probably thinking, "Okay, you knew PHP, and if only you knew PHP when it was bad, and now it's good, and everyone's talking about it now." Yes, but no. Here's the truth: I don't really care about if PHP was bad, or if PHP is slow, or if I shouldn't be using PHP. Here's the even more honest truth: I don't really know PHP. I know Laravel. I'm someone who would say that I still know JavaScript better than I know PHP, and I know enough PHP to get me by. But I think the framework and the ecosystem around Laravel is what allows me to succeed as a developer who is building applicable side projects every single day.

Here's the caveat across this whole video: if you are someone who loves the JavaScript ecosystem 100%, you're bought in, you are okay with grabbing every single tool across the entire ecosystem across multiple different frameworks across multiple different libraries, and you're like, "I already have my starter kit that I use for 90% of side projects, and I can build one in a weekend," great! Keep using JavaScript. But for me, when I would get comfortable in the stack that I was using, then I would have to learn something else for the part of the stack that I needed to add on to. I would need to know how to work with queues, or server jobs, cron, and emails—things that there's a lot of great tools that make those easier nowadays, but you're still learning another tool to add to your proverbial toolbelt.

So here's four reasons to choose Laravel if you're someone who is not 100% satisfied with where the JavaScript ecosystem is as a whole, or just not satisfied with what your current tech stack or conglomeration of tools is capable of.

### 1. User and Team Account Speed

Okay, you have things like NextAuth or Auth.js for Svelte, Remix, and everything, or you have incredible tools like Clerk, and these are great. I love them, but it's still a bunch of extra boilerplate. It's still a lot of finagling things together to make sure you have everything you need for every single instance and circumstance that you might need it. Yes, there's some great starters, there's some great, you know, one line of code that you add and all of a sudden you have everything that you need. Perfect.

With Laravel, it's a first-party addition. It's called Laravel Breeze. It just comes with a scaffolded auth out of the box.

```php
<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthenticatedSessionController::class, 'store'])
    ->middleware('guest')
    ->name('login');
```

And if you needed teams and things like token management, everything like that comes out of the box too with tools like Jetstream or Sanctum. But this reason alone isn't the only reason why I choose Laravel.

### 2. Subscription Integrations

Stripe is everywhere, and most of you and people who are probably watching this video want to build a subscription service. So, yes, you can put a Stripe checkout link, and then you can manually just add a user to your database who is going to be, you know, subscribed to your account now. And if they ever want to cancel, they can email you, and you can do it all manually. That's perfect. I'd say go for that if it means that you are putting an MVP up as quickly as possible.

But if you're like me—someone who wants to make sure they have everything in place and is kind of like a perfectionist where you're like, "Okay, yeah, but what if I'm out of town, or someone emails me and I'm not able to get to my computer in time, and they get frustrated, and they refund," and everything like that—okay, if you wanted to build all that integration in a Next.js app, for example, you would have to create specific routes for webhooks from Stripe so that way you're receiving all the information, then you're integrating with your database to make sure that stays up to date, and then you're creating your own custom dashboard if you're not using something like Stripe Checkout. But even if you are, you have to have a way to make sure that you know if those users are, one, authenticated like in point one, but two, are they actually subscribed? Has that webhook failed in any way and they're not actually subscribed? There's a lot of things to keep in mind, there's a lot of boilerplate that you have to write, and there's a lot of things to account for.

And again, there's probably some fantastic packages, some fantastic templates that are out of the box that you're like, "Hey, this is exactly what my app needs." Great, I'm glad for you! But Laravel has something that's a first-party package out of the gate. Yes, it is paid, and no, this is not sponsored, but it's called Laravel Spark. Basically, after installing the package, I can point to specific Stripe products in my Stripe account, and it just works. I automatically get a billing portal out of the gate that I don't have to manage, I don't have to touch. I can brand it specifically to my account, it looks really similar to my app, I can build it into my app if I want to, but automatically out of the gate I get things like subscriptions, per-seat billing, invoices, and a whole lot more. All I have to do is just direct people to a specific link, literally like `<a href="/billing">` in my application, and I'm ready to go.

Then anywhere in my application—this is the cool part that I know, yes, it's possible within Next.js, that's possible within JavaScript, but this is after installing like one line of code and barely doing any setup other than pointing to my Stripe products—then I can automatically know if that user who is logged in is subscribed to my application or not, and show them what I need to show them according to their subscription status.

```php
<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/dashboard', function (Request $request) {
    if ($request->user()->subscribed('default')) {
        return view('dashboard.premium');
    }

    return view('dashboard.free');
})->middleware(['auth']);
```

Tying this into point one, this is an incredible benefit of having both authentication and something like billing within a first-party package, because it just works. It just blends together. I don't have to glue anything. I can just say `$user->subscribed()` and I automatically have those methods available to me.

### 3. Emails, Queues, and Cron Jobs

Oh, my live fighting words! As someone who grew up in the JavaScript ecosystem, I didn't even really know what any of these were up until I actually needed to figure out how to do them for a particular product that I was building. Most of modern JavaScript is serverless now. Before you start typing in your comments and everything like that, yes, I know that you can probably have a $5 DigitalOcean droplet, and 90% of you probably do, and you're hosting a Node.js server on that and you're not even using serverless. Okay, great!

But if you're running on serverless, things like queues, background jobs, even sending emails is tricky. Now, again, I'm not a smart enough developer to know how to actually work around this, and you can probably stream your queues back or set up your cron job. Yes, yes, you could probably do all of that without having to reach for a specific package, but I also know I'm not smart enough to work around all of that, and I wanted something that was automatically solved out of the box.

That's another reason why I chose Laravel: because I didn't want to have to learn how to deal with queues in JavaScript and learn how to deal with a long-running process without having to actually set up a Node.js server and then change my whole hosting strategy and everything like that. Now, again, I just wanted to point out there are some incredible tools, incredible packages, and incredible services now that make this so much easier—things like Inngest, Upstash for Redis, or Resend for email, and all of these tools are fantastic. But there's still tools that you're having to pull in, you're having to pay a separate service, you're having to do all of this without doing it within the framework that you're using.

So if that is you, and you're 100% okay with kind of stringing all these services together, you love these services, and you already have a template or a starter kit kind of already put together with all these packages ready to go, then great, keep using JavaScript! Aaron Francis has already put together an incredible video talking about all the little things that Laravel has out of the box. I would refer to his video because I'm not going to go into any more depth, but just take a look at all of the first-party packages that the Laravel ecosystem has to offer right on their website. I mean, look at that! That is... it's a lot. I don't even know what some of them are, but it's a lot. They're there if I need them, and I think it speaks a lot to a framework where if you don't have to look somewhere else for how to do something, you don't have to search another documentation source—you can just find it all on one documentation source on the framework that you're using.

I think that speaks wonders to how the framework is specifically built for people like me who just want an opinion, who want everything put together for them to say, "Hey, this is how you do it. Go and do it." So for things like email, cron, and queues, it is just out of the box with Laravel.

```php
<?php

namespace App\Jobs;

use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProcessPodcast implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public User $user
    ) {}

    public function handle(): void
    {
        // Process background task here...
    }
}
```

Which leads me to point number four.

### 4. Community and Third-Party Tooling

Specifically, I kind of wanted to make this another point, but we'll just say point four: it's admin panels. Everything I've talked about up until this point has been specifically first-party tools and integrations—things built by the Laravel team or that specifically come out of the box with Laravel when you type in `laravel new app-name` in your terminal. But what attracted me to Laravel, and why I choose it, and why I think you should choose Laravel, is the wide variety of packages from an ecosystem that is consistently growing. I mean, that's the reason why you clicked on this video. You've probably heard about Laravel more than you have in the past couple of years, and it's built on PHP, which is an old, old language. So why are you hearing about Laravel? I think it's because of the growing ecosystem, the growing community, and, more importantly, the growing number of third-party packages that you have available to do, quite frankly, whatever you want to.

So if you love gluing things together, you can still do that with Laravel, but you're still going to get 90% of it out of the box. Side note here from future Josh: if you do want to still use React, Vue, or Next.js with Laravel, you can do that! Laravel actually has starter kits to have an API Laravel backend with Next.js with all the auth, with all the queues, with all the email stuff already built in, so you get the best of both worlds. Or you can just do something like React or Vue with something like Inertia, which is basically a glue to hold your frontend and backend together without having to worry about APIs and fetching/calling.

Okay, back to the show. I mean, just think about all of the incredible things that you've seen built for Next.js, now multiply that by years of tenure that Laravel has. I mean, there's this company called Spatie, and they literally have a package for anything that you could think about with Laravel. I mean, if you want things like webhooks in Laravel, or image optimizer, or things like an activity log, or RSS XML, or a media library, or Laravel backup—I mean, there's so much! Look at this. Look at this scrollbar. There's so much that I can't even say it all in this one video.

Or there's something like Filament, which is an admin panel and honestly so much more, where you have this CRUD tooling out of the box without having to maintain a separate admin application. You just kind of point it to your specific models, your specific database, and it just gives you an admin panel out of the box. That's wild!

```php
<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages;
use App\Models\User;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    public static function form(Form $form): Form
    {
        return $form->schema([
            TextInput::make('name')->required(),
            TextInput::make('email')->email()->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name'),
            TextColumn::make('email'),
        ]);
    }
}
```

I'm not a smart developer. I'm someone who's built a few mildly successful applications and products that make a decent amount of money in a framework called Laravel after building around in JavaScript for 4 to 5 years. I like magic. I like opinions. I like being told exactly how to do what I want to do in the framework that I'm using, and I get all of that with Laravel.

So if you're someone who is, once again, annoyed to have to find another package or template to kind of do that one thing that should be relatively simple within the JavaScript framework that you're using, or you're just someone, not like me, who is a good enough developer to just want to try something new, try a new framework, try a new language, and you want to get an app up and running as quickly as possible and start making money... well, then you should just choose Laravel.

---

## Mastering Laravel: Leveraging Built‑in Features for Better Code

Look, I'm just going to say it. If you're building Laravel apps the way most tutorials teach you, you and probably 99% of devs watching this are making your lives 10 times harder than it needs to be. I'm talking about fundamental approaches that Laravel literally gives you for free, but 99% of developers just ignore them. Stay with me for the next few minutes because what I'm about to show you will completely change how you think about building web applications.

I've shipped a few Laravel apps in the past couple of years, and honestly, for the first two projects I was doing it completely wrong. I was writing hundreds of lines of code that Laravel was ready to handle for me. My controllers were bloated, my code was repetitive, and deployment was a nightmare. Then I logged in and discovered what I'm about to share with you.

Here's what I see a lot online. Developers treating Laravel like it's just PHP with extra steps. They write manual validation in controllers, they skip service containers, they ignore policies and gates, and they manually handle things like rate limiting and caching. Why? Because most tutorials focus on getting something working fast, not on building it the Laravel way. You end up with code that's technically functional, but impossible to maintain or scale, and this is exactly what we're trying to avoid.

Let's first talk about service containers and dependency injection. Instead of manually creating objects and passing dependencies everywhere, Laravel's container does this automatically. Imagine you have a payment service that needs a logger, a database connection, and an API client. Most people create all of these manually in every controller method. With Laravel's container, you just type hint it in your constructor and boom, everything is wired up automatically. Your code goes from 50 lines of setup to just working.

```php
<?php

namespace App\Http\Controllers;

use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;

class PaymentController extends Controller
{
    public function __construct(
        protected PaymentService $paymentService
    ) {}

    public function process(): JsonResponse
    {
        $this->paymentService->charge();

        return response()->json(['status' => 'success']);
    }
}
```

This follows the dependency inversion principle from SOLID design, making your code infinitely more testable and flexible.

Here's another one. Eloquent relationships used correctly. Everyone knows `hasMany` and `belongsTo`, but barely anyone uses the powerful stuff. You need all users who made a purchase in the last 30 days and spent over $100. Most developers write a nightmare of joins and `where` clauses.

> > What the hell is even that?
>
>

Laravel lets you do this with `whereHas` and eager loading in one readable line.

```php
<?php

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

$users = User::whereHas('purchases', function (Builder $query) {
    $query->where('created_at', '>=', now()->subDays(30))
          ->where('amount', '>', 100);
})->with('purchases')->get();
```

But here's the kicker, you can create custom relationship methods and use `withCount` to avoid `N+1` query problems that kill performance. Laravel Debugbar shows that apps with proper eager loading can reduce database queries from over 100 per page to under 10.

And here's the one that separates hobby projects from production-grade applications. Laravel's queue system combined with Horizon. You have a user uploading a profile picture. Most developers process it immediately while the user waits. That's terrible. With Laravel queues, you add `implements ShouldQueue` to your job class and it runs in the background. The user gets instant feedback.

```php
<?php

namespace App\Jobs;

use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProcessProfilePicture implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public User $user,
        public string $imagePath
    ) {}

    public function handle(): void
    {
        // Resize and optimize image in background...
    }
}
```

Horizon gives you a dashboard to monitor jobs, balances load, and retries failures. This is infrastructure that companies pay thousands for, and Laravel gives it to you out of the box.

Google's research shows that 53% of mobile users abandon sites that take over 3 seconds to load. So, why do 99% of developers miss this? Because we're taught to code, not to take advantage of frameworks. We solve problems from scratch, but with Laravel, the problems are already solved.

The shift you need is this. Stop asking, "How do I build this?" and start asking, "What's the best way to do this?"

Here's what I want you to do right now. Open your latest Laravel project and find one place where you're doing something manually. Just one. Refactor that one thing using Laravel's built-in features. That's it.

And if you want to better understand Laravel, you must first hone your PHP skills, and the best way to do that is to create cool, unique projects using CodeCrafters, the sponsor of today's video. They are the most rated GitHub repo, and that's for a good reason. Their platform gives you access to unique projects that will help you stand out from the competition without the clown shoes and nose. Want to build an HTTP or DNS server from scratch? Check. Hell, you can even craft your own version of Git. All while others are still struggling to center that annoying div in their to-do app.

You can start some projects free of charge, and if you use my link in the description, you can get yourself a whopping 40% off. So, hurry up.

This was Code Head with yet another tech rant. If you enjoyed it, please leave a like and subscribe. Lights out.

---

## Addressing Common Questions and Misconceptions About Laravel

Hey guys, how you doing? So, question about Laravel. I had a few questions that were put to me by somebody about Laravel. I thought you might find this interesting. It covers Laravel, but broader subjects as usual. Again, I'm here to teach you how to be professional developers. I'm not just here to teach you how to code. So let me just jump into the piece.

> "I have another question that has been lingering in my mind: why are there no impressive websites that have been built with Laravel?"

I don't buy that premise because I know impressive websites have been built with Laravel. One of my former mentees—his company is built on top of Laravel, and it's a 1.5 billion dollar valuation business. Very successful. StudioWeb—not at that level, but StudioWeb—we've been using Laravel for many years now, and it works fantastic. And we deal with many, many school districts around the US and the world, in fact.

So, I've never looked at the exhaustive list of what companies are using Laravel, but I can tell you, from using Laravel and having deployed it in high-scale situations, it works very good. But that being said, I'm not saying drop everything and you should do Laravel. As you know, if you know me, all the major frameworks are pretty good these days, so don't get too caught up in that. So let's jump to the piece.

> "All the lists I have seen for awesome or top websites built with Laravel are sites no one has ever heard of, and some results include Laravel-specific websites. What is it about Laravel in 2021 that is not attractive to startups that have since grown and become successful companies?"

It has to do with the strange feeling that the young nerdling developer community has vis-a-vis PHP in general. It's interesting: PHP is the most widely used server-side underlying programming language out there. Just check—mostly because of WordPress, Drupal, and content management systems. It's so widely used.

That said, a lot of people don't like it because there's this myth about PHP. And the myth is that people still think PHP is what PHP was 15 years ago, right? They judge PHP based on the PHP ecosystem and the PHP language how it was—you know, PHP 3.0. We're at PHP 8 now, and PHP 8 is a fully capable, fully enterprise-ready, object-oriented language.

```php
<?php

namespace App\Services;

class PaymentProcessor
{
    public function __construct(
        private readonly string $apiKey,
        private readonly int $timeout = 30
    ) {}

    public function process(float $amount): bool
    {
        return match (true) {
            $amount > 0 => true,
            default => false,
        };
    }
}
```

It's very performant, very memory-efficient, very safe. The PHP of old, which was a big kludge and a mess—it just doesn't exist. It'd be like looking at Python and thinking Python was still at Python 1.0 when we're at 3.11 now, I think.

Anyway, that's why there's just this weird bad feeling about PHP, even though it's so widely used. I like to say that PHP is the porn of the programming world—nobody admits it, but a lot of people seem to use it anyhow.

> "Is it that older versions of PHP had more security vulnerabilities that have since been addressed, and the bad reputation has just stuck on PHP?"

Bingo! You got it right there. That's exactly what it is.

> "Or is it because of PHP's messy syntax?"

Well, I concede that in terms of beautiful syntax, I would argue PHP is not beautiful-looking syntax. But you can execute beautiful apps with PHP. But yeah, the syntax in PHP is not the most pretty-looking. That said, PHP is more consistent than JavaScript. Python—I don't like the carriage returns and using whitespace to delineate code blocks. I prefer curly braces, but this is a personal thing. But yeah, the syntax is not necessarily the most pretty to look at.

> "Or is there some specific reason?"

There's no specific reason. Laravel is a very well-crafted MVC framework. I built my own in Java a long time ago. My MVC framework wasn't nearly as sophisticated as what you see today, but I can tell you, having built them and used them and used a few, I can tell you Laravel is extremely pragmatic and extremely capable.

> "However, I notice that this webpage gave the top 10 Laravel web development companies and their big-name clients. Do you think I'm correct in my assumption that big companies like Pfizer, Microsoft, and World Trade Center, who are the clients of these Laravel web dev companies, are only employing their services for non-essential projects for their core business?"

I don't know, you would have to talk to them. So what he's suggesting: maybe on the occasion we have big clients who are using Laravel, maybe they're just using Laravel for non-essential products. It could be, I don't know, I haven't looked into it.

You have to understand something: when you have very old, established companies like Pfizer, like the World Trade Center, etc., they're going to have a lot of legacy codebases—legacy meaning very old. A lot of them could be in COBOL if it's old-old, or it could be old .NET or Java-based applications, and they're not going to drop those to build something from scratch.

The fact that they're building new stuff out in Laravel tells me they have a lot of confidence in Laravel. Whenever a company has to implement a new set of technologies to render business, this is a liability because that means you've got to get a new set of developers, and good developers are hard to find. So if you have a whole bunch of your software developed, for the sake of argument, in Java, and then you want to create new software or add new capabilities—maybe you want to use a microservices design pattern or something—and you decide to leverage a totally different stack like PHP/Laravel, that shows that you see PHP/Laravel is very compelling.

The instinct of any manager is to stick to the same stack because you don't have to hire Java people and then have to hire PHP people or people experienced with Laravel. Yeah, you could pivot, you can get your Java guys and they could be up and running fairly quickly with PHP/Laravel, but as nerds are, there's going to be a lot of resistance there. The Java guys are going, "I don't want to touch PHP," and the PHP guys, "I don't want to touch Java." So that to me, when they're implementing new technologies even for smaller subsystems, that is a vote of confidence as far as I'm concerned.

> "I know I've asked you before about Laravel for freelancers. You gave some positive response, but I think a freelancer would be better served learning a little more lightweight PHP framework that is more suitable for smaller projects."

That's a reasonable statement. You've got to use the right framework for the right job, and I don't know what are the lighter PHP frameworks today. Honestly, sometimes it just makes sense to use vanilla PHP or vanilla JavaScript. If you're doing a one or two-page website, it would be way overkill to use Laravel. If you're doing a one to two or three-page website, it would be way overkill—meaning it would be way too much—to use Python/Django or Spring Boot, especially Spring Boot.

You use frameworks when you have a certain level of complexity and there are certain things that you have to do in your development in your project that would be tricky to do or be time-consuming to do.

```php
<?php

use Illuminate\Support\Facades\Route;

Route::get('/user/{id}', function (string $id) {
    return 'User ' . $id;
});
```

This is where experience comes in, where you go in there as a top-notch nerd and you look at the job requirements, and then you pick out what tech, what libraries, what frameworks you will use given the needs of that project. And sometimes just using vanilla code is the better solution.

> "On the other end of the spectrum, considering a more heavy framework like Symfony, I do see some notable websites built with Symfony. I'm curious to hear your thoughts on this."

Yeah, well, I haven't looked at the distribution of projects being built with Laravel versus Symfony. I know that Laravel, last time I checked, is by far the more popular framework. There's no question about that, it's by a long shot.

Why a company may use Laravel or Symfony—so many factors can play into it. It could be that simply some development company that has a good reputation decided to leverage Symfony for whatever reasons, and because of their contacts and their business dealings, they happen to be building systems for larger corporations, serving their client base with Symfony. And that doesn't necessarily mean that they chose Symfony over Laravel. It could be that they just chose Symfony due to circumstances. I hope that makes sense.

That said, I'm not attacking Symfony. I hear it's a very good framework, but it seems, as far as I remember—I haven't looked at it in many years—it was heavy. It's heavier than Laravel.

Again, I've seen Laravel apps run a huge amount of traffic, like StudioWeb. Especially during the beginning of the school season, I could have a lot of students hitting it at the same time, and Laravel is able to handle it with no problem, especially with PHP 8. When PHP went from 5.6 to 7, its efficiency went up 50%. It was a huge performance increase, and then from 7 to 8, there was a little bit more of a bump. The PHP community is working hard always to increase the efficiency of the language, which of course impacts Laravel.

So there you go. Things can change, though. I don't stay on top of day-to-day changes and details in a particular framework or another. Again, one of the reasons I don't teach frameworks—I don't teach new libraries—is because, well, first of all, they're always changing. So I put out a course on Laravel, and three days later it will be outdated because they'll update something. And second of all, you don't need me to. I teach what you don't get out there. I teach experience-based development, professional development, rather than trying to teach you to do little tutorials on this framework or that framework, because those are a dime a dozen.

Once you understand how to code and you know your fundamentals well, for you to learn one framework or the next, or to learn some update to a language, it's just like this: it's like learning the changes to iOS when it comes out. iOS 16 is coming out—do you need a full course if you're already familiar with the iPhone when the new version of iOS comes out? No, you don't! You just go, "This is what changed," and that's how it is in development.

Anyway, there you go. Let me wrap this up. Yeah, Laravel I think is a cool framework. I think all the frameworks definitely have something to offer, very project-specific like anything else. I use Laravel partly because we've just been using it for years now, but if ever a project came up and another framework or another language was better in a significant way versus PHP/Laravel, then I would be very much open to jumping over to that language or that framework—with the exception of Ruby, of course!

---

## PHP Evolution: From 2012 to Modern Times (Original Script)

Every time I make a video on PHP, which is basically all the videos I make, I get the exact same comment: "PHP is dead," "PHP sucks," all the time, every time. And most of the people that think PHP is dead haven't looked at PHP since like 2012, which is before 5.4 came out.

And listen, things were a lot different in 2012. I had just graduated college with a degree in accounting for some reason, this guy was still the president over here, this movie was in theaters—and honestly, pretty good movie—our music went through this real weird "hey ho" phase where we were always shouting "hey ho" in the songs, so I think it's safe to say that a lot has changed since 2012. I'm no longer an accountant, and PHP no longer sucks.

I'm going to run you through a bunch of the language changes that have happened since around 2012 when PHP 5.4 came out, and stick around to the very end because we're going to talk about types. We got to talk about type safety. Every time I talk about PHP, people just say, "Yeah, I just need types. We got to have types. What about types? Do you guys have types? I can't leave my types." We've got types, so I'm going to show you all the different types you can do at the end.

Let's take a look at these changes going all the way back to 2012.

For this one, PHP 5.4 included traits. So instead of writing the same method body over and over and over, or instead of abusing inheritance, we now have composition. So you can have traits and include those in every class, favoring composition over inheritance.

```php
<?php

trait Loggable
{
    public function log(string $message): void
    {
        echo $message;
    }
}

class UserService
{
    use Loggable;
}
```

Short array syntax—imagine writing out the word `array` like a caveman when you can just use square brackets. Short array syntax allows you to use square brackets, thank you very much.

We now have array destructuring. It used to be that you would have to assign an array to a temporary variable and then reference those elements by index if you wanted to assign them to other variables. Now you can just use array destructuring and directly assign the variables from the array.

```php
<?php

$array = [1, 2];
[$a, $b] = $array;
```

We have first-class variadic functions, so you can pass as many arguments to a function as you want using this `...` syntax. Speaking of `...` syntax, you can use that same syntax to spread or splat an array into an argument list for a function call. You can use that same syntax to spread or splat an array into another array, so if you want to take all the items from one array and put it into a second array, you can do that with the spread operator.

We now have generators. If you want to do something memory-intensive, but in a memory-efficient way, you can use a generator. So if you need to read a huge file, you don't have to load that whole file into memory; you can use a generator to yield it line by line by line.

If you ever need a new class but can't be bothered to make a new file—who has the time?—you can create an anonymous class. An anonymous class can implement an interface just like every other class, and so this is a great use case for when you need one stupid little implementation, but you don't want to make a full class for it.

This is a big one. I need you to pay very, very close attention. We now have trailing commas in function calls. So look very closely at `email`. Look at the very end of the word `email` and watch what's about to happen... amazing! We now have trailing commas in method calls. PHP rules.

This one's for all my JavaScript friends. I know you love your arrow functions. Well, look out, friends! We've got arrow functions, too. Ours, honestly, are... well, they're a little bit worse. I don't like the `fn` at the beginning to denote that it's a function, but hey, we work with what we've got. We have short closures or arrow functions.

```php
<?php

$y = 1;
$fn = fn ($x) => $x + $y;
```

PHP 7 brought us the null coalescing operator, so we can say the `$username` is equal to the `$username` unless the `$username` is `null`, in which case we'll go with `'guest'`. So we have this nice, neat null coalescing operator (`??`), but we also have the null coalescing assignment operator (`??=`), which can shorthand all of that and say if the `$username` is set, leave it alone; otherwise, set it to `'guest'`.

Speaking of `null`s, we used to have to do something like this: we would pull the `birthday` off of the `user`, and then before we were allowed to call a method on `birthday`, we would check to see if `birthday` existed because you don't want to call a method on `null`. But now we have the nullsafe operator (`?->`), and we can just say if `birthday` is not `null`, call the `format` function on it. If it is `null`, just stop the chain right there.

```php
<?php

$date = $user->birthday?->format('Y-m-d');
```

We have named arguments now. Used to be that if you wanted to skip over an optional argument, you had to leave a `null` in the position of that argument, but now we can just name our arguments and pass them in any order that we want.

PHP has attributes now, which in other languages are probably called annotations. But you can add an annotation to a class, or a method, or an argument, or a property. You can add an annotation to almost anything and control a little bit of behavior that way. Keep this in mind, we're going to look at this again in a second.

This one is just a huge, massive improvement. It used to be when you were catching an exception, you had to have a variable for that exception even if you weren't going to use it, even if you were just simply going to return `false`. You had to have that little `$e` in there. Now look at this, watch this, watch that `$e`... amazing! No longer needed. If that's not reason enough to switch to PHP, I don't know what to tell you.

Okay, remember those attributes that I told you about literally 2 seconds ago? There's an attribute that will mark an argument as sensitive (`#[\SensitiveParameter]`) and redact it from all stack traces, so you don't accidentally end up logging something you shouldn't at a language level. Very cool.

Look at this `switch` statement. It's hideous, it's huge, we hate it. What we're doing is we're switching on a status code, and then in the body of every status, we're setting a `$message` variable. There's got to be a better way. There is a better way! We can use the `match` expression now and assign the `$message` variable to the result of the `match` expression. And look at `200`, `300`—we can have multiple matches return the same thing. This is a much more compact, much more readable way to write a `switch` statement that assigns a variable.

```php
<?php

$message = match ($statusCode) {
    200, 300 => 'Success',
    404 => 'Not Found',
    default => 'Unknown Status',
};
```

We've got weak maps now. Did you know that PHP has weak maps? You can set an object as a key in a weak map where you can't—you can't do that in an array—and also weak maps are way better for memory because they'll get garbage collected when there's no references to that object anymore.

PHP now has enums, so you can have an `enum` class where you delineate the cases inside the body of that class. And those enums can also have a value. So if you want to use the words `Draft`, `Published`, and `Archived` in your codebase, but you want to use the values `1`, `2`, and `3` in your database, you can do that with a backed enum. That's not all that enums can do. You can add methods to your `enum` classes. In this case, we'll add a method that gives a user-friendly display to each of the enums, and we're using the `match` statement again, and we're just matching against `$this` in all of our cases... are our `enum` cases. One of the great things about having first-class enums is you can now use them as type hints. So if a method is expecting an enum, you can hint that `enum` class, and that way PHP will validate that the incoming argument is that enum.

```php
<?php

enum Status: int
{
    case Draft = 1;
    case Published = 2;
    case Archived = 3;

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft Document',
            self::Published => 'Published Post',
            self::Archived => 'Archived File',
        };
    }
}
```

All right, here we go. We're going to run through a bunch of the ways you can add types to PHP.

First, you can have typed arguments. In this case, we're saying `$a` and `$b` must both be integers. This is a scalar typehint. You could also typehint classes or enums like we showed earlier. You can have return types. In this case, we're saying it must also return an `int`. That makes enough sense; if you're adding two integers together, it should return an integer. But not all numbers are integers, some numbers are floats, so you can also have union types. You can say `int|float`, and it can return an `int` or a `float`. If you wanted to add more than two numbers together and you have a variadic function, you can also use types for that, no problem.

Let's move on to a class. Here we're saying that the argument `$input` must be of type `Foo|Bar`. This is the union type that we just talked about. But you can also have an intersection type where you say that the argument `$input` must be of type `Foo&Bar`, which is really helpful when you're trying to ensure that an argument adheres to more than one interface, but you don't care what the type of object is as long as it adheres to `Foo` and `Bar`. You can do whatever you need to do. You want to get even crazier? If you want to ensure that `$input` is `Foo&Bar` or it's nullable, you can have a Disjunctive Normal Form (DNF) type—and I had to learn those words for this specific video! You can have `(Foo&Bar)|null` or allow it to be `null`.

Let's look at another example. We've been typing arguments, but you can also have typed properties. So if you look at this class, you'll see that the `public string $title` property is of type `string`, and the `public DateTime $date` property is of type `DateTime`. Now this is a little repetitive, isn't it? We've got the two properties at the top, we've got the two arguments in the constructor, and then in the constructor, we have to set the class-level properties. This is a little verbose. This is how we used to have to do it until the PHP gods introduced constructor property promotion, and now you can put the visibility in your constructor signature! You can say `public string $title`, and it will end up as a public property on your class. This is called constructor promotion. I don't love that you end up with an empty constructor body, but I do love that it reduces all of that boilerplate.

```php
<?php

class Post
{
    public function __construct(
        public readonly string $title,
        public readonly DateTime $date
    ) {}
}
```

If you want to mark a property as `readonly`, meaning that it can only be initialized once and then never changed, there's a keyword for that. You can say that a property is `readonly`, and you can do that in the constructor as well. If your entire class is read-only, you can mark the class as `readonly` instead of marking each individual property as `readonly`.

A lot of stuff has changed! If you haven't been paying attention, you might think PHP is dead, but alas, it is not dead.

Let's talk about speed. Every time I make a video, people are like, "Yeah, but PHP is so slow." But between like 5.6 and 7, PHP experienced a 400% performance increase, and then I think another 20% between 7 and 8. So PHP is not as slow as you remember.

So if you need something like 50,000 requests per second, you should probably still... you should probably still not use PHP for that. But look at me, listen to me: when have you personally needed 50,000 requests a second? How many users do you have? So PHP is fast enough. It is fast enough for most of your use cases, and if you need a specialized use case, use a specialized language. But the PHP of yore is not the same as the PHP of today. It is much, much faster, it is much, much better, and it is not dead. See ya!

---

## Reacting to PHP's Evolution: A Live Commentary

Let's do this! Every time I make a video on PHP, which is basically all the videos I make, I get the exact same comment: "PHP is dead," "PHP sucks," all the time, every time. And most of the people that think PHP is dead haven't looked at PHP since like 2012.

Which is okay, so maybe he is saying exactly my experience, which is I haven't looked at PHP since 2012 or 2013. I think the last time—I kid you not—I was such a PHP dork that in 2013... there's Git, there's Go, I mean Node was technically taking off. I started a new project—this was back when I was trying to do startups, I was always trying to do little tool startups and all that—and I started a new project using TortoiseSVN and PHP.

Okay, 2013. I did that in 2013. I want you to know that right now, because if you don't know that, you just don't understand how painful my life was. I didn't know about all these cool things, you know? This was back in that day when I wasn't in my exploratory phase. But nonetheless, TortoiseSVN in the day of Git, before PHP 5.4 came out.

And listen, things were a lot different in 2012. I had just graduated college with a degree in accounting for some reason. This guy was still the president over here. This movie... and honestly, pretty good movie.

Okay, first off, can we just agree that *Looper* was actually a pretty good show? Okay, whatever that guy's name is—Joseph Gordon-Levitt, something like that. I like him, okay? I loved him on *Third Rock from the Sun*, okay? I loved him there. Tommy, I believe was his name, and I love it now. Okay, yeah, I like it. Bruce Willis, okay actor, but Joseph Gordon-Levitt—whatever his name is—loved him.

Our music went through this real weird "hey ho" phase where we were always shouting "hey ho" in the songs. Hey! I think it's safe to say that a lot has changed. I'm no longer an accountant, and PHP no longer sucks.

I'm going to run you through a bunch of the language changes that have happened since around 2012 when PHP 5.4 came out, and stick around to the very end because we're going to talk about types. We got to talk about type safety. Every time I talk about PHP, people just say, "Yeah, I just need types. We got to have types. What about types? Do you guys have types?"

Like yes, this is me! I'm this person. I'm literally that person. "Are you winning, son? Are you winning, son?" No, I am not winning, son. I must have types! It's the same reason why I didn't choose Elixir as my first functional language, but instead OCaml—because OCaml is a very strict, beautiful static typing language. And so I've always had this problem.

I do want to follow up on one more thing he said—that I was such a PHP fanboy. And that was during the height of my maximum hours I worked per week. I was doing like 80 hours a week of PHP 5.4 or whatever it was. I was into PHP! So I'm actually excited to see the new things that have happened to PHP since then. And can I feel that it's a good language? I don't know, I don't know. I'm willing to have my mind remain open for this.

"I can't leave my types!" We've got types, so I'm going to show you all the different types you can do at the end.

PHP beat JavaScript to types! You should feel bad about yourself. If the language in which the original author said it should have never been a language was able to beat you to types, you should feel bad about yourself, okay? You came out like this—just feel bad.

Let's take a look at these changes going all the way back to 2012.

For this one, PHP 5.4 included traits. So instead of writing the same method body over and over and over, or instead of abusing inheritance, we now have composition. So you can have traits and include those in every class.

What? Oh sh-! I think I like PHP. Oh my goodness, what? Favoring composition over inheritance? PHP is actually better than JavaScript! I can't even believe it. It's real, it's real! Look, I even put my name in there. What a nice guy.

```php
<?php

trait Loggable
{
    public function log(string $message): void
    {
        echo $message;
    }
}

class UserService
{
    use Loggable;
}
```

Short array syntax—imagine writing out the word `array` like a caveman when you can just use square brackets. Short array syntax allows you to use square brackets, thank you very much. Let's go, thank you!

We now have array destructuring. It used to be that you had to assign an array to a temporary variable and then reference those elements by index if you wanted to assign them to other variables. Now you can just use array destructuring.

Is PHP actually going to be a good language? This trait thing just blew me away, and now they're just doing basic conveniences for every developer. This is good, this is good. Like, PHP, welcome to modern programming! I like what I'm seeing. Directly assign the variables from the array.

```php
<?php

$array = [1, 2];
[$a, $b] = $array;
```

We have first-class variadic functions, so you can pass as many arguments to a function as you want using this...

I don't know how I feel about variadic arguments. I keep going back and forth on them, like if they're a good idea or a bad idea. I never know, do you know what I mean? Like, do I like them or do I not like them? Because ultimately, whenever I get to variadic arguments, I almost always want to use a function with an array or a list as opposed to actually spelling out the arguments one by one. I almost never actually want variadic arguments, like almost never, almost never.

Because anytime you're doing something programmatically, you almost already have the `$nums` array, and now you have to `...`. Yeah, `printf()` is a good example where it's really, really good, but `printf()` is unusual. You don't really use formatting functions like that. For variadic stuff, I can completely concede that ground in things like formatting or string generation—anything like that, totally on board with that `...` syntax.

Speaking of `...` syntax, you can use that same syntax to spread or splat an array into an argument list for a function. You can use that same syntax to spread or splat an array into another array. So if you want to take all the items from one array and put it into a second array, you can do that.

Again, this is very, very good. Also very, very interesting, because this is a great way to create a lot of memory on accident with this spread operator.

We now have generators. If you want to do something memory-intensive, but in a memory-efficient way, you can use a generator. So if you need to read a huge file, you don't have to load that whole file into memory; you can use a generator to yield it line by line by line.

If you ever need a new class but can't be bothered to make a new file—who has the time?—you can create an anonymous class.

Let me tell you, I love that! I love this idea that classes are just as much first-class citizens as functions. This is great, this is great, because there are times where you just don't want to do that and you really just need this right here. This is great, this is actually great! Wow, PHP has anonymous classes! It can implement an interface.

Okay, you know, we're pausing this for a quick second. I'm hopping over to Twitter: "Maybe PHP isn't all that bad anymore." We're shook, okay? We're shook right now, we're shook. Oh no!

Just like every other class, so this is a great use case for when you need one stupid little implementation, but you don't want to make a full class for it. Yeah, this is a big one. I need you to pay very, very close attention. We now have trailing commas in function calls. So look very closely at `email`. Look at the very end of the word `email` and watch what's about to happen.

Oh my goodness! Oh boy, I actually just added a brand new emote just last night. There you go, thank you! Can we get some Ws in there? We need some Ws! This is just what I want, this is what I want. Can we get some Ws? I need it, I feel it! This is wet-ass programming going on right now! Oh my goodness, oh my goodness! What? Love it, I love it, I love it!

Amazing! We now have trailing commas in method calls. PHP rules!

Okay, well, trailing commas ain't making PHP rule, but okay, I'm on your team though, it's pretty nice.

This one's for all my JavaScript friends. I know you love your arrow functions. Well, look out, friends! We've got arrow functions, too. Ours, honestly, are... well, they're a little bit worse. I don't like the `fn` at the beginning to denote that it's a function, but hey, we work with what we've got.

I actually like the `fn` at the beginning. Real talk, I like that. I've never really loved the arrow syntax. I like the idea of it being very consistent. I like this, this is perfectly fine with me. This is beautiful. We have short closures or arrow functions.

```php
<?php

$y = 1;
$fn = fn ($x) => $x + $y;
```

PHP 7 brought us the null coalescing operator, so we can say the `$username` is equal to the `$username` unless the `$username` is `null`, in which case we'll go with `'guest'`. So we have this nice, neat null coalescing operator (`??`), but we also have the null coalescing assignment operator (`??=`), which can shorthand all of that and say if the `$username` is set, leave it alone; otherwise, set it to `'guest'`.

I understand what a PHP-gasm is. I think I just had multiple PHP-gasms in a matter of minutes, okay? I don't know what's going on here, but we're gasming, okay? Whatever it is, it's happening right now, it's happening.

Speaking of `null`s, we used to have to do something like this: we would pull the `birthday` off of the `user`, and then before we were allowed to call a method on `birthday`, we would check to see if `birthday` existed. Yep, you don't want to call a method on `null`. But now we have the nullsafe operator (`?->`), and we can just say if `birthday` is not `null`, call the `format` function on it. If it is `null`, just stop the chain right there.

```php
<?php

$date = $user->birthday?->format('Y-m-d');
```

We have named arguments now. Used to be that if you wanted to skip over an optional argument, you had to leave a `null` in the position of that argument, but now we can just name our arguments and pass them in any order that we want.

PHP has attributes now, which in other languages are probably called annotations. But you can add an annotation...

I actually like this, okay? I like that, I don't care what you have to say, okay? You come in here with your, "Oh, PHP is becoming C#." Okay, first off, PHP doesn't have a history of IEEE actions, slash they didn't give us the world, they didn't give us VS Code. I mean, they did give us WordPress, which one could argue is worse than VS Code, but nonetheless! Look, this looks great, okay? I love this kind of stuff. This kind of stuff to me is fantastic. I've never had a huge problem with this, because, you know, at the end of the day, you have this whole problem with like Go, where you have to specify everything and it can kind of look a little... you know? I'm over here, maybe my Go is not that great yet, but you know, this kind of stuff where you're just doing this... I don't know how I feel about that either, you know what I mean?

...to a class, or a method, or an argument, or a property. You can add an annotation to almost anything and control a little bit of behavior that way. Keep this in mind, we're going to look at this again in a second.

This one is just a huge, massive improvement. It used to be when you were catching an exception, you had to have a variable for that exception even if you weren't going to use it, even if you were just simply going to return `false`. You had to have that little `$e` in there. Now look at this, watch this, watch that `$e`... amazing! No longer needed. If that's not reason enough to switch to PHP, I don't know what to tell you.

Remember those attributes that I told you about literally 2 seconds ago? There's an attribute that will mark an argument as sensitive (`#[\SensitiveParameter]`) and redact it from all stack traces, so you don't accidentally end up logging something you shouldn't at a language level. Very cool.

Okay, that is genuinely awesome. This is genuinely awesome! This is actually... okay, so this is one of those things that I would say is super cool. That is super cool. Can we all agree that that is out of this world? This is great. Weird, and probably very slow, maybe? Maybe it's only slow on the exception case. One could imagine that it's slow purely on the exception case, right? And it has no real-world implications on performance in any sense. Cool.

Look at this `switch` statement. It's hideous, it's huge, we hate it. What we're doing is we're switching on a status code, and then in the body of every status, we're setting a `$message` variable. There's got to be a better way. There is a better way! We can use the `match` expression now and assign the `$message` variable to the result of the `match` expression. And look at `200`, `300`—we can have multiple matches return the same thing. This is a much more compact, much more readable way to write a `switch` statement that assigns a variable.

```php
<?php

$message = match ($statusCode) {
    200, 300 => 'Success',
    404 => 'Not Found',
    default => 'Unknown Status',
};
```

We've got weak maps now. Did you know that PHP has weak maps? You can set an object as a key in a weak map where you can't—you can't do that in an array—and also weak maps are way better for memory because they'll get garbage collected when there's no references to that object anymore.

PHP now has enums, so you can have an `enum` class where you delineate the cases inside the body of that class. And those enums can also have a value. So if you want to use the words `Draft`, `Published`, and `Archived` in...

I mean, this ain't that impressive, okay? You know, like, I've been having nothing but... I've had however many section-gasms that are available, and then you just hit me with a basic enum? This ain't it, okay? This ain't impressing me right now.

...your codebase, but you want to use the values `1`, `2`, and `3` in your database, you can do that with a backed enum. That's not all that enums can do. You can add methods to your `enum` classes. In this case, we'll add a method that gives a user-friendly display to each of the enums, and we're using the `match` statement again, and we're just matching against `$this` in all of our cases... are our `enum` cases.

I mean, it's still better than TypeScript enums. Can we all agree that somehow TypeScript enums are actually worse? You know, like, at the end of the day, as much as you want to talk about that enum that we just saw, somehow it's still worse, okay?

Beast, stop with your C#. It's not C#, it's PHP! I love today. Birthday boy Bisco, by the way, YouTube, you better wish Bisco a happy birthday in the comments, okay? I expect to see it! I expect at least a hundred happy birthdays when this video goes out.

One of the great things about having first-class enums is you can now use them as type hints. So if a method is expecting an enum, you can hint that `enum` class, and that way PHP will validate that the incoming argument is that enum.

```php
<?php

enum Status: int
{
    case Draft = 1;
    case Published = 2;
    case Archived = 3;

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft Document',
            self::Published => 'Published Post',
            self::Archived => 'Archived File',
        };
    }
}
```

All right, here we go. We're going to run through a bunch...

What does that mean, "validate"? I'm curious what that means. If you just pass in any old `int`, will it say, "Hey, I can't validate it," or will it throw an exception if it doesn't match? Does it have runtime implications? A little bit more curious about that last one, okay.

So this is the big one. This is the big one: types, types, and more types. ...ways you can add types to PHP.

First, you can have typed arguments. In this case, we're saying `$a` and `$b` must both be integers. This is a scalar typehint. You could also typehint classes or enums like we showed earlier. You can have return types. In this case, we're saying it must also return an `int`. That makes enough sense; if you're adding two integers together, it should return an integer. But not all numbers are integers, some numbers are floats, so you can also have union types. You can say `int|float`...

Rock on, rock on on that one! I'm liking that, I'm liking that a lot.

...and it can return an `int` or a `float`. If you wanted to add more than two numbers together and you have a variadic function, you can also use types for that, no problem.

Let me move on to a class. Here we're saying that the argument `$input` must be of type `Foo|Bar`. This is the union type that we just talked about.

By the way, I'm much more... I like types on this side as opposed to the other side. Call me crazy, but I like to read the type before I read the variable name as opposed to reading the variable name followed by the type, okay? So, you know, like Rust, Go, and TypeScript all have variables on that side, whereas like C—you know, that's kind of what I grew up on was like C and Java—you know, it's on the other side. For me, I've just always liked it. There's some argument for it, right? That's all. Yeah, yeah, you're not crazy. C++ shill, maybe? Type left sticks in my brain, yeah it does. Are you crazy? Called it. Come on, pick! You know, it just feels right, you know what I mean? And I also think that `int[]` is better than an array of `int`. I just don't... you know, that's one thing about Go that always kind of irks me a little bit. But the fact that Go compiles super, super fast, I don't give a damn, you know what I mean? If you can compile an entire project in zero seconds, you know, tell me how you define your `int`s, I'm just fine with that. You tell me, and I don't care! Right? Like, I have various levels of what I care about, and that ain't it.

Hey, thank you, King! I'll say thank you in a second, we're kind of in the middle of something, okay? You know what I mean, dog? Okay, it's Beast's birthday, so I want you to say happy birthday to him.

...but you can also have an intersection type where you say that the argument `$input` must be of type `Foo&Bar`, which is really helpful when you're trying to ensure that an argument adheres to more than one interface, but you don't care what the type of object is as long as it adheres to `Foo` and `Bar`. You can do whatever you need to do. You want to get even crazier? If you want to ensure that `$input` is `Foo&Bar` or it's nullable, you can have a Disjunctive Normal Form (DNF) type...

He's about to say, "I had to go look up that." But a Disjunctive Normal Form type literally sounds like a disease you would be classified with at your doctor. "Um, it looks like you have Disjunctive Normal Form type."

...and I had to learn those words for this specific video! You can have `(Foo&Bar)|null` or allow it to be `null`.

By the way, Pick right now is like... actually, it has... Pick, I can feel it coming! Pick, I know what you... Look at this. That's something that will make your balls fall off! I thought you were going to give me some insightful comment, Pick! I actually thought I was going to get an insightful comment, instead I got, "This is going to make your balls fall off." So, you know, the benefit of doing things live, you know what I mean?

Let's look at another example. We've been typing arguments, but you can also have typed properties. So if you look at this class, you'll see that the `public string $title` property is of type `string`, and the `public DateTime $date` property is of type `DateTime`. Now this is a little repetitive, isn't it? We've got the two properties at the top, we've got the two arguments in the constructor, and then in the constructor, we have to set the class-level properties.

I totally forgot that you have to do two underscores for `__construct()`. Is that... was that always true? Was this always true? I just honestly can't remember. It's shocking that I could do something for 80 hours a week for multiple years and forget it!

This is a little verbose. This is how we used to have to do it until the PHP gods introduced constructor property promotion, and now you can put the visibility in your constructor signature! You can say `public string $title`, and it will end up as a public property on your class.

This, I actually do like that! TypeScript also has this, I'm not sure if that's a JavaScript thing or just a TypeScript thing, but I've always liked this. I think this is very, very good. I don't want to have to specify things twice, I've always been a big fan.

This is called constructor promotion. I don't love that you end up with an empty constructor body, but I do love that it reduces all of that boilerplate.

```php
<?php

class Post
{
    public function __construct(
        public readonly string $title,
        public readonly DateTime $date
    ) {}
}
```

If you want to mark a property as `readonly`, meaning that it can only be initialized once and then never changed, there's a keyword for that. You can say that a property is `readonly`, and you can do that in the constructor as well. If your entire class is read-only, you can mark the class as `readonly` instead of marking each individual property as `readonly`.

A lot of stuff has changed!

By the way, that actually is... like, these types of changes also allow the Just-In-Time (JIT) compilation stuff to be much better, right? You can do a lot more with a language when you have more hints. The more things you have, the faster you can make it, right? The less you know about a language, the less you can really do. Like, that's why in JavaScript, if you ever look at the memory of any piece of JavaScript, what you'll see is that there's all these hidden pieces of memory, and they're like 30k, 50k, 10k associated effectively with every single function, because every single function has a huge amount of assumptions being calculated and kept track of such that it can optimize it at some point, right? And optimization is a function of the length of your function, which is also bizarre, right? So as your function gets longer, the more runs it has to take, the more memory it takes to actually optimize it, the more things it has to keep track of. It's very, very interesting. And so PHP with inside-like typing and all that, I think that you can do a lot more cool stuff with how fast it runs by simply knowing this information. Love it!

If you haven't been paying attention, you might think PHP is dead, but alas, it is not dead.

Let's talk about speed. Every time I make a video, people are like, "Yeah, but PHP is so slow." But between like 5.6 and 7, PHP experienced a 400% performance increase, and then I think another 20% between 7 and 8.

I heard you're supposed to talk to a doctor if you exceed 400%. Is that still true, or is that different now? Or you can go longer than 400%? Giggity giggity! Long as you say...

So PHP is not as slow as you remember. So if you need something like 50,000 requests per second, you should probably still... you should probably still not use PHP for that. But look at me, listen to me: when have you personally needed 50,000 requests a second? How many users do you have?

So that was so based! That was like the most based take of all time right there. That was so good, that was so good! Dude, just get wrecked, just get wrecked!

So PHP is fast enough. It is fast enough for most of your use cases, and if you need a specialized use case, use a specialized language. But the PHP of yore is not the same as the PHP of today. It is much, much faster, it is much, much better, and it is not dead. See ya!

I really liked some of the ways he said things. I really like that he called it "the PHP of yore," that was beautiful. By the way, go subscribe to Aaron Francis! What a great guy. Not only is he a great guy when I met him in IRL, but also a nice guy on Twitter, always super positive. Sometimes I think he thinks that I'm a little bit of a goober. Very nice guy, go give him a follow! Good guy, I like him.

"PHP + HTMX stream?" I'm going to be doing Go, because I'm cool. You know, I'm actually cool, but I could imagine that if I wasn't cool, I would consider PHP. Sorry Aaron for that last part! But Melkey, I get to do Go, too, okay? You can't go back to Rust. I don't want to go back to Rust right now, okay? Okay, I did two and a half years of Rust, and I use Rust like full-time now, or part-time, and sometimes you need a break from what you're doing, okay? I don't want to be in the Rust world anymore, I want off that wild ride of Rust, okay?

OCaml then, but the problem with OCaml is nobody knows what's happening when you show somebody OCaml. No matter how many times you hear in chat, "It's actually more intuitive," nobody thinks that, okay? Nobody thinks functional programming is more intuitive, and all these people that tell you that have just drunk so much Kool-Aid, they cannot see the forest for the trees at all. The name is... I could actually like PHP again.
