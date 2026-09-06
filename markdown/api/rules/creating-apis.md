# Creating APIs in Laravel

Hello guys, how to create APIs in Laravel. There's no specific documentation section for that. There's no specific starter kit in Laravel. So I decided to give an overview in this video in roughly 14 minutes or so to help you get started with fundamentals of APIs. This will be a shortened version of the fundamentals of my new updated course on Laravel API from scratch. So I reshot the videos, the video version. So all the lessons are video plus text. So the whole course is 1 and a half hours plus some text lessons. But in this video I will try to summarize the main things that you need to know in 14 minutes. But if you want the full course the link will be in the description below. Let's dive into creating APIs. The first thing you need to know is when you install the Laravel project, there's no API by default. So if you run `laravel new`, none of the starter kits are for API projects. So you choose none and then you install API separately. Enable that functionality because it's not enabled by default since Laravel 11. So after that installation, if we go to the source code, there's no `routes/api.php` file. There's only `routes/web.php`. So you need to enable the API. By default, Laravel assumes that you don't have API and you don't work with API. So you need to run `php artisan install:api` which will do two things: install Laravel Sanctum which we will later use for authentication including the migration for the tokens, but also what is more important, I'm sure if you noticed on the left, now we have `routes/api.php` file, and the final thing to do with that installation is add Laravel Sanctum `HasApiTokens` to `User` model, again for later authentication. But in the routes now we have `routes/api.php`, where exactly we will put our routes for this video. But to finish the installation in the `User` model, let me show you how to use `HasApiTokens`.

```php
<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens;
}
```

Next I will show you how to get the data via API. So this is the database table of categories and we will create a route and a controller to get that with the API call. So we make the controller, I specifically specify namespace from the very beginning:

```php
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;

class CategoryController extends Controller
{
    public function index()
    {
        return Category::all();
    }
}
```

And then in `routes/api.php` we do:

```php
<?php

use App\Http\Controllers\Api\CategoryController;
use Illuminate\Support\Facades\Route;

Route::get('/categories', [CategoryController::class, 'index']);
```

Now in that `CategoryController` in the `index()` method, all you can do is just return Eloquent collection and then Laravel will take care of returning that as JSON. So in your API client like Postman for example, you can just launch the URL which is powered by my Laravel Herd. The `/api` is the default prefix of all URLs in `routes/api.php` file and you just launch `GET` request and get the list of categories with all the columns as they are from the database. But in real projects you probably want to customize the columns that are returned. For example, return just `id` and `name` and not the timestamps. For that usually in Laravel people use so-called Eloquent API resources. So we run artisan command `php artisan make:resource CategoryResource` and then it generates the file `CategoryResource` which should return the array by default `parent::toArray($request)`, but this is where we override the defaults and return what we want to return from that `Category` model. So for example, we want to return this `id`, then this `name`, and no timestamps.

```php
<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CategoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
        ];
    }
}
```

And then in the controller to enable that Eloquent resource, we wrap our `Category::all()` into collection:

```php
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Models\Category;

class CategoryController extends Controller
{
    public function index()
    {
        return CategoryResource::collection(Category::all());
    }
}
```

Now if we launch our Postman, the same URL, I don't change anything. I just relaunch. We have this changed in fact two changes. First we return only what is specified in the API resource, but also we have a new wrapper layer called `data`, which is closer to general API standards on the market outside of Laravel because there may be additional stuff in addition to `data` like pagination, like other related resources and stuff like that. But if you want, you may disable that in your `AppServiceProvider` of Laravel project in the `boot()` method. You may specify `JsonResource::withoutWrapping()` like this:

```php
<?php

namespace App\Providers;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        JsonResource::withoutWrapping();
    }
}
```

And now if we relaunch the same request we don't have that `data`, but personally I wouldn't advise that. This is kind of a standard and it's generally good to use market standards for the future. And let me show you that pagination in action that I mentioned. So all you need to do to use pagination from Eloquent is change `all()` to for example `paginate()`. By default `paginate()` is by 15, but we have only three records in the database. So we'll do pagination by two records:

```php
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Models\Category;

class CategoryController extends Controller
{
    public function index()
    {
        return CategoryResource::collection(Category::paginate(2));
    }
}
```

