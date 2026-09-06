# Preventing Destructive Artisan Commands in Laravel

## Preventing Destructive Artisan Commands in Laravel

Hello guys, have you ever encountered something like this in this meme? You're trying to `migrate:fresh` the local database, and then you realized your terminal window is connected to production database. And there are various ways to prevent that on database level and in `Laravel` level. If you are in production, `Laravel` will ask you to confirm whether you want to run that command. But in this video, I will show you new `Laravel` minor feature—it seems to be minor, which was released in `Laravel 11.9`—that will make it impossible to run some `Artisan` commands if you prevent them.

And this comes from Jason McCreary, creator of `Laravel Shift`, and he co-authored that with another active member of the community, Joel Clermont. And the idea is really well explained in the pull request, but this is one of the examples where the naming of the feature is actually different from the original pull request.

So let me demonstrate it in action here. I am in a new `Laravel` project, installed `Laravel 11.9`, and I've seeded 11 users—one user from default `Laravel` and then 10 more. And I want to run `php artisan migrate:fresh`. If I do that with these settings in `.env`, it will just execute on my local machine, wouldn't even ask for confirmation. And if we refresh the database, the users are gone, which is quite likely that you wanted to do exactly that if you're working on your local machine. But let's re-seed it again with testing user. We refresh, and we have one user from default `Laravel`, which comes from database seeders, `DatabaseSeeder`, this test user.

And now I will show you how `Laravel` will ask for your confirmation whether you want to run that command. This feature existed before `Laravel 11.9`, and this happens when your environment is production: `APP_ENV=production`. You change that in `.env` files, so you should do that on your live servers in production. And now if you're trying to run `php artisan migrate:fresh`, it will ask for your confirmation. Let me open that window like this: "Application in production. Are you sure you want to run this command?" And the default is "no". I remember in some version, `Laravel` made it like really visually striking so everyone would actually see that it is an important warning. But still, we are humans, and we often think like, "Oh okay, of course I want to run that command." And there's still a possibility that we choose "yes" and we still run that command, dropping the tables and dropping the users.

So to avoid that human error, what Jason suggested is prevent command from running either at all or on some condition—for example, only on production. So what you need to do in the `AppServiceProvider` of your `Laravel` application: you choose the command, you call the class of that command (for example, `FreshCommand`), and in a minute I will show you where to find those commands. And the method name is `prohibit()`. So we add that to the code, and this is the difference: so Jason suggested that the naming of `preventFromRunning()`, and then update Taylor suggested his own name of `prohibit()`. And there's also one function kind of to rule them all—I will get to that also in a minute.

```php
<?php

namespace App\Providers;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Console\Migrations\FreshCommand;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        FreshCommand::prohibit($this->app->isProduction());
    }
}
```

So if we do that, `FreshCommand::prohibit()`, and we're trying to run `migrate:fresh --seed` again, this will be a warning returned, and the command is even impossible to run, even if you want to confirm it. Also, you may add a `boolean` condition here—for example, prohibit only if `app()` is in production (`$this->app->isProduction()`). So it will prevent it from running in the production environment, but if we change `.env` back to `local` here and try to rerun, it would execute successfully. So this is where you would add a condition, and that will likely be what you would want to do in real-life scenarios.

Now let's see what that `DB::prohibitDestructiveCommands()` means. So let's actually put that code here: `DB::prohibitDestructiveCommands()` also in production, and we will see what commands are considered as destructive. Let's click that inside, let's close that down, and these four are exactly what are mentioned in this original pull request: `migrate:fresh`, `migrate:refresh`, `migrate:reset`, and `db:wipe`. So you can prohibit/prevent them all by doing just one line of code.

```php
<?php

namespace App\Providers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        DB::prohibitDestructiveCommands($this->app->isProduction());
    }
}
```

But generally, you can restrict any of your `Artisan` commands by adding a trait inside. So it's all based on trait called `Preventable` in the original version, but in Taylor's renamed version, if we go to `FreshCommand`, the trait is called `Prohibitable`. So you can add that trait to any of your custom `Artisan` commands and do the same thing with prevention.

```php
<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Console\Prohibitable;

class CustomDangerCommand extends Command
{
    use Prohibitable;

    protected $signature = 'app:custom-danger';

    public function handle(): void
    {
        if ($this->isProhibited()) {
            return;
        }

        //
    }
}
```

And generally, those `Artisan` commands from vendor could be found—the class names is `Illuminate\Database\Console`—and then inside, you have a lot of commands here. Many of them are safe to run, like `monitor`, like `dump` or `show`. And inside of migration folder, there's `MigrationMakeCommand` for `make:migration`. So those are safe and should not be prohibited. But Jason pointed those four specific commands that we should probably prevent if we want to avoid trouble.

And as you probably saw, a lot of people really loved that change. This is one of those examples—it happens every month or so, some minor version of `Laravel`, minor weekly release contains something that is pretty major, or maybe it's minor in terms of code, the amount of code that was written, but major in terms of impact on a lot of users of `Laravel`. So this is one of those great examples.

So thank you Joel and Jason again for this feature. What do you think about this one? Will you use it, or maybe you will find different usages—maybe with different condition or on different `Artisan` commands? Share your ideas in the comments below, and of course, subscribe to the channel to get news about `Laravel` newer version releases, features, and stuff like that. That's it for this time, and see you guys in other videos!
