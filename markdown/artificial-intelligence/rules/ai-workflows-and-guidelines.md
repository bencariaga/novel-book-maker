# AI Workflows and Custom Guidelines for Laravel

Hello guys. I've just published a new GitHub repository, **AI workflows for Laravel**, on Laravel Daily published for free on GitHub, and in this video, I want to show you an example step-by-step of what I do to prepare every new Laravel project to maximize the results of agentic prompting later. And this will be based on a real Upwork project, Telegram Bingo Bot, which I recently created with Laravel and Filament, and I've shot a premium video for premium Laravel Daily members, which is a 29-minute-worth step-by-step detailed guide, and in this video, I will show you the first 10 minutes of that so you would feel the pulse of what are the first steps I usually take for most of my Laravel projects.

If you want the full video, this is on laravel-daily.com. I thought not everything should be a full course. Sometimes longer videos will also be a premium member perk for people who want to support my mission to shoot more videos, so this is one of them.

So let's dive into my workflow for AI for Laravel projects. How do I make AI agents more successful in the beginning of the project? So how do I prepare boost guidelines, starter kits, and everything else? I have my own methodology, and this is, as I said, on GitHub, but in this video, I will show you step-by-step why I do certain things. It's not only about the _what_, but the _why_ and _how_ exactly.

Recently with that methodology, I was able to transform this Upwork project for a Telegram Bingo Bot developer with Laravel, Filament, and the Telegram API—to transform that to this, so I can show you that in action.

We create a game. We provide the ID of the Telegram chat and how to draw the numbers, then we go to Telegram and it should say that the new game has begun. Oh, no, actually I need to start the game here in Filament and then Telegram: _"New bingo game has started."_

So, this is a bot, and I think here in the group I need to type in `/join`, and then I am joined to the current bingo game, and then from the bot, I receive my bingo card, and then after 60 seconds, it will draw new numbers every 5 seconds. This is powered by Laravel Forge, so I have a separate Laravel VPS powered domain on forge.com with a queue in the background, and then on Telegram, I could see all the numbers drawn.

When I'm ready, I can go and do `/bingo`, or for example, if I type `/help`, there will probably be a list of available commands like leaderboards, like numbers, and other stuff. So, yeah, in the bingo game bot, every 5 seconds you see the number drawn, and there will be 75 numbers every 5 seconds because I've put that in Filament, and then at any point, I can do `/card` to see my card and which numbers are drawn. Then, if I have one line or one horizontal, vertical, or diagonal line, I can do `/bingo`, and then I would win the game, but in this case, not valid yet, and the game continues.

So, yeah, this was one-shotted by GPT-5.4 when I prepared the plan for it. So, I was able to launch Codex CLI or Codex app—I actually tested both—and then prompt for _"work on phase one,"_ _"work on phase two,"_ and so on, and there were just a few things at the end I had to tweak for validation, for Telegram returning `200` specifically for webhooks. So, a few things went off with the Telegram integration, but on the surface, overall, it actually worked in seven phases in roughly 1 hour of work.

And this was powered by the document that I called `project-phases.md`, where I prompt and all the details are here. In this video, I want to show you how to prepare that document. I've done that multiple times in the past in 2025 on my channels, but now I have an updated version with the latest Laravel Boost skills, guidelines, and the things that I noticed with the latest versions of LLMs.

So, let me show you what a structured phase document usually looks like for a project like this. We break the tasks down so the AI agent doesn't get overwhelmed.

```markdown
# Phase 1: Database Structure & Core Models

## Task

Create migrations, models, and factories for the Telegram Bingo Bot.

## Requirements

- `Game` model: `id`, `telegram_chat_id`, `status` (pending, active, completed), `drawn_numbers` (json), `timestamps`
- `Player` model: `id`, `game_id`, `telegram_user_id`, `card_data` (json), `has_won` (boolean), `timestamps`

## Commands

Run `php artisan migrate` after creating the files.
```

Let's go step-by-step. I will be reading that GitHub repository and will try to repeat it with you with a totally new Laravel project, so you understand how it actually works from the ground up.

If you get the project description—it may be from a client, it may be from yourself, or maybe partially AI-generated, who knows?—you need to transform it into a plan of action. But first, you need to create a new Laravel project because running `laravel new` requires you to choose the tech stack, the starter kit, or the general tech stack. Do you use Livewire, Vue, or React, or maybe it's an API project, or maybe you want Filament inside? You need to decide that just by reading the job description, and this is your developer expertise to choose the tech stack. This is point number one before `laravel new`.

