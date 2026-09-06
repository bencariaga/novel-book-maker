# Error Handling, Debugging, and Logging

## Debugging with LaraDumps: A Better Alternative to dd() and dump()

Hello guys, take a look at the screen. Does this seem familiar to you? If so, I will show you a better solution. LaraDumps, an app that can log all of your debugging information without interrupting the work. And it works with many things: queries, markdown, routes, mailables, and so much more. It's simple to install. You just need two things. First, a desktop application, and it supports all the popular operating systems: macOS, Linux, and Windows. There's a detailed guide on how to install them and in some cases even debugging information on how to fix if something goes wrong. Then we need a package. You can choose Laravel for Laravel projects or a PHP package for any other PHP project. Just go to your terminal and paste the command:

```bash
composer require laradumps/laradumps --dev
```

Once the package is installed, we need to run `php artisan ds:init`. This will create a configuration file and we're ready to go and change the code. To do this, it's really simple. Imagine you have a `dd()` or `dump()` somewhere in your application. You just click on it and replace it with `ds()`. Save the file, open your web browser and refresh the page. As you can see, there's no more debugging information on our page, but it has been shown on our LaraDumps application and the information is exact the same. It can even auto guess if it's just a single model or a collection of items. Now, let's enable some more options. For example, we want queries and mail. Refresh the page and we can see that we got the logs down and we have more queries. If we click on the tab, we can see all of the queries that were there and we can even see all the parameters, the time it took to run the query grouped by the route the queries happened. This window is really similar to the Laravel Debugbar by Barry and we even have a video about it if you want to take a deeper look. But now, what about the mail? If we click on it, there's nothing. First, we need to trigger it, of course. Let's go into some event and click on attend event button. As you can see, we are attending the event and the email has popped up. You can go inside the application, click on the email and get a preview of the email that's going to be sent. You can resize it based on the device. You can check what information was passed to the email class, what headers were there, and one unique feature is you can open the email inside of your browser. But that's not all. There are still a bunch of small features that you can use. For example, we can go into our code, type `ds()->table()`, and write attending events:

```php
<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\Http\Request;

class EventController extends Controller
{
    public function index()
    {
        $attendingEvents = Event::all();

        ds()->table($attendingEvents);

        return view('events.index', compact('attendingEvents'));
    }
}
```

Save the file, open our browser, go back to the triggering page, and we can see a really nice table that's printed out for us. This will include the same information as we have in the collection, but in a nicer table format, which is even searchable. Of course, not everything is perfect and the tool is with limited usage. It works with only Laravel or PHP. So that means that there's no JavaScript dumps, no special tools around other languages. But one thing that the tool has is Livewire support. We can go into our Livewire class, add the simple `#[DebugStack]` or `#[Dump]` / `DS` attribute, and from there we will see profiling information properties and queries.

```php
<?php

namespace App\Livewire;

use Livewire\Component;
use LaraDumps\LaraDumps\Observers\Attributes\Ds;

#[Ds]
class ShowEvents extends Component
{
    public $events;

    public function render()
    {
        return view('livewire.show-events');
    }
}
```

Now that said, it still has its unique use cases. For example, we have our event controller and the `store()` method. When storing an event, we want to dump all of the request information on the screen to see that it's correct. This is all fine and this is typically how it's done. You can even have `dump()` or `dd()`, but this will interrupt your request or the information will not be visible.

```php
<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEventRequest;
use App\Models\Event;

class EventController extends Controller
{
    public function store(StoreEventRequest $request)
    {
        // dump($request->all());
        // dd($request->all());

        $event = Event::create($request->validated());

        return redirect()->route('events.index');
    }
}
```

So, let's try the `dump()`. We will go to our event creation, fill out the event details, and press create event. Did you catch that? There was a slight popup of the debug information, but that doesn't help us. We couldn't read it. It was gone way too fast. And of course, you might say that `dd()` is better in this case, but `dd()` will stop the code from running. Now, let's try to do the same, but this time with the `ds()` function:

```php
<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEventRequest;
use App\Models\Event;

class EventController extends Controller
{
    public function store(StoreEventRequest $request)
    {
        ds($request->all());

        $event = Event::create($request->validated());

        return redirect()->route('events.index');
    }
}
```

We once again filled an event form and submitted the event. This time, we didn't see any interruptions in our workflow, but the debug information is visible in the application. This is pretty cool and it can improve your debugging workflows especially because you can add `ds()` in multiple places and then track where the events happened and where the debugging information came through. But you have to remember that this is still a debugger which means that we have to add a bunch of `ds()` code into our application. And as always, we should never push this code into our production environment, especially because the package is installed as a dev dependency, not a production dependency. So to fix that, there's a special command. If we go into our terminal and add:

```bash
vendor/bin/laradumps check --dir=app,resources,routes
```

Which you can customize based on your needs. Click on it. We can see that it lists all of the `ds()` usages. Each of them is an error and you immediately know that there's some leftover code. This should be removed and not present in your application. Another way to solve this is to use Pest PHP's architecture testing:

```php
<?php

test('app does not contain debug functions')
    ->expect('App')
    ->not->toUse(['ds', 'dd', 'dump', 'ray']);
```

