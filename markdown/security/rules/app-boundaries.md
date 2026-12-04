# Application Security Boundaries

## Project authentication boundary

Novel Book Maker uses Laravel's token-based password-reset flow for every environment. Password-reset requests send an email containing a single-use token; the password is changed only through `Password::reset()` after that token is validated.

Do not add direct password replacement based on `APP_ENV`, `app()->isProduction()`, or another environment check. Environment flags must not turn a public route into an authentication bypass. Tests must verify that reset links are issued and that arbitrary password fields do not change an existing password.

Public authentication endpoints use Laravel route throttling. Login and registration allow 5 attempts per minute per route key, password-reset requests allow 3, and reset completion allows 5. Profile password changes must validate the current password, rotate the remember token, and invalidate other authenticated devices.

Authenticated routes use Laravel's session-authentication middleware so a password or credential hash change invalidates existing sessions. Password changes and password resets must rotate credentials and leave stale sessions unable to access protected routes.

Standalone novels are not owners of franchise records. Characters, settings, timelines, worldbuilding entities, and timeline events remain franchise-owned. Livewire and feature actions must reject franchise-record creation or attachment when the target novel has no franchise. Franchise-owned lookups must always stay within the novel's franchise; standalone attachment and mutation paths must not broaden to nullable-franchise records.

Project archive imports must validate nested records against explicit allowed keys before persistence. Relationship and ownership keys such as `novel_id` are server-owned and must never be accepted from archive payloads or passed through to mass-assignment operations. Revalidate at import commit so tampered preview state cannot bypass the boundary.

Storyline colors are CSS values and must be restricted to the supported hex format at Livewire and archive-validation boundaries before persistence. Validate again when rendering because legacy database values may predate the boundary. Do not interpolate arbitrary CSS or URL values into inline styles; tests should reject declaration and URL payloads while preserving legitimate hex colors.

Hello guys! Today, I want to talk about Laravel security. Quite often, I see this question online on Twitter and elsewhere: "Is Laravel secure?"

Laravel in itself isn't secure or not secure. It's similar to asking the question: "Is Laravel a fast or slow framework?" A framework in itself is not fast or slow—well, it is as fast as it can be and as secure as it can be, and it has a lot of security measures. But it's actually the developer's code that might make it insecure or slow!

Today, let's talk about examples of how developers may screw things up, basically, and make the application insecure. I have gathered some examples in this video, and let's go one by one.

---

## Escaping Data in Blade Templates

First example is escaping data in Blade. Basically, it's about the difference between this syntax:

```blade
{{ $text }}
```

and this syntax:

```blade
{!! $text !!}
```

One of them may be insecure! Let's take a look at an example because, quite often, when you look at the documentation and you read this, it's kind of written in a theoretical way, and you don't really understand specifically what could go wrong if you don't prevent the XSS (Cross-Site Scripting) attack.

So, for example, you want to show the variable of some text, and that variable is set, for example, in the controller—but it may come from the database:

```php
<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(): View
    {
        $text = '<b>Hello World!</b>';

        return view('profile', compact('text'));
    }
}
```

What is the difference between escaped text and non-escaped text in the browser?

The result of escaped text (`{{ $text }}`) shows the raw HTML tags as plain text. That syntax would be used if you want to actually show HTML or PHP code in a code snippet, for example, in a code highlighter.

```blade
{{-- Renders as plain text: <b>Hello World!</b> --}}
{{ $text }}
```

But if you want to actually execute that code, then you don't escape that, and that's why you use the `{!! $text !!}` syntax. Then it executes the HTML code, which makes the text bold:

```blade
{{-- Renders as bold text: Hello World! --}}
{!! $text !!}
```

This is all okay until you allow your users to modify that data! If that `$text` variable value comes from the database and if that database table may be managed by some user—like updating their own profile information or something like that—they may add malicious code here, for example, a `<script>` tag with an `alert()` or other malicious HTML code snippets:

```php
$text = "<script>alert('Hacked!');</script>";
```

Now let's refresh the page. We refresh, and that snippet is executed in JavaScript! Imagine what could go wrong if any person could inject any JavaScript on your page.

The main advice here is: **do not use the unescaped `{!! $var !!}` syntax if that variable may be controlled by a user**. Use this only in rare cases when you're absolutely in control of what's inside.

---

## Protecting Environment Files (`.env`)

Security issue number two is about protecting your `.env` files. Do not make them public!

There's even a tweet I found from 2018 about a Google search (which I will not reveal the exact link to for ethical reasons, but you can easily Google it yourself, actually). In Google, you may find database passwords of real websites because someone left a `.env` file in the `public/` folder of that website!

Of course, it depends on the web server configuration and what your public root folder is. It usually happens, I imagine, on shared hosting when developers are kind of forced to do some magic of linking the public folders to work together. It hasn't happened to me personally—I didn't even encounter this situation because, by default, the `.env` file in Laravel is on a higher level than the `public/` directory:

```text
my-laravel-app/
├── .env                 <-- Kept outside the web root
├── app/
├── config/
└── public/              <-- Only this folder should be exposed by the web server
    ├── index.php
    └── .htaccess
```

If you follow the default Laravel folder structure, default `.htaccess`, and default everything, it should not even come up as an issue. But if you play around with web server settings and make the root folder public, then `.env` also becomes public and Googleable!

It's not only about making it public; also, you should hide the `.env` file from basically everyone, including even your teammates. I mean, not everyone should know what the database password is for the live production server or any other settings. Some settings, for example, may include third-party credentials where someone could log in with those credentials and do some malicious stuff. Who knows?

Generally, you should protect your `.env` file like you protect any server with SSH access—only authorized people should get access to that live environment.

Locally, for everyone, there should be a local `.env` file with their own database credentials and everything, and there should also be an `.env.example` file. I have written an article a long time ago in 2016 (and then updated it in 2019) on the QuickAdminPanel blog about `.env.example` and what the difference is between `.env.example` and `.env`.

---

## The Danger of Using `request()->all()`

Next is the danger of using `request()->all()` or `$request->all()` when posting form data.

Basically, when you use `$request->all()` in your `store()` method or `update()` method, you don't filter which fields may come from the form:

```php
<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;

class UserController extends Controller
{
    public function update(Request $request, User $user): RedirectResponse
    {
        // DANGEROUS: Accepts any field passed in the HTTP request payload!
        $user->update($request->all());

        return redirect()->back();
    }
}
```

The form visual interface is client-side, so people could go into the browser developer console and change the HTML pretty easily to include fields that you didn't expect!

For example, if there is a field called `is_admin` in the database, and if it is set in the `$fillable` array in the Eloquent model:

```php
<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $fillable = [
        'name',
        'email',
        'password',
        'is_admin', // Mass-assignable!
    ];
}
```

Even if it's not present in the HTML form visually, someone may guess the field name, add an input element to the HTML, and submit it! You can change HTML elements in any form: you can change names of hidden parameters, add more hidden parameters, and stuff like that. Using `$request->all()` means that you accept all data that comes from that visual form.

Instead of using `$request->all()`, you should use, for example, a Form Request class for validation and then use `$request->validated()`:

```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
        ];
    }
}
```

```php
<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;

class UserController extends Controller
{
    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        // SAFE: Uses only validated fields defined in UpdateUserRequest
        $user->update($request->validated());

        return redirect()->back();
    }
}
```

Alternatively, specify the exact fields that you expect from the form with `$request->only()`, `$request->safe()`, or protect the fields from being maliciously used in other ways.

---

## Unsafe File Upload Methods

Next potential security issue comes from file uploads, and it is mentioned in the official documentation. It may become a security vulnerability if you use `$file->getClientOriginalName()` and `$file->getClientOriginalExtension()` for file uploads:

```php
<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;

class ProfileController extends Controller
{
    public function updateAvatar(Request $request): RedirectResponse
    {
        if ($request->hasFile('avatar')) {
            $file = $request->file('avatar');

            // UNSAFE: The original name and extension can be spoofed!
            $filename = $file->getClientOriginalName();
            $extension = $file->getClientOriginalExtension();

            $file->storeAs('avatars', $filename);
        }

        return redirect()->back();
    }
}
```

It works and it comes from Laravel, but let's read this sentence from the documentation:

> "Keep in mind that those methods are considered unsafe as the file name and extension may be tampered with by a malicious user."

Similar to changing HTML in the form and passing payload through, a hacker potentially could send a different file name and extension to bypass your security system or execute malicious code on your server.

Instead of those unsafe methods, you should use `$file->hashName()` and `$file->extension()`:

```php
<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;

class ProfileController extends Controller
{
    public function updateAvatar(Request $request): RedirectResponse
    {
        if ($request->hasFile('avatar')) {
            $file = $request->file('avatar');

            // SAFE: Uses a randomly generated hash name and safe guessed extension
            $path = $file->store('avatars'); 
            // Or explicitly: $filename = $file->hashName();
        }

        return redirect()->back();
    }
}
```

---

## Leaving Debug Mode Enabled in Production

Next potential security issue is leaving the debug mode turned on on a production server when you launch the project live.

It's right there in the documentation: `.env` contains `APP_DEBUG`, and in bold text: **"In your production environment, this value should be always false. Otherwise, you risk exposing sensitive configuration values."**

Again, it's not really clear to everyone what actually may happen, but let me explain. In the default `.env.example` in Laravel, `APP_DEBUG=true`:

```ini
APP_NAME=Laravel
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://localhost
```

When uploading and pushing the project to a live production server, you should always change that to `false`, change `APP_ENV=production`, and set your live `APP_URL`:

```ini
APP_NAME=Laravel
APP_ENV=production
APP_KEY=base64:...
APP_DEBUG=false
APP_URL=https://example.com
```

What happens if you don't do that and leave debug mode active on production?

Whenever any exception or error happens, an error page will be shown to any user of your application—any logged-in or guest user! That page contains a lot of sensitive details: parts of your source code, environmental variables, database connection parameters, secret keys, and execution stack traces.

