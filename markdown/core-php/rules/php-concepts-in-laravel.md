# PHP Concepts in Laravel

I've been building in Laravel and PHP for just over three years now and I'm still learning how to, uh, perfect my workflow in the sense that, uh, JavaScript, TypeScript has a ton of tooling in that world of how you want to maybe modify, uh, keep things up to date or even format things. And doing that in PHP is, is a little different.

Before we get back into the video, I want to give a shout out to the sponsor of the channel for this month. It's Bento. Now, Bento is an incredible service. To call it just a mail service, an email service is really an understatement because it's so much more. You can use it for transactional emails, for flow emails, like marketing emails, but it also has a incredible amount of other products of other options that you can use to really make your app great to make your product even better. And the founder and the support for Bento is absolutely topnotch. Uh Jesse, the founder of Bento, is someone who truly cares about making things, about creating things, about making a great product. He's been doing it for a while. And so, thank you so much for Bento for sponsoring this channel this month. Let's get back into it.

But one of my good friends and co-workers, Nuno Maduro, released this video, uh, which is a talk from his Laracon India talk talking about modern PHP in 2025 and tools that you need to know. And this whole video, it's only 30 minutes. This is, it's this talk from Laracon India. It's fantastic. But I was there live. I got to listen to it. I got to see it. And frankly, I learned a lot. And so I put it into practice, the things that I wanted to make my app, and my, in my case, all my apps, my starter kits that starts off most of my applications. I wanted to make it better. And so I did just that.

So I'm going to create a new Laravel application using my starter kit, which is, uh, the dash using parameter `josher/fision`, and this does a couple of things behind the scenes, but really I want to get into the tooling behind it. How am I using `rector/rector` PHP? How am I using Pint or `pint` to lint to format my PHP files? And then how am I using Prettier to do Blade in my editors? And, and, and basically how do I format Blade within my editors and how am I doing all of this within my specific editor which I'm using Zed and I've been using for a couple of months. I still can open up VS Code and nothing's going to change because I still have the extensions there and everything works how you would expect, but I've modified this specifically to work within Zed, Zed editor, to work with `phpactor` instead of PHP Intelephense. That's a interesting change, but I'll show you why.

And I did all of this mostly just so I could create a new starter kit, create a new Laravel application using my starter kit, and then start building without having to worry about, okay, is this formatted the right way? Am I using, uh, the, the proper PHP syntax? Am I missing any types and everything that kind of goes along with that? So, why don't we open this up? We'll open up the, uh, `fision` demo that we just created and we'll go ahead and go through this kind of piece by piece. Right out the gate, it says PHPStan detected and that's something that I'm using that I kind of got a hint from Nuno and something that I'm basically learning PHP better because of these modern tools. So, it's something that I want to implore you. How can you use something like PHPStan, um, `phpactor` or PHP Rector I should say, um, as well as something like Pint to be able to do all of these things behind the scenes and know how to think about, okay, am I doing things the proper way? Yes, I want to enable the PHPStan extension, it's indexing my workspace, you can see here about 50%, but we'll dive into the things that I learned from Nuno's talk again, make sure you watch it, it's fantastic.

But this just shows how I implemented that. How am I using the tools that PHP has today? It's not just a, a language that you have to kind of like bear through and just figure things out as they break. There are so many tools that are available. And so the first thing I want to take a look at is Rector. So Rector, if you don't know, basically allows you to say, okay, hey, here's this particular old way of doing something in PHP. And then it, you can tell it I want to format that. I want to change it. I want to do this old way of doing something and then make it better, make it more modern. And most of the times it's, it's new PHP features that allow you to do something that you didn't have the capability to do before. And so this is just a basic `rector.php` config. Uh, most of this stuff is stuff that Nuno had talked about. Basically saying, okay, any kind of dead code.

```php
<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\Set\ValueObject\SetList;

return RectorConfig::configure()
    ->withSets([
        SetList::DEAD_CODE,
        SetList::EARLY_RETURN,
        SetList::TYPE_COVERAGE,
    ]);

```