In this case, we expect our `app` directory not to use any of the `dd()`, `dump()`, or in this case specifically `ds()`. If we go into our terminal and write `php artisan test`, we can see that one of our tests failed and specifically architecture test because `app` was expecting not to use `ds()`, but there are still some `ds()` left. Overall, we think that this is a great tool to have in your application for debugging purposes. And since this is an open-source project, if you encounter any issues or have suggestions on how to improve it, you can always go to their GitHub repository and submit either issues or create new pull requests with your own features. Finally, LaraDumps is not the only tool that does similar thing. Another open-source package is Laravel Debugbar. This is a very common tool that you can see in a lot of our videos. Then there is a paid option Spatie Ray which looks similar, and LaraDumps was inspired by Spatie Ray and created in a similar fashion, but this tool has a different use case and if you want to know more we have a video about it on our YouTube channel. That said, it's not important which tool you want to choose. Everyone has their own opinions and options. So let us know in the comments below which ones are you using. Do you use LaraDumps, Spatie Ray, Debugbar, or maybe do you have anything else that's less popular but also good for your workflows?

---

---

Hello guys. Today I want to tell you a story how to debug this situation. For example, if you have `BadMethodCallException` where method does not exist although you find it in the documentation, what to do then? How to debug?

I received this email with this exact situation. It's about Filament, but it doesn't matter that much what is the package. It may be any Laravel package or Laravel core itself. The problem is method does not exist, and this is the error that the person saw on the screen.

```php
<?php

namespace App\Providers\Filament;

use Filament\Navigation\MenuItem;
use Filament\Panel;
use Filament\PanelProvider;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->userMenuItems([
                MenuItem::make()
                    ->label('Settings')
                    ->url('/admin/settings')
                    ->icon('heroicon-o-cog-6-tooth')
                    ->visible(fn (): bool => auth()->user()->can('manage-settings')),
            ]);
    }
}

```

And this is the code. Sorry, a bit bad resolution. It's a method called `userMenuItems()` in Filament, and then menu item should be visible or not. And even PhpStorm didn't find that as existing, although in the documentation of Filament we see `userMenuItems()`, `MenuItem::make()`, and a bit down below in the customization you can see `visible()`. So the method exists.

And then I randomly ask the person, what is your Filament version? It should be version 3 because they use panel, but I thought, hm, is there a possibility of that method being introduced in a later version of 3.x? And the answer of that person was that they have Filament 3.0.0, which means they installed version 3 in the very beginning and haven't upgraded since then.

And I've noticed that quite often even Laravel and Filament, what they do with the docs, they release a new feature in the minor version, like Laravel 10.33 or Filament 3.1 or Filament 3.0 something. They add that to the docs, but they don't specify in the docs which minor version that feature was released in. That's how some developers are confused why some methods or some properties or some features don't exist, because they're using not the latest version.

So how to debug that? What I would do in this case and what I have done, I need to find the `MenuItem` class in the source of Filament, not in the docs. This is where source diving is really important and useful. So docs is just the surface. So you go to the official repository, then you type in `MenuItem`, which gives us `MenuItem` class, and probably this is what we need. We go here and we search for `visible()` method. Does it exist? Yeah, it does exist, which proves the point that the documentation is correct.

```php
<?php

namespace Filament\Navigation;

use Closure;
use Filament\Support\Components\Component;

class MenuItem extends Component
{
    protected bool | Closure $isVisible = true;

    public function visible(bool | Closure $condition = true): static
    {
        $this->isVisible = $condition;

        return $this;
    }

    public function isVisible(): bool
    {
        return (bool) $this->evaluate($this->isVisible);
    }
}

```

So this is the first thing I've checked. And then the second thing is check the history of that file for latest commits, and you can do that by navigating on top and clicking History. And of course, not every commit message will be informative like "work in progress", but there is a chance you may find something here, like for example, "add ability to hide menu items". This is exactly what we've been looking for.

And if we go inside of that commit, it was done on August 5th, and I remember the official Filament 3.0 version was released on August the 1st, which means it was committed afterwards. And inside of that commit, yep, we have `visible()` method committed after 3.0.0. And sometimes even here you can see the versions or labels, and this means that this feature was released in 3.0.9, which ultimately means that the person who asked the question need to upgrade their Filament version either to 3.0 latest or the very latest 3.1, and then that `visible()` method would appear as they expect.

To fix this, you just need to update your `composer.json` or run `composer update`:

```bash
composer update filament/filament

```

So this is just one example, but on that example I wanted to show you the thinking process and debugging process. What if you have that error of some method or property doesn't exist although it is clearly mentioned in the docs?

Have you had any situations like this? What was the example of the method or property missing and what was the upgrade process? Share your stories in the comments below.

I also have a few videos where I upgrade Laravel to newest version, so if you're not that familiar with upgrading process of Filament or Laravel or any package, I will put a few links in the description below as well.

That's it for this time and see you guys in other videos.

---

---

Hello guys, in this video I want to show you how you can log the events of someone being logged in or registered, something like this, as you can see on the screen. So in your Laravel log or in your database, whatever, you could log something like registered or logged in, and this is based on the example I found on Twitter by Tom Printy, public gist. And by the way, if you want to publish your code snippet or some small portion of your project publicly, you don't necessarily have to create a package from that or write a blog; you can just publicly post the so-called gist. It's just a set of files on GitHub.

So this gist called "Adding logging to Laravel authentication," this is a short instruction, and in this video I will demonstrate it to you how it actually works with a few comments. And I've noticed the pattern, I see quite a lot of things on Twitter publicly, but in a short form, not that visual, so there's a tip about some syntax or about some technique, but people don't visually see before and after what actually happens. So in the video format, I'm trying to well promote the author and their work and extend that to show visually what happens.

So let me take a look. The code is in the `EventServiceProvider`. You would add listeners, so there's an array already by the way in Laravel, in default Laravel `listen`, which has one event by default. So this is the default Laravel `EventServiceProvider` which has `$listen`:

```php
<?php

namespace App\Providers;

use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event listener mappings for the application.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        Registered::class => [
            SendEmailVerificationNotification::class,
        ],
    ];
}
```

So on registration, there's a default listener of `SendEmailVerificationNotification`. So if you enable the verify email function in your Laravel auth, then it would send verification email as you can see here. So that's the default `EventServiceProvider`, but we can attach more keys and more values here, and there are a lot of events provided by Laravel framework itself which we can call it in a listener like this gist.

So I've recreated that activity log activity class with a few changes, like for example I've called it `LogActivityListener` instead of just `LogActivity`, because I like the suffixes to immediately know what the file name is for and what the file is for. Then, not sure if you know, you can shorten this path: so instead of doing every time you need, for example, in a few places in the same file you would do this, but did you know you can shorten that to `use` the namespace, provide the shortcut for that, and then use that shortcut in all the places where you need inside of that class? That makes the code a little bit shorter.

Then also I like to use `request()` helper instead of `Request` facade class, so I wouldn't add the `use` another section, another `use` method. Then for this `info()`, if we scroll down to the method of `info()`, instead of doing `Log::info()` as the original gist here, we can just use `info()` helper.

And then in the `EventServiceProvider`, I've recreated, copy-pasted the array keys and values:

```php
<?php

namespace App\Providers;

use App\Listeners\LogActivityListener;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    protected $listen = [
        Registered::class => [
            LogActivityListener::class . '@registered',
        ],
        Login::class => [
            LogActivityListener::class . '@login',
        ],
        Logout::class => [
            LogActivityListener::class . '@logout',
        ],
        Failed::class => [
            LogActivityListener::class . '@passwordResetFailed',
        ],
    ];
}
```

So each of the events from Laravel is called with listener with specific method. And by the way, did you know that you can provide not only the listener class which would have `handle()` method, but also multiple methods within that class? So for example, password reset failed, registered, logout, and login, and assign specific methods with `@` symbol like this. Pretty handy I would say.

And Laravel fires those events internally if you want to dive deeper. So for example, there is a `SessionGuard` file which has a function called `fireLoginEvent()`, which basically dispatches the event. So there are a lot of events happening in Laravel related to auth. So if we go to, for example, `Illuminate\Auth\Events`, I click that in PhpStorm and see how many events are there: logout, attempting, password reset, authenticated, and stuff like that. So we catch only some of them here, and in the listener, we just log the information:

```php
<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\Registered;

class LogActivityListener
{
    public function registered(Registered $event): void
    {
        info("User {$event->user->email} registered from " . request()->ip());
    }

    public function login(Login $event): void
    {
        info("User {$event->user->email} logged in from " . request()->ip());
    }

    public function logout(Logout $event): void
    {
        info("User {$event->user->email} logged out from " . request()->ip());
    }
}
```

And listener event depending on the class has some data inside. So `$event->user` is a typical object within that login, for example. And if we try to register, for example, this project contains auth based on our Lara Starters package. There is a free package, Laravel Daily Lara Starters, which contains nine starter themes, Tailwind and Bootstrap, and I will link that in the description below, you can try it out. But anyway, we register with fake filler and then in our Laravel log file we should see: yep, two events, my recent logged out, and then user registered and user logged in from local IP address.

So that's it, a quick demonstration of the same gist so you would understand how it works. Thanks Tom for the tip on gist and publishing it on Twitter, and I will continue reviewing such tips in video format. But the original work is still on Twitter and belongs to the authors. I do often retweet them, so you should follow me on Twitter as well at `@PovilasKorop` or subscribe to my weekly newsletter that I send every Thursday with a lot of those tips listed as links, so don't miss any of them. Subscribe, and see you guys in other videos.

---

---

Hello guys, take a look at the screen. Does this seem familiar to you? If so, I will show you a better solution. LaraDumps, an app that can log all of your debugging information without interrupting the work. And it works with many things: queries, markdown, routes, mailables, and so much more. It's simple to install. You just need two things. First, a desktop application, and it supports all the popular operating systems: macOS, Linux, and Windows. There's a detailed guide on how to install them and in some cases even debugging information on how to fix if something goes wrong. Then we need a package. You can choose Laravel for Laravel projects or a PHP package for any other PHP project. Just go to your terminal and paste the command:

```bash
composer require laradumps/laradumps --dev
```

Once the package is installed, we need to run `php artisan ds:init`. This will create a configuration file and we're ready to go and change the code. To do this, it's really simple. Imagine you have a `dd()` or `dump()` somewhere in your application. You just click on it and replace it with `ds()`. Save the file, open your web browser and refresh the page. As you can see, there's no more debugging information on our page, but it has been shown on our LaraDumps application and the information is exact the same. It can even auto guess if it's just a single model or a collection of items. Now, let's enable some more options. For example, we want queries and mail. Refresh the page and we can see that we got the logs down and we have more queries. If we click on the tab, we can see all of the queries that were there and we can even see all the parameters, the time it took to run the query grouped by the route the queries happened. This window is really similar to the Laravel Debugbar by Barry, and we even have a video about it if you want to take a deeper look. But now, what about the mail? If we click on it, there's nothing. First, we need to trigger it, of course. Let's go into some event and click on the attend event button. As you can see, we are attending the event and the email has popped up. You can go inside the application, click on the email and get a preview of the email that's going to be sent. You can resize it based on the device. You can check what information was passed to the email class, what headers were there, and one unique feature is you can open the email inside of your browser. But that's not all. There are still a bunch of small features that you can use. For example, we can go into our code, type `ds()->table()`, and write `Attending events`:

```php
<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\Http\Request;

class EventController extends Controller
{
    public function index()
    {
        $events = Event::all();

        ds()->table($events, 'Attending events');

        return view('events.index', compact('events'));
    }
}
```

Save the file, open our browser, go back to the triggering page, and we can see a really nice table that's printed out for us. This will include the same information as we have in the collection, but in a nicer table format, which is even searchable. Of course, not everything is perfect and the tool is with limited usage. It works with only Laravel or PHP. So that means that there's no JavaScript dumps, no special tools around other languages. But one thing that the tool has is Livewire support. We can go into our Livewire class, add the simple `#[Debug]` attribute or `ds()` helper, and from there we will see profiling information, properties, and queries:

```php
<?php

namespace App\Livewire;

use Livewire\Component;

class ShowEvents extends Component
{
    public function render()
    {
        ds($this->all());

        return view('livewire.show-events');
    }
}
```

Now that said, it still has its unique use cases. For example, we have our event controller and the `store` method. When storing an event, we want to dump all of the request information on the screen to see that it's correct. This is all fine and this is typically how it's done. You can even have `dump()` or `dd()`, but this will interrupt your request or the information will not be visible. So, let's try the `dump()`. We will go to our event creation, fill out the event details, and press create event. Did you catch that? There was a slight popup of the debug information, but that doesn't help us. We couldn't read it. It was gone way too fast. And of course, you might say that `dd()` is better in this case, but `dd()` will stop the code from running. Now, let's try to do the same, but this time with the `ds()` function:

```php
<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\Http\Request;

class EventController extends Controller
{
    public function store(Request $request)
    {
        ds($request->all());

        $event = Event::create($request->validated());

        return redirect()->route('events.index');
    }
}
```

We once again filled an event form and submitted the event. This time, we didn't see any interruptions in our workflow, but the debug information is visible in the application. This is pretty cool and it can improve your debugging workflows especially because you can add `ds()` in multiple places and then track where the events happened and where the debugging information came through. But you have to remember that this is still a debugger which means that we have to add a bunch of `ds()` code into our application. And as always, we should never push this code into our production environment, especially because the package is installed as a dev dependency, not a production dependency. So to fix that, there's a special command. If we go into our terminal and add:

```bash
./vendor/bin/laradumps check
```

It checks app resources and routes, which you can customize based on your needs. Click on it. We can see that it lists all of the `ds()` usages. Each of them is an error and you immediately know that there's some leftover code. This should be removed and not present in your application. Another way to solve this is to use Pest PHP's architecture testing. In this case, we expect our `app` directory not to use any of the `dd()`, `dump()`, or in this case specifically `ds()`:

```php
<?php

test('app does not contain debug functions')
    ->expect(['dd', 'dump', 'ds'])
    ->not->toBeUsed();
```

If we go into our terminal and write `php artisan test`, we can see that one of our tests failed and specifically architecture test because `app` was expecting not to use `ds()`, but there are still some `ds()` calls left. Overall, we think that this is a great tool to have in your application for debugging purposes. And since this is an open-source project, if you encounter any issues or have suggestions on how to improve it, you can always go to their GitHub repository and submit either issues or create new pull requests with your own features. Finally, LaraDumps is not the only tool that does similar thing. Another open source package is Laravel Debugbar. This is a very common tool that you can see in a lot of our videos. Then there is a paid option Spatie Ray which looks similar, and LaraDumps was inspired by Spatie Ray and created in a similar fashion, but this tool has a different use case and if you want to know more we have a video about it on our YouTube channel. That said it's not important which tool you want to choose. Everyone has their own opinions and options. So let us know in the comments below which ones are you using. Do you use LaraDumps, Barry's Debugbar, or maybe do you have anything else that's less popular but also good for your workflows?

---

Hello guys, if your Laravel log file has thousands of lines of code, how do you read it and how do you find something useful in the sea of log lines? In this video, I will show you eight tips to make Laravel log manageable.

The first three tips will be about terminal commands, and the fourth tip will be about how to run those commands more conveniently.

So `tail` will just give you the last lines of any file, in this case, `laravel.log`:

```bash
tail storage/logs/laravel.log
```

But more often you need to have more lines on the screen because one exception may be 50 lines or 100 lines. So instead of just `tail`, you need to run `-n` and then some number of lines you want to see:

```bash
tail -n 100 storage/logs/laravel.log
```

Then it shows you the last 100 lines, and then you can scroll up and see what actually happened in the last exception like this.

Tip number two is to use `grep` to find the exact errors in the log. If we run something like this, it will search for `.ERROR` and show actually only those lines that we mostly care about:

```bash
grep "local.ERROR" storage/logs/laravel.log
```

So this is the command again, and you can experiment with what to find for your specific project.

Tip number three is the same `tail`, but with `-f`, which will just leave it active waiting for new exceptions:

```bash
tail -f storage/logs/laravel.log
```

So for example, if we make some typo in the routes `web.php` and then load that page with an error, we go to terminal and we see that the new exception has come on the screen and we can again see what happened here.

And tip number four is all those things are available in Laravel without `tail` on Laravel level. So you can run `php artisan pail`. And this is a package, official first-party package Laravel Pail created mostly by Nuno Maduro. And in the documentation of logging for Laravel, you can find a separate section about tailing log messages. Basically, it's a better, more convenient way to use `tail` in a more Laravel way with colors from the terminal, and in the docs you may find more information about some settings and the flags. For example, you may filter the errors like this `--level=error`:

```bash
php artisan pail --level=error
```

So similar to what we've done with the terminal commands just a minute ago, and Pail is running in the background, stays in the background. So now if we simulate that error again, we go to our terminal and we have this in a much more readable way than you would have in just the terminal with `tail`.

