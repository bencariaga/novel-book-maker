# Routing, Middleware, and Request Helpers

Hello guys, I need your opinion on something, my new experiment. So now you will see a three-minute video about routing for beginners in Laravel, and I feel the need for such shortened video about the main first things they need to know because if you open any Laravel documentation page at the very beginning, it feels pretty overwhelming with a lot of syntax options. So you wouldn't even know which ones you would use most of the time.

So please watch those three videos and tell me, should I continue with these summary videos? I'll probably put them on the website laraveldaily.com as a part of the roadmap. So here in the roadmap there are a lot of separate topics and many of them deserve I think summarized version like the topic explained in 2 3 minutes. Let's discuss in the comments below.

This is Laravel homepage represented by `welcome.blade.php` file. So if you have a static page represented by just Blade, you can point to it with `Route::get()` URL, for example `welcome`, and a callback function that returns the Blade view.

```php
<?php

use Illuminate\Support\Facades\Route;

Route::get('/welcome', function () {
    return view('welcome');
});

```

So now if we go to `/welcome`, it will show the same welcome Blade. But for static Blades, there's a shorter way: just `Route::view()`, and then you provide the URL, for example `w` for welcome, and the Blade file.

```php
<?php

use Illuminate\Support\Facades\Route;

Route::view('/w', 'welcome');

```

And now our `/welcome` would not work, would show 404, but our `/w` route would show welcome Blade.

Next case, if your Blade has some dynamic data from the database represented by the URL parameters like `/user/1`, but in the Blade you want to show the username queried from the database. So in the route you pass the parameter with this syntax and you point that route to the controller and its method.

```php
<?php

use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/user/{id}', [UserController::class, 'show']);

```

That controller method has to have a parameter with the same name, and then you perform the database operation and return the view with passing the data like this.

```php
<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Contracts\View\View;

class UserController extends Controller
{
    public function show(int $id): View
    {
        $user = User::findOrFail($id);

        return view('users.show', [
            'user' => $user,
        ]);
    }
}

```

Also, Laravel allows a shorter syntax for these cases, which is called route model binding. So, instead of passing the ID, you provide that this should be `User` model variable called `$user`. Then in the routes, you provide that it's `$user` variable name.

```php
<?php

use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/user/{user}', [UserController::class, 'show']);

```

And then you don't need to call `findOrFail()`. That `$user` is filled in automatically.

```php
<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Contracts\View\View;

class UserController extends Controller
{
    public function show(User $user): View
    {
        return view('users.show', [
            'user' => $user,
        ]);
    }
}

```

It's also important to add names to routes like in this case, which allows you to reference that URL with route name in the links, in the redirects, and elsewhere in your project.

```php
<?php

use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/user/{user}', [UserController::class, 'show'])->name('users.show');

```

So here's an example of two links. This is without route name and this is with route name.

```blade
<!-- Without route name -->
<a href="/user/{{ $user->id }}">View Profile</a>

<!-- With route name -->
<a href="{{ route('users.show', $user) }}">View Profile</a>

```

So if at some point you decide to change the URL throughout all your project, you would have to do a lot of manual changes in all Blade files and elsewhere. Also, as you can see, it doesn't have IDE autocomplete, so it's easier to make mistakes. That's why it's better to assign routes and use them everywhere.

Next, if your controller represents the full CRUD or so-called resource with `index`, `create`, `update`, and `destroy` actions, you can put the route to it with only one line, `Route::resource()`, and then Laravel takes care of route names automatically.

```php
<?php

use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::resource('users', UserController::class);

```

And also route model binding is working like this in `show()`, `edit()`, `update()`, and `destroy()` methods.

Finally, important to understand route groups and middleware. So here's an example from Laravel Breeze starter kit. You may group a few of the routes into route group and assign middleware `auth`.

```php
<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

```

And you can create separate groups within the same `routes/web.php` file or separate those into a separate as in case of Laravel Breeze, they separated that into `routes/auth.php` file with separate route groups and middlewares.

The final note is about API routes. So if you're working with API project with Laravel, you need to run `php artisan install:api`, which would activate the `routes/api.php` file. So this is our `routes/api.php`. This was generated by Laravel and this is our custom route, and it returns JSON.

```php
<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::get('/ping', function () {
    return response()->json(['message' => 'pong']);
});

```

And what you need to understand is that API by default is prefixed with `/api`. So we send and we get that response. So whatever you put inside of `routes/api.php` should be prefixed by default with `/api`.

