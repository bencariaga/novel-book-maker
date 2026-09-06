# Project Code Reviews and Refactoring

## Code Review of a Junior Developer's First Solo Project

Hello guys, this time let's have another code review of a junior developer. And this is the context: I'm showing you the actual email, blurring the contact details of that person. It's a project of a junior developer—their first solo project after completing a 6-month full-stack developer course, and it took 2 months to create it.

And this time for the review, I will do it a bit differently. I haven't looked at the repository at all. For other code reviews, I prepared quite a lot—I made a list of things that I want to talk about—and this time, let me start with the installation of the project, and in almost live mode, I will go through all the basic things like routing, controllers, and all of that, and let me see what we can find.

So I started with the installation, and I've done `composer install` and then `php artisan migrate:fresh --seed`, and here's the first error that I found. The project is not installed because the name of some migration is already in use, and here I have a first tip for you. There is a migration called `update_static_pages_table` to add a link to some static page database table, right? And then there's another `update_static_pages_table` on a different date. You can see the timestamp is different here, which adds another field.

The tip for you is to name your migrations in a way that they would be unique. I'm actually not sure how it worked for the developer, because it should have thrown errors anyway. But let's try to fix it. To fix that, we need to rename one of those migrations. Let's try `update_static_pages_table_add_icon`, for example. And then we need to rename the actual file names and the class name inside the migration:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class UpdateStaticPagesTableAddIcon extends Migration
{
    public function up()
    {
        Schema::table('static_pages', function (Blueprint $table) {
            $table->string('icon')->nullable();
        });
    }

    public function down()
    {
        Schema::table('static_pages', function (Blueprint $table) {
            $table->dropColumn('icon');
        });
    }
}
```

Those names should be identical, and then they should work. Let's try it out again: `php artisan migrate:fresh --seed`. And now it's successful! So this is a tip for you: you can manually rename the migrations, but with the rule that the name of the migration class in camelCase should match the name in the migration file.

Next, we load the homepage and we see an error, and I already see that this code review may turn into a "let's make it work" review with a lesson on how to provide your project for someone else to review. Obviously, some link is missing or throwing "trying to get property of non-object". If we go to our homepage Blade, which is this one, I found that there's a `$settings->link` and `$settings->title`, and those settings come from the controller—`FrontendController`. It's actually a Laravel 7 project, so the syntax of routes is the old string syntax for `FrontendController`. There is a `Setting::find(1)`—it should be lowercase `setting` actually—but then it implies that the settings already exist in the database, but there are no database seeds here! If I go to seeds in `DatabaseSeeder`, I see only `Role`, `User`, and `Country` seeders, but in the `settings` database table, there's nothing.

If you give your project to someone else—to your teammates or even to yourself to install on a different server, or if you buy a new computer—you need to provide enough seeds so that at least the page would load. But I assume we need to create those settings in some kind of admin area, so let's go to our `routes/web.php` and see how we can log in. Okay, we have `Auth::routes()`, so it probably is `/login`. Okay, it works. Interesting design. Let's see how we can log in. In `UserSeeder`, it's just Faker name and email. So we don't have that user as an admin, or do we have it? Not sure. Let's try to log in with that email. And the password is what password? Oh, `temp12345`. Okay, let's log in. Great, we're in!

Now probably we should go to settings, and it's empty. Is it a form? No, it's just a set of fields, and we need to go to "New Settings", right? Then probably fill in the form. I will use the Fake Filler Chrome extension to do that, and let's try to save it. Create settings... okay, so latitude and longitude probably should be in some different format. Let's actually delete them; maybe they're optional. I hope. "Create settings cannot be null." Okay, try again. Let me add `0.1` and `0.1` somewhere in the coordinates in Europe. Oh, successfully created! Great.

Now let's try to launch the homepage. We go to our homepage and yay, we have something! Of course, it's all testing data, but it at least shows something. It doesn't load Google Maps—that's fine—but that's some kind of a homepage without an image because I haven't uploaded the logo, I think. But it kind of works.

Next, let's see what's on that homepage from the controller point of view. In `FrontendController`, we already saw that we query all of those things that probably are needed for the homepage, and then we formulate all the data:

```php
<?php

namespace App\Http\Controllers;

use App\Category;
use App\Project;
use App\Service;
use App\Setting;
use App\Slider;
use App\StaticPage;

class FrontendController extends Controller
{
    public function index()
    {
        $settings = Setting::find(1);
        $sliders = Slider::all();
        $projects = Project::all();
        $services = Service::all();
        $staticPage = StaticPage::all();
        $category = Category::all();

        return view('frontend.index', [
            'settings' => $settings,
            'sliders' => $sliders,
            'projects' => $projects,
            'services' => $services,
            'staticPage' => $staticPage,
            'category' => $category,
        ]);
    }
}
```

Do we need all those temporary variables? Let's try to format it a bit for more readability, and I think we can use something called `compact()` here, or at least we can get rid of those extra variables. Instead of initializing the variables and using them only locally, why don't we do something like passing the queries directly?

```php
<?php

namespace App\Http\Controllers;

use App\Category;
use App\Project;
use App\Service;
use App\Setting;
use App\Slider;
use App\StaticPage;

class FrontendController extends Controller
{
    public function index()
    {
        return view('frontend.index', [
            'settings' => Setting::find(1),
            'sliders' => Slider::all(),
            'projects' => Project::all(),
            'services' => Service::all(),
            'staticPages' => StaticPage::all(),
            'categories' => Category::all(),
        ]);
    }
}
```

Notice the variable names: why was `staticPage` in singular when everything else was plural? And `category` as well. Naming things—again, I'm repeating that every time with almost every code review: please make it clear. Variable names are okay, but is it one category or is it multiple categories? If it's `all()`, then it's probably a list, so it should be `$staticPages` and `$categories`. Something like that. So we made our controller shorter without temporary variables.

And if we go to our homepage, let's search for category... no, we don't even see category here! Probably it's in some kind of include—not even sure. Some of those variables might not even be used on the homepage. I may be missing something, but static pages *are* used here as `$staticPages`. Another tip: don't pass variables to the view that you won't use.

Next, let's go through all the other methods in `FrontendController`. Let's see what we have here. `$project->slug`... I also see a lot of junior developers do something like `$where('slug', '=', $slug)`. That `'='` sign is not necessary; `where('slug', $slug)` works by default.

Also, setting up all the variables... I won't repeat the same thing. Although in some cases it makes sense if it's used in another place, but wait a minute: we are querying `$project` and we are querying galleries of that project separately. Is there a `hasMany` relationship? There is a `hasMany` relationship! So why don't we do eager loading?

```php
$project = Project::with('galleries')->where('slug', $slug)->firstOrFail();
```

It should probably be `galleries` in plural because it's a `hasMany` relation. Then we don't need a separate query for gallery, and we can access `$project->galleries` directly in the Blade file:

```blade
@foreach ($project->galleries as $gallery)
    <img src="{{ asset($gallery->image) }}" alt="">
@endforeach
```

Moving on to services: same thing, it should be less code. And for ordering, `orderBy('id', 'desc')` can be written in a shorter way using `latest()`:

```php
$services = Service::latest()->paginate(10);
```

And I see `$settings` fetched in almost every method! So couldn't we move it somewhere global? We have `$settings` in one method, `$settings` in another... You could potentially do a `__construct()` method in the same controller:

```php
<?php

namespace App\Http\Controllers;

use App\Setting;

class FrontendController extends Controller
{
    private $settings;

    public function __construct()
    {
        $this->settings = Setting::find(1);
    }
}
```

If it's used just in this controller on the front end, this makes sense, and then you can access `$this->settings`. Or if it's the same variable used across multiple controllers, then you should use a View Composer or `View::share()`.

Now, let's take a look at that route group for logged-in users. I see that it's checked for `middleware('auth', 'user.admin')`. I'm not sure if `user.admin` is needed here if all routes in this group are for admins. `auth` is enough if every logged-in user is an admin. Also, I would remove `'web'` from the route group middleware array because `web` is a default middleware group applied automatically to `routes/web.php`. So we can simplify it:

```php
Route::middleware(['auth'])->group(function () {
    // Admin routes
});
```

Then let's go to `HomeController`. I think it should be renamed to something like `DashboardController` because we already have the route `home` pointing to `FrontendController`, so `HomeController` actually acts as a dashboard controller. Inside `HomeController`, it just returns a static view, so nothing crazy there. But empty lines and code formatting... I will not repeat the same thing in every junior code review, but please read about PSR standards (like PSR-12) and how to format code properly.

Next, `UserController`. What do we have inside `__construct()`? `$this->middleware('auth')`. We don't need that inside the constructor if it's already defined in `routes/web.php`. Then in `index()`, we have `$users = User::all()`. Again, we can shorten the code and pass it directly to the view without initializing an unused local variable.

Then `create()` method: we have `$roles = Role::all()`, and we also have `$users = User::all()`. It doesn't really make much sense to pass `$users` to a user creation form unless there's a parent user selector. Let's open `users/create.blade.php` and search for `$users`... nothing found! So my guess is that we don't need `$users` here at all. Again, the lesson is: do not initialize variables that you don't actually need or use.

Let's go to our users table, add a user, and it works. Then I saw briefly in the user creation form that the form action is written as `url('/user')`. I would vote that you use named routes instead:

```blade
<form action="{{ route('users.store') }}" method="POST">
```

And instead of `{{ csrf_field() }}`, you can use the shorter Blade directive:

```blade
@csrf
```

Refresh, and we didn't break anything. Cool!

Then in `store()` method: again, unnecessary empty lines. And then `Validator::make()` and checking `if ($validator->fails())` manually... This can be much shorter! I'm a big fan of Form Requests, but even if you want to run validation inside the controller, you can use `$request->validate()`:

```php
public function store(Request $request)
{
    $validated = $request->validate([
        'name' => 'required|string|max:255',
        'email' => 'required|string|email|unique:users',
        'password' => 'required|string|min:6',
        'role_id' => 'required|integer',
    ]);

    User::create([
        'name' => $validated['name'],
        'email' => $validated['email'],
        'password' => bcrypt($validated['password']),
        'role_id' => $validated['role_id'],
    ]);

    return redirect()->route('users.index')->with('success', 'User created successfully.');
}
```

`$request->validate()` will automatically redirect back with errors and with input if validation fails, so you don't need to manually check `$validator->fails()` and call `redirect()->back()->withErrors()->withInput()`.

Then `show()` method: empty methods! Don't leave empty methods in your controllers if you don't use them. `edit()` method looks fine. `update()` could be done in a better way using `$request->validated()` with a Form Request class.

Let's take a look at other controllers, for example `StaticPageController`. Most of the controllers probably are just CRUDs with some extra logic like generating a slug. Assigning variables manually and calling `$page->save()` can be replaced with `StaticPage::create($request->validated())` assuming you have `$fillable` fields configured on the model.

Another interesting thing: `imageStore()`. What is `imageStore()`? I like that image processing is moved to a function, but is it `public` or `private` if it's used only inside the same controller? Also, creating folders manually for original, thumbnail, and medium images takes a lot of custom code. I would strongly advise using packages like Spatie's `laravel-medialibrary` for this. It handles conversions, thumbnails, and responsive images in just a few lines of code, replacing huge custom upload functions across multiple controllers.

I guess that's it for this code review! All the other controllers are more or less basic CRUDs with similar file upload logic. Let's wrap up. I hope these tips help you structure your code better and avoid common junior pitfalls!

---

## Code Review of a Blood Donation Request System

Hello guys, today we have another code review of a project by a junior developer, but with a very noble purpose: requesting blood and checking blood requests for non-governmental organizations. It's a simple Laravel 8 project based on Laravel UI as a front-end scaffolding. So you can register, fill in some form—let's use the Fake Filler Chrome extension—so we register, we're in on the dashboard, and then we can request blood, check blood requests, then there's a profile, then we can donate blood, create... So a few forms with validations, and also an admin area to manage all of that.

Let me show you the code, and let's see what advice I can give.

As usual, I start every code review to understand the project from routes. The routes are public, then there are `Auth::routes()` from Laravel UI, and then there's a user group of routes, and then there's an admin group of routes. Let me start here, and here I immediately can advise that this can be shorter. Instead of `Route::get()`, if the return is only a view, there's a separate method: `Route::view()`:

```php
<?php

use Illuminate\Support\Facades\Route;

// Instead of Route::get('/', function () { return view('index'); });
Route::view('/', 'index');
Route::view('/home', 'home.index');
```

I think this is the syntax: `Route::view('/index', 'index')`. You specify the URL, and you specify the Laravel Blade view. Let's refresh and see if it still works. It does! So same here: `Route::get('/home')` should be `Route::view('/home', 'home.index')` as well. Not sure if it's needed because two different URLs point to the same route, but oh well, that's shorter, right?

Next, in a few of my previous code reviews I mentioned this, but I want to emphasize again: code formatting. This route file is pretty hard to read because it's not formatted—the indentation is off. So `Route::get()` inside of this group... then this line, does it mean that this is a separate group? No, it doesn't, because `Route::group()` is here. So I would separate it like this, and then like this. Then it's more clear that this is a separate route group. On top of that, we can use automated code formatting from your IDE—like in my PhpStorm, there's **Code > Reformat Code**. What it does is add a few spaces here and indentation here, so it's a bit more readable.

Next, let me show you the user and admin groups and how we can reformat them a bit better, because there's a different logic here. In this group, we have `admin` middleware `auth`, and then `AdminCheck` is a separate middleware which we can find in `AdminCheckMiddleware`—this one. So that's for the admin group. For the user group, there's a separate middleware; I would assume there's no middleware defined in the routes at all, but in fact, if you go to `HomeController`, the middleware is in `__construct()`.

In my opinion, this is inconsistent. You should use middlewares in the routes—it's more readable, and then it's pretty clear which middleware is applied to which controller. You don't need to click every controller and check if it has middleware. In fact, when I clicked one of them—which one was it? `ProfileController`? No, `RequisitionController`—this `RequisitionController` doesn't have middleware! So probably the developer forgot that. To avoid that, I would advise having middleware here in the routes, either for every line or better, inside a route group:

```php
<?php