And as I mentioned, Laravel Pail comes by default with Laravel skeleton. It is here in the `composer.json`. So you don't need to install it manually. You just run `php artisan pail`. Keep in mind it is in `require-dev`. So if you run `composer install` on production server with `--no-dev` flag, then you may not have Pail installed. But we will talk about production environments in a minute.

Tip number five is to split Laravel log into daily files to make them smaller and more manageable to read. So this has one file. In this case, I have `storage/logs/laravel.log`. But if in `.env` file we change one parameter `LOG_CHANNEL` from `stack`, which is default, to `daily`, then look what happens:

```env
LOG_CHANNEL=daily
```

I simulate the same error in the browser by refreshing, and then here I have a new file `laravel-2026-08-24.log`. So it will be a shorter, smaller file each day that would be more convenient to read just with your IDE. Also in the `config/logging.php` file of Laravel in the `daily` section, there are a few parameters that you can change here or in `.env`: `LOG_DAILY_DAYS` by default is `14`, which means (here it is in the official docs) the number of days that daily log files should be retained, which means if I remember correctly that the older files will be automatically deleted.

Tip number six is to install a package called Log Viewer—a very popular package with almost 4,000 stars, which looks like this. So all you need to do is run:

```bash
composer require opcodesio/log-viewer
php artisan log-viewer:publish
```

And then you have a page like this. Let me zoom in a bit. So all your log entries in a beautiful table, also including separate file as you can see here. Now as I experimented with daily logging, and then you can click on each of them and see the details. Also there's search, sorting, and more filters—pretty powerful and very useful.

The final two tips will be about external tools that you may use on top of Laravel, and those are not free tools, but very useful. So for general logging of exceptions, Sentry is one of the most popular tools, but also other alternatives are like Bugsnag (which is now renamed to InsightHub), then Flare by our own Spatie from our Laravel community, and also Rollbar is pretty popular and pretty easy to install in Laravel and configure it, and those tools are doing pretty similar job. We are using Bugsnag historically in our team and let me show you what it does. Here I am in the dashboard of logs and exceptions for our real project Filament Examples, which is here. If you are into Filament, you can browse around and I will link that in the description below. And here are the recent exceptions. Most of them are either already fixed or can be ignored because they are bots or AI crawlers, which is by the way becoming a bigger and bigger problem for us at Laravel Daily, because for example for search we use Algolia, and bots are crawling the search triggering the Algolia, which makes our invoice bigger—but that's a separate topic.

Anyway, whatever exception happens in your application, it will be logged not only in your `laravel.log`, but in here in a much more structured and more convenient way to use. Of course, you may get notified after some bug via email, Slack, or whatever channel you prefer. And then when you need to fix something, you get here and you get the information. For example, how many times something appeared, for how many users including user IDs of your Laravel application if it's not a public user. And let me show you one bug what's inside—you can mark that as fixed or ignore—and this is pretty interesting example of a crawler, let me zoom that in a bit. So something is wrong with `product_id` at the time of purchase, and let's see the request. So you can see the full request, what were the parameters for that user, and here you can see this. So someone is trying to hack into our system. This is a classical example of trying to apply SQL injection, which we may probably handle a bit more gracefully, but we are enforcing integer here in the `product_id`. So it stops with PHP `TypeError`. So it's not even Laravel, it's `TypeError` from PHP. So yeah, this is just one practical example. But basically in Bugsnag or Sentry or whatever is the tool, you see all the details about specific exception, which helps you to not spend time reproducing that locally and it helps you to fix the bugs much faster. So we're paying currently $35 from what I remember per month for Bugsnag, and it pays off massively.

So this is all about exceptions and errors in PHP. And by the way, do you know the difference between PHP errors and Laravel exceptions? This is one of the topics we discuss in our separate course on Laravel Daily. So there's a course Handling Exceptions and Errors, recently updated to Laravel 12, and one of the lessons is about exceptions versus PHP errors. So if you're interested, I will link that course in the description below.

And the final tip, probably useful for bigger projects, is to offload the logging to external tool altogether. So one of the most popular solutions for that is called Papertrail, which is actually present in the Laravel docs. So if you go to logging documentation and see the list of channels, one of the channels is called Papertrail specifically for this tool. It's not channel, it's actually drivers. And by the way, I advise you to read all the docs about logging. A lot of interesting details here about other drivers and various things you can configure. So Papertrail is one of the examples, but also there are other external tools like Loggly. I've googled also LogDNA, which now is renamed to Mesmo. Personally, we haven't used it in our team because maybe our projects are not that big. So, just read about those external tools if you have the need for that.

So, yeah, that's all I wanted to tell you about Laravel log. Which tip is new for you and which is your favorite? Let's discuss in the comments below. That's it for this time and see you guys in other videos!

---

Hello guys, today I want to tell you a story how to debug this situation. For example, if you have `BadMethodCallException` where method does not exist although you find it in the documentation, what to do then? How to debug?

I received this email with this exact situation. It's about Filament, but it doesn't matter that much what is the package—it may be any Laravel package or Laravel core itself. The problem is method `visible()` does not exist, and this is the error that the person saw on the screen.

And this is the code (sorry, a bit bad resolution): it's a method called `userMenuItems()` in Filament, and then `MenuItem` should be visible or not:

```php
<?php

namespace App\Providers\Filament;

use Filament\Navigation\MenuItem;
use Filament\Panel;
use Filament\PanelProvider;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->userMenuItems([
                MenuItem::make()
                    ->label('Settings')
                    ->url('/settings')
                    ->visible(fn (): bool => auth()->user()->can('manage-settings')),
            ]);
    }
}
```