So these are in my opinion the main things that you need to know about Laravel routing. For everything else and all the other syntax options, read Laravel documentation.

---

Hello guys. So the newest Laravel 11 introduced three new `make:` commands, and let's test them, try it out in this video. And quick interruption from future Povilas: after editing this video, I realized there's actually the fourth command that I forgot, which is `make:trait`. So I'm going to add that as well at the end of the video. Still trying to shoot videos in parts even with the flu, so I apologize for my voice in this video. Now back to the main topic.

The first one is `make:enum`. And by the way, you were able to generate those classes, those files without those commands with your IDE like PhpStorm. It's just that Laravel 11 makes it more convenient inside the framework itself.

So `make:enum`, if we launch that, the framework will ask what would be the name of the enum, and let's call it `RolesEnum` for roles like admin would be 1, user will be 2, and stuff like that, kind of silly simple example like this. And then we choose the type of enum, for example `string`, and then it is generated. So we have a new file `app/RolesEnum.php`, and then here you would be able to provide all the values of your enum.

```php
<?php

namespace App;

enum RolesEnum: string
{
    case ADMIN = 'admin';
    case USER = 'user';
}

```

Also, if you take a look at the source of that command, it checks for the folder as well. So if you have `Enums` folder in your project, it will generate the file inside that. So here I have a folder created `app/Enums`, and now if we `make:enum`, for example `ColorsEnum`, totally random example, and also we may provide as an option `string` to avoid unnecessary questions, and then we have `app/Enums/ColorsEnum.php` generated here.

```php
<?php

namespace App\Enums;

enum ColorsEnum: string
{
    case RED = 'red';
    case BLUE = 'blue';
}

```

The next Artisan command is `make:class`. Basically, create whatever class you want. I suppose the most common use case would be service classes, so there's no `make:service` in Laravel. So for example, let's create `RoleService`, or let's actually put that in `Services` folder by default like this, so it would generate a file `app/Services/RoleService.php`.

```php
<?php

namespace App\Services;

class RoleService
{
    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        //
    }
}

```

And if we open that up, it's just a PHP class with a correct namespace and with `__construct()`.

You may also provide an option to make it invocable class, which would generate `__invoke()` method instead of `__construct()`.

```php
<?php

namespace App\Services;

class RoleService
{
    /**
     * Invoke the class instance.
     */
    public function __invoke()
    {
        //
    }
}

```

And by the way, you may check those stubs inside of the framework, and I will link that in the description below. For example, if we go to `class.stub`, it's this one with just namespace and class generated. But if we go to `class.invocable.stub`, it has additionally `__invoke()` method.

And then the final command I wanted to talk about is `make:interface`. Without any options or flags, you just provide the name of the interface. Let's try any random interface with that suffix of `Interface`, and it is generated directly in the `app` folder.

```php
<?php

namespace App;

interface UserInterface
{
    //
}

```

So if you want to have that inside of `Interfaces`, for example, that would be the correct way of launching that command. And if you open that up, all it does is generates empty interface, nothing really fancy, but maybe more convenient than working with your IDE if you're already in the terminal.

```php
<?php

namespace App\Interfaces;

interface UserInterface
{
    //
}

```

And the final new Artisan command in this video—this is again future Povilas who remembered there's the fourth one: `make:trait`. So for example, you do `make:trait HasTags` for example to be reused in multiple files, and by default it generates a file in the `app` folder. But you can do something like `Traits` or subfolders `Traits/HasTags`, so generates this file almost empty, but with trait and correct namespace.

```php
<?php

namespace App\Traits;

trait HasTags
{
    //
}

```

And then you can use it. For example, you can open your `User` model and add `HasTags` here with autocomplete by your PhpStorm.

```php
<?php

namespace App\Models;

use App\Traits\HasTags;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    use HasTags;

    //
}

```

So yeah, three new `make:` commands. Would you use them in your daily practice or is there any `make:` command still missing in your opinion? Let's discuss in the comments below, and subscribe to the channel to get more news about Laravel 11 and upcoming later versions. And see you guys in other videos.

---

Hello guys. In this video, I will show you three ways how to add a middleware to the route in Laravel with condition, and this will be based on Laravel starter kits. I've been playing around with some demo projects and I found an interesting scenario which I then tweeted, people replied, which led me to learn something about Livewire, but step-by-step.

So in the latest starter kits, they introduced a feature called two-factor authentication, which is a great addition to the framework. People were waiting for that for quite a while. But if you click on that, you get password confirmation form kind of extra security. And this comes with Laravel with a middleware called `password.confirm`, which you can add to basically any Laravel routes like additional security layer.

