# Custom, Unique, and Fluent Validation Rules

## Complex Unique Validation with Conditions

Hello guys, today I want to show you a quick kind of trick or maybe less known feature about Laravel validation if you want to have unique validation on a few fields, two or more.

So typical use of `unique` rule in Laravel validation: for example, in the form for expense, you would want to have `date` as unique feature, so no more expenses on one date, so one row per date in the database. But what if you want to have it per user? So for example, for that user on today's date where I'm shooting this video, I would allow one, two, three transactions for this, but then if I want to add another expense with the same user, let me do it again, so same date, something like that, the validation error would be "expense for selected user on selected date already exists".

So `user_id` and `date`: how to use `unique` validation here? Let me show you the code.

The controller is simple. It's just using a form request, saving the data, and redirecting to a route.

```php
<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreExpenseRequest;
use App\Models\Expense;

class ExpenseController extends Controller
{
    public function store(StoreExpenseRequest $request)
    {
        Expense::create($request->validated());

        return redirect()->route('expenses.index');
    }
}
```

And in that request file, this is the code. So instead of using just `unique`, for example in `expenses` table, you change that to `Rule::unique()`, and `Rule` is here from `Illuminate\Validation\Rule`. `Rule::unique('table', 'column')`, and this is the trick: that to `Rule::unique()`, you can add `where` conditions.

```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'user_id' => ['required', 'exists:users,id'],
            'entry_date' => [
                'required',
                'date',
                Rule::unique('expenses', 'entry_date')->where(function ($query) {
                    return $query->where('user_id', $this->user_id);
                }),
            ],
            'amount' => ['required', 'numeric'],
        ];
    }
}
```

So it's not only about unique for a few columns, but unique within a condition that may be also from input. So you may add more things: `where('user_id', $this->user_id)` and then for example where `amount` is bigger than something. And with `$this->input` you can access any of those other fields like `user_id` or `amount`. We can do that with `where` and then one more `where`, for example `amount` bigger than 1000, for example.

```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'user_id' => ['required', 'exists:users,id'],
            'entry_date' => [
                'required',
                'date',
                Rule::unique('expenses', 'entry_date')->where(function ($query) {
                    return $query->where('user_id', $this->user_id)
                        ->where('amount', '>', 1000);
                }),
            ],
            'amount' => ['required', 'numeric'],
        ];
    }
}
```

So this allows you to build pretty much any flexible conditions on top of `unique` rule of field in table.

That's it, a quick validation trick! Subscribe to the channel if you want to get more tricks like this one and longer videos—been mixing those in recent weeks—and see you guys in other videos!

---

## Multi-Layer Validation: Custom Authentication and Error Handling

Hello guys, today I want to show you a situation where you need to add validation after validation in three different layers.

So imagine you have a form, and this will be based on Laravel Breeze partly, you have a form with a form request class which has validation rules like `email` and `password` `required` or not required. This is the first layer, the first step of validation: whether the fields are in correct format, they are present or not.

What if you need to add another check which is much more complex based on some more actions, and you would probably do that in the controller, but then what if that fails and you still want to throw validation errors, `ValidationException`, with the same errors like they would be from the form request class?

I will show you one example from Laravel Breeze itself, and then my own custom example how to return the errors so they would be parsed as validation session errors.

So the example is login form, and if we go to that login form, first I will show you the default Laravel Breeze. So if you enter something that is not valid, what happens? "These credentials do not match our records."

But look, this doesn't come from `LoginRequest`. It actually passes the rules of `LoginRequest` (`email` `required`, `password` `required`). We've filled everything correctly, but the validation error comes from the actual controller method `$request->authenticate()`, which is interestingly a part of the same form request class.

```php
<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AuthenticatedSessionController extends Controller
{
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
    }
}
```

But outside of default validation rules, you can use form requests like this: so create custom method, call that from the controller, and if in some case something is invalid, then you do this: `throw ValidationException::withMessages()`, and then you provide the array of field value, whatever text you need, `trans('auth.failed')`.

```php
<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    public function authenticate(): void
    {
        if (! Auth::attempt($this->only('email', 'password'), $this->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }
    }
}
```