And his whole talk goes through each one of these examples in detail. So, I'm going to leave that up to him so that way this video, one, isn't too long, but two, you get a little glimpse of what that talk is about because this shows, let's say, like an early return. You want to make sure you have early returns. You want to make sure you have strict booleans. You want to make sure you have types. This is very much something like a Biome would be within the JavaScript world, saying I want my PHP code to look a certain way and Rector is going to help me format it to look that way or refactor it to make it look that way. So Rector is one piece of the puzzle.

Next piece of the puzzle is going to be Pint or `pint`, and this is basically, um, just saying I want to format PHP in a certain way. Now, this comes in pre-installed with all Laravel applications where you can run, uh, the `vendor/bin/pint` command, but I have everything set up so I can run one command to do everything that I need, both run tests, refactor, and format. And so, that's all done within this. We'll do the `composer.json`.

```json
{
    "scripts": {
        "test": [
            "@pest",
            "@phpstan"
        ],
        "fix": [
            "pint",
            "rector"
        ]
    }
}

```

And so I have this command here, uh, that is a test command. And the test command is going to test for typos, it's using, uh, `pestphp` also created by Nuno. He's great at these tooling things. Um, it's testing all units, it's linting it, it's testing the types and then it's refactoring using, using PHP Rector and then so mostly then the next step that I do is so test is basically checking all those things and then the next thing is fixing it. So, `composer run fix` which allows you to test the types, refactor and then fix it using `lint-fix` and `pint`. And really, those are the two commands that I, I've, I've kind of set up. Um, of course, we can lint it as well. But there, there's a couple of other things that I've kind of set up just to have easier commands for most of my applications, but those two commands are going to be the two that I kind of look at. Testing everything. And this is going to not fix things, it's going to not change thing. It's going to tell you, tell me when something is, is out of place or different. And then I'm going to have the fix. And usually most of the time I actually just run fix and then go from there. Uh, but this works great to be able to say this is exactly the way I want my Laravel applications to work.

The next step that I have is I have, um, in my `package.json` I use Prettier. And so this is another kind of one of those commands that the `composer dev` is actually calling the `npm run lint:fix`. And so that's using Prettier to write and fix all of my, not JavaScript files, all of my Blade files because I'm using this Prettier plugin for Blade. And so if we were to go into Prettier right here, we're using the `prettier-plugin-blade` and the `prettier-plugin-tailwindcss`. And we're formatting `blade.php`. PHP with Blade. And so the cool thing is, is if I have, um, a view and in this case I have this is a, uh, Laravel Folio which is the page-based structure as well as Laravel Volt single file, uh, Livewire components. So this uses, uh, I don't get the necessarily type hints and safety within PHP. Um, well I do within my editor, but I don't necessarily get, let's say, PHP Rector or `phpactor` and all that, or a Rector I would say, uh, within a PHPStan within this PHP block. But since I have Zed set up to be able to format this based off PHP as well, because it is set up to be PHP, we do have the ability of like these type hints of, of saying like okay I want the `User` class and then I want, um, you know, the `create()` method out of that so that I can have them create specifically like, there, there's the type safe or type hints from PHP that we get because Zed is reading this as a PHP file.

```blade
<?php

use App\Models\User;
use function Livewire\Volt\{state};

state(['name' => '']);

$save = function () {
    User::create(['name' => $this->name]);
};

?>

<div>
    <input type="text" wire:model="name">
    <button wire:click="save">Save</button>
</div>

```

But then the neat part is if I wanted to change something down here and save it, you could see here that it formatted that, right? Uh, let me mix things up here. I'm going to press `Cmd` + `S` to save. And bam, it saves it. Of course, it takes a little bit because it is running, uh, Prettier behind the scene. So what's happening is it is running, I can even open up our settings command. So what's happening right here is it is running the Prettier path. So anytime we are saving PHP files, um, and it's going to throw a little error if we're saving PHP files that don't have the Blade, but it's a small thing. Uh, so anytime we're running PHP files, we're going to format them using the `npx prettier` command. And so that way we know that if this is a Blade file that I want to format this with Prettier even if I'm using Livewire or Volt, for example.