And even PhpStorm didn't find that as existing, although in the documentation of Filament we see `userMenuItems()`, `MenuItem::make()`, and a bit down below in the customization you can see `visible()`. So the method exists.

And then I randomly ask the person: what is your Filament version? It should be version 3 because they use Panel, but I thought: hm, is there a possibility of that method being introduced in a later version of 3.x? And the answer of that person was that they have Filament `3.0.0`, which means they installed version 3 in the very beginning and haven't upgraded since then.

And I've noticed that quite often, even Laravel and Filament, what they do with the docs: they release a new feature in the minor version, like Laravel `10.33` or Filament `3.1` or Filament `3.0.something`. They add that to the docs, but they don't specify in the docs which minor version that feature was released in. That's how some developers are confused why some methods or some properties or some features don't exist—because they're using not the latest version.

So how to debug that? What I would do in this case and what I have done: I need to find the `MenuItem` class in the source of Filament, not in the docs. This is where source diving is really important and useful. So docs is just the surface. So you go to the official repository, then you type in `MenuItem`, which gives us `MenuItem` class, and probably this is what we need. We go here and we search for `visible()` method. Does it exist? Yeah, it does exist, which proves the point that the documentation is correct:

```php
<?php

namespace Filament\Navigation;

use Closure;

class MenuItem
{
    protected bool | Closure $isVisible = true;

    public function visible(bool | Closure $condition): static
    {
        $this->isVisible = $condition;

        return $this;
    }
}
```

So this is the first thing I've checked. And then the second thing is check the history of that file for latest commits, and you can do that by navigating on top and clicking History. And of course, not every commit message will be informative like "work in progress", but there is a chance you may find something here, like for example "add ability to hide menu items". This is exactly what we've been looking for!

And if we go inside of that commit, it was done on August 5th, and I remember the official Filament `3.0.0` version was released on August 1st, which means it was committed afterwards. And inside of that commit, yep, we have `visible()` method committed after `3.0.0`. And sometimes even here you can see the versions or labels, and this means that this feature was released in `3.0.9`, which ultimately means that the person who asked the question need to upgrade their Filament version either to `3.0` latest or the very latest `3.1`, and then that `visible()` method would appear as they expect.

So this is just one example, but on that example I wanted to show you the thinking process and debugging process. What if you have that error of some method or property doesn't exist although it is clearly mentioned in the docs? Have you had any situations like this? What was the example of the method or property missing, and what was the upgrade process? Share your stories in the comments below!

I also have a few videos where I upgrade Laravel to newest version, so if you're not that familiar with upgrading process of Filament or Laravel or any package, I will put a few links in the description below as well. That's it for this time, and see you guys in other videos!

---

Hello guys, today I want to quickly demonstrate to you a relatively new package called Log Viewer by Opcodes.io (or Opcode Zeo, not sure how to pronounce that), Log Viewer, which became really popular quite fast and was even retweeted by Taylor himself, which is a very convenient way to view your logs in a screenshot like this one.

I've tried it out myself on a small project and let's take a look at the features. They are basically listed here, and I will show it to them one by one. So what the package does is allowing you to view such Laravel log in a more convenient way, because let's be honest: to find something in a `laravel.log` file, especially if it's a bigger one, it's a pain in the neck. Ironically, it is faster to use Sublime for that instead of PhpStorm, because PhpStorm is a heavy IDE and sometimes as a live hack I open `laravel.log` in Sublime Text, which is reasonably faster to search something there.

But now with Laravel Log Viewer, I installed that—and see this: so there's a URL `log-viewer`. You don't have to configure anything, you just do `composer require` and that's it:

```bash
composer require opcodesio/log-viewer
```

And then you choose the log file, which is by default in my case only one log file. Then we open that and see the list, and surely it's much more convenient to even look at instead of just one text file. You can click any of those and see details—so click to expand or to hide the details.