Then, during `laravel new`, you should of course install Laravel Boost and enable skills and guidelines. So, this is exactly what I will do: `laravel new workflow`, then we choose which starter kit. In this case, this will be Laravel with Filament on top, so we choose a non-starter kit. This was my decision, and then install Laravel Boost, and then I will enable all the default skills and guidelines. This is the wizard for Boost, and the core Laravel team did a great job of preparing the defaults. I just don't want `pest` for this point. From editors, I always choose Claude Code and Codex. Those are the two that I use interchangeably, and then we run `npm` commands.

That's it for the installation. And while it's installing, we can go to Telegram and see if we won bingo yet. All 75 bingo numbers drawn, game ends in a draw! I haven't managed to be on time to claim bingo. But yeah, it works.

Now, back to the project after installation: I put the Markdown file with the project description somewhere. For example, this is my folder and file name, but you can change it to whatever you want. So, I open the project in VS Code and create a new folder `docs/`, and then inside of `docs/`, I create a new file `project-description.md`, which is empty by default.

Then I copy-paste the original job description with a title like this—it should be a Markdown title. And then from here, you may decide not to implement everything, which I actually did in this case. I shortened the project to not tackle high traffic because it's a separate optimization thing, no payment integration, therefore no payment status. Also, for technical requirements, I changed it from original Python and PostgreSQL to Laravel and Filament: Laravel, Filament, MySQL like this. Or maybe you can specify like Laravel 12, Filament 5, and MySQL 8, for example.

And then from here, I immediately initialize a Git repository and commit the first installation. Then, whenever something happens with an AI agent or you make manual changes, Git is still your final frontier to review the changes and roll back if needed. Commit message: `initial Laravel install`.

So, yeah, this is step number one—nothing really revolutionary or groundbreaking, kind of a boring installation, and then we move to step number two: the admin panel.

If your project needs an admin panel, for Laravel developers, I strongly recommend Filament, my personal favorite. I have a separate channel, Filament Daily, and filamentexamples.com, so I'm a big fan in general. But there is one important thing you need to know about Laravel Boost and Filament, and let me show you.

When you run `composer require filament/filament`, it will install the package, and then I will run `php artisan filament:install --panels`.

```bash
composer require filament/filament
php artisan filament:install --panels
```

Clear, and then `php artisan filament:install --panels`, as I mentioned, `admin` and no starring at the moment.

Filament is kind of installed, but Laravel Boost doesn't know about the guidelines of Filament yet. Third-party packages may publish their guidelines or skills, which may then be integrated into Laravel Boost guidelines. If you look at the currently generated `cloud.md` or `agents.md`, these guidelines are about default Laravel and some of the tech stack on top. Some of that is in skills now, but there are PHP rules, and there's no Filament block here yet. We need to enable that.

Filament is present in the tech stack, but if you search for that in `cloud.md`, it's not there. This is the general tip: after you install any third-party package, rerun `php artisan boost:install`, because then Boost checks for external packages that publish their guidelines. It's not `boost:update`. `boost:update` doesn't do the same thing. `boost:install` will discover new packages.

So, now I take Filament and I complete the same thing. Now you should see `filament/filament` guidelines. In `cloud.md`, that should be updated. Now we see Filament 28 times with its own Filament rules in the same `cloud.md` and `agents.md`.

For example, Boost might automatically register rules that remind the AI how Filament handles form schema generation:

```php
<?php

namespace App\Filament\Resources;

use App\Models\Game;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Forms\Form;
use Filament\Resources\Resource;

class GameResource extends Resource
{
    protected static ?string $model = Game::class;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('telegram_chat_id')
                    ->required()
                    ->numeric(),
                Select::make('status')
                    ->options([
                        'pending' => 'Pending',
                        'active' => 'Active',
                        'completed' => 'Completed',
                    ])
                    ->required(),
            ]);
    }
}
```

So, yeah, after installing Filament or any third-party package, if some packages include skills and guidelines, run `boost:install`.

And yeah, after this second step, again, commit the changes. So, we have some skills, we have Filament files, and commit message: `Filament installed`. Like this.

So, this is what I would call the core installation of the Laravel tech stack on top and the Filament admin panel. Then we go a bit further from the technical side into project management and shaping what we are actually going to create.

So, yeah, this is where I will stop the free version of the video around 10 minutes. If you want the full video with all seven steps, this is the link for my Laravel Daily premium members. Thank you for supporting my mission to keep shooting more tutorials about Laravel in this AI age!