But in this case, this is the code of Livewire version of starter kit. So this is one way how you can add a middleware to the route with condition. Inside of that middleware, you have `when()`.

```php
<?php

use App\Livewire\Settings\TwoFactor;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;

Route::get('/settings/two-factor', TwoFactor::class)
    ->middleware([
        'auth',
        Route::middleware('password.confirm')->when(
            Features::optionEnabled(Features::twoFactorAuthentication(), 'confirmPassword'),
            'password.confirm'
        ),
    ])
    ->name('two-factor.show');

```

So `when()` has three parameters. The first parameter is the condition, in this case is feature enabled or disabled. And this comes from `Features` in Fortify, which then leads to the config of Fortify. So down below in the `config/fortify.php`, we have this. So which features are enabled or disabled. So to get two-factor authentication into starter kits, they reintroduced Fortify, disabling majority of Fortify features except for two-factor authentication, which is fine. And the final two parameters of `when()` is which middleware to enable if that condition is `true` and `false`. It's kind of like ternary operator in PHP.

And this code is probably fine and I would not even emphasize that until AI suggested to refactor it for me. So I was working on totally separate things like generating a CRUD for demo project or something like that, and then as a part of refactoring, what AI does quite often, it touches unrelated code. So then I went on Twitter and posted this. So this was the suggestion by AI, by Claude in this case, to transform that route middleware into `if` statement. So this is the before and the after, and I asked people which do you prefer: before or after?

```php
<?php

use App\Livewire\Settings\TwoFactor;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;

if (Features::optionEnabled(Features::twoFactorAuthentication(), 'confirmPassword')) {
    Route::get('/settings/two-factor', TwoFactor::class)
        ->middleware(['auth', 'password.confirm'])
        ->name('two-factor.show');
} else {
    Route::get('/settings/two-factor', TwoFactor::class)
        ->middleware(['auth'])
        ->name('two-factor.show');
}

```

Actually, I don't mind either of those and people basically replied with the same opinions. Daniel is saying, "I'm used to both methods." Some of them prefer after, then Eric prefers before, and also Isaac created a poll in the reply which I didn't do and the votes are almost even. But some of the people pointed out that this complicated logic `if` statement or `when()` should not even be in the routes. So if we take a look at the refactored version of `if`/`else`, it's what, like eight lines of code for basically one route, which makes the whole file of `routes/web.php` harder to read. And this is pointed by Jamie here: "I would never put that in routes file. It makes it harder to read." And this is a great point. Imagine a new developer coming to routes to find something and then this takes almost full screen in favor of the routes that are actually doing something in the application.

And also same Eric pointed out that logic should not be in the routes, and a few people pointed out that it's both horrible decisions. And then curious Shan suggested to move this logic in another class. Similarly, Adele, creator of Laravel Idea by the way, suggests to move that logic inside of the `TwoFactor` class, which is exactly this one. So we will try to do exactly that and I will show you why it's not that easy.

But also I want to process another suggestion by Pavel, and he's right technically that the middleware should check if it needs that condition. But the problem is that middleware `password.confirm` is not public, that comes from Laravel core, from `vendor`. So I cannot go to that middleware and change anything because it's in `vendor/laravel/framework`. So in this case, that logic of put the condition into middleware unfortunately doesn't work.

So then let me get back to the scenario of what can we put in that `TwoFactor` class. And in case of Livewire starter kit, it's not a controller, it's Livewire component, and I was thinking: do Livewire components support middleware somewhere? Can I provide middleware something like this, `$middleware` or something? And it doesn't appear in the autocompletes here, so I searched Livewire documentation and I haven't found, at least in the official documentation, the syntax of add middleware inside of Livewire component.

So first I thought okay, then there is no solution here and it's probably fine to have `if`/`else` or `Route::middleware()->when()` in the `routes/web.php` file. But then I realized that Livewire starter kit is not the only starter kit of Laravel. How did they do that in Vue.js or React.js starter kit? Let's take a look at the code, and this is where I discovered something.

So this is the code of Vue.js version of the starter kit, and in the `routes/web.php` they load `routes/settings.php`, which is this. So in this case, we have view with Inertia with regular Laravel controllers, not components like Livewire. That's why we have `Route::get('/settings/two-factor', ...)` to factor with proper Laravel controller. And in this case, we don't see that `if` statements or `Route::middleware()->when()`, it's just a controller. So where is the middleware happening?