Next is PHPStan and this is one, uh, that basically this is the, I would say, linter in a lot of ways, uh, and making sure that your PHP code is up to date in the sense that you want to make sure that you have a specific, and this is using Larastan behind the scenes. Again, Nuno's talk is a great guideline, a great resource to say what all these do to great depths, but PHPStan makes sure where Rector kind of formats that or reformats that and refactors it. PHPStan lets you know if it is actually, you know, proper PHP, does it have types? Does it have, um, like is it, is it properly, uh, written? Is it static analysis? So, does it do the things that it says it's going to do? And so, um, that is using, uh, Larastan behind the scenes to have some great defaults out of the box. Um, so that you can definitely check if you would like that. But with Pint, with Pest which is spelling, and with PHPStan and Rector, I have some great things. And PHPStan allows me also to say I want to have strict types across all PHP files. So if a new PHP file is created, let's go ahead and let's do that. So let me say, um, if we have `app`, um, and let's do maybe, uh, let's do `Models` and, and let me go ahead and create a new model. So we'll go `php artisan make:model ToDo`. All right. And in the `ToDo` migration we want a `$table->string('title')` and we'll call this a title. And then we'll just go ahead and do that, that, and then the new model you can see here that we don't have strict types for this. So because that `declare(strict_types=1);` is not set, um, this file itself does not need strict types. So what do we do? We can run, we can run `composer run test`. What is this going to do? It's going to run all of those things and oh, we get a typo event. So let's see. We can see here that `create_todos_table` is a, is a typo. We can ignore that specifically or we can just bypass it altogether. And I can go ahead and in my `pest.json`, I'm going to say let's go ahead and add a new word. And I'm going to have this be `todos`. Again, this is great to be able to say, did you make, did you want to actually have that word? It's going to check all of my files, and that's one of the things that Pest does for me. So now, if I was to go ahead and run that same thing again, `composer run test`, no misspellings were found. Great. Um, and then look, it, we have no misspellings found. Now, it's running actually the test. The tests work except we have style issues. Hm. Okay. So, we have `final class`, `declare(strict_types=1);`, things that are failing. And this is, I believe this would be using a PHPStan to like run all of those tests, those static analysis tests. So we can fix it. You can see here that if I was to go into that `ToDo` model, it's just a blank thing, but it doesn't have `final class`, doesn't have `declare(strict_types=1);`, things that I've set that I want to make sure all of my PHP files have. So if I was to run `composer run fix`, all of a sudden it's going to do those things for me. It's going to make those changes. Rector is going to run. And now all of a sudden in this, uh, file. Let's go ahead and see. Maybe I need to, yeah, it's cause I had it open. So now we have `declare(strict_types=1);`. We have a `final class`.

```php
<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class ToDo extends Model
{
    //
}

```

All these things that are mostly just making sure that I don't shoot myself in the foot later on. Again, stuff like this, modern PHP tooling is, is helping me learn how to write PHP better. I didn't necessarily knew I needed these, but the few times that I have needed them have been extremely helpful in the sense that there's so many times when I'm writing code or maybe I'm having Claude write some code for me and it just doesn't work the way I thought it did and it's so hard to find maybe where is it failing. But these guidelines, I would say even especially more for AI-generated code. So if you are using AI-generated code, stuff like this probably helps more than if you were writing it by hand. It helps to be able to say, do I have these guard rails, these guidelines around my application so that when I do write code, it is the way I want. And having these modern toolings to both find it and then fix it is extremely helpful. Again, with everything that we kind of talked about, it's helped me learn how to write better PHP code, but more appreciate the tooling that PHP provides to be able to say, do I have any misspellings in my app? Do I, is it formatted the right way? And now I can use Prettier with all my Blade files, but then also Pint within all my PHP files, but then is it actually written the way a proper PHP dev would write this?

