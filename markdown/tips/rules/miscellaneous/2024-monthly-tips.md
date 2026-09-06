# 2024 Monthly Tips

## May 2024

Hello guys. Do you follow me on Twitter or anyone from the Laravel community on Twitter? And yes, by the way, I still call it Twitter and will call it Twitter not X. And Twitter is one of the best ways to get Laravel tips, tricks, news, opinions, and stuff like that. And even if you do follow me on Twitter, you probably don't see all of my tweets, which I do tweet a lot, around 10 tweets a day about Laravel, but not necessarily. And in this video, I want to kind of recap the most popular Laravel tips from my Twitter and someone else's Twitter as well that got the most engagement, like the most likes or comments, and generally was popular on various topics in Laravel. After this video, in the comments below, tell me if you like that format. If you do, then I will continue that probably bi-weekly or once a month because new tips are getting published almost every day on Twitter. So, in kind of a rapid-fire way, let's go. 15 or so Laravel tips in no particular order.

### Tip 1

Did you know that you can run `php artisan migrate` with `--pretend` and it would show the SQL queries that would be executed without actually executing them yet. So, it's kind of like a rehearsal, a dry run of your upcoming migrations.

```bash
php artisan migrate --pretend
```

### Tip 2

Comes from Ash Allen [@AshAllenDesign](https://x.com/AshAllenDesign) and it's his example of what Pest architecture tests he uses in his application. So, to check that he didn't leave any `dd` and dumps in the code, check to use strict types, check commands to have `handle` methods, and these are just a few examples of architectural tests. If you want to find out more of them, just read the Pest documentation.

```php
<?php

test('strict types are used everywhere')
    ->expect('App')
    ->toUseStrictTypes();

test('globals')
    ->expect(['dd', 'ddd', 'die', 'dump', 'ray', 'sleep'])
    ->toBeUsedInNothing();

test('models extends base model')
    ->expect('App\Models')
    ->toExtend(Model::class);

test('controllers')
    ->expect('App\Http\Controllers')
    ->toBeClasses()
    ->classes()
    ->toExtend(Controller::class);

test('commands')
    ->expect('App\Console\Commands')
    ->toBeClasses()
    ->toExtend(Command::class)
    ->toHaveMethod('handle');

test('jobs')
    ->expect('App\Jobs')
    ->toBeClasses()
    ->toImplement(ShouldQueue::class)
    ->toHaveMethod('handle');
```

So, Pest architectural tests, tip number two.

### Tip 3

From myself. Did you know that you can create Blade error pages with specifically HTTP status code and they will automatically be shown whenever that error happens. For example, a Blade file `resources/views/errors/500.blade.php` and then if I `abort(500)`, that error would automatically appear.

```blade
{{-- resources/views/errors/500.blade.php --}}
Hi, this is a 500 error.
```

```php
<?php

Route::get('/test', function () {
    abort(500);
});
```

So, you can create such a page for all of your status codes or some particular ones like `403.blade.php` and others.

### Tip 4

Also from myself, is about Blade. So, instead of doing `@if(auth()->user())` or `@if(auth()->check())`, you can do the same thing with Blade directives like `@auth` and the opposite of that is `@guest`.

```blade
{{-- Typical way: --}}
@if(auth()->user())
    // The user is authenticated.
@endif

{{-- Shorter: --}}
@auth
    // The user is authenticated.
@endauth

{{-- The opposite is @guest directive: --}}
@guest
    // The user is not authenticated.
@endguest
```

And this is one of those examples which strikes me personally that those tweets that come almost directly from Laravel documentation pages get a lot of likes and retweets because a lot of people don't know them. So, personally it's almost painful to spend a day or two on some demo for a more complicated subject and then get like 10 likes and then the next day just post some screenshot from the docs and get 200 likes. But that's I guess how social media works. Anyway, that was tip number four.

### Tip 5

Even more classical ones, but many people still don't know about `@forelse` Blade directive which makes the code shorter. So, instead of having `@if` and then `@else` for empty, you can use `@forelse` and `@empty` with the same result.

```blade
{{-- BEFORE: --}}
@if($users->count())
    @foreach($users as $user)
        {{ $user->name }}
    @endforeach
@else
    <p>No users yet.</p>
@endif

{{-- AFTER: --}}
@forelse($users as $user)
    {{ $user->name }}
@empty
    <p>No users yet.</p>
@endforelse
```

### Tip 6

Also about Blade with five HTML attributes for conditions, the ones that you can see on the screen. And this is an even more striking example of just putting two screenshots literally from the docs. I didn't invent anything. I just grouped them together in a tweet with a link to the official docs and 200 likes. Amazing. So basically in your button, for example, you can add `@disabled` with a condition. And condition may depend on whatever in your project, so it returns `true` or `false`. And then that HTML input or HTML element becomes disabled based on `true` or `false` result. Similarly, `@readonly` true or false, `@required` true or false, also `@selected` and `@checked` for checkboxes and select dropdowns.

```blade
{{-- @disabled --}}
<button type="submit" @disabled($errors->isNotEmpty())>Submit</button>

{{-- @readonly --}}
<input type="email"
    name="email"
    value="email@laravel.com"
    @readonly($user->isNotAdmin()) />

{{-- @required --}}
<input type="text"
    name="title"
    value="title"
    @required($user->isAdmin()) />

{{-- @checked --}}
<input type="checkbox"
    name="active"
    value="active"
    @checked(old('active', $user->active)) />

{{-- @selected --}}
<select name="version">
    @foreach ($product->versions as $version)
        <option value="{{ $version }}" @selected(old('version') == $version)>
            {{ $version }}
        </option>
    @endforeach
</select>
```

So that's tip number six.

### Tip 7

Comes from Newton Job [@_newtonjob](https://x.com/_newtonjob) and again another example of shorter code in Laravel using helpers. So you can do `if` statement and `abort` if something goes wrong, but also you can do `Gate::allowIf` or even shorter `Gate::authorize` with a Gate ability name.

```php
<?php

// Stop doing this! ❌
if (!$subscriptionIsActive) {
    abort(403); // throws a generic HttpException
}

// Do this! ✅
Gate::allowIf($subscriptionIsActive); // throws AuthorizationException

// Or even better, define a Gate ability, then;
Gate::authorize(...); // ✅✅
```

This is tip number seven.

### Tip 8

From Backpack for Laravel [@laravelbackpack](https://x.com/laravelbackpack) kind of official Twitter handle. I use it quite a lot. In `.env` file, I change `MAIL_DRIVER` to `log`. And then whatever I send the email to test the application, the email text with the code in both HTML and plain text can be found in this file, `storage/logs/laravel.log`. So the email isn't actually sent, so I don't need any driver like Mailgun or others. I just check the email text in the Laravel log.

```env
MAIL_DRIVER=log
```

### Tip 9

Comes from Aniket Magadum [@magadum_aniket](https://x.com/magadum_aniket) and this is about validation rules and the order of those rules. Keep in mind that some of the validation rules trigger SQL queries to the database. For example, `unique:users` would actually need to check if the user is unique, so would launch an SQL query. And then if that query passes, but `max` validation fails, it means that you launched one too many queries to the database. So the advice and the tip here is to order the validation rules, so anything triggering the database would come at the end. A great tip in my opinion.

```php
<?php

/**
 * Incorrect approach ❌
 * Ideally the unique/exists validation rule should be
 * the last rule for the attribute
 */
$validated = $request->validate([
    'name' => 'required|unique:users|max:30',
    // Will trigger a query even when length is greater than 30
]);

/**
 * Correct Approach ✅
 */
$validated = $request->validate([
    'name' => 'required|max:30|unique:users',
    // Will not trigger query if max validation fails
]);
```

### Tip 10

From myself. Five tips to go, there will be 14 in total in this video. If you have a Blade view that you need to attach to a route, you don't need to create a controller if you don't have any variables. So, instead of doing something like this, you can just do `Route::view()`. So, provide the URL and provide the Blade file name. So, `resources/views/home.blade.php` in this case. You can also assign a route name if you wish, but you don't have to create a controller.

```php
<?php

// No need to do this:
Route::get('/home', [HomeController::class, 'index']);

class HomeController extends Controller {
    public function index() {
        return view('home');
    }
}

// Instead, just do THIS:
Route::view('/home', 'home');
```

### Tip 11

Comes from Oussama Mater [@OussamaMater](https://x.com/OussamaMater) and it's about cloning the queries. For example, if you need to have kind of a base query repeated a few times with different conditions, with slightly different conditions, you may do something like this. So, you create kind of the base query in the variable `$query`, but then you get one set of the results with one set of conditions and then another set with another condition. And the main thing here is to clone the initial query. So, you can use the same base query multiple times in your other places in the code.

```php
<?php

// Base query, common conditions
$query = User::query()->where('created_at', '<=', now()->subMonths(3));

$verified_users = $query->clone()->whereNotNull('email_verified_at')->get();

// This can be customized further if needed
$unverified_users = $query->clone()->whereNull('email_verified_at')->get();
```

### Tip 12

From myself and we're back to the topic of routing. If you have multiple resource controllers, you can group them together. So, there's `Route::resource()`, but there's also `Route::resources()`, plural, which is just a personal preference. I don't remember using it that much, but sometimes it's beneficial, it's cool and it's good to know the possibility of Laravel syntax options.

```php
<?php

// Instead of:
Route::resource('photos', PhotoController::class);
Route::resource('posts', PostController::class);

// You can do THIS:
Route::resources([
    'photos' => PhotoController::class,
    'posts' => PostController::class,
]);
```

### Tip 13

Comes from ChatGPT. Recently I had a scenario where I needed to remember the opposite rule of `required` and I thought, "What was the rule name? Was it `nullable`? Was it `optional`? Was it something else?" And I asked ChatGPT, "In Laravel validation rules, what is the opposite rule of `required`?" By the way, I don't remember which version was it. Was it four, the newest one, or 3.5? But I'm using the free ChatGPT version and what impressed me is that it gave back kind of a tutorial, not just the answer of `nullable`, but also examples. So, `required` with `string`, but then also `nullable` with `string`, which means that you can provide, for example, `max:500` symbols rule, but that would be triggered only if the value is present, because the value is actually `nullable`. But, if it does come through, then the `max` rule would be automatically triggered. So, that's the first part of the tutorial, and the second part is actually combining with other rules, and also it mentioned an alternative `sometimes` validation rule, which also can be used in some cases.

```php
<?php

// Using 'required':
$request->validate([
    'name' => 'required|string|max:255',
]);

// Using 'nullable':
$request->validate([
    'bio' => 'nullable|string|max:500',
]);

// Combining 'nullable' with other rules:
$request->validate([
    'website' => 'nullable|url',
]);

// Conditional Validation with 'sometimes':
$request->validate([
    'password' => 'sometimes|required|min:8',
]);
```

### Tip 14

Comes from myself, and again about routing. Did you know that you can do not only `Route::group()`, and not only `Route::resource()`, but also group the same controller methods if they are not in a resource way. So, there's no `index`, `store`, `delete`, `update`, `destroy`, and stuff like that. You can do a `Route::controller()` group, and then you don't need to repeat the controller name every time. You just do the URL and the method. URL and method. So, the code becomes shorter.

```php
<?php

// Before
Route::get('users', [UserController::class, 'index']);
Route::post('users', [UserController::class, 'store']);
Route::get('users/{user}', [UserController::class, 'show']);
Route::get('users/{user}/ban', [UserController::class, 'ban']);

// After
Route::controller(UsersController::class)->group(function () {
    Route::get('users', 'index');
    Route::post('users', 'store');
    Route::get('users/{user}', 'show');
    Route::get('users/{user}/ban', 'ban');
});
```

And again, this tip kind of is from the documentation, but 250 likes on Twitter. Go figure. But, that was actually the reason for shooting this video. So, I thought if so many likes on Twitter, probably people on YouTube would also appreciate such quick tips. What do you think? Do you have any comments on any of those tips or on the general format of this video? Let's discuss in the comments below. That's it for this time, and see you guys in other videos.

## June 2024

Hello guys. Around a month ago on my channel, I started kind of a new tradition. So, if you scroll down, we see this "Tips and Tricks" May edition. That was the May edition, for one month, compiled tips from Twitter about Laravel. So, I decided to continue this tradition because that video was pretty popular. So, today I have the June version of 18 or so random tips on Laravel from Twitter, my own and from the community. So, in no particular order, let's go rapid-fire random Laravel tips.

### Tip 1

From me. Did you know that you can redirect with a fragment, and that fragment is whatever you have after the hash symbol (`#`) in the URL, which may automatically push your browser down below to the specific anchor on your page so the user would continue on that part of the page?

```php
<?php

return redirect()
    ->back()
    ->withFragment('contactForm');
// domain.test/url#contactForm

return redirect()
    ->route('product.show')
    ->withFragment('reviews');
// domain.test/product/23#reviews
```

### Tip 2

Comes from Oussama [@OussamaMater](https://x.com/OussamaMater). Here, you can cache headers on the fly. So, in the middleware, where I actually zoom that in, you can have `cache.headers` and then list whatever you want, like `public`, `max_age`, `etag`, or whatever you need. Simple, not much to add to this tweet.

```php
<?php

Route::middleware('cache.headers:public;max_age=2628000;etag')->group(function () {
    Route::get('/privacy', function () {
        // ...
    });

    Route::get('/terms', function () {
        // ...
    });
});
```

### Tip 3

Comes from Backpack for Laravel [@laravelbackpack](https://x.com/laravelbackpack) official Twitter handle, which is recently pretty active. Did you know that you can run Artisan commands not only from the terminal, from your command line, but also call them directly from other functions in your Laravel project? Again, I will zoom that in. This is how it looks like: you just do `Artisan::call()` and whatever you want, with parameters.

```php
<?php

Route::get('/foo', function () {
    $exitCode = Artisan::call('email:send', [
        'user' => 1,
        '--queue' => 'default' // params for command
    ]);
});
```

### Tip 4

The next tip comes from myself. It's about redirecting to a specific route or route name in this case. Since Laravel 9, you have a shorter helper, not just `redirect()->route()`, but there's `to_route()` helper, which makes your code just a little bit shorter. This is one more way how Laravel has helpers to achieve the same thing in a bit different way, and some developers outside of the Laravel community actually hate this part about Laravel—so many options to do the same things. And we will actually get back to this thought, this idea, by the end of this video, but this is a short tip—`to_route()` helper.

```php
<?php

// Before Laravel 9
public function store(Request $request) {
    // ...
    return redirect()->route('tasks.index');
}

// In Laravel 9+
public function store(Request $request) {
    // ...
    return to_route('tasks.index');
}
```

### Tip 5

The next tip, or actually kind of a more global reminder idea, comes from Jason [@jasonbeggs](https://x.com/jasonlbeggs), creator of Laravel Shift. He's voting for using array functions in PHP instead of collections in Laravel sometimes. It's a personal preference, but his example is, for example, `array_column()` function in PHP instead of collection `pluck()` in Laravel. And I talked about that quite a lot in my course. I have a course called "PHP for Laravel developers." I know it's a funny name, but I've seen many people starting with Laravel without really knowing PHP fundamentals, OOP, and stuff like that. So, one of the lessons in this course is about popular array functions with open-source examples. So, here, function is `array_count`, `array_merge`, `array_filter`, `array_push`, and others. So, in many cases, you don't need to convert to collections in Laravel; perform operations. PHP functions are still powerful, still alive. And I will link this lesson with examples in the description below.

```php
<?php

// Using the $records array from Example #1
$last_names = array_column($records, 'last_name', 'id');
print_r($last_names);
```

### Tip 6

The next tip is kind of a counter-argument to Jason's tweet. We get back to collections. So, Punyapal [@MrPunyapal](https://x.com/MrPunyapal) is showcasing us new methods in Laravel 11 release. And let's zoom that in again. So, you can have before and after if you have a collection in Laravel. Not much to add here, just a few new helper methods in collections.

```php
<?php

// Fetch the project with its milestones
$project = Project::with('milestones')->findOrFail($id);

// Get the milestones collection
$milestones = $project->milestones;

// Find the current (active) milestone
$currentMilestone = $milestones->firstWhere('status', 'active');

// Find the previous milestone
// This will return 'null' if $currentMilestone is the first milestone.
// This will also return 'null' if $currentMilestone doesn't exist in milestones.
$milestones->before($currentMilestone);

// Find the next milestone
// This will return 'null' if $currentMilestone is the last milestone.
// This will also return 'null' if $currentMilestone doesn't exist in milestones.
$milestones->after($currentMilestone);

// It also accepts closures!
// Find the previous milestone using a closure
$milestones->before(fn ($milestone) => $milestone['status'] === 'active');

// Find the next milestone using a closure
$milestones->after(fn ($milestone) => $milestone['status'] === 'active');
```

### Tip 7

The next tip comes from Mohammad Emran [@phpfour](https://x.com/phpfour), which is not that much about Laravel or even PHP; it's about architecture. You can create a special method in your model, for example, or whatever class, to hide the implementation of that method if you have a few conditions and you may repeat that in multiple places. For example, call that from a controller, from Blade, from an Artisan command, or whatever. And this is partially about "Don't Repeat Yourself" (DRY) principle, but also it's more readable. For example, if you have this condition in a controller, it's not that clear what it actually means, but if you have a method name that contains the meaning of that condition, so `isContentUnlocked()`, is much more readable for any new developer or even yourself in the future, instead of having this condition which isn't clear what that schedule date means in a real-life scenario. So sometimes, even if you have one condition here and even if it's not that much repeated in the code base, a method with a better name is a better solution for readability. Again, sometimes it's your personal preference, and I'm planning to shoot a separate video expanding on that "Tell, Don't Ask" principle in coding architecture.

```php
<?php

// Sometimes, we directly access model properties and take
// decisions based on some conditions
if ($lesson->schedule_date === null || $lesson->schedule_date < now()) {
    // ...
}

// This may become a maintenance nightmare if we do this check
// in many places in the code and the logic changes

// Instead, we can move the logic behind a method in the model
// and check using that anywhere
class Lesson extends Model
{
    public function isContentUnlocked(): bool
    {
        return $this->schedule_date === null
            || $this->schedule_date < now();
    }
}

// Check anywhere
if ($lesson->isContentUnlocked()) {
    // ...
}
```

### Tip 8

The next tip comes from me again. By the way, I still post those tips almost every day on Twitter, so you can follow me there. And the tip is about `dd()`. So, instead of having `dd()` on a new line, did you know that in Eloquent you can `dd()` the collection on the same line? Or if that line gets too long, of course, you can split different parts like `get()` on the new line, `dd()` on a new line, and whatever else you have as conditions.

```php
<?php

// Instead of
$users = User::where('name', 'Taylor')->get();
dd($users);

// Do this
$users = User::where('name', 'Taylor')->get()->dd();
```

### Tip 9

The next tip comes from Oussama [@OussamaMater](https://x.com/OussamaMater) formatting to percentages. `Number` class was released, from what I remember, in Laravel 10, some minor version of Laravel 10, and I have a separate video about that, and I will link that in the description below. So, one of those methods of that `Number` class is `percentage()`. So, if you have any number from your database, for example, you can format that with `precision` or with `maxPrecision` or even down to `locale` to format that with a comma, for example, in this case for the German language.

```php
<?php

use Illuminate\Support\Number;

$percentage = Number::percentage(10); // 10%

$percentage = Number::percentage(10, precision: 2); // 10.00%

$percentage = Number::percentage(10.123, maxPrecision: 2); // 10.12%

$percentage = Number::percentage(10, precision: 2, locale: 'de'); // 10,00%
```

### Tip 10

The next tip comes from Aniket [@magadum_aniket](https://x.com/magadum_aniket), and I've never had a case of using the controller in this way, but it's pretty interesting. For example, if you want to have some of the methods of the controller public, like `index` and `show`, while others would be private under middleware. So, this would be a potential code: the same `Route::resource()` used twice but with `only` and `except` specifying the methods. Personally, I'm not sure I would use it this way. I would probably separate them into separate controllers, like namespaced `UserEventController` and `AdminEventController` or something like that, or public versus user. But this is an interesting code example that you can divide the controller with `only` and `except` and provide different groups, different middleware, or other parameters to that route group.

```php
<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\EventController;

// Public routes (index and show)
Route::resource('events', EventController::class)->only([
    'index', 'show'
]);

// Authenticated routes (create, store, edit, update, destroy)
Route::middleware(['auth'])->group(function () {
    Route::resource('events', EventController::class)->except([
        'index', 'show'
    ]);
});
```

### Tip 11

The next tip comes from Steve [@stevebauman](https://x.com/stevebauman), or it's not actually even a tweet, it's a full Artisan command of how to handle invoice sending, for example, and showing the live update progress bar in your terminal. So, it's based on two things: `Bus::batch()` and then `createProgressBar()`, and then setting the progress based on the batch processed jobs. So, you should try something like that yourself, this code snippet, changed for your project, and see how that progress bar actually looks like. I do have a video showcasing something like that, and I will link that in the description below as well.

```php
<?php

use App\Models\User;
use App\Jobs\SendInvoice;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Bus;

class SendInvoices extends Command
{
    protected $signature = 'invoices:send';

    public function handle(): void
    {
        $this->info('Sending invoices...');

        $batch = Bus::batch(
            User::lazy()->mapInto(SendInvoice::class)
        )->dispatch();

        $bar = $this->output->createProgressBar(
            $batch->totalJobs
        );

        while (!$batch->finished()) {
            $bar->setProgress($batch->processedJobs());

            sleep(1);

            $batch = $batch->fresh();
        }
    }
}
```

### Tip 12

The next tip comes from Martin [@mmartin_joo](https://x.com/mmartin_joo), who is talking about service classes in Laravel or in PHP. So, for a lot of newcomer developers, I know it's confusing to have service classes—what they are, how to use them, and what should be inside of the service class in Laravel. And Martin kind of simplifies that, showcasing the example and how to use it in a thread. I will not read the full thread for you, I will instead link that in the description below. But basically, the idea is that a service class is any PHP class that you would reuse elsewhere.

```php
<?php

class TodoService
{
    public function create(TodoData $data): Todo
    {
        $todo = Todo::create($data->all());
        // ...
    }

    /**
     * @return Collection<Todo>
     */
    public function getDueToday(): Collection
    {
        // ...
    }
}
```

### Tip 13

The next tip is not about Laravel, it's about PHP, and it comes from Pascal [@pascalbaljet](https://x.com/pascalbaljet). Did you know—I didn't know—that `match` can work with two values? So, you can match a pair of values and then, based on that, perform some operation. So, this would help you avoid a lot of `if` statements: if this then that, and then if something else. This is much more readable.

```php
<?php

match ([$clause, $this->isNested()]) {
    [Clause::IsSet, true] => $query->has($this->relationship),
    [Clause::IsNotSet, true] => $query->doesntHave($this->relationship),
    [Clause::IsSet, false] => $query->whereNotNull($this->column),
    [Clause::IsNotSet, false] => $query->whereNull($this->column),
};
```

### Tip 14

The next tip again about PHP comes from Punyapal [@MrPunyapal](https://x.com/MrPunyapal) here, and it's about PHP 8.4, the upcoming version. We will have more methods with arrays, getting back to the topic we already talked about earlier in this video. So, you can see the example `array_find`, `array_find_key`, `array_any`, and `array_all`. Should be pretty good additions to PHP syntax.

```php
<?php

$packages = [
    'laravel/framework' => ['version' => '11.9.2', 'author' => 'Taylor Otwell'],
    'pestphp/pest' => ['version' => '3.0', 'author' => 'Nuno Maduro'],
    'pinkary-project/pinkary.com' => ['version' => '1.18.0', 'author' => 'Nuno Maduro'],
];

// array_find: Find the first package by Nuno Maduro
array_find($packages, fn($package) => $package['author'] === 'Nuno Maduro');
// ['version' => '3.0', 'author' => 'Nuno Maduro']

// array_find_key: Find the key of the first package with version 3.0
array_find_key($packages, fn($package) => $package['version'] === '3.0');
// 'pestphp/pest'

// array_any: Check if any package is a Laravel package
array_any(array_keys($packages), fn($key) => strpos($key, 'laravel') !== false);
// true

// array_all: Check if all packages are by Taylor Otwell
array_all($packages, fn($package) => $package['author'] === 'Taylor Otwell');
// false
```

### Tip 15

The next tip comes from Liam [@liamseys](https://x.com/liamseys), and it is for preventing the N+1 query problem in your Laravel projects by preventing lazy loading in your `AppServiceProvider`. This comes from the `AppServiceProvider` file, but Liam suggests one step further. So if the app is in production, `preventLazyLoading` should not throw an exception, but instead, you can overwrite how it is doing the prevention with the method `handleLazyLoadingViolationUsing`—using a long name, but it does exactly what it says. And you can, for example, log something somewhere or send some notification to someone. That's your personal choice, but basically no exception, the query still goes through, but you can inform someone.

```php
<?php

Model::unguard();
Model::preventLazyLoading();

// But in production, log the violation instead of throwing an exception.
if ($this->app->isProduction()) {
    Model::handleLazyLoadingViolationUsing(function ($model, $relation) {
        $class = get_class($model);

        info("Attempted to lazy load [{$relation}] on model [{$class}].");
    });
}

Model::preventAccessingMissingAttributes();
```

### Tip 16

The last tip for this video comes from myself, and this is where I told you we would get back to the topic of many options in Laravel to do the same thing. To be honest, I tweet this from time to time, every few months or so, as a reminder that there are multiple ways how to call the view from the controller and how to pass the data. You can pass an array, you can pass an array as a variable, or you can use the `compact()` function. And each time I tweet about it, there are around 100 likes or 200 likes with a lot of replies about which option is preferred. So, a lot of discussions around the same topic of many options in Laravel.

```php
<?php

// Option 1: ->with()
return view('index')
    ->with('projects', $projects)
    ->with('tasks', $tasks);

// Option 2: as an array
return view('index', [
    'projects' => $projects,
    'tasks' => $tasks,
]);

// Option 3: the same but with variable
$data = [
    'projects' => $projects,
    'tasks' => $tasks,
];
return view('index', $data);

// Option 4: the shortest - compact()
return view('index', compact('projects', 'tasks'));
```

And this is exactly where I want to end this video with the last—not tip, but link—on Twitter. I've posted an article from Reddit where someone is switching from Laravel to Rails. This is a very interesting discussion, and what that person pointed out as one of the downsides of Laravel is exactly that instability and no one clear way, one clear best practice to do the same thing, including the fact that some new helpers arrive, new ways to do the same thing, which kind of loses the consistency of the framework. Personally, I see that as a feature of Laravel, not a bug, maybe even kind of a trademark Laravel feature showcasing the flexibility of the framework. But in this case, the opinion of that person is a downside. So, I will link the tweet and Reddit thread in the description below. This is a very good write-up of downsides of Laravel, but in a very polite way, in a very non-negative way, pretty interesting read.

And the final, final thing in this video: if you want to follow people on Twitter for Laravel tips, in the "Laravel Daily" menu resources, there's "People to Follow," where I link to a lot of people from the Laravel community who tweet about Laravel or used to tweet about Laravel, including Taylor and others. So, you can find someone to follow on Twitter in this list. I will also link that in the description below.

What do you think about this format of monthly rapid-fire Twitter tips? Should I continue with the next episode in the next month? Let me know in the comments below. That's it for this time, and see you guys in other videos.

## July 2024

Hello guys. In this video, I want to continue the new monthly tradition of reviewing the tweets from the past months—the best ones, the most popular ones, the most liked ones—with Laravel and PHP tips from myself and the Laravel community on Twitter. So, in this video, tweets from July. I counted 11, but maybe there will be more. Let's go without further ado.

### Tip 1

The first one comes from Jason Beggs [@jasonbeggs](https://x.com/jasonlbeggs), and he suggests a middleware to replace something in your path in the route, in the string. Like, for example, redirect all requests with uppercase letters to lowercase equivalents. So, you can create a custom middleware replacing the path and query string with `Str::lower()` and then redirect to that new string. For example, Jason's example is location "Atlanta" with uppercase `A`, and it would auto-redirect with lowercase `a`. So, this is tip number one.

```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectUppercase
{
    public function handle(Request $request, Closure $next): Response
    {
        $path = $request->path();
        $query = $request->getQueryString();

        if (($lower = strtolower($path)) !== $path) {
            $lower = $query ? ($lower . '?' . $query) : $lower;

            return redirect($lower);
        }

        return $next($request);
    }
}
```

### Tip 2

The next tip comes from myself. I'm tweeting Laravel docs, like tweet by tweet, piece by piece, that I find, and this one got pretty popular with 84 likes, so I'm repeating it here on YouTube. Did you know that you can send notifications not just with `$user->notify()` with a specific user in your database, but you can send notifications to any email, any Slack channel, or any SMS phone number if it is configured in your system, without that user being in your database? This is called "On-Demand" notifications.

```php
<?php

use Illuminate\Broadcasting\Channel;
use Illuminate\Support\Facades\Notification;

Notification::route('mail', 'taylor@example.com')
    ->route('vonage', '5555555555')
    ->route('slack', '#slack-channel')
    ->route('broadcast', [new Channel('channel-name')])
    ->notify(new InvoicePaid($invoice));
```

### Tip 3

Tip number three comes from Andrew Schmelyun [@aschmelyun](https://x.com/aschmelyun), and this is two-in-one tips about Carbon. So, in the first tip, Andrew wanted to round to the nearest 30 minutes, and this was his solution: `round()` timestamp with mathematical calculation. And this snippet works well. But then, a day after that, Andrew tweeted another thing—he had no idea that the Carbon method existed. The method is called `roundMinute()`, and it was suggested by Nuno Maduro [@enunomaduro](https://x.com/enunomaduro) here on Twitter. So, you can try it out in your project and see what would be the results with different parameters of `roundMinute()`.

```php
<?php

public function definition(): array
{
    return [
        'starts_at' => Carbon::createFromTimestamp(
            $this->faker->dateTimeBetween('-1 month', '+1 month')->getTimestamp()
        )->roundMinute(15),
        'is_confirmed' => $this->faker->boolean,
    ];
}
```

### Tip 4

The next tip comes from Oussama Mater [@OussamaMater](https://x.com/OussamaMater), and I do recommend following him on Twitter; his tips are really good and he's pretty consistent with them on Twitter. So, did you know—I didn't, for example, this was news to me because I haven't really used it actively—that every request in Laravel has its own unique so-called "fingerprint"? So, a random long string built using the domain, URL, method, and IP address. So, pretty unique thing. So, if you need to have some kind of identifier for the request, for example for caching, `fingerprint()` is a good example.

```php
<?php

// Generates a unique fingerprint using the domain, URI, method, and IP address
request()->fingerprint() // fbb969117edfa916b86dfb67f11decf1e336df0
```

### Tip 5

The next tip comes from myself. I'm picking my own personal tweets that got popular, so it's a reminder about performance that you shouldn't load all the data if you need just some of the data from the database. For example, if you need products with orders but just the sum of the orders count or order price, something like that, this piece of code would still load all the orders table although you need just summarizing numbers. So, instead of doing this, you should do `withCount()` or `withSum()` or whatever, with aggregate functions, to load only the data that you need. And this is the difference between non-optimized and optimized RAM and seconds or milliseconds. In the example of, from what I remember, 100K orders in the database. And the emphasis here is not that much about the time that it takes, but also about memory, because your server may run out of memory and stop loading all your project at all. So, this is the example: 145 MB for one user locally, but imagine 10 simultaneous users or 100 users and your server would be taken down pretty quickly.

```php
<?php

// Bad: loads all orders
$products = Product::with('orders')->get();
$product->orders->count() ... $product->orders->sum('order_price')

// Good: loads only aggregates
$products = Product::withCount('orders')
    ->withSum('orders', 'order_price')->get();
$product->orders_count ... $product->orders_sum_order_price
```

### Tip 6

The next tip is kind of funny but sweet and elegant, and it comes from Newton Job [@_newtonjob](https://x.com/_newtonjob). Did you know that you can create a notification for a birthday wish, for example? This is an Artisan command that you would execute with `php artisan notify`. Inside, you send the notification with `HappyBirthday` notification class, and you schedule that yearly on 21st of July, which was exactly the date of when that tweet was posted. So, I guess it was his own celebration for his own birthday. Sweet.

```php
<?php

Artisan::command('notify', function () {
    $me = User::whereName('Newton Job')->first();

    $me->notify(new HappyBirthday); // 🎉
})->yearlyOn(7, 21);
```

### Tip 7

The next tip is a bit untypical. It comes from Arvid Kahl [@arvidkahl](https://x.com/arvidkahl), who is not a Laravel developer; he's an active entrepreneur. I've been following him for many years, and recently his latest startup is on Laravel, and he's building it himself. But he's not experienced enough—he's okay, as he would say—but he's using AI extensively to sometimes generate the code, sometimes collaborate. And the latest example was pretty fascinating with Anthropic AI and Claude. Look at the example—actually, I'm not sure if I can zoom it in enough, probably not, but I will read the prompt: "Let's create a Laravel class that acts like an internal queue where it takes an item with an ID and priority, and then allows consumers to fetch a new item, prioritizing high priority items over low priority ones. It's a first-in, first-out queue, and it's very performant." And basically what AI generated is on the right side: class `PriorityQueue` with the methods inside and algorithm implemented exactly as the prompt suggested. So, this is just one example, and I will link the tweet in the description below. But the message is this: if you haven't tried AI to generate some parts of your code, then you are likely missing out. Of course, it's a separate job to make the prompts correct, to avoid silly mistakes and incorrect things, but the current generation of AI code generators seems to be significantly more powerful than the first generations of ChatGPT. So, just try AI tools—whatever tools you prefer—in your projects and see for yourself.

```php
<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class PriorityQueue
{
    private Collection $highPriorityQueue;
    private Collection $lowPriorityQueue;
    private const MAX_QUEUE_SIZE = 1000;
    private const HIGH_PRIORITY = 'high';
    private const LOW_PRIORITY = 'low';
    private const CACHE_KEY = 'priority_queue';

    public function __construct()
    {
        $this->loadFromCache();
    }

    // ... methods like enqueue, dequeue, isEmpty, count
}
```

### Tip 8

Okay, we have four tips left on my list, and here's the next one, again from Oussama Mater [@OussamaMater](https://x.com/OussamaMater): abbreviate numbers. This is a pretty quick one, not much to comment. This came from Laravel 10, from what I remember, the `Number` class, and one of the methods is `abbreviate()`, which returns `1K`, something `K`, or `1.23M`, `4` million. Very useful on dashboards where you don't have much space and you need to abbreviate the numbers.

```php
<?php

use Illuminate\Support\Number;

$number = Number::abbreviate(1000); // 1K
$number = Number::abbreviate(489939); // 490K
$number = Number::abbreviate(1230000, precision: 2); // 1.23M
```

### Tip 9

The next tip is pretty long and comes from Aniket Magadum [@magadum_aniket](https://x.com/magadum_aniket): resource file for polymorphic relationship loading the likable resource with conditions. So, you can use Eloquent API Resource inside of another API Resource, which is exactly what is happening here, but `resource` name class is automatically built by `class_basename()` and prefix like `App\Http\Resources` and suffix `Resource`. And this example is about Eloquent API resources, but the idea here is that you can build and generate the full class name of any Laravel class with prefixes and suffixes and then create the class instance with whatever parameter you want.

```php
<?php

// Example of dynamically constructing a Resource class name
$resourceClass = 'App\\Http\\Resources\\' . class_basename($model) . 'Resource';
return new $resourceClass($model->load('likable'));
```

### Tip 10

The next tip comes from Dan Matthews [@danmatthews](https://x.com/danmatthews), and it's about generating a string, a certain key for use with the cache. But the thing is that you can pass `string` or `array`. So, if it's an array, it would be imploded into one string, and then would return `md5()` if it's longer than 200. And then this is the usage: `Cache::get()`, and this is how the key for the cache is generated—team ID one, for example, then separator symbol, this one, then another separator symbol, and then the key itself.

```php
<?php

function makeKey(string|array $key) {
    if (is_array($key)) {
        $key = implode('|', $key);
    }

    if (strlen($key) > 200) {
        return md5($key);
    }

    return $key;
}

$data = Cache::get(
    makeKey([
        $this->team->id,
        $this->user->id,
        'my-data-key'
    ])
);
```

### Tip 11

And the final tip from this video comes from The Laravel Dev [@TheLaravelDev](https://x.com/TheLaravelDev), which will be pretty quick about optimization. And this is not about Laravel; this is more about PHP. If you have an `if` statement with a few conditions, start with the fastest and finish with the slowest one. Probably, in reality, in most cases, the fastest is a local `if` condition and the slowest would be any query to the database or any external third-party provider or something like that, because if any of the fastest methods fails, then the Laravel or PHP interpreter wouldn't even run the third condition, because the logic is this: whatever the first fails, then everything fails, and we don't even check those that come afterward.

```php
<?php

if (
    $this->fastestMethod()
    && $this->slightlySlowerMethod()
    && $this->slowestMethod()
) {
    // Your code here
}
```

So, yeah, these are the Laravel and PHP tips from July. What did you like the most? Anything new that you have learned? Share in the comments below. And I will continue this monthly tradition, so in the first days of September, expect a video about August tweets. And, of course, follow me on Twitter at [@PovilasKorop](https://x.com/PovilasKorop) if you want to get those tips and tweets faster than in one month's time. That's it for this time, and see you guys in other videos.

## August 2024

Hello guys. In this video, we will continue a monthly tradition which you seem to like, which is monthly tips and tricks from Twitter that I gathered over the month. So in this video, in September, this will be a recap of August tweets. I've gathered around 12 or so, let's see how many there will be. So, without further ado, let's begin.

### Tip 1

The first tip comes from myself, and by the way, those tips are not necessarily about Laravel. In this case, it's about SQL, which is an advice before you run any `DELETE` or `UPDATE` statement in SQL, in your SQL editor, SQL client: please run the `SELECT` statement with the same condition. It may be `SELECT` all records or `SELECT COUNT(*)`, just to check how many records you are updating, because otherwise you may update or delete wrong records. And ideally, you do not retype that condition; you just change the `SELECT` to `UPDATE` and `DELETE` to avoid any typos or mistyping. And also, in the comments to that tweet, which received 200 likes, there are a few good suggestions about transactions, so I will link that tweet in the description below and you may read all the comments with better ideas.

```sql
-- Before you run this SQL query:
DELETE FROM companies where active = 0

-- Or this one:
UPDATE companies set active = 1 where active = 0

-- Please PLEASE run this query:
SELECT * FROM companies where active = 0

-- Thank me later.
```

### Tip 2

The next tip comes from Oussama [@OussamaMater](https://x.com/OussamaMater): filtering only real emails. What does it mean? Real emails, to avoid any bouncing of the emails that do not actually exist. One of the validation rules in Laravel is called `dns`, so you may add to your email `required|email` and then `email:dns`, which will filter out the obviously fake email addresses.

```php
<?php

public function store(Request $request): RedirectResponse
{
    $validated = $request->validate([
        'email' => 'required|email:dns'
    ]);
    // ...
}
```

### Tip 3

The next tip is about PHP and about the `explode()` PHP function. I've noticed this slide while attending Laravel in Denmark, Laravel Live Denmark. Did you know that you can use the `explode()` PHP function, like exploding by dash, and specify not the array as a result, but specifically the first variable? For example, if you care about the first part only, you may have this syntax. And also, I retested similar syntax later after I got back from that conference; it does actually work. So, with these brackets, you may specify just one variable or a list of variables you're expecting from the `explode()`, only the ones that you actually care about. And this tweet is also valuable from the comments, so there are 22 comments and more discussions about how that actually works, with a few alternative options like `list()` or explaining that it's actually a destructuring thing. It's not specifically related to `explode()` functionality, so again, I will link that tweet in the description below and you may read all the context.

```php
<?php

$language = "en-US";

// Instead of:
// $parts = explode("-", $language);
// echo $parts[0];

[$languageCode] = explode("-", $language);
echo $languageCode; // en
```

### Tip 4

The next Laravel tip, or in fact it's a long tweet from Benjamin [@benjamincrozat](https://x.com/benjamincrozat), but I did want to include that in this month's list because it's a very good kind of a write-up of the main things that you need to know about Eloquent performance or Laravel performance in general. The most common problem is slow queries and you need to debug them, then double-check your loops because the loops will perform multiple operations, and a few more tips from Benjamin, like about Livewire caching. So, kind of a good checklist of what to check to improve the performance.

### Tip 5

The next tip comes from myself again. Did you know that you can `dd()` the SQL for debugging purposes? So, instead of `get()`, you may do `ddRawSql()`, which appeared in Laravel 10, from what I remember, and there are more methods. So, I've opened the article on Laravel News about that, where Tobias [@tobias_petry](https://x.com/tobias_petry) actually released that function into Laravel; he's the author of the pull request. And the problem was the parameters. So, from Laravel 10, it actually shows the value of the parameters instead of question marks, which happened before. Before Laravel 10, it used to be `toSql()` or just `dd()`, but it would not show the parameters. From Laravel 10, it does.

```php
<?php

User::where('is_admin', false)->ddRawSql();

// Output:
// "select * from `users` where `is_admin` = 0"
// vendor/laravel/framework/src/Illuminate/Database/Query/Builder.php:3945
```

### Tip 6

The next tip is kind of two-in-one by two different people. So, Nuno Maduro [@enunomaduro](https://x.com/enunomaduro), core team member, is advising to add `Model::shouldBeStrict()` in the `AppServiceProvider` to achieve these three things: so prevent lazy loading and a few more things. And I will link that in the description below, the documentation around that. And also, a similar tweet by Oussama [@OussamaMater](https://x.com/OussamaMater): prevent N+1 query issues, again in your `AppServiceProvider`. You may have `preventLazyLoading()`, but also specify what to do in case that violation happens. You may log it somewhere or inform someone or something like that.

```php
<?php

/**
 * Configure the application's models.
 */
protected function configureModels(): void
{
    Model::unguard();

    $this->app->isProduction() || Model::shouldBeStrict();
}
```

### Tip 7

Okay, and we have a few more tips from myself here on my list. So, one of those is `class_uses()` and this is an example from our own Laravel Daily source code. And in the models, we use a trait called `Searchable` from Laravel Scout. And then, elsewhere outside of the models, for example, in the Laravel Scout extended Aggregator, in this case, you may check if a specific model class or any class uses a trait. So, in our case, we're searching for `Searchable`. If `class_uses()` that `Searchable` like this, then we need to enable Laravel Scout for that. This is just a specific example, but the general idea is the PHP function called `class_uses()`, which checks if a specific trait is enabled on a specific model.

```php
<?php

use AlgoliaScoutExtended\Searchable\Aggregator;
use Laravel\Scout\Searchable;

class ContentIndex extends Aggregator
{
    protected $models = [
        Course::class,
        Lesson::class,
        Video::class,
    ];

    public function shouldBeSearchable()
    {
        if (array_key_exists(Searchable::class, class_uses($this->model))) {
            return $this->model->shouldBeSearchable();
        }
    }
}

// app/Models/Course.php:
use Laravel\Scout\Searchable;

class Course extends Model implements HasMedia
{
    use Searchable; // <- The code above checks if Model uses THIS Trait
    // ...
}
```

### Tip 8

Another tip is about PHP and about the `filter_var()` method, and I had a separate video on that on my channel already. But one of the examples was: did you know that you can filter, validate URLs? The most common use case of `filter_var()` I see is to validate email, but also, for example, like in this case, you may add `https` prefix if it doesn't exist. If, for example, someone enters `laraveldaily.com` without the prefix, you may have `filter_var()` and then add that prefix manually.

```php
<?php

function filterURL(string $link): string
{
    return filter_var($link, FILTER_VALIDATE_URL)
        ? $link
        : "https://$link";
}

echo filterURL("https://laraveldaily.com");
// Returns unchanged "https://laraveldaily.com"

echo filterURL("laraveldaily.com/courses");
// Returns "https://laraveldaily.com/courses"
```

### Advice 1

And finally, in this video, three kind of general pieces of advice, not specifically tips.

**Advice number one**: It really depends. This is my hat in the video. I will actually just put that on. So yeah, this is the purpose of that hat, cap, so it depends on the situation. And this example of a tweet kind of strikes me with the amount of equal, almost equal votes for each option. And Laravel is full of such examples where it's a totally personal preference which structure or which method, helper to use. So, in this case, you can do `abort(403)` or use a more human-readable way with the constant.

### Advice 2

**Another piece of advice**: Be careful with tutorials that are not from trusted sources, also with tutorials by AI, because I found recently a tutorial about creating a package with this command that doesn't actually exist, which probably means that this article was generated at least partially by ChatGPT or something similar, because ChatGPT hallucinates quite often, using some methods or structures that do not actually exist. So, for example, when you get to a tutorial and try to run this, you would get an error.

```bash
php artisan make:package MyPackage
# ERROR: Command "make:package" is not defined.
```

So yeah, in these days and age of AI, I would really advise to check, double-check the sources. Who are you reading from?

### Advice 3

**And the final thing**—not a tip, not an advice, but an article I want to re-emphasize as kind of the top thing from August, which received 150 likes. It's my article link, to my article recapping everything that was said by Taylor Otwell [@taylorotwell](https://x.com/taylorotwell) at Laracon US 2024. It's pretty huge: Socialite, Laravel Cloud, Inertia vs. Code, and stuff like that. When they're all released, of course, I will shoot videos about them, but for now, this Laracon US announcement kind of marks the new phase of Laravel as a framework, in my opinion. And similar was said by Aaron Francis [@aarondfrancis](https://x.com/aarondfrancis) on stage of Laracon US. So, if you're not familiar with those new announcements, I will link the tweet in the description below so you may read my full recap.

So yeah, these were the most kind of popular tweets from August. To be honest, Twitter became a bit worse in recent months or even weeks in terms of reach and likes and engagement, so I'm not sure if next week will be the same format of me picking the best tweets according to likes. Likes is not a great indicator anymore, so I'll figure something out. But did you like those random tips and tricks and thoughts? Do you have any comments about any of them? We can discuss in the comments below.

And also, I want to remind you that this week we have a promotion called "Back to School," 40% off Premium membership for Lifetime or first year of yearly membership for Laravel Daily, where you receive all the premium membership benefits like courses, deep dive tutorials, access to repositories, future courses, Discord, and you also support others and support me that I can do free YouTube videos like this one you're watching right now. That's it for this time, and see you guys in other videos.

## September 2024

Hello guys. Confession: in this month of October, I totally forgot about our new monthly tradition of tips and tricks from Twitter every month, and you didn't remind me of that in the comments, seriously. So, yeah, a bit later than usual—it should have been in the beginning of October for the September—but better late than never. Let's recap the interesting things on Twitter, tips and tricks on Laravel and PHP from September. I think it's about eight or nine tips. So, without further ado, let's go.

### Tip 1

The first tweet comes from Oussama [@OussamaMater](https://x.com/OussamaMater): the `Conditionable` trait. So, let me zoom that in. So, yeah, there's a trait called `Conditionable` that comes from the vendor in Laravel, and if you use that on any class, then when calling that class, you can do something like this. Instead of adding `if` statements with some conditions, you can do one-liners: call the class and then chain `when()` this then callback function, `when()` that another callback function. I don't remember using that personally, and I didn't even know about that, but it's cool to know that Laravel has that `Conditionable` trait if you want to use that anywhere.

```php
<?php

use Illuminate\Support\Traits\Conditionable;

class NotificationService
{
    use Conditionable;

    public function sendEmailNotification()
    {
        echo "Email notification sent.";
    }

    public function sendSmsNotification()
    {
        echo "SMS notification sent.";
    }
}

$notificationService = new NotificationService;

$shouldSendEmail = true;
$shouldSendSms = false;

// Instead of this
if ($shouldSendEmail) {
    $notificationService->sendEmailNotification();
}
if ($shouldSendSms) {
    $notificationService->sendSmsNotification();
}

// You can do this 🔥
$notificationService
    ->when($shouldSendEmail, fn(NotificationService $service) => $service->sendEmailNotification())
    ->when($shouldSendSms, fn(NotificationService $service) => $service->sendSmsNotification());
```

### Tip 2

The second tip comes from myself, and it's about migrations or about general code readability for that matter. If you have a migration with a lot of fields, it's beneficial to first separate them into kind of groups or code blocks, and then add some comments to make it clear which field works in which way. So, this is much more readable in my personal opinion than if you just list all the fields one by one without any spaces. I know it's kind of obvious for many of you, but I've seen so many migration files just bombarding the columns that I wanted to emphasize that. And, of course, there's a question whether that table should be split into a few tables—that's a separate topic—but this tip was about specifically code readability with the example of migrations.

```php
<?php

Schema::create('employees', function (Blueprint $table) {
    $table->id(); // Will act as "Payroll Number"

    // Personal information
    $table->string('first_name');
    $table->string('middle_name')->nullable();
    $table->string('last_name');
    $table->date('birth_date');
    $table->string('social_security_number');

    // Contact information
    $table->string('address')->nullable();
    $table->string('city')->nullable();
    $table->foreignId('state_id')->constrained();
    $table->string('zip_code')->nullable();
    $table->string('phone')->nullable();
    $table->string('cell_phone')->nullable();
    $table->string('email')->nullable();
    $table->string('emergency_contact_phone')->nullable();
    $table->string('emergency_contact_name')->nullable();
    $table->string('emergency_contact_relationship')->nullable();

    // Employment information
    // ...
});
```

### Tip 3

The next tip comes from Newton Job [@_newtonjob](https://x.com/_newtonjob). It's about pivot tables and about the method called `withPivotValue()`. Did you know about it? Let's take a look at the example. So, you have `belongsToMany`—typically normal Eloquent method—then you attach the author, and then there's `wherePivot`. I'm not sure if you knew about it, so you can get the users and query pivot. Or, instead, there's this `withPivotValue` which allows you to create separate relationships between the same tables with some conditions, and then whenever you need that in a controller or elsewhere, you just call the method without the condition in the controller, because the condition is already included in the relationship itself. So, then in the controller, you just do `authors()->attach()` or `editors()->attach()`, calling that specific relationship.

```php
<?php

// INSTEAD OF:
class Post extends Model
{
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'post_user');
    }
}

// Attach an Author:
$post->users()->attach($user, ['type' => 'author']);
// Get Authors:
$post->users()->wherePivot('type', 'author')->get();

// Attach an Editor:
$post->users()->attach($user, ['type' => 'editor']);
// Get Editors:
$post->users()->wherePivot('type', 'editor')->get();

// DO THIS:
class Post extends Model
{
    public function authors(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'post_user')
            ->withPivotValue('type', 'author');
    }

    public function editors(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'post_user')
            ->withPivotValue('type', 'editor');
    }
}

// Attach an Author:
$post->authors()->attach($user);
// Get Authors:
$post->authors;

// Attach an Editor:
$post->editors()->attach($user);
// Get Editors:
$post->editors;
```

### Tip 4

The next tip comes from myself, which became almost the most viral tweet of the month from myself. It was a two-minute video, and I will link that in the description below so you can watch that. But basically, before running `php artisan test`, please, please make sure that you're working with the testing database. And in the reply to this tweet, many people confessed that they burned from that many times—accidentally or without knowing that running `php artisan test` on the live database wipes the data without possibility to get it back. So this is mostly the tip for beginners. So, do your configuration in `phpunit.xml` or `.env.testing` before running `php artisan test` for the first time. The example in the video came from Laravel Breeze, which includes tests by default, so you can install Laravel Breeze starter kit, play around, and then immediately run `php artisan test` because the tests are included. But if you don't configure the database, that would be executed on your main database, and you do not want that. Again, the video will be in the description below.

### Tip 5

The next tip comes from Aniket [@magadum_aniket](https://x.com/magadum_aniket), and it's also about testing, but it's about rare edge cases when sometimes the test may pass or fail depending on the data that is generated by Faker. So, in factories, for example, you generate some fake data, and sometimes that fake number is causing the test to pass in most of the times, but sometimes it fails if it generates a negative number, for example, lower or higher number, or for example generate a string with quotes or apostrophes inside, which often breaks the text comparison. So, this is the scenario, and one of the solutions to that is to have a `repeat()` method for specific tests to ensure, or to increase the probability that tests do not fail in many cases, if you run that multiple times. Of course, a better way to approach that is to identify the fake data, the testing data, to be specifically as close as possible to the expected data in reality, but you never know. So, sometimes it is worth running the same test multiple times with different fake data and identify the edge cases where the test would fail.

```php
<?php

it('generates consistent order totals', function () {
    $order = Order::factory()->hasItems(5)->create();
    $total = $order->calculateTotal();

    expect($total)->toBeGreaterThan(0);
})->repeat(30); // Repeat the test 30 times to ensure order totals are consistent
```

### Tip 6

The next tip comes from Ash Allen [@AshAllenDesign](https://x.com/AshAllenDesign), and we're not running away from testing again and from faking the data again. So, if you generate some random strings for your testing, for example, sometimes you don't want that random to be totally random. So, here's an example: you define that random string is actually `'Laravel!'`, and then whenever you call that `random()` somewhere else, it will return your hardcoded string for that only for that case. I know it's pretty edge-case scenario and pretty rarely happens, but it was cool to me to know that that feature exists in Laravel, so you can override the randomness for strings.

```php
<?php

// You can define what should be returned when calling "random":
Str::createRandomStringsUsing(fn () => 'Laravel!');

// Now when we call "random", it will return "Laravel!"
$randomString = Str::random();

// $randomString is equal to: "Laravel!"

// 🔥 This is really useful when you want to assert against a string
// that is built using the "random" method.
```

### Tip 7

The next quick tip comes from Backpack for Laravel [@laravelbackpack](https://x.com/laravelbackpack). Their Twitter account is pretty active recently in giving the tips. The screenshot is pretty blurry, but you still see the essence. If you want to update the data but not update the `updated_at` column, you just set `$timestamps` to `false`. For that specific case, you call the `save()` method, and then `updated_at` would not be updated—only the field that you provided for the object of Eloquent will be updated in the database.

```php
<?php

$product->stock = 2;
$product->timestamps = false;
$product->save();
```

### Tip 8

The next tip comes from Newton Job [@_newtonjob](https://x.com/_newtonjob) again, and you can already see the people repeating names in those videos of tips and tricks. So, do follow them because they post more tips, not only the ones that I publish here on YouTube. So, Newton Job suggests that if you have this structure, so user with posts with some conditions, and the condition is that posts that have comments on and published in the future—as I understand—a quicker way, a shorter way, is to use `whereRelation`. So, you can use `whereRelation` on multiple levels. To be honest, I haven't tried that tip. I have a small suspicion that maybe it doesn't work in all cases, so please try it out yourself. But if it does work, then the syntax is very elegant. That's why 500 likes on Twitter. Here, also, I'm not sure if that `null` works exactly as expected because with `null`, Laravel has different syntax if you do that on an Eloquent query or in collections, from what I remember. Anyway, if it works as expected, you can provide the array of conditions and condition may be bigger than, or just the value, or `null`, and you can do that two levels deep with `hasMany` relationships. Again, please try it out in your projects.

```php
<?php

// If you need to do this...
User::whereHas('posts', function ($query) {
    $query->whereHas('comments', function ($query) {
        $query->whereNull('published_at')
            ->where('created_at', '>', now())
            ->where('status', 'pending');
    });
})->get();

// You can also do this...
User::whereRelation('posts.comments', [
    ['published_at', null],
    ['created_at', '>', now()],
    ['status', 'pending']
])->get()
```

### Tip 9

And the final tip I want to end this video on kind of a philosophical note. The tip comes from me: 'How you do anything is how you do everything.' There is a quote—I'm not sure about the author—but I posted this example. This classical example that `User::all()` is what we often do, but instead, we should adopt the habit to select only what we need, use pagination when we need, and basically optimize the queries on small amounts of data. And that's why this example got 160 likes. It's not about that specific example of selecting the fields; it's about the habit of thinking what can go wrong with performance on a bigger amount of data. So, quite often we write the code quickly like this for the time being, with the goal of delivering this feature for this project as soon as possible. But quite often it takes only roughly one extra minute or even seconds to specify something additional—condition, additional query, additional fields, or something like that—to ensure that the same query would work performant (I'm not sure if it's even a word) if the project grows and if your database is much bigger.

```php
<?php

// Bad: Loads all columns
$users = User::all();

// Good: Load only the needed columns
$users = User::select(['name', 'email'])->get();
```

So, yeah, these are the tips and tricks from September on Twitter. Again, monthly tradition, and I hope I will not forget that in the first days of November to recap the October tweets. Which one did you like most? Maybe you disagree with something? Let's discuss in the comments below. That's it for this time, and see you guys in other videos.

## October 2024

Hello guys. On this channel, we have a monthly tradition of gathering tips and tricks from Twitter over the last month. So, time for October recap, now publishing it in November. It will be roughly around 15 tips and tricks or so. Let's go.

### Tip 1

The first tweet comes from Oussama Mater [@OussamaMater](https://x.com/OussamaMater) here, and it's about Carbon. Have you ever needed to have a difference in dates but with some condition? Let me zoom in on that example. So, this is the image, you have `$start` and `$end`, and for example, you want to not count the weekend days. So, there is a function `diffInDaysFiltered()` and then you define that filter whether the date is weekend or not. So, as you can see in the example, `$days` is 10, but the result of `diffInDaysFiltered()` is 8.

```php
<?php

$start = now();
$end   = now()->addDays(10);

// This will count only weekdays between the two dates 🔥
$weekdays = $start->diffInDaysFiltered(fn (Carbon $date) => !$date->isWeekend(), $end);

$weekdays; // 8
```

### Tip 2

The second tip comes from myself, and it's actually the news about Laravel. They released a new way of installation. This is aimed at total beginners, and this is the screenshot from the docs. You do `curl -s https://laravel.build/example-app | bash`, it will install PHP, Composer, and Laravel installer. And this is the first tweet I tweeted about it on October 9th. But then, a week later, I noticed that they changed something in the docs. So, if you compare the Laravel docs now with the version like a month ago or so, you will notice this difference. Let me zoom that in. Basically, `composer create-project` isn't even mentioned in the docs anymore. It still works and you can still use it; it's not removed, it's not deprecated, anything. But since Laravel docs are aimed mostly at beginners in Laravel, they decided to make that `laravel.new` kind of the official way to minimize the fragmentation. Because historically, even I remember that Laravel had too many ways to install it—many ways to install the same tools, many starter kits, and fragmentation which basically confused new developers.

And also, related to that, in the docs, they removed `php artisan serve` in favor of the new command `composer run dev`. And what that `composer run dev` does, it will start not only the PHP server but also the queue worker and the Vite development server. This is optional again, you can still use `php artisan serve`. It's just changes in the docs, so you would not be surprised if next time you read the docs and you don't find `composer create-project` or `php artisan serve`.

### Tip 3

The next quick tip comes from Harris Raftopoulos [@harrisrafto](https://x.com/harrisrafto) here, who's really active on Twitter lately, showing how to update JSON columns with arrow syntax that works with those databases specified here. Here's the screenshot, zoomed in. Just use `DB::table()->update()` with the `->` syntax for the JSON column.

```php
<?php

DB::table('users')
    ->where('id', 1)
    ->update(['preferences->theme' => 'dark']);
```

### Tip 4

The next tip comes from LaraShout [@larashout](https://x.com/larashout), and it's about the `once()` function, `once()` helper, global helper in Laravel. So, it doesn't require any `use` on top. It's kind of like a cache. You can do a callback function here, and that `once()` will save it for the whole request of Laravel. So, during one page, if you call the same function twice, one of the ways is of course to save that into a variable, but maybe `once()` is more elegant sometimes. But as usual with caching, my comment is: be careful with caching, know when the data comes from cache and when it needs to be recalculated.

```php
<?php

function expensiveCalculation(): int {
    return once(function () {
        return array_sum(range(1, 100000));
    });
}

expensiveCalculation(); // 5000050000
expensiveCalculation(); // 5000050000 (cached)
```

### Tip 5

The next tip comes from myself, but actually the history is from Aaron Francis [@aarondfrancis](https://x.com/aarondfrancis) tweet. So, he tweeted his example on Twitter, and I've noticed this thing, this line of code, zoomed in, where `doesntHave` a query of type `EventType::SummaryAttempted` happened after. What is that syntax? That syntax is Local Scopes, and I've tried to guess what's inside that model. So, `scopeOfType` with parameter of type, which adds that `where` condition, then becomes `ofType` here. Similarly, `scopeHappenedAfter` with the parameter of time, adds `where` condition here, and then it becomes `happenedAfter`. And the most elegant part is that you can combine those scopes, chaining them like here Aaron did in his example.

```php
<?php

// app/Models/Video.php
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Video extends Model
{
    public function scopeOfType(Builder $query, string $type)
    {
        $query->where('type', $type);
    }

    public function scopeHappenedAfter(Builder $query, string $time)
    {
        $query->where('created_at', '>', $time);
    }
}
```

```php
<?php

Video::query()
    ->whereNull('summary')
    ->whereNotNull('markdown_transcript')
    ->whereDoesntHave('events', function ($query) {
        // We haven't attempted in 24 hours
        $query->ofType(EventType::SummaryAttempted)->happenedAfter(now()->subHours(24));
    })
    ->inRandomOrder()
    ->limit(10)
    ->get()
    ->each(function ($video) {
        // ...
    });
```

### Tip 6

The next tip comes from Aniket Magadum [@magadum_aniket](https://x.com/magadum_aniket) here, and it's about pivot tables. Did you know that you cannot just create the pivot table in migration and then define the `belongsToMany` between two models, but also you can create a separate pivot model for that pivot table that extends `Pivot`? It doesn't extend `Model`. And then from that table, you can add more columns inside and also use more relationships like this. Again, I will zoom that example in. So, for example, you have `role_user` with two columns `role_id` and `user_id`, but also there could be the third column `assigned_by` with the foreign key. And then what you're able to do is not only access the `role` pivot as a model but also use the relationships from inside of it. So, you can do something like `$pivot->assignedBy->name`.

```php
<?php

use Illuminate\Database\Eloquent\Relations\Pivot;

// Pivot Model with the relationship defined
class RoleUser extends Pivot
{
    public function assignedBy()
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }
}

// Example Usage:
$user = User::find(1);

foreach ($user->roles as $role) {
    // Access the pivot model
    $pivot = $role->pivot;

    // Accessing the user who assigned the role
    $assignedByUser = $pivot->assignedBy;

    echo "Role: {$role->name}, Assigned by: {$assignedByUser->name}\n";
}
```

### Tip 7

The next tip is kind of three in one. So, Jack Ellis [@JackEllis](https://x.com/JackEllis) posted on Twitter that there's a `data_get()` global helper in Laravel that allows you to retrieve a value from a nested array or object. That's the important part—it's not just for array, it's for `data_get()`. So, you don't need to convert objects to arrays to work with them like arrays. And this is particularly useful when you don't even know what will come. It may come as an array or an object from somewhere, the data, and then you use `data_get()`, so both would work.

```php
<?php

$data = ['products' => ['desk' => ['price' => 100]]];

$price = data_get($data, 'products.desk.price');

// 100
```

But then also, related from Aniket [@magadum_aniket](https://x.com/magadum_aniket), another way for getting the data from multi-dimensional arrays, objects, or a mix of both, is covered by `fluent()`. So, this is the example. You create a `fluent()` object with an array of multi-dimensional data, and then you `dump` `data.user` or `data->user` as an object. Also, `data_get()` would work with dot notation.

```php
<?php

// Creates a fluent object with nested 'user' data
$data = fluent([
    'user' => [
        'name' => 'Aniket Magadum',
        'contact' => [
            'email' => 'aniket@example.com',
            'phone' => '9898245612',
        ],
    ],
]);

// Accesses 'user' key as an array
dump($data['user']);

// Accesses 'user' key as an object
dump($data->user);

// Uses dot notation to access 'email' within 'contact'
dump($data->get('user.contact.email'));

// Attempts to access a non-existent 'address' key; returns null instead of an error
dump($data->get('user.name.contact.address'));
```

And a similar example from Amit Merchant [@amit_merchant](https://x.com/amit_merchant) the same month. Two people tweeted about it, maybe seeing each other or not. So, this is another example: data in an array, then you get `fluent()`, and then you can call `get()` in a chain right away. So, we don't even need to create that object separately. It may be in the same line, in one-liner.

### Tip 8

The next tip, very quick one, from LaraShout [@larashout](https://x.com/larashout). Did you know that you can do `File::json()` to read the JSON structure instead of separately getting the file content and then doing `json_decode()`? Just call `File::json()`, it's shorter.

```php
<?php

// ✅ Laravel 10+
$settings = File::json('settings.json');

// 😴 Before Laravel 10?
$fileContent = File::get('settings.json');
$settings = json_decode($fileContent);
```

### Tip 9

The next tip comes from myself. While working with Pest on one of the courses, I discovered or I reused the example of datasets. And some people on Twitter were surprised that datasets do not have to be static. So, you can repeat the same test with different sets of data, and that set may be created on the fly with factories. So, this is what we used in one of the courses to test that some feature is working with different roles that are covered by factory methods.

```php
<?php

// Example of a non-static dataset in Pest
it('can create an order for different user roles', function (string $role) {
    $user = User::factory()->{$role}()->create();
    // ...
})->with([
    'admin',
    'manager',
    'customer',
]);
```

### Tip 10

Next two tips, I will kind of group them together. It's again from Oussama Mater [@OussamaMater](https://x.com/OussamaMater) and about Carbon. It seems like Oussama has been reading Carbon docs or something like that, so a lot of tips from there. But actually, Carbon is kind of a hidden gem—a lot of hidden gems inside of the docs. So, here are a few of them. So, you can have one Carbon object of date, and then you can compare which of the other two dates is the closest or the farthest, the most distant one from the original date. As simple as that.

```php
<?php

use Illuminate\Support\Carbon;

$date = Carbon::parse('2024-05-15');

$date1 = Carbon::parse('2024-01-01');
$date2 = Carbon::parse('2024-05-16');

// You can now check the closest or farthest date 🔥
$date->closest($date1, $date2); // 2024-05-16
$date->farthest($date1, $date2); // 2024-01-01
```

### Tip 11

And then another simple tip from Oussama related to Carbon: if we open in a new tab, there's a property called `age` on any given date. So, that compares that date with today and calculates the age of that person, which may be related to a birthday, for example. So, it works also if you cast some Eloquent column with Carbon.

### Tip 12

The next tip comes from Ash Allen [@AshAllenDesign](https://x.com/AshAllenDesign), and it's about PHP, not that much about Laravel. Null coalescing assignment operator, it's a very difficult name, but it means only three symbols `??=`. And this is a typical example: you want to assign some variable a value if it is null, if it's not null, you don't want to change that. So, this would be a typical way to write that, but with PHP with this operator, it's shorter.

```php
<?php

// Typical way
if ($data === null) {
    $data = 'default';
}

// With the null coalescing assignment operator
$data ??= 'default';
```

### Tip 13

The next tip is also about Carbon but from another angle. It comes from Aniket Magadum [@magadum_aniket](https://x.com/magadum_aniket), and then it is updated with another comment. Let me show you the first problem. So, by default, Carbon changes the original object if you do something like `addMonth()` or any operation. It does not just assign that to a variable, but it also modifies the original object. Here's the zoomed-in version. So, you can use `->copy()` or instead of `Carbon::now()`, you could use a class called `CarbonImmutable`. And this is exactly what the retweet is about. So, Punyapal Shah [@MrPunyapal](https://x.com/MrPunyapal) is suggesting to do it on the next level globally in the Laravel application. So, not just change `Carbon::now()` to `CarbonImmutable::now()`, but also configure it globally somewhere, for example in your `AppServiceProvider`. So, that `configureDates()` function doesn't belong to Laravel. I found another example of `configureDates()` in another blog post. So, for example, in the `AppServiceProvider`, you do some global settings, and one of those settings may be a private function `configureDates()`.

```php
<?php

// AppServiceProvider.php
public function boot(): void
{
    // ...
    $this->configureDates();
}

private function configureDates(): void
{
    Date::use(CarbonImmutable::class);
}
```

### Tip 14

The final tip comes from myself. Not that much of a tip, more like a tweet with a general message, kind of overall message around these tips: there are many ways to do something in Laravel, and also related, many ways to install Laravel locally. So, recently I made a poll about Windows web servers and saw how even the split is. So, yes, Laravel Herd kind of took the market by storm as being kind of the first-party, the official and easy to use, but it's not like 80 or 90% or even 50%. It's a good chance for me to again put on the cap of "it depends". So, any tip that you saw in this video may be depending on your project situation, and you're probably totally fine if you're doing things differently.

What do you think? Which tip resonated with you the most? And as usual, we will continue that tradition next month, gathering tips from Twitter. That's it for this time, and see you guys in other videos.

## November 2024

Hello guys. In this video, I will continue the monthly tradition on this channel to overview the tips and tricks from Twitter for the last month. So here's the series for November. I'm publishing it in December. 12 tips or so about Laravel and PHP. Let's go.

### Tip 1

The first tip from Punyapal Shah [@MrPunyapal](https://x.com/MrPunyapal), which comes from Pinkary source code, is this. Two Eloquent model methods: `isDirty` and `wasChanged`. Roughly about the same thing but in different life cycle moments. So, if you want to check if the property of an Eloquent model was changed before saving that, then you can use `isDirty()` and then after you hit `save()`, then `isDirty()` becomes `false`. But then you can use the other method after saving. So, if the email was changed during that life cycle, comparing previous and current Eloquent model value, then on change on email, you may perform other actions.

```php
<?php

if ($user->isDirty('email')) {
    $user->email_verified_at = null;
}

$user->save();

if ($user->wasChanged('email')) {
    $user->sendEmailVerificationNotification();
}

if (! $user->is_uploaded_avatar) {
    UpdateUserAvatar::dispatch($user);
}
```

### Tip 2

The next tip comes from Aniket Magadum [@magadum_aniket](https://x.com/magadum_aniket), which is about a new feature in Laravel 11.32 which is grouping scheduled commands. So this is the new `routes/console.php` file as I understand in Laravel 11 because it changed. In Laravel 10 and before, it used to be `app/Console/Kernel.php`. Now it's in `routes/console.php` or actually you can use both in Laravel 11 from what I remember. So anyway, if you have more than one command at the same time with the same properties, then you can group them like this, similar to grouping routes. So you group routes with the same middleware prefix and stuff like that. So this is very similar.

```php
<?php

// Before
Schedule::command('reports:generate')
    ->dailyAt('20:00')
    ->onOneServer();

Schedule::command('logs:archive')
    ->dailyAt('20:00')
    ->onOneServer();

// After
Schedule::dailyAt('20:00')
    ->onOneServer()
    ->group(function () {
        Schedule::command('reports:generate');
        Schedule::command('logs:archive');
    });
```

### Tip 3

The next tip comes from Newton Job [@_newtonjob](https://x.com/_newtonjob) here on Twitter and this is about jobs. I'm not sure if you're aware about this behavior at all. So now it's a new syntax to achieve the same thing. But basically, the case is if your queued job is related to some Eloquent model like in this example `ProcessPodcast` which is doing kind of route model binding, just binding to the queued job. But if by that time when the queued job is actually executed, that model is deleted from the database by an external user for whatever reason. That actually happens in real life because sometimes queued jobs are executed after minutes or even after hours since they were scheduled. So, in that case, if you have the property `$deleteWhenMissingModels = true` or a new thing, if you have the PHP attribute on top of the class, then that queued job would not get executed because the model isn't there in the database anymore.

```php
<?php

class ProcessPodcast implements ShouldQueue
{
    /**
     * Delete the job if its models no longer exist.
     */
    public $deleteWhenMissingModels = true;

    public function __construct(public Podcast $podcast) {}
}

// Or with PHP Attribute
#[DeleteWhenMissingModels]
class ProcessPodcast implements ShouldQueue
{
    public function __construct(public Podcast $podcast) {}
}
```

### Tip 4

The next tip comes from myself, which is a PHP tip which we used in one of our Filament projects. Basically, you have a class with a lot of constants here, and how do you get the list of those constants into an array or some kind of other structure? So, there's a thing called `ReflectionClass` in PHP which allows you to get a lot of properties and methods around a PHP class. So, the code is this. This is a screenshot from Tinkerwell. I will actually open that separately and zoom that in. So, you have `new ReflectionClass()` from whatever class you want. In this example, it's a Filament class, and then `getConstants()` is a method which returns this array of keys and values. And if you perform such internal operations with PHP code, I do advise you to get inside of `ReflectionClass` and check out what's inside. On top of `getConstants()`, there are a lot of functionalities.

```php
<?php

$reflection = new ReflectionClass(PanelsRenderHook::class);
$constants = $reflection->getConstants();
// Returns an array of all constants defined in the class
```

### Tip 5

The next tip comes from Punyapal Shah [@MrPunyapal](https://x.com/MrPunyapal) and every month you notice the same names repeating because they tweet a lot of magic, small things. So, they deserve to be repeated multiple times in these videos. So, a cheat sheet with question mark operators in PHP. Again, let's zoom that in as a separate image and let's quickly run through that. So, `if`/`else` shorthand with one question mark. Same but shorter with an explanation of the default to pass if it's `false` or falsy, which is `null` or `false` or similar. Then this one is interesting. Did you know you can combine those, chain them with each other? Also, the null safe operator is used pretty often in Eloquent relationships, for example, because that relationship may not exist and it would not throw the error of property on a non-existing object. Then, null coalescing assignment. Then there are also nullable types in the functions and also list continues.

```php
<?php

// 1️⃣ Ternary operator
// Short-hand if-else.
$foo = $bar ? 'baz' : 'qux';

// 2️⃣ Shorthand ternary operator
// Defaults to 'baz' if $bar is falsy. else $bar.
$foo = $bar ?: 'baz';

// 3️⃣ Null coalescing operator
// Uses $baz if $bar is null, and 'quz' if both are null.
$foo = $bar ?? $baz ?? 'quz';

// 4️⃣ Null safe operator
// Avoids errors when $bar is null or baz() returns null.
$foo = $bar?->baz()?->qux;

// 5️⃣ Null coalescing assignment operator
// Assigns 'baz' only if $foo and $bar are null.
$foo ??= $bar ??= 'baz';

// 6️⃣ Nullable types
function foo(?string $bar): ?string {
    // ✅ It allows passing and returning string or null
    return $bar;
}
```

### Tip 6

The next quick tip comes from Harris Raftopoulos [@harrisrafto](https://x.com/harrisrafto). It's about collection methods. So, did you know there is `Collection::times()`? Again, let's zoom that in a bit and see what's inside. So, basically, if you want to generate the collection with some kind of logic for each of the elements, `Collection::times()` is your friend. So, you can generate five elements with the formula of 1, 2, 3, 4, and 5 multiplied by itself.

```php
<?php

$squares = Collection::times(5, fn($n) => $n * $n);

// [1, 4, 9, 16, 25]
```

### Tip 7

The next tip comes from Nuno Maduro [@enunomaduro](https://x.com/enunomaduro), which is a new syntax in recently released PHP 8.4. Now, finally, we don't need to have these parentheses. What a complicated word. And I will totally definitely not miss those two characters in the code.

```php
<?php

// Before PHP 8.4
$url = (new UrlParser($foo))->name();

// In PHP 8.4
$url = new UrlParser($foo)->name();
```

### Tip 8

The next tip comes from myself, which is a longer tweet about what changed in Laravel 11 about APIs. But the part that I want to emphasize is: what if you want to add versioning to your API? This is the new way. In the `bootstrap/app.php` file, you provide a default `apiPrefix` which is `api/v1`, and then in the `then` function, you define all the other versions or separate routes files for other API versions or generally for any other route files.

```php
<?php

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        apiPrefix: 'api/v1',
        then: function () {
            Route::middleware('api')
                ->prefix('api/v2')
                ->group(base_path('routes/api_v2.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware) {
        //
    })
```

### Tip 9

The next tip comes from Benjamin Crozat [@benjamincrozat](https://x.com/benjamincrozat) and he learned that tip from an OpenAI mini model. This is one of the cases of using an AI assistant. Sometimes they teach you about something interesting that you didn't know. They do hallucinate so don't take their word for granted. Always double and triple check. But this is the thing that actually is legit. So, if you have products with reports and you want to get the latest report, for example, this is by default the field name which you can use in the `orderByDesc()` or `orderBy()` in general. So, the name of the relationship, the name of the field `created_at`, and then `max` between them. That works similarly with `count`, with `average`, and with `sum`. So, in the middle, that `max` is changed to one of those words.

```php
<?php

Product::query()
    ->withMax('reports', 'created_at')
    ->orderByDesc('reports_max_created_at')
    ->get();
```

### Tip 10

The next tip comes from Backpack for Laravel [@laravelbackpack](https://x.com/laravelbackpack) and this is kind of a shorter way or maybe a more English-word way to refer to relationships. So, instead of having `where`, you can do `whereBelongsTo()` and then model name, model object. And also, in a more English way, instead of checking the `author_id`, you can check `is($user)`. Much more readable. Not sure I'm a big fan of that, but actually the syntax is present all over Eloquent. So often when someone else reads the Laravel code, even if not a Laravel developer, they would read that almost as English language.

```php
<?php

// Why do it like this ❌
Post::where('category_id', $category->id)
    ->where('author_id', $user->id)
    ->first();

$post->author_id == $user->id;

// When you can do this ✅
Post::whereBelongsTo($category)
    ->whereBelongsTo($user, 'author')
    ->first();

$post->author()->is($user);
```

### Tip 11

The next tip comes from Oussama Mater [@OussamaMater](https://x.com/OussamaMater) and it's about the `toggle()` method for pivot tables. Again, let's zoom in and this is the old way. So, user likes: where `exists()` then `detach()`. Otherwise, `attach()`. But you can do that in one line with the `toggle()` method. And not only that, you may pass multiple IDs. To be honest, I'm not sure how would that work if only one or two of them are in the database. So, those would get detached and number three would be attached. Not sure. Write in the comments below or experiment yourself. But it is possible to pass multiple IDs.

```php
<?php

// Instead of this 😔
if ($user->likes()->where('tweet_id', $tweet->id)->exists()) {
    $user->likes()->detach($tweet->id);
} else {
    $user->likes()->attach($tweet->id);
}

// You can do this 🔥
$user->likes()->toggle($tweet->id);

// It also works with multiple IDs
$user->products()->toggle([1, 2, 3]);
```

### Tip 12

And the final tip comes from myself. Not exactly a tip. I wanted to finish with the result of my poll with kind of a realistic overview of my audience with Tailwind and Bootstrap. Almost a thousand votes. So, a bit cautious with interpreting those results. It's not like 5K or 10K votes. But still, what I want to emphasize is that Tailwind is by far the number one popular framework for the front end among Laravel developers. Again, among these thousand votes. But also, another emphasis is 30% still use Bootstrap. So, it's kind of the same thought but from two angles. Basically, if you do still use Bootstrap, that's fine and you don't have to switch to Tailwind. But at the same time, if you are a Bootstrap user and hate Tailwind and don't understand that, there are 64% of people who do understand and use it specifically only in Laravel projects. Another proof of constantly "it depends" in Laravel projects.

But as always, we can discuss everything in the comments below. That's all the tips for this month and we will continue the tradition in January with tweets from December. That's it for this time and see you guys in the videos.

## December 2024

Hello guys, it's time to continue our monthly tradition on this channel. So, roughly 10 or a dozen of tips in roughly 10 minutes. The last one was the November edition, and now let's see what I came up with, what I collected, what I curated over December of 2024.

### Tip 1

And this is tip number one, which comes from Sandro Gehri [@gehrisandro](https://x.com/gehrisandro). Usually my tips come from Twitter, most of them, but for the first time on this channel in this series, I mentioned Bluesky. Quite a lot of people migrated from Twitter to Bluesky, or do both, post on both platforms. And I do occasionally read Bluesky; I'm not on there yet, I haven't registered, but if I see some important Laravel tip or news, I will totally retweet it and add to these videos.

So, what Sandro is suggesting is, if you have any missing translations in your Laravel app, you can get notified about that. Here's the image zoomed in: Did you know that in the `AppServiceProvider`, you may add `Lang::handleMissingKeysUsing()`? This is the method with four parameters, and then, for example, you may log that as an error, or send a notification to someone, or perform any other operation you want. So, this is the fallback if there's no translation for a specific key.

```php
<?php

// AppServiceProvider.php

use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Log;

public function boot(): void
{
    Lang::handleMissingKeysUsing(function ($key, $replace, $locale, $fallback) {
        Log::error("Missing translation key: {$key} in locale: {$locale}");
    });
}
```

### Tip 2

The next tip comes from myself, which is a two-in-one tip: how I usually create selects/dropdowns in Blade. I didn't expect that tweet to be so popular, but with almost 200 likes, I guess it's important. So, what I do in the controller is I do `pluck()` with the `name` field and `id` as a key; then it becomes a key-value pair, and as a result, you don't need to do a `@foreach($users as $user)` in Blade and then work with the `$user` object. You immediately work with a key-value pair of `id` and `name`, and this makes the code a bit shorter. And also, you may use `@selected` without `$user->id`, using just the `$id` variable.

```php
<?php

// Controller:
public function create(): View
{
    $users = User::select(['id', 'name'])
        ->pluck('name', 'id');

    return view('tasks.create',
        compact('users'));
}
```

```blade
{{-- Blade: --}}
<select name="user_id">
@foreach ($users as $id => $name)
    <option value="{{ $id }}"
        @selected($id === old('user_id'))>
        {{ $name }}
    </option>
@endforeach
</select>
```

### Tip 3

The next tip comes from Newton Job [@_newtonjob](https://x.com/_newtonjob). Did you know that there's a validation rule called `exclude`? So, for example, you need to validate something, and this is a great example of terms and conditions. So, you need to validate that the checkbox is checked, but then later you don't need the value of that field later when you create the object, or later in the lifecycle of that page. So, if you do `exclude`, then `User::create($validated)` will not contain that `terms` as a key. In most cases, even if it does contain the `terms`, if you don't have that field in the database, that is fine. But this is actually kind of a cleanup, I would say, just in case, but still, sometimes useful.

```php
<?php

// Before 😔
$validated = $request->validate([
    // ...
    'terms' => 'required|accepted',
])

User::create(Arr::except($validated, 'terms'));

// After 😊
$validated = $request->validate([
    // ...
    'terms' => 'required|accepted|exclude',
])

User::create($validated);
```

### Tip 4

The next tip comes from Mohammad Emran [@phpfour](https://x.com/phpfour), who is kind of on and off on Twitter. I see him kind of silent for a few months and then getting back full speed with a lot of tips almost every day. So, good to see him back again with active Twitter tips. And here's the tip: if you have complex queries, database queries, you may create classes, separate classes, PHP classes, with a method `execute()`, for example, and then call that class from your controller instead of putting all that long query inside of the controller itself. It's kind of a way of refactoring so that the controller method would not be too, too long with too much logic. Offload that logic, if it's a bigger query, to a specific class. And one of the benefits is it's easier to test queries separately; maybe the same query could be reused in another controller or another class, or you could write even a unit test for that as well.

```php
<?php

final class InstructorEnrollmentsQuery
{
    public function execute(Instructor $instructor): int
    {
        $cacheKey = "instructor_{$instructor->id}_total_enrollments";

        return (int) Cache::remember($cacheKey, now()->addHour(), fn() => $instructor
            ->courses()
            ->withCount('enrollments')
            ->get()
            ->sum('enrollments_count'));
    }
}

// Usage in a controller
return view('dashboard.instructor', [
    'total_enrollments' => (new InstructorEnrollmentsQuery())->execute($instructor),
    'total_courses' => // ...
]);
```

### Tip 5

The next tip comes from myself, and it's about APIs and relationships. There is a method called `whenLoaded()`, and see how it works. For example, you need to load the task with `user`, but only in some endpoints you use the same resource in a few endpoints, in a few controllers. But sometimes you need a task with `user`, and sometimes you don't. So, depending on whether the controller eager loads the task with `user` or not, the result will or won't contain that user resource. This helps to avoid the N+1 query to load the relationship, although it's not even needed. The result is something like this: a task list with a user resource inside of each task.

```php
<?php

class TaskResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'user_id' => $this->user_id,
            'created_at' => $this->created_at->toDateTimeString(),
            'updated_at' => $this->updated_at->toDateTimeString(),
            'user' => new UserResource($this->whenLoaded('user')),
        ];
    }
}

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'created_at' => $this->created_at->toDateTimeString(),
            'updated_at' => $this->updated_at->toDateTimeString(),
        ];
    }
}

class TaskController extends Controller
{
    public function index(): JsonResponse
    {
        $tasks = Task::with('user')->paginate(10);

        return response()->json(TaskResource::collection($tasks));
    }
}
```

### Tip 6

The next tip comes from Oussama Mater [@OussamaMater](https://x.com/OussamaMater), and this is about an Eloquent method with `whereHas`. Quite often, we need to load some record with a relationship, and also check whether there is at least one record in that relationship. Before Laravel 8, from what I remember, we did that separately with a `whereHas` condition. And I think, from what I remember, in some minor Laravel 8 version, they released this method. Here's the zoomed-in image with `withWhereHas` in one. So, before, we had this—so some condition which becomes a condition inside of a callback function—making the query a bit shorter.

```php
<?php

// Instead of this
User::query()
    ->whereHas('posts', function (Builder $query) {
        $query->where('featured', true);
    })
    ->with('posts')
    ->get();

// You can simply use withWhereHas 🔥
User::query()
    ->withWhereHas('posts', function (Builder $query) {
        $query->where('featured', true);
    })
    ->get();
```

### Tip 7

The next quick tip comes from Punyapal Shah [@MrPunyapal](https://x.com/MrPunyapal), and this is about Livewire. I don't even know where I would use it, but I didn't know that it is possible to check if the request comes from Livewire. I haven't tried it myself, to be honest, so I'm not sure which conditions are meant to be "from Livewire". Is it just that `livewire/update` URL endpoint used by Livewire, or is it for any request? I'm not sure. But if you do need to check whether it's from Livewire, there is apparently a method to do that.

```php
<?php

// 🔍 Check if the current request is from Livewire
if (app('livewire')->isLivewireRequest()) {
    // ⚡ Handle logic specific to Livewire requests
    // 🧩 Use this in actions, services, or anywhere in your app
}
```

### Tip 8

The next tip comes from Newton Job [@_newtonjob](https://x.com/_newtonjob) again, second time in this video. But a very cool tip with code created by himself, by Newton, so I decided to share it as well: `Config::share()` inside of `HandleInertiaRequests`, like this. Then there's a macro for `Config`, which you can use, for example, like this, in the controller.

```php
<?php

class HandleInertiaRequests extends Middleware
{
    /**
     * The additional config keys that should be shared with the frontend.
     */
    protected static $sharedConfig = [];

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return array_merge(parent::share($request), [
            // ...
            'config' => fn () => config()->get([
                'app.name',
                'fathom.site_id',
                ...static::$sharedConfig
            ]),
        ]);
    }
}

// AppServiceProvider.php
Config::macro('share', function (array $keys) {
    HandleInertiaRequests::$sharedConfig = $keys;
});

class DashboardController extends Controller
{
    public function show(): Response
    {
        Config::share([
            'fathom.events.dashboard',
            // ...
        ]);

        return Inertia::render('Dashboard/Show');
    }
}
```

### Tip 9

The next tip comes from myself, and this is about JSON fields and about using them in factories, how to seed fake data. So, here's an example: in the database, we have JSON `amenities`, cast to array in the model. And then, in the factory, did you know you can do something like this? `randomElements()`—provide the array, hardcoded or from somewhere else, from config or whatever—and then specify the random number, fake number from 3 to 8, from those random elements. So, on top here, you see an example of one random element, just a simple thing. But this is more complicated if you want the randomized number of elements, and that number would be within the range you specify.

```php
<?php

class RoomTypeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->randomElement([
                'Standard', 'Deluxe', 'Suite', 'Presidential Suite'
            ]),

            // ...
            'amenities' => fake()->randomElements([
                'Wi-Fi',
                'TV',
                'Mini Bar',
                'Air Conditioning',
                'Safe',
                'Balcony',
                'Ocean View',
                'Kitchen',
                'Living Room',
                'Jacuzzi'
            ], fake()->numberBetween(3, 8))
        ];
    }
}
```

### Tip 10

The next tip comes from Aniket Magadum [@magadum_aniket](https://x.com/magadum_aniket), and this is more like a recommendation of a package than a tip. If you need to have webhooks in your web application, for example, working with payment providers, you need to have a URL for a webhook when, for example, Stripe informs you that the payment is successful or failed, or something like that. You need to catch that in your webhook URL. And then there's a lot of validation happening between those two parties, and that's why the package of Spatie Laravel Webhook is very useful. And here's an example: you can use the URLs, the payloads, some secret, timeouts, attempts, and other syntax options. Just find it on GitHub, Spatie Laravel Webhook.

```php
<?php

use Spatie\WebhookServer\WebhookCall;

WebhookCall::create()
    ->url('https://example.com/webhook-endpoint')
    ->payload([
        'event' => 'order.created',
        'order_id' => 12345,
        'amount' => 1500,
    ])
    ->useSecret('your-webhook-secret')
    ->timeoutInSeconds(10) // Set timeout for the webhook request
    ->maxAttempts(5) // Maximum number of retry attempts
    ->dispatch();
```

### Tip 11

And lastly, I want to finish with a Blade tip by Anant Parmar [@anantrp](https://x.com/anantrp) here, which was improved in the reply to this tweet. So, let's take a look: if you want to have a dynamic view file, so you don't know which template it is. Here's the zoomed-in image, and you return the view with the variable `$template`, and you find that template by `request->query()`, otherwise falling back to default. And before that, you scan the file system whether that file actually exists; if it doesn't, it still goes back to default. So, this is kind of cool.

But then later in this tweet, Ollie Read [@ollieread](https://x.com/ollieread) suggested a much shorter solution to all of that. So, instead of checking all that file system and validating all of that, there is a method called `view()->first()`. Again, a zoomed-in image: `view()->first()` would take templates with `$request->template`, and if that file doesn't exist, you provide the fallback. That's it. So, this is one of those cases where there is a certain method that allows you to not create specific longer code, unless that longer code contains some custom logic which doesn't work with that `view()->first()`.

```php
<?php

class PropertyPreviewController extends Controller
{
    public function index(Property $property, Request $request)
    {
        $files = File::files(resource_path('views/templates'));

        $validTemplates = collect($files)->map(function ($file) {
            return str_replace('.blade.php', '', $file->getFilename());
        });

        $template = $request->query('template', 'default');

        if (! $validTemplates->contains($template)) {
            $template = 'default';
        }

        return view('templates.' . $template, compact('property'));
    }
}
```

```php
<?php

// or

public function index(Property $property, Request $request)
{
    return view()->first(
        ['templates.' . $request->template, 'templates.default'],
        compact('property'),
    );
}
```

So, yeah, these are the tips from December 2024. And we will continue the monthly tradition in February with the tips from January. Which one is your favorite from this video? Let's discuss in the comments below. What did you learn? That's it for this time, and see you guys in other videos.
