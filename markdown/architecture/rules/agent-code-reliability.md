# Making Agent-Generated Code Reliable

Hello guys. I just came back from Laravel Live Denmark, and there was one question discussed from stage and in the hallway, which is: how do we make the code of our agent somewhat more reliable, testable, and deterministic instead of putting something like this in `AGENTS.md` or `CLAUDE.md` if we have our preference?

And one of the tools that was mentioned most often by everyone is architecture testing by Pest. And in this video, I want to show you exactly the example how to replace these rules which may be not called at all.

So, this is the main problem. If you put those guidelines in `AGENTS.md`, `CLAUDE.md`, or in your prompt, you are not guaranteed that the model, especially a weaker model, will call them all and will be deterministic. It's non-deterministic by default, but you can do something like `php artisan test` and ensure those things in automated tests with Pest with architecture testing. Let me show you that with examples.

---

## Enforcing Form Requests in Controllers

So, let me start with one of the rules: validation in form request classes. You want to enforce it. So, in controllers, you want to see something like this:

```php
<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePostRequest;

class PostController extends Controller
{
    public function store(StorePostRequest $request)
    {
        // ...
    }
}
```

Instead of something like this—`Illuminate\Http\Request` with HTTP request and then down below just `$request->validate()`:

```php
<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class PostController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required',
        ]);
    }
}
```

You want to avoid it and you want to offload the validation logic to form request classes. And now if I run the same `php artisan test`, one of the tests is actually preventing that. Or in fact, two test methods and assertions. Let me show you the code.

So, this is the code of such architectural test:

```php
<?php

arch('controllers')
    ->expect('App\Http\Controllers')
    ->not->toUse(['Illuminate\Http\Request', 'Illuminate\Support\Facades\Validator']);
```

Architectural test means that it prevents some kind of architectural decisions or, on the opposite, allows something to use only something, but this is basically readable in English language. In controllers in that namespace, you don't allow to use these things. So, no general `Illuminate\Http\Request`, only form request. Also, you would be able to do `Validator::make()` in controllers, but not with this test. So, those keywords are forbidden from usage in controllers.

And also, there's another test that kind of restricts the same thing, but from another angle—that controllers are allowed to use only those classes or only those namespaces:

```php
<?php

arch('controllers dependencies')
    ->expect('App\Http\Controllers')
    ->toOnlyUse([
        'App\Http\Requests',
        'App\Services',
        'App\Actions',
    ]);
```

Which means that if I use something outside of that, so for example, have `Illuminate\Http\Request` here, which is not in this array, then the test fails. And this rule actually covers more cases, so AI agent would not introduce something like repositories or other patterns, only actions or services, or for example, you want to restrict that to only services, for example, and then instruct the agent to use only services here.

So, it may be still in `CLAUDE.md` and `AGENTS.md`, nothing wrong with that, but kind of the last frontier, the automated deterministic test would not allow that to happen. And if the agent executes the automated test as the last step of verification, it would find out that the actions are restricted, and then would fix the code.

This is one of the main things with agents in general. So again, people at Laravel Live Denmark were asking me like how to prompt better, how to use agents better in a more efficient way, and verification layer is now kind of the top question: how to verify the code. And if you give the deterministic tools to AI agent, which is non-deterministic by default, then it would call the automations, CI/CD, linters, and all of that. And then the feedback from those tools, like Pest architecture test, would be the feedback for the agent whether it needs to fix something.

---

## Restricting Facades and Helpers in Services

Now, let me show you more examples what you can restrict and how. So, this is an interesting case. Imagine you have a service, and you want to restrict using facades, something like `Auth` facade, `Cache` facade, or something like that. You just don't want to allow something like this:

```php
<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

class UserService
{
    public function clear()
    {
        Cache::forget('users');
    }
}
```

So, then this test is exactly doing that, restricting any facade from Laravel framework:

```php
<?php

arch('services')
    ->expect('App\Services')
    ->not->toUse('Illuminate\Support\Facades');
```

So, this would be restricted. And if we run automated tests, as you can see, we have the third failed test in addition to previous two. So, facades are restricted.

But not only facades, if I change that to, for example, `cache()->forget('users')`, which is also a valid syntax, but with Laravel helper, then I don't need to use the class on top, then the test would still fail because using `cache` is also restricted like this:

```php
<?php

arch('services helpers')
    ->expect('App\Services')
    ->not->toUse(['cache', 'auth']);
```

It's a bit risky sometimes to not use something, so there may be some false positives. It depends on the scenario. In this demo, I wanted to show you the examples of what you can do, but please experiment in your projects with more details, and of course, read the docs, or ask your AI agents to read the docs of architectural testing.

---