And that's all we need to do. Again, Laravel will take care of providing the structure and the fields automatically and let me relaunch that and see what happens. First we have the same `data`, but as you can see two records only, and then this is the reason why the `data` separately is useful. On top of `data`, in addition to `data`, you have links to all the pages, you have metadata how many pages are in total, what are the links for pages, the link for next page and other settings related to pagination. Next, I will show you the full CRUD of API based on the categories. And I already prefilled the code to save you some time.

```php
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\UpdateCategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;

class CategoryController extends Controller
{
    public function index()
    {
        return CategoryResource::collection(Category::paginate(2));
    }

    public function show(Category $category)
    {
        return new CategoryResource($category);
    }

    public function store(StoreCategoryRequest $request)
    {
        $category = Category::create($request->validated());

        return new CategoryResource($category);
    }

    public function update(UpdateCategoryRequest $request, Category $category)
    {
        $category->update($request->validated());

        return new CategoryResource($category);
    }

    public function destroy(Category $category)
    {
        $category->delete();

        return response()->noContent();
    }
}
```

So to show a specific category, you just return the resource of that category. And this is where `CategoryResource` is useful because it's reusable. So when you launch `GET` with `/api/categories/1`, this returns `id` and `name` only. And this is all powered by `Route::resource()`, or in fact separate `Route::apiResource()`:

```php
<?php

use App\Http\Controllers\Api\CategoryController;
use Illuminate\Support\Facades\Route;

Route::apiResource('categories', CategoryController::class);
```

Which covers five methods instead of typical seven because APIs don't need create form or edit form. So there's only five methods: `index`, `show`, `store`, `update`, and `destroy`. So I showed you how `show()` works. For `store()` method, it's a typical Laravel thing. So if you worked with web Laravel, it's nothing really different. The difference is what you return. So you create the category, you validate the category, and then return. If you use the same again Eloquent API resource with new model created or updated model, then again the structure is similar. So if you do the `POST` request to add new category, you send the body `name` as `new category` for example. We send and we get the `data` again with `id` and `name` using Eloquent API resource. And by default for this case for create, Laravel returns `201` HTTP status code instead of just `200`, which is in the same 2xx success status codes. And this is probably the most important part of working with APIs in general: using correct HTTP status codes, or at least the first number of 2xx, which means successful. And we'll return to status codes in a minute. For now I want to show the full CRUD. So this is what happens when you create a new category. Then for `PATCH` request or `PUT`, it's almost the same `PUT` or `PATCH`. Then you do `$id` here, and then you pass the `name` of updated category for example. Then you send and then it returns the updated category, but this time with `200 OK`. And then finally `destroy()` method. This is kind of interesting. So what do you return after there is no record in the database? It's deleted. Typical thing how developers return data here is `response()->noContent()`, which would return status code `204`. Still 2 as the first number, which means success, but no content will be returned, which is probably a good indicator for the front-end client that, well, there's nothing to show. So if we delete the category number 3 for example, we don't need any body in this case. But if we even pass that, it wouldn't be counted. We send, and as you can see, no content here, `204` status code here. And if we try to get that category by `$id`, we would get `404 Not Found`. Which leads me to another tip. If you get HTML as a result, it means that you didn't pass important header. So in the headers of your API client, whichever you use, you do need to pass `Accept: application/json`. Then if you get any error, you get that error in JSON, which is friendly for API client in JavaScript or whichever front end you have. Next, let me show you an example of custom Form Request validation that we use in our `store()` method:

```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
        ];
    }
}
```

Let's talk about validation in Laravel and this is where we will get back to HTTP status codes. So what happens if we don't pass the `name` which is required? So in the controller we have `FormRequest` which has that rule of validation. By default, Laravel in case of validation error will return `422` status code and will provide the list of errors related to those fields, automatically forming the error messages similarly how it would do on the web, just in JSON structure for the API. And this is okay, this is how it's supposed to work. So your API client would see `422` status code, and the first digit 4 means that the error is on the client side. So some data or some request didn't go well. So they need to fix the error on the front side, like pass different data or pass different endpoint or something like that. But if you don't do the validation on the Laravel layer, for example, let me comment out the validation rule:

```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // 'name' => ['required', 'string', 'max:255'],
        ];
    }
}
```

Which would lead to SQL query being executed, which will fail because on the database level that category `name` is required, which then will lead to, if we send, `500 Internal Server Error`. And of course for production APIs, you would have `APP_ENV=production`, so they will not see the SQL error because otherwise it would be a security issue. But generally when the API client sees 500 error or 5xx whatever, then it means the error is on the server side. So the front end would need to report to you and you need to fix the error. So it's your job as a backender to do something like this. What I'm saying here is that 4xx and 5xx status codes are all errors, but different in what should happen after that error. And the list of available HTTP status codes is pretty huge. You can find them on Wikipedia. So there's `200 OK`, we saw that, `201 Created`, and others, but probably you will use in your Laravel projects only a few of them. So I found this shorter list in Laravel docs for HTTP client which works with external API, and these are the codes generally accepted which have specific methods, which means that those are probably kind of the most probable HTTP status codes to happen. So you need to learn at least those. What do they mean and in what cases do they return these codes? But the basics of HTTP status code is this. I wrote an article on Laravel Daily. This is for premium members. But I will show you the point number one. The worst practice of API is returning `200` status code. If there is an error, you need to always rely either on Laravel automatic validation mechanism or specifically return `422` or `500` whatever is the actual error. There's a classical meme about it and I found the original on Reddit here. So this is kind of the API client happily receiving the message, but then inside of that message it says error. Finally in this video I will talk about Laravel Sanctum which is in itself a huge topic. So I will just give an overview from the docs, so you would understand the concept, because how you use Sanctum depends on what front end do you use it from. And in the course I have a separate big section with potentially most popular front ends Vue.js, Nuxt, and mobile Flutter, React Native with repositories how you would use Laravel Sanctum for those. But in this video as an overview so you would understand the concept. If you use Sanctum for API token authentication, it probably means that you have front end separate like JavaScript application like Vue.js or any JavaScript which calls Sanctum to get the API token. This is where `use HasApiTokens;` from `User` model is useful and you have a specific route to generate the token and return it to the front end:

```php
<?php

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;

Route::post('/sanctum/token', function (Request $request) {
    $request->validate([
        'email' => ['required', 'email'],
        'password' => ['required'],
        'device_name' => ['required'],
    ]);

    $user = User::where('email', $request->email)->first();

    if (! $user || ! Hash::check($request->password, $user->password)) {
        throw ValidationException::withMessages([
            'email' => ['The provided credentials are incorrect.'],
        ]);
    }

    return response()->json([
        'token' => $user->createToken($request->device_name)->plainTextToken,
    ]);
});
```

And then all the requests from there from the front end should contain that token for authentication. And then in your routes you use middleware `auth:sanctum` which would check that token:

```php
<?php

use App\Http\Controllers\Api\CategoryController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    Route::apiResource('categories', CategoryController::class);
});
```

Then the second way how you would use Laravel Sanctum is for so-called SPA (single page applications) which don't use any token and instead uses Laravel built-in cookie. So that is a separate topic. You need to configure domains, you need to configure middlewares, and then for authentication you need to get so-called CSRF cookie and then configure some more stuff. But at the end in the routes, it's still middleware `auth:sanctum`, similarly how you would use it in the first way. And then the final way is for mobile application authentication. It's almost the same as the first way. You issue tokens, but in this case you also have the request device name for example to assign the token to specific mobile device of the client. And then that mobile device should pass the token as `Bearer` token in `Authorization` header. And on the back end, same thing for protecting routes. In all those cases, it's middleware `auth:sanctum` to the route or to the route group. So yeah, this is the basic concept of how you use Sanctum and the basic concept of how you use API in general. And this is where I will end this video. So the goal of this video was to get you started with the fundamentals of API. So you can go and create your APIs. You have enough knowledge. But if you want to get deeper and more practical again with Sanctum, separate examples also talking about uploading files and other features like documentation, versioning, rate limits and unit testing, I invite you to get the full course available for Laravel Daily Premium members as well as 80 other courses at the moment. The link to that course will be in the description below. But if you have any more questions about APIs which I should touch in separate videos here for free on YouTube, let me know in the comments and let's discuss. That's it for this time and see you guys in other videos!

