# Task Scheduling in Laravel

Hello guys, today let's talk about Laravel scheduler and some less known tricks from that and I will actually read the docs for you. Let me explain: I saw a tweet recently by Aniket about schedule class and `when()` function. Let's see if I can zoom that in a bit more. So personally I didn't know that you can schedule command for example `hourly()` and add a `when()` condition as a function, cool right?

```php
<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('reports:send')
    ->hourly()
    ->when(function () {
        return true;
    });
```

And then I thought maybe there are other things that I didn't know about scheduler about some parameters and additional functions, and I took a look at the docs of task scheduling and found quite a few gems for myself, so I decided to shoot a separate video for you guys as well. Maybe you will find out something new as well as I did myself.

So let's quickly go through those gems I found. First, for those of you who don't know, the underneath mechanism of scheduler is Cron job that you set up on your server which runs every minute. It executes the command `php artisan schedule:run` which checks everything that is in your schedule and which commands or which functions or which jobs need to be executed in that minute. So this is a typical example, for example schedule something `daily()`. It's now in Laravel 11 in the file `routes/console.php`—in older versions it used to be an `app/Console/Kernel.php` file—so this is kind of the basics majority of you probably know that.

Now let me go through those gems that I have mentioned in the beginning of this video. First, did you know that you can schedule not only jobs or Eloquent operations, but also shell commands `exec()` with operating system? Of course you need to be extremely careful with that, but there is a possibility.

```php
<?php

use Illuminate\Support\Facades\Schedule;

Schedule::exec('node /home/forge/script.js')->daily();
```

Next, did you know that you can define the days when to execute some command with schedule constants? So for example `hourly()`, but only on Sunday and Wednesday, and there are numbers of course, but the constants make it much more readable.

```php
<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('emails:send')
    ->hourly()
    ->days([Schedule::SUNDAY, Schedule::WEDNESDAY]);
```

Next feature is the same thing as Aniket showed in his tweet, but also it has the opposite. So you can schedule the command with `when()` function, but the opposite of that is `skip()` function, so inside you return `true` or `false` when to execute that command on which condition.

```php
<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('reports:send')
    ->daily()
    ->skip(function () {
        return true;
    });
```

Next thing I didn't know is maintenance mode. So by default those schedulers will not execute if the app is in maintenance mode, which is by `php artisan down` in case of some deployment or stuff like that. But maybe you do want that to happen. So for example sending the email may still happening even if the application is in maintenance mode. This is a cool method to enable that: `evenInMaintenanceMode()`.

```php
<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('emails:send')
    ->daily()
    ->evenInMaintenanceMode();
```

Next thing I did know about, but I still want to mention that in this video: in the latest Laravel version you can have sub-minute schedule tasks. So even though the underlying Cron job runs every minute, in schedule you can define it `everySecond()` or `everyTenSeconds()` or something like that.

```php
<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('ping:server')->everyTenSeconds();
```

And final thing, I didn't know that you can run the scheduler locally and you don't need to set up any Cron job locally. For that you can just, similarly to `queue:work`, you can execute `php artisan schedule:work` and it would run in the background as a Cron job.

So yeah, these are the quick gems about Laravel scheduler that I found in the docs. Another reason to actually well read the docs in full, because they contain a lot of gems and less known features.

Which ones were new to you? Let me know in the comments below! That's it for this time and see you guys in other videos!

---

## Practical Examples of Task Scheduling in Laravel

Hello guys, today I want to show you a few examples of task scheduling in Laravel. So for example if you want to have some Artisan command or even bash script command running every hour or every day or once per day or daily at 8 a.m. or something like that, I have a few examples of that gathered in my Laravel Examples project. And also we will base our video on the documentation of task scheduling on Laravel, and I will explain it step by step how it works and what are the options.

So the first example that you have seen on the screen is from Titan Laravel Version open source repository, and it is this: there is a file `app/Console/Kernel.php` which is provided by default Laravel, and inside of the `schedule()` function you do `$schedule->command()` and this represents your Artisan command or Artisan call to that command, and then you specify the time. So for example `hourly()` it's once per hour, so at something.00 minutes, or `dailyAt('08:00')` with time zone of New York.