## Strict Naming Conventions and Code Structure

Then also separate question is naming things. So, for example, there's a separate `tests/Arch/NamingTest.php` class with architectural test. So, we expect actions to have suffix `Action` at the end, which agents actually often miss because they name classes basically however they want, but also on top we have to be invokable:

```php
<?php

arch('actions')
    ->expect('App\Actions')
    ->toHaveSuffix('Action')
    ->toBeInvokable();
```

And then, for example, if we open the action class and change the `__invoke()` to, I don't know, `execute()`, for example:

```php
<?php

namespace App\Actions;

class CreateUserAction
{
    public function execute()
    {
        // ...
    }
}
```

Then if we launch tests again—and this time I focused on test suite architecture separately—we have four failed tests now because, well, action class is expected to be invokable, and `execute()` method is not the same.

And again, as you can see, there are more expectations, like `toBeFinal()`, `toBeReadOnly()`, `toExtend(FormRequest::class)`, and these are other methods from the same file:

```php
<?php

arch('strict structures')
    ->expect('App\Actions')->toBeFinal()
    ->expect('App\DTOs')->toBeReadOnly()
    ->expect('App\Http\Requests')->toExtend('Illuminate\Foundation\Http\FormRequest');
```

And this is not just about the naming—the file is called `NamingTest.php`—but for example, this makes all the jobs well queuable, `ShouldQueue`:

```php
<?php

arch('jobs')
    ->expect('App\Jobs')
    ->toImplement('Illuminate\Contracts\Queue\ShouldQueue');
```

Or for example, a strict rule that every model should have a factory to use trait `HasFactory`:

```php
<?php

arch('models')
    ->expect('App\Models')
    ->toUse('Illuminate\Database\Eloquent\Factories\HasFactory');
```

Or for example, the enum behavior to be string backed enums means that all the enums should be string and not integer like `1` or `2` values:

```php
<?php

arch('enums')
    ->expect('App\Enums')
    ->toBeStringBackedEnums();
```

So, that would fail the test. As you can see, this is the test failure: `TicketStatus` is about to be string backed enum, and it isn't.

---

## Code Hygiene & Architectural Presets

Another interesting separate file is called `HygieneTest.php`: expect no debug calls in `app/`, no `dd()`, no `dump()`, no `die()`, no `exit()`:

```php
<?php

arch('hygiene')
    ->expect(['dd', 'dump', 'ray', 'die', 'exit'])
    ->not->toBeUsed();
```

So, for example, if I put `dd($request->all())` anywhere here, whatever, and we will run the test, we have hygiene failure, no debug calls, expecting `app/` not to use `dd()`.

And also, no `env()` variables outside of config means that you should always use `config()` helper instead of `env()` function in controllers or elsewhere, so that the cache would work properly:

```php
<?php

arch('config hygiene')
    ->expect('env')
    ->not->toBeUsed()->outsideOf('config');
```

And of course, you can find more examples in the official documentation, so these are just a few more simple ones, but also `arch()->preset()` is interesting thing:

```php
<?php

arch()->preset()->laravel();
arch()->preset()->php();
arch()->preset()->security();
```

So, you can have presets of rules, which are these, and you can read about those, what do they actually mean, and what rules are inside in the docs. And also, there are a lot of methods for expectation: so `toHaveSuffix()`, `toHavePrefix()`, `toExtend()`, to do this, to do that. And you can of course read that as well, or you can instruct or give that URL to your AI agent, so it would create your architecture test with these or other rules.

---

## Final Thoughts & Community Feedback

And generally, when working with AI agents, and this is the tweet I posted recently, if your current codebase is strict with some patterns—like for example, if you use services, but don't use actions, if you use form requests everywhere—then the agent better models would analyze the current structure and would try to mimic to repeat the same patterns. So, you wouldn't need to force that in `AGENTS.md` or `CLAUDE.md`. The models are smart enough to analyze the current codebase.

But, still, even if that's the case, the deterministic tests, like architecture testing, is still better to have for a better good night sleep.

What do you guys think? Are you using architecture testing? Do you see any drawbacks that doesn't work well in your codebase? Let's discuss in the comments below or what other tools or strategies you use to ensure that your code is better, even if written by AI agent, at least how you verify the first draft or how you enforce the agents to verify it. Let's share our experiences in the comments below, as usual.

And finally, quick reminder, I have a newsletter, which I send every Thursday for many years to 6,000 subscribers at the moment with the industry news, so you don't need to follow stuff on Twitter or elsewhere what has been released, which new packages in Laravel and in third-party ecosystem. Subscribe to this free newsletter and get all the news every Thursday for free. The link will be in the description below.

That's it for this time and see you guys in other videos!

---