By the way, if you don't know how `trans()` works, which is in Laravel 9 in the folder `lang/` (before Laravel 9, it was `resources/lang/`), and then it comes from `en/auth.php`, and here we have `failed`. So that `failed` corresponds to `auth.failed`.

```php
<?php

return [
    'failed' => 'These credentials do not match our records.',
    'password' => 'The provided password is incorrect.',
    'throttle' => 'Too many login attempts. Please try again in :seconds seconds.',
];
```

But basically you can throw `ValidationException` from anywhere, including your controller or separate method in the form request class. So that is one way how to perform validation after the default validation rules, and this comes from Laravel Breeze, and here I didn't change any code—this is how Breeze works by default.

And now I will show you my own example while working on the course for multi-tenancy, which I should release in a few weeks hopefully. I added this code: it doesn't matter what that code actually does, what matters is it checks something. What also matters, it checks something based on the previous results. So I'm using `auth()->user()`, which is set in the `authenticate()`, and these two methods.

So I'm trying to perform the login to the correct domain of the correct tenant, and then if tenant or domain isn't found, as a fallback I'm doing this: I'm doing `logout()` and `redirect()->back()->withErrors()`.

It's doing the same thing, so it doesn't throw `ValidationException`, but it returns back with errors, which is the same array, the same structure as default validation errors.

```php
<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Support\Facades\Auth;

class AuthenticatedSessionController extends Controller
{
    public function store(LoginRequest $request)
    {
        $request->authenticate();

        $user = Auth::user();

        if (! $user->tenant || $user->tenant->domain !== $request->getHost()) {
            Auth::logout();

            return redirect()->back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors([
                    'email' => 'This account does not belong to this domain.',
                ]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }
}
```

So if we go to that `login.blade.php` in the Laravel Breeze, before the form it has a component `<x-auth-validation-errors>`.

```blade
<x-guest-layout>
    <x-auth-card>
        <!-- Validation Errors -->
        <x-auth-validation-errors class="mb-4" :errors="$errors" />

        <form method="POST" action="{{ route('login') }}">
            @csrf
            <!-- Form fields -->
        </form>
    </x-auth-card>
</x-guest-layout>
```

And if you go to that `validation-errors.blade.php` component in the Laravel Breeze, it has `$errors` which come from the session.

In other words, you have two options to throw validation errors: you can directly throw `ValidationException::withMessages()` array, or you can redirect `back()` `withErrors()` array, and that would not count as an exception.

The difference is that if you throw a `ValidationException`, maybe there's some layer that processes that `ValidationException` in another way, not necessarily redirecting back. Maybe for the API, for example, it returns `422` status code with validation errors.

But if you are on the web, you can redirect back, but don't forget `withInput()`, so the old values of the form would still stay active.

So, for example, in the `login.blade.php` again, it's under Blade component in Laravel Breeze, so `old('email')` would be populated successfully. If you don't use `withInput()`, then if we fill something in invalid, this `email` would not be populated again, and then the user would have to fill it in manually for the second time, which is a bad user experience.

```blade
<div>
    <x-label for="email" :value="__('Email')" />

    <x-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autofocus />
</div>
```

So that's it, a quick lesson of how you can perform validation after validation in a few layers, a few steps, redirecting back or throwing `ValidationException`.

What is your experience? Maybe you have done something similar in a different way? Teach me, teach others, and let's share our experience together.

If you want more videos like this one, subscribe to the channel, and also you can support the channel by purchasing one of my courses at Laravel Daily at teachable.com. I will publish many more courses in 2022 and beyond, so join me on the journey of the courses and on this YouTube channel.

See you guys in other videos!

---

## Testing Laravel Validation Skills: A Practical Exercise

Hello guys, what is our Thursday tradition? Yes, it's testing your Laravel skills! So for the seventh week in a row now, I post a Laravel repository with tasks that you should perform and fix the errors and make the tests green.

So topic of today is Laravel validation skills with nine tests. They are all pretty simple, or most of them—it's just testing the basics: do you know how to write validation rules with structure like this one, or how to show validation errors in the Blade, or how to show specific validation error with some Blade directive, or how to make the other values stay in the form even if the failed validation appeared, and similar tasks?