---

---

## New JSON API Resource Support in Laravel 11.45

Hello guys, today I want to show you a new feature in Laravel 11.45 released this week, but it started back in October by Mior from the core Laravel team and this introduces JSON API resources with JSON API specification standard. So I tried it out and we will briefly look at the difference. So this is the original pull request. This is basically the change in a nutshell and then the result of API resource returned will be a little bit different. So you can click the link and read more about JSON API object with example or you can read the full specification. So this is a typical example returned by JSON API standard which is different from the typical again opinionated but typical Eloquent API resource of Laravel. So let's take a look. This is a typical API controller with `PostResource::collection()`:

```php
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PostResource;
use App\Models\Post;

class PostController extends Controller
{
    public function index()
    {
        return PostResource::collection(Post::with('category')->get());
    }
}
```

And that `PostResource` is `JsonResource` and I also have `JsonApiResource` commented out and we will compare the difference. So this is a typical `toArray()` with another resource `whenLoaded()`:

```php
<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PostResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'body' => $this->body,
            'category' => new CategoryResource($this->whenLoaded('category')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
```

So this is a relationship of post belonging to category and if I launch that with Postman, the result is this `data` with Laravel API and then all those fields just listed `id`, `title`, `slug`, `body`, and others. There's `category` here as well and timestamps. Now look what happens if we change that to `JsonApiResource`. So I will comment that out and change to another `JsonApiResource`:

```php
<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonApiResource;

class PostResource extends JsonApiResource
{
    public function toArray(Request $request): array
    {
        return [
            'title' => $this->title,
            'slug' => $this->slug,
            'body' => $this->body,
            'category' => new CategoryResource($this->whenLoaded('category')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
```

And now I will refresh and look at the difference of what we'll see inside of the post object. Looks a bit different, doesn't it? So let's briefly take a look and then I will compare side by side. So `id`, `type`, and then `attributes`. And inside of those `attributes`, this is where we get all those fields. So all the typical Eloquent API resources fields are part of `attributes` now. And then we have `id` separately and then `type` separately. And this is the change side by side. You can see the same thing but in a bit different way. As you can see, those fields are inside of the main object in Eloquent API resources. In JSON API resources, as you can see, `id`, `type`, `attributes`, and then the same fields inside. So nothing really changes in the fields and the values, but they are wrapped as `attributes`. And again, you can read this specification. This is pretty long, but I found this part for resource objects. So this is a typical structure again: `type`, `id`, `attributes`, and then separately `relationships`. Now there's one more feature in Laravel. If we go back to the original pull request, this one configuration. That configuration I assume needs to be in `AppServiceProvider` or other service provider. So let's try to do exactly that, `JsonApiResource::configure()` and then these are the parameters: `version`, `extensions`, `profile`, `meta`. These are probably from the specification of JSON API, but let me show you how to do the same thing as it says in the PR:

```php
<?php

namespace App\Providers;

use Illuminate\Http\Resources\Json\JsonApiResource;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        JsonApiResource::configure(
            version: '2.0',
        );
    }
}
```

And let's see what actually changes. So version `2.0`. And if we launch the Postman request, does it appear anywhere here? No, I don't see it here. Maybe at the bottom. Oh, yeah, globally `jsonapi` version `2.0`. Although, actually, I'm not sure what is that `2.0` because on the official website there's just 1.1 and upcoming 1.2. Maybe I'm missing something here. And maybe there's `2.0`, but it's not on the official website. So, yeah, the new feature of Laravel. As you can see, quite a lot of people are happy with that pull request. What do you guys think? Will you use the new standard? Do you use that JSON API in your API projects? Let's share your experience in the comments below. And if you want to know more about how to build APIs in Laravel, reminder that I have a course on Laravel Daily updated with examples of authentication and authorization with various Vue.js, Nuxt, and Flutter and React Native for mobile, and also at the end discussing the standards like JSON API, also API documentation with Scribe and Open API Swagger. So if you want to watch those lessons and fill in the gaps in your knowledge, I will link that course in the description below. That's it for this time and see you guys in other videos!