And there we go! The first method in that controller has `middleware()` function with basically the same condition, just in ternary way.

```php
<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Laravel\Fortify\Features;

class TwoFactorAuthenticationController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware(
                Features::optionEnabled(Features::twoFactorAuthentication(), 'confirmPassword')
                    ? 'password.confirm'
                    : []
            ),
        ];
    }
}

```

And how does it do that? With `implements HasMiddleware`.

Now the question becomes: can we do that in Livewire component like this? Let's try. So I basically copied absolutely the same method into Livewire starter kit version into Livewire component like this. We need to just autocomplete `Middleware` from routing controllers here and then also on top `implements HasMiddleware`, which should be here on top like this. So both things are implemented in Livewire starter kit.

```php
<?php

namespace App\Livewire\Settings;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

use Laravel\Fortify\Features;
use Livewire\Component;

class TwoFactor extends Component implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware(
                Features::optionEnabled(Features::twoFactorAuthentication(), 'confirmPassword')
                    ? 'password.confirm'
                    : []
            ),
        ];
    }

    public function render()
    {
        return view('livewire.settings.two-factor');
    }
}

```

And now let's change `routes/web.php` to just `Route::get()` like this, without any `if` statements, just `Route::get()`.

```php
<?php

use App\Livewire\Settings\TwoFactor;
use Illuminate\Support\Facades\Route;

Route::get('/settings/two-factor', TwoFactor::class)
    ->middleware(['auth'])
    ->name('two-factor.show');

```

By the way, side note: I'm not sure why, but the `if` statement is a bit different. So in the Vue version, it's just features option enabled. In Livewire version, there's another condition `canManageTwoFactorAuthentication()`. This is kind of the downside of having three different starter kits because the logic may be different and it's hard even for the core team to keep up with all the changes. But this is kind of the price we all pay for diversification, for variety of tech stack choices for starter kits.

And also there's one more thing we need to change in that middleware. I forgot that in the case of Vue controller there are methods like `show()`. In this case, we need to remove that `only: 'show'` condition for the middleware because we have only one Livewire component without any `show()` method.

And now let's try to test it. I've loaded that project. So if we move around appearance, profile, and password, it all works in the settings. Now the question is: if I click two-factor off, will I be greeted with password confirmation window? And the answer is yes, it works! So we do have that middleware enabled.

And also we can test it out by disabling that feature. So in the `routes/web.php` we have this. Then in here we have option enabled. Let's actually disable that. So in the `config/fortify.php` `two-factor-authentication` `confirm-password`, let's change that to `false`. And now if we click two-factor off, we are inside without any password confirmation.

So yeah, what I'm trying to say with this video: first, that there are three ways how you can enable middleware with condition in the routes file with `if` statement or `Route::middleware()->when()` as the original Livewire starter kit, but also kind of a discovery I made for myself that in Livewire components you can also add middleware with `implements HasMiddleware` similarly how you can do that in Laravel controllers.

I tried to search for that in Livewire documentation and in the middleware sections. I haven't found specifically that scenario. Maybe I missed something and maybe it's just me who discovered that. But anyway, I wanted to shoot the video with showing you that example.

What do you think, which way you would have chosen in this case: `when()` function in the routes, `if` statements in the routes, or `middleware()` method inside of Livewire component or controller? Let's discuss all of that in the comments below.

And if you want to find out more about two-factor authentication in Laravel and recently updated tutorial on Laravel Daily, which is about two-factor authentication when they updated the starter kit, then I updated the tutorial with Laravel 12 listing all the general logic of factor off and available options, the official options of starter kits and also unofficial previous options and third-party packages or how to create something like that yourself manually. So, I will link that article in the description below.

---

Hello guys, probably many of you know that Laravel has helpers for types with requests like `request()->integer()`, `boolean()`, `array()`, and others. But what is the practical benefit of using them instead of just doing `request()->input()`? And it's not just about theoretical type strictness. In this video, I will show you what can actually go wrong if you don't use this `request()->integer()` or from the other way around: what benefit can you have from using those specific helpers?

And this will be a shortened version of a longer video I've published on laraveldaily.com for premium members—20 minutes in total covering six methods. So in this video free on YouTube, I will talk about `request()->integer()` and `boolean()` so you would understand the whole concept of why using them. But in the full premium version, I also talk about `request()->array()`, `request()->date()`, `request()->enum()`, `request()->string()`, and also how it is affected by `declare(strict_types=1)` and how to use Larastan to prevent the bugs automatically. The link to this full video will be in the description below.