And it is all covered by automated tests, so I will not review your submissions. So in the test `ValidationTest.php`, there is, for example, `test_simple_validation_rules` method. It fires the `POST` URL and asserts that there is a validation error happening with the `title` and that status is `302`. When the validation happens on the web, it redirects to the previous form, to the previous page with `302` status. So that's exactly what I'm testing here.

```php
<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_simple_validation_rules(): void
    {
        $response = $this->post('/posts', [
            'title' => '',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHasErrors(['title']);
    }
}
```

And, for example, in that `PostController.php`, it's just `$request->validate()`, and here's the task: you need to write those rules. This is a very simple test to start with.

```php
<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class PostController extends Controller
{
    public function store(Request $request)
    {
        // TASK: Write validation rules here
        $request->validate([
            'title' => 'required|string|max:255',
        ]);

        // ...
    }
}
```

And then it gets a bit more interesting. For example, one of the tests is "show the validation errors in the Blade". So these two texts are expected, and in the Blade I have just left a comment that you need to perform that task to just show those errors in whatever HTML form you want—the test will just look for those texts.

```blade
{{-- TASK: Show validation errors here --}}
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

So you go one by one and fix those errors, and then after running `php artisan test`, you will get fewer and fewer errors. Currently everything fails, so nine failed tests, but it will get one succeed, two succeed, and more until you get all successful, and then you can make a pull request.

So this is your task for those of you who haven't done previous tests. You need to submit a pull request—if you don't know how to do that, I have a video with instructions—and then GitHub Actions on that repository will automatically fire the automated test, the PHPUnit, and if it succeeds, you will get the check mark under your pull request and it will mean that you succeeded.

Now, I told you I won't review the pull requests, but let me help a little, or maybe someone else from the community would help. So if you have something not covered, for example, you covered eight tests out of nine and you don't know, you're struggling with one of them, still make a pull request. It will tell you that the tests failed, but then in the pull request message, mention me, GitHub user `PovilasKorop`, or maybe someone else from the community would help. So in those cases, maybe ask a question or point to the exact test that you are not sure how to deal with, and maybe I or someone else will help.

And again, I'm reminding that I'm doing those tests—so this is the seventh week—based on my Laravel learning path, a free repository that I posted on GitHub. Here are the topics that, in my personal opinion, you need to cover step by step to learn Laravel deeper and deeper, and here are the question marks with previous tests. And now today we got to the validation, so validation is here. And after you cover validation and after you cover file uploads, you would be able to perform the CRUD operation with resource controllers.

So next week, probably I will try to cover file uploads, although it's more tricky to test those with automated testing, but I'll see what I can do. But for now, let's focus on the validation.

Good luck with the tests, and see you guys in other videos!

---

## Unique Validation with Soft Deletes and the withoutTrashed() Helper

Hello guys, today I want to talk about another new feature in Laravel 8.52 that was released this week, and this comes from Phillo, and he added a helper about `unique` and soft deletes with `deleted_at`. And in this video I want to touch not only on that change, but on the ability how to do that with a real-life example before even the change.

So imagine a scenario that you use soft deletes for some table, for example `users`, unique on `email`, and you soft delete some user, and you want to add that user again in the future after your something with the same email. So I will use Fake Filler Chrome extension, but change the email to `user@user.com`, and by default what it would say: the validation that email has been already taken. If in the validation rules in the `StoreUserRequest` you have this `unique:users`:

```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
        ];
    }
}
```

So this by default does not check for soft deletes and for `deleted_at`. So for it to do that, we need to copy the line from here, so change that to `Rule::unique('users')->whereNull('deleted_at')`. And this is how it worked before that change all the time in Laravel 8 or previously. And you need to add `Rule` here on top as well. So you can check `whereNull('deleted_at')` or add more conditions if you want, so that's how it worked previously.

```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'email' => [
                'required',
                'email',
                Rule::unique('users', 'email')->whereNull('deleted_at'),
            ],
            'password' => 'required|string|min:8',
        ];
    }
}
```

But also you shouldn't forget that `unique` rule is not only about Eloquent validation. If we leave it like this, we will get another error: "The email has been already taken", right? So this is the error message. And if we try to save it again with some password, we save and we get SQL error, because you remember that in default user migrations of Laravel, in the user schema, we have `create_users_table` migration and `email` is unique. So it's unique on the database level.

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email'); // Removed ->unique()
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
```