Also, you can see the environment here: `local`, `testing`, or `production` (I've been experimenting with environments for other videos, that's why it's different in my case). Also `error` or `info` or other type of error.

But it's just the beginning of the features! You can filter by `ERROR`, `LOG`, `INFO`, or types of errors. Also you can search for something, like for example "title", and it filters the records by that. Also you can sort by newest or oldest, you can change the pagination details like a typical data table.

But that's not all. Each of the entry may have a shareable link, so on the right-hand side you can click "Copy link to this log entry". So that's one interesting feature.

And then another interesting feature is download and delete log files from the UI. So if you want to, for example, clear the log file to make it lighter, you can just delete the file from here, or first maybe download and then delete. And then Laravel, if new errors appear, it would recreate the log file anyway. Also you may clear cache here, but I'm not entirely sure what cache it means in this case.

Finally, there's dark mode for theme—there's light theme and there's a dark theme.

And also finally, I won't demonstrate it in my example, but you can of course restrict the usage of that URL of Log Viewer by providing middlewares. By default it is `web`, but you can add your own custom logic with a callback or gate or something—it is all described in the `README.md` of the package:

```php
<?php

namespace App\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Opcodes\LogViewer\Facades\LogViewer;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        LogViewer::auth(function ($request) {
            return $request->user() && in_array($request->user()->email, [
                'admin@example.com',
            ]);
        });

        Gate::define('viewLogViewer', function ($user = null) {
            return $user && in_array($user->email, [
                'admin@example.com',
            ]);
        });
    }
}
```

So you can try out the package and tell me your experience in the comments below, or maybe you use another log viewer, maybe as a package or as an external tool—share your experience in the comments as well!

And finally, a few words about the author. Author Arūnas, and I'm proud to be from the same city as Arūnas—we both live in Vilnius, Lithuania. So it's great to see a Lithuanian guy becoming popular in Laravel community! And this is his first probably more popular package, but on top of packages he also started a great blog: `arunas.dev`. I recommend you to follow a series of articles about write better Laravel—he has called it "Write Better Laravel Part 2" and "Part 1". It's kind of a philosophical thing, but these are the articles that I sometimes miss in Laravel community, which is full of random tips, quick tricks, code snippets, features. But sometimes we need to zoom out and think about the architectural or even philosophical decisions behind the code—so why we do what we do in the way we do it. So I recommend to follow Arūnas's blog for that and check out the package Log Viewer.

That's it for this time, and see you guys in other videos!

---

Hello guys, today I want to quickly demonstrate you a package called `laravel-log-cleaner`. What if your log files are too big, become too big, and you want to clean them up somewhat? This is a very simple package. If you have other tools to recommend how you use that logging cleanup, then shoot in the comments below. But for today, a simple package Log Cleaner, which does, if we go to the usage: `log-cleaner:run` would trim the log files with the limit that you provide, like 10,000 lines in that `laravel.log` file, or if you have daily files, one log file per day, then it would delete older files and keep however many files you provide.

So I've installed it and tried it out:

```bash
composer require spatie/laravel-log-cleaner
```

Generated some errors in the log just throwing new exception, refresh, refresh a few times, and we have `laravel.log` which is 75 kilobytes, okay. And after installing that package, I can run something like this:

```bash
php artisan log-cleaner:run --lines=200
```

So I can provide the parameter of how many lines to keep, or or a better way, if I publish the config:

```bash
php artisan vendor:publish --tag="log-cleaner-config"
```

Then there's a file `config/log-cleaner.php`. I've changed `log_lines_to_keep` to `200` for simplicity—just leave 200 lines:

```php
<?php

return [

    /*
     * The number of log lines that should be kept when trimming log files.
     */
    'log_lines_to_keep' => 200,

    /*
     * The number of days that log files should be kept when deleting old log files.
     */
    'discards_log_files_older_than_days' => 7,

];
```

And now if we run `php artisan log-cleaner:run`, the result will be: trimming log files, `laravel.log` was trimmed to 200 lines, deleting old log files didn't do anything because there are no older files. And instead of 75 kilobytes, our log file is 38 kilobytes. So with that, you can specify how many lines you want to keep.

Also, if you provide the daily log—by the way, not sure if you know, in `config/logging.php` in the channels there is channel `single` by default, but if you prefer `daily`:

```php
<?php

return [

    'default' => env('LOG_CHANNEL', 'daily'),

    'channels' => [
        'single' => [
            'driver' => 'single',
            'path' => storage_path('logs/laravel.log'),
            'level' => env('LOG_LEVEL', 'debug'),
            'replace_placeholders' => true,
        ],

        'daily' => [
            'driver' => 'daily',
            'path' => storage_path('logs/laravel.log'),
            'level' => env('LOG_LEVEL', 'debug'),
            'days' => env('LOG_DAILY_DAYS', 14),
            'replace_placeholders' => true,
        ],
    ],

];
```

Then what happens if we simulate more errors, refresh, refresh, some exceptions, we have a file `laravel-2026-08-25.log` with this date, with today's date, and then that log cleaner may delete older files if you wish, so keep files 7. I cannot demonstrate that because I don't have older files, but you get the idea.

And of course, such a maintenance type of package should be automated as much as possible, so in the scheduler you can also schedule a cleaner run running, for example, daily:

```php
<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('log-cleaner:run')->daily();
```

And also one thing: you can check what would have happened if you run the log cleaner. So if we run that with `--dry-run`, let's try it out:

```bash
php artisan log-cleaner:run --dry-run
```

Deleting all log files, found logs, so two files. It would trim two log files, it would not delete anything. So it's kind of like a tease or what would happen. So just to try it out this package, you can use `--dry-run`.

So yeah, a quick review, then a question back to you: what do you use in those situations, or you don't clean up your logs at all? Then if they become really big, don't you have problems how to read those logs or even open those files if there are almost gigabytes of logs? Shoot all your advice and comments and tool references below the video, and subscribe to the channel to get daily videos. And for more longer videos, topical videos, check out my courses at `laraveldaily.com`, my newly refreshed website instead of the older Teachable—it will get more and more courses and premium content. That's it for this time, and see you guys in other videos!

---

Hello guys, if your Laravel log file has thousands of lines of code, how do you read it and how do you find something useful in the sea of log lines? In this video, I will show you eight tips to make Laravel log manageable. The first three tips will be about terminal commands and the fourth tip will be about how to run those commands more conveniently.

So `tail` will just give you the last lines of any file, in this case, Laravel log:

```bash
tail storage/logs/laravel.log
```

But more often you need to have more lines on the screen because one exception may be 50 lines or 100 lines. So instead of just `tail` you need to run `-n` and then some number of lines you want to see:

```bash
tail -n 100 storage/logs/laravel.log
```

Then it shows you the last 100 lines and then you can scroll up and see what actually happened in the last exception like this.

Tip number two is to use `grep` to find the exact errors in the log. If we run something like this, it will search for `.ERROR` and show actually only those lines that we mostly care about:

```bash
grep ".ERROR" storage/logs/laravel.log
```

So this is the command again and you can experiment with what to find for your specific project.

Tip number three is the same `tail` but with `-f` which will just leave it active waiting for new exceptions:

```bash
tail -f storage/logs/laravel.log
```

So for example, if we make some typo in the routes `web.php` and then load that page with an error, we go to terminal and we see that the new exception has come on the screen and we can again see what happened here.

And tip number four is all those things are available in Laravel without `tail` on Laravel level. So you can run `php artisan pail` and this is a package, official first-party package Laravel Pail created mostly by Nuno Maduro, and in the documentation of logging for Laravel you can find a separate section about tailing log messages. Basically it's a better, more convenient way to use `tail` in a more Laravel way with colors from the terminal and in the docs you may find more information about some settings and the flags. For example, you may filter the errors like this `--level=error`:

```bash
php artisan pail --level=error
```

So similar to what we've done with the terminal commands just a minute ago, and Pail is running in the background, stays in the background. So now if we simulate that error again, we go to our terminal and we have this in a much more readable way than you would have in just the terminal with `tail`.

And as I mentioned, Laravel Pail comes by default with Laravel skeleton. It is here in the `composer.json`. So you don't need to install it manually. You just run `php artisan pail`. Keep in mind it is in `require-dev`. So if you run `composer install` on production server with `--no-dev` flag, then you may not have Pail installed. But we will talk about production environments in a minute.

Tip number five is to split Laravel log into daily files to make them smaller and more manageable to read. So this has one file. In this case I have `storage/logs` and one `laravel.log`. But if in `.env` file we change one parameter `LOG_CHANNEL` from `stack` which is default to `daily`, then look what happens:

```env
LOG_CHANNEL=daily
```

I simulate the same error in the browser by refreshing and then here I have a new file `laravel-2026-08-26.log`. So it will be a shorter, smaller file each day that would be more convenient to read just with your IDE. Also in the `config/logging.php` file of Laravel in the `daily` section there are a few parameters that you can change here or in `.env`: `LOG_DAILY_DAYS` by default is 14, which means (here it is in the official docs) the number of days that daily log files should be retained, which means if I remember correctly that the older files will be automatically deleted.

Tip number five is to install a package called Log Viewer, a very popular package with almost 4,000 stars which looks like this. So all you need to do is run:

```bash
composer require opcodesio/log-viewer
php artisan log-viewer:publish
```

And then you have a page like this. Let me zoom in a bit. So all your log entries in a beautiful table, also including separate file as you can see here. Now as I experimented with daily logging, and then you can click on each of them and see the details. Also there's search, sorting, and more filters—pretty powerful and very useful.

The final two tips will be about external tools that you may use on top of Laravel, and those are not free tools, but very useful. So for general logging of exceptions, Sentry is one of the most popular tools, but also other alternatives are like Bugsnag (which is now renamed to InsightHub), then Flare by our own Spatie from our Laravel community, and also Rollbar is pretty popular and pretty easy to install in Laravel and configure it. And those tools are doing pretty similar job. We are using Bugsnag historically in our team, and let me show you what it does. Here I am in the dashboard of logs and exceptions for our real project Filament Examples which is here. If you are into Filament you can browse around and I will link that in the description below. And here are the recent exceptions. Most of them are either already fixed or can be ignored because they are bots or AI crawlers, which is by the way becoming a bigger and bigger problem for us at Laravel Daily because for example for search we use Algolia, and bots are crawling the search triggering the Algolia which makes our invoice bigger, but that's a separate topic.

Anyway, whatever exception happens in your application, it will be logged not only in your Laravel log, but in here in a much more structured and more convenient way to use. Of course, you may get notified after some bug via email, Slack, or whatever channel you prefer. And then when you need to fix something, you get here and you get the information. For example, how many times something appeared for how many users, including user IDs of your Laravel application if it's not a public user. And let me show you one bug what's inside—you can mark that as fixed or ignore—and this is pretty interesting example of a crawler, let me zoom that in a bit. So something is wrong with `product_id` at the time of purchase, and let's see the request. So you can see the full request, what were the parameters for that user, and here you can see this. So someone is trying to hack into our system. This is a classical example of trying to apply SQL injection, which we may probably handle a bit more gracefully, but we are enforcing integer here in the `product_id`. So it stops with PHP `TypeError`. So it's not even Laravel, it's `TypeError` from PHP. So yeah, this is just one practical example. But basically in Bugsnag or Sentry or whatever is the tool, you see all the details about specific exception which helps you to not spend time reproducing that locally and it helps you to fix the bugs much faster. So we're paying currently $35 from what I remember per month for Bugsnag, and it pays off massively.

So this is all about exceptions and errors in PHP. And by the way, do you know the difference between PHP errors and Laravel exceptions? This is one of the topics we discuss in our separate course on Laravel Daily. So there's a course Handling Exceptions and Errors, recently updated to Laravel 12, and one of the lessons is about exceptions versus PHP errors. So if you're interested I will link that course in the description below.

And the final tip, probably useful for bigger projects, is to offload the logging to external tool altogether. So one of the most popular solutions for that is called Papertrail, which is actually present in the Laravel docs. So if you go to logging documentation and see the list of channels, one of the channels is called Papertrail specifically for this tool. It's not channel, it's actually drivers. And by the way, I advise you to read all the docs about logging. A lot of interesting details here about other drivers and various things you can configure. So Papertrail is one of the examples, but also there are other external tools like Loggly. I've googled also LogDNA, which now is renamed to Mesmo. Personally, we haven't used it in our team because maybe our projects are not that big. So, just read about those external tools if you have the need for that.

So, yeah, that's all I wanted to tell you about Laravel log. Which tip is new for you and which is your favorite? Let's discuss in the comments below. That's it for this time and see you guys in other videos!

---