And now let's dive in and look at the main things you need to know.

Let's start with `request()->integer()` and I will show you two examples. One of them is pretty harmless and another will be with pretty severe bug for the front end with API. So you imagine have a list of blog posts. This is my demo project where you can filter posts per page for example or by other parameters like minimum read time for the post. You apply filters. Then those filters are here in the URL as numbers, you would think so, and then you get those in controller with `request()->integer()`. You may or may not provide the fallback values, and then you get them into action here like this.

```php
<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Http\Request;

class PostController extends Controller
{
    public function index(Request $request)
    {
        $readTime = $request->integer('read_time', 10);
        $perPage = $request->integer('per_page', 12);

        $posts = Post::query()
            ->where('read_time', '>=', $readTime)
            ->paginate($perPage);

        return view('posts.index', compact('posts'));
    }
}

```

So this is number and another number is in `paginate()` here, and this all works, and we can take a look at SQL queries in the Laravel Debugbar here. You can see `read_time` minutes 12. Actually we can zoom that in, that 12 number here and 10 number here. All good.

Now what if we change that both of them actually from integer to just `input()` like this?

```php
<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Http\Request;

class PostController extends Controller
{
    public function index(Request $request)
    {
        $readTime = $request->input('read_time', 10);
        $perPage = $request->input('per_page', 12);

        $posts = Post::query()
            ->where('read_time', '>=', $readTime)
            ->paginate($perPage);

        return view('posts.index', compact('posts'));
    }
}

```

Would it still work? Let's see. Let's put the Debugbar down. If we refresh, well, it still works and nothing really changed. The filter still works with 12 minute read, but that's because MySQL is smart enough to cast that on SQL level. So, as you can see, this is `string` now and this is `string` now.

But in some cases, as I said, that `string` to `integer` comparison is harmless because MySQL or even PHP are smart enough to cast it properly with correct values. But one potential danger is if someone tries to pass the parameter not in the integer format at all, for example, some letters. What would be the value then? The value is passed exactly as it is in `string`. It will actually not cause any SQL query errors, but it may lead to basically unexpected or unpredictable results. Or for example, what if we have leading zeros here, `007`? Would that work? The SQL query under the hood is well the same `string`.

Now if we change that back to integer—so `request()->integer()` for both of them—with those examples, if we refresh here, as you can see, it's casted to `7`. Or if you have same letters, then it's casted to basically nothing, which is `null`. So if the parameter isn't integer, then it defaults to `null` (or default value `0`). So with that `request()->integer()`, you have additional validation if it's integer at all.

And as I said in this example, it's pretty harmless. But in other examples, maybe or if you don't use any SQL protection and you pass the parameters as is, somewhere down the road, you may bump into SQL injection problems. So yeah, if you want to guarantee it's integer or nothing, `request()->integer()` is your friend.

And then also I promised you the API example. Let's take a look at another controller. Same database, same structure, but API. Imagine you have API requests, something like this from Postman. You want to get blog articles for example `/api/posts`, I think is the correct URL, and then you pass the page, and then your back end accepts that page as just `input()`, not as integer, and then for example let me return that page for further processing by front end for example to construct other pages and so on.

```php
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class PostController extends Controller
{
    public function index(Request $request)
    {
        $page = $request->input('page');

        return response()->json([
            'page' => $page,
        ]);
    }
}

```

Now let's take a look at the results in Postman. As you can see, the result of that page key is `string` `"2"`, not number `2`. And this may be important. So if we change that from `input()` to `integer()` like this:

```php
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class PostController extends Controller
{
    public function index(Request $request)
    {
        $page = $request->integer('page');

        return response()->json([
            'page' => $page,
        ]);
    }
}

```

And we refresh that, then we have number `2`. Why it may be important? Let me show you the front end example.

So I've built a very simple Vue.js client to consume that API. And let's imagine we have that post with `page` 2. And then this is kind of artificial example. Let's `console.log()` some data, and then for example we want to check the value of the current page whether it's 2 or not. What do you think would be the result with `request()->integer()` versus `request()->input()`?

Let's try `request()->integer()`. And I've run `npm run dev` to compile that. And we are on that page. It doesn't really matter what's inside here. We'll take a look at the console. So the result of `console.log()` is object `page: 2` (number), and then console correctly shows this text because, well, we are on the second page.