So if you want to use `unique` with soft deletes and be able to still add the second row in the future and the same key would be one is soft-deleted, one is not, you need to remove that `unique`. So if we re-migrate the database now, I remove that here, I re-migrate the whole database `php artisan migrate:fresh --seed`. And then I go to users, I'm logged in as admin automatically, I add a user, so again `user@user.com`, save, then I delete it. Are you sure? Okay.

Then in the database, what we have here: `user@user.com` is `deleted_at`, and if we try to add another `user@user.com` email here, it will work without errors. So if we refresh, we have two records with `user@user.com` and `deleted_at` is one of them.

So if we get back now to `ignoreTrashed()` improved by Phillo, it's just a simple way `ignoreTrashed()`, or maybe it's more readable, it's a helper. So you can replace `whereNull` with `ignoreTrashed` like this.

And if we try to delete that again and add another `user@user.com`, let's just double check if it works: so `user@user.com`, and this is where I get the error. And I intentionally will not edit that, and this is a lesson for myself and for you when reading the PRs. I usually read the conversation and what was changed, but maybe the actual implementation was changed, and it often happens by Taylor himself: he renames some things leaving the same behavior.

So if we look at the files changed, the actual name of the function is not `ignoreTrashed()`, but `withoutTrashed()`. So it was changed. And if we change that to `withoutTrashed()`, it should work now.

```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'email' => [
                'required',
                'email',
                Rule::unique('users', 'email')->withoutTrashed(),
            ],
            'password' => 'required|string|min:8',
        ];
    }
}
```

Let's refresh and it works successfully! So we have now `user@user.com` another record without `deleted_at`.

If you want to know more about soft deletes and other Eloquent features, I have a special course: Laravel Eloquent: Expert Level. It's 4 hours of video just around Eloquent with topics like relationships, like magic methods, like querying, like collections, advanced relationships, performance, and some packages, so you may check that out. I will link that in the description below, as all my courses are on laraveldaily.teachable.com, so you can check those out. And subscribe to the channel to get newest daily videos on YouTube, and see you guys in those other videos!

---

---

Hello guys. Today let me talk about validation rules in Laravel and validation in general, and I will show you like a dozen of tips that I've learned over my career in Laravel. I would call them less known things or maybe tricky things, and we divide this video into three parts.

First, we will talk about Laravel rules of validation. Second, we will talk about how to show the messages in different way, the error messages. And third, how to deal and how to create form request in Laravel—a few less known things about each of them.

And as an example, I've taken a default Laravel Breeze installation for registration form with a few fields I've added, and we will add a few more along the way with different examples.

So first, by default, if you register with empty fields on the front-end, I've made them not required, so the validation will throw on the back-end. And this is what you get: so it lists all the errors that happens.

So we all know and use typical rule called `required`, but did you know about two more rules which are really similar? So for example, there's `present`. `present` means that this field is actually present even if it's empty, the validation rule will pass. So as you can see, name empty, but since it is present in the form, the validation rule passes.

```php
<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class RegisteredUserController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'name' => ['present'],
        ]);
    }
}

```

And if in the `register.blade.php` we delete that `name` from the form, so just comment it out, and refresh the page, and try to register, then "the name field must be present." So it's similar to `required`, but a bit different.

And then another one is called `filled`. Instead of `present`, we change that to `filled`, and it means if we register, if the `name` field is present, then it should be filled, otherwise the validation is passing. So it's not existing, and it is okay. But if we return that in the form and comment back, and we don't fill that in, then "the name field must have a value." And it's even a different message—it's not "name is required," it's "must have a value." So two more really similar validation rules: so `required`, `filled`, or `present`.

Then there are a few rules with `required_` something. So `required_with:name`, for example, means that the `age` is required only if the `name` is not empty. So let's remove that, and if we just register, "the age field is required when name is present." Which means that `age` passes, but if we enter something here, register, "the age field is required when name is present." So that's `required_with`.

Also there could be `required_if:name`, means some value. So if `name` is `admin`, for example, then we require `age`. These are all hypothetical examples, but you know the main logic now. So let's register here. `age` is not required, but if we enter `admin` here, "the age field is required when name is admin."

```php
<?php

$request->validate([
    'name' => ['nullable', 'string'],
    'age' => ['required_if:name,admin'],
]);

```