---

## Laravel: Create Public API with Cache and Rate Limits

Hello! In this article, I will try to show how to create a public API for your project. For example, if you want to give some details via a public API for your project, like in this case for statistics data or anything public which doesn't require any authentication, you should implement some more strict rules, middleware, and functionality step by step.

So, I have some kind of database table in my case, which covers cases for my home country, and initial numbers. Let's make an API controller and route that we should be able to call from anywhere for your external mobile app or external system to get the cases by date.

We start from the very beginning, so this is a totally fresh Laravel project with just this database table, the `CovidCase` model, migration, etc. Now, let's create a controller:

```bash
php artisan make:controller Api/CovidCaseController
```

For this controller in the `Api` subfolder, it is also in the `Api` namespace. Inside the controller, all we need to do is create a method, for example, `index()`, and for now, we will return just `CovidCase::all()`. It will automatically all be transformed to JSON.

In `routes/api.php`, by default, `api.php` works with URLs starting with `/api/` or something like that. It is actually defined in the `RouteServiceProvider` by Laravel. There are rules for both `web` routes and `api` routes. `api` routes have a prefix `api`.

So, in `routes/api.php`, let's create a route:

```php
<?php

use App\Http\Controllers\Api\CovidCaseController;
use Illuminate\Support\Facades\Route;

Route::get('cases', [CovidCaseController::class, 'index']);
```

Let's try to write the URL in the browser. If we go to `/api/cases`, we get the result in JSON with data. This is the step where we have a working API endpoint.

Now, let's make it better and more secure. The next step is to transform the result and hide some fields which are not necessary.

For viewing the data, we can launch the same request with the Postman API client. This is what we get by default:

```json
[
    {
        "id": 1,
        "report_date": "2021-09-01",
        "cases": 150,
        "created_at": "2021-09-01T10:00:00.000000Z",
        "updated_at": "2021-09-01T10:00:00.000000Z"
    }
]
```

We get `created_at` and `updated_at` dates, but we don't really care about `id` or `created_at`. It may even be a security issue for people to know the `id` of the record and internal creation dates. In our case, it is not needed, so what we can do in the `CovidCaseController` is to select the fields that we need in a more flexible way.

We create a transformation layer from the Eloquent collection to what the API actually returns. The best way to do this is with API resources, which are built into Laravel.

```bash
php artisan make:resource CovidCaseResource
```

It creates a file in `app/Http/Resources/CovidCaseResource.php`. This resource class will contain the transformation:

```php
<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CovidCaseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'report_date' => $this->report_date->format('Y-m-d'),
            'cases' => $this->cases,
        ];
    }
}
```

By default, all fields of the Eloquent model would be returned as `parent::toArray($request)`. It seems pointless to return the same things, but the goal here is to transform the data. For example, if we want to return `report_date`, but formatted as `Y-m-d`. In our `CovidCase` model, we cast `report_date` to a date, so this will automatically transform `report_date` into a `Carbon` object, and then we can use `Carbon` functionality.

Now that we have the `CovidCaseResource` class, in the controller, we don't return `CovidCase::all()`. Instead, we return:

```php
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CovidCaseResource;
use App\Models\CovidCase;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CovidCaseController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return CovidCaseResource::collection(CovidCase::all());
    }
}
```

We pass the Eloquent collection with all records to the resource collection class. Now, what we have in Postman when we resend the request is only the fields that we need: `cases` and `report_date`.

One of the goals of the API resource class was to highlight these fields and return only public data. This is why you need resource classes: to transform the Eloquent collection into whatever format you keep in mind.

Eloquent API resources wrap data in a `data` key by default. You can disable this in your `AppServiceProvider` in Laravel using `JsonResource::withoutWrapping()` inside the `boot()` method:

```php
<?php

namespace App\Providers;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        JsonResource::withoutWrapping();
    }
}
```

If you do that, in Postman, you will see the result without the `data` wrapper.

Now, let's think about caching. These results are changing only once a day (or, in another case, maybe once an hour). Still, querying the database in real time to get data that doesn't really change makes sense to optimize using caching.

