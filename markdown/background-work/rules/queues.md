# Laravel Queues

Hello guys! In this video you will see the first free lesson from my upcoming new course about queues in Laravel. I wanted to publish this for free so you would understand just the basic concepts: what is a queue, what is a job, how to send an email in a queue with `database` driver for example. And if you want full course, I will announce when it's actually released here on this channel, so subscribe to the channel and follow the news. Or you can go to laraveldaily.teachable.com and subscribe for a yearly membership where you get all current 19 courses and the queue course, which is coming in probably July, realistically, or end of June at best case scenario. But you can, as I say, subscribe to yearly membership and get current courses, queue course, and everything I will release in 2021. Now hear me talking about queue basics: what is queue, why do you need that, and how to use it. Let's go!

Welcome to the course, and we begin talking about Laravel queues from classical simple example: sending an email. Why would you need queues? Because sending the email takes time. And if, for example, after registration you need to send emails to administrators, this would fire several email notifications, and that would take around five seconds. And five seconds is too long to wait for the user.

So imagine the scenario: this is a typical Laravel Breeze project, and in the registration form in the `store()` method after creating the user, we have these two lines:

```php
<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\RegisteredUsersNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;

class RegisteredUserController extends Controller
{
    public function store(Request $request)
    {
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => bcrypt($request->password),
        ]);

        $admins = User::where('is_admin', 1)->get();
        Notification::send($admins, new RegisteredUsersNotification($user));

        return redirect()->route('dashboard');
    }
}
```

So we get all the administrator users and then send notifications to them. Pretty typical scenario. `RegisteredUsersNotification` is just a Laravel notification class where we pass the user and inform the administrators about new user that has been registered.

So if we don't use any queues, it will wait for emails to be sent for five seconds or so, and only then redirect user to their dashboard. Let's take a look: if we fill that form—I use Fake Filler Chrome extension—and we register, I won't pause this video, just calculate the time how much it will take. I click: one, two, three, four, five... around five seconds! Because of what? Because we need to send three emails. I'm using Mailtrap service to catch those emails, so to send these three emails to notify the admins, it takes five seconds.

Wouldn't it be cool that email would be sent somewhere separately in the background while the user would be redirected immediately? So that's why we need queues. Queue mechanism is the system that takes all the jobs into a queue, like in a shop people standing in the queue. It would be the same in Laravel's system: jobs standing in the queue. So sending an email with notification could be considered a job.

Where that queue is depends on the driver that you use. There are a few drivers that Laravel supports, and we will start our example with simple `database` driver, so all the jobs will become table rows in our database, and then we'll process them one by one. In the queue's official documentation, there's a section about drivers, and `database` driver requires these two commands, so we will launch them: `php artisan queue:table`. It would create the migration for `jobs` table, so we'll launch that one: migration created successfully. And then we'll run `php artisan migrate`.

And let's take a look at the database. Here's our database where we have a table called `jobs`. For now it's empty, but now let me fill it in with the job of those email sending. So we will change this one from `sync`, from immediate launch, to the queue. All we need to do here is change the notification class. So Laravel has a feature to add some classes into the queue really easily, like email notifications. You can already see that there is a `ShouldQueue` added by default when I create a notification class with artisan command `php artisan make:notification`, and also use `Queueable` here. So all we need to do to enable that to be put into queue is `implements ShouldQueue`. That's it! So nothing more to change in the class itself:

```php
<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RegisteredUsersNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public User $user)
    {
    }

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->line('A new user has registered: ' . $this->user->name)
            ->action('View User', url('/users/' . $this->user->id));
    }
}
```

Now we need to enable the driver of `database`, and for that we go to `config/queue.php` file, and here we have default queue connection, and by default it is `sync`, which means no queue. And then there are several connections available: `database`, `beanstalkd`, and `sqs`, and `redis`. And we will talk about those later in the course, but for now let's enable the `database`. And to enable that, we could change that here or in `.env` file. I just copy here and in `.env` I will add a new variable:

```env
QUEUE_CONNECTION=database
```

Or as I said, you could change it here for example:

```php
<?php

return [

    'default' => env('QUEUE_CONNECTION', 'database'),

];
```

And now let's try to register. I use Fake Filler again, click register, and see: it is redirected immediately without any delay!

And now let's take a look at our database table, database table `jobs`. It was empty. I refresh, and here we have three jobs, one for each email sending. We will talk about what's inside of the job later in the course. For now you can just take a look: on the right hand side, you can see all the value. It's quite a big structure called `payload` with all the details about that job that it should process, `RegisteredUsersNotification` class, and more parameters here. Also there are parameters for timestamps, where the job is available or created or reserved, or how many `attempts` it will be.