And there are a few more rules in the official documentation like `required_unless`, `required_with_all`, `required_without`. So check the official documentation, it's the same thing with a different condition.

Another thing that people often don't know is that if you do `min` with number, you should be careful. So in our Blade we have `type="number"` for input `age`, and we expect that to validate 18 age and above, right? Let's see: we put in 19, we register, and "the age must be at least 18 characters." So it's not validating the number, it's validating the length of that string. To avoid that, you need to put in `numeric` before `min:18`, and then register, then that error disappears. So be careful while validating minimum and maximum with numbers without specifying `numeric`.

```php
<?php

$request->validate([
    'age' => ['numeric', 'min:18'],
]);

```

Next, let's quickly talk about file upload, and specifically image upload. And there is one validation rule which is rarely used, it's called `dimensions`. So you can specify, for example, dimensions for minimum and maximum, so like this: let's delete that validation rule, and minimum for example width 1000 and height 2000. Let's put it in and try to upload something smaller than this. This is an image, we register, and "the avatar has invalid image dimensions."

```php
<?php

$request->validate([
    'avatar' => ['image', 'dimensions:min_width=1000,min_height=2000'],
]);

```

Or you can specify the ratio like 3 to 2. Also another example of official documentation: you can combine the rules, so max width, max height, and ratio as well.

Now let's talk about date validation. So I've changed the field to `birth_date` with input `type="date"`, and we should validate that the date is not in the future, right? So let me try it out, and we should validate that it's `before:today`. What is today? You probably would do something like `now()->toDateString()` or something like that. And let's try it out if it works. So let's choose `birth_date` in the future, we register, and "the birth date must be a date before 1st of March." This is where I'm shooting this video.

```php
<?php

$request->validate([
    'birth_date' => ['date', 'before:today'],
]);

```

But there's a shorter way—you don't need to use `now()->toDateString()`. `before:today` is the shorter way. Let me try it out again, register: "date before today." So it's even saying today. Also you can use `yesterday` and `tomorrow`—there are three syntax constants for that. And also you can put in `before:start_date`, so that could be a different field out of those validation other fields. In this example, we don't have any other one to compare, but just so you know, you can specify the field here.

Another quick tip is that you can specify validation rules with the pipe separator or as an array like this: so `['required', 'string', 'max:255']` like this.

```php
<?php

$request->validate([
    'name' => ['required', 'string', 'max:255'],
]);

```

And it may be more readable, and also it may allow you to specify custom validation rules. So why is it useful? For example, you want to specify the array of validation rules, and one of the rule could be custom rule. For example, you can specify `Rule::in()` from the documentation. So you may allow `Rule::in(['first_zone', 'admin', 'user'])` as a name. And of course, you need to import the `Rule` class on top like this:

```php
<?php

use Illuminate\Validation\Rule;

$request->validate([
    'name' => ['required', Rule::in(['admin', 'user'])],
]);

```

And then let's try to put something meaningless here, register: "selected name is invalid," which means not in that rule.

But also you may register your own custom rule. So in the documentation it says make rule uppercase, and then you can provide that rule as the list like this as a new object. In this case, you are required to use the array syntax instead of just delimiter.

```php
<?php

use App\Rules\Uppercase;

$request->validate([
    'name' => ['required', new Uppercase],
]);

```

Now let's talk about showing those validation messages. One quick tip for those of you who want to use Laravel Jetstream or Breeze: it comes with the component for that. So in `register.blade.php`, on top you may see before the form `<x-auth-validation-errors>`. And what it is in the Breeze, for example, it's in `resources/views/components/auth-validation-errors.blade.php`, and it just lists all the errors from the session in an ordered list, this one.

And the name of the component says `auth-validation-errors`, but in fact in any validation form you can use the same component. So you can even rename that to just `validation-errors`. And if you put that on any form like this, it will still show validation errors. So it's a totally useful reusable component.

Next, what if you want to customize those messages? So "the name field is required." You may specify your own message as a second parameter in `$request->validate()`. It's also an array, so you may specify the field name dot rule name: `name.required` => "Name is incorrect" for example, or something like that.

```php
<?php

$request->validate([
    'name' => ['required'],
], [
    'name.required' => 'Name is incorrect',
]);

```

