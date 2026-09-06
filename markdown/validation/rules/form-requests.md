# Form Requests

## Why Use Form Requests for Validation: DRY and SOLID Principles

Hello guys, in this quick video I want to give you one argument, one strong argument in my opinion, why you should all use form requests for validation instead of doing inline validation. So if you have a form request class with a set of rules, what is the benefit over doing something like this: `$request->validate()`? Because I still see a lot of people doing that, and that's okay, that's perfectly valid and working code to have `$request->validate()` directly in the controller and then do something with the validated data.

```php
<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'description' => 'nullable|string',
        ]);

        Product::create($validated);

        return redirect()->route('products.index');
    }
}
```

And even if you look at the Laravel documentation, the first thing discussed is inline validation with `$request->validate()`, and form requests are discussed only much, much later in this documentation page. Actually, let's scroll up and see. Yeah, form request validation, so it's somewhere on the one-third of the page, and I would argue this should be higher, and this should be promoted as the first thing instead of inline validation. Why? Because this inline validation may violate two core principles: SOLID and DRY (Don't Repeat Yourself) and Single Responsibility Principle. Let me show you.

So, for example, you have the validation for the web controller, and this is all fine, but what if in the future you have the mobile application with the API, which also needs to store the product? So you create a separate `App\Http\Controllers\Api\ProductController` with also a `store` method, and then you do what? The same thing.

```php
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'description' => 'nullable|string',
        ]);

        $product = Product::create($validated);

        return response()->json($product, 201);
    }
}
```

So this is the controller from the API already, and then you repeat the same validation rules with the same `$request->validate()` twice. So the principle Don't Repeat Yourself should not be violated, and would not be violated if you use `StoreProductRequest` like this.

```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'description' => 'nullable|string',
        ];
    }
}
```

Then you don't need that code at all. Of course, we need to change that to `$request->validated()`. Then the controller is shorter, and then the same with the API controller, so `StoreProductRequest`, and we don't need this, and we can do `$request->validated()`.

```php
<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductRequest;
use App\Models\Product;

class ProductController extends Controller
{
    public function store(StoreProductRequest $request)
    {
        Product::create($request->validated());

        return redirect()->route('products.index');
    }
}
```

```php
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProductRequest;
use App\Models\Product;

class ProductController extends Controller
{
    public function store(StoreProductRequest $request)
    {
        $product = Product::create($request->validated());

        return response()->json($product, 201);
    }
}
```

So the only difference in the controllers then is the response: so `return response()->json()` or `redirect()` somewhere. So we don't violate the DRY principle of Don't Repeat Yourself.

And also I mentioned the SOLID principle, and the first thing of SOLID, 'S', stands for Single Responsibility Principle. And I'm planning to shoot a separate video on SOLID principles quite soon. But first thing in the controller is that controllers should not be responsible for the validation. Any class should be responsible for one job or a minimum amount of jobs, ideally. So if the controller is responsible for the validation as well, it kind of violates the Single Responsibility Principle.

So now, when we move that to a form request, we have the form request responsible for the validation, and the controller responsible for, well, controlling the request. Even that technically should be moved to some kind of a service if you want to have a separate class for creating the product, if we do that strictly under SOLID principles, but let's leave that to future videos.

For now, I wanted to emphasize that form requests help you with not repeating your code in the future and make your controllers shorter and more readable.

What do you think? Do you still use inline validation like `$request->validate()` or do you use form requests? And did you have any downsides with using form requests? Maybe I missed something? Shoot in the comments and let's discuss.

And if you want more short videos like this one, subscribe to the channel because I still keep shooting daily videos on this channel. And if you want to support me on this mission, here's the list of products from my team to support us. But it's not charity—the products are still good and awesome when people are using them: so Admin Panel Generator, my courses, and Livewire Kit. But by purchasing them, you give me more free time to shoot these free videos on YouTube.

See you guys in other videos!

---

---

Hello guys! Today, I want to talk about quite an old topic, but from different angles. So, let's talk about form requests, and specifically for `store` and `update` methods: should the form request class be the same or different? How do they get their differences and stuff like that?

I have four examples for you, and if I missed something, shoot in the comments below with your own example—maybe I didn't think of some case. But step by step, from the simple example to more complicated with ignoring the ID for update and stuff like that.

The first simple example is if the validation rules in the requests are the same, but for some reason, you want to have separate form request classes, and you want to have `StoreTaskRequest` and `UpdateTaskRequest`.

So, `StoreTaskRequest` has these validation rules:

```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
        ];
    }
}

```

And `UpdateTaskRequest` has the same validation rules:

```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
        ];
    }
}

```

You separate them just for the sake of separate structure. Then, in your `app/Http/Requests` directory, you have two classes for every Eloquent model, which is fine. I personally prefer that; even if the rules are identical, you never know what happens in the future.

Some people argue that then there are too many classes in the `Requests` folder, but I'm fine with too many classes. It's not like we're trying to save kilobytes of data or something like that. If you want more structure, you can create subfolders in the `Requests` folder and solve the problem this way. To me, it seems like following the separation of concerns and Single Responsibility Principle—that this class is responsible for storing the task, and this class is responsible for updating the tasks, which may be identical now, but different in the future.

Let's go to example number two. The same situation, identical situation, is just in a different controller—`ProjectController`. Instead of having two different classes, you decide to have it in one request class just to have a fewer, smaller amount of classes in general. So you know that the rules are identical for `store` and `update` for projects, and you just put it all in one form request class and one set of rules, and you use that in both `store` and `update`:

```php
<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProjectRequest;
use App\Models\Project;

class ProjectController extends Controller
{
    public function store(ProjectRequest $request)
    {
        Project::create($request->validated());

        return redirect()->route('projects.index');
    }

    public function update(ProjectRequest $request, Project $project)
    {
        $project->update($request->validated());

        return redirect()->route('projects.index');
    }
}

```

This is also fine. It's mostly your personal choice and depending on the future that you think—what would change, if the rules will be likely to change or not. This is also a normal approach, and actually, all of those approaches mentioned in this video are mostly personal preference.

Now, let's get a bit deeper. What if the validation rules are not identical, but they are slightly different with a one or two field difference? Then you would probably use separate form request files, but what if you want to use one `UserRequest` class, for example, and inside of that form request class have some logic to define whether it's `store` method or `update` method?

Let's take a look at what we can do inside of the form request class. Here are a number of ways that we can use here. A typical example is password: password is required in the create form, but not required in the update form. So if in the update form the password field remains empty, it means that the user does not want to change the password.

This is what you can do: the password rule may be a dynamic rule depending on the request and where it comes from. There are two typical methods—there may be more—to check the request.

This is Method 1: if the route name is `users.store`, then the password rule is `required`. Otherwise, if it's `users.update`, then the rule is `sometimes`. By the way, did you know the `sometimes` rule? `sometimes` means if that field is present, then it's required. So if it comes within the request, then it's required; if it doesn't, then it's not required.

With that `sometimes`, we need to actually remove that password field if it is empty, and for that, we can use a method inside of the form request class called `prepareForValidation()`. `prepareForValidation()` changes the request, manipulates the request before actually calling the `validate()` method:

```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->isMethod('put') || $this->isMethod('patch')) {
            if (empty($this->password)) {
                $this->request->remove('password');
            }
        }
    }

    public function rules(): array
    {
        $passwordRule = $this->routeIs('users.store') ? ['required', 'string', 'min:8'] : ['sometimes', 'string', 'min:8'];

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email'],
            'password' => $passwordRule,
        ];
    }
}

```

So here, we can check if the password is `null` or empty, and we can remove it from the request. Then, when it comes to the rules array, the password rule is `sometimes`, and then it passes as a valid request.

Another way of checking if it's `store` or `update` method—you can do it by route names, or Method 2, as I've seen people do: you can check the HTTP method. The `POST` method is used for `store`, and the `PUT` or `PATCH` method is used for `update`. This is how you can define whether it's create or update form:

```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $passwordRule = $this->isMethod('post') ? ['required', 'string', 'min:8'] : ['sometimes', 'string', 'min:8'];

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email'],
            'password' => $passwordRule,
        ];
    }
}

```

Basically, you form your password rule based on the request, and then you add that in the password rule array.

Now, there is the third method. Instead of dynamically doing that before the return array, since Laravel 8.55, from what I remember, there is a new thing called `Rule::when()`. With this `Rule::when()` condition, you can check `request()->isMethod()` or `request()->routeIs()`, and you define your rule dynamically whether it's required or optional with `Rule::when()`, but it's available, as I said, in the latest Laravel versions:

```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

use Illuminate\Validation\Rule;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email'],
            'password' => [
                Rule::when($this->isMethod('post'), ['required'], ['nullable']),
                'string',
                'min:8',
            ],
        ];
    }
}

```

Finally, let's talk about the ignore rule for unique fields for `store` and `update`. This is a topic I've seen online that's very confusing since almost Laravel 4, from what I remember: how to ignore the current email or current record for the update.

Here's the scenario: the form for adding admins. If we try to use the same email in the create form—so I use Fake Filler Chrome extension, but choose the email of an already existing email—I create, and "The email has already been taken" validation fires. In the create form, that validation should exist. But when you go to the edit form, it should allow you to use the same email address because it belongs to the current record that you're editing, which is fine.

Basically, you want to edit just the name, but not the email. You update, and the validation should not fire with one condition in the store form request, and `unique` with another condition in the update form request.

Let's take a look at an example with the same form request class, which is `AdminRequest`, and it is almost identical to the one that I've shown you before with `users.store` and `users.update`. But we are interested in this specific line: email is required and unique within table `users`, but we can ignore the current record.

In the official Laravel documentation, under that `unique` validation rule, if we scroll down a bit, there's a section called "Forcing a Unique Rule to Ignore a Given ID", and you can ignore it by specifying the ID of the record or specifying the whole record, which is then ignored by the ID of that record by default.

What that documentation doesn't say is how to use that in the form request class where you don't have the variable of `$user`. Actually, you can access all the variables from the request by doing `$this->admin`. This `$this->admin` corresponds to the controller's `$admin` variable here in the `update` method if you use route model binding:

```php
<?php

namespace App\Http\Controllers;

use App\Http\Requests\AdminRequest;
use App\Models\User;

class AdminController extends Controller
{
    public function update(AdminRequest $request, User $admin)
    {
        $admin->update($request->validated());

        return redirect()->route('admins.index');
    }
}

```

So you can access `$this->admin`, or you can even do `$this->admin->id`, and then the email unique validation for the current admin record will be ignored:

```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

use Illuminate\Validation\Rule;

class AdminRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                Rule::unique('users')->ignore($this->admin),
            ],
        ];
    }
}

```

Also, as the comment above states, you can do that simply with `Rule::unique('users')->ignore($this->admin)`.

What you should NOT be doing, however—and this is really important for security reasons, as Laravel validation documentation states—you should not put anything from the request directly here in the ignore section. If you do something like `request()->segment(1)`, for example, which is part of the URL, it is a security issue because malicious people can manipulate the request and kind of break your application with SQL injection, as it is said in the official validation documentation.

So, what do you think about all those cases? Do you use the same form request for `store` and `update`, or different ones, and why? Maybe you have some different solution for the `unique` rule and ignoring? Share all your opinions in the comments down below!

If you want more videos like this one, of course, subscribe to the channel to get daily videos on Laravel and related topics. Also, you can support my channel by purchasing one of the three products that you can see on the screen now: my admin panel generator, set of Livewire components at QuickAdminPanel, or one of my 20 courses now on the Teachable platform.

See you guys in other videos!

---

---

## Generating Validation Rules from Database Schema with Laravel Schema Rules

Hello guys, today I want to show you a relatively new Laravel package called Laravel Schema Rules, which would try to generate a form request class for you with validation rules depending on your database schema. And I want to emphasize the word "would try to generate" because it may have mixed results and you may want to use it with caution.

So I've tried it out. It is relatively new, so from last month and a few weeks ago, but with 100 stars it received some traction from the community, so I decided to show it to you.

So basically, after installing that package and publishing the config, you can run a command `php artisan schema:generate-rules` from your migrations, or in fact from your database, and it would output something like this which you would be able to copy from terminal if you wish to, or it could generate the file, the form request file, for you.

So I've tried it out on a very simple database table from one of my demo projects called `properties`: `string`, a few `decimal`, `miles`, and `timestamps`.

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('properties', function (Blueprint $table) {
            $table->id();
            $table->string('address');
            $table->decimal('latitude', 10, 8)->nullable();
            $table->decimal('longitude', 11, 8)->nullable();
            $table->integer('miles')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('properties');
    }
};
```

What would it generate if I open the terminal and run that on table name `properties`?

```bash
php artisan schema:generate-rules properties
```

The result is this: what it suggests, `address` `required` because it's not nullable, but `latitude` and `longitude` are nullable because I specify that in the migration. And then it also added `created_at` and `updated_at`. In my opinion, it's pretty pointless and useless because timestamps are auto-generated by Laravel.

And this is actually the point of how that package does its job and I wanted to show you: so the definitions are taken from the database, not from migration. So actually the package doesn't even know whether it's timestamps of `created_at` and `updated_at` of Laravel or any other timestamp or datetime or any other field, it just gets the columns and then assigns the rules according to the columns with its own structure.

So I guess the idea itself is great, but it could be improved by analyzing the actual code of migrations and then providing better rules. Maybe it is planned in the future, or maybe some of you could help and create pull requests to that package.

Finally, let's try to run that command with `-c` or `--class`, which would generate the actual file:

```bash
php artisan schema:generate-rules properties -c
```

So it creates the form request file with those rules that I've shown before:

```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePropertyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'address' => 'required|string',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'miles' => 'nullable|integer',
            'created_at' => 'nullable|date',
            'updated_at' => 'nullable|date',
        ];
    }
}
```

So potentially you could use that package instead of doing `php artisan make:request`, so you would be able to edit those things manually instead of typing them by hand. May be pretty useful in some cases.

What do you think? Would you use that in your projects? Let me know in the comments, and see you guys in other videos!