use App\Http\Controllers\DonationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RequisitionController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::get('/donations', [DonationController::class, 'index'])->name('donations.index');
    Route::get('/requisitions', [RequisitionController::class, 'index'])->name('requisitions.index');
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');

    Route::middleware(['admin'])->prefix('admin')->group(function () {
        // Admin routes here
    });
});
```

Let's do exactly that: `Route::middleware(['auth'])->group(...)` for all of those routes below, then a callback function, and inside of that function, let's copy and paste everything that we have below. Everything inside of that is protected by `auth`, and then we don't need `auth` repeated on each route. All of those controllers are protected by `auth`, and in all of those controllers, we can remove that `__construct()` method one by one. I won't do it manually in this video—just a few examples—we can remove those `__construct()` methods, and this is even a bit more readable. These routes are protected by `auth`, and inside of that `auth` group, another group is `admin` with a separate middleware.

I went through controllers and checked some things. One by one, what I've noticed... Let's go to `DonationController` and let's see: here in the `index()` method, `DonationController::index()` looks like this:

```php
<?php

namespace App\Http\Controllers;

use App\Models\Donation;

class DonationController extends Controller
{
    public function index()
    {
        $donations = Donation::where('user_id', auth()->id())->get();

        return view('user.donations.index', compact('donations'));
    }
}
```

So it's a page for a list of donations, and then here we have `Donation::where('user_id', auth()->id())->get()`, which is good. But then we have `->with('data', $donations)`. In that `user.donations.index` Blade view, if we open `index.blade.php` for user donations, we have `$data`—a table, and then `@foreach ($data as $d)` or `@forelse ($data as $d)`. It's great that they use `@forelse`, but I don't like the naming of the variables. `$data` and `$d` don't mean anything! Imagine another developer taking over your code to help that blood donation initiative, and they see that thing, and they don't really understand what is `$d` or what is `$data`.

Instead of `->with('data', ...)`—and I see `with('data', ...)` repeating all over the place in all the controllers, as you will see a bit later—instead of `with('data', ...)`, I would have `with('donations', $donations)` or use `compact('donations')`. That variable name is good! And then in Blade, `@forelse ($donations as $donation)` instead of `$d`:

```blade
@forelse ($donations as $donation)
    <tr>
        <td>{{ $donation->id }}</td>
        <td>{{ $donation->amount }}</td>
    </tr>
@empty
    <tr>
        <td colspan="2">No donations found.</td>
    </tr>
@endforelse
```

Let's replace `$d` with `$donation` using **Edit > Find > Replace**, replace all, and this is much more readable.

The next thing I want to discuss is profile management. Visually on the page, you can see the profile: it lists all your profile details, and then you can edit the profile. In the routes, there's `Route::resource('profile', ProfileController::class)`. I thought: why separate that resource with `index` and `update`, and then `edit` separately? It should probably be a route resource and `edit` should be a part of that. But if you think about it, there's no resource ID to edit—you're editing your own profile! So there's no `$user_id` or any object in the URL parameters; it's working with the currently authenticated user.

In my opinion, it should not be a resource. It should be just two routes: `Route::get()` and `Route::post()` (or `Route::put()`). To be honest, as a personal opinion, I wouldn't make a separate page to list the profile—I would immediately redirect to edit profile: click "Profile" and then you land on that form. Then we need two routes: `Route::get('/profile', ...)` for edit, and then `Route::put('/profile', ...)` for update:

```php
<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
```

I wouldn't perform all of that refactoring right now in this video, but just to show you, something like this makes `ProfileController` much more readable.

If we go to `ProfileController`, what else can we do here? Of course, we don't need empty resource methods anymore. Here again, you see `with('data', ...)`. Another thing: `auth()->user()`. You don't need to pass `auth()->user()` from the controller because `auth()->user()` or `Auth::user()` is available in Blade directly without any additional controller variables!

If you go to `profile/show.blade.php`, in here, data again—I don't like `$data`—you can do `auth()->user()->name` and replace all `$data` references with `auth()->user()`:

```blade
<div>
    <h1>{{ auth()->user()->name }}</h1>
    <p>{{ auth()->user()->email }}</p>
</div>
```

Then here in the controller, we don't need to pass anything at all!

Also, a quick tip about `Route::resource()`: if you're creating resource controllers, don't leave empty methods. Please do a cleanup after yourself so only the methods that actually do something stay in the controller. Right now, it's full of empty methods, and again, I need to scroll down to actually get to the meat of the file.

Speaking of that meat of the file—the main logic—let's stop and take a look at the `update()` function. There are a lot of different ways how we can perform the same thing. This is correct validation for only one field, and then updating the user, and then `$user->push()`. To be honest, for a long time I haven't seen `$user->push()` used—it should be `$user->save()`, I think. That is all correct, but we can make this controller shorter in a few ways. You can see this repeating `$user->name = $request->name`—all those fields matching for all the fields.

First, I will show you the shortest way using `$request->all()`, but it's a bit unsafe, so we will improve that in a minute. For now, the shortest way would be:

```php
auth()->user()->update($request->all());
```

That's it! Then you don't need anything else—just one line. For it to work, you need to ensure that your `User` model has `$fillable` fields defined:

```php
<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $fillable = [
        'name',
        'email',
        'username',
        'mobile',
        'other_contact',
        'blood_group',
        'is_donor',
        'last_donated',
        'cannot_donate_until',
    ];
}
```

All of those fields should be fillable, and then you can use that mass update function or mass create function. But as I mentioned, it's a bit unsafe because `$request->all()` takes everything that comes from the HTTP POST request. Someone may perform that POST request not from the browser, but from their API client like Postman or fake some data. If they guess the name of a field in the database—for example, they want to guess what the field for admin is, and there is a field `is_admin`—if someone passes `is_admin => 1` in the request, it would be updated as well! Someone may make themselves an admin, which is a huge security issue, obviously.

To avoid that, I suggest not using `$request->all()` at any time. Instead, you have two options. First, you can specify `$request->only()`, passing an array of keys:

```php
auth()->user()->update($request->only([
    'username',
    'mobile',
    'other_contact',
    'blood_group',
    'is_donor',
    'last_donated',
    'cannot_donate_until',
]));
```

Let's see if it matches: `name`, `email`, `password`... `password` is not here, `email` is not here, so we leave only what we actually want: `username`, `mobile`, `other_contact`, `blood_group`, `is_donor`, `last_donated`, `cannot_donate_until`. `cannot_donate_until` was missing, but then we need to add that to `$fillable` as well. So eight fields here and eight fields here—that's one way how you can do `$request->only()` instead of `$request->all()`, and this is safe.

Or there's another way: you can use Form Requests. You can generate one using `php artisan make:request UpdateProfileRequest`. Then instead of `Request $request` here, we use `UpdateProfileRequest $request`:

```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'username' => 'nullable|string|max:255',
            'mobile' => 'nullable|string|max:20',
            'other_contact' => 'nullable|string|max:20',
            'blood_group' => 'nullable|string',
            'is_donor' => 'nullable|boolean',
            'last_donated' => 'nullable|date',
            'cannot_donate_until' => 'nullable|date',
        ];
    }
}
```

By the way, in the generated Form Request, we need to set `authorize()` to `return true;`. Then in `rules()`, we specify all the fields. We copy all of them here and specify validation rules, even if they are optional—come up with some kind of validation rule, like `nullable`, `string`, `boolean`, `date`, etc.

Then in the controller, we don't use `$request->only()` or `$request->all()`, but `$request->validated()`. The `$request->validated()` method takes only the fields that are listed in the Form Request validation rules. It's impossible to pass `is_admin` or add any other unvalidated fields. That makes our controller method much shorter with only one or two lines of code:

```php
<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProfileRequest;

class ProfileController extends Controller
{
    public function update(UpdateProfileRequest $request)
    {
        auth()->user()->update($request->validated());

        return redirect()->route('profile.show')->with('success', 'Profile updated!');
    }
}
```

This is my favorite approach for CRUD `update()` or `store()` actions: validation rules inside a Form Request, and then using `$request->validated()` to update or create in one line.

Now I want to take a look at `RequisitionController`, specifically at the validation. Visually, I can go to "Request Blood", which is the `requisitions.create` form. I fill it in with Fake Filler, with some stuff that I need to edit. Mobile numbers should be 10 digits from what I remember... Let's try to trigger the validation. Validation says: "Alternate contact must be 10 digits." But then if I make them 10 digits, see what happens: I save... okay, "They must be different." Okay, so let them be different. I save, and then the error: "Please check the form below for errors." Do you see any errors here? I don't! So there is some kind of mismatch in validation rules.

Let's try to look at what errors are there. If we open `requisition/create.blade.php`, I see that for every field there is an `@error` section in Blade, which is correct. So obviously some error is not being displayed, although it is triggered. Let's change that to show all error messages at the top. For that, we go to the Laravel documentation for displaying validation errors. There's a well-known snippet to copy-paste:

```blade
@if ($errors->any())
    <div class="alert alert-danger">
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
```

We just need to show all the errors and see what actually happened. Resubmit the form, save, and then: "The when wanted field is required."

Let's investigate further. In `RequisitionController`, inside the `store()` method, we have `$request->validate($this->validateArray)`. What is `$this->validateArray`? It's some kind of array defined on the controller, which is again hard to read because I need to scroll to the right. It should be formatted cleanly. But my other question is: why do you need that `private $validateArray` property? It's used only once in `store()`. I thought there was an `update()` method reusing that array, but that's not the case—the `update()` method isn't even used. Maybe it will be used in the future, but that validation array should not be a private variable on the controller. Again, it should be a Form Request with an array of validation rules.

The actual error here: if we scroll to the right, let's search for `when_wanted`. `when_wanted` is required. If we search for that field name in Blade, it's `when_wanted` here, and the actual issue is that when validation fails, the value disappears! This input doesn't have the `old()` helper value set:

```blade
<input type="date" name="when_wanted" value="{{ old('when_wanted') }}" class="form-control">
```

It needs `value="{{ old('when_wanted') }}"`. Let's try it again: let's pick a date for `when_wanted`, let's leave another field with a validation error, we save, and the date stays populated now! If we fix the other field and save, it saves correctly.

This is kind of a live investigation of what could go wrong in validation. You should check for all edge cases in validation—at least fill in the form yourself 10 times with different options, or write automated tests for different options.

Another thing I wanted to emphasize that I've seen in the same `RequisitionController` is in the `show()` method—showing a requisition. If we click "Show" here, it's all working, but it's loading too much data manually:

```php
public function show(Requisition $requisition)
{
    return view('requisition.show', [
        'requisition' => $requisition->load('comments'),
    ]);
}
```

Instead of passing `with('data', $requisition)` and a separate `with('comments', $comments)`, we don't need to load comments separately if we use Eloquent relationships! In Blade, in `requisition/show.blade.php`, we can iterate over `$requisition->comments` directly:

```blade
@forelse ($requisition->comments as $comment)
    <p>{{ $comment->body }}</p>
@empty
    <p>No comments yet.</p>
@endforelse
```

We're loading the relationship on the model, so there's no need to pass a separate `$comments` variable from the controller.

Also, what I found related to `RequisitionComment` model relationships: a tip for relationship methods—empty lines should be placed between methods. And inside relationship definitions:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Requisition extends Model
{
    public function donations(): HasMany
    {
        return $this->hasMany(Donation::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(RequisitionComment::class);
    }
}
```

Those extra foreign key and local key parameters (`'requisition_id'`, `'id'`) are not needed if you follow Laravel's standard naming conventions! If the database column is `requisition_id` and the local key is `id`, `$this->hasMany(Donation::class)` works automatically without passing additional arguments. Also, the relationship method name should be plural, like `donations()` instead of `userDonations()`, and `comments()` instead of `requisitionComment()`.

Looking through all the other code, everything is pretty much repeating the things that I've mentioned: `$data` is used everywhere across all the CRUD actions. I won't repeat myself for the admin area because it's all pretty much the same. I also saw `OrganizationDetailController`, which has the same architectural issue as the profile: `Route::resource()` used when it only has single-record actions. It should probably be `get` and `post`/`put` methods instead of `Route::resource()`.

So that's it! A quick review which turned out to be not so quick. I hope you stayed until now, and if you want more reviews like this one, I already have a queue of people who sent me their repositories—so don't send me more for now, please! I have a queue of around five reviews that will be made in the upcoming weeks.

If you want to get them all, subscribe to the channel! And if you want to financially support me on this mission of daily videos and reviews of your code, check out one of the three products from myself and my team:

* My Laravel admin panel generator at [quickadminpanel.com](https://www.google.com/search?q=https://quickadminpanel.com)
* My 15 courses at [laraveldaily.teachable.com](https://laraveldaily.teachable.com)
* My set of Livewire components at [livewirekit.com](https://livewirekit.com)

See you guys in other videos!

---

## Code Review of a Mortgage and Finance Website

Hello guys! Today we'll have another code review of a more or less junior developer who created this website for mortgage and finance, with things like booking an appointment and an admin area. I will show you that in a minute, but before we do that code review, I want to show you something.

I've created a separate playlist because this will be my code review number 12 already! So I started pretty recently, but already have a few very popular code reviews. I've created a separate playlist so if you want to receive other code reviews, there are 11 videos at the moment, and there will be 12. Here on the right side you see all the lists: it's both reviews for junior code and some reviews of more professional code.

From here, I will try to make it more searchable, because the thing I see now is those code reviews are even titled in a similar way, so I don't remember which is which! Maybe I can advise something to someone by pointing out a specific code review or specific topic, so I will write a more detailed description of what we discuss during that code review and what we have learned, and maybe it will be more searchable in the future.

Speaking about more popular code reviews, I can celebrate now because my very first code review—this one—reached 100,000 views! Can you imagine that number? I haven't imagined that number or expected anything like that. Apparently code reviews touched a hot topic, and you like it and you want more of that, so let me continue with that! Let's do another code review for this mortgage product.

In this review, among other things, you will learn how to launch Artisan commands without a terminal on shared hosting probably, then some security issues (what happens if you forget a middleware), and then how to structure things like routes, views, controllers, and all of that typical Laravel stuff.

Let's start with routes, as usual. In the beginning of `routes/web.php`, you immediately can see why it is great to use an IDE like PhpStorm. I'm not sure if it happens the same way in VS Code or Sublime, but in this case, it immediately points out what is wrong: this controller isn't used in the routes, this as well, and `Storage` isn't used. In this case, `ContactController` doesn't even exist! Just a general piece of advice: do more cleanup. The code still works, but there are a lot of things that are underlined here.

Next, this part is pretty interesting. I haven't seen much of it before, but then I remembered why it is done this way. There is a `route:clear` route that performs a lot of Artisan commands and basically clears a lot of stuff. Similarly, there is a `route:migrate` route for the migration, and a `route:storage-link` route for the `storage:link` command:

```php
<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

Route::get('/clear', function () {
    Artisan::call('config:clear');
    Artisan::call('cache:clear');
    Artisan::call('view:clear');
    Artisan::call('key:generate');

    return 'Cleared!';
});

Route::get('/migrate', function () {
    Artisan::call('migrate');

    return 'Migrated!';
});

Route::get('/storage-link', function () {
    Artisan::call('storage:link');

    return 'Storage linked!';
});
```

Why would you do that? Why would you make a web route for the Artisan calls?

It's usually done on shared hosting where you don't have access to the terminal directly, so you cannot SSH into the machine. You create special routes that perform them for you, and it's pretty convenient. But the problem here is those routes are public! Someone can go into the browser, type `/clear`, and launch that command without the developer knowing. Some of them may be a security issue: `key:generate` should actually be run only once in the project probably, because regenerating the key invalidates the sessions for the users, from what I remember of the logic. Then for migration, it's probably safe, but you never know what's in your migration files.

My advice here would be to hide all of those under some kind of middleware—at least `auth` middleware, or maybe even more permissions. `auth` middleware is used later in the project: there are admin controllers, like `DashboardController` and other controllers. I would do those things as a method in `DashboardController` or other controllers, because `DashboardController` is protected by `auth`.

Next, I want to stop with this `IndexController` and `welcome`. If we go to that `IndexController`, it gets the data and loads `frontend.welcome`. If we open that `welcome.blade.php`, it looks like this: it extends the layout, then there's a header, then there's a body with a lot of `@include` directives, which is fine. Just one thing with the `@include` here:

```blade
<!-- @include('frontend.partials.services') -->
```

This is an HTML comment, which means that this would be actually rendered by Laravel, and the final HTML code will be commented out, but will still be present in the source code! I'm not sure if the developer meant it exactly that way—maybe they wanted to comment out the whole rendering of the `@include`. In Laravel, it's a different syntax for commenting:

```blade
{{-- @include('frontend.partials.services') --}}
```

There is this Blade syntax: `{{-- --}}`. If you put `@include` in here, as you can see, it's even in a different color in the IDE, which means it's not active. It is commented out on the Laravel level and won't even be rendered! Keep in mind: do you want to render and comment out in HTML, or do you want to totally skip the `@include` in Blade?

Now, in all the files for all that project—there's a front end, and then there are pages like 10 or 15 pages—I saw a thing repeating, and I want to challenge that. On `privacy-policy.blade.php`, you can see:

```blade
@section('content')
    @include('frontend.partials.header')
    {{-- Page content --}}
@endsection
```

Then on `feedback.blade.php`:

```blade
@section('content')
    @include('frontend.partials.header')
    {{-- Page content --}}
@endsection
```

I think there's no need to have a section header included inside every page. I think it should be done in a different way. We open a section, and we open one `@include` which is the same for all the pages, from what I've seen so far. Probably, if it's the same for every page, it should be moved to `layouts/app.blade.php` instead, unless the section header does something specific. Let's search for it in `layouts/app.blade.php`: it doesn't seem to have any variables. Let's take a look at the header: does it have any variables or dynamic elements? So far, I don't see any of them. Let's search for `$`—no, it's from jQuery!

So I think that whole thing should be moved from the specific page here into the layout file instead, like this:

```blade
<!DOCTYPE html>
<html>
<head>
    <title>App</title>
</head>
<body>
    @include('frontend.partials.header')

    <main>
        @yield('content')
    </main>
</body>
</html>
```

Then in all the other pages, you may skip including the header section altogether. Maybe I've missed something here, but I think that section is unnecessary.

Next, in the routes, if we scroll down:

```php
Route::get('/privacy-policy', function () {
    return view('frontend.privacy_policy');
})->name('privacy.policy');
```

There's a shorter way to do that! If your route has only a view returned, you can directly do `Route::view()`:

```php
Route::view('/privacy-policy', 'frontend.privacy_policy')->name('privacy.policy');
```

Then you don't need to have a callback function; you just need to pass the name of the view like this, with `name()`. Two parameters: URL and view name.

With such tips, I feel like I'm repeating myself! Every code review has something similar to other code reviews. I've mentioned that `Route::view()` in a code review before, just a few days ago. In the future, I will think whether to repeat the same things all over for every individual, or just point you to the other code review.

Okay, scrolling down the routes to the controllers now. If we get to `BookAppointmentController`, on the website you can download the e-book (I think this is the link), then you can book an appointment (this is the form), and then you can subscribe to the newsletter (I think it's in the footer somewhere), and what else you can do is give feedback.

My challenge here is the naming of the controller. All those four things are attached to `BookAppointmentController`, whereas in fact, the appointment happens only in one case: booking an appointment! That `BookAppointmentController` actually takes care of `store()`, which is `storeAppointment()`, and it is good. But then `storeSubscriber()`, `storeFeedback()`, and `storeEbookDownload()` are also in there!

I would challenge that: those e-book downloads, newsletter subscriptions, and feedback forms should be in a separate controller, like `HomeController` maybe, or something like that. `BookAppointmentController` is specifically for appointments, and everything else is for everything else separately. I know it's just a naming issue, but I'm challenging that because other developers in the future may read that code and think that the newsletter has something to do with appointment booking, and it's not the case—they are totally different things.

Next, if we scroll down to the admin group of controllers, I see inconsistency. In general, it's a typical thing for junior code. This is like my 12th review or something: junior developers are really inconsistent in the way they write code! One part is written in one way, another part is in another way, and both work, so we move on and don't touch it. I think cleanup of the code for readability is a quite important thing, and it actually may raise your level from junior to mid or to senior if you clean up after yourself.

Here we have a controller used in Laravel 8 syntax:

```php
use App\Http\Controllers\Admin\DashboardController;

Route::get('/admin/dashboard', [DashboardController::class, 'index'])->name('dashboard.index');
```

Down below, we go back to the old syntax from non-clickable controllers, where I cannot click with my PhpStorm to navigate to the controller:

```php
Route::get('/admin/contact', 'Admin\ContactController@index');
```

Why don't we do that in one consistent way and reference `DashboardController::class` like we did here? Then that `DashboardController` is imported in the `use` section on top. Remember, in the very beginning of the video, it was already imported! Now we actually use that import. I would challenge that we need to stick to one syntax for all routes:

```php
use App\Http\Controllers\Admin\AddressController;
use App\Http\Controllers\Admin\ContactController;
use App\Http\Controllers\Admin\DashboardController;

Route::get('/admin/dashboard', [DashboardController::class, 'index'])->name('dashboard.index');
Route::get('/admin/contact', [ContactController::class, 'index'])->name('contact.index');
Route::get('/admin/address', [AddressController::class, 'index'])->name('address.index');
```

I would suggest going through other controllers and moving those imports to the `use` section on top, using the same array syntax everywhere.

Now I see another thing that I see a lot in junior code reviews: `Route::resource()` is used for things that are not actually a resource! Let's take a look at `DashboardController` and what it has inside: `index()`, and then other resource methods. Do you see any code inside of `show()`, `edit()`, `update()`, or `destroy()`? They're all empty! And dashboard is what? It's just one dashboard—there's no "create dashboard" or "edit dashboard".

Instead of `Route::resource()` in this case, it should be `Route::get()` with the controller class and the `index` method:

```php
Route::get('/admin/dashboard', [DashboardController::class, 'index'])->name('dashboard.index');
```

Then delete all the unused methods in `DashboardController` except for `index()`, which you actually use. This controller becomes much shorter then! I haven't checked all the controllers, but I'm pretty sure a few of them are also not resource controllers, but just one or two methods.

Now I will show you why it is beneficial to add the middleware in the routes instead of separate controllers. In here, you have `SliderController` and other controllers, and the `auth` middleware is assigned inside the controller constructor:

```php
public function __construct()
{
    $this->middleware('auth');
}
```

The tricky part here... I will show you first: this is an admin area, and it's really simple. I've created a user for myself manually in the database, and we have an error with `dashboard.index`. I forgot while refactoring to assign a name here! `Route::get()` should have `->name('dashboard.index')` because it came from the `Route::resource()` before. Now we manually assign it, refresh, and here's our dashboard! It's all fine and working, and you can manage e-books, appointments, and all of that.

Look what happens if I log out! In fact, how can I log out? That's an interesting thing: there's no log out button or link! Probably they think they don't need it. But here's a trick for you: what if you don't have a logout button, and in Laravel you cannot just go to `/logout` because it's a `POST` request? The trick for you is to clear the cookies—clear the cookies of that particular website. Remove the session cookie, done!

If we refresh `laravel.test/login` and try to go to `/admin/dashboard`, we will be redirected out to login, so we are logged out. But now, here is the interesting thing! Let's take a look at other controllers—for example, `EbookController`. Do you see any middleware here? I don't!

Let's try to launch that e-book route. Remember, we're logged out: `/admin/ebook`. And we're in! We can see the admin panel data while unauthenticated! This is a security issue, and I think that should convince you that it's better to assign middleware in the routes file like this:

```php
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EbookController;

Route::middleware(['auth'])->prefix('admin')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard.index');
    Route::get('/ebook', [EbookController::class, 'index'])->name('ebook.index');
});
```

Group them under `Route::middleware(['auth'])` instead of doing that separately inside the controllers. When creating a new controller—or maybe another developer will create that controller—they may forget to add that middleware in the constructor!

The final thing I wanted to show you is how to not assume that the data is in the database. We have `ContactController` for the admin area, and it is used probably to manage home stuff like contact info, address, social media, and similar controllers. There is `AddressController`, which takes the address with `$id = 1`:

```php
public function edit()
{
    $address = Address::find(1);

    return view('admin.address.edit', compact('address'));
}
```

Then there's a `store()` or `update()` method—`edit()` and `update()`, actually—which just updates the address record and the contact record. I'm assuming it's for the home page. But what actually happens here when you take the contact with `$id = 1`? Do we have any contact for a new project which I've just downloaded and installed using database seeds? We don't have any contacts here! In the database, if we go to the `contacts` table, it's empty. Same for `addresses`.

So if I go to that admin area page, click on "Contact", I see an error: `Undefined offset: 0`.

There are two things I can advise here. First, do not assume that the data is in the database! If you do something like this, then you need to check if there is a contact. Probably it shouldn't be an array index like `$contact[0]`, it should be `first()`:

```php
$contact = Contact::first();
```

Because we have one contact row probably. Let's actually take a look at `admin/contact/index.blade.php`: how is it referenced here? Okay, contact information form, email address, and the value is `$contact[0]->email`. Of course it's not an array if there's one contact record! From what I understand in this logic, it should be `first()` here, and then we don't need `[0]` in Blade.

It would be better to do `firstOrFail()`:

```php
$contact = Contact::firstOrFail();
```

Which means that if the contact is not found, it will not show an unhandled PHP exception like this—in Laravel, it should show a `404 Not Found` page.

Even better in this case: that 404 page doesn't really say anything useful to the user. You can query `first()`, and if no contact is found, you can redirect somewhere with a specific error message, or you just can return `Contact not found. Check the database.` without any design.

Probably a better way would be to handle it in the Blade view `admin/contact/index.blade.php`. You check in here at the very top:

```blade
@if ($contact)
    <form action="{{ route('contact.update', $contact->id) }}" method="POST">
        @csrf
        @method('PUT')
        {{-- Form fields --}}
    </form>
@else
    <div class="alert alert-warning">
        No contact found in the database.
    </div>
@endif
```

Let's refresh, and we have "No contact found". That's better, because the user can navigate to wherever they want from the admin navigation from here.

Then I would challenge the whole idea of having a separate index for `ContactController`, a separate index for `AddressController`, and for others. I have a theory that all of those should be in a `SettingsController` somewhere. There should be a `settings` or `configs` table in the database, and then there would be one form to manage contact details, address, and social links. It would be a total of maybe 10 fields in the same database table, managed in one controller and on one page, instead of those three or four separate pages!

That's all I have for this review! These are the things I found. It doesn't mean that the code is bad—I found a few issues here and there, but for those who send me the code for review (and this time it was from Twitter), be prepared to have some criticism from me! It's great from your side that you are brave enough to have your code challenged. Only in this way do we learn together.

I actually learn from these videos about the topics that I need to shoot other videos on in the future, because I see weak spots in some junior code and what I need to repeat. And you all learn—not only that person from that project, but all of you! I hope you learned something here and there on how to make your code better.

If you want more code reviews like this one, subscribe to the channel! And if you want to support me on my mission financially, check out one of the three products you can see on the screen:

* My LivewireKit set of components (if we start from the bottom)
* My courses (now it's 16 courses on Teachable)
* My QuickAdminPanel Laravel generator

See you guys in other videos!

---

## Transforming to Route::resource(): A Focused Code Review

Hello guys! Last week I've shot a video called "Junior Code Review" which went almost viral and it was pretty popular, so I decided to shoot a follow-up to the same code and transform it into a proper `Route::resource()` CRUD.

So in this video, you can call it another junior code review, but on a specific topic: transform this set of routes into `Route::resource()`. And don't get me wrong, this code works, but in my opinion it may be more pretty, especially if you work in a team and someone else can take over the code in the future.

First, how it works visually: it's a table of production orders, and you may add a new order. It shows a modal window, enter something, you save, and you have the same table. And then you can edit some record in a modal window or delete a record. So again, it works! But now let's make it more pretty and more readable.

In theory of route resources by Laravel, there are seven verbs, seven actions: list of items, create form, submit of creating form, then showing the record, editing the record, updating the record, and deleting it. In this case, we have 5 actions because there is no `show()` method, and also create form is a part of `index` as a modal window. So we won't change how it works; we'll just transform the code.

So our goal is to replace all those five lines with this one line:

```php
<?php

use App\Http\Controllers\ProductionOrderController;
use Illuminate\Support\Facades\Route;

// Instead of individual routes:
// Route::get('/production-orders', [ProductionOrderController::class, 'index'])->name('productionorders');
// Route::post('/production-orders/create', [ProductionOrderController::class, 'create'])->name('productionorders.create');
// ...

Route::resource('production-orders', ProductionOrderController::class);
```

Let's start with `index` with list. Let's comment it out, and first thing is the name of the `index` route should be `index`, so name `productionorders` should be `production-orders.index`. But if we use `Route::resource()`, then we don't need to specify that—it automatically takes care of it and assigns those route names, so we can comment that out as well.

Let's go to that controller and see what `index` does. Let's reformat it a bit with PhpStorm, and okay, `index()` shows the table view. Let's try to load that from `Route::resource()`. We refresh the page, there will be probably an error—and in this video we will go one by one, error by error, fixing them!

So in the table view, which is `index.blade.php`, there is no `productionorders.delete` route. Let's open that table view and search for `delete`: `productionorders.delete`. It's a link to delete the record, and we will take care of that the last. And also there's `edit` view that wouldn't work for now, so let me comment it out temporarily.

Refresh the page: now there's no `productionorders.create`. Okay, let's take care of `create`. Copy that, paste here, okay, and this is a modal window for `create` form. We need to assign the route according to all those names: so if we open up the table, `photos.store` should be the route name, so `production-orders.store`, and it will automatically call the method called `store()`.

So if we refresh the page now, it loads, and it loads the modal window. But now if we fill it in, `store()` method wouldn't be called because in the original `routes/web.php` it's not called `store()`, it's called `create` (`POST` to `/create`). So we need to find the method `create()` in the controller and rename it to `store()`.

I already see that the methods are not in the order, so we will reorder them as well. Let's take care of `create`, and let's put them on top: `index()`, and then `create()`, and it should be `store()`. In this video I will not change the internals of the methods almost—that should be optimized as well—but the goal here is to put `Route::resource()` in `routes/web.php`.

The only thing I would change is redirect—not `redirect()->back()`, but `redirect()->route()` and route name. What is the name of the list? It's `production-orders.index`:

```php
<?php

namespace App\Http\Controllers;

use App\Models\ProductionOrder;
use Illuminate\Http\Request;

class ProductionOrderController extends Controller
{
    public function index()
    {
        $productionOrders = ProductionOrder::all();

        return view('production_orders.index', compact('productionOrders'));
    }

    public function store(Request $request)
    {
        ProductionOrder::create($request->all());

        return redirect()->route('production-orders.index');
    }
}
```

Let's try it out! Let's add some numbers, some amount, and some name, save, and yay! We successfully transformed `index`, `create`, and `store`.

Next is `edit` form. So if we go to the table view Blade, the thing that we commented out, let's return back the edit button. There is an edit button, and it leads to that route which should be changed according to the resource structure again, and it should be `.edit`: `production-orders.edit`.

Let's try it out! Refresh the page, click edit, and it should probably throw an error because the method is named differently. In the original `routes/web.php`, `GET` to the update is called `update/{id}` and the name is `createview`, which is pretty bad in itself—it's an edit view, it's not `createview`, so even naming is wrong! But anyway, let's find that `createview` somewhere here, and it's the last again. Let's move it up! So `createview` should come before `update` and `delete`, and it should be renamed to `edit()`.

Now if we refresh that, it's a better error—another error! So in the Blade of that production update order, there is no route for `productionorders`. Of course, because it should be `production-orders.index`.

Now refresh again: `productionorders.update` not defined. So `productionorders.update` is a form submission route, which should be `production-orders.update`.

Refresh again: `productionorder` is not defined. So probably somewhere else here at the bottom, `production-orders.index`.

Refresh, and yay, we have `edit` form!

Before we move to `update`, I would like to introduce a thing called Route Model Binding in the controller. Instead of searching for `$id` like this:

```php
$productionOrder = ProductionOrder::findOrFail($id);
```

Laravel has a smart system to run `findOrFail()` under the hood for you if you specify the parameters correctly! So you may pass as a parameter `ProductionOrder $productionOrder` object, and naming here is pretty important: `productionOrder` should be singular from `routes/web.php` `production-orders`. And then what it does: we don't need that line at all because `$productionOrder` comes automatically with Route Model Binding!

And then in the table view, we pass not the `$id`, but pass the whole object:

```blade
<a href="{{ route('production-orders.edit', $productionOrder) }}">Edit</a>
```

Let's try it out! Refresh, it still works.

Now let's go to the `update()`. So in the update order view, I would actually rename even the views to `edit.blade.php`, `index.blade.php`, or `create.blade.php`, but that's a personal preference. So we go to `production-orders.update` method `POST`. According to Laravel standards of `Route::resource()`, the verb for `update` should be `PUT` or `PATCH`. To do that, we add `@method('PUT')` here in caps, then it would be automatically redirected to the correct route:

```blade
<form action="{{ route('production-orders.update', $productionOrder) }}" method="POST">
    @csrf
    @method('PUT')
    {{-- Form fields --}}
</form>
```

Let's try it out! Refresh the page, let's put some `1` at the end. Probably there will be some error, and this is another bad practice by the way with this project in particular: the validation. If the validation is incorrect, then it just redirects back without any errors!

Let's take a look what `update()` method does wrong and why it redirects back. So `update()` method exists with the correct name. Let's put it before `delete()`—so let's put `delete()` a bit down below—and let's take a look at `update()` method. There is a validation; it could be done better with Form Request or `$request->validate()`, but this is not our goal in this video. What I've noticed though is incorrect field name: `production_order_name` here, and `production_order_number` is the actual name. So if we change that to `production_order_number`, that validation should pass.

Let's try it out: let's add `1` here, and it is updated! But redirected back, and this is one of the reasons why I don't like `redirect()->back()` as a success thing. We should return to the actual route of `production-orders.index`.

Let's try it out again: let's add another `1` at the end, and we have a success thing!

Also, let's add Route Model Binding to here as well, so instead of `$id`, let's add `ProductionOrder $productionOrder` like this:

```php
public function update(Request $request, ProductionOrder $productionOrder)
{
    $productionOrder->update($request->all());

    return redirect()->route('production-orders.index');
}
```

Then we don't need `findOrFail()` here! And also in the `edit()` method, we pass not `$id`, we pass full object like this. Refresh again, `edit` form works. Let's delete one of those ones, we save, and it is updated successfully.

Finally, let's take care of `delete` and `destroy()` action. The error here in this code is I see that the `delete` method is a `GET` link, just linked to the route. It should be a form for security reasons! Instead of this link to delete route, it should be a form with method `POST` to the action of route `production-orders.destroy`, and then we will pass the `$productionOrder` also with Route Model Binding.

Then we add `@csrf` after that form, and `@method('DELETE')` similar to what we did with `PUT`. For `destroy()` method we need `DELETE`, and then we need to add a submit button, so that link will actually become a submit button:

```blade
<form action="{{ route('production-orders.destroy', $productionOrder) }}" method="POST" style="display: inline-block;">
    @csrf
    @method('DELETE')
    <button type="submit" onclick="return confirm('Are you sure?')">Delete</button>
</form>
```

Let's copy that or cut actually into here, and instead of a link, let's make it a button. We don't need `href` here anymore, so we delete it like this, and then at the end of the line there's a button closing: `</button>`. Also, button `type="submit"`.

Let's refresh! The list looks like this, and we have a delete button. With styling, forms in HTML are rendered as new line. To avoid that, you need to play around with CSS style. The simplest way in this example: I will just add inline style `style="display: inline-block;"` like this. We refresh, and there's a delete button!

Also, we need to add a confirmation which also didn't exist in this previous code: `onsubmit` of the form or `onclick` of that submit, we should add `onclick` JavaScript. It may be inline—you can do that another way, but I just like to do it simple: `onclick="return confirm('Are you sure?')"`.

And then if you click that button, it's asking you: "Are you sure?" If you cancel, then nothing happens. But if you do want to delete, there will be an error because it's looking for a method called `destroy()`. In the old code, the method is called `delete()`, and we need to rename that to `destroy()`.

And also we need to add that Route Model Binding: `ProductionOrder $productionOrder`. Then we don't need this line, we delete, and then again we don't redirect back, redirect to route of `production-orders.index`:

```php
public function destroy(ProductionOrder $productionOrder)
{
    $productionOrder->delete();

    return redirect()->route('production-orders.index');
}
```

Refresh again, resubmit the form, and as you can see, the record is deleted!

So now, what do we have here?

In `routes/web.php`, we have one line instead of five:

```php
use App\Http\Controllers\ProductionOrderController;
use Illuminate\Support\Facades\Route;

Route::resource('production-orders', ProductionOrderController::class);
```

In the controller, we have all the methods that are in order of things actually happening: list (`index`), then `create` and `store`, then `edit`, `update`, and `destroy`:

```php
<?php

namespace App\Http\Controllers;

use App\Models\ProductionOrder;
use Illuminate\Http\Request;

class ProductionOrderController extends Controller
{
    public function index()
    {
        $productionOrders = ProductionOrder::all();

        return view('production_orders.index', compact('productionOrders'));
    }

    public function store(Request $request)
    {
        ProductionOrder::create($request->all());

        return redirect()->route('production-orders.index');
    }

    public function edit(ProductionOrder $productionOrder)
    {
        return view('production_orders.edit', compact('productionOrder'));
    }

    public function update(Request $request, ProductionOrder $productionOrder)
    {
        $productionOrder->update($request->all());

        return redirect()->route('production-orders.index');
    }

    public function destroy(ProductionOrder $productionOrder)
    {
        $productionOrder->delete();

        return redirect()->route('production-orders.index');
    }
}
```

And also there's a bit more order of redirecting to the actual routes, using Route Model Binding to make controllers a bit shorter. I think it's already a big step to make that code better!

What do you think? Anything I've missed in doing route resource? Shoot in the comments, and I'll probably make more code reviews/videos like this one, like making the real code better.

And again, as I said in a previous video, I'm doing that not to scrutinize or blame that person for this code—it's a junior/beginner developer, and that code already worked even before my changes! My goal here is to make beginners' or juniors' code better so they would work effectively in bigger teams with bigger projects.

If you want to support me on my mission, you can support me financially by checking out one of three products you can see on the screen:

* Our QuickAdminPanel admin panel generator at [quickadminpanel.com](https://www.google.com/search?q=https://quickadminpanel.com)
* My 16 courses at [laraveldaily.teachable.com](https://laraveldaily.teachable.com)
* My Livewire components kit at [livewirekit.com](https://livewirekit.com)

See you guys in other videos!

---

---

## Code Review of the Mealing Project: Events, Listeners, and Custom Rules

Hello guys, today we have a code review of a Laravel project by Justin Byrne called Mealing. He suggested that on Twitter when I requested code reviews for repositories, and this is a Laravel project to basically manage meals. So if you log in with admin, here's the dashboard where you can manage the menus, manage some meals—for example, meals—and then you go create meal, there's a form. Then ingredients, which can be managed by admin here: list all ingredients or add new ingredient, for example, sugar or something, create ingredient. Part of that is powered by Livewire, but generally all the project is Laravel. And in this video, I will both show you something to learn from—like events and listeners and like creating your own custom validation rule—but also I will point out a few things that could be done better or written in a shorter code. And also this video will have part two or maybe even part three and four because some topics I've separated into separate videos like Livewire, like Eloquent filters, and Spatie permissions, so subscribe to the channel to get all of those later. But for now, let's generally see the repository, the code, and things I've noticed.

First thing I wanted to show you is custom validation rule. An example of that is managing your password on your profile, and if your password doesn't match with the current password, doesn't matter if all the other validation rules are passing, you would get "User details don't match our records." So checking the current password is done with a custom validation rule. There is a file called `app/Rules/CurrentPasswordRule.php`, and you can generate any custom rule with an Artisan command:

```bash
php artisan make:rule SomeRule
```

So it generates the rule with empty constructor and with two methods, `passes()` and `message()`. And for password rule, Justin added his own conditions, like checking the `Hash::check()` of the password, and if it doesn't match with the value of the field, we return `false`. Great! And using of that rule is in the form request of `ChangePasswordRequest`: rules are `current_password` required and then this custom validation rule. And then that `ChangePasswordRequest` class is used in the profile controller method `password()` as a form request validation, so that's how you can generate the validation rule for any rule that is outside of default Laravel validation. One thing I would probably do a bit better is instead of having `if` and `false`, you can just return—so return `true` or `false`, return if `Hash::check()` is `true` or `false` like this:

```php
<?php

namespace App\Rules;

use Illuminate\Contracts\Validation\Rule;
use Illuminate\Support\Facades\Hash;

class CurrentPasswordRule implements Rule
{
    public function passes($attribute, $value): bool
    {
        return Hash::check($value, auth()->user()->password);
    }

    public function message(): string
    {
        return 'User details don\'t match our records.';
    }
}
```

So one line `return Hash::check()`. It returns `true` or `false`, as you can see the `bool` is the result of that method, and `bool` is what is expected from `passes()` method.

The next thing that I wanted to show you is events and listeners. So in this example, administrator approves the user, and when the user is approved, the email should be sent, and it is done by using in the Laravel model of `User` static function `boot()`. And after `parent::boot()`, there is an `updated()` method being kind of tracked, and you can do that with model observers as well, but this is done in the model itself. So if the email is verified by user themselves, then there is an event of `UserVerified`, but in this case we are taking a look at approved. So if there is an approved method happening, there is an event `NewUserApproved`. And what happens after the event? The event is being listened to. So why this pattern is called events and listeners? There are two sides of the story: events is whenever something happens and you just announce to the whole system that the event happened, and then the listener class or multiple classes listen to that event and perform whatever you want. So there is a file called `EventServiceProvider` where you list what listener classes should listen for which events. So in our case, both of those are listened by listener classes, and in this case `SendUserApprovedNotification` class is a listener class, and in the `handle()` method of `UserApproved`, there's a notification sent to the user. A notification class is `ApprovedUser`, which sends the email message "Your account has been approved." So events and listeners are kind of a pattern of separating the logic from controllers or from your models. So the main event happens in the controller or in the model in this case, and then separately, separate other classes watch for the changes.

Side note: both of those examples are available on my laravelexamples.com recently launched project, so custom validation rules has six examples—so six repositories—and then events and listeners have seven examples.

Now let's move on to other parts of the code. Now I want to show you something about database seeders and migrations. So this is not good or bad thing to learn from or to fix; it's just different from what I've seen so far elsewhere and what I've done myself. So there is a file called `AdminUserSeeder` for example, where I found the credentials for the main admin, and there are other seeders for allergens, for menu, for permissions, and other stuff, and I was expecting to find it all in `DatabaseSeeder` like listing all the classes, but it's not the case. And there are even two weird things here: first, the underlining of those classes mean that they don't exist, undefined class. And if you compare those names to these names, apparently those indeed don't exist—none of those classes exist! So there's `AllergenSeeder`, but here's `AllergenPermissionSeeder`, which doesn't exist. So where those seeds are used? Apparently in migrations directly. So if we go for example to `create_allergens_table` migration file, there's an `allergens` table being created, and also directly from the migration, Justin decided to call the `AllergenSeeder` like this: so create the object and run it. And `AllergenSeeder` looks like this. So if we go for example `AdminUserSeeder`, let's take a look where it is found in the project, and we have a separate migration `add_new_users_to_user_table`, which only calls the seed. So this is kind of a weird behavior—maybe Justin if you're watching this video, comment below why you did it this way—but I wanted to show you that it is possible to call the seeds from migrations directly by initiating their classes. But generally in this project, the thought is when you run migrations, all the data is seeded automatically with migrations.

And finally, a few things that I would advise to improve to make the code a bit shorter and maybe more readable. So for example, in `AllergenController` in `store()` method, there's this sentence: `Allergen::create()` and then `name` equals `name` and `icon` equals `icon`. This can be shortened, especially when you use form request class which validates both of those fields—they are both available in one array called `$request->validated()`. This is the method that would return the same thing, so all the fields that are listed in the form request class. But be careful with that: if you miss some validation—for example, this—then `$request->validated()` would contain only `icon` and not the `name`. If the fields listed here are different in your case from these rules, then don't use `$request->validated()`; it's only for identical amount of fields. But I do advise to keep them identical.

And also a similar example, which is even more screaming for a little bit of refactoring: `RecipeController`, same thing—`$user->recipes()->create()` and then all of those are listed here, and you can use `$request->validated()` because probably all those fields are here, so you can do instead of that `$request->validated()`. In all fairness to defend Justin, he did use `$request->validated()` in other controllers—maybe he just didn't get to those controllers which I have checked just now. He is still actively working on the repository from what I've seen in the last days, a lot of commits, so check for new changes as well, maybe even after this video.

Next, I want to give an advice to shorten this `destroy()` method of `IngredientController`, and I see a few things to improve here. First, to `abort_if()` statements with the same result of `403` code, which is forbidden if something goes wrong, so this can be combined into one `abort_if()`:

```php
<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use Illuminate\Support\Facades\Gate;

class IngredientController extends Controller
{
    public function destroy(Ingredient $ingredient)
    {
        abort_if(Gate::denies('delete', $ingredient) || $ingredient->user_id !== auth()->id(), 403);

        $ingredient->delete();

        return redirect()->route('ingredients.index');
    }
}
```

So if this match or `Gate::denies()` like this, probably like this, and then we don't need the second `abort_if()`, right? So if `Gate::denies()` or this condition isn't met, then `403`. And then another thing—and I see it quite often in the repositories, in the open source repositories—this calling the relationship where you don't really need the relationship in fact: so `$ingredient->user_id`. And if we go to the `Ingredient` here, `user` is a `belongsTo` relationship, but there's also a field `user_id` which powers that relationship. So we don't need to check that `user` at all here, we can just call `user_id`, and that would prevent potential queries to the database because sometimes when calling the relationship we do have another new query to the database. So this is kind of the final version of the method that I would suggest.

And final thing is in the `RecipeController` `store()` method, where Justin tries to use many-to-many relationship and attach ingredients to newly created recipe, which is cool: we create the recipe, and then for each of the ingredients that we get from the request, we attach the ingredient with quantity, with quantities that we also get from request, which is fine. But I don't like this sentence: so for each of the ingredients, we search for that in the database. And first thing, what if we don't find it? So there's no validation, for example—it should probably be something like `if ($ingredient)` then we attach, so that's one advice, one piece of advice like this. But also to the `attach()`, we don't need to pass the full object, it's just enough to pass the ID, so we don't even need to find that in the database. Instead of that, we could pass this to here:

```php
<?php

namespace App\Http\Controllers;

use App\Http\Requests\RecipeStoreRequest;
use App\Models\Recipe;

class RecipeController extends Controller
{
    public function store(RecipeStoreRequest $request)
    {
        $recipe = Recipe::create($request->validated());

        foreach ($request->input('ingredients', []) as $ingredientId => $quantity) {
            $recipe->ingredients()->attach($ingredientId, ['quantity' => $quantity]);
        }

        foreach ($request->input('allergens', []) as $allergenId) {
            $recipe->allergens()->attach($allergenId);
        }

        return redirect()->route('recipes.index');
    }
}
```

And then we delete all of that, and this is the final sentence. And similar down below, finding the allergen and attaching that, we don't need to have `find()`, we just pass ID here and we don't have another query to the database for each of the ingredient or each of allergen.

And that's it for this video of Justin's project Mealing, but I will continue with that repository, and in separate videos I'm planning to show you such things as Livewire—so I've opened the `composer.json` of that project and will show you what it uses. So Livewire, then there's an interesting project of filtering query string—for example, when you search for something and your URL contains like `sort_by` something, `filter_by` something, so this package helps with that. And there's also another package by Spatie doing similar things, so I want to demo those. And also I want to dig deeper how Laravel permission works in that project, and I want to comment on what's inside. I'm not sure if I will make all those three videos, maybe some of them will be questionable, but still if you want to get them, subscribe to my channel because I keep shooting daily videos with reviewing of the repositories, some advice, Laravel tips, and stuff like that. So join more than 60,000 subscribers, and if you want to support my daily mission of daily videos, check out one of the three products that you can see on the screen now: QuickAdminPanel generator, my courses, or Livewire Kit. And see you guys in other videos!

---

## Well-Structured Laravel Code: A Review of Controllers, Policies, and Actions

Hello guys, today I will review someone's Laravel code sent to me for review, but not from the point of junior Laravel code, and I am coaching and teaching actually the opposite. I looked at the code and was pleasantly surprised how well it is structured, and I want to show it kind of as an example how you would structure a typical Laravel controller for a typical kind of CRUD operation putting different parts of the behavior in different classes. So we'll talk about gates and policies, also action classes, validation, and much more. Let me know in the comments below if you like this code as much as I did.

So pretty typical `routes/web.php` with a few resourceful controllers:

```php
<?php

use App\Http\Controllers\SeasonController;
use Illuminate\Support\Facades\Route;

Route::resource('seasons', SeasonController::class)->only([
    'index',
    'create',
    'store',
    'edit',
    'update',
]);
```

And let's take a look at one of them. By the way, one thing I didn't like in this case is listing the `only()` methods—except for I would probably list `except()`, so `except()` from those seven methods. So instead of listing the `only()`, I would list `show` and `destroy` as `except()`:

```php
<?php

use App\Http\Controllers\SeasonController;
use Illuminate\Support\Facades\Route;

Route::resource('seasons', SeasonController::class)->except([
    'show',
    'destroy',
]);
```

So that part I would change.

But now inside of the controller, there are quite a few interesting things we can find. So `index()` method, the parameters `$request`, which is automatically parsed by Laravel. But what is that `LatestSeasonQuery`? So this is the thing I don't see much in Laravel codes, but this is quite an interesting pattern to have query typical rules related to, for example, model of `Season` or latest season. So inside of that `SeasonQuery`, you kind of override query builder with whatever additional parameters you want. It's kind of like a global scope, but global scope with specific name, and it's called a query instead of global scope, and it's explicit here.

Interestingly, in the same `index()` method later, the query that is from here is also used with global scope, but not global scope set for all the model, but specific global scope. So we have `SearchScope` with `apply()` with `Builder` `$where`, and then this is applied here, also `paginate()` with configuration. So you may already see the pattern that a lot of things are offloaded from the controller to some kind of configuration. So query here configured as latest query, then the scope which is added in the `index()`, and then configuration limit, and then finally to put the data into Inertia Vue.js component or ReactJS component, we have this `SeasonData::collect()`. `SeasonData` is a class with Spatie Laravel Data package which defines the columns that should be returned.

If we take a look at the documentation of that package, Spatie Laravel Data introduction, this is the example of a class and then what you can do with that. One of the use cases in this particular project is collections with `SongData::collect()` or `SongData::collect(Song::all())`, which is similar to what is happening here, or in fact in this case we define the query and then put `SeasonData` into `collect()`. So similar to the use case on the official page of the documentation, as a result we get only those two fields `uuid` and `name`, and this is kind of the definition of what data comes for the Eloquent model—even if there's more columns in the database, it's kind of like DTO in a way, just more broadly Laravel Data to define the structure of the season. On Laravel Daily website, we have quite a few resources about DTO and value objects, so I will link that page in the description below and you may read some more.

But now if we're back to our code, I want to get from `index()` to more interesting methods like `create()`. We have `Gate::authorize()`, and actually in all methods `Gate::authorize()` related to model: then `create` model name, then `store` model name, and so on. And of course, this is powered by policy. So we have `SeasonPolicy`, which in turn uses `$user->can()`, which is powered by another package of Spatie Laravel Permission, and this is interesting idea to have enum for all the permissions—so the list of constants to avoid using those strings in the project. So yeah, we have policy which then is used in the controller, and this pattern is used in other controllers as well.

Now what I want to show is this `CreateSeason` action for methods like `store()`, and then also `update()` and other controllers as well:

```php
<?php

namespace App\Http\Controllers;

use App\Actions\CreateSeason;
use App\Http\Requests\StoreSeasonRequest;
use App\Models\Season;
use Illuminate\Support\Facades\Gate;

class SeasonController extends Controller
{
    public function store(StoreSeasonRequest $request, CreateSeason $action)
    {
        Gate::authorize('create', Season::class);

        $action->execute($request->validated());

        return redirect()->route('seasons.index');
    }
}
```

Action pattern became quite popular in recent months and years in Laravel. So how it works in this case: we have `CreateSeason` action. Personally, I would probably suffix that to `CreateSeasonAction` like this, so it would be easy to find in the search and from the file name just know that it is an action class. But anyway, in this case, the action is simple, just creating the data with attributes.

But generally, what I like about the structure, what I mentioned in the beginning of this video, is consistency. So all controllers use policy, then action classes, then `$request->validated()` everything, which means that the validation comes in form request class. So basically with that structure, whoever opens whichever controller in the future with this project, they can predict what would be inside for typical CRUD controller.

I even tweeted about it recently with this example that I get the question of how to structure Laravel projects, and if I see something like this inconsistency—like one controller has one pattern like invocable, other controller has `index()` method—this kind of immediately tells to me that the project is not in good maintainable shape, especially if you work in a team.

And another example of the same point, a YouTube comment: recently I posted a short about Laravel controller structure and code styling, and I received this common genuine question, "Who cares?" And this is my answer—I want to kind of quote it. And indeed, some developers care just about the code works or not, especially those who work solo, especially juniors who just want to deliver project quickly or freelancers who don't even care about the code that much because the goal is to deliver the project, the first version of the project to the client. But if you work in a team, consistency of the code, any pattern you choose, it needs to be consistent.

So that's why I like this project. You may disagree with some of the patterns here; you may not want to use queries or global scopes here, but consistency! If we go to any other controller, see here: query, `Gate::authorize()`, `Builder`, `SportData`, another DTO with Laravel Data. And if we go to any other controller, `UserController` should be same thing, with maybe in this case more functionality for users, but you get the idea.

So yeah, this is code example I wanted to show to you guys as an example of CRUD, typical CRUD in Laravel, one version which I did like, but I want to hear your opinion. Would you do something differently for this project from the things that you saw in this video or you would pass this code in your code review? Let's discuss in the comments below! Subscribe to the channel and see you guys in other!

---

---

## Multiple Code Reviews: File Upload Approaches and Best Practices

Hello guys, today we'll have another code review, and this time a bit different: it will be a multiple code review from the group of my students I'm currently mentoring as a pet project in my local Lithuanian community.

I got a few questions from you about mentoring in general because I mentioned it on my videos, and you asked how can you participate in that program. So currently that program is closed and running, and I don't accept anyone else, but stay tuned for spring news. So after the first cohort of testing my mentorship skills, maybe I will expand it internationally—we'll see, I'm not decided yet. So stay tuned and subscribe to this channel!

Meanwhile, let's take a look how some of my students implemented file upload and specifically image upload in their projects. And these will be examples from the code that I won't even refactor mostly; I will just show you the different ways how you can approach different things related to file upload and image upload. So this video is more like code review with demonstration of various approaches, so there's no right or wrong here, I will just comment on some stuff that could be improved a bit.

So the task is simple: there is a form to upload a book, and one of those fields is a cover image. And in addition to just uploading the file, the task is to validate that it's an image, resize it properly so it would fit in the list of books, and take care that the file name is unique and wouldn't conflict with any other file names. Let's see topic by topic how different students approached it.

First, let me talk about validation, and there are certain Laravel validation rules that you can apply to images. See here in this line: first, you can validate that it's an image, and then you can choose the mimes of which extensions would you accept—for example, in your case you may not accept GIFs or SVGs or something—and also you can specify max size of the files:

```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreBookRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'cover_image' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ];
    }
}
```

In addition to that, I have an article, quite an old one, on my older Laravel Daily blog, which I don't write to anymore because I switched to fully video production, but still a lot of articles are relevant. And there are four rules that I mention here: for example, for images, you can specify dimensions or even ratio that should be 3 to 2, and combine rules to have a few image validation rules in one:

```php
'cover_image' => 'required|image|mimes:jpg,png|dimensions:min_width=100,min_height=200,ratio=3/2',
```

And also there's a problem that I see often is how you can upload bigger files, bigger than 2 megabytes, because 2 megabytes I think it's a default max file upload in PHP settings. And I have another article, and I will link that in the description of this video—link to all those articles—if you want to increase the max file size in Laravel.

There are three places that you need to check: Laravel validation `size`, then your settings in `php.ini`—and there are two places that you need to check: `upload_max_filesize` and `post_max_size`, that's for all `POST` requests, so you need to increase both of them and check that you're working with right PHP in your own right PHP version—and then there are settings for web server, whether you're using Nginx or Apache or something else, there could be max settings in those web servers. Otherwise, if you don't increase them, you will just get `413 Request Entity Too Large` and your code wouldn't even reach Laravel stage; it will throw error on the web server level.

Okay, so we touched on validation. Next topic: how to randomize file names to make sure that if two different users upload the same file name like `image.png`, that it wouldn't conflict. And I will show you a few students' examples how they do that. Most of them actually—have a group of 25 students who perform this task already—and most of them did it based on timestamp. So file name, they built the file name based on `time()` and extension and maybe original file name, which is okay.

Another example is this is a `private` method: so there is a file, then we have `uploadCover()`, and I like GitHub navigation for that by the way. Again, cover name: `$userId`, `time()`, and then extension. So then we are pretty sure that the file name is unique and won't conflict with others.

But for this, I would have another advice: I really like separating files into folders, so each file has its own folder with its own thumbnails and resized images, which you can see on the screen and we will get to that in a minute. So you will have something like `public/images/books`, then image ID, and then file name, which would be original file name.

I really like to stay with the original file name, so whatever user uploaded `picture.png`, it will be `picture.png` when downloaded on the other end, instead of our own default image, which may be even insecure if you put `$userId` in file name then you expose user ID as a public file, which may be a security issue. Timestamp isn't, although it may also give too much information, like when the file was uploaded.

So I'm not a big fan of this decision. It works, it's an okay code, but I would preserve the original file name and put the file into a subfolder. To do that, of course, we need to have file identifier of some kind, and we don't because that field is inside of `books` table. And this is one of the reason I like to use a package called Spatie Media Library, and some of my students did use that.

So a few examples of that: all you need to do in the controller if you have that package installed is `addMediaFromRequest()` and choose the media collection, and then it would create a new record in database table `media` and put the file `book_image` into `storage/app/public/media/{id}`, which is file ID, and then subfolder.

A different option is in this case a student has a method on the model, which is fine: we have `attachCover()`, which does `addMediaFromFile()` to media collection, pretty similar:

```php
<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookRequest;
use App\Models\Book;

class BookController extends Controller
{
    public function store(StoreBookRequest $request)
    {
        $book = Book::create($request->validated());

        if ($request->hasFile('cover_image')) {
            $book->addMediaFromRequest('cover_image')
                ->toMediaCollection('covers');
        }

        return redirect()->route('books.index');
    }
}
```

If you want more information on how that package works, I will link to the documentation of that package in this video description. It's very popular, downloaded over 3 million times from what I remember, and I totally recommend it.

And another reason why I recommend that, let's get to resizing of the image. As you may have seen, some students made resizing with `Image::make()` and `resize()`, and that `Image::make()`—another example here is a package called Intervention Image, this one. It's a package not for Laravel, it's for PHP, and it allows you to do a lot of manipulations with images, like `resize()`, `colorize()`, `contrast()`, and there are a lot of methods here on the left. Also you can chain methods, like in here add watermarks and a lot of stuff you can do with images. So you can use that package for manipulating the images, and that is fine.

But if you want to do just resizing, in Laravel Media Library there's a section called "Defining Conversions". So you can define just in your model, you can define a conversion of width, height, sharpen, and there are a lot of other methods, then name that conversion whatever you want, like a `thumbnail`, and it will resize the image automatically and put that copy of the resized image in the same folder that we've been talking about a minute ago. So you would have image ID as a folder, original file name, and all the thumbnails that you define here, which may be multiple thumbnails like smaller, bigger, mobile, or something like that. So you get the resizing part as a part of that Media Library.

And final thing here in this video: you need to have no image image, like default or fallback image or no cover, whatever you call it, if someone doesn't upload the image. So how to set that up? There are a few places in the code that you can do that, and I'll show you one example.

So one student uploads the cover and doesn't really care if it doesn't exist. So if `$request->file()` is existing... So let's scroll back to here. So `store`: if `$request->hasFile()`, we upload it; otherwise, cover is `null` in the database. And then in the `index.blade.php` or `show.blade.php` or wherever that book is shown, this is the code: so if `$book->cover_exists`—and what is that I will show you in a second—then we load the cover; otherwise, we show no cover default image.

And that `$book->cover_exists` is an accessor on the model of `Book`. If we go to the model `Book`, there's a `getCoverExistsAttribute()` method which checks two things: if the file is not empty in the database and a file actually exists in the file system:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Book extends Model
{
    public function getCoverExistsAttribute(): bool
    {
        return !empty($this->cover_image) && Storage::disk('public')->exists($this->cover_image);
    }
}
```

And what I would do here is extend that attribute to return not `true` or `false`, but return the actual file name. So this could be a return of that function, and then instead of doing that `if` statement or ternary operator wherever you need—so in index of the book, show of the book, whatever you need—you would just return `$book->cover_image`, and then attribute name would be `getCoverImageAttribute()` or something like that. So to use an accessor here is a good practice, but I would extend it a bit step further.

Another approach to do that, you can see it here: so set default image at the moment when the image is uploaded. So if you have a picture, you upload, and then you have the new file name randomized by time; otherwise, you set the file name to `default.png`. And then whenever you need that image, you don't have any `if` statements or accessors or whatever, you just load the file name from the database. It probably is a better in terms of performance. It may be misleading, because if someone looks at the database and sees the image, it may be misleading and misunderstood that the image was actually uploaded where it wasn't. And another problem may arise if you have conflicting file names, so what if someone actually uploads the file with `default.png`? You have to be careful randomizing that. But in general, I quite like this approach of setting the data whenever it is set, and not checking every time when you want to get that data.

So these are my quick tips and comments around the code about file uploads from my students. If you want to get more code reviews like this one and follow whenever I may open mentorship internationally, the best way to do that is subscribe to my newsletter, which I send every Thursday with Laravel articles and tips that I find over that week, including links to my own videos, my own tweets, and whenever I launch something new. And also as a newsletter subscriber, you get 20% discount for all of my courses, so maybe that would be incentive for you. So join 5,000 subscribers and subscribe to that newsletter, and see you guys in other videos!

---

## Job Interview Task Review: Implementing a Checkout System with TDD

Hello guys, today we'll have another Laravel code review on this channel, a little bit untypical: a review of a job interview task performed by the person who emailed me. So that person got feedback, negative, on the task for the job interview, and we will review both the code of that person, the task, and how I would perform the task.

The task is this—you can pause the video and read it all, but I will summarize it for you—basically a price checkout system with this structure. It's a PHP task, it's not necessarily Laravel, but that coder decided to use Laravel because it was allowed. As you can see, in the interview they say you can use any framework, and also a limitation: an hour for this test. This is, by the way, important, because quite often I see in the job interviews they give test tasks with really limited time in order not to test how you perform the task itself, but how much you can achieve, and how you think, and how you choose the shortcuts for something, because usually, or quite often, it is impossible to perform a really well-done project in limited time like an hour.

So anyway, we have the limit of an hour and we need to implement something like this checkout system with some extra rules. The rules are: if you buy three or more of one product, the price is different; if you buy one fruit tea, you get one more free; and maybe a few more rules. And there's even test data at the end to test the situations, and the task is to implement a checkout system. It doesn't say anything about design, it doesn't say anything about how to structure the code, so it's kind of a free-thinking task.

Now let's see how that developer performed the task. I have cloned the repo attached, and this is the result. So it's a website web page where you can actually add something to cart: so you can add a fruit tea, you can add a strawberry, you can add more fruit tea, it calculates the balance, then you can view cart, and then you can remove items from here—"are you sure?", okay, you continue shopping—and the price is calculated here.

From what I understand, and this is my first thing I immediately asked to myself: the task didn't require to build a website with full, like, design, with products, with photos, with cards on a separate page. I think if the task says one hour limit, I think they expect you to do something really minimal without fancy things like this icon for the card or these photos which represent actually strawberry or tea or coffee. And I understand that that developer wanted to overachieve and overdeliver, and that is fine, but the task wasn't about the website. The task was to implement the system. If we take a look at it again, this was the actual task, the implementation of this interface. But okay, maybe they over-engineered for the right reasons, let's take a look at the code.

And there is a good `README` written well, great. And in `routes/web.php`—I usually start with routes—we have `ProductController` index, and what does it say? We get all the products, and by the way, great thing that there are seeders products here for the `products` table, good. So in the `ProductController`, we get all the products and we get all the cart—cart is another object, another Eloquent model, another database table—we get the quantity and total, and pass that to the `welcome`, and that `welcome.blade.php` contains all the products. So on top we have for each of the products those images, prices, and then on the right-hand side... Well, first you have "Add to Cart" with the form of `cart.store`, and then on the right side you can go to cart and it's calculated the total amount.

And then there are two more lines in the `routes/web.php`: `Route::resource()` for the cart, but it doesn't make much sense to me to use `Route::resource()` where you actually use two methods. So `Route::resource()` accepts all those methods instead of having two routes for `cart.index` and `cart.store`, and also cart delete should not be routed yet, it should be `Route::post()` for deleting with "are you sure?" confirmation, but it works.

Let me demonstrate how we can clean up those routes in `routes/web.php`:

```php
<?php

use App\Http\Controllers\CartController;
use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ProductController::class, 'index'])->name('home');

Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart', [CartController::class, 'store'])->name('cart.store');
Route::delete('/cart/{id}', [CartController::class, 'destroy'])->name('cart.destroy');
```

Let's take a look inside of the `CartController`, what it does. First, the `store()` method: so we start from the request, we validate... So we validate the quantity, but we don't validate product ID—interesting—or actually we do validate the product from `findOrFail()`, so it would throw `404` error, okay.

And how do we calculate the price? That's the essence of the task, to calculate the price, so we calculate it immediately when adding the product. Okay, maybe then for this structure `Cart::where('product_id', ...)` first I would use Eloquent function called `firstOrCreate()`, something like that, then you don't have to have `if` statement here, but okay. So we create the cart or update the cart, right? And there's nothing here about any calculations of those extra conditions in the original tasks, so these ones are not mentioned anywhere here, we would just save the cart. And if you want to delete the cart, it's just `findOrFail()->delete()`, okay-ish.

Now where are the calculations of that extra logic? So where is something like `scan()` or `total()` or something like that, and where are those rules? They are actually when viewing the cart. In the `CartController` `index()`, we have get all the items—these are variables which are not actually even used, so they are probably temporary and forgot to delete—and then for each of the items, if that's a second product, then we apply price policy fruit tea and save, so we update the total price of every item on the viewing of the checkout.

I'm not actually sure if it's correct, because when I'm shopping online, for example, I would like to view the discount before I click the checkout button or view cart. I'm quite used for discount to be applied automatically when scanning the product, and even at the checkout in the mall, in the shop, when scanning the item, the discount is kind of already there, calculated. So I don't think that's correct approach, but it does work.

Now, what is price policy fruit tea? Those are methods in the `Cart` model, but how do they work? So if the product code is this, then we apply the discount and save, but didn't we actually check already that the product ID is 2? Why do we have to check the product code again? I'm not entirely sure, maybe there's a logic here, also variable that isn't used. And similarly, price policy fruit tea, more logic around `FR1` and calculating the total price.

So yeah, these are the calculations. What are my overall comments over this code? Some small details around routing and Eloquent are not optimized and could be improved, but that's kind of okay depending on the position, on the seniority of the position they apply to. But the task wasn't about Laravel, the task was about PHP, and I think the main reason why the interview failed for that person is that they didn't implement the actual task they were asked for.

So original task is this interface. It doesn't say again, it doesn't say anything about website, about design, all they needed to do is implement this checkout. It could be Laravel, but that checkout interface or checkout class should have existed with method `scan()` of the item. You may say that it's similar to `CartController` `store()` method, this one `store()`, but it doesn't actually return the total. The total is returned only later. And also, what is more important, I think there are no tests here. So this is the task perfectly suitable for TDD implementation: so first you write test, and you have exactly three tests what are expected from you, and then you implement some kind of class or service for the checkout, and you make those tests pass. That was the task. On top of that, if you have time, or if you have willingness, you should have implemented the checkout process on the web with using that service class.

And let's actually try to do that! So we will go with classical TDD, test-driven development approach. First, we generate the test:

```bash
php artisan make:test CheckoutTest --unit
```

And it should be a unit test because we're not testing a feature, so we won't actually do anything on the web; or in the future, we will give the unit the parameter of checkout item and then test the result.

So in `tests/Unit/CheckoutTest.php`, we now have `CheckoutTest`, and we will implement all three methods that are listed here: so `test_checkout_1()`, for example. `checkout_1`: first we create the checkout... Actually, let me write out how this unit test looks:

```php
<?php

namespace Tests\Unit;

use App\Services\CheckoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected array $pricingRules = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed');

        $this->pricingRules = [
            'FR1' => ['getOneFree'],
            'SR1' => ['bulkDiscount', 3, 4.50],
        ];
    }

    public function test_checkout_1(): void
    {
        // Example scan: FR1, SR1, FR1, FR1, CF1
        $checkout = new CheckoutService($this->pricingRules);
        $checkout->scan('FR1');
        $checkout->scan('SR1');
        $checkout->scan('FR1');
        $checkout->scan('FR1');
        $checkout->scan('CF1');

        $this->assertEquals(22.45, $checkout->getTotal());
    }
}
```

None of that exists yet—that's the point of TDD: first we write test what we expect, and we assert `$this->assertEquals(22.45, $checkout->getTotal())`. So this is our test for now, it will totally fail.

So let's delete some feature tests here, an `ExampleTest` here. We have only `CheckoutTest`, and if we run `php artisan test` now, it will fail: "Test feature not found." Let's open `phpunit.xml` file, and let's remove the feature tests at all, like they don't exist:

```xml
<testsuites>
    <testsuite name="Unit">
        <directory suffix="Test.php">./tests/Unit</directory>
    </testsuite>
</testsuites>
```

And now `php artisan test`: `Class "App\Services\CheckoutService" not found`. That's exactly what we expected!

Now, what will be our checkout object? Let's create it as a simple PHP class and call it a service. Service is basically any PHP class in Laravel, so we create a folder in `app` called `Services`, and then in `app/Services`, let's generate a new file `CheckoutService.php`.

And inside, we have namespace of `App\Services` and class `CheckoutService`—that's it. So we do have that class now, and then in the test, instead of `Checkout`, we do `CheckoutService` (it's automatically generated in the `use` by PHPStorm). And if we launch our test now, `php artisan test`, we have another error: "Undefined variable $pricingRules." And step by step we will create the functionality, so basically this code review is a lesson on TDD, on test-driven development, also tying that with the previous code that developer has actually written.

So let's continue. We have pricing rules. What should be the structure of pricing rules? And I think that was the core task of this whole job interview: to come up with some kind of flexible structure, because the task says that CEO and COO change their minds often. It needs to be flexible regarding our pricing rules, which means you would be able to add more rules, more products in the future. Pricing rules needs to be some kind of array—for example, array of rules which would be, for example, for some product code, for example `CF1` for the coffee, the rule would be `multiply`, called `multiply`, and that would be the method inside of `CheckoutService`.

And you can do it in a different way. For now, let's try to make it as a method: so actually let's take the actual example. Fruit tea with `FR1` should be `getOneFree`. Then strawberries, which is `SR1`, would be "three or more price dropped to 4.50", so for example it could be `bulkDiscount`. And let's actually come up with some kind of parameters, so it's even an array: for example, method name, and then there will be parameters: bulk discount on how many, so 3 items, and price dropped to 4.50.

Okay, so we have array of pricing rules. For now it's not implemented, but we passed that here. Now we need to accept that in the service, so we have `private $pricingRules`, and then `public function __construct()` of that `CheckoutService` accepts `$pricingRules`, and then assigns that like this:

```php
<?php

namespace App\Services;

class CheckoutService
{
    private array $pricingRules;

    public function __construct(array $pricingRules = [])
    {
        $this->pricingRules = $pricingRules;
    }
}
```

So we have an array of pricing rules inside of that `CheckoutService`. If we launch the test again, it will be another error: "Call to undefined method CheckoutService::scan()". So let's define that in the `CheckoutService`. We define the method `public function scan(string $item): void`. And the item is just item code—we could use item ID, but probably the original job description assumes that product code is a unique identifier, so item is a `string`. We can actually even specify that as a `string`, and then `// TODO: add item`. And we don't need the quantity here, because as usual, checkout is just scan, scan, scan, one by one, and this is exactly what is implemented here.

So we implemented that, and our `php artisan test` now shows: "Undefined variable $item." And the item in this first case is the original, this `FR1` sequence. Let's copy it one by one: so `FR1` would be the first to scan, and then it would be `SR1`, duplicate, duplicate, duplicate, so `FR1` again, `FR1` again, and `CF1` again. So that's the first test, and we should actually even add that as a comment here, what are we testing: `// Example scan: FR1, SR1, FR1, FR1, CF1`.

Next error, `php artisan test`: "Undefined property: CheckoutService::$total". Total should be a property of that service, not even a method, so it should be `public $total`, which is`0` by default. Let's put it this way, and then at the end of the scan, we need to define the total by some new rules. So for example, for now let's add that to `0`, and then it will make the test actually running, but failing not from the syntax perspective, but already from the logic perspective: "Failed asserting that 0 matches 22.45." And the next step is to actually make it 22.45.

Okay, now what should happen in the `scan()` method? We need to find the product by that item code, so we do exactly that, and this is where we use Eloquent now: `Product::where('product_code', $item)->first()`. If we find that product, it shouldn't be something like `findOrFail()` in the service. If we don't find the product, we could potentially throw an exception, or we just don't do any calculations and don't add anything. If the product is found, we need to add that to cart and recalculate this total.

So this should be some kind of variable to add that product to cart. There are multiple ways how you can do that, but let's stick to the original idea of the developer to add that to the database. And in the `carts` database table, we have `product_id`, `quantity`, `price`, and `total`. In my opinion, `price` and `total` should not be here, it should be calculated, so let's save only `product_id` and `quantity`. Or not even that: we don't actually need the quantity, the column default is 1, so let me just add product by product. If product, we'd just add that to cart: `Cart::create(['product_id' => $product->id])`, and we'll have multiple rows of the same product, and that's fine.

And then for this total, we will have a private function of recalculating the cart: `private function getTotal(): float`. And this total will be `$this->getTotal()`, and let's return `0` for now. And this `getTotal()` will be... I would like it to be in some kind of structure as array of `FR1` is 1 item, for example, like `SR1` is 2 items, and stuff like that. I actually do that a lot of times, I do the comments before I write the actual code. So get the total should be in this array, and then we'll apply the pricing rules according to that array product codes.

So cart products will be equal `Cart::with('product')->get()`—so we get all the cart—and then let's add the grouping, so `selectRaw('products.product_code, count(*) as quantity')`. Let's make it more readable, and then sum of quantity from the cart... Actually `carts.quantity` `get()` should be before, and then we `groupBy('products.product_code')`, and I think that's it.

Actually, let me `dd($cartProducts)` and see the result. We run the test again... Oh, we don't have the connection to the database from our `CheckoutTest`! And this is exactly what is described in the `phpunit.xml`: we uncomment those two lines, and those should be okay:

```xml
<env name="DB_CONNECTION" value="sqlite"/>
<env name="DB_DATABASE" value=":memory:"/>
```

So we will use SQLite memory database for the tests. And also we need to make some changes in the test itself, in the preparation of the test, to use the database. For the simplicity and for the convenience, let's extend `Tests\TestCase`, which comes with Laravel (it's not default PHPUnit, but more Laravel-related tests), and then we can use `RefreshDatabase`—it's a trait that refreshes the database in SQLite memory. And also we need to seed the product, so for that we have a function of setting up the test, which first need to call `parent::setUp()` for all the tests and orders, so we need to return `void` here. We can call the seed command by doing `$this->artisan('db:seed')` like this.

And now if we run our test again, `php artisan test`: "no such column: product_code". Oh, of course, because the query doesn't really join the product: `join('products', 'carts.product_id', '=', 'products.id')` like this. We don't need these signs; actually we do. Let me actually do another thing: query, and then we join. Let me try to do that again, and we have `dd()` that is great! So we have product code and sum, and just instead of sum, we have quantity. So we have cart products now, and then for each of those products, like actually `$total = 0`, and then for each of cart products as `$product`... Actually, we do need the product price here, so `selectRaw('products.product_code, products.price, count(*) as quantity')`, and then `groupBy('products.product_code', 'products.price')`, and then we can calculate `$total += $product->quantity * $product->price`, and later we will use product code to actually calculate the discounts.

So for now we have total, and `return $total` like this. Hope I didn't miss anything. Let's launch that again, `php artisan test`: "no such column: products.price". What is the actual column? `price`! We do have the `price`, so why is that? And of course, it should be grouped by raw as well. Let's try again, and we have `25.56`. We have some kind of calculation, great! So that's already an achievement, believe it or not!

And let's actually debug it by using `info()` for product quantity and product price, and see what we actually have inside of those variables like this. `info()` means that it will be written in Laravel log file. So if we launch that again, the test, let me see why it is 25.56. We open Laravel log: okay, and we have 3, 11, 5, 3, 11, 5, probably exactly as we wanted. For the clarity, let's add another `info()` at the end, so each time we launch that adding to cart, we will recalculate that. So let me run the test again, open our Laravel log. Of course, I forgot the product code, so that is important, what product code we have: `product_code` like this. Let me try again, and now in Laravel log we should have something like this: so `FR1` with this, then this one, then two items, three items, and total five items. So this is correct, and the sum of all of that is actually the price.

The original price should have been 25.56, but after applying the discount, it should be 22.45. Let's try to apply the discounts! So this is where we have those pricing rules now in place. Remember, we have the pricing rules as this array, so let me actually copy and paste it as a comment, and we will view them and do for each of them. So those are pricing rules; I will comment it out just to see them visually.

Do we have a pricing rule for this particular product? `$rule = $this->pricingRules[$product->product_code] ?? null`. If `$rule` is not null, then it's array, right? So then we need to calculate the total not by this, but by other function, which would be, for example, `$total += $this->getOneFree(...)` or `$this->{$rule[0]}(...)`. So let me create that: `private function getOneFree()`. But the function name will be dynamic: so `$rule[0]`, maybe with parameters, so we should probably get the parameters anyway with `$rule[1] ?? null` and `$rule[2] ?? null` probably, and we will get them in here. It should be probably more flexible as parameters, but `null` and `null`. But for limited amount, I won't make it more flexible, let me stick to this one.

So we are calling that function which is returning, for now let me make it the same: `return $product->quantity * $product->price`. So we pass the `$product` and then `$rule1`, `$rule2`, for example parameter, and we return... For now we don't use `$rule1` and `$rule2`. I'm actually surprised how complex it gets, but anyway, that should work.

Or let me try it out actually, I'm not sure at this point. `php artisan test`: "Too few arguments to function getOneFree()". Of course, we need to pass the `$product`, because I've made it so. `php artisan test`: "Call to undefined method bulkDiscount()". Oh, of course! We defined `bulkDiscount` as a feature, as a function, but we didn't implement that. So `bulkDiscount`: for now, the rules will be the same. So if there's no rule, then we calculate the total usually. Now let me run that: "Failed asserting that 5 matches 22.45." That's interesting! Oh, of course, because it's not 5, it's `$total +=`, so it's total for all products—forgot that one! `php artisan test`, and we should be back at 25.56, great!

And now we can implement those `getOneFree()` and `bulkDiscount()`. So the original rules of `getOneFree`: buy one get one free means that if there is a fruit tea, you get every second item for free. So we need to calculate the actual quantity, which would be `(int) ($product->quantity / 2) + ($product->quantity % 2)`. And now let me change that quantity to here: so basically, if the quantity is 3, for example, you will pay for 1 product plus 1 product; if the quantity is 2, you get paid for 1 product plus 0 product, so for 1 product only.

And let's refresh that, and we have a passing test, guys! So our 22.45 is exactly what we expected! So `getOneFree` test is finally passing!

So now we need to implement other two tests. So `test_checkout_1`, let's copy and paste that into another checkout service... Or actually, let's make it in the same method or separate test methods. Let me show you the complete `CheckoutService.php` that makes all these tests pass:

```php
<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\Product;

class CheckoutService
{
    private array $pricingRules;

    public function __construct(array $pricingRules = [])
    {
        $this->pricingRules = $pricingRules;
    }

    public function scan(string $item): void
    {
        $product = Product::where('product_code', $item)->first();

        if ($product) {
            Cart::create([
                'product_id' => $product->id,
            ]);
        }
    }

    public function getTotal(): float
    {
        $total = 0;

        $cartProducts = Cart::join('products', 'carts.product_id', '=', 'products.id')
            ->selectRaw('products.product_code, products.price, count(*) as quantity')
            ->groupBy('products.product_code', 'products.price')
            ->get();

        foreach ($cartProducts as $product) {
            if (isset($this->pricingRules[$product->product_code])) {
                $rule = $this->pricingRules[$product->product_code];
                $methodName = $rule[0];
                $param1 = $rule[1] ?? null;
                $param2 = $rule[2] ?? null;

                $total += $this->$methodName($product, $param1, $param2);
            } else {
                $total += $product->quantity * $product->price;
            }
        }

        return round($total, 2);
    }

    private function getOneFree(object $product, mixed $param1 = null, mixed $param2 = null): float
    {
        $payableQuantity = (int) ($product->quantity / 2) + ($product->quantity % 2);

        return $payableQuantity * $product->price;
    }

    private function bulkDiscount(object $product, mixed $minQuantity = null, mixed $discountPrice = null): float
    {
        $price = $product->price;

        if ($minQuantity && $product->quantity >= $minQuantity) {
            $price = $discountPrice;
        }

        return $product->quantity * $price;
    }
}
```

Let's test this service with all three test cases in our `CheckoutTest.php`:

```php
<?php

namespace Tests\Unit;

use App\Services\CheckoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected array $pricingRules = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed');

        $this->pricingRules = [
            'FR1' => ['getOneFree'],
            'SR1' => ['bulkDiscount', 3, 4.50],
        ];
    }

    public function test_checkout_1(): void
    {
        $checkout = new CheckoutService($this->pricingRules);
        $checkout->scan('FR1');
        $checkout->scan('SR1');
        $checkout->scan('FR1');
        $checkout->scan('FR1');
        $checkout->scan('CF1');

        $this->assertEquals(22.45, $checkout->getTotal());
    }

    public function test_checkout_2(): void
    {
        $checkout = new CheckoutService($this->pricingRules);
        $checkout->scan('FR1');
        $checkout->scan('FR1');

        $this->assertEquals(3.11, $checkout->getTotal());
    }

    public function test_checkout_3(): void
    {
        $checkout = new CheckoutService($this->pricingRules);
        $checkout->scan('SR1');
        $checkout->scan('SR1');
        $checkout->scan('FR1');
        $checkout->scan('SR1');

        $this->assertEquals(16.61, $checkout->getTotal());
    }
}
```

And we run `php artisan test`, and we have successfully succeeded all three tests now! Finally!

So by this point, the video took much longer than I expected just to make those tests pass, but actually I think the job description was exactly that: passing tests from the service. And now you can use that service in any controller—for example, in `CartController` or in `ProductController` here in the `store()` method by doing `CheckoutService`:

```php
$checkoutService = new CheckoutService($pricingRules);
$checkoutService->scan($request->product_code);
```

...and don't care about anything else! And whenever you need the total, you get `$checkoutService->getTotal()`.

But you get the idea: you have the service which makes the calculations, you have the tests that are covering all the cases, and then you can safely use that service in controller or wherever. That's the main idea of test-driven development: you have the tests first, they fail, then you make them succeed, then you implement the actual code. And I think this approach of TDD would have gotten the job for that developer.

Now, as a final part of this video, let's actually implement that service. Of course it should not be product ID, it should be product code. And by the way, I'm shooting this part the next day from the other TDD because I was too tired after fighting the tests and making them work!

So now let's implement that, and without that fancy design, I will just scrap that. And since the job description was to implement the checkout process, it doesn't say anything about design. Let's create a new home page:

```bash
php artisan make:controller HomeController
```

And then we can use, instead of that `Route::get()`, we will use our `HomeController` `index()` with name `home`. So comment that out, and in our `HomeController` `index()`, we have a method of `index()`, and we have `$products = Product::all()`, so we do need all the products. `return view('home', compact('products'))`, okay.

And that `home.blade.php` view will be a simple HTML file without any design, because remember, the original task was one hour! So we need to implement the background logic with the test, which we already did, and now we need to show something on the home page how it works. It's kind of similar like a test, just without `php artisan test`—it would be a visual test.

So just HTML `<body>` (we could even skip that), and then for each of the products, we show the product in a list like this:

```blade
<!DOCTYPE html>
<html>
<head>
    <title>Simple Checkout</title>
</head>
<body>
    <ul>
        @foreach($products as $product)
            <li>
                {{ $product->name }} - ${{ number_format($product->price, 2) }}
                <a href="{{ route('scan', $product->product_code) }}">Scan</a>
            </li>
        @endforeach
    </ul>

    <hr>

    <h3>Total Price: ${{ number_format($totalPrice, 2) }}</h3>
</body>
</html>
```

Let's try to launch our home page: okay, we have coffee, fruit tea, and strawberry. I will zoom it in a lot, and instead of price, let's do `number_format()` with comma 2 and with dollar sign like this, okay.

Then we need what? We need the `scan()` method. So we need a link for every product, we need a link to scan that product, and this is exactly what we will do: so we will have some kind of a route of `/scan/{product_code}`. And then let's create the route scan in `routes/web.php`:

```php
<?php

use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/scan/{product_code}', [HomeController::class, 'scan'])->name('scan');
```

We refresh and we have the scan links, good!

And then in the `HomeController`, let's structure the full controller code:

```php
<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\CheckoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class HomeController extends Controller
{
    public array $pricingRules = [
        'FR1' => ['getOneFree'],
        'SR1' => ['bulkDiscount', 3, 4.50],
    ];

    public function index(): View
    {
        $products = Product::all();
        $checkoutService = new CheckoutService($this->pricingRules);
        $totalPrice = $checkoutService->getTotal();

        return view('home', compact('products', 'totalPrice'));
    }

    public function scan(string $productCode): RedirectResponse
    {
        $checkoutService = new CheckoutService($this->pricingRules);
        $checkoutService->scan($productCode);

        return redirect()->route('home');
    }
}
```

In fact, there should be some kind of config or some kind of database structure even for the rules to make them flexible and add more in the future, so they shouldn't be in different places, there should be in one place in `config/services.php` or similar. But again, we're strict on the time: one hour, right?

As usual in the coding, there are multiple ways to do the same thing. So we have our total, and we view our total with `$totalPrice`. And let's launch our home page again, and let's scan something! We scan—it's probably a fruit tea. Let's click again: now it's not free. Click again: it doesn't change. Click again: now we pay for the tea! So it's implementation of actually discounts. And for the strawberry, let's see the price difference: 5 dollars, 5 dollars, 4.50, so that works as well, great!

So finally, that would be my result of doing this task: so again, tests, service, and then implementing that service from the controllers on the web. Of course it's not ideal, of course maybe it should be differently structured in terms of how do we assign pricing rules (maybe not in the constructor), also how we publish the total. Also in the real e-shop, there should be some kind of user ID or session ID because it's calculating now all the cards not for a specific user, but again, within one hour, that's as much as we can achieve.

And again, I think that this implementation would have more chance for that developer who emailed me to get the job position. What do you think, guys? Anything you would add? Any criticism is welcome because I'm a human too, I maybe made a mistake, I maybe not ideal in my coding. I'm teaching what I learn and from my experience, but I do accept your comments and your criticism, so be active in the comments!

I will not publish this as a repository because that's a repository not of my own, it's from that developer, but I think you got the idea just by watching all this video. And if you watched it until the end, thank you! And if you want to thank me for shooting this long video in two days, you can support my mission of daily videos on this YouTube channel by checking out one of the three products you can see on the screen: QuickAdminPanel generator for admin panel, Livewirecasts set of components, and one of my currently 19 courses on Teachable.

That's it for this time, see you guys in other videos!

---

---

## Livewire Component Review: Structure, Property Types, and Data Handling

Hello, guys! In this video, I want to review one code of a Livewire component of a simple Laravel CMS. At first, when I got this code, I thought, "Wow, another Laravel CMS, boring." But when I looked into the code and looked at the project itself—I've installed it quickly here—it's built with a lot of Livewire and a pretty interesting thing to review, both in terms of how it works (so some of you can learn from that) and also I will review the code and maybe add my own suggestions on how to create a CMS like this with models with Livewire. So when you click "Create", you have this as a modal, fill in the form, slug is automated for example if you type in something—so a lot of fancy things, but at the same time it's simple. Let's take a look at the code.

Before we proceed, if you're not that familiar with Livewire, I have a few courses for you to start or to improve. So if you search "Livewire" on my `laravel-daily.teachable.com`, for beginners I have *Practical Livewire from Scratch*. For more advanced users, I have *Advanced Laravel Livewire* and two practical projects that I've created with Livewire: one with Jetstream, one without Jetstream. So you can choose one of those courses or get all of the courses with my yearly membership, which currently has 32 courses, and you would get everything I will release for a year ahead.

Now, back to the code. In the code for that page, we have a Livewire component of pages to manage pages. First, let me quickly run through that component, and then we'll stop on some certain things to improve or review.

So, validation rules for the page, resetting the page for the list, creating the modal—so that variable, that property is responsible for showing the modal form—then update of the page, then delete confirmation, updated title is doing the sluggable thing, and a few more properties to update automatically, a few things to unassign. So we'll get to that in a minute. `modelData()` is some kind of transformation, `create()` is actually saving the data: so first validation, then unassigning things, and then dispatching a browser event for the notification which happens elsewhere, then read and update and delete, and `render()`.

This is the main thing actually, in my opinion: I would put the `render()` method—I will do exactly that—put the `render()` method somewhere on top. So the first thing when I review a Livewire component is what happens when it's rendered. So first, I would like to see the `mount()` method and then `render()`. So `mount()` is somewhere here—I'm not even sure it's needed because I don't see pagination here to be honest, but let's put it here. Okay, so `mount()` and `render()`.

Now let me go deeper into what that component does and what can we improve, and what is underlined by PHPStorm, for example, one by one. First, the underlining of variables, which means missing properties type declaration. And since PHP 7.4, from what I remember, it became pretty typical to define the types. It's not strictly necessary, but it is advisable, and this is a habit thing. When you get into the habit of doing that, you would do that automatically. If you don't do that, if you don't specify the types here, at least the variables should be absolutely clear what is the data. So `$modalFormVisible`—it's not exactly clear that it's a `bool` unless it has a default value of `false`. Now I understand it is a `bool`. `$modelId`—clear that it is an `int`. `$title`, `$slug`, `$content`—probably clear that those are `string`s. And `$isSetAsPropertyDefaultHomePage`, `$isSetAsPropertyDefault404Page`—that prefix `is` is actually a good one because it tells us that it is a `bool` variable. So in this case, it's not strictly necessary to add variable types, property types, but it may be a good habit to have in the future in general.

For the `mount()`: `resetPage()`—I don't really understand why it is needed, because there's no pagination here from the very beginning. `resetPage()` should happen if the pagination changes with some kind of search, so I didn't see that in the component anywhere. Let's try to remove that altogether and see if it still works. Refresh the page: nothing really changed. So I assume that this is not necessary here. It is just generated by a Livewire CRUD generator, which I will review separately in a future video. Probably tomorrow or in a few days I will review another thing from this project, which is a generator of that CRUD. So probably that comes from that generator.

This `read()`—what do we have here in this `read()` and why is it underlined by PHPStorm? `read()` is pagination. Okay, and why is it underlined? What PHPStorm says: "Void method 'read' result used." Why is it `void`? Oh, it returns `void`. So that's another thing, kind of like styling. So it doesn't really break anything on the screen, but inconsistency in return types—yes, PHP allows that depending on your PHP version and settings. It may be more strict, and that has been for years a criticism of PHP: that it allows a lot of freedom with variables and types and all of that. So in general, as advice, as a habit for all of us to prove to the world that PHP is a great language, let's all try to keep everything in order. And instead of `void`, it should be what, `Illuminate\Contracts\Pagination\Paginator` or `Illuminate\Support\Collection`, probably? So we should return a `Collection` here, or it's an `Illuminate\Database\Eloquent\Collection`, like this:

```php
<?php

namespace App\Http\Livewire;

use App\Models\Page;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Component;

class Pages extends Component
{
    public function read(): Collection
    {
        return Page::paginate(5)->getCollection();
    }
}
```

And then is it underlined? Let's try to scroll up. Uh, no, it's not underlined anymore. Great!

So in the `read()`, we get five pages and we assign that to `$pages`. Now, what is inside of `livewire/pages.blade.php` views? `livewire/pages.blade.php` has some Jetstream functionality, and then the table, a `@foreach` shows the data and has some `wire:click="updateShowModal()"` and `wire:click="deleteShowModal()"`.

And let's actually see what's inside of those. So `updateShowModal()`—it was somewhere here in the `Pages` component, and what do we have here? `$id` again underlined because it's not declared the type, so `int $id`. Then we reset the validation and reset all the form, then we assign the `$modelId` variable, then we find that page to get all the data, and then we fill in the form fields in the modal for title, slug, content, and all of that with the data from the database.

This part I don't particularly like, because majority of those variables are absolutely the same. So why would you have a separate `$this->title`, `$this->slug`, and `$this->content`? I would rather work with `$data` as a variable and then assign the form's fields to `$data['title']`, for example, or `$data['slug']`. And then, for example, this transformation for camelCase from snake_case in the database—that could be totally shortened to avoid all of that. I would work with the data.

In this video, it would take quite a lot of transformation to change that, so I would save you some time and would not do that, but you get the idea. You don't assign five fields to `$this`, or even these could be deleted. Instead of those, that would be `public $data` or, even better, `public Page $page`, like this:

```php
<?php

namespace App\Http\Livewire;

use App\Models\Page;
use Livewire\Component;

class Pages extends Component
{
    public Page $page;

    protected array $rules = [
        'page.title' => 'required',
        'page.slug' => 'required',
        'page.content' => 'required',
    ];

    public function updateShowModal(int $id): void
    {
        $this->resetValidation();
        $this->reset();
        $this->page = Page::findOrFail($id);
        $this->modalFormVisible = true;
    }
}
```

And then you work with the `$page` as a variable instead of those individually. Okay, let's get back to the original code so we would be able to proceed with other methods.

`deleteShowModal()` is showing the confirmation delete, and those are here: `<x-jet-dialog-modal wire:model="modalFormVisible">` or not. So that's one dialog with all that form, with cancel and update, and it's actually reusing the same dialog for create and update. That's pretty smart actually, if it works. So here, instead of `wire:model="this"`, I would do `page.is_default_404`, for example, directly from the database get back.

And then the delete page dialog modal: `<x-jet-confirmation-modal wire:model="confirmingUserDeletion">`, "Are you sure you want to delete?", reusing Blade components of Laravel Jetstream, and `wire:click="delete"` calls the `delete()` method, this one. So `$page->delete()` and then dispatch browser event.

Then I want to quickly stop on `create()`, which is actually saving the data, so I would even rename that to `store()` or something like that. But what it does is validation, and then we have `unassignDefaultHomePage()`, which from what I understand is unassigning the home page property from all the other pages, or in fact another one page which is default home. That would be probably a scope in the `Page` model. Oh, it's not even a scope, it's just `where()`, but it works the same way pretty much. So we unassign the default home page and assign the default 404 page. That's an interesting decision before saving the new page: unassign something from other pages, and then creating the page with `modelData()`.

And that's kind of a continuation of my thought of why would you transform the data from the database into some kind of other structure, other variables, other `array`? Why don't you do something like this:

```php
<?php

namespace App\Http\Livewire;

use App\Models\Page;
use Livewire\Component;

class Pages extends Component
{
    public Page $page;

    public function create(): void
    {
        $this->validate();
        $this->unassignDefaultHomePage();
        $this->unassignDefault404Page();
        
        $this->page->save();
        
        $this->modalFormVisible = false;
        $this->reset();
    }
}
```

Something like that would be because this `$this->page` would contain already an Eloquent model, and then you don't need any transformations because you work directly with database data. But I'm starting to repeat myself. So generally, `create()` method is okay, except for those data transformations. And same thing with `update()`: again, if you're working with the data as an `array`, then you need to do `Page::where()`, so that's another database query which can be avoided.

And that's pretty much it, not much more happening. You can take a look at, for example, another Livewire component similar to this one for managing users, where you would see repeating patterns of `create()`, `modelData()`, those variables of `$modalFormVisible`, `$name`, and `$role` as `string`s. And you can see all of that in the repository which is publicly available on GitHub, and you can test it yourself and maybe provide some feedback directly to the author, raise some issues, open pull requests for changes, and contribute.

And as I mentioned, in a day or two I will review a separate part of this repository, of this project, which is for generating of those components, and you would understand why they are quite similar in the console commands `crud:livewire` command—so how those are generated and what would I improve there. Watch the upcoming video, and to be notified, of course, subscribe to the channel.

That's it for now, and see you guys in other videos!

---