Let's try again, register, and you see "Name is incorrect."

But also, if you have multi-language project or non-English project, you can customize that in validation files. So in `resources/lang/en`, which is default generated by Laravel Breeze, there is a `validation.php` file, and in addition to default values, you have a special section for custom attribute name in here:

```php
<?php

return [
    'custom' => [
        'name' => [
            'required' => 'Custom message for name required.',
        ],
    ],
];

```

Let's leave it at this and register, and of course we need to return that to empty array here. Again, we see custom message. So you can specify the validation in the translation, and for each of the language you may create its own `validation.php` file.

And also you may customize just the name of that. So the field name could be `name`, but maybe you want to name it differently visually, so like "username" or "first name". It's also possible in `validation.php` attributes:

```php
<?php

return [
    'attributes' => [
        'name' => 'user name',
    ],
];

```

And then let's delete that one, so we don't have any custom validation rule, register: "The user name field is required." So the validation message is the same, but the name of the field is whatever you provide here, which may be translated into your language again.

Next let's talk about form requests. So if you generate the form request class like this with `php artisan make:request`, you probably want to use something like `$request->all()` when creating the record. So instead of this, you would have `$request->all()`, right?

```php
<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegisterRequest;
use App\Models\User;

class RegisterController extends Controller
{
    public function store(RegisterRequest $request)
    {
        // Vulnerable to over-posting:
        // User::create($request->all());

        // Secure approach:
        User::create($request->validated());
    }
}

```

But it's kind of a security issue. So if we fill the form with fake filler with actual data, we register, validation is passed, and see: `name`, `email`, `password_confirmation`, and `birth_date`. And the security issue is that if someone posts to that register by a Postman or manually, they can specify additional field and it would be passed without any validation.

Instead of `$request->all()`, it's better to use `$request->validated()`. It's available only if you use form request classes, so not directly available if you use `$request->validate()` or `Validator::make()`.

And look at the difference: we refresh, and only the fields that are available in the validation rules in here are passed to submitting the form. So of course, then you need to specify all the rules even if it's without any rule, so `age` `numeric` for example, or `birth_date` for example `birth_date` `present`. And then we fill in the form, and then that `birth_date` will be present here in this array. But as you can see, `avatar` isn't present, and `password_confirmation` isn't present. So if you use form request—and I do advise to use form request—use `$request->validated()` instead of `$request->all()`.

Next thing is something that annoys me personally. If you do `make:request`, for example `UpdateUserRequest` or something, the default value of `authorize()` is `false`.

```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return false; // Returns 403 Forbidden by default!
    }

    public function rules(): array
    {
        return [
            //
        ];
    }
}

```

So if you open that `UpdateUserRequest` now, you can see `authorize()` equals `false`, which means that every time I need to set that to `true` or to some condition. And I understand it is for security, because if by default it is `true` for everyone, it's kind of a security issue. But for me personally, I know that always it will be `true` and I will make a middleware to protect that.

So how to customize the `make:request` template so on each of the requests generated it would be `true` by default? You can do `php artisan stub:publish`, and I think it's in Laravel 8 only. And then you need a new folder, you have a new folder `stubs`, and a lot of files are editable from `make:request`, `make:controller`, or something like that.

So one of them is `request.stub`, and you can set that to `true` here:

```php
<?php

namespace {{ namespace }};

use Illuminate\Foundation\Http\FormRequest;

class {{ class }} extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            //
        ];
    }
}

```

And then you can do `php artisan make:request UpdateWhateverRequest`, and then if we open that `UpdateWhateverRequest`, as you can see `authorize()` is set to `true` by default.

And final thing, if your `authorize()` is `false` or your condition isn't met and someone is unauthorized to do something, you see this page. How to customize that page, because it doesn't look very good? You need to run the command `php artisan vendor:publish --tag=laravel-errors` like this, and then all your error pages will be in `resources/views/errors`.

So you will have something like `resources/views/errors/403.blade.php`, which is forbidden and extends the minimal template. You can change that for example to `layout.blade.php`. There are three templates: `minimal`, `layout`, and `illustrated` layout. So for example, if we change that to layout and refresh the same page, it will show "This action is unauthorized," or you can customize whatever here.