That would be extremely useful for anyone who would want to compromise your website! Even the fact that the application is created with Laravel and shows the exact version number could point a potential hacker to a specific vulnerability in an older, unpatched Laravel release.

---

## CSRF Protection and Using Proper HTTP Verbs

Next potential security issue and vulnerability involves CSRF (Cross-Site Request Forgery) protection.

When you create a form in your Laravel project, you usually include the `@csrf` Blade directive:

```blade
<form method="POST" action="{{ route('tasks.store') }}">
    @csrf

    <input type="text" name="title" />
    <button type="submit">Save</button>
</form>
```

By default, Laravel handles this using middleware (`ValidateCsrfToken`). All `POST`, `PUT`, `PATCH`, and `DELETE` requests will fail with HTTP code `419` if they don't carry a valid CSRF token field. If you forgot this, your form wouldn't even work!

That is what Laravel automatically takes care of. But what it doesn't take care of is `GET` requests!

I see a security issue when developers do something like this—using `GET` requests for actions that modify data on the server:

```php
// DANGEROUS: Modifying database state via a GET request!
Route::get('/tasks/{id}/delete', [TaskController::class, 'destroy']);
```

If you use a `GET` request, no CSRF token is passed, and no CSRF protection is performed by Laravel!

What may happen then? CSRF protection generates a token unique to the current user's session that proves that the user is intentionally performing the action from your form. If there's no CSRF protection, anyone can trick an authenticated user into visiting a URL (e.g., via an image tag or external link like `<img src="https://yourdomain.com/tasks/5/delete">`), triggering state changes with every consequence possible.

In short: **do not use `GET` requests for anything that changes data on the server**. Use proper RESTful HTTP verbs (`POST`, `PUT`, `PATCH`, `DELETE`) with CSRF protection:

```php
Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])->name('tasks.destroy');
```

---

## Rate Limiting

The final thing around security that I want to mention in this list is rate limiting.

It's not necessarily a vulnerability in your code, but it's a defensive measure to prevent too many requests to your server if someone wants to spam your forms or perform brute-force attacks.

In Laravel, you can define rate limiters using the `RateLimiter` facade in your `AppServiceProvider` or `RouteServiceProvider`:

```php
<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiter\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('contact-form', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });
    }
}
```

Then, you can apply that rate limiter middleware to a route or route group:

```php
<?php

use App\Http\Controllers\ContactController;
use Illuminate\Support\Facades\Route;

Route::post('/contact', [ContactController::class, 'send'])
    ->middleware('throttle:contact-form');
```

When a user exceeds the limit, Laravel automatically throws an HTTP status response of `429 Too Many Requests`. You can customize rate limits by IP address, user IDs, or custom conditions across your routes.

---

These are all tips that I remembered over my career about security! If you want to add anything else, or if you've seen someone making mistakes around security, shoot them in the comments below! Let's help each other out.

Also, subscribe to the channel because I keep shooting daily videos. Help me get to 100,000 subscribers, then I will get the YouTube Silver Play Button and hang it somewhere here in the office to make me look like a legit YouTuber! These days, I know it sounds silly, but anyway—I keep shooting daily videos, so if you want to get them, subscribe to the channel, and see you guys in those other videos!

---

---