First, let's see what queries actually run. To view SQL queries, I use a desktop app called **Laravel Telescope** or **Laravue / Laravel Ray** (or third-party watchers) that shows all queries executed in Laravel.

If we go back to the controller class, instead of doing `CovidCase::all()`, we can use `Cache::remember()`:

```php
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CovidCaseResource;
use App\Models\CovidCase;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Cache;

class CovidCaseController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $cases = Cache::remember('covid_cases', 60, function () {
            return CovidCase::all();
        });

        return CovidCaseResource::collection($cases);
    }
}
```

We pass a key `covid_cases`, a TTL (e.g., `60` seconds), and an anonymous closure function that returns `CovidCase::all()`. It will be cached for 60 seconds without querying the database again.

If we clear our watcher, re-send the request in Postman, the query is executed the first time. On the second request, no query is executed because it comes from the cache for 60 seconds.

How long should we keep the cache? Sixty seconds is a static number. If data changes once a day, we can clear the cache whenever a new record appears for `CovidCase`.

We can create an Observer for the model:

```bash
php artisan make:observer CovidCaseObserver --model=CovidCase
```

In `AppServiceProvider` (or `EventServiceProvider`), we register the observer:

```php
<?php

namespace App\Providers;

use App\Models\CovidCase;
use App\Observers\CovidCaseObserver;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        CovidCase::observe(CovidCaseObserver::class);
    }
}
```

In that `CovidCaseObserver` class, we forget the cache whenever a record is created, updated, or deleted:

```php
<?php

namespace App\Observers;

use App\Models\CovidCase;
use Illuminate\Support\Facades\Cache;

class CovidCaseObserver
{
    public function created(CovidCase $covidCase): void
    {
        Cache::forget('covid_cases');
    }

    public function updated(CovidCase $covidCase): void
    {
        Cache::forget('covid_cases');
    }

    public function deleted(CovidCase $covidCase): void
    {
        Cache::forget('covid_cases');
    }
}
```

Now, if a new record is created via Artisan Tinker:

```php
CovidCase::create(['report_date' => '2021-09-02', 'cases' => 50]);
```

The observer will trigger, clearing the cache automatically!

The last thing to implement in this lesson is protection against multiple requests per second or per minute—rate limiting—so you protect yourself from brute-force attacks or DDoS attacks.

By default, Laravel configures rate limiters in `RouteServiceProvider` (or `AppServiceProvider` in modern Laravel versions) inside `configureRateLimiting()`:

```php
<?php

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

RateLimiter::for('api', function (Request $request) {
    return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
});
```

It limits requests to 60 per minute per User ID or IP address.

If we send requests rapidly in Postman, after exceeding the limit, we get a `429 Too Many Requests` status code with the JSON response:

```json
{
    "message": "Too Many Requests."
}
```

This is the default rate limiter for API requests in Laravel. If you want to customize rate limiters based on user roles or routes, check the official Laravel documentation for rate limiting. That's it for a simple, small public API setup! I hope it was useful. See you in the other videos!

---

Hello, today I will try to show how to create a Laravel public API for, example, a hobby project and you want to give some details on public API, for example, data to other common cases like in this case of sports statistics data or anything public which doesn't require any authentication, but you should implement some more strict rules, middleware, and functionality step by step. So, imagining here I have a database table, in my case `cover_cases` for my home country, and initial numbers. And let's make an API controller and route what should be able to call from anywhere from your external mobile app or external system to get the cases by date.

And we start from the very beginning, so it's a totally fresh Laravel project with just this database table and the model of `ColdCase` and migration, that's it.

And now we create a controller `php artisan make:controller Api/ColdCaseController` for `ColdCaseController` with that prefix `Api` for your REST controller in `app/Http/Controllers/Api` folder, so in the namespace of `Api`. Inside the controller, all we need to do is create a method, for example, `index()`:

```php
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ColdCase;

class ColdCaseController extends Controller
{
    public function index()
    {
        return ColdCase::all();
    }
}
```

And we will for now return just `ColdCase::all()`. It will automatically be transformed to JSON.