So that's it, a set of daily tips. I'm shooting daily videos now on YouTube for quite a long time. If you want to support me on this mission, check out one of the three products you can see on the screen: QuickAdminPanel generator for Laravel admin panels, Teachable courses my own Laravel courses which is 14 courses at the moment, or Livewire workout set of components for Laravel Livewire.

See you guys in other videos.

---

---

Hello guys. In this video, I want to show you a new Laravel package called Laravel fluent validation by Sander Müller from the Netherlands. And you would think that validation is nothing really fancy and why a separate package for Laravel validation, but look at this syntax. So, you see the before and after and the package has a few purposes. First is syntax, so you don't need to remember the rules and the syntax like `required_with_all` or something. It's auto completed with IDE, so it's easier to chain the rules, just the syntax. So, in the readme, there's a section why this package and one of the reason is this, so you don't need to remember those rule names. But then also, it is faster if you have a validation on large arrays. And this is what I will demonstrate in this video. The package claims to be up to 160x faster and 62x faster. Of course, these are huge numbers and I will try to test it on big arrays. And when I shared that package on Twitter weeks ago, it got quite a few likes with definitely trying and very nice comments. So, I think this should be beneficial for the Laravel community. So, this is the demo project and I will show you two experiments before and after. So, imagine there's a form to create an event and then there are attendees which you need to validate. So, array of attendees with their `email` and `name` and `age` and other columns. And in the code in the controller, there are two form requests. So, typical create event request, the old school, the regular Laravel array validation with asterisk here and with separator, but you can do that in array as well. So, this is without the package.

```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'attendees' => ['required', 'array', 'min:1', 'max:50'],
            'attendees.*.name' => ['required', 'string', 'max:255'],
            'attendees.*.email' => ['required', 'email', 'exists:users,email'],
            'attendees.*.age' => ['nullable', 'integer', 'min:18'],
        ];
    }
}
```

And then I have another fluent create event request which uses the package. So, as you can see, you have a few `use` things. So, `use HasFluentRules` and then the rules look like this. So, this is the regular chain of rules for fields and then `attendees` is array. And then the array itself has the rules of minimum and maximum, for example, but then each column looks like this. It may be a personal preference which one is more readable, but this is at least has IDE support. So, for example, you can do `array` here, something like that. So, this is not AI auto complete, this is IDE auto complete in my VS code from the package.

```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use SanderMuller\FluentValidation\FluentRule;
use SanderMuller\FluentValidation\HasFluentRules;

class FluentCreateEventRequest extends FormRequest
{
    use HasFluentRules;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => FluentRule::string()->required()->max(255),
            'attendees' => FluentRule::array()->required()->min(1)->max(50)->each(
                FluentRule::children([
                    'name' => FluentRule::string()->required()->max(255),
                    'email' => FluentRule::string()->required()->email()->exists('users', 'email'),
                    'age' => FluentRule::integer()->nullable()->min(18),
                ])
            ),
        ];
    }
}
```