```php
<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    protected function schedule(Schedule $schedule): void
    {
        $schedule->command('laravel-versions:fetch')->hourly();
        $schedule->command('laravel-versions:tweet-important-dates')
            ->dailyAt('08:00')
            ->timezone('America/New_York');
    }
}
```

And if we go to that repository and search for first Laravel version—so every repository in my Laravel Examples contains link to GitHub—and we search for fresh Laravel versions, we land on the command `fetch latest release numbers`. So this is a project of Laravel versions history and this is an Artisan command and `handle()` is launched once per hour. So if we have any new Laravel versions which are fetched from the GitHub—fetch version from GitHub is another private method that launches GitHub API—so we fetch Laravel versions once per hour. And also there is a tweet about important dates of Laravel versions, for example something is expiring or some version is not actively supported anymore, so there will be a tweet daily at 8 a.m. So this is how you can schedule your Artisan commands in the file `app/Console/Kernel.php`.

Now how does it work behind the scenes and how is it automatically launched every hour? If we take a look at the official documentation of task scheduling, majority of the page is about Artisan commands and how to write them. So `$schedule->command()` here, scheduling queue jobs, what you can schedule—so basically the syntax of that file of `app/Console/Kernel.php`, of this one. But down below in the documentation if we click on running the scheduler, here's the mechanism behind the scenes: so on your server you need to add a Cron job and Cron task which will be launched every minute. So these stars represent every minute, then `cd` to your project and run `php artisan schedule:run`.

```bash
* * * * * cd /path-to-your-project && php artisan schedule:run >> /dev/null 2>&1
```

So every minute you run that `schedule:run` command Artisan, which in itself checks that schedule and runs everything that fits the condition—whether it's hourly, so is it already an hour that we need to launch that one or this one—so checks all of those conditions and runs that Artisan command. So two steps if you want to run that scheduler: add that Cron job like this from the documentation, and then fill in `Console/Kernel.php` file, that's it.

And let's take a look at a few more examples of how other people schedule their tasks. So for example in OpenLitterMap project, which is open source again—I will link all of that in the show notes to GitHub—so `sitemap:generate`, it's just the Artisan command that generates the sitemap XML sitemap for Google sitemap for example.

```php
<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    protected function schedule(Schedule $schedule): void
    {
        $schedule->command('sitemap:generate')->daily();
    }
}
```

And the third example is much more complicated from OpenDoor.me open source project. Here's how many Artisan commands are scheduled with different options. So apart from Artisan calling the command, you can specify the full class of the command. So `GitHubOrganizationRepositories` class is actually here, it's also an Artisan command, but you specify the class in the command without even knowing how it is called in the terminal. So you can specify the class and you can even provide the parameters to that class like this: so you specify the array of parameters with `--hours`, `--unfinished`. Also you can specify keywords like `everyFiveMinutes()`, `twiceDaily()`, or `dailyAt()`. Also you can specify `onOneServer()`, specify environments where it should be launched, and you can read about all of that in the official documentation.

```php
<?php

namespace App\Console;

use App\Console\Commands\GitHubOrganizationRepositories;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    protected function schedule(Schedule $schedule): void
    {
        $schedule->command(GitHubOrganizationRepositories::class, [
            '--hours' => 2,
            '--unfinished' => true,
        ])
        ->everyFiveMinutes()
        ->onOneServer()
        ->environments(['production']);
    }
}
```

So if we scroll up a bit, running tasks on one server, it's one section of the documentation, and other syntax parameters are listed here. So I will link task scheduling documentation page also in the description below. And I have a few more examples, but it's enough for this video I guess. There are seven examples in LaravelExamples.com, so you can check them out. They are all about the file `app/Console/Kernel.php` and you can check which other Artisan commands are launched from other open source projects. That's it for this time, subscribe to the channel because I'm shooting videos daily now, and see you guys in other videos!