From the premium version, you will find out what is the reason for those specific steps in that specific order. Also, what is the difference between user stories and project phases in my opinion, in my methodology. And also, you will see what happens when Laravel Boost `search-docs` fails unexpectedly in that video and what takes over to search for documentation.

So, yeah, the link will be in the description below. And also, the repository is free without any membership on GitHub, and the link to that will also be in the description below.

That's it for this time, and see you guys in other videos!

---

## Custom Guidelines for Laravel AI Workflows in 2026

Hello guys, some people ask me, do I add any custom guidelines for Laravel projects on top of default Laravel Boost guidelines and skills, and I used to do that all the time.

I have my own AI guidelines, which is on Laravel Daily here. This is the set of guidelines for PHP and Laravel, and also I have a separate Filament set of guidelines on Filament Examples. One of the tutorials is this.

But in 2026, something's changed. So I was using those guidelines in 2025 by copying them on top of Laravel Boost. So in the documentation of Boost, you can see adding custom guidelines:

```bash
# Copying custom guidelines into Boost directory structure
cp custom-guidelines.md .boost/guidelines/
```

I just copy Markdown files into `.boost/guidelines/`, and then they are generated in addition to `CLAUDE.md` or `AGENTS.md` in the same file. And to be honest, it's still working, but two things have changed.

First, the models themselves got much better. So I'm not sure if you noticed kind of the revolution over the Christmas break when a lot more people tried Opus in action. Also, Opus 4.6 and GPT-5.3 Codex, and even Sonnet and even GLM models got much better without any external guidelines on top.

And then the second thing: I kind of looked again more closely at the guidelines. I zoomed that in and I stopped caring that much about some of the stuff here.

For example: _"Generate enums always in the folder `app/Enums`."_ Yes, this is my personal preference, but does it really matter that much? I mean, I do still care about code quality, but many of those things are just personal preference and the guidelines which don't really affect the quality of production code. They affect the maintainability for the future, maybe.

Here is how a standard enum in `app/Enums` typically looks when adhering to those preferences:

```php
<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Pending = 'pending';
    case Processing = 'processing';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
}
```

But I decided to revisit those guidelines and retest them with the newest models with the thought that maybe those models internally got much better at doing most of the things that I prompt for themselves without my help. So maybe I don't even need those extra guidelines.

And here's what I tried. I vibe coded two projects specifically—vibe coded intentionally without even looking at the code.

So one of the projects is a small Filament project with three roles for a bakery like recipe and production. So nothing really fancy, and I did not use my guidelines. And this was the prompt—the plan for the project: user roles, recipe management, daily production plan. So quite a small project, all done in one prompt in six minutes by Claude Code US, but the code... and I decided to ask Claude Code to evaluate that.

So this was the prompt: _"The project was produced by AI agent. Compare the code against two guideline files and tell me which guidelines were missed potentially."_

And this is the result. This is the table with seven points, and a few of them critical.

So for example, things I told you like I don't care that much about is this example: unnecessary temporary `$url` variable. I mean, yeah, it could be optimized in the code and this is the result. But in a way, it's a false positive here, and the `$url` variable is easier to read outside than to have it inline inside with all the `match` structure. So things like that from my guidelines have low impact or sometimes even are false positives.

But some of the things are critical. So for example, without the guidelines, Claude Code did not generate smoke tests for Filament. This is in my Filament guidelines: the first rule, _MUST_ (in caps) generate Filament smoke tests. And partially it can be ensured by `CLAUDE.md` and Laravel Boost guidelines because tests are mentioned a lot of times in the `CLAUDE.md`, but there's no enforcement. So there's a skill for Pest testing, but in my case, I was enforcing the tests as part of my custom guidelines on top.

A basic Filament smoke test enforcing page accessibility might look like this:

```php
<?php

use App\Filament\Resources\RecipeResource;
use function Pest\Laravel\get;

it('can render the recipe resource list page', function () {
    get(RecipeResource::getUrl('index'))
        ->assertSuccessful();
});
```

Another high-impact thing is custom Blade with Tailwind, but no custom theme. So this page—this is a custom page with some CSS on top with Tailwind, and for that to work in Filament in latest versions, you need to have a custom theme, and this was again part of my Filament guidelines. If you create custom Blade with Tailwind, you need to create a custom theme for Filament specifically.