And now, how to process that job from the server? You need to have so-called workers. So there are basically three concepts, trinity of concepts that you need to know about queues: there's a job that goes into queue, which is processed by worker. So three things: job, queue, and worker.

So for now, we created a job in the form of Laravel notification, we have put that into queue when we did `ShouldQueue`, and now we need to start a worker which should process that job. Or in fact, it would process all the jobs that are in the database table at the moment. To do that from the terminal, we launch `php artisan queue:work`. We launch that, and as you can see: processing, processed, processing, processed... so start and finished.

And now if we refresh our table, refresh, it's empty again! So all the jobs are processed. And if we look at our mail, we have three new emails that was from another testing in the background, so three new emails. And this is how we processed the queue.

And that `queue:work` would work in the background for unlimited amount of time until we suspend that from terminal or just restart the server or whatever. It would be listening for jobs to appear, more and more jobs, and it would be processed by queue worker. And there will be a separate section and a few lessons around configuring the workers, because that's also the core concept of queues: you need to have enough workers if you have enough jobs, especially for bigger systems, to process that quicker.

But in this example, you basically saw everything around queues, the core concepts again: job, queue, and worker.

And finally, in this lesson I will mention two more benefits of using queues. One benefit is that you can scale it on a separate server, so you can launch the jobs on totally separate queue server or even a few servers, so scale it totally separately without loading your main server, main application server. And also queue mechanism is really good for retrying the jobs. So what if that email notification sending is failing for external service failure or network connection or some parameter missing or just 500 error in your application? Whatever, it is really easy to configure the amount of retries, or retries until some certain period, or process the failures. And I will show all of that later in the course.

But basically, queue mechanism, the whole system, is really convenient to process separate background jobs while your main application takes care of the web interface and the main functionality. In the next lessons, we will take a look at a few more examples.

---

---

Hello guys! Now what you're about to see is another free lesson from my new course, Queues in Laravel. It will be probably the last free lesson that I will release on YouTube, and the topic is progress of batch of jobs.

So imagine you have a set of jobs—like 500 messages to send to someone—and you need to show the progress, like here on the screen. In this short video, I will touch only the back-end part, like how to get the progress of the batch. The implementation on the front end could be really, really different, from Vue.js, Livewire, sockets, and whatever, so that is outside of this video. But in this video, you will understand at least how to get the data about the batch and how to show it on the screen.

If you want the full course, you go to laraveldaily.teachable.com. Here it is. It costs $29 plus VAT if you are from European Union, or you can opt in for yearly membership and get all the 19 courses for $99 per year, plus everything upcoming in a year ahead. I have a lot of plans for new courses, like GraphQL, like React Native or Flutter (not decided yet), like API stuff. So if you want to get it all, go to yearly membership.

Now, let me get to the video about progress of the jobs.

In this lesson, let me try to display progress of a lot of jobs. So, for example, we have a batch of jobs which are like 500 jobs doing something, and you need to display the progress refreshing every second or every whatever time period you want. And there are multiple ways to do that. I will show you the most straightforward one with batches, because `Batch` object contains all that information—you just need to display that. And then on top of that, you can come up with your own variant of doing that. You can use Vue.js, Livewire, or sockets, or whatever you want. I will just show you the back-end part, and the front-end visual part—it's up to your imagination.

In this case, I've made an array of jobs of sending welcome message to everyone in the system except for the user themselves. So `SendWelcomeMessage` is a job which just creates a message record, and intentionally I added a `usleep()` here for 100,000 microseconds, which is 0.1 of a second. Actually, let's make it a little bit smaller, so 0.05 of a second for each job. So it's kind of like fake delay.

```php
<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendWelcomeMessage implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(): void
    {
        usleep(50000); // 0.05 seconds
    }
}

```

So in total, we have around 500 users in the database in my testing project, and we need to process 500 jobs, which is one batch.

Let's try and see what happens and how to view the progress. So when I register with a new user with Fake Filler Chrome extension, we register, and I redirect back to the dashboard with batch ID. And where do I get that batch ID from? When I launch the batch, dispatch that batch—it's not started yet, because the queue isn't started yet—I get the `Batch` object in return, and then I redirect to dashboard with `batch_id`:

```php
<?php

use App\Jobs\SendWelcomeMessage;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Route;

Route::post('/register', function () {
    $batch = Bus::batch([
        new SendWelcomeMessage(),
    ])->dispatch();

    return redirect()->route('dashboard', ['batch_id' => $batch->id]);
});

```

And what is `batch_id` in the database? If we refresh the `job_batches` table, we have one record with 547 jobs pending for now, nothing failed, and all of those are inside of the `jobs` table—so 547 rows as it should be.

Now if we start the queue—remember, one job is delayed for 0.5 or 0.05 of a second—we do:

```bash
php artisan queue:work

```

And we have processing, processed. And in the `job_batches` table, that number is being refreshed. So refresh, refresh... and on the page I did the refresh as well. So every two seconds, the refresh is happening with all the page with the same `batch_id`, and I get the `batch_id` progress here and show the percentage.

Again, it's a very simple implementation with just refreshing full page with plain JavaScript. You can do that with Vue.js, Livewire, sockets, or whatever, but on the back end you have access to all the `Batch` object, and let's take a look at the code.

So as you can see, 100%, and if I reach 100%, then the refresh doesn't happen anymore.

In the code, dashboard is referring to `DashboardController` with `index()` method, and here it is: if we have `batch_id` as a request parameter in the URL, we try to find that batch, and `Bus` facade helps us with that. So facades `Bus` here and `findBatch()`, and here we have full object with a lot of things inside of it:

```php
<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Bus;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $batch = null;

        if ($request->has('batch_id')) {
            $batch = Bus::findBatch($request->get('batch_id'));
        }

        return view('dashboard', compact('batch'));
    }
}

```

And in `dashboard.blade.php`, I have `@if` statements: so if the batch is not `null`, then we show those properties. And here are many properties: `processedJobs()`, this is a method; `$totalJobs` is a property; `progress()`, is a method. All of that is listed in the Laravel documentation of queues here, inspecting batches, and there are a lot of things that you can use, like pending jobs, failed jobs, finished, cancel, or cancelled.

```blade
@if ($batch)
    <div>Processed jobs: {{ $batch->processedJobs() }}</div>
    <div>Total jobs: {{ $batch->totalJobs }}</div>
    <div>Progress: {{ $batch->progress() }}%</div>
@endif

```

Use your imagination!

At the bottom, I've added a really, really simple JavaScript—again, no Vue.js or Livewire or anything like that, just simple plain JavaScript. I'm using Laravel Breeze as a starter kit, that's why I had to add a slot of scripts in the `app.blade.php`, in the main `app.blade.php`. And this is resolved by `<x-slot>`, and here I check if there is a batch and if it's not finished, then I just refresh the full page every two seconds. The parameter is the same, the `id` parameter of batch. So it's doing the same thing again: getting all the batch, passing into the dashboard, and showing the progress.

```blade
@if ($batch && ! $batch->finished())
    <x-slot name="scripts">
        <script>
            setTimeout(function () {
                window.location.href = "{{ route('dashboard', ['batch_id' => $batch->id]) }}";
            }, 2000);
        </script>
    </x-slot>
@endif

```

So this is probably the most simple way how you can do that. Again, you can do that with no refresh of the page depending on your situation—is there a button, is there a progress bar or something? So use your imagination, but on the back end you can have access to all the batch as object and use these methods and properties.

---

Hello guys. In this video, I want to show you an interesting example of Laravel queue jobs that are delayed with certain rules to play a bingo game with Telegram. So this is the game that I played with a bot that I created on Telegram, and I will focus in this video on the queue part, which is very interesting, and you may learn a thing or two how queue jobs may work. So it comes with Filament admin panel, and part of this project was generated by AI, I will admit. So I create a game on Filament admin panel, and these parameters are very important. First, how many seconds do people have on Telegram to join the game that will start, and then how many seconds for each bingo number to be drawn.

So we create the game. This is without the queue, and then when I start the game, look what happens in the code. On Filament, in the action, there's action to start the game. There's a service. Then it also sends the message to the Telegram, and I will show you that in a second, but the `start()` method of `GameLifecycleService` looks like this. Change the status of the game—that doesn't really matter what that does. What matters is this: `CompleteJoinPeriodJob`, which comes after 60 seconds, for example, and this is exactly the delay thing. So we delay that job, we dispatch that job, but after 60 seconds:

```php
<?php

namespace App\Services;

use App\Jobs\CompleteJoinPeriodJob;
use App\Models\Game;

class GameLifecycleService
{
    public function start(Game $game): void
    {
        $game->update(['status' => 'joining']);

        CompleteJoinPeriodJob::dispatch($game)
            ->delay(now()->addSeconds($game->join_period_seconds));
    }
}

```

