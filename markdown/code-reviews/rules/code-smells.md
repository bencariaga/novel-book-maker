# Code Smells, Styling, and Over-Engineering

## Code Styling and Laravel Pint: Reviewing Inconsistent Formatting

Hello guys, in this short video I want to share my experience and my kind of rant about the code that I get to review sometimes. Quite often people send me the code to review Laravel Daily members, usually solo developers who work on their own and they don't care that much about one important thing which is code styling. So I want to show you two examples in this video. So this is one project I got to review with this formatting which was pretty weird to me. So spaces here or before double colon or even the space here. I was like what? And also even here lowercase for the front end subfolder. This is not the typical Laravel code. So I assume that person comes from some background where code styling is either ignored totally or more likely there's a different pattern. So it's done kind of on purpose. It's not just one single typo or missed line. It's the same pattern all over routes file and also I saw the same pattern in other files as well.

```php
<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get ( '/user' , [ ProfileController::class , 'show' ] );
Route::post ( '/user/update' , [ ProfileController::class , 'update' ] );
```

And the problem with that code for example if that person wants to get a job at a company and they send this as a code example this is kind of the first thing that the reviewer sees without even digging deeper into what is inside controllers or logic or Laravel or Blade or others. The first impression is I actually read and try to understand the thing and this formatting to me personally would be immediate red flag. Not because of my personal preference how I like the code to be styled, but this would immediately tell me that this person doesn't use Laravel code styling or Laravel standards, guidelines, and tooling like Laravel Pint or `PHPCS` fixer under the hood, which means that this person likely will not be a good fit in a team of Laravel developers, especially since it's very easy to fix and to stick to the standards of Laravel just by using Laravel Pint, which is pre-installed in the projects now including this very project pint is here. So all you need to do is run that command and it would flag what are the styling issues according to most common standards of Laravel and there are actually a few standards this is debatable there's Laravel preset there's `PSR-12` but that particular code doesn't fall into any of them so for example if we try to run it without test to actually change the code and let's see the difference so here's the result instead of formatting that this looks more like Laravel code basically ally fewer spaces everywhere. To me personally, it's much easier to read.

```php
<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/user', [ProfileController::class, 'show']);
Route::post('/user/update', [ProfileController::class, 'update']);
```

And I also tweeted part of this code and some people reported that it could be from WordPress styling at least partially. But whatever language or framework you're coming from, I think you should adopt the language or the framework that you're writing the code now, not from your past preferences. That may be fine if it's the project for yourself or freelance project which you don't expect to expand into a team. But if you want to get a job in a team or if you want to hire another developer in the future for your own project, then code styling becomes very very important.

And here's an example of another project I got to review with the opposite no spacing. So it's also hard for me to read but just because the lines don't really breathe they are not separated from each other and of course there are more issues here but still formatting again code styling and if I take a look at for example controller of this project so the comment is left here `dd()` is left here it's not even only about styling in some cases the developers don't pay attention to the actual visual result for someone to read don't clean up after themselves so to speak or if you Open another controller of the same project. So look at this. No spaces between the methods. Here we do have space. Here we don't have space. But for some reason this is with space. So basically no consistency. So to me personally as a reviewer or imagine someone reviewing your code to get hired for example. This is immediate block in my mind from reading this code further.

```php
<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(){
        $users=User::all();
        // dd($users);
        return view('users.index',compact('users'));
    }
    public function show($id){
        $user=User::findOrFail($id);
        return view('users.show',compact('user'));
    }

    public function edit($id){
        $user=User::findOrFail($id);
        return view('users.edit',compact('user'));
    }
}
```

And let's try to do the same thing. Run pint on specific controller for example. It is fixed. And let's see the difference. So yeah, this is the difference. No more space on top. Also single quotes, but that is not what I meant. Also space here. Some more reformatting here and there. But basically the spaces between the lines was my main concern with this. But also spaces between the symbols is also sometimes important. So basically clean up here and there which makes the code readable for review whoever is reviewing the code.

```php
<?php

namespace App\Http\Controllers;

use App\Models\User;

class UserController extends Controller
{
    public function index()
    {
        $users = User::all();

        return view('users.index', compact('users'));
    }

    public function show($id)
    {
        $user = User::findOrFail($id);

        return view('users.show', compact('user'));
    }

    public function edit($id)
    {
        $user = User::findOrFail($id);

        return view('users.edit', compact('user'));
    }
}
```

So with those two examples, I want to emphasize the overarching thought that if you are working as a solid developer or maybe as a junior just starting your career and working on your own, immediately think how your code would look for someone who wants to hire you as a team member. So from the very beginning of your career, think not how the code works, but also about the good practices, how that code would look in a team. And code styling may be not that important at first glance, but it is really important. Kind of like the frontfacing clothing, so to speak, of your code, which may make or break the decision for someone to hire you for their project. Am I overexaggerating here? We can discuss in the comments below. Laravel, by the way, this is just an example here. The same thought would be applied to any language or framework. The code styling and formatting should be kind of native to that language or framework and not to your previous experience with other languages or frameworks.

And at the end of this video, I want to remind you that we have Laravel learning road map mostly for juniors in the beginning with list of courses but also free tutorials and link to the documentation of Laravel from the basic. Then the next level is junior developer level and so on. So if you want to just test your knowledge about different topics and just roughly see which level you belong to, the link to that road map will be in the description below. This is free on Laravel Daily website. That's it for this time and see you guys in the other videos.

---

## Refactoring Junior Code: A Practical Code Review

Hello guys, today we'll have an example of refactoring of the Laravel code of a junior developer which I will transform into a bit better code. It's kind of like an experiment video.

So backstory: locally in my country, Lithuania, I started some kind of a mentorship program for junior Laravel developers, and part of that mentorship program is taking a look at their code, making it better, providing any advice, or helping them make that code better. You can call it code review in short. So in this video, I will make a code review of one of my students. I won't name him, it's just someone's code, and let's make it better.

Disclaimer: I'm not here to scrutinize the code or to blame someone for something. That's the learning process! The code is not bad, it's working, so it does the job for the client. So pro tip for you juniors: don't be afraid to show your code. And pro tip for seniors: don't attack the juniors that the code is bad, we all started somewhere.

And disclaimer number two: my advice is just my personal advice on how I would change that code. It's not necessarily the holy grail or the only way—that's the beauty of coding and of Laravel in particular, that there are multiple ways how to do the same thing.

So let me show you the project. It's a very small kind of admin panel for managing materials, so a simple CRUD of materials. You want to create a new one, you get a modal window, and then you save the data. Now let me show you the code, and I will give around 10 tips or so. This video may be longer than usual on this channel, but I think it will be really useful and very practical.

So let's start with routes, and there are a few so-called CRUDs: managing of production orders, managing of material orders, and materials themselves. The first thing I would do here in this file is introduce route groups. If we take a look at this URL and similar ones, names are pretty similar, and middleware is actually the same. So that's the first thing: we can do `Route::group()`, pass parameters of that group like `middleware => 'rolemeister'`, and then a callback function of all of those routes. Now those routes become part of that group, so we cut, paste, and then we don't need the middlewares here. That's already shorter, each line is shorter. Let's delete all of them—probably there is a quicker way to do that in PhpStorm!

Okay, so that's a bit better. Next, you can see the prefix of the URL is the same, so we can also take it out into a group parameter like `prefix => 'production-orders'`. Then we can remove it from each route, so that's shorter.