Hello guys, today let's talk about security in Laravel. I recently saw this tweet by Mahmud showing that if you're not careful with strict check of types, your Laravel application may be hacked. I never encountered that specific situation, so I will describe it for you, and I'll try to reproduce whether that hack actually works. Then we will discuss whether it's a security issue in Laravel (it's not actually). Then we'll talk how to make sure it doesn't happen, and then I'll try to also investigate different related cases of how request passes the data to a Laravel API endpoint. So step by step, let me go first with the demonstration of the tweet.

---

## Reproducing the Loose Comparison Issue

I will zoom that in, so this is the zoomed-in version. Imagine you have a `POST` request to Laravel, and you check the API key with not a strict check, but it's pretty common: you check the API key for some string and then return `yes` or `no`.

```php
<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/api/v1/check', function (Request $request) {
    if ($request['secret'] == 'secret_key_12345') {
        return 'yes';
    }

    return 'no';
});
```

And the typical use case shown in that tweet: you pass `API_KEY` as `secret` in your API client like this, for example, in JSON, and the result is as expected: `yes`. Good!

```json
{
  "secret": "secret_key_12345"
}
```

But the tricky part is that the same happens if you pass `secret: true`. So if you don't know any secret API key, you just pass the boolean `true`:

```json
{
  "secret": true
}
```

And the result is the same: `yes`.

At first, I thought there was some kind of mistake, and I would try to reproduce it. Let's see what happened. So this is a Laravel project, route `POST`, pretty much the same scenario: we're checking for `random_key` secret and showing `yes_0` or `no_0` (because later in this video there will be `yes_1`, `yes_2`, and other cases, but for now the basics):

```php
<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/test-secret', function (Request $request) {
    $secret = 'my_super_secret_key';

    if ($request->secret == $secret) {
        return 'yes_0';
    }

    return 'no_0';
});
```

And here I am in my Postman in the API client, sending the same request with `random_key` `secret` `POST`, and if we send that, we get `yes_0` at the bottom as expected, right? Now, if we change that secret to anything else, we send, and we see `no_0`, which means that the check actually works.

If we change that to `"true"` as a string `"true"`, we send and we get `no_0`. But we change that to boolean `true`, which will be accepted, and then we send, and it returns `yes_0`!

So the tweet is correct, the case confirmed.

---

## Is It a Security Issue in Laravel?

But is it a security issue in Laravel? Not really! And there are actually even two places kind of bad in this code:

1. Not checking the type with strict comparison (`===`).
2. Just getting the data from `$request` without using Laravel functions to get exactly the type that you need.

And of course, another good level of security would be encryption. For example, Laravel Sanctum, responsible for APIs, doesn't compare the API keys directly with equal (`==`) or strict equal (`===`)—it's hashed. So that's why it's not a security issue in Laravel; it's how you use Laravel and PHP syntax in your custom code.

---

## Investigating Request Methods & Type Coercion

Now, does it happen only in `POST` requests, and does it happen only with `$request`? This I've investigated, tried it out, and let's see other cases. So I have commented them out, and let's see `$request->input()` instead of just `$request`, and then we check the loose comparison versus strict comparison. Then we have `$request->string()`, we also try `$request->json()`, and we also will return the types of those JSON input and string.

As the last thing, I tried `true == $secret`, and it's underlined for a reason in PhpStorm, and I will show you why in a minute. For now, let me repeat the same behavior with `random_key` `true`. We send, and what we have here: `yes_0` as we had, and `$request->input()`—that's the proof that it's the same as `$request->random_key`—also same result: `yes_1`.

```php
<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/test-secret-extended', function (Request $request) {
    $secret = 'my_super_secret_key';

    // 0. Loose comparison via dynamic property
    if ($request->secret == $secret) {
        // Returns "yes_0" when secret is boolean true
    }

    // 1. Loose comparison via input()
    if ($request->input('secret') == $secret) {
        // Returns "yes_1" when secret is boolean true
    }

    // 2. Strict comparison via input()
    if ($request->input('secret') === $secret) {
        // Returns "no_2" - values match type conversion, but strict check fails!
    }

    // 3. String helper method
    if ($request->string('secret')->value() === $secret) {
        // Returns "no_3" - returns Stringable/string representation
    }

    // 4. Checking types directly
    $typeInput = gettype($request->input('secret')); // "boolean"
    $typeString = gettype($request->string('secret')->value()); // "string"

    // 5. Raw PHP comparison: true == 'my_super_secret_key'
    if (true == $secret) {
        return 'yes_5'; // Always true for any non-empty string!
    }
});
```

The first solution is to use a strict check (`===`), and then we have `no_2`, which means that the value is the same, but the type is different. So this returns boolean, and this is string, and that's why it's `no_2`.

What if we use `$request->string()` for that boolean? We see `no_3` because `$request->string()` would return empty or converted, probably not the same as `$secret`.

Then `$request->json()`: in this case, it also returns boolean, which means `yes_4`, and these are the results of debug type: boolean, boolean, and string. So `$request->string()` will actually return string.

Or actually, one more thing: what is the actual value? I'm not sure: is it `"true"` or `"1"` or empty? If we go `$request->string('secret')` from passed `true` in boolean, we send, let's see, and the value is `"1"`. It's even more interesting! So it's converted to `"1"`, which is still not equal to `$secret`, so that's probably safe in a way.

So yeah, the thing is that both `$request->json()`, `$request->input()`, and `$request` without any functionality here return the boolean if the boolean is passed, so `true` becomes the value. Then this becomes important: if `true == $secret`, and in PHP that is a correct statement! Basically, it is interpreted if the secret is not empty (which it is), so that's why the result of that `true == $secret` is `yes_5`.

That's the whole essence of this error. It's not actually a security issue in Laravel or even a security issue in PHP—it's the behavior, kind of the expected in a way behavior, of language comparison.

So that's why PhpStorm underlines it here, suggesting that the boolean expression can be simplified to just this, and if that is converted as boolean, that would return `true` and then return `yes_5`.

I found a few discussion topics about that on Stack Overflow and other forums. So this one, for example, 8 years ago, so it's not a new problem. It's not about Laravel at all; it's about PHP, which basically is: if you compare `true` boolean to string, it will always return `true`.

The solution discussed, of course, is to use strict comparison (`===`) instead of loose comparison (`==`). But also the second part is not to use this: instead of having `$request->random_key` or `$request->input()`, `$request->string()` is probably the preferred way, at least in this scenario.

---

## `GET` Requests via Browser vs. API Clients

Now, also I've tried another scenario with `GET` requests. So we have `POST` in the Postman here, but would it be the same in the `GET` request? So can someone hack via browser?

This is the code: another URL, another route with `Route::get()` expecting the token, and let's see if the token is secret or not:

```php
<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/test-get-token', function (Request $request) {
    $secret = 'my_super_secret_key';

    if ($request->query('token') == $secret) {
        return 'yes_1';
    }

    return 'no_1';
});
```

And if we launch that in the browser without any query, it's `no_1`, `no_2`, `no_3`, as expected, because `token` isn't even passed.

If we pass `token=my_super_secret_key` as secret, it's `yes_1`, `yes_2`, `yes_3`, which is also as expected.

But now, if we pass `token=true`, what happens? `no_1`, `no_2`, `no_3`—which means that from the browser's point of view, the browser automatically transformed that `true` to string `"true"`. In the case of a `GET` request from a browser, that doesn't work.

But if you perform the same request test in Postman, and let's put that `token` to `true` (as a non-string boolean parameter), we send, and there we go: the same result, `yes_1` for that loose comparison! So `GET` requests can be passed not only from a browser directly, but also from the API client.

So yeah, when checking something important, please, please use strict comparison like this:

```php
<?php

// DO THIS: Strict comparison & explicit string casting/retrieval
if ($request->string('token')->value() === $secret) {
    // Authorized...
}

if ($request->query('token') === $secret) {
    // Authorized...
}
```

And also use functions like `$request->query()`, which would be correctly represented, or `$request->string()` like this.

---

## Summary & Related Resources

The final note in this video, so you wouldn't blame PHP or Laravel for behaving like that: it's not only about PHP! One meme I found online about JavaScript from 2019, this is one part—let's scroll down—so this one is `true`, this one is `true` in JavaScript, but then this one is `false`.

I will link that article in the description below so you can read that in full, as well as the original tweet, and you can try to reproduce it yourself and play around with various options.

I will also link another video of mine from two years ago about security and the top 7 mistakes I identified that developers make in Laravel, so you can continue diving deeper into that subject.

What do you think? Is that example kind of dangerous, or is it just the case that developers don't check the parameters strictly enough? Let's discuss in the comments below.

That's it for this time, and see you guys in other videos!

---

---

Hello guys. We need to talk about security for Laravel projects, but on a totally different new level. This is important video. On Saturday, I woke up to this tweet, the attack on Laravel Lang, a few packages, but I think many developers would underestimate and don't understand how serious it is. So, this video will have two parts. First, I will explain what actually happened and why it is so serious for any Laravel or PHP developer. Doesn't matter if you use that package, because similar things may happen and probably will happen with other packages, unfortunately, in the AI attack era. So, that will be the first part, the explanation, and then the second part, I will give practical tips what to do with composer packages to be on the safe side. So, from that Saturday morning, I worked on weekend to prepare you the summarized version, and this video will be about composer packages, but also I quickly published a text-based course, 43-minutes read, about deeper things, not only composer, but about how to secure your keys and how to rotate them, how to protect your local machine, your computer, and in a minute you will find out why you need that. And then the checklist what to do if you're actually affected by similar breach. So, that 43-minute text-based course is for premium members on Laravel Daily, and by the way, that 43-minutes is already packed and shortened to like the main things that you need to know. But, in this video, I will focus on composer things. So, when running composer update or before running composer update, what do you need to know? The first thing you need to understand is the seriousness of the situation, that would be already a step forward. So, when we were talking about Laravel security from the early days of Laravel, we were mostly emphasizing SQL injection, XSS vulnerabilities. So, someone would put malicious parameters or JavaScript somewhere on your page, and then execute malicious code when that page is executed. So, yeah, in comparison, this thing is much worse and much more impactful. Let me show you. Here's the report by Ikido Security and I will emphasize some parts of that. So, those packages were attacked in a very sneaky way. So, the repository seemed clean. There were no new versions or new code in the main branch. It was done via Git tags on forks. So, many developers wouldn't even notice anything suspicious and just run `composer update` as usual. And then this was the main problem. That payload runs at autoload time. What does it mean? If you take a look at any default Laravel project, there's `public/index.php` which contains this line:

```php
<?php

use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// ...

require __DIR__.'/../vendor/autoload.php';

$app = require_once __DIR__.'/../bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

$response = $kernel->handle(
    $request = Request::capture()
)->send();

$kernel->terminate($request, $response);
```

And on the autoload of that malicious package version, malicious tag, that's when the malware was executed. Which means you wouldn't even have to use any functions of that package of Laravel lang, any loading of the website, any artisan command, any queue job, they all go through `public/index.php`, which all go through this and then executes the malware. And again, many developers wouldn't even notice. Because of course, there's no notification, there's no red page of attack or something, it just silently executes. In other words, what you need to understand that this is not about specific package of Laravel lang and this is not a GitHub vulnerability or security breach on GitHub side. This is kind of a legitimate way to put something into the package which developers would download via regular `composer update`. For that to be executed, the attacker should have had, of course, some access to GitHub repositories of the vendor, of the Laravel lang maintainer. So, probably something was compromised, some GitHub token or key or something like that on developer's machine or somewhere in their environment, which gave the attacker access to push Git tags. So, that's the underlying kind of entry point, which is unclear at this point, but this is another kind of reminder for us to protect our systems because through our systems, malicious things could be spread via GitHub to basically anywhere. Next, we can take a look at what this malicious script actually did. But, so you would understand, it could do anything. So, basically, someone puts some PHP script inside of that composer updated repository, and then the code is executed. In this case, the code was kind of two parts. First, it downloaded a specific another script, the stealer, and then the stealer went all in searching your environment for whatever keys it could find. And this is the most dangerous part. So, this is not about executing malicious code on your server for your website. It's not about dropping your production database or something like that. It's about this list. Well, this is the list for this specific case, but it could be different. Basically, it was trying to get all the credentials, all secret keys, whatever it could find on your machine or on the machine where `composer update` was executed. So, see that list. The script was trying to get not only credentials from `.env` files from Laravel. That's alone a huge thing, but also private keys, SSH credentials to external systems. So, the damage with those keys could be huge. So, this is one of the messages of this video. Do you realize how serious it is? I will repeat, it's not about Laravel package or your Laravel website or your production database. It's about stealing credentials from anywhere where that script could find them. Luckily, the attack was stopped by Aikido Security quite quickly. They reported that two packages which removed all the versions and unlisted the package itself. And of course, they reported to the maintainer as well. So, you would be affected if you run `composer update` during that window of when those tags were active. So, this is the new reality. Before running `composer update`, you need to double-check and triple-think all the dependencies that you have in your project. In theory, technically any of them could be compromised. In fact, this was the reality all the time, but just with AI, the amount of attacks and their sophistication is on the next level. So, someone for example could break into a computer of an employee of a company who releases packages, and then the whole Pandora Box can be opened. So, yeah, I don't want to scare you too much, but I kind of hope I did a little. So, I hope you do get my attention for what I will talk about next, what you can do about it. So, let's talk about kind of best practices to be on the safe side, how to run things with composer to avoid or minimize the risk of things to happen. Number one is `composer.lock` should be pushed to the repository all the time. It should not be git ignored because `composer.lock` contains specific versions that need to be in the project. Because usually what happens, all the other environments, production, testing, and other developer computers to install the latest version, they run `composer install`, not `composer update`. So, for example, this is the deployment script on Laravel Forge, one of my demo project, and you see this, `composer install`. Which means that after new changes locally, every developer pushes the changes with new packages version to GitHub. So, locally developer runs `composer update`, then the new new of `composer.lock` is generated, and that composer lock is pushed to the server and then everyone else gets the versions from composer lock. But if composer lock doesn't exist, if it's git ignored or for whatever other reason, then `composer install` will trigger automatically `composer update`. Or in other words, it would reinstall all the packages with their latest versions according to `composer.json` constraints, which may include malicious tags or malicious versions. So all that long explanation just for you to understand that composer lock is needed in the repository. Next thing, how to run `composer update` if you want to upgrade some versions of some packages. Quite often we were kind of lazy and we were running `composer update` just to update everything to latest versions just to be the cool guys and stay protected from all the security updates, which kind of meant the latest versions of all the packages, but I would say this is not safe anymore. So if you run `composer update`, it will update all the packages in your `composer.json`. In my case, I just installed that project, so nothing was updated, but basically it would go to your require and update the dependencies and the dependencies of the dependencies, which means that the malicious code could be in the dependency of second or third level. So that's why for example, if you see something on the news that something is happening with some package and you have specific versions, you need to install or update specific package with specific version. So for example, you could run `composer update laravel/framework`, something like that, and then it would try to update only Laravel framework or even better to have specific versions in `composer.json`. So instead of these, you could be locking that to `11.8.0`, for example:

```json
{
    "require": {
        "laravel/framework": "11.8.0"
    }
}
```

I'm not sure what's the latest one, but you could then increase the version here in `composer.json` and then run `composer update`. I know it's a bit inconvenient and more work, but I mean we're talking about security here, right? Extra security always requires a little bit more work to be on the safe side. But as usual, everyone should choose their level of paranoia, so to speak, or the risk depending on the project. And of course, depending on the packages. Next, before running any composer operation with `composer update`, you could run `composer audit`, which looks for vulnerabilities:

```bash
composer audit
```

In this case, for new project, nothing was found. But here's `composer audit` on my older project. It was a demo project roughly a year ago. Look what happens. So it reports all the known security issues that were in some versions of some packages, like in this case, Symfony until version `6.0.12`. Also, what else do we have here? Symfony process, Symfony mime, mailer. So Symfony, which was patched, by the way, quite recently, and this is the reported date, so it was quite a long time ago. But then we have more, league/commonmark in March. We have filament, again in March, and it was fixed at the time. But yeah, the thing is that this demo project still contains some of those versions, and that's why `composer audit` would flag all the vulnerabilities in those versions that you have. So from that point of view, you do need to run `composer update`. Just make sure which version do you update to. But probably the most fundamental thing that you could do with composer packages is ask yourself, do I really need that external package every time you install something new or update to newer version? So in my tweet recently, I emphasized this. Consider not using packages when it's not necessary. So if I open random `composer.json` from random open source project, this is composer require, and some of those packages may be small for a specific feature or specific convenience like HTML to markdown is pretty small like Laravel actions potentially could be replaced with just Laravel well action classes PHP classes. And don't get me wrong. I'm not saying that those packages are bad or malicious or whatever, but you need to lower the possibility of damage. So ask yourself two questions before installing any package. First question, is there any specific function or class from that package that you specifically want to use? For example, HTML to markdown maybe just one function of converting which may be one class of that package. So could you just copy the code of that class with a few related helpers into local service to do the same thing. And yes, again, I know it's extra work and I know it's not convenient and I know you will not get new versions when the package releases new versions, but for some cases, you just need that part of the big package. And if it's a bigger package, another question could you ask your AI agent to reproduce again specific part of the package which may be too big for you to just copy paste, but AI agents could reproduce the same things. I've tried multiple times and AI agents are very good at going to vendor or even to GitHub readme, analyzing the patterns, and extracting the things. So by avoiding extra external dependency, you lower the potential risk and damage. And also on top of that, you will have fewer problems when new Laravel version is released or new PHP version or something like that. You would have all the code controlled in your repository and for whatever update, you would be able to update it yourself without waiting for the author to release a new version of the package. So that's kind of a side benefit because I know every Laravel version update is not about Laravel update, it's about update for all the packages, all the dependencies, which may take months. Some packages may be abandoned. So, it's a whole separate story not even about security, but about convenience. So, yeah, question every package dependency. Do you need that and do you trust the vendor? If it's a first-party package, Laravel something, of course, it should be on the safe side. But even then, you don't know what is inside of Symfony, for example, because Laravel depends on some Symfony classes and Symfony packages. So, basically, whenever you run `composer update` or `composer require` something new, you install not just, for example, Laravel Fortify, but all the dependencies of Laravel Fortify. So, if we take a look at Laravel Fortify and open `composer.json` of Fortify, what do we have here? Illuminate and Laravel are first-party, so it should be safe, but then we have this one and that one for QR code and Google two-factor authentication. So, with `composer update`, those would be updated as well with all the consequences. And the final kind of weird tip about composer, before running any `composer update`, check Twitter. I'm kind of half-joking, but also pretty serious. Whenever I launch Twitter homepage, if something is actively happening in Laravel world or in web world, it will be on the top of first tweets. And if it isn't, you can search for security and see things like this. So, Twitter algorithm or probably just general audience with likes and retweets puts these things on top with thousands of likes, including that Laravel Lang story and others, including tweets by Fabien, founder of Symfony. So, yeah, just double-check on social media. Twitter's probably the fastest to report those, but maybe you have some other alternatives. Just check if there's nothing actively happening around your tech stack and framework and packages. So, yeah, these were most probably practical tips about Composer and how to handle dependencies, but of course, there's more. There's things like require dev, there's things like CI/CD and Composer inside of that. There's also a question about the user that you're running Composer with. So, is it `root` or not? Does it have permissions? And this is where I go a bit deeper in that course that I mentioned in the beginning. So, 43 minutes read and this is already shortened from like a few hours that were planned and this is the table of contents. So, in addition to Composer habits, I talk about how to rotate and what to rotate in terms of secret and keys and passwords, then how to secure your local machine and environment and basically what to do if you know that you're attacked and you're affected. There's a emergency response checklist, I called it, and also how to check if you're affected, if you know that this package or that package is harmful now and you use that package, but did you have the malicious code inside? So, how to check and what to do also in that course. So, I'll link the full course in the description below for premium members of Laravel Daily. I was trying to put it out as early as possible after that big breach, so you would get prepared for what's unfortunately I think to come in the future with general packages, PHP, Laravel and others. So, stay on the safe side, be prepared, know what to do if something goes wrong, and if you have any questions, of course, let's discuss in the comments below. That's it for this time and see you guys in other videos.

---

---

Hello guys! In Laravel, if you have an edit form for a record, what happens if that edit form is loaded by another user in another browser on the other side of the world? For example, if the first user updates something like the title and saves the post, that data is not automatically refreshed in the second user's browser. They might unknowingly overwrite the changes made by the first user!

To prevent that, we can issue a warning like *"The record has been modified by another user."* We can show this warning either after form submission or in live mode using Laravel Reverb. In this video, I will show you two ways to handle this.

This video is an answer to an email I received. Here is the full question: you can pause the video and read it in full. Basically, it describes the exact same situation—editing a record in two browser tabs simultaneously—and the problem of committing an old version to the database. If that second user doesn't change the post title, the stale post title will be sent to the database, which is incorrect.

Let's dive into the code to see how to solve this. In our example, we have a Vue.js form based on the Vue.js starter kit, so this will be a lesson on Vue.js and Laravel Reverb.

### Approach 1: Backend Validation on Form Submission

The first way to handle validation happens after the form is submitted, exactly as I showed you. This validation error comes directly from the backend.

In our Inertia Vue.js component, we render the form. In our `PostController`, the `edit()` method simply calls `Inertia::render()`:

```php
<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Inertia\Inertia;
use Inertia\Response;

class PostController extends Controller
{
    public function edit(Post $post): Response
    {
        return Inertia::render('Posts/Edit', [
            'post' => $post,
        ]);
    }
}
```

When passing the form data upon submission, we also send the original `updated_at` timestamp.

Look at what happens on the backend inside the `update()` method. In addition to the typical form request validation, we perform a manual check:

```php
<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePostRequest;
use App\Models\Post;
use Illuminate\Http\RedirectResponse;

class PostController extends Controller
{
    public function update(UpdatePostRequest $request, Post $post): RedirectResponse
    {
        if ($request->input('original_updated_at') !== $post->updated_at->toJSON()) {
            return back()->withErrors([
                'conflict' => 'The record has been modified by another user. Please refresh and try again.',
            ]);
        }

        $post->update($request->validated());

        return redirect()->route('posts.index');
    }
}
```

If the `original_updated_at` timestamp sent by the second user does not match the current `updated_at` timestamp in the database, it means the record was updated in the meantime. We return back with validation errors and keep the user's input.

Unfortunately, in this simple approach, the user has to refresh the page to get the latest changes before continuing to edit, which means they might lose their local edits. While you could implement complex change-merging logic, that is an advanced topic beyond the scope of this video. The simplest validation method is comparing `updated_at` with `original_updated_at`.

---

### Approach 2: Live Validation via WebSockets with Laravel Reverb

The second, more real-time, and arguably cleaner way is to use Laravel Reverb with WebSockets. This warns the user in live mode before they even submit the form.

I asked my colleague Nus on our Laravel Daily team to help prepare this code. Here is how you configure Model Broadcasting on the Eloquent model:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\BroadcastsEvents;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Broadcasting\PrivateChannel;

class Post extends Model
{
    use BroadcastsEvents, HasFactory;

    protected $fillable = [
        'title',
        'content',
    ];

    public function broadcastOn(string $event): array
    {
        return [
            new PrivateChannel('posts.' . $this->id),
        ];
    }

    public function broadcastWith(string $event): array
    {
        return [
            'id' => $this->id,
            'updated_at' => $this->updated_at->toJSON(),
        ];
    }
}
```

We use the `BroadcastsEvents` trait. We define `broadcastOn()` and `broadcastWith()` to specify the channel and payload. We only need to broadcast the `id` and `updated_at` values.

This is powered by the **Model Broadcasting** feature in the official Laravel documentation. It automatically broadcasts model events like `created`, `updated`, and `deleted`. In our case, we specifically care about the `updated` event.

Next, we configure broadcasting. In recent Laravel versions, running `php artisan install:broadcasting` allows you to select Laravel Reverb.

In our `.env` file, we set up all Reverb-related keys and set the broadcast driver:

```env
BROADCAST_CONNECTION=reverb
```

If you haven't worked with Reverb before, we have a course on Laravel Daily—updated for Laravel 12—that covers four practical real-time projects (like live chat, dynamic dashboard updates, and more).

In our application codebase, we define the private channel in `routes/channels.php`:

```php
<?php

use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('posts.{postId}', function (User $user, int $postId) {
    return true;
});
```

Now, let's look at the Vue.js frontend component. We can listen for the broadcasted model event using Echo:

```javascript
import { onMounted, onUnmounted } from 'vue';

onMounted(() => {
    window.Echo.private(`posts.${props.post.id}`)
        .listen('.PostUpdated', (e) => {
            if (e.updated_at !== form.original_updated_at) {
                formErrors.conflict = 'This record has been modified by another user.';
            }
        });
});

onUnmounted(() => {
    window.Echo.leave(`posts.${props.post.id}`);
});
```

We listen for the `PostUpdated` event on the `posts.{id}` private channel. When received, we immediately check the broadcasted `updated_at` timestamp. If it differs from our loaded `original_updated_at`, we populate `formErrors.conflict` to display a notification banner at the top of the form via `v-if`.

To run everything locally, start your Reverb server in the terminal:

```bash
php artisan reverb:start
```

Now, let's test it! Open the edit form as User A in one browser window and as User B in a second browser window. Make changes and click update as User A. Immediately, in User B's browser—before they even attempt to submit—a warning message pops up powered by WebSockets and Reverb!

User B is alerted instantly that the record was updated elsewhere, giving them a chance to refresh early without wasting time making edits that might get rejected or overwrite other work.

While even this is not a 100% complete solution (for example, you might want to notify users as soon as someone *opens* a record for editing), it demonstrates two clear patterns you can adapt to your application's needs.

To recap, we looked at two approaches:

1. **Backend Validation** via `updated_at` comparisons on form submission.
2. **Live Warnings** using WebSockets, Laravel Reverb, and Model Broadcasting.

What do you think? Do you have alternative approaches or suggestions? Let's discuss them in the comments below! That's it for this time, and I'll see you guys in the next video!