And in `routes/api.php`, there is a support file `routes/api.php` and `routes/web.php`. And by default, `routes/api.php` works with the URLs for API starting with `/api/something`, I got it. It is actually a `RouteServiceProvider` by Laravel that sets rules for both routes, so routes with or without any prefix, and routes `api` with prefix `api`. So that's why, and now in `routes/api.php`, let's create route `GET cases`, for example:

```php
<?php

use App\Http\Controllers\Api\ColdCaseController;
use Illuminate\Support\Facades\Route;

Route::get('/cases', [ColdCaseController::class, 'index']);
```

And let's try to write the URL, for example, from the browser. So this is the default homepage. If we go to `/api/cases`, we get the result in JSON with the data. So this is the step where it's a working API endpoint.

Now let's make it better and more secure. The next step is to transform the result and hide some fields which are unnecessary and not for viewing of the data. I branch the same request with Postman API client, so this is what we get by default: `report_date`, `cases`, and `id`. Do we actually really care about `id`? You know it may be one security issue for people to know the `id` of the record and database created at. Maybe in some cases it is important; in our case, it isn't.

So what we do in fact is in the controller, in the `ColdCaseController`, just to select the fields that we need or in a more flexible way to create some kind of transformation layer from the Eloquent collection to actually what our API returns. And for that, my favorite is API Resources which are built-in in Laravel 5.5+. So we create `php artisan make:resource CaseResource` like this, and it creates a file in `app/Http/Resources/CaseResource.php`:

```php
<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CaseResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'cases' => $this->cases,
            'report_date' => $this->report_date->toDateString(),
        ];
    }
}
```

So this resource class would contain the transformation. For example, return all the fields of Eloquent model of cases would be just returned. It seems pointless to return the same things, but the goal here is to transform the details. For example, we want to return the `report_date`, but not just any `report_date`, but for example, this `report_date` format of `Y-m-d`, for example, like just the date. And actually, that in `ColdCase` model, let's cast date: it is an array of fields `report_date`, so this will automatically transform the `report_date` value into a Carbon object, and then we can use Carbon functionality.

And now, as we have the `CaseResource` class, in the controller we don't return `all()`. In fact, we return `CaseResource::collection(ColdCase::all())`:

```php
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CaseResource;
use App\Models\ColdCase;

class ColdCaseController extends Controller
{
    public function index()
    {
        return CaseResource::collection(ColdCase::all());
    }
}
```

And we pass the Eloquent collection with `all()` to their collection class. And now what we have inside in Postman, if we resend, we get only the fields that you need: `cases` and `report_date`. And in fact, one of the goals of the resource class was to hide the `id`, right? So we delete `id` and return only published data, the public data. You return your class or maybe you change the order, and this is the result that the public will see.

So this is why you need a Resource class to transform the Eloquent collection into whatever format that you actually keep in mind. Also, Eloquent API Resources get wrapped with `data` by default. So `data` JSON result is with `data`. You can disable them by going to `AppServiceProvider` in Laravel and in the `boot()` method, call `JsonResource::withoutWrapping()`:

```php
<?php

namespace App\Providers;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        JsonResource::withoutWrapping();
    }
}
```

So you define that for all your program. And if you do that, then in Postman, we will see the result without the `data`.

Now let's think about caching. So these results are changing only once a day or in another case of another API, maybe change every hour or every day, but still every query in the database in real time to get the data which doesn't really change, so it makes sense to use the cache for as many seconds as you need, for example, for a day or until new data appears and then you clear the cache.

So let's introduce the cache. And first, I'll show what queries actually run SQL queries. Well, Laravel default, what helper package... Spatie, I know, is in my `composer.json` is Laravel Query Detector, or you can use Laravel Telescope, which is free. For some tuning, I use Laravel Watcher, which is just a desktop app which will show me all the queries. So if I re-run, see in Postman, I send, and a query executed in Laravel: `select * from cold_cases`.

But if we go back to this controller class, there is for now `ColdCase::all()`. Instead of doing `ColdCase::all()`, we can cache: so `Cache::remember()`, and what are the parameters of `remember()`? Some key that we need to use, for example, `cold_cases`, then for how many seconds it should be cached? Let's say 60 seconds for now, we will change that, and then callback function is passed: a callback function, anonymous function, and inside that function we return the result that we want:

```php
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CaseResource;
use App\Models\ColdCase;
use Illuminate\Support\Facades\Cache;

class ColdCaseController extends Controller
{
    public function index()
    {
        $cases = Cache::remember('cold_cases', 60, function () {
            return ColdCase::all();
        });

        return CaseResource::collection($cases);
    }
}
```

So in our case, `ColdCase::all()`, and it will be cached for 60 seconds without querying the database. So if we use Laravel Watcher, let's clear that and let me run a Postman request. So the request executes, query runs, select from model, the cache. But now if I execute for the second time, no queries! So if I clear the queries, resend, and no queries! So it comes from the cache for 60 seconds. And when 60 seconds pass, or if we execute `php artisan cache:clear`, then we run the Postman again, and then the query appears again.

So this is how it works. And a general and main question here is: for how long should you block cache? So 60 seconds is like a static number. We need to keep it for the day, for example, like 24 hours, right? So `60 * 60 * 24` hours, it would be too long. So the idea for now should be like this: for how many seconds are left in one day, or waiting that the API is refreshing the data at midnight. But what if it's not midnight? So by default, let's keep the cache here for a day, but we will clear the cache when a new record appears in `ColdCase`.

And for that, we can create an Observer on the server. Observer could be a support class like `php artisan make:observer ColdCaseObserver --model=ColdCase` like this, and then in the `AppServiceProvider`, right here, we do `ColdCase::observe(ColdCaseObserver::class)`:

```php
<?php

namespace App\Providers;

use App\Models\ColdCase;
use App\Observers\ColdCaseObserver;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        ColdCase::observe(ColdCaseObserver::class);
    }
}
```

And then in that Observer class, we have methods by default, right? So we can delete `updated`, `deleted`, or `restored` in our case, which is only about `created`. So if a new record is created, all we need to do is `Cache::forget('cold_cases')`:

```php
<?php

namespace App\Observers;

use App\Models\ColdCase;
use Illuminate\Support\Facades\Cache;

class ColdCaseObserver
{
    /**
     * Handle the ColdCase "created" event.
     */
    public function created(ColdCase $coldCase): void
    {
        Cache::forget('cold_cases');
    }
}
```

So what we run in Postman, let's return the diagram and clear that. We run the Postman request. A query executed a second time? No, no queries run. But now let's add a new record. What the hell, Artisan Tinker! `php artisan tinker`, and for example, `ColdCase::create()` a new record, `report_date`, for example, this, and `cases` 50 cases, for example, right? Okay, we have a new record. And now if we run the Postman again and let me clear the Laravel Watcher, a new query appears! See, guys? The cache is cleared, not anymore, a new record is created.

And the last thing that we'll be implementing in this lesson is protection for multiple requests per second or per minute. You can limit that so you protect yourself from like brute-force attack or DDoS, whatever. You can limit the amount of requests from the same IP address or by other logic per minute.

So by default, Laravel comes with `RouteServiceProvider`. It contains the function `configureRateLimiting()` and rate limiter defined here is just the file `api`. And for the name of the API, this is the name of that rate limiter: 60 requests per minute by user ID if they're logged in, or otherwise request IP address:

```php
<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiter\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * Configure the rate limiters for the application.
     */
    protected function configureRateLimiting(): void
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });
    }
}
```

And let's change that to 1 per minute, and let's see what happens if we make that request twice. Let's run Postman request, send, and we get result, okay. But second one, we will get 429 Too Many Requests. You need to pass in headers `Accept: application/json`, so we would get the result in the JSON format. And as you can see, the code status code is `429 Too Many Requests`, message `Too Many Attempts`.

So this is the default rate limiter for the API request in Laravel. If you want to customize more rate limiters depending on role or anything, you can check the documentation for rate limiting linked in the description below.

And that's it! A small project for the public API. I hope it was useful, and to support my mission of producing video tutorials here on YouTube, you can subscribe to our channel and check out one of the products of efficiency on the screen for myself and my team, QuickAdminPanel Generator, which actually includes the API generator and Livewire components for one of my premium courses. Thanks for watching, see you in other videos!

---