Probably we can transform that `get` and `post` into a `Route::resource()`. It's hard to guarantee 100% up front, but I do feel that there's index, there's delete, update form, update post, and create post. In `Route::resource()`, there are typical seven verbs—here's the Laravel documentation for it:

```php
<?php

use App\Http\Controllers\ProductionOrderController;
use Illuminate\Support\Facades\Route;

Route::resource('production-orders', ProductionOrderController::class);
```

That's the standard of the URLs for all those actions with route names. So I guess instead of all of that, we could do something like `Route::resource('production-orders', ProductionOrderController::class)`. Currently, as the code is written, it wouldn't work because the naming of the methods and their behavior is different, and I'll probably shoot a separate video on how to transform that. But for now, let's comment it out. This is just a suggestion to transform five rows into one row with a more typical, standard, well-known structure.

Even if you don't want to transform those into `Route::resource()`, those HTTP verbs are pretty important, actually. For example, a URL delete should not be a `GET` resource, it should be `Route::delete()`. Similar for update, there should be `Route::put()`. It's kind of a standard. That code would still work, but if you want that code to be taken over by someone else, or if you work in a team, it's better to stick to standards.

Next, let's talk about middleware. I see middleware `rolemeister` for all of that group, and in another group, `material-orders`, there's `role:admin`. Of course, we should introduce a route group here, but let's take a look at the middlewares `role:admin` and `rolemeister`. I understand there are roles here, so `role:admin`, `role:manager`, and `rolemeister`.

I see all of those middlewares are really similar, checking the roles from `$user`, which is fine, but I think it's too much coding here. Let's try to shorten it. Let's take `rolemeister`, for example. If `Auth::check()`, this sentence I would move into route groups. In `routes/web.php`, what I would do: I guess all of those routes are accessible only for logged-in users except for the login form, right? So:

```php
<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    // Protected routes here
});
```

Cut and paste everything else inside! Now all of those are protected by `auth`, and then inside of the middleware, you don't need to check `Auth::check()` at all—you just assume that it's already a logged-in user, so already shorter.

Then `User::find(Auth::id())`: you don't need to do that because it's already in your `Auth::user()` or `$request->user()`. `Auth::user()` like this will contain the full object of the logged-in user, including the variables and fields. So we delete that line and do something with `$request->user()`, and it's already shorter. Let's click "Reformat Code" in PhpStorm, and it's a bit prettier. Probably this line is not needed either, and this line could be shortened: you see the same variable being checked, so what if we do `if (in_array($user->role_id, [1, 3]))`? Delete the other part, and `1` and `3` would be better, so even shorter!

Then a general thing about middleware: `return $next($request)`—if you look at the documentation examples and other community standards—it should come as a default return at the bottom, and any condition that stops this from happening should be higher up. It's better to switch the condition: if it's not the `role_id` that we need, then we return a redirect back. It's a bit more readable and more standard, like a typical Laravel middleware:

```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! in_array($request->user()->role_id, [1, 3])) {
            abort(403);
        }

        return $next($request);
    }
}
```

Finally, I would argue—and it's a personal opinion—I wouldn't redirect the user back. I would just show a page saying not authorized, which is `abort(403)`. No need to return like that. Compare that to the original middleware `RoleManager`, and this is our final middleware. I think it's more readable.

Also, we have three middlewares now, but in fact, they are so similar. The only difference is what roles to check, and we can transform that into one middleware! Let's do `php artisan make:middleware CheckRole`. Let's copy that from `RoleMeister` into `CheckRole`, and then the required role will be a parameter. We can add a parameter here, for example `string $role`. Then we can have `$roles` as an array of what roles should be checked for which name. For example, `admin` should be role `1`, `meister` should be `1` and `3`, and `manager` should be `1` and `2`:

```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $roles = [
            'admin' => [1],
            'manager' => [1, 2],
            'meister' => [1, 3],
        ];

        $allowedRoleIds = $roles[$role] ?? [];

        if (! in_array($request->user()->role_id, $allowedRoleIds)) {
            abort(403);
        }

        return $next($request);
    }
}
```

Then if we register that middleware in the kernel file (or route alias in modern Laravel), let's register it as `check_role` pointing to `CheckRole::class`. Then in `routes/web.php`, we can do `middleware('check_role:meister')`. For this group, it will be `check_role:admin`, for here it will be `check_role:manager`, and stuff like that. Instead of three files, now we have `CheckRole` handling it dynamically.

Now let's take a look at migrations. I've noticed one thing which is pretty common for junior developers: not creating foreign keys. `role_id` in the `users` table is a field which is just an integer (so it's `1`, `2`, or `3`), and then the `roles` table actually exists—it was created as the last migration—but there's no foreign key at the database level from `users` to `roles`. I assume it's because it was hard to refactor: if you already have the field, how do you change that when the table is created later?

One way to do that is to create a separate migration file, like `php artisan make:migration add_role_id_to_users_table`. The standard way in Laravel to use foreign keys is `table_id` with snake_case. So we can use `foreignId()`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('role_id')->nullable()->constrained();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['role_id']);
            $table->dropColumn('role_id');
        });
    }
};
```

This is a syntax that started with Laravel 7: `$table->foreignId('role_id')->constrained()`, which means it will create a foreign key on a database level and will ensure that if some role is deleted, if there is at least one user with that role, the delete operation will be restricted and fail. Foreign keys on a database level allow you to protect data from accidentally deleting or updating something.

Now let's take a look at the controller code and make it better. In `routes/web.php`, I've chosen `MaterialController::class`. What do we see here? We have `__construct()` with `middleware('rolemeister')`. This is not needed here anymore! If you have the middleware in the web routes, then you don't need to have middleware in the controller constructor.

Next, what do we have? `index()`, which is probably a list of materials, and then `materialList()`, which is also a list of materials. Visually, when I look at all those conditions and code, the only difference I see is just a different view. I would probably transform that into one `index()` method with an additional parameter of something like `$view = 1` by default, but let's not do that inside of this video—it would take too long. Let's focus on transforming this one into better code.

What advice can I give here? First, small details, but pretty important: if you have a list of something, please call it as a plural variable, like `$materialTypes`. The model name should be singular (e.g., `MaterialType`), but the `$materialTypes` variable should be plural. It actually is plural when passing to the view, but we should try to be consistent in all the variable names.

Also, I see that the view rendering line is identical in `if-else` statements. In order not to repeat that line, we can show it afterwards so we return that view anyway—the only difference is what materials we pass to it.

Now, if there's no filter, there's `Material::all()`, but if there is a filter, we filter them, right? Two things here. First, this query is really, really inefficient: you should not apply filters after you take all the data! Imagine if your table has tens of thousands of rows: you get all of them first, which downloads a huge amount of data, and then you filter them in memory using collection methods. Instead of that, you should filter them on the MySQL level and take exactly what you need. `where()` should be before `all()`, and `all()` becomes `get()`. All the conditions and filtering should happen before fetching the data.

There are a few ways how we can get rid of that `if-else`. First, we can use a ternary operator:

```php
$materials = $materialTypeFilter 
    ? Material::where('type', $materialTypeFilter)->get() 
    : Material::all();