And let's say you didn't want to take my starter kit, copy everything out of it, or even watch Nuno's video and find all the little features and all the little configuration files and make sure that you do it exactly that way. Well, Nuno created this essentials, this `laravel/essentials`, and this was actually the starter or the, the backbone behind most of the changes that I made in my starter kit, which is just giving you better defaults for your Laravel application. Strict models, eager loaded relationships, immutable dates. There's more than I even talked about. I really talked about the PHP tooling side of things like within `test` and `fix` to make sure those refactors are, are up to standards. But this does even more. And I, and this is kind of what started my path to make all of these changes to my starter kit, to make all these changes to learning what PHP tooling can actually provide because there's so much that I think allows you to find these great starting points in order to build your application, again, to have those guard rails so that you don't have to worry about if something is going to break down the line. Uh, strict models, auto-eager loading, unguarded models, force HTTPS, uh, Artisan commands like `make:action`, which is something that I found very useful, being able to have those Pint and Rector commands. And again, I changed some of this to be able to fit what I wanted to have all the, uh, Pint as well as, um, you know, linting as well as spellchecking all in one command. But all this is a great starting point. And really, if I wasn't using my starter kit, I would install this into every application that I build because I think it gives those defaults. Again, maybe not for everyone, but these defaults are great to say, I have these guardrails in place so that AI or that myself cannot write bad code, or when I do, I'm alerted to it. So again, if you don't use anything in my starter kit, or if you even, you don't watch the full, uh, video from Nuno's Laracon India talk, I would check out Laravel Essentials because it really is a great starting point.

Now, back to the video. Most of us can do it for me or at least tell me when something is wrong. And that's really what it comes down to. Being able to have those guard rails around your application to make the best applications that you can so that you don't shoot yourself in the foot, so that you don't, uh, stumble along the way to allow you to keep building and to keep creating.

---

## PHP Loop Performance: `for` vs `foreach` with `range()`

Hello guys, today let's talk about PHP and not that much about Laravel. I saw quite a good tip by Cosme Escobedo—I hope I pronounced it correctly—it's about `for` loops and `foreach` and `range()` in PHP. This is not about Laravel, it's about PHP. A small tip that you can replace `for` loop with `foreach` and `range()`.

And why would you do that? Because sometimes you make off-by-one mistakes. What does it mean? For example, you may forget that this is actually from `0` to `9` and not `10`:

```php
for ($i = 0; $i < 10; $i++) {
    // ...
}
```

You may mix the sign here, for example, less or equal, so this is kind of not 100% readable, because in reality, it's not from `0` to `10`, it's from `0` to `9`.

So to avoid that, potentially more readable is this `foreach` `range()`, which is exactly what it says: from `0` to `9`:

```php
foreach (range(0, 9) as $i) {
    // ...
}
```

So the code is not shorter or anything, it's just easier to read. So that was the tip, and it was liked a lot with a lot of retweets. I retweeted that as well.

But there's a catch, and the catch is in performance. So I tried to measure both `for` and `foreach` `range()`. And by the way, did you know that in latest Laravel versions, from 9.34 from what I remember, there's a `Benchmark` function? I have a separate video on that one, I will show you that in the description below, will give you the link. But basically, you can have `Benchmark::dd()` and inside you may have an array of functions, callback functions, so you measure this one versus that one:

```php
use Illuminate\Support\Benchmark;

Benchmark::dd([
    'for loop' => function () {
        for ($i = 0; $i < 10000; $i++) {
            // ...
        }
    },
    'foreach range' => function () {
        foreach (range(0, 9999) as $i) {
            // ...
        }
    },
]);
```

And on the screen, you will see how much time it took. So I did exactly that, just a random example: so 10,000 iterations of this loop of `for` loop, and then 10,000 iterations of that loop. What is faster?

I launched that, and this is the result: `for` loop took 1 millisecond, `foreach` `range()` 24 milliseconds. Let's refresh it a few times just in case: 1 and 2, so that's probably something about caching, but okay, refresh: 1 and 5, 1 and 3, 1 and 3, 1 and 2.

Of course, the difference is not that visually felt because it's 1 millisecond versus 2 milliseconds, it's not in seconds. But generally, you need to understand that if you care about performance very much, you may find that `range()` is slower.

So this is the other kind of side of the coin that I wanted to show you: that the tip is cool and `range()` is more readable, but maybe slower in some cases, at least in my testing of this `Benchmark`. Maybe in your case, the results may be different with different logic inside. Or maybe share your experience: did you use `range()` in your projects and did it pay off? Was it easier to read or did it cause any performance problems? Share in the comments below!

That's it for this short video this time, and see you guys in other videos!

---