But now let's change that to `input()`. And if we refresh our page in the browser, look at that! The object has `page: "2"` as `string`, and then the result: "You are not on the second page" because if the front end checks the data with type comparison included strictly, then it would not match the value.

This probably is obvious when I show it like this, but imagine the scenario that you are building the API and someone else builds the front end and you don't know their code. You don't know how will they check the values or what will they do with that. Your job as API creator is to provide correct values with correct types. So generally it's kind of part of best practices as API creator to provide integer as integer and string as string. Again, sounds kind of obvious, but probably the easiest way how you can ensure that in Laravel is use `request()->integer()`. So this kind of long story just around one function, but this is exactly the point of this video: to demonstrate to you the consequences what may happen or what additional validation capabilities you have if you use `request()->integer()`.

Next, let's take a look at `request()->boolean()`, and with the same example of blog articles filter. This is the checkbox which adds a parameter `featured_only=1` here. And then with `request()->boolean()`, it becomes `true` or `false`. And then if `$showFeatured`, we add this `where()` condition. Sounds logical, right?

```php
<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Http\Request;

class PostController extends Controller
{
    public function index(Request $request)
    {
        $showFeatured = $request->boolean('featured_only');

        $posts = Post::query()
            ->when($showFeatured, function ($query) {
                $query->where('is_featured', true);
            })
            ->get();

        return view('posts.index', compact('posts'));
    }
}

```

So in this case, we show only featured articles. If we take it down, then we add more posts to the list.

But now let's change that to `request()->input()` and let's see what happens.

```php
<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Http\Request;

class PostController extends Controller
{
    public function index(Request $request)
    {
        $showFeatured = $request->input('featured_only');

        $posts = Post::query()
            ->when($showFeatured, function ($query) {
                $query->where('is_featured', true);
            })
            ->get();

        return view('posts.index', compact('posts'));
    }
}

```

First, if we just refresh, basically nothing happens. So this is the safe and harmless part. If we check that in, it actually works. But now let's play around with other values of that URL parameter. And for example, if I put `featured_only=0`, what do you think? Will it default to `true` or to `false`? Let's try it out.

And the value is actually `false` because PHP can do that if `$showFeatured` passed the string to boolean. So if we for example `var_dump()` the `$showFeatured` value and refresh, the actual value of that is `string`. So `request()->input()` always defaults to `string`. It's just that by design PHP is good at converting some parts or most parts to be honest with this correctly.

But now for example let's change that `featured_only` to `false`. What do you think would be the result? `false`. But actually as you can see, this is `true`! So this is interesting how PHP converts string to boolean. So `"0"` is `false`, but any other string defaults to `true`. Basically if you pass the string to this, it will default to `true` if it's not empty. In the official PHP documentation of booleans, there's actually a list of converting to boolean which values would be considered as `false`. So `0` is `false`, string `"0"` is `false`, as well as empty string and a few more values.

So again, in this case, if you allow the users to just tick the checkbox yes or no, it's harmless. But in general, if you allow people to override the parameters to `false`, for example with much more sensitive key-value pairs like for example `enable_feature` or `enable_access` `true`/`false`. Of course, it's bad practice and probably bad example, but in general, you have to understand that if you don't filter and don't validate the boolean with `request()->input()`, then you don't have the guarantees over results.

So that's why `request()->boolean()` is like the safest choice in this case because in this case if we `var_dump()` here and refresh, the result is boolean `false`. Similarly, if we provide any other value, any string, it will default to `false` unless it's well `true`. If you provide `1` here, then it's boolean `true`, exactly as it should work.

And by the way, with API, the same point still stands. `request()->boolean()` would return the actual boolean to the API like this. In the Postman, you have for example `featured_only=1` and then it's returned as `true`.

```php
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class PostController extends Controller
{
    public function index(Request $request)
    {
        $featuredOnly = $request->boolean('featured_only');

        return response()->json([
            'featured_only' => $featuredOnly,
        ]);
    }
}

```

But if you have `request()->input()` here, let's see what happens. We will launch that in Postman and we have `string` `"1"` returned to the front end. Again, same consequences may be applicable depending on how strict the front-end code is with checking the values and their types.

So, this is where I end the free version of this video. What do you think about `request()->integer()` and `boolean()`? We can discuss in the comments below, and also the link to the full version of this video, the 20-minute version as I mentioned, will be in the description below. I have a plan to publish more premium videos not as courses, but as longer deeper dives on Laravel Daily for premium members. So maybe this is your chance to join the membership. That's it for this time and see you guys in other videos.