```

That's a bit shorter and maybe more readable, though that's a personal preference. But there's also the Eloquent `when()` method, which allows you to run everything smoothly in a single query chain:

```php
$materials = Material::when($materialTypeFilter, function ($query, $materialTypeFilter) {
    $query->where('type', $materialTypeFilter);
})->get();
```

This is probably the shortest way, or the most "Laravel" way, to run that conditional statement!

Now, if we scroll down through the controller, I have a general piece of advice or tip: work on your code style. There are a lot of inconsistencies: single quotes vs. double quotes, space vs. no space, space between methods or not. For example, if I click "Reformat Code" in my PhpStorm, it formats 21 lines—quite a lot for a small controller! I can see that this developer should use something like Laravel Pint, `PSR-12`, or just use the PhpStorm code format feature. Not everything can be corrected automatically, though; things like single or double quotes should be kept consistent.

Let's scroll down and see what happens next. This is a method where a material is created. Let's focus on that one for a few minutes. First, according to Laravel `Route::resource()` standards, it should probably be called `store()` and not `create()`, because `create()` is meant for displaying the form. As I mentioned previously, we won't fully refactor the route naming this time, but we will make this method a bit better.

Here we see manual validation checking whether the `name`, `code`, `amount`, or `type` is null or empty. Instead of doing manual checks, it should be `$request->validate()` with an array of rules:

```php
$request->validate([
    'name' => 'required',
    'code' => 'required',
    'amount' => 'required',
    'type' => 'required',
]);
```

There are a lot of rules available in Laravel. If that validation fails, it automatically redirects back with exact error messages! The previous manual check didn't return any proper validation messages, so the user wouldn't even know what went wrong.

That's the basic Laravel way, or you can create a separate Form Request class using `php artisan make:request CreateMaterialRequest`. You can replace `Request $request` in your controller with `CreateMaterialRequest $request`. In that request class, change `authorize()` to `return true;`, and put your rules in the `rules()` method:

```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateMaterialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required',
            'code' => 'required',
            'amount' => 'required',
            'type' => 'required',
        ];
    }
}
```

Then you don't need to validate anything manually inside the controller. We put all the validation into the request class, which makes the controller much cleaner and shorter!

Now, to create a new material: manually assigning `$material->name = $request->name`, `$material->code = $request->code`, etc., is valid, but a shorter way is `Material::create()`. You pass an array of values using `$request->validated()` (if using Form Requests), which contains only the validated data array:

```php
public function store(CreateMaterialRequest $request)
{
    Material::create($request->validated());

    return redirect()->route('materials.index')->with('success', 'Material created successfully!');
}
```

The only requirement for this to work is that those fields must be defined in the `$fillable` array on the `Material` model:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Material extends Model
{
    protected $fillable = [
        'name',
        'code',
        'type',
        'amount',
    ];
}
```

Finally, `return redirect()->back()` is a matter of personal opinion, but I wouldn't redirect back blindly because you aren't always sure where the request originated from. In the future, another developer might change the flow, so it's better to redirect to a specific named route, like `return redirect()->route('materials.index')->with('success', 'Material created!');`. Then in your Blade view, you can check `session('success')` and display a nice flash alert.

My final advice is about the update workflow. There is an `update()` method and an update view. For all of that, I advise using Route Model Binding, which comes naturally with `Route::resource()`. It seems the developer tried to do that by passing `$id`, but for route model binding to work automatically, your route parameter needs to match the variable name in the controller method signature.

In `routes/web.php`, instead of `Route::post('/materials/update/{id}', ...)`, you structure it as:

```php
Route::put('/materials/{material}', [MaterialController::class, 'update'])->name('materials.update');
```

And in your controller:

```php
public function update(CreateMaterialRequest $request, Material $material)
{
    $material->update($request->validated());

    return redirect()->route('materials.index');
}
```

Notice how you don't need `$id` or `Material::findOrFail($id)` anymore! `Material` is resolved automatically by Laravel's Route Model Binding. It cleans up the code drastically.

So that's it! A short review, but it actually covered quite a bit. I hope this review helps the author of the code, and for those of you who are juniors or just starting your Laravel journey, I hope you got some useful tips and tricks on how to structure your code better.

I think I'll do more of these code reviews on this channel because I see people really like this hands-on style. Expect more material like this from my mentorship program students soon! If you want to support my efforts financially and thank me for these videos, you can check out my products online:

* My Laravel admin panel generator at [quickadminpanel.com](https://www.google.com/search?q=https://quickadminpanel.com)
* My 14+ courses at [laraveldaily.teachable.com](https://laraveldaily.teachable.com)
* My component library at [livewirekit.com](https://livewirekit.com)

See you guys in the next videos!

---

---

## Try-Catch and Database Transactions: Avoiding Over-Engineering

Hello guys! Today we'll have another small topic-based junior code review on a specific topic—or in fact, two topics: `try`-`catch` and database transactions. And I want to show you one piece of code, one method sent by one of you guys via email, as an example of over-engineering.

So there is such a thing among junior developers, as I've noticed: they try to write better code, right? Which is great! But then they understand "better code" as using all the fancy design patterns that they can, because seniors do that. And then they try to write code with every fancy feature they can, so their code would look solid and "senior-ish". As a result, we can see code like this, which works, but it's highly over-engineered in my opinion:

```php
<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class ContactController extends Controller
{
    public function store(Request $request)
    {
        $success = true;

        try {
            DB::beginTransaction();

            $contact = new Contact();
            $contact->name = $request->name;
            $contact->email = $request->email;
            $contact->message = $request->message;
            $contact->save();

            DB::commit();
        } catch (Throwable $e) {
            DB::rollBack();
            $success = false;

            return redirect()->route('home');
        }

        return view('thank-you');
    }
}
```

So we have a contact form, and that contact form is submitted to the `store()` method of a controller. All we need to do is to save the contact details and redirect to a thank-you page. Now, what that developer did is used `try`-`catch` and used a database transaction for no particular reason in my opinion.

I have done a few junior code reviews about CRUDs, so I will link them in the description below. In general, saving data in Laravel is much more simple than this. But let's discuss one by one; we have three subtopics:

1. `try`-`catch`
2. Database transactions
3. Structure of that whole loop (what is returned and when)

`try`-`catch` is usually used when there is a chance that inside of this block there will be some `Exception` thrown. Now, what `Exception` can be thrown in just saving the data? Well, there are two things used that could potentially throw an exception: parsing the date or cleaning the HTML with Purifier, but it's quite a small chance, and this should be in the validation somewhere. In general, when creating the Eloquent record, there's a really small chance of an exception.

But in this case, in this particular example, the bad thing is not using `try`-`catch`; the bad thing is how it is used. So what happens if there is some exception? What is done? `$success = false;`, and even PhpStorm underlines or actually shows the `$success` variable in invisible font because it's not used anywhere! So okay, I set `$success` to `false`, and then immediately `return redirect()`. So that's one: `$success = false` isn't actually used, and then `return redirect()->route('home')` without any error message! So you're just redirecting to home and won't tell to your customer, to your visitor, what actually happened and whether that contact was created or not. Doesn't feel like a good user experience to me!

So a better user experience would be to redirect back—maybe it's the same route, I'm not showing the actual page because it's an anonymous code review—but at least you should do it with some message, for example, `error`:

```php
return redirect()->back()->with('error', $e->getMessage());
```

Or your text message in your language, and then show that message somewhere.

But my overall feeling is that this `try`-`catch` is not actually being used properly, and it shouldn't be here. You should use `try`-`catch` when you're catching specific exceptions usually, or if your body of the `try` has quite a big chance of failing and you want to catch the exception and inform the user gracefully. My typical example is charging the customer—so anything related to payment:

```php
try {
    $this->paymentService->charge($user, $amount);
} catch (InvalidCardException $e) {
    return back()->with('error', 'Your card number is invalid.');
} catch (InsufficientFundsException $e) {
    return back()->with('error', 'You have insufficient funds.');
} catch (Throwable $e) {
    return back()->with('error', 'Payment failed: ' . $e->getMessage());
}
```

Try to charge the customer; if something goes wrong, then you catch an exception of a wrong card number, catch an exception of not valid details or something, catch another exception, and then redirect back with a specific message. So that, I would say, is a typical example of `try`-`catch`, but not just for saving the Eloquent model.

Okay, now let's go to `DB::transaction()`. Database transactions are usually used when there are two or more database statements in one and you want them to be executed as one statement. So for example, if you have update something, insert something, delete something, and one of them fails, they would be all rolled back. So transactions are for multiple database statements. Do you see multiple database statements here? I don't! It's just a simple database operation. So in this case, we can safely delete that transaction.

And in a minute I will show you a better example within the same repository of `try`-`catch` and transactions; we'll get to that in a minute. Let's clean up this method, finalize the cleanup.

So what I would do in terms of structure: this one will likely not fail, and if it does fail, it would fail in validation. So I would probably extend the validation, for example required date here or message should be required or something like that:

```php
<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use Illuminate\Http\Request;

class ContactController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email',
            'message' => 'required|string',
        ]);

        Contact::create($validated);

        return redirect()->route('thank-you');
    }
}
```

And then if it fails, it would fail on `$request->validate()` and redirect back with `422` and with error back. And then if the validation passes, then we don't need `$success = true` here; we just save and return—not even to view, I would return to `redirect()->route('thank-you')` if it exists like this: `return redirect()->route('thank-you');` or something, because the `POST` request result `store()` or `update()` or `destroy()` method should not be the view, should be taking the action and then redirect somewhere: redirect back in case of error or redirect to some other page in case of success.

So that would be my suggested `store()` method. Of course, it could be optimized even more: so validation could become a Form Request class like `StoreContactRequest $request`, this could be `$request->validated()`, and then the controller would be much shorter. But that's a personal preference; you can watch other code reviews where I perform this optimization. Again, I will link that in the description below.

Now let's take a look at, ironically, the same developer within the same repository did a much better job in another controller! So we have another `store()` method for patient requests, and in one of the blocks of `if`-`else` we have this:

```php
<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Contact;
use App\Models\Patient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class PatientRequestController extends Controller
{
    public function store(Request $request)
    {
        try {
            DB::transaction(function () use ($request) {
                $patient = Patient::create([
                    'name' => $request->name,
                    'email' => $request->email,
                ]);

                Appointment::create([
                    'patient_id' => $patient->id,
                    'appointment_at' => $request->appointment_at,
                ]);

                Contact::where('email', $request->email)->delete();
            });
        } catch (Throwable $e) {
            session()->flash('error', $e->getMessage());

            return redirect()->back();
        }

        return redirect()->route('patients.index');
    }
}
```

The same structure, but makes much more sense! Try performing a few actions—one of them may fail because it has some private function, it has some delete, it has more logic—then catch exception, then with `session()->flash()` the message. So we do `redirect()->back()` to some route, but session would get the actual message of the error. Well, this is unnecessary, but still it's a much better job! And in this case, the exception is actually being used. Great!

And even `DB::transaction()` in this case makes sense because the patient is being created, then we save some patient appointment—I'm not sure, I don't want to look what is inside, but there's probably another database operation—then there's a third database operation of deleting something, deleting the contact. So I guess from the contact there's a patient created under appointments, so contact becomes actually the client of the clinic. And then if one of those operations actually fail, then it all rolls back! And in this case, `DB::transaction()` makes sense. Haven't actually tried if it works, maybe there's an error inside somewhere in the logic, but generally structurally, this is a better example for `DB::transaction()`.

And if you search my YouTube channel, I have a few videos already on transactions, on database transactions, so I will link them both in the description of this video, and you can explore that topic more broadly.

But generally my advice for this developer and for some juniors: if you do, do not over-engineer. Stick to good simple practices for CRUDs in Laravel, which is validation, Eloquent, and redirect somewhere with error messages.

Again, it's my personal opinion. Do you agree with that opinion, or would you have another advice for that developer seeing that code? Let me know in the comments!

And if you want to get more tips from me, you should follow me on Twitter, where I share and retweet a lot of things about Laravel. And also you can subscribe to my weekly newsletter, which I send every Thursday. So join 5,000 people or more at this point to get 20+ articles about Laravel every week!

See you guys in other videos!

---

## Artisan Command Performance and Caching Optimizations

Hello guys! Today we'll have a code review of this Artisan command for performance and other issues. So this code was sent to me by email, but before we go into the code review, I want to reflect on Laravel Live UK.

So I just returned from there, so you can probably hear my voice still recovering, but it's okay now—much better than immediately after the conference, because I had so many talks, so many great conversations. As usual, I go to conferences more for networking and for social stuff than the presentations, so it was so cool to again feel the vibe of people I work for! So I don't have an employer, I don't have a boss, but you are my bosses, and I work for you to teach you Laravel and provide best practices and my opinion.

And one of the conversations was special to me personally: I finally met in person with Dan Harrin from Filament! Also I met Zep from the team of Filament, and now I have this official t-shirt of Filament, and you should expect more content from me on Filament, especially since now we have dates for release of Livewire version 3, which is July 20th, and Filament version 3, which is August 1st. So end of the summer, you should expect more from me about that.

And actually, while speaking to you at Laravel Live UK, quite a few of you mentioned that from my content you specifically enjoyed code reviews! So why don't we start the first video after I'm back here with a code review?

So the situation for this code review and the problem that the person asked me to solve: there's an Artisan command to handle the attendances of the users, which runs every minute and logs the users who don't have attendances records yet. It's like for employees with shifts, and checks if it's not weekend or holiday, and then adds the data whether it's weekend, holiday, or regular date. And if the person is not within 30 minutes of their shift, then they are recorded as absent, and then all that data is inserted with one query.

But that command is run once every minute, which may be a performance issue. So the question to me was: can I optimize that somehow and run it differently to have better performance? And I have a few things to comment about this code and suggest something in addition to the main question.

So first, let's put the main question aside and just go through that code for quick refactoring wins that I would change. First quick thing: I don't see the point in this temporary variable `$isWeekend`, because it's not used anywhere else. So I would do it inline like this. It's a personal preference, but if the variable is used only once immediately, I don't see much point in that.

Then PhpStorm underlines that, and let's read the message: "`array_push()` with single element". So PhpStorm detected that it's worth to use just `$data[]` with brackets or whatever they called, and let's click this and let's see how PhpStorm simplifies that. So three examples of the same thing: instead of `array_push()`, you can just do this thing if you have only one element to push. In this case, all three are now not underlined anymore.

Then also, I would probably do that `elseif` also inline, so `if`, `elseif`, and then `elseif` here like this, without a new layer, and format it to the left like this. So this is more readable to me personally. Again, quite a lot of things that I do is my personal preference; you may argue with me in the comments and let's discuss, but this is what I would do.

And finally, in this block, I see repeating `data` with `id`, which is generated every time even if there's no new record is passed to the `$data`. So there is a possibility, quite a big one actually, that it's not weekend, it's not holiday, and nothing to see here either, but even in that case we generate `Str::orderedUuid()`. So I think we need to generate it only if we actually need it, and there are a few ways how to refactor that, but I would just cut and paste it here each time: `Str::orderedUuid()` like this, and then we don't need that variable at all, and we generate the UUIDs only when we need them:

```php
<?php

namespace App\Console\Commands;

use App\Models\Attendance;
use App\Models\Holiday;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class CheckUserAttendances extends Command
{
    protected $signature = 'attendances:check';

    public function handle()
    {
        $today = Carbon::today();
        $data = [];

        $users = User::with('shift')
            ->whereDoesntHave('attendances', function ($query) use ($today) {
                $query->whereDate('created_at', $today);
            })
            ->get();

        $holiday = Holiday::whereDate('date', $today)->first();

        foreach ($users as $user) {
            if ($today->isWeekend()) {
                $data[] = [
                    'id' => (string) Str::orderedUuid(),
                    'user_id' => $user->id,
                    'status' => 'weekend',
                    'created_at' => now(),
                ];
            } elseif ($holiday) {
                $data[] = [
                    'id' => (string) Str::orderedUuid(),
                    'user_id' => $user->id,
                    'status' => 'holiday',
                    'created_at' => now(),
                ];
            } elseif (now()->greaterThan($user->shift->end_at->addMinutes(30))) {
                $data[] = [
                    'id' => (string) Str::orderedUuid(),
                    'user_id' => $user->id,
                    'status' => 'absent',
                    'created_at' => now(),
                ];
            }
        }

        Attendance::insert($data);
        $this->info('Attendances checked successfully.');
    }
}
```

And then if we go down to this, finally in this Artisan command, I would change this line after `Attendance::insert()` because see what happens: you show the `$this->info()` that something is inserted before it is inserted! So what if this fails for whatever reason? So I would just change this here.

Okay, so these are obvious things that I just noticed within this Artisan command.

Now let's get to the main question: how to optimize that in terms of performance?

First, I would say something maybe a bit controversial, and we can argue in the comments and discuss with you, but I don't see anything necessarily bad in running one Artisan command every minute which runs two queries to the database. So two queries per minute is not a performance issue; in real projects, there are many more performance issues with pages and endpoints running every second with multiple queries. So this should be your focus in my opinion. I wouldn't refactor the architecture of this solution just to save two queries in the database; to me, it's totally okay to run this, especially if we optimize those two queries.

So the main two queries to the database, if we for now skip the `insert` part, which actually happens pretty rarely, but to select the data, we have two queries: this one select the users which don't have attendances records, and then select the holiday.

So let's focus on optimizing those two!

This one is a clear candidate for caching: the parameter for that query is just the date of today, so the result of that query changes only once per day. So we can totally replace that to `Cache::remember()`, or maybe even `rememberForever()`, with the key of the date. We have the key and then we have a callback function, and inside of that callback function we cut and paste this `return Holiday::whereDate('date', $today)->first();` query.

Now the key would be holiday for that date, so `is_holiday_` . `$today->toDateString()`, so it would run only once, the first time for that day, and then it would be always in the cache instead of the database:

```php
$holiday = Cache::remember('is_holiday_' . $today->toDateString(), now()->endOfDay(), function () use ($today) {
    return Holiday::whereDate('date', $today)->first();
});
```

Of course, it's only one way to name that cache, or maybe you could even store that in the config for upcoming months or pre-generate that somewhere, but my point is: this should not touch the database every time every minute!

And then we get to this query. I see two things to improve here:
First, we get the users, but what we really need is not the full `User` object. We return users with shift, with all of the columns of both tables, and if we scroll down, what we actually use from there: for each user we use only `user_id` from `users` table, and from `shift` we use only `end_at`, and that's it! So we need two columns from two tables, and not just querying everything.

And another thing: `whereDoesntHave()` is not the best in terms of performance. I have a separate video, and I will link that in the description below, why `whereDoesntHave()` is typically slower than doing `join` in the database with Query Builder.

So this I would change that query from Eloquent to Query Builder, filtering only those fields that we actually need, something like this:

```php
$users = DB::table('users')
    ->join('shifts', 'users.shift_id', '=', 'shifts.id')
    ->leftJoin('attendances', function ($join) use ($today) {
        $join->on('users.id', '=', 'attendances.user_id')
            ->whereDate('attendances.created_at', $today);
    })
    ->whereNull('attendances.id')
    ->select('users.id as user_id', 'shifts.end_at')
    ->get();
```

So I've tried to write that query in the background to save your time. And by the way, I haven't even run that project, so this may be with errors because I don't have the data in my database; I just have the code from the author. But it should be something like this. Again, if you see any errors or mistakes, put them in the comments! But the principle is that you don't use Eloquent with `whereDoesntHave()`; you use Query Builder, `select()` only the fields you need, and you use joins to have it all in one SQL query. Otherwise, `whereDoesntHave()` runs two SQL queries and scans all the table of attendances. In this case, we join the attendances, but we query only those records of users and have `attendance_id` of `null`.

I hope I'm right here; maybe it could be optimized as well, but my goal is for you to get the whole idea that we don't use Eloquent `whereDoesntHave()`, we use `join()` with Query Builder instead.

So I guess these are all my thoughts about this piece of code. If you have something to add to help the author, maybe you would do that differently, or maybe you encounter that specific issue of attendance every minute or shift for employees in your projects, shoot any advice in the comments below!

And as I often do at the end of the video, I remind you that you can also subscribe to premium membership of Laravel Daily: there's a new course released, silently released just last week, and I will talk about that in upcoming videos this week, so you can access that if you're a premium member, as well as premium tutorials which we'll keep releasing every week, and a lot of things are planned ahead!

That's it for this time, and see you guys in other videos!

---

## Database Seeding and Eloquent Performance Optimizations

Hello guys! Today we'll have another code review. It's not that much junior developer code review; it's well-written code, but the seeds can be optimized. The database seeds and Eloquent performance there could be optimized. The seeds take too long, and in this video I will show you how to optimize them to avoid additional queries to the database. So that's a lesson on both seeding and the database performance optimization in Eloquent.

The project itself is pretty simple: list of books. And if we take a look at the database schema, it's `books`, `authors` many-to-many relationship, `genres` many-to-many, and `reviews` with `hasMany`, and `users` who created that book. So pretty simple.

So this is how it looks in `DatabaseSeeder` class. What is happening here? We're seeding the genres, then there is a seed for image cleaning, then there is a factory for user, author, and then book factory, and for each of the books, genres and authors are randomly assigned. And then 1,000 book reviews randomly:

```php
<?php

namespace Database\Seeders;

use App\Models\Author;
use App\Models\Book;
use App\Models\Genre;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(GenreSeeder::class);
        $this->call(BookImagesCleaningSeeder::class);

        User::factory(10)->create();
        Author::factory(20)->create();

        Book::factory(100)->create()->each(function ($book) {
            $book->genres()->attach(Genre::inRandomOrder()->limit(rand(1, 3))->pluck('id'));
            $book->authors()->attach(Author::inRandomOrder()->limit(rand(1, 2))->pluck('id'));
        });

        Review::factory(1000)->create();
    }
}
```

I have a few suggestions. First, book images cleaning seeder—why it is needed? In book factory, there is a line that generates cover images, so actually generates the image and loads that into `images/books`. And every time the seed is run, probably that person, the developer, thought that we need to clean up the `images/books` folder to receive the new data. But any deleting in the seeds to me doesn't really make sense because it's even risky actually! What if you delete the, well, not the testing images, but normal images from `images/books`? So I would run that as a separate Artisan command before seeds when you're absolutely sure that you need to delete all those books, all those images. So that I wouldn't run in the seeds at all.

Then inconsistency: so for this we have a seeder class, and for everything else we have a factory. The reason for that is that this seeder has values not random, just genres like classic, epic, fable, and all of that, and all of those uses factories. But I would refactor that into: if we use seeders, then we use seeders. Like for example, `php artisan make:seeder UserSeeder`, and then move that line from user factory here into a seeder class `UserSeeder`, paste here. It will ask to use a model; okay, it adds model here, and then instead of user factory here, we just populate that array further: `GenreSeeder::class`, and then `UserSeeder::class`. And one by one, we just have call to seeder of each of the model:

```php
<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            GenreSeeder::class,
            UserSeeder::class,
            AuthorSeeder::class,
            BookSeeder::class,
            ReviewSeeder::class,
        ]);
    }
}
```

It is needed not just because I want to polish that class—no! If you run `php artisan migrate:fresh --seed`, look what happens: it migrates the database, and then it lists all the seeder with the time, how much time it took. So for those seeders that exist as a separate class, it gives the time. For everything else, it just shows "Seeding completed successfully", and we don't know how much time it took for authors and for the books.

And the time is really important; I will get to that in a minute. In this video we will measure the time and we will optimize this one. So we cannot measure if we don't have a separate seeder. So let me do that... Okay, done.

And now let's rerun that again: `php artisan migrate:fresh --seed`.

And now we see the time! So 3 milliseconds, 100, 100... So `BookSeeder` has 657 ms and `BookReviewSeeder` has 4 seconds. Let's see what that `BookReviewSeeder` has inside. It creates 1,000 book reviews, and let's see the factory of book review:

```php
<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ReviewFactory extends Factory
{
    public function definition(): array
    {
        return [
            'book_id' => Book::inRandomOrder()->first()->id,
            'user_id' => User::inRandomOrder()->first()->id,
            'review' => $this->faker->paragraph(),
            'rating' => $this->faker->numberBetween(1, 5),
        ];
    }
}
```

And there we go! For every book, we query all the users and only then takes the random user, then similar to books, all the books with random one, but taken from all the books from the database.

And in fact, we can change that to `BookSeeder`. In here you can see, so for every book they seed `genres` and `authors` (or genres and authors plural). So here we can also seed reviews without having factory and without querying the database each time. For that, we can do `Review::factory()->create()`, and then we can override whatever we want.

So how many reviews we want? Count of random, for example. So we have 1,000 reviews, so 100 books, so 10 reviews, but let's randomize it from 5 to 15 reviews for each of the books. And then in factory we can override as many fields as we want. So in factory, instead of `book_id` query, we remove that one and have `'book_id' => $book->id` because we already have that book in here, like this. Then `user_id` is still queried here; let's leave it for now and let's relaunch the seeds and see how much it affects the performance.

Or in fact, let's delete `BookReviewSeeder` from `DatabaseSeeder` first and then relaunch it... Okay, and how much is the `BookSeeder`? Remember, review seeder was 4 seconds, and now `BookSeeder` in total is 3.2 including the books! So it's already 1 second off optimization.

Now, what can we do with users? Let's remove it altogether. So for example, here, can we do something like `'user_id' => User::inRandomOrder()->first()->id`? If we do something like `User::inRandomOrder()->first()->id`, there is a thing `inRandomOrder()->first()->id` or something like this—it would work, and we can do that. In `ReviewFactory` we can remove `user_id`, and let's relaunch that and see if it's faster.

So it was 3.2, remember? Now it is 2 seconds, but the problem is that the user isn't actually randomized—it's randomized for that book! So in the database we have book reviews with the same `user_id` for `book_id` 1, the same `user_id` for `book_id` 2, and so on. So it's randomized, but not exactly correctly. If you want to leave it this way, then it's already good, but now let's try to transform it that each book review would have random user.

So first, let's query the users on top: `$users = User::all()`. So we will do the query only once and then we will work with Eloquent collection! So our callback function uses `$users`, and we have the `$users` collection inside of that function, and we don't need to query database for that.

And instead of having factory count, let's have `for` loop 1 to random of 5 to 15. Then we'll have factory create—so `Review::factory()->create()` like this. And `user_id` will be instead of `User::inRandomOrder()` will be `$users->random()->id`. I think that is the syntax, and `count` we delete that, and `BookReview` delete this.

Let's try to launch it: `php artisan migrate:fresh --seed`. I hope I didn't mess anything... 1.8! So it's roughly the same 2 seconds, and now let's see the database, refresh the data if the user is randomized—perfectly randomized! So this is a step further.

Now, have you noticed this? It's the same pattern, doing all the genres for each book and all the authors for each book. So for 100 books, there are 200 extra queries to the database! So let's extract that. `Genre::all()` should be on top: `$genres = Genre::all()`. And in here we take random from `$genres->random(rand(1, 3))->pluck('id')`, something like this. And actually let's skip the additional variable and let's do it like this. And we need to also pass `$genres` here, like this.

And same with authors: `$authors = Author::all()` is on top, like this. And then in here `$authors`, delete this, and then here, I think it is good, and also uses `$authors` here:

```php
<?php

namespace Database\Seeders;

use App\Models\Author;
use App\Models\Book;
use App\Models\Genre;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;

class BookSeeder extends Seeder
{
    public function run(): void
    {
        $users = User::all();
        $genres = Genre::all();
        $authors = Author::all();

        Book::factory(100)->create()->each(function ($book) use ($users, $genres, $authors) {
            $book->genres()->attach($genres->random(rand(1, 4))->pluck('id'));
            $book->authors()->attach($authors->random(rand(1, 2))->pluck('id'));

            $reviewsCount = rand(5, 15);
            for ($i = 0; $i < $reviewsCount; $i++) {
                Review::factory()->create([
                    'book_id' => $book->id,
                    'user_id' => $users->random()->id,
                ]);
            }
        });
    }
}
```

So we have three queries to the database, and then work with collections only in the factory for every book.

And now let's relaunch that again! Remember we had 1.8... 1.5!

So remember in the very beginning we had 4 seconds just for book reviews and also half a second for the books, and now it's down to 1.5 seconds. So this is how you can optimize factories and Eloquent queries to avoid too many queries to the database.

And I hope it was helpful! If you want to support me on my mission of code reviews and random Laravel tips, on the screen you see three products from myself and my team:

* My Laravel courses at [laraveldaily.teachable.com](https://laraveldaily.teachable.com)
* Our QuickAdminPanel generator for admin panels of Laravel at [quickadminpanel.com](https://www.google.com/search?q=https://quickadminpanel.com)
* Livewire Kit set of components at [livewirekit.com](https://livewirekit.com)

Check them out and see you guys in other videos!

---

---

## Refactoring a Trait: Early Returns, API Key Management, and Code Styling

Hello guys, luckily my voice is getting better compared to the last two videos so I can batch record more videos for you on YouTube. And topic of the day is this tweet with my reply on it. So basically the author received a code from a senior developer from someone who said that they had two senior positions, and the code is pretty bad. And the author in the original tweet blamed Laravel for allowing such mess, and I replied that is of course not a Laravel fault, but that is the code of particular person. So let's leave those debates aside and look at the exact code: what is actually wrong here and how it could be improved.

So I've reproduced that code locally in my PHPStorm, and step by step I will make it better. Maybe you will notice something else, you'll have more suggestions, then shoot them in the comments below.

So there's a function in a trait, probably being used in multiple controllers, for example `getPostalCodeDetailByPostalCode()` from Google Maps API. And the first obvious thing that the author of the tweet pointed out is the key: the key was hardcoded. So if I go back to the original tweet, this is blurred out, but the key was inside of the code. This is a very bad practice. So for example, instead of doing `'ABCDE'` here where that key belongs, it should be in `.env` file of each server. Because each server may have different API keys—for example, locally you want to add one account, on production another account, on staging another account like sandbox or something. So you should create a variable called, for example, `GOOGLE_MAPS_API_KEY` or something like that in your `.env`. You set that to real value, then you create the same thing without value in `.env.example`, so others, other developers, would know that it actually needs to exist, like in this case `OPENAI_API_KEY` from some other project here, so your key or something like that.

And then you use that API key, for example, in the trait or in controller wherever you need that. Instead of hardcoding here, you put in `config()` function of Laravel `services` file that already exists in Laravel, and then inside of that `services` config file you would create something like `google_maps` for example, and then `api_key`, something like that. I already have created it, but let me demonstrate: so if we open that file of services, it already contains a lot of external variables, these are by default from Laravel. So you need to add your own `google_maps`, and then whatever keys you need, for example `api_key`, which would be taken from that `.env` that we have just created with the same key name:

```php
<?php

return [

    // Other services...

    'google_maps' => [
        'api_key' => env('GOOGLE_MAPS_API_KEY'),
    ],

];
```

And here you may provide a default value if it doesn't exist. So this is how you should use API keys; at least that's how we were using it in a team for years already.

Now back to the main code: what can we improve here? The main problem with this code is a lot of nested `if` statements, which is hard to read. So let me try to understand: so if the response is successful, then we get the JSON, and if the response has `rows` and it's not empty and it has `elements`, then we search for destination addresses, and if at least one of them is within UK, then `$isInUk` variable `true`, which means we need to return that object with distance and duration. Otherwise, in all of those cases if something goes wrong, `throw new Exception('Postal code not valid')`, or if there's an error from Google API, there's another exception, and then there's general `try`/`catch`.

So that's how I understood the code, but this is massively too long, and it's not even about the length itself. So for example, if you see `throw new Exception`, is it easy to read which `if` statement does it belong to? So this, probably visually, this one. So in a minute I will refactor that into so-called early returns. But before we do that, let me point out the code styling thing. Time and time again while doing code reviews, I ask developers to provide better code styling for readability. So I added spaces here. If you compare that to the original code, as you can see, there are no spaces between `if` statements, brackets, `else`s, and `try`/`catch`, and stuff like that. And there's a saying: "you need to allow your code to breathe." That is both about vertical and horizontal spaces, like empty rows where needed. It is of course in the code styling rules of PSR. And look at this code, at my version with spaces—isn't it easier to read? And you can automate all of that with your IDE: for example, in PHPStorm there's `Cmd` + `Option` + `L` to reformat it according to PSR or whatever you want as your code style. Also on Laravel Daily we have a separate article, "Code Styling in Laravel: Common Mistakes", like unused imports, function visibility, useless `else` definition, and other, so I will link that article in the description below. This is also using Laravel Pint, so you can automate all of that to make your code readable in the first place.

Now let's get to those exceptions. So the first bad thing I noticed is this one: so there's a global `try`/`catch` for all of that function, which does what? If there is an exception, we just throw the same exception with the same message. I have only one question, really: the point of `try`/`catch` is not to just add that block and feel safe, you need to do something with that `catch`. And currently we're actually in progress of putting out the course about exceptions and various exceptions, how to catch them, how to create your own, and other similar topics, so this should be out in a week or so. But basically the idea is that either you throw another exception with a different message, or you log it somewhere, or you notify someone, basically do something. In this case, `try`/`catch` doesn't do anything, so we can safely remove it at all from the code. That would be our first optimization, and reformat it like this.

So one `if` is eliminated. Then others: so we have four `else` blocks with the same exception of "Postal code not valid". Why are they in the different `else` blocks? But before refactoring those, let's change `if`/`else` about Google API. So there is a concept called early returns, which makes your code maybe a bit longer, but much more readable. So basically you need to return the function result earlier than the main body of the function if something goes wrong. In case of some exception, invalid data, something is missing, you do: if something is wrong, then you return, that's it. That's the main concept. So then you have: if this, return that; if this, return that. Basically you start with bad case scenarios, and then otherwise... So you don't even need `else` in that case, otherwise the function is executed.

So in our case, we need to change that `if ($response->successful())` to `if (!$response->successful())`, then we return or throw exception, which will be the same as return in that case. So like that: so if response is not successful, we throw the exception, and then we don't need that `if` statement at all, and we eliminated another level of nested `if`s. Reformat it to the left. So basically our goal is to have left, shifting those `if`s until it becomes singular flow of code, partial by partial.

So we get the body, and then see those three `if`s, we can actually combine it into one pretty easily, but again with the opposite: so `if (!isset($json['rows']))` or `if (empty($json['rows']))` or `if (!isset($elements))`, then we do what? Correct, we return, we throw the exception, that same exception that is repeating all over here for `else` statements. And then we don't need those `else` statements anymore. So we delete this one, this one, and this one—three of them combined into one with one exception thrown in any of those three cases, and then to the left with another space. That's another example of allowing your code to breathe. So as you can see, space here, space here; this is not required, this is optional, but see how it's dividing the code into logical statements, logical operations.

And now the main thing: we're searching for UK in one of the addresses. I think what we can do is remove `$isInUk` variable altogether, because if we find at least one destination of UK, we can immediately return the result. So what if we have something like this? So we copy this part: so instead of setting `$isInUk = true`, we paste that, and then we don't need that variable at all. `throw new Exception` will be the last thing, we will get to that. Then we don't need that `$isInUk` variable upfront. And yeah, so if at least one contains UK, we return, and then that `foreach` loop would not continue, the function would be returned.

And also with `return`, it's a personal preference, but I would not put those temporary variables. They don't add too much clarity because they don't rename things: `elements`, `element`, `distance`, `distance`. So those variables are already clear to me, and that's why I would change that instead of `$distance` as a variable to paste here full value, `$element[0]['duration']['value']`. And of course instead of `$element[0]`, that should be this one. Also reformat that, so instead of `$element` like this, and the array should be on separate lines. Let me finish and I will comment it, and I'm a fan of adding comma in the last element of array. So now we don't need those at all.

Again, it's a personal preference, and you can see repeating parts here, but in this case adding those temporary variables do not add value to me. In some cases it does make sense for better readability if that variable name describes the value in a better way or really shorten the full operation; in this case I didn't see much value.

So what happens with the last exception then? If we find UK, then cool, we return the result. If we haven't found in all those `foreach` operations, then as a final result of that function, this would be exception because the function didn't reach the successful result:

```php
<?php

namespace App\Traits;

use Exception;
use Illuminate\Support\Facades\Http;

trait PostalCodeTrait
{
    public function getPostalCodeDetailByPostalCode(string $postalCode): array
    {
        $response = Http::get('https://maps.googleapis.com/maps/api/distancematrix/json', [
            'origins' => $postalCode,
            'destinations' => 'UK',
            'key' => config('services.google_maps.api_key'),
        ]);

        if (!$response->successful()) {
            throw new Exception('Google Maps API Error');
        }

        $json = $response->json();

        if (!isset($json['rows']) || empty($json['rows']) || !isset($json['rows'][0]['elements'])) {
            throw new Exception('Postal code not valid');
        }

        foreach ($json['destination_addresses'] as $index => $destinationAddress) {
            if (str_contains($destinationAddress, 'UK')) {
                $element = $json['rows'][0]['elements'][$index];

                return [
                    'distance' => $element['distance']['text'] ?? null,
                    'duration' => $element['duration']['text'] ?? null,
                ];
            }
        }

        throw new Exception('Postal code not valid');
    }
}
```

So now look at that code versus the original code in the tweet again. It's shorter, but in a way it is longer: so we added space here, space here, this is on separate lines, space here. So it's not about the shortness in terms of lines of code, but it's much more readable with early returns, with grouping the exceptions, with optimizing the variables. This code is much better to be consumed by other developers in the future.

So yeah, step-by-step refactoring. What do you think? Would you add something else here? Maybe I missed something? It's always fun to discuss with you in the comments below, especially in Laravel since it allows us to do many things in various different ways. But this example actually is not about Laravel, it's more about PHP and code logic in general. So let's discuss in the comments and see you guys in other videos!

---

---

## Dissecting a One-Liner: Actions, Collection Mapping, and DTOs

Hello guys, today I want to review or more or less explain a snippet of Laravel code which I saw in a tweet by Martin Joo, and there are a lot of things that we can learn from this one snippet. So step-by-step we'll dissect it and discuss: what is an action execute, what is a `map()` function for collections and how does it work, then what is `...` before the `$row`, then what is `SubscriberData::fromArray()`, and how does a collection with that specific structure work, and then another action execution. So here you can learn how a one-liner can be responsible for quite a lot of things. In this case, it's a console command—an Artisan command—to import subscribers from an Excel file or CSV file. I don't have that code or project launched locally, so I will just try to imitate that in my Artisan `tinker` and we'll discuss step-by-step. Let's go!

First, let's start with action. So what is an action? I have a separate video about that, but basically, a pretty popular concept these days in Laravel is to create a separate class responsible for one simple action. So, for example, `ReadCsvAction` is one action. All it does is read the CSV from a path and return the collection:

```php
<?php

namespace App\Actions;

use Illuminate\Support\Collection;

class ReadCsvAction
{
    public function execute(string $filePath): Collection
    {
        // Read the CSV and return a collection
        return collect([
            ['id' => 1, 'name' => 'John', 'tags' => 'php,laravel'],
            ['id' => 2, 'name' => 'Jane', 'tags' => 'javascript,vue'],
        ]);
    }
}
```

Inside of it, it can be using the Laravel Excel package or whatever package—you don't really care about that. Another way of doing that would be to create a service class specifically for reading the CSV, for example. But actions became pretty popular in Laravel, and I will link in the description below the video to learn more about actions.

Now, this action returns the collection, and then we `map()` through that collection, and after that `map()`, the result of that collection will be different. Now, what's inside of that `map()` function? It returns the array, the modified array. So before, it was the array of raw array items, and we need to add tags to that `$row`. Or in fact, we need to modify the tags to be some kind of a different value. In this case, we're filtering, we're transforming it back to an array. From what I understand, it's just filtering empty tags.

Now, let's discuss what is `...` here. In other words, it's called the splat operator (or argument unpacking / array unpacking) in PHP. It exists for a pretty long time, but I haven't seen it much used in the wild, and what it does is it unpacks the current array and adds more items to it. So in other words, it would be the same as `$row['tags'] = ...`. Let's take a look at an example. In my Artisan `tinker`, I've created a collection which should mimic something similar to the example, and this is how it looks like:

```php
<?php

$collection = collect([
    ['id' => 1, 'name' => 'John'],
    ['id' => 2, 'name' => 'Jane'],
]);

$result = $collection->map(function ($row) {
    return [
        ...$row,
        'tags' => ['laravel', 'php'],
    ];
});
```

And then we `map()` through that collection and try to add tags to the `$row`. The result is this. So the original array was `id` and `name`, and `tags` are added as the third element. Keep in mind that this operator works only in PHP 8.1 for string-keyed arrays. If you launch that in earlier versions, you likely get an "Array cannot unpack array with keys being strings" error—so `id` and `name`. Before PHP 8.1, that `...` operator works only with arrays without keys. Just out of curiosity, has any of you used that `...` operator in your projects? Share in the comments!

Now let's move on to other stuff. What else do we have here? So we have three `map()` calls in a row. So we `map()` through that collection with one tags operator, then the same thing with another function related to tags, which I guess would return tag IDs or something. So `self::getOrCreateTags()` would be an internal function inside of the same class. Should be a static function because it's called via `self::`. I'm not sure actually if I would do that static unless it is used elsewhere. I would probably get that as a private function and call `$this->getOrCreateTags()`, but I don't have enough information to comment on that properly in this project.

So by the end of those two `map()` calls, we have a collection with rows with tags, and then the third `map()` is actually interesting. `SubscriberData` is a Data Transfer Object (DTO), and this whole Twitter thread by Martin is around DTOs. So if I scroll up, this is the first class. So there's a class `SubscriberData` which defines what data can be inside of that object. A typical example would be importing CSVs, which may have various results—an unstructured array without any validation—and you need to transform that into some kind of strict, validated object. So that's where you would use Data Transfer Objects, and the properties of that object would be exactly `$id`, `$email`, `$firstName`, `$lastName`, and stuff like that.

So in another tweet, you define how each of those are defined. So this is where you get `fromArray()`, and this is where you call `SubscriberData::fromArray()` in that chain:

```php
<?php

namespace App\DataTransferObjects;

class SubscriberData
{
    public function __construct(
        public string $email,
        public string $firstName,
        public string $lastName,
        public array $tags = [],
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            email: $data['email'],
            firstName: $data['first_name'],
            lastName: $data['last_name'],
            tags: $data['tags'] ?? [],
        );
    }
}
```

So we're returned to the original chain. You `map()` through all the collection and you return `SubscriberData` objects from `SubscriberData::fromArray()`, which means by the end of this, it will be a collection of `SubscriberData` objects and not arrays anymore, which means more structured. And then you can pass that structured object to your other functions, other services, other actions, or whatever.

And this is exactly what happens here. The `filter()` collection function goes through each of the elements of that collection, which is now structured `SubscriberData`, and checks if the subscriber exists in the database already:

```php
<?php

use App\DataTransferObjects\SubscriberData;
use App\Models\Subscriber;

$subscribers = $collection->filter(function (SubscriberData $data) {
    return ! Subscriber::where('email', $data->email)->exists();
});
```

`Subscriber` is probably an Eloquent model—I'm guessing here—and `$data->email` is already a part of that structure of `SubscriberData` instead of having that as an `array`. So by that time, we have only non-existing subscribers, and then finally we go through each of those elements. So again, another `map()` or `each()` and another action called, executing the action of creating the subscriber in the database:

```php
<?php

use App\Actions\CreateSubscriberAction;
use App\DataTransferObjects\SubscriberData;

$importedCount = $subscribers->map(function (SubscriberData $data) use ($createSubscriberAction) {
    return $createSubscriberAction->execute($data);
})->count();
```

Maybe in that action there's more logic than just `Subscriber::create()` or `insert()`. So that's another case of using actions, and then finally the result of that is `count()`, which returns the actual number of how many subscribers were imported.

So what do you think about this whole structure? I started kind of liking doing the mini-reviews or kind of reaction videos almost to other people's code if it contains an interesting example. So I'll probably continue doing that on this channel. And if you want more examples of Laravel code, in 2021 I've created or compiled a lot of Laravel examples at `laravelexamples.com`, divided by tag of using some packages or collection methods, including design patterns or Laravel features. So, for example, `map` is one of the tags, and you can see how `map` is used, for example, in dashboard Spatie BE with a specific file and specific example. So here's `filter` and here's `map`, and you can go to the actual repository to see the full example. So a lot of examples here for free—you don't need to log in to anywhere. Currently it contains 95 open-source projects, so you can check that out.

That's it for this time, and see you guys in other videos!

---