I actually ended up creating a separate package, `FilletCheck`, which runs after AI-generated code in my experiments, usually detecting the deprecated code. And one of the rules is actually in the Pro version specifically: if a custom theme is needed, which looks something like this, flag that the custom theme is needed in addition on top after Claude Code is done with the task.

But this is another example of guidelines that should be present. Also, user `enum` missing Filament interfaces with high severity of impact, because if you use enums, it's beneficial to use them deeper in all the project instead of just string values in other places.

Let's take a look at details that it found. So yeah, to show roles everywhere, it should have `HasLabel`, `HasColor`, and `HasIcon`. This is kind of a standard thing in Filament now:

```php
<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum UserRole: string implements HasLabel, HasColor, HasIcon
{
    case Admin = 'admin';
    case Manager = 'manager';
    case Customer = 'customer';

    public function getLabel(): ?string
    {
        return match ($this) {
            self::Admin => 'Administrator',
            self::Manager => 'Manager',
            self::Customer => 'Customer',
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Admin => 'danger',
            self::Manager => 'warning',
            self::Customer => 'success',
        };
    }

    public function getIcon(): ?string
    {
        return match ($this) {
            self::Admin => 'heroicon-m-shield-check',
            self::Manager => 'heroicon-m-briefcase',
            self::Customer => 'heroicon-m-user',
        };
    }
}
```

So this project was about Filament, and this kind of proved to me that at least a few of those Filament rules should be happening on top of Laravel Boost default `CLAUDE.md`.

And then my second experiment was a much bigger project, also with Filament, but with a Laravel front end on top to make a reservation or order in the restaurant. The project description was from Upwork with 12 phases. Pretty complex one. So Claude Code didn't one-shot it; it was 12 shots, one for each phase, in total like one hour of work.

And I decided to run the same prompt—this prompt: _"The project was produced by AI agent. Compare the code against those two guidelines."_

And this is again the table of things that were missed from the guidelines with severity high, medium, or minor.

So again, no Filament smoke tests—another proof that I do need to have that enforcement in the guidelines. And the same thing: `enum` missing `HasLabel`, `HasColor`. So Filament guidelines are definitely here to stay, at least some of them in the future.

But if we take a look at PHP Laravel guidelines, some of the things are really minor. For example, I prefer to use helper `auth()` helper instead of `Auth` facade. But it's just a personal preference. I don't care that much about it. And even Claude Code identifies that as minor.

```php
<?php

// Using the auth() helper instead of the Auth facade
$user = auth()->user();

// Rather than using:
// $user = \Illuminate\Support\Facades\Auth::user();
```

Similar thing: `query()->create()`. I like to use Eloquent `query()->create()` only in `select` statements, but on the other hand, it doesn't really affect anything to be worse. In fact, it's more chance for autocomplete if I want to write code on top, so again, minor impact.

```php
<?php

// Preferred explicit query builder initialization
$user = User::query()->create([
    'name' => 'John Doe',
    'email' => 'john@example.com',
]);
```

But this one again: missing tests for multiple features. So same for Filament, same for Laravel: I need to enforce the tests or be more specific in what tests to generate. And probably I will shoot a separate video on that after more experiments.

But yeah, if you don't enforce tests in `CLAUDE.md` generated or other guidelines file, the default Laravel Boost guidelines `CLAUDE.md` and `AGENTS.md` seem to be not strong enough enforcing the tests, and even within the tests, there are a few issues identified: hard-coded `enum` strings and missing some input.

Let's take a look at examples. So yeah, same thing with `enum` actually that we discussed a bit earlier. Instead of this, that should be `enum`. If that `enum` already exists, why not reuse it in all project, including tests?

```php
<?php

use App\Enums\OrderStatus;
use App\Models\Order;

// Bad practice: Hardcoding string instead of enum
// $order = Order::factory()->create(['status' => 'pending']);

// Good practice: Reusing existing enum in tests
$order = Order::factory()->create([
    'status' => OrderStatus::Pending,
]);
```

And this is also the test, but the tests don't ensure that the old input is present after validation errors. Also, I think this is pretty important.

So what I'm trying to say here is: some of the guidelines are important, some are not that much anymore. So for example, no tests, or flaky tests, or incomplete tests—this is really important, or anything that would cause something to not work at all, like custom theme missing for Filament case or something like that.

But I guess I would shorten the guidelines to avoid probably those minor things, or for example, obvious boilerplate comments. I don't even read those comments myself anymore that much. If those are AI generated, the code should be clear enough. This is kind of the classical approach.