But what I wanted to show you is the performance before and after with one and another form request class, how many database queries will there be executed. So, with regular create event request, we create event and then it will log how much it took, 22 milliseconds with 11 queries. And kind of a side lesson how those queries are measured. So, there's request measurement and that request is in the create event request. And this is a trait measures validation. So, what is done? Prepare for validation, so this is executed before the validation starts and then we count the database queries. We enable the log and count at the start. But then past validation counts the same thing after validation is passed. And then that request measurement basically calculates the difference in both milliseconds for time and amount of queries. And this is what we see in the controller here, request measurement. So, yes, in this case, we have 11 database queries. Now, let's change the form request to fluent create event request and let's repeat the same thing. So, it was 22 milliseconds with 11 queries. Refresh the form, it is auto filled in just to save time. And what do we have here now? The millisecond time is roughly the same because it's not about database queries and it's not a big difference. And I will show you a bigger difference in the second example. But the amount of queries is different. And that number of queries is optimized with this function of the package, batched database validation. By the way, the readme is huge and you can read it in full. But before we navigate to this, this is explained how that validation of `X` records is optimized and only the needed queries are actually executed. If I understand correctly, it's kind of similar to eager loading in `Eloquent`. And then another example, benchmark. I will run benchmark on 500 products and five variants. Again, with two different form request classes. But before we go there, I want to tell you about something that I started for freelance Laravel developers. This is kind of a portion of YouTube video usually sponsored by something. So, it's not really sponsored, but I don't want to leave it at the end of this video, so many people usually don't stay until the very end. So, I want to tell you about Upwork Laravel jobs. So, if you are a freelancer or want to be a freelancer on Upwork, but not necessarily, I started a daily newsletter where I pick by hand Laravel jobs, something like this from Upwork. So, every morning, there's like three to five best in my opinion jobs for Laravel developers or projects. Or some projects that are suitable for Laravel, not necessarily tech stack specified. So, this is one example. This is another example from another day. And also some tip for Upwork if I notice something about the platform. And this is useful not only if you want to pitch on Upwork because you may not like some pricing because it's not ideal or just generally don't want to compete with like 50 other candidates, but just to understand the market, what are the types of projects for Laravel, what are similar tech stack. I know that some people replied to these email like thanking me not for Upwork recommendations, but for general understanding what they need to learn to be better with Laravel and to get the chance to get some projects like that, not necessarily from Upwork, but in general. So, yeah, if you want to get that every morning, it's free, it's laraveldaily.com newsletter. The link will be in the description below. Now, back to the video. So, this is the controller for benchmark. This is not strictly a form, but it's a simulation of form request, fluent import product request. This is for importing products versus not fluent. So, if we have fluent here, the validation is for products as array and then a lot of stuff inside of array and also there's variants which is also array. So, multi-dimensional. And also here we have `exists` and `unique` which will be optimized, right? And if you compare that to regular import product request, this is a typical old school, still working with asterisk, also asterisk on second level, same rule `exists`, same rule `unique` and same rule `in`.

```php
<?php

namespace App\Http\Controllers;

use App\Http\Requests\FluentImportProductRequest;
use App\Http\Requests\ImportProductRequest;
use Illuminate\Http\JsonResponse;

class BenchmarkController extends Controller
{
    public function runBenchmark(FluentImportProductRequest $request): JsonResponse
    {
        // Validated successfully via Fluent import request
        return response()->json([
            'status' => 'success',
            'validated_count' => count($request->validated()['products']),
        ]);
    }
}
```

And the data for that form request for validation is kind of faked and the benchmark controller in the `show` method, this is here. So, payload builder builds the big array of 500 products and five variants each. So, this is pretty huge and this is passed to the `Blade` view, so it's already passed to the request here. So, anyway, let's start with fluent import product request and if we run the benchmark, these are the numbers. Again, two database queries instead of `N` queries and the time, the total time is 85 milliseconds. Now, let's change that to regular import product request without the package and let's repeat the same, run benchmark and it's slower. 1,000 database queries and close to 1 second time. So, yeah, this would be my main use case for this package in my opinion. If you have validation for big arrays, especially with `exists` or `unique` rules which may trigger a lot of database queries, then yeah, fluent validation may be better. But this package has many more features inside. As I said, the readme is pretty huge. So, for example, you can migrate existing validation with Rector to fluent validation. Then it also has Livewire `HasFluentRules` trait for Livewire and then something for Filament, also rules for Laravel Boost, the guidelines and a lot of syntax options. Like, for example, one more thing I wanted to show you from the docs is this, `each` and `children`. So, you can do fluent rule required `each` if you validate the array with unknown number of entries or even nested arrays like this, `each` and then `each`. But also, there's `children`. So, the object with known keys, not a wildcard array. So, instead of this, this is maybe a better structure. So, even visibly, this is an array and this is not exactly, so it's maybe a bit harder to read. And you can combine that in something like this, so columns and then `each` and then `children` here.

```php
<?php

use SanderMuller\FluentValidation\FluentRule;

$rules = [
    'columns' => FluentRule::array()->required()->each(
        FluentRule::children([
            'name' => FluentRule::string()->required(),
            'type' => FluentRule::string()->required()->in(['string', 'integer', 'boolean']),
        ])
    ),
];
```

So, yeah, this is the package, Laravel fluent validation. I will link that in the description below. Again, the readme is huge and you can read it for yourself. Will you use it? Do you have any use cases for something like that? Or do you have any other workarounds or different packages that could achieve the same behavior? Let's discuss as usual in the comments below. That's it for this time and see you guys in other videos.

---