On the server by Laravel Forge, I have a temporary domain on forge.com. In the commands or actually in the processes, I have this process which is `queue:work` with `database` driver, which is running successfully on Forge.

And now look what happens. We start the game, then I open my Telegram and Bingo Game Bot says a new bingo game has started, join within 60 seconds. And if I go to Bingo Game Bot, I can go `/join`, I think it's here, and no game accepting joins right now. That is probably an error. Let's try `/join` here. Does it work? Oh, yeah. I've done it in a wrong window. So, I join in the main chat, group chat of Telegram, and then personally I get this Bingo card in my personal conversation with that bot.

And then when those 60 seconds... and then there's another queue job. So, `CompleteJoinPeriodJob` dispatch, and then another `DrawNumberJob` here is dispatched automatically. And look what happens here. `DrawNumberJob`, we will probably get the numbers. Oh, it's already drawn. So, every 5 seconds we see a new number here, and then in the conversation with bot, I can go `/card`, and it will refresh the card with what numbers are drawn, and what numbers were correct with my Bingo card, and if I follow the rules. So, if I go one line or one column, then I can claim bingo. So, these are Telegram commands with this bot. Not valid yet, the game continues.

So, what happens every 5 seconds? This is another important part of queue job that I wanted to show. So, handle the job of drawing the number. So, it draws the number, sends it to Telegram, sends the message, stuff like that, and then self-dispatch. So, this is the thing: the same job is dispatching itself with delay of 5 seconds with `$game->fresh()`, which is refreshed from the database with new status. And then there are a few checks in the same `handle()` method. `draw_order` is 75. It means that all numbers have been drawn, no one claimed bingo, and then the game ends with return. So, no more dispatched jobs this way. This is kind of the condition of the end of this self-dispatching lifecycle:

```php
<?php

namespace App\Jobs;

use App\Models\Game;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class DrawNumberJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public Game $game) {}

    public function handle(): void
    {
        if ($this->game->draws()->count() >= 75) {
            $this->game->update(['status' => 'ended']);

            return;
        }

        // Logic to draw number and send Telegram message...

        self::dispatch($this->game->fresh())
            ->delay(now()->addSeconds($this->game->draw_interval_seconds));
    }
}

```

Unless someone claims bingo, let me try to do that again: `/bingo`. And this is not a queue job anymore. So, yeah, bingo! I did win, called bingo, and won a vertical line.

So, what happened in this case? It was a webhook of Telegram with some validation, and then whatever is the command—in this case it was `/bingo`, but there are private methods of `handleBingo()`, `handleJoin()`, handle everything—and `handleBingo()` then checks the database, some game details, and then starts the transaction with `lockForUpdate()`, and then update the bingo claim, which may or may not be correct. And at the end we have `GameLifecycleService::complete()`, which saves the result to leaderboard, and logs the events and stuff like that. So, this is outside of queue jobs:

```php
<?php

namespace App\Http\Controllers;

use App\Models\Game;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TelegramWebhookController extends Controller
{
    public function handle(Request $request)
    {
        // Telegram webhook validation...

        return DB::transaction(function () use ($game) {
            $game = Game::where('id', $game->id)->lockForUpdate()->first();

            // Process bingo claim...

            return response()->json(['status' => 'success']);
        });
    }
}

```

So, the main thing I wanted to show you in this video is how you can dispatch a queue job in Laravel with intervals. So, start some process, then dispatch the job in 60 seconds or whatever, and then that job, after 60 seconds, after it's done, it dispatches another job, which then self-dispatches in a loop every 5 seconds until some condition is met to stop self-dispatching.

So, I kind of like this example, that's why I wanted to show you this in this video because queue jobs with Laravel, it's kind of easy to dispatch. On the surface, it's a simple topic. You configure the queue, you launch the queue worker, and then you dispatch a job. But in this case, on real scenarios with various parameters of dispatching, it's much more interesting and much more tricky.

So, I hope you learn something from this video. And I actually have a course on Laravel Daily, "Queues in Laravel 12", which I will need to update when Laravel 13 comes out this week probably. But the queue logic will not change in Laravel 13. So, if you want to get more information about batching, chaining, and multiple queues and priority jobs and stuff like that, I can recommend my course, which I will link in the description below for premium members of Laravel Daily. And thank you for being a premium member and for supporting my work here on YouTube as well. That's it for this time and see you guys in other videos.

---