So, I'll probably spend some time with more experiments and shorten my guidelines to the points that really are crucial and important, but wouldn't overwhelm the LLM and AI agent with unnecessary noise.

In fact, speaking about the noise, I'm not sure if you've seen on my other channel AI Coding Daily, I had this experiment: I deleted `CLAUDE.md` and tried to test if LLM works correctly after that. So I will link that video in the description below if you want to check it out.

And also I will put the links to the current guidelines version for Laravel and Filament that I showed in this video. Maybe you can take something from there, or maybe you can advise me on what should or should not be in those custom guidelines. We can discuss all of that as usual in the comments below.

That's it for this time, and see you guys in other videos!

---

## Laravel Project Setup and AI Skill Implementation

Hello guys, I've just published a new GitHub repository AI workflows for Laravel on Laravel Daily published for free on GitHub. And in this video, I want to show you an example step by step of what do I do to prepare every new Laravel project to maximize the results of agentic prompting later. And this will be based on a real Upwork project, Telegram Bingo bot, which I recently created with Laravel and Filament. And I've shot a premium video for premium Laravel Daily members which is 29 minutes worth step-by-step detailed guide. And in this video I will show you the first 10 minutes of that. So you would feel the pulse of what are the first steps I usually take for most of my Laravel projects. If you want the full video, this is on laravel-daily.com. I thought not everything should be a full course. Sometimes longer videos will also be as a premium member perk for people who want to support my mission to shoot more videos. So this is one of them. So let's dive into my workflow for AI for Laravel projects. How do I make AI agent more successful in the beginning of the project? So how do I prepare boost guidelines starter and everything else? I have my own methodology and this is as I said on GitHub but in this video I will show you step by step why I do certain things. It's not only about the what but the why and how exactly. So recently with that methodology I was able to transform this Upwork project for Telegram bingo bot developer with Laravel and Filament and Telegram API to transform that to this. So I can show you that in action. We create a game. We provide the ID of Telegram chat and how to draw the numbers. Then we go to Telegram and it should say that the new game has begun. Oh no, actually I need to start the game here in Filament and then the Telegram new bingo game has started. So this is a bot and I think here in the group I need to type in `/join` and then I am joined the current bingo game and then from the bot I receive my bingo card and then after 60 seconds it will draw new numbers every 5 seconds. This is powered by Laravel Forge. So I have separate Laravel VPS powered domain on forge.com with queue on the background and then on Telegram I could see all the numbers drawn and when I'm ready I can go and do `/bingo` or for example if I type `/help` there will be probably list of available commands like leaderboards like numbers and other stuff. So yeah, in the bingo game bot every 5 seconds you see the number drawn and there will be 75 numbers every 5 seconds because I've put that in Filament and then at any point I can do `/card` to see my card and which numbers are drawn and then if I have one line or one horizontal or vertical or diagonal line I can do `/bingo` and then I would win the game but in this case not valid yet and the game continues. So yeah, this was oneshotted by GPT 5.4 when I prepared the plan for it. So I was able to launch Codex CLI or Codex app. I actually tested both and then prompt for work on phase 1, work on phase 2 and so on. And there were just a few things at the end I had to tweak for validation for Telegram returning `200` specifically for webhooks. So a few things it went off with Telegram integration but on the surface overall it actually worked in seven phases in roughly one hour of work and this was powered by the document that I called `project-phases.md` and then a prompt and all the details are here. And in this video, I want to show you how to prepare that document. I've done that multiple times in the past in 2025 on my channels. But now I have updated version with the latest Laravel Boost skills guidelines and the things that I noticed with latest versions of LLMs. So let's go step by step and I will be reading that GitHub and we'll try to repeat it with you with totally new Laravel project so you would understand how it actually works from the ground up. So if you get the project description, it may be from client, it may be from yourself or maybe partially AI generated, who knows? You need to transform it into plan of actions. But first you need to create a new Laravel project because running `laravel new` requires to choose the tech stack, the starter kit or the general tech. So do you use Livewire, Vue or React or maybe it's API project or maybe you want Filament inside. So you need to decide that just by reading the job description and this is your developer expertise to choose the tech stack. This is kind of point number one before `laravel new`. Then during `laravel new` you should of course install Laravel Boost and enable skills and guidelines. So this is exactly what I will do. `laravel new workflow`. Then we choose which starter kit in this case this will be Laravel with Filament on top. So we choose non-starter kit. This was my decision. And then install Laravel Boost. And then I will enable all the default skills and guidelines. So this is the wizard for Boost and core. Laravel team did a great job of preparing the defaults. I just don't want Pest for this point. And from editors I always choose Claude Code and Codex. Those are the two that I use interchangeably. And then we run `npm` commands. That's it for the installation. And while it's installing, we can go to Telegram and see if we won bingo yet. All 75 bingo numbers drawn. Game ends in a draw. I haven't managed to be on time to claim bingo, but yeah, it works. Now, back to the project. After installation, I put the Markdown file with project description in somewhere. For example, this is my folder and file name, but you can change it to whatever you want. So, I open the project in VS Code and do new folder `docs`. And then inside of that `docs` I do new file `project-description.md` which is empty by default. And then I copy paste the original job description with title like this. It should be Markdown title. And then from here you may decide to not implement everything which I actually did. In this case I shortened the project to not tackle high traffic because it's a separate optimization thing. No payment integration, therefore no payment status. And also for technical requirements, I changed it from original Python and PostgreSQL to Laravel and Filament. Laravel Filament MySQL like this or maybe we can specify like Laravel 12, Filament 5 and MySQL 8 for example. And then from here I immediately initialize Git repository and commit the first installation. So then whenever something happens with AI agent or you make manual changes, Git is still your final frontier to review the changes and roll back if needed. So commit message `initial Laravel install`. So yeah, this is step number one. Nothing really revolutionary or groundbreaking kind of a boring installation. And then we move to step number two. Admin panel. If your project needs admin panel for Laravel developers, I do recommend strongly Filament. My personal favorite, I have a separate channel, Filament Daily and filamentexamples.com. So, I'm a big fan in general. But after Filament installation, there is one important thing you need to know about Laravel Boost and Filament. And let me show you. So, when you run `composer require filament/filament`, it will install the package. And then I will run `php artisan filament:install --panels`.

```php
<?php

// Example of how Laravel Boost guidelines help configure Filament resources
namespace App\Filament\Resources;

use App\Models\BingoGame;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class BingoGameResource extends Resource
{
    protected static ?string $model = BingoGame::class;

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('telegram_chat_id'),
                TextColumn::make('status'),
            ]);
    }
}
```

So clear and then `php artisan filament:install --panels` as I mentioned admin and no starring at the moment and Filament is kind of installed but Laravel Boost doesn't know about the guidelines of Filament so third party packages may publish their guidelines or skills which may be then integrated into Laravel Boost guidelines. So if you look at the currently generated `CLAUDE.md` or `AGENTS.md` these guidelines are about default Laravel and some of the tech stack on top some of that is in skills now but there are PHP rules but there's no Filament block here yet we need to enable that so Filament is present in the tech stack but if you search for that in the `CLAUDE.md` it's not there and this is the general tip after you install any third party package rerun `php artisan boost:install` because then Boost checks for external packages that publish their guidelines it's not `boost:update` `boost:update` doesn't do the same thing `boost:install` will discover new packages so then I take Filament and I complete the same thing and now you should see `filament/filament` guidelines and in `CLAUDE.md` that should be updated and now we see Filament 28 times with its own Filament rules in the same `CLAUDE.md` and `AGENTS.md`. So yeah after installing Filament or any third party package some packages may include skills and guidelines run `boost:install` and yeah after this second step again commit the changes. So we have some skills we have Filament files and commit message `Filament installed` like this. So this is what I would call the core installation of Laravel tech stack on top and Filament admin panel. Then we go a bit more further from technical side into project management and shaping what are we actually going to create. So yeah this is where I will stop the free version of this video around 10 minutes. If you want the full video with all the seven steps this is the link to my Laravel Daily for premium members. So thank you for supporting my mission to keep shooting more tutorials about Laravel in this AI age. So from premium version you will find out what is the reason for those specific steps in that specific order. Also what is the difference between user stories and project phases in my opinion in my methodology and also you will see what happens when Laravel Boost `search-docs` fails unexpectedly in that video and what takes over to search for documentation. So yeah the link will be in the description below and also the repository is free without any membership on GitHub and the link to that will be also in the description below. That's it for this time and see you guys in other videos.

---

## Implementing AI Skills for Laravel Project Audits

```php
<?php

namespace App\Filament\Resources;

use App\Models\BingoGame;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class BingoGameResource extends Resource
{
    protected static ?string $model = BingoGame::class;

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('telegram_chat_id'),
                TextColumn::make('status'),
            ]);
    }
}
```
