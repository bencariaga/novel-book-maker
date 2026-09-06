# Application Structure Patterns

Hello guys! In this video, I want to show you three ways how to send a welcome email after a new user is registered in your Laravel application, like this one on the screen. So if you want to welcome someone with a simple email, I will show you three ways how to do that. And in fact, this video will be applicable to anything that you want to do after a user is registered—send the email, assign something, create something, something like that.

Let me show you the code. So if you are using something like `laravel/ui`, or if you are on Laravel 6 and 7, this is the default register form. Or it may be with a different design if you changed it, but in reality, you should have `RegisterController`. So `app/Http/Controllers/Auth/RegisterController.php`, and at the bottom, there is a function called `create()`, which is actually responsible for creating users.

So I have created an email notification already with `php artisan make:notification WelcomeEmailNotification`, like this one:

```bash
php artisan make:notification WelcomeEmailNotification

```

And that welcome email notification is here, and I've changed a few words to mail: "Welcome to our project" and this. But it's a typical simple email notification:

```php
<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WelcomeEmailNotification extends Notification
{
    use Queueable;

    public function __construct()
    {
        //
    }

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Welcome to our project!')
            ->line('Thank you for registering with us.');
    }
}

```

And how to call that from `RegisterController`?

So the first way to send the welcome email is directly from the place where you register the user. With `laravel/ui`, it's `RegisterController`'s `create()` method, which needs to return the `$user`. So let me assign that `$user` to a variable. We still return it, so `return $user;`, but in between, we can do whatever with that `$user`. So in our case:

```php
<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\WelcomeEmailNotification;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class RegisterController extends Controller
{
    protected function create(array $data)
    {
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);

        $user->notify(new WelcomeEmailNotification());

        return $user;
    }
}

```

`$user->notify(new WelcomeEmailNotification());`, and that's it! And a new user registration—let's actually test it. Fake Filler Chrome extension, register, a few seconds to send the email, and in my Mailtrap, I should see a new welcome email notification. So that works! You can send the email or do whatever with that `$user`—assign something immediately after you create it in `RegisterController`. Just don't forget to return that `$user`.

And if you are using Laravel 8 or Laravel Jetstream, it's a pretty similar thing, just in a different file. I've opened it on GitHub—it should be `app/Actions/Fortify/CreateNewUser.php`. If you scroll down that file, you see almost the same thing: so it creates the user and returns it. So you need to also assign it to a variable, and you can send a notification here:

```php
<?php

namespace App\Actions\Fortify;

use App\Models\User;
use App\Notifications\WelcomeEmailNotification;
use Illuminate\Support\Facades\Hash;

class CreateNewUser
{
    public function create(array $input): User
    {
        $user = User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => Hash::make($input['password']),
        ]);

        $user->notify(new WelcomeEmailNotification());

        return $user;
    }
}

```

Generally, the first way to notify is wherever you create the user, you send a notification.

Second way is with Observers. So I have opened the documentation of Laravel. Observer is a class that would observe on any changes of the model: `created` record, `updated` record, or `deleted` record. And in our case, we need to observe the `created` user. So if you want to send a notification email from all the places where user could be created—whether it's admin created a user, teammate created a user, or they register themselves—so observer will fire no matter where that comes from.

And let's create that observer. Let me copy and paste:

```bash
php artisan make:observer UserObserver --model=User

```

And this is exactly what we need, model `User`. So we attach observer to the model. Paste here. Created successfully! `UserObserver` should have been created. So methods `created()`, `updated()`, `deleted()`, and `restored()`, and all of that. And we care only about `created()`, and we have a `$user` here. So what do we do here?

```php
<?php

namespace App\Observers;

use App\Models\User;
use App\Notifications\WelcomeEmailNotification;

class UserObserver
{
    public function created(User $user): void
    {
        $user->notify(new WelcomeEmailNotification());
    }
}

```

`$user->notify(new WelcomeEmailNotification());`—same thing! So let's revert the change here like this. We don't need those anymore, and we will test it.

So we have observer, which has `created()`, which sends the notification. The only thing left—we need to register that observer in `AppServiceProvider` in `boot()` method like this:

```php
<?php

namespace App\Providers;

use App\Models\User;
use App\Observers\UserObserver;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        User::observe(UserObserver::class);
    }
}

```

So `AppServiceProvider`, in `boot()`, we register model, so `User` to `UserObserver::class`. PhpStorm will auto-complete the `use` here on the top.

And let's try it out! Let's register again. Log out, register, Fake Filler Chrome extension, register... and do we have an email? Oh, I know! I've made the silly mistake that I told you not to make in `RegisterController`! See what I've forgotten? `return`! So I need to return that `$user`. Since that function doesn't return anything, it throws an error on login because there's nothing to log in, no `$user`, right?

So let's try again. Register with another user, and that should work. Yep, I'm logged in! And in fact, there should be two emails. So that email was sent successfully because the user was created, but not logged in successfully. So email notification and successful email notification.

I intentionally don't cut the errors, and the mistakes, and the bugs, because that may help if you encounter the same bug, and also that shows that I'm a human being, too! That I make mistakes quite often, but I'm pretty quick to fix them and to identify where they come from. But that comes from experience, actually—you've seen that error before, and you know exactly where to find it. So as I often say, if you want to become a better developer, just code a lot! You will encounter a lot of situations, and you will be quicker to fix them.

Okay, back to our own situation, enough philosophy!

So we covered the second way, observers. But that may not be exactly what you want. So, for example, you want to send that email on registration and whenever teammate create the user, but not when admin creates the user. So then observer doesn't fit, because it fires every time. And you could potentially write a notification in here in `RegisterController`, or in some `UserController` where the user is created, but maybe a more elegant way that comes directly from Laravel default is events and listeners.

So in the `RegisterController` of `laravel/ui` or Laravel 7, you would see that it is powered by a trait called `RegistersUsers`, and inside that trait, there is a logic of all the registration, or most of it. And this is the `public function register()` which calls the function `create()` from the request, and then see what happens:

```php
event(new Registered($user = $this->create($request->all())));

```

Inside of Laravel auth function, there is event called `Registered`, and Laravel itself fires that event with a parameter of `$user`. And then there should be a listener class that listens for that event and does something.

And this is also already implemented if you go to `EventServiceProvider` in Laravel `app/Providers/EventServiceProvider.php`. There is an array of what classes should listen for which classes. So this array contains `$listen` events listener classes, and by default in Laravel—this is the code not written by me—by default, there is already `Registered` event class listened by `SendEmailVerificationNotification`:

```php
<?php

namespace App\Providers;

use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    protected $listen = [
        Registered::class => [
            SendEmailVerificationNotification::class,
        ],
    ];
}

```

If we click that and go there, it's a listener that inside of it fires the email verification notification if the user is with enabled verification of email. So that function is from Laravel internals—I think it was introduced in Laravel 6.2 or something.

But in the `EventServiceProvider`, you may add more listeners. So the same event is fired—all you need to do is to create that listener. So you do:

```bash
php artisan make:listener WelcomeEmailListener

```

`welcome email listener` for example. And we just add it here, `WelcomeEmailListener::class`:

```php
<?php

namespace App\Providers;

use App\Listeners\WelcomeEmailListener;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    protected $listen = [
        Registered::class => [
            SendEmailVerificationNotification::class,
            WelcomeEmailListener::class,
        ],
    ];
}

```

And inside of that listener, we have `handle(Registered $event)`. And somehow we need to have a `$user` here. Let's take a look how this is implemented. So `$event->user`. Let's copy that here to `Registered` event `Registered`:

```php
<?php

namespace App\Listeners;

use App\Notifications\WelcomeEmailNotification;
use Illuminate\Auth\Events\Registered;

class WelcomeEmailListener
{
    public function handle(Registered $event): void
    {
        $event->user->notify(new WelcomeEmailNotification());
    }
}

```

I will try to auto-complete that `Registered` event, and then we have `$event->user`, and then we can fire notification: `$event->user->notify(new WelcomeEmailNotification());`.

So that will be fired whenever the `Registered` event is fired. So in here, wherever else you want that email to be fired, you just create—for example, I will just copy and paste it somewhere, `LoginController` or whatever, `public function something()`—you just fire the event of `Registered` with `$user` as a parameter:

```php
event(new Registered($user));

```

So you create that `$user` wherever, and this is how you fire that event. And that event would be listened by `WelcomeEmailListener` and send a notification.

Let's try it out! Let's remove the observer. So in `AppServiceProvider`, let's comment out that observer, and let's register again. Okay, registration, Fake Filler, and let's see if we have an email. And we have an email a few seconds ago, which means that it comes from the listener!

And by the way, that event and listener logic is not only in `laravel/ui`, it's in core Laravel. Even if you use Jetstream or Fortify, there's still an `EventServiceProvider` that has that `protected $listen` with `Registered::class` and events. So the same logic I've showed with events and listeners, it comes from the core Laravel, whichever version you use.

So I hope it was helpful! If you want to receive more videos on Laravel, subscribe to the channel. And also, you may support my channel financially by doing one of two things: using our Laravel QuickAdminPanel or enroll in one of my Laravel courses. Currently I have 12, and this October I've celebrated a milestone—not sure when you're watching this video, but in October 2020 a record $3.5k revenue. That's pre-taxes, so in fact I will probably earn something like $2,000 or $2.point something, but still, it could be a full-time income already! So if you want to support me with that, and then I will have more time to shoot free videos on YouTube, choose one of the courses on Teachable, and see you guys in other videos!

---

Where should you store the set of validation rules in Laravel? Do you validate in controller, in form request? If it's form request, should it be same or different for create and update form? What-if validation rules are almost the same for create and update, can we reuse that? Let's talk about all that in this video with an example of user form, partly generated by our QuickAdminPanel. So if you want to generate such admin panel, use quickadminpanel.com, but now let me show you the code.

So user form is processed by `store()` method of `UserController`, and as the first example, I've been performing the validation directly in controller. So first, I'm checking for the gate if that person has a permission for `user_create`, and I have that as a gate created elsewhere. And then we do `$request->validate()`, and in my case, it's an array of rules. So every rule has an array, so you probably—you can simplify that to just `'name' => 'required'` like this, but this is how our QuickAdminPanel generate the rules—there are always an array, so it would be easier to add or remove more rules in the future. So roll back.

And then in the update, a bit below, `update()`, it's pretty similar. We're doing `$request->validate()`, but with a little different set of rules. What is different? Password is not required for the update, so field `password` isn't present, and then this rule `Rule::unique('users')->ignore($user->id)` except for the current user ID, so we can reuse the same email as current ID:

```php
<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function store(Request $request)
    {
        Gate::authorize('user_create');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        User::create($validated);

        return redirect()->route('users.index');
    }

    public function update(Request $request, User $user)
    {
        Gate::authorize('user_edit');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
        ]);

        $user->update($validated);

        return redirect()->route('users.index');
    }
}

```

So this is one way of doing that: put that all in controller, all the rules as array or string, whatever you prefer, but in controller. But in my opinion, controllers are not the best place to put in validations, and according to the theory, controllers should be as short as possible, and all the logic should be elsewhere. So that's why, long time ago, form requests were created—FormRequest classes.

And I've created the classes `StoreUserRequest` and `UpdateUserRequest`, separate classes, and copied those rules to here. So `authorize()` is responsible for allowing the gate, so same gate allows `user_create`. It is the same as `abort_if(Gate::denies())`, so it's even shorter. And `$request->validate()` becomes the array of rules:

```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('user_create');
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:8'],
        ];
    }
}

```

So now we can remove—totally remove that part of the code in controller. Totally remove that, and instead of `Request`, we should use `StoreUserRequest`. So that's much shorter, right, in the controller? So you know that request is responsible for the validation, and you can find the rules in the request.

And identical `UpdateUserRequest`—different permission for `user_edit`, but same logic, and different rule here, and no password here, same as in the controller. Just copy it here:

```php
<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('user_edit');
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($this->user->id)],
        ];
    }
}

```

And also in the controller, we can remove all of that big piece of code and, instead of `Request`, `UpdateUserRequest`:

```php
<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;

class UserController extends Controller
{
    public function store(StoreUserRequest $request)
    {
        User::create($request->validated());

        return redirect()->route('users.index');
    }

    public function update(UpdateUserRequest $request, User $user)
    {
        $user->update($request->validated());

        return redirect()->route('users.index');
    }
}

```

So this is step one: a better way from controllers to form requests.

And now let's try to combine those rules, because `StoreUserRequest` and `UpdateUserRequest` are pretty similar—only like twenty percent of them are different. Wouldn't it be cool to store those rules somewhere in some file as an array, and then change them, only change that part that we actually need for specific requests?

And the way how people do that, I've seen people do that, is store them in the model. In the model here, `app/Models/User.php` model, you create a constant called `VALIDATION_RULES` or whatever, and copy the minimum rules which are applicable to both store and update. So in our case, no password required, and `unique:users` is the simple version of that:

```php
<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    public const VALIDATION_RULES = [
        'name' => ['required', 'string', 'max:255'],
        'email' => ['required', 'string', 'email', 'max:255'],
    ];
}

```

And then in `StoreUserRequest`, you can do this: so `rules()` become `User::VALIDATION_RULES` constant plus `password` required. It's just array plus array, it's a PHP operation of concatenation of two arrays:

```php
<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('user_create');
    }

    public function rules(): array
    {
        return User::VALIDATION_RULES + [
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:8'],
        ];
    }
}

```

And in `UpdateUserRequest`, it's really similar. We take the validation rule, we override one of the rules—in our case, it's `email` one. It's a bit more complicated, but still form requests become more simple, and array of rules is set in the `User` model:

```php
<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('user_edit');
    }

    public function rules(): array
    {
        return User::VALIDATION_RULES + [
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($this->user->id)],
        ];
    }
}

```

I'm not saying it's the best way, but it's another way how to do that if you like those rules to be stored in the model—do that.

And final step, what we can do to reuse `StoreUserRequest` and `UpdateUserRequest` and have one class for form requests for `User` model? How can we check in the request class whether it's store or update? In fact, we can. It looks something like this: so in `UserRequest`, we take the original validation rules, and then we can check `isMethod()` or `$this->getMethod()`—for store operation, the method is `POST`, for update operation, the method is `PUT`. So that's how we can define whether it's creating a user or updating the user, and according to that, we can set rules here, additional rules or here:

```php
<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->isMethod('POST') 
            ? Gate::allows('user_create') 
            : Gate::allows('user_edit');
    }

    public function rules(): array
    {
        $rules = User::VALIDATION_RULES;

        if ($this->isMethod('POST')) {
            $rules['email'] = ['required', 'string', 'email', 'max:255', 'unique:users'];
            $rules['password'] = ['required', 'string', 'min:8'];
        } else {
            $rules['email'] = ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($this->user->id)];
        }

        return $rules;
    }
}

```

And then in the controller, we can totally remove `UpdateUserRequest` and reuse `UserRequest` even in the `update()` method, and `UpdateUserRequest`—we can totally delete that file:

```php
<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserRequest;
use App\Models\User;

class UserController extends Controller
{
    public function store(UserRequest $request)
    {
        User::create($request->validated());

        return redirect()->route('users.index');
    }

    public function update(UserRequest $request, User $user)
    {
        $user->update($request->validated());

        return redirect()->route('users.index');
    }
}

```

So this is another way to have one form request class for all your actions and do some `if` statement magic to change some parts of the rules according to the request.

And now I will repeat: there is no one correct way here, it's whatever you prefer, whatever you're comfortable with. If you are working in a team, think about how other developers would think—where would they search for the rules? In form request, in validation in controller, or in the model? They are all valid ways.

Personally, what I would prefer is to not store in the controller, so controllers should be as short as possible. And in fact, I have a separate video on that—pretty popular video on my YouTube channel—how to refactor controller method to be as short as possible and move the logic to various classes and various constructions in Laravel project. So you can watch that, the link is in the top left corner.

And if you want to discuss where to store the rules, shoot in the comments and let's discuss, and see you guys in another video!

---

Hello guys! Today we will be talking about static pages in your website—so something like "About Us", "Contact", "Terms and Conditions", and stuff like that. And I will show you a few ways how to structure them: a typical way that I see people do that, then a shorter way, and an even shorter way.

So in the code, you probably have something like this in the routes. You have three routes in our case—three routes, maybe more—so `about`, `contact`, and `terms`. And probably it should be in somewhere in some controller for static pages, which is `PageController`, and every URL has its own method like `about()`, `contact()`, and `terms()`:

```php
<?php

use App\Http\Controllers\PageController;
use Illuminate\Support\Facades\Route;

Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/contact', [PageController::class, 'contact'])->name('contact');
Route::get('/terms', [PageController::class, 'terms'])->name('terms');

```

And controller will probably look something like that: `about()`, `contact()`, and `terms()`, and maybe some additional logic inside of that. For example, we are passing `$metaTitle`, which then goes to the title for SEO purposes:

```php
<?php

namespace App\Http\Controllers;

class PageController extends Controller
{
    public function about()
    {
        $metaTitle = 'About Us';

        return view('pages.about', compact('metaTitle'));
    }

    public function contact()
    {
        $metaTitle = 'Contact Us';

        return view('pages.contact', compact('metaTitle'));
    }

    public function terms()
    {
        $metaTitle = 'Terms and Conditions';

        return view('pages.terms', compact('metaTitle'));
    }
}

```

And then every page has its own Blade file with a really similar structure, extending the same layout and then having title and the text: `about`, `contact`, and `terms`. They are really similar. And then that `$metaTitle` thing I was talking about, it goes on the top of HTML title and will show that `$metaTitle` or use the default `config('app.name')`:

```blade
<title>{{ $metaTitle ?? config('app.name') }}</title>

```

And then if you specify route names here, then you can call all those links in `app.blade.php` on the top with this `route('about')`, `route('contact')`, `route('terms')`:

```blade
<a href="{{ route('about') }}">About</a>
<a href="{{ route('contact') }}">Contact</a>
<a href="{{ route('terms') }}">Terms</a>

```

And everything is working here! But I feel it could be much more elegant. So I feel that could be one-liner here, and I feel it could be one method here in controller. So when we add a fourth page or a fifth page, it could be easier, and we wouldn't have to create new methods, new routes, and all of that.

So first thing is, you can skip the controller! If you don't have any parameter to pass to your view, you can just go `Route::view('/about', 'pages.about');`:

```php
<?php

use Illuminate\Support\Facades\Route;

Route::view('/about', 'pages.about')->name('about');

```

Specify that, you immediately comment that one out, and also we need to pass the same name. We refresh our page, and "About" page is still working! So that's a shorter way if you don't have any logic in the controller.

But if you do, let's try to come up with one route for all of that, and we go `Route::get('/{page}', PageController::class)`—and there is some variable magic involved here. First, this route should be the last in the whole list, so in the whole `routes/web.php` file, it's kind of a fallback for any URLs that weren't mentioned previously.

Next thing, we don't mention any method here. So how does Laravel know which method to go with? And there is a thing called invokable controllers, or single action controllers as they're sometimes called. So instead of all of these methods, we will write our own function—could be `__invoke()`. It's similar to having a Job with method `handle()`. So method `__invoke()` in the controller means that that controller has only one method, and we go `return view('pages.' . $request->segment(1));`. How do we know this one—is it `about`, is it `contact`, is it `terms`? We go `$request->segment(1)`, that is the first part of the URL, the first after slash `/`:

```php
<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class PageController extends Controller
{
    public function __invoke(Request $request)
    {
        return view('pages.' . $request->segment(1));
    }
}

```

To try it out, we comment out these URLs. Also, we need to comment out the links for now. We will get to them because, for now, we don't have that `route('about')`, so this thing will be changed. But the page itself is working! So `/about` is working, and it will go to `/contact`—it is also working—and we go to `/terms`—working! So our first goal is accomplished: we have one route instead of three.

Now, how do we make those links working? Because every route had a name for us, right? So we do `->name('page')`, and then we can comment them in and do `route('page', 'about')`, `route('page', 'contact')`, and `route('page', 'terms')`:

```blade
<a href="{{ route('page', 'about') }}">About</a>
<a href="{{ route('page', 'contact') }}">Contact</a>
<a href="{{ route('page', 'terms') }}">Terms</a>

```

So `page` is the route name, and `about`, `contact`, and `terms` is this one, this variable. Let's refresh our page, and we have three things back in the header: "About", "Contact", and "Terms". Click around, everything is working!

A few more things: that `__invoke()` method can also have a parameter, so we can pass that `$page` as a parameter, and we don't need that `$request`. So that `$page` comes from this one, from this variable:

```php
<?php

namespace App\Http\Controllers;

class PageController extends Controller
{
    public function __invoke(string $page)
    {
        return view('pages.' . $page);
    }
}

```

Next, how do we ensure that someone doesn't enter something outside of those three? Currently, our route accepts anything. So if I go to URL and enter `terms2`, I would get an error that view isn't found, which is correct, but how do we handle that and how do we not allow someone to enter anything? And we can do `where()` statement in routes:

```php
<?php

use App\Http\Controllers\PageController;
use Illuminate\Support\Facades\Route;

Route::get('/{page}', PageController::class)
    ->where('page', 'about|contact|terms')
    ->name('page');

```

So we can go `where('page', 'about|contact|terms')`, where `page` is this variable and may have some value, and that value is a regular expression. Let's make it more readable and go `about|contact|terms`. We save, and if we go to `terms2`, it shows 404 as it should do, while our `terms` is still working! So next time, if you add a fourth page, you would have to add that here.

And final thing: how do we handle `$metaTitle`? Currently it's "About Us", it's a static thing. So we can, of course, do `if ($page == 'something')` or `switch case`, but it's not that pretty in my opinion. It would be more pretty to load those from somewhere, from some configuration or some `.env` or something like that. And one way of doing that is translations! Translations are automatically parsed by Laravel, so why not use that?

And I've prepared a file `resources/lang/en.json` with those variables, those conditions:

```json
{
    "meta_title_about": "About Us",
    "meta_title_contact": "Contact Us",
    "meta_title_terms": "Terms and Conditions"
}

```

So if we have `meta_title_something`, then we'll load that. So we load `$metaTitle` would be a variable. `$metaTitle` would be `__('meta_title_' . $page)`, which is how you call those translations:

```php
<?php

namespace App\Http\Controllers;

class PageController extends Controller
{
    public function __invoke(string $page)
    {
        $metaTitle = __('meta_title_' . $page);

        if ($metaTitle === 'meta_title_' . $page) {
            $metaTitle = null;
        }

        return view('pages.' . $page, compact('metaTitle'));
    }
}

```

And the way it works is, it will find a translation here, but if it doesn't find anything, then it will return the same string. So we need to check if `$metaTitle` equals the same thing, then we set that to `null`. `$metaTitle` will be `null`, and then we pass that as a parameter.

And let's check that! I will open the view source, and let's check the title: "Terms and Conditions"—correct! But if we remove that from the translations, if for example `terms` will not be present, then it will fall back to Laravel, because in the `app.blade.php` file—I will remind you—we have this: if `$metaTitle` is set to something, it will be shown, but if it's `null`, then we go back to the config.

So that's it! Quite a few new things you probably have learned or practiced: invokable controllers, route `where()` conditions, translations, and just generally structure in the Laravel project.

Speaking about structuring Laravel project, I have a special course which is not exactly about routing, but about a lot of things how to structure a big Laravel project. And it's one of my most popular courses on Teachable, so you can check that out—the link is on the screen! Also subscribe to the channel, and see you guys in other videos!

---

In this lesson, I want to show you one package that may help you structure your Laravel applications in a modular way. So there is a package by Nicolas Widart, author of Asgard CMS, where he uses that package to make a modular structure. And the package is pretty portable, two thousand stars and a few years old already, so it has versions and it has followers.

And how does it all work? It basically offers you to structure your application in a `Modules` folder, and every subfolder is some kind of a module. So, for example, you have a blog as a separate module, or a shop for a separate module. In my case, I tried it with the module `FAQ`. I thought it's a pretty good example because I think it is kind of a separate thing that you could work on whatever project you have. You may have like terms and conditions, FAQ page, and then if a new developer starts with your team, who could work only on FAQ module structure, and he would know where to find the stuff.

Now, how does it all work? Installation of a package is pretty simple: you just install the package, you publish the vendor, and then—that's an important thing—you edit your `composer.json` `psr-4` to have `Modules\` folder or to load it, and then don't forget to run `composer dump-autoload` afterwards. And I've done it already, and I will show you the whole thing how it's being done.

So this is where it starts: `composer require`, `artisan vendor:publish`, `composer dump-autoload`, and that's it.

```json
{
    "autoload": {
        "psr-4": {
            "App\\": "app/",
            "Modules\\": "Modules/"
        }
    }
}

```

And then you can make a new module by running artisan command `php artisan module:make FAQ`. I called it `FAQ`, and it creates a folder in `Modules` subfolder called `FAQ` for the module name. And then the structure of a module is also generated for you automatically—the folders—and it's really, really similar to a typical Laravel project, like you would create a new Laravel project. So it's a mini Laravel project inside of your main project, and it's really convenient. The structure is really familiar: controllers, config, middleware, routes, database, migrations, seeders—everything is inside of it, it's just separated into your `Modules/FAQ` folder.

Now, after creating the module, I have created the structure for the module. These—this is the list of files. So I start with models, and my module will consist of two models. I've messed up with syntax a little, but then it succeeded. So there are separate artisan commands to generate something inside of the module:

```bash
php artisan module:make-model FAQCategory FAQ
php artisan module:make-model FAQQuestion FAQ

```

And then it generates these files. For some reason, Nicolas, the author, called it `Entities`, so it's not `Models` or it's not inside of an `app` folder, it's `Entities`. But inside of it, it's a general Laravel Eloquent model, so nothing really new here, it's really familiar. So I have created a model `Category` with questions, with relationships:

```php
<?php

namespace Modules\FAQ\Entities;

use Illuminate\Database\Eloquent\Model;

class FAQCategory extends Model
{
    protected $fillable = ['name'];

    public function questions()
    {
        return $this->hasMany(FAQQuestion::class);
    }
}

```

And then `FAQQuestion` model with, again, a relationship back to `belongsTo` category:

```php
<?php

namespace Modules\FAQ\Entities;

use Illuminate\Database\Eloquent\Model;

class FAQQuestion extends Model
{
    protected $fillable = ['f_a_q_category_id', 'question', 'answer'];

    public function category()
    {
        return $this->belongsTo(FAQCategory::class);
    }
}

```

After models made the migrations for them, for both. So `make-migration`, and all artisan commands require a parameter what model, what module to stick that in. And migrations are also familiar things, so database migrations, two files, and the same good old Laravel syntax: so just fields, foreign keys, timestamps, and everything. Meaning so you do migrations.

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('f_a_q_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('f_a_q_category_id')->constrained();
            $table->text('question');
            $table->text('answer');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('f_a_q_questions');
    }
};

```

Then I tried to make a controller, but the system told me that the controller already exists when I went to that `Modules/FAQ/Http/Controllers`, and this was pre-generated for me except for this one. So this was the line I've added, so this was pre-generated for me like that, it was like that by default. So it generates a general resource-like controller with `faq.index` as a view. And then that, you notice that it's prefixed with namespace, so it also generates `Resources/views/index.blade.php`, and that `index` extends also namespaced, I think, `faq::layouts.master`. So if you want to change anything master, you have for general controller in `index`, you do whatever you want.

And then I try—started to fill in the content of `FAQController`, getting all the categories with questions, passing it into the view, and then doing `@foreach` magic to show that FAQ. And I'll show you how it works actually. So this is the final result page `/faq`, which I didn't actually build myself. It also comes with routes which are automatic, so `routes/web.php`. This was generated, so prefix `faq` and main page. So this was also generated, the page just works.

```php
<?php

namespace Modules\FAQ\Http\Controllers;

use Illuminate\Routing\Controller;
use Modules\FAQ\Entities\FAQCategory;

class FAQController extends Controller
{
    public function index()
    {
        $categories = FAQCategory::with('questions')->get();

        return view('faq::index', compact('categories'));
    }
}

```

What I've done also is seeders. So seeders can be also generated here: `module:make-seed`. And then you end up with database seeds files. So the main is `FAQDatabaseSeeder`. And that I've created a separate class seed, `FAQQuestionsTableSeeder`, with some dummy questions—well, some I done, it's pretty real, it's pretty real info and real-life examples, just seed up the data.

```php
<?php

namespace Modules\FAQ\Database\Seeders;

use Illuminate\Database\Seeder;

class FAQDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(FAQQuestionsTableSeeder::class);
    }
}

```

And then what I've done a little differently, I've published the migration. So you can publish some stuff from your module, I think it's config, right? I'll find it actually. Artisan commands are some commands: `module:publish-migration`, `module:publish-config`, and `module:publish-translation`. So in my case, I need to publish migrations on top of the existing ones previously, so it copied the migration files. And then I was able to run `php artisan migrate` like it was in the main project, with two tables then created.

And then I needed to run `module:seed`, but not `db:seed`, not the name. So seeds weren't published, I just run—ran `php artisan module:seed FAQ`, and that's it basically.

That's a simple module `FAQ` which contains almost typical Laravel structure and could help you to structure your project in a modular way. So in addition to FAQ, I would, as I said, I would be able to create module `Shop`, for example, or `Blog`, or whatever else you want. And then people who work with FAQ module, for example, they encounter a bug or something, they know exactly where to find all the structures for that exact module.

---

Hello guys! This video will be about Blade components in Laravel. So in Laravel Breeze and in Laravel Jetstream, the default registration and login forms use Blade components, and they provide a lot of `resources/views/components`, these ones: so, for example, there's `input-error`, `input-label`, which are used in the registration form.

But what if you want to add another field which is not among the components? For example, a drop-down. So Breeze doesn't provide `x-input-select` or `x-input-drop-down`. They do have drop-down, but it's for another place, for the menu. That's not the same.

So in this lesson, let's actually create `<x-input-select>` with an example of time zones. Your example could be like choosing the language, choosing the country, choosing user role, whatever—any drop-down. In my case, it will be time zones, and the goal of that component is to have the same styling.

So, for example, if we copy and paste `name` into like this place after the password and change that, for example, to `time_zone`:

```blade
<div>
    <x-input-label for="time_zone" :value="__('Timezone')" />
    <select name="time_zone" id="time_zone">
        <option value="UTC">UTC</option>
    </select>
    <x-input-error :messages="$errors->get('time_zone')" class="mt-2" />
</div>

```

And just provide here general `<select>` with `<option>`s, for example like this, and delete the `<x-text-input>`. Look at how it looks if we refresh the page: we have the time zone drop-down, but we want that to have the same look and the same feel as other fields—so full length, same borders, same padding, and stuff like that. And probably we would want to use the same input styling in other pages too, that's where components become handy. So you create the styling once for that component and then could reuse it throughout all the project in the future. So that's the reason why.

Now let's get to the how to create a simple Blade component. You just need to create in `resources/views/components` a file with `.blade.php` at the end, and then you could use that as `x-` within the same file name. So `input-label` is the file name, and `<x-input-label>` is how you use it.

So let's do exactly that and create a new file called `input-select.blade.php`. As a proof that it actually works, let's just copy or, in fact, cut from here, paste here:

```blade
<option value="UTC">Works</option>

```

And let's use it as `<x-input-select>` like this without any parameters for now:

```blade
<div>
    <x-input-label for="time_zone" :value="__('Timezone')" />
    <x-input-select />
    <x-input-error :messages="$errors->get('time_zone')" class="mt-2" />
</div>

```

And let's just refresh, and we have "Works" here! So we already have a Blade component which we're using in another Blade file.

Now let's make it actually more useful with parameters and styling, but first, some cleanup. So let's do the label for `time_zone` field, and let me change the component to `time_zone` here, and also messages will be for `time_zone`. In this video, we won't cover any validation that comes from the validation, but just for the sake of consistency, let it be here.

Now let's work on the `<select>` itself. If we take a look at the `<x-text-input>`, for example, here, what do we see here? We see the HTML, the same `<input>` with variables that could be passed as properties and also their attributes.

So let's actually copy-paste from this here into our `input-select.blade.php`, and we need the same styling of border, of shadow, so we will leave it as it is. `$disabled`, we don't have any functionality, and let me do it like this:

```blade
@props(['disabled' => false])

<select {{ $disabled ? 'disabled' : '' }} {!! $attributes->merge(['class' => 'border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm']) !!}>
    <option>Works with styles</option>
</select>

```

And then the class will be by default with these values, and then we close the `<select>`, and then we have options. For now, again, let's hardcode "Works with styles". So we'll do it step-by-step. It will be a bit longer video, but I wanted to show you the reason why behind each step.

So like this, and now if we refresh, we have "Works with styles", and as you can see, the border is already the same as these ones. And to make the final styling, we need to add extra attributes. So as you can see for the `<x-text-input>`, there's also class here:

```blade
<x-input-select class="block mt-1 w-full" />

```

So what happens here in the `input-select`? In your Blade component, you have `$attributes->merge()`. Default attribute value is this, but it would be merged with any additional values that you pass when using the component. So in our case, we need to pass the same class: `block mt-1 w-full`.

And finally, to make it fully consistent in the registration form, each component, each input has `mt-4` for the `<div>`. This is kind of outside of Blade component, but just for the sake of consistency. And now we refresh, and now we have absolutely identical styling for the drop-down as well as inputs. Looks much better, doesn't it?

Finally, how to pass the parameters to our `<select>`? The list of time zones. As you can see in other components, there's this syntax: so `:value`, or, for example, `:messages` here. This is exactly the syntax which we would use here, and let's call the select options exactly like this: `:options`.

```blade
<x-input-select :options="$timeZones" class="block mt-1 w-full" />

```

And here we can use PHP variables. For example, in this case, let's call it `$timeZones`, and those time zones are passed from the controller. In case of Laravel Breeze, we have `RegisteredUserController`, where we define this and then pass that to the register view.

So by default, Laravel Breeze looks like this, without any parameters:

```php
<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }
}

```

But you can pass additional parameters if you wish to:

```php
<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        $timeZones = timezone_identifiers_list();

        return view('auth.register', compact('timeZones'));
    }
}

```

So this is exactly what we will do, and then we pass those as `:options`.

And then inside of our component, those options will be here, and we can do `@foreach` of the options:

```blade
@props(['disabled' => false, 'options' => []])

<select {{ $disabled ? 'disabled' : '' }} {!! $attributes->merge(['class' => 'border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm']) !!}>
    @foreach ($options as $key => $value)
        <option value="{{ $key }}">{{ $value }}</option>
    @endforeach
</select>

```

`options as $key => $value`, we define this, and let's change that to `$key => $value`, and we will show the value as text here, `$value`, and the key would be `value` here like this.

And our controller passes the `timezone_identifiers_list()`. This is, by the way, a PHP function, it's not a Laravel thing. And if we `dd($timeZones)` so you would see what's inside, we refresh, and this is the list: so we have strings of time zones with their array item number, which would be the key in our case.

So we passed those time zones into `register.blade.php`, which in itself uses `$timeZones` as `:options`.

The final thing is to define the options as a thing inside of Blade component as a property. You've seen that already in `text-input`: `@props(['disabled' => false])`. Exactly, I will copy and paste, and our property would be called `options` with default parameter of empty array, for example:

```blade
@props(['disabled' => false, 'options' => []])

```

And now if we refresh our page, we have the list of time zones as you can see below.

In this video, I will not cover the submitting of the form, validation, and stuff like that—the topic is just Blade components. So this is how you can easily create a Blade component, and how to add attributes for styling, for example, and how to pass properties for any values.

And this example, actually the full example, comes from our course about time zones. So I've chosen time zones deliberately because we have that example—we have a full course about time zones where my colleague Modestas implemented this drop-down in Breeze with actually saving the data with database value, with validation, and everything related to that. And also there are more examples, you can see on the right side the full content of the course, and I will link that in the description below.

That's it for this time, and see you guys in other videos!

---

---

Hello guys. Today I have a demo project for you with Laravel and it will be an e-shop catalog of some kind. So this is something you can see on the screen. And the story of that, I've been always thinking how do big shops handle categories, subcategories, multi-subcategories, products with long URLs, with friendly URLs. How do they manage that? For example, one of the popular bookstore, Book Depository. If you go to shop by category, there are multiple categories and if you click, for example, children books, then there is a category URL of children books. But then you can do subcategory by, I don't know, education or whatever. Then it goes even deeper, three levels deep. And then when you click the product, it has the slug URL, which may or may not contain the category as well. So how to do that, something like that in Laravel?

And I have asked a colleague Marius to do something like that and this is the result. It will be, by the way, available for you for free on GitHub, as usual. And this video I will just comment the code. So you can click around, you can expand or close the category, then click some category, see the products of that category, click the product, see the product page. So usual typical catalog and if you can see the URL is pretty long. So category, subcategory, sub-subcategory, product slug and then product ID.

And in the admin panel, which is partly generated by our QuickAdminPanel, you can choose the category with two levels deep. That's when you're creating a category and when creating a product, you can choose category seeing all the three layers. So like that. Because, for example, some book can be assigned to several totally unrelated categories. So children book something and then fiction something, right? So all of that step by step in this video.

And quick table of contents, so to speak, what we will actually do. Number one is generate database core and that admin panel core with our QuickAdminPanel. And we'll have a module called product management specifically for that. So, we will generate the core and download and then continue coding locally. So, next step of coding locally will be step number two is generate the slugs. So, generate friendly URLs both for categories and the products. Then we will implement actually choosing the category the way that I've shown you just now in multi-level way for categories and products. Then we will take care of the data tables of categories which would look in multiple levels like this. Then we will seed some fake data and how to seed the fake data in multiple levels as well. Then finally, we will jump to the front-end layer and we will build the home page from a free Bootstrap theme. Next, we will take care of the menu. So, category, subcategories, clicking on all of them and showing the amount of products inside. Then we will build the category page. So, this one to show the products of category and show the exact menu item that should be expanded including subcategories. And finally, we will build a product page and the main thing about that would be that long friendly URL.

So, enough of a preparation, let's go and see the code.

So, first thing we do is generate a new project in QuickAdminPanel. We just enter panel name `multi-level categories` and choose `product management` as a starter template and click create and that will generate a few CRUDs specifically for products. So, these ones: categories, tags, and products. And now we should add a few fields which don't come from default QuickAdminPanel module. So, category should have parent category. And we add a new field `belongsTo` relationship category. It's optional to the model `ProductCategory`. And that's it. We save. And also, we need to add a `slug`. So, text field `slug`, that SEO-friendly URL part. And we don't have a specific field type of slug, but we will build the functionality after download, but we still need to add a field. And that would be required. And we save the category CRUD. And while it is being generated, we added products CRUD and in product we also add a `slug`. So, text field, `slug`, required, save, and save CRUD. And that's all we need from QuickAdminPanel. We will download the code, install it locally, and we will have admin panel to start from.

So, here I am installed the panel locally and I can log in with `admin@admin.com`. Password is `password`. And we can manage categories and products as I've mentioned you in the admin panel. So, we can add with form filler Chrome extension some data and we can add more categories and products. And we won't do anything else with database structure. This is our final database structure. And from now we will just build more functionality.

Next step is auto-generating the slugs from the title of category or product. So, slugs, as I mentioned previously, these are the URL parts for categories and for products, which are SEO-friendly. And they should be generated automatically in admin panel. So, whenever I put in ABC something, at the bottom the slug is generated automatically, converting spaces, converting some random characters into actual dashes or letters. And if we look at the commit for that functionality, I will use a SourceTree to comment every commit. I won't stop too much on that because I have a separate video on that particular subject, so check that out. The link is in above and in video description. But just briefly, we will use a package called `Eloquent Sluggable` and in every `create.blade.php` we will run Ajax request to the `checkSlug`. That `checkSlug` is using a `SlugService` from the package to create that slug and we return that as JSON.

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Cviebrock\EloquentSluggable\Services\SlugService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SlugController extends Controller
{
    public function checkSlug(Request $request): JsonResponse
    {
        $slug = SlugService::createSlug($request->model, 'slug', $request->title);

        return response()->json(['slug' => $slug]);
    }
}

```

And to make it all work in the model of `Product` and `ProductCategory`, we need to specify which field should contain the slug from which source name. So, here we specified that the field in the database is `slug`, and the source of that slug is `name`:

```php
<?php

namespace App\Models;

use Cviebrock\EloquentSluggable\Sluggable;
use Illuminate\Database\Eloquent\Model;

class ProductCategory extends Model
{
    use Sluggable;

    public function sluggable(): array
    {
        return [
            'slug' => [
                'source' => 'name',
            ],
        ];
    }
}

```

And of course, we need to have a route for actually checking the slugs. That's it. For more info, in the description there's a video.

Next step in product category form, there should be a hierarchy of drop-downs. So, parent category and subcategories, and I can choose subcategory as a parent category. And to achieve that, commit for that part. So, we create `childCategories` `hasMany` relationship. Rename category to `parentCategory` just for the convenience.

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductCategory extends Model
{
    public function parentCategory(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'category_id');
    }

    public function childCategories(): HasMany
    {
        return $this->hasMany(ProductCategory::class, 'category_id');
    }
}

```

And then in the category form, we load the categories with child categories. And in the actual drop-down of `create.blade.php`, we do `@foreach` categories, and then `@foreach` subcategories, and for every subcategory, we add two dashes in the beginning. So, dash dash.

Similar, but a bit more complicated is for the product page to choose the category in creating product. And this is a multi-select. You can choose a few categories, and each category is actually parent category, subcategory, and then sub-subcategory. So, how to achieve that? In product controller for the admin, we also load all categories, but this time from the bottom. So, we load category with parent category and with another parent category. And we actually load only those that have all three layers:

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductCategory;

class ProductsController extends Controller
{
    public function create()
    {
        $categories = ProductCategory::with('parentCategory.parentCategory')
            ->whereHas('parentCategory.parentCategory')
            ->get();

        return view('admin.products.create', compact('categories'));
    }
}

```

And then in product create, we just basically list them for each category option. And then a long thing of showing the relationship. So, category name with parent parent, then immediate level parent, and then the actual category.

Next step is product categories table. How to show the categories in that hierarchy. So, first level, then second level with two dashes, and third level with four dashes. It may be more pretty, but for simplicity we leave it this way. And this is the commit. You load the categories with children, and load only those that are `category_id` `null`. So, you load the parents only, but then with children:

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductCategory;

class ProductCategoriesController extends Controller
{
    public function index()
    {
        $categories = ProductCategory::with('childCategories.childCategories')
            ->whereNull('category_id')
            ->get();

        return view('admin.productCategories.index', compact('categories'));
    }
}

```

And then in the `index.blade.php` we will load parent categories, and then for each of them include the actual row. The row will contain all the fields, so actual `<td>` with all the data. But in the index we will have three levels of `@foreach`. So, `@foreach` categories include row. Then `@foreach` child categories include row for that child category with prefix. And then `@foreach` child categories of child category, we load those. And final thing in our data tables, we need to turn off the default sorting, default ordering. And that's it. Then our table shows hierarchy.

Next thing is seeding the database with that fake data. That's products, then if we go to categories, these are the categories, and then how to seed the pivot table, like product category in this case. So, for that we generate seeder files with `php artisan make:seeder`, and then add them to the `DatabaseSeeder` file, which contains from quick admin panel default user and roles permission stuff, but we will add to for categories and for products. Category seeder is basically three loops with four variables. So, for each of five categories we create five child categories, and then five sub child categories:

```php
<?php

namespace Database\Seeders;

use App\Models\ProductCategory;
use Illuminate\Database\Seeder;

class CategoriesTableSeeder extends Seeder
{
    public function run(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $parent = ProductCategory::create(['name' => 'Category '.$i]);

            for ($j = 1; $j <= 5; $j++) {
                $child = ProductCategory::create([
                    'name' => 'Subcategory '.$i.'-'.$j,
                    'category_id' => $parent->id,
                ]);

                for ($k = 1; $k <= 5; $k++) {
                    ProductCategory::create([
                        'name' => 'Sub-subcategory '.$i.'-'.$j.'-'.$k,
                        'category_id' => $child->id,
                    ]);
                }
            }
        }
    }
}

```

And all the names are with faker, so the deeper the category, the longer it actually is. And then for products, we take all the categories, we create a product, and then for every product in many-to-many relationship we attach, or actually `sync()`, random categories, from one to three categories:

```php
<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Database\Seeder;

class ProductsTableSeeder extends Seeder
{
    public function run(): void
    {
        $categories = ProductCategory::pluck('id');

        Product::factory(50)->create()->each(function ($product) use ($categories) {
            $product->categories()->sync($categories->random(rand(1, 3)));
        });
    }
}

```

And then we have a database to play around with.

Finally, we get to our home page, and this is the template assets for that, and the inspiration for that was start Bootstrap theme, which is available for free. So, there's no real design here, but we try to mimic the structure of actual catalog or shop, and this is a perfect example. So, you download the theme. It comes in zip. So, if you unzip that, you get HTML, CSS, and JavaScript, which then you just transform to `public` folder in your Laravel project. Something like this. So, `public/vendor`, and then `public/css` for the main CSS.

And then the actual front page is here. So, we check that out. And the main layout goes to `resources/views/layouts`, and we already have one layout for the admin panel. Now, we have `front.blade.php`, which is almost the copy of `index.html` of the theme with just Blade stuff. So, `@yield('content')`, then we have `@foreach` of the categories, and we will get to that in a second. Then, we have `asset()` method to load the CSS and the JS. At the bottom, there should be JS as well, like this.

And then the actual index contains only this part. So, it extends the layout, and then shows the product on the home page. Product list of nine products, from what I remember. And that is loaded in `HomeController` `index()`. That's route. Then, in `HomeController`, we have this. So, previously, it was by default Laravel. Now, it has only products, take nine products in random order, and show them on the `index.blade.php`:

```php
<?php

namespace App\Http\Controllers;

use App\Models\Product;

class HomeController extends Controller
{
    public function index()
    {
        $products = Product::inRandomOrder()->take(9)->get();

        return view('index', compact('products'));
    }
}

```

So, that's the main template, and part of that you already have seen a bit was the structure of menu items. So, front categories with child categories with child categories of a category. So, in visual representation, it's this structure. So, you can click to expand or to close or click some category.

And for that, we will use a thing called view composer. So, you should build a class called `FrontPageComposer` in view composers. There is no artisan command for that. You just generate a class wherever you want actually. And in `compose()` method of that class, you add view with variable name and then the value. The value could be built in the same method or in `__construct()`. That's not that important. But basically, this becomes a global variable of whatever view that you specify:

```php
<?php

namespace App\Http\View\Composers;

use App\Models\ProductCategory;
use Illuminate\View\View;

class FrontPageComposer
{
    public function compose(View $view): void
    {
        $categories = ProductCategory::with('childCategories.childCategories')
            ->whereNull('category_id')
            ->get();

        $view->with('frontCategories', $categories);
    }
}

```

So, that's how we can use `$frontCategories` in the `front.blade.php` like this. And you attach that view composer to the actual view in `AppServiceProvider`:

```php
<?php

namespace App\Providers;

use App\Http\View\Composers\FrontPageComposer;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        View::composer('layouts.front', FrontPageComposer::class);
    }
}

```

And finally, in that `front.blade.php`, there's a JavaScript piece or jQuery piece handling the clicking. So, whenever `<li>` is clicked, then we change the arrow functions and hide or show some categories. Toggle or hide and change the arrow again.

One more thing to mention here in the `front.blade.php`, we are showing products count for category, for parent category, and for child category. How it is calculated? In the middle of composer, when loading the categories, we do `withCount()`. And that is an Eloquent thing. So, if you do `withCount('products')` of a child relationship, then automatically it comes with a variable called `relationship_count`. So, `products_count`. It becomes `products_count`.

And a few more things to discuss. Category page and product page. And let's build a route for the category first. And this is how it looks. So, route for the category, which is required. And then child category has a question mark, which means it's optional. It may be not passed, so you can open the first category page. And then child category two is also with a question mark.

```php
<?php

use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/category/{category}/{childCategory?}/{childCategory2?}', [HomeController::class, 'category'])->name('category');

```

And this goes to the `category()` method of `HomeController`. And this is how it looks. It may look complicated, but it isn't actually. The main thing is we query the products for that category, similar to the home page, but the parameter of that is IDs of categories, which may be inside of that category. So, if I open a parent category page, I need to select IDs of all the subcategories, which then is the actual result of the filter. And also on our way we are filling selected categories array, which then goes to `front.blade.php`, which categories are open. So, that's what I meant by when you click a category, the menu should be open on the level that it should be, second level or third level automatically.

And then we can add the actual links to the categories. We didn't have that before, so before it was empty and the actual link is route to category with one parameter for the parent category, with two parameters for subcategory, and with three parameters for the subcategory.

And final final thing, really similar to the product page, new route, even longer URL, and we add the product as a product ID for the reason that it's actually quicker to query the database by ID, and that slug is just for SEO purposes.

```php
<?php

use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/product/{category}/{childCategory}/{childCategory2}/{slug}/{product}', [HomeController::class, 'product'])->name('product');

```

So, that `HomeController` `product()` is actually using an automated route model binding, so we're using Eloquent model, which transforms to product ID for the query automatically. And all those slugs are just for the selected categories for the menu as we did with category page.

And `product.blade.php` is just showing some variables of that product. And on the home page, this is how the route actually looks. So, route product with a lot of parameters. So, main category, subcategory, third level category, and actual slug of the product, and product ID itself. Or in this case, we're passing the whole model, that's how route model binding works.

And that's it. Long, right? But I wanted to actually take the time specifically to explain everything, but if you want even deeper then the project is still on GitHub. If you have any questions then shoot in the comments below. If you want more projects like this one subscribe to the channel and add your own ideas what demo projects we can create. Also, if you want to save some time to generate that check out our QuickAdminPanel Laravel generator. With that you would sponsor the channel this way and see you guys in other videos.

---

---

Hello guys. File upload has been historically one of the most popular topics of questions on forums and Twitter and elsewhere because there are multiple ways to store files, name files, different syntax options, what are `disk`s and `driver`s. It's pretty confusing, especially to beginner developers.

So I decided to shoot this video to show step by step the main things that you need to know about file upload with example of two files you see down below. So public file of `avatar`, which is an image, and then `cv`, which should be private and protected from the public.

So in this video I will show you how to upload those, where are they stored, how to configure subfolders or `disk`s or `driver`s, what to do if you don't have access to the server to run `php artisan storage:link`, then the number one package I would recommend to use for Laravel file uploads, and more small details. So let's dive in.

The first thing I want to show you is generally how to upload those files and I will show you two syntax ways. So if we register with form filler Chrome extension and upload a few files, in this case both will be images, but generally `cv` should be probably a PDF, but that doesn't matter in this case.

So in the controller of registration `store()` method, which is Laravel Breeze, you need to make a few changes. First validate those files both, and in our case `avatar` is `image` and `cv` generally just a `file`.

And then these two lines, these two blocks are the most important. So first if we have the file, because it's optional, if `$request->hasFile()`—and this is by the way different from `$request->has()`, `hasFile()` is a separate method—so if we have the file `avatar`, we can upload it by one of two options. First `Storage::disk()` and provide the `disk` name, and we will get to that in a minute, and `put()` that file from `$request->file('avatar')`.

```php
<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RegisteredUserController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'avatar' => ['nullable', 'image'],
            'cv' => ['nullable', 'file'],
        ]);

        if ($request->hasFile('avatar')) {
            // Option 1
            \Storage::disk('public')->put('avatars', $request->file('avatar'));

            // Option 2 (Shorter syntax alternative)
            $avatarPath = $request->file('avatar')->store('avatars', 'public');
        }

        if ($request->hasFile('cv')) {
            $cvPath = $request->file('cv')->store('cvs', 'local');
        }

        // ...
    }
}

```

Another alternative example of the syntax is `$request->file()->store()` and then the same options. `'public'` is the same as `disk` `'public'`. This one is a shorter way so I generally prefer that one, but that's a personal preference.

And then for the `cv`, the same thing: `$request->file()->store()` or `Storage::disk('local')`.

Now what's that `'public'` and `'local'`? All the configuration for so-called `disk`s in Laravel happens in a file `config/filesystems.php`. And this is the default state of that, I didn't change anything here.

So by default `'local'` is one of the `disk`s, and then you provide the `disk` names wherever you use them for upload or download anywhere. And `disk` is defined by what `driver` is used. In this case it's `'local'`, which means a local file system, the same server hard drive.

And then the most important part is to specify the `root` where that file is saved. In this case `storage_path()`, which means `storage` folder in the Laravel project and then `app`, and that folder is not accessible from the browser. This is very important and that's why we store `cv` in the `'local'` `disk`, because it shouldn't be accessible in public. It's a personal data, right?

In comparison to `avatar`, which should be public, and for that there's a `'public'` `disk` also with `driver` `'local'`, but with different `root`: `storage_path('app/public')`. And this folder is accessible in public with that URL `/storage` points to `storage/app/public` if you run Artisan command `php artisan storage:link`. It creates so-called symlink on the file system level, so points one folder to another folder.

And then you can configure more `disk`s with the same `driver` or with another `driver`, and we will get to that later in this video. So there's `driver` Amazon S3.

So as a result of all of that, we upload those files, we register, and in the database we have a new user. I refresh, so the first one was created earlier in my testing, and then we have two file names `avatar` and `cv` here in the database.

And important where they are saved in the file system with the `driver` `'local'`: `storage/app` and then those two file names from two users. So those are `cv`s. And then `storage/app/public` contains also two files with encoded file names, and again we'll get to that. But this is accessible via browser, and this is our next subtopic: how to get that file visible, for example on dashboard here in the navigation.

I've showed that image twice because again there are two ways to show that from the syntax point of view in the Blade file. I have two image sources. So one way to access that is again `Storage` facade and then you have `Storage::url()` providing that file name. So this is the file name `something_something.png` or `jpeg`, and then `Storage::url()` builds the URL for that.

```blade
<!-- Way 1: Storage Facade URL -->
<img src="{{ \Storage::url($user->avatar) }}" alt="Avatar">

<!-- Way 2: Asset helper -->
<img src="{{ asset('storage/' . $user->avatar) }}" alt="Avatar">

```

Or another case, if you use public folder or `storage/app/public`, you can access that with just doing `asset()`. So `asset()` is a shortcut to `public` folder and the actual URL of that, if we right click and do open image in the new tab, this is the URL: so your domain name `/storage` and slash all the file name as it is saved in the database.

Next, the private file, the `cv`. How can you access that? Of course it's not public, but what if you want to download your own document like `cv` or something else like this? So you would have a link "Download CV" and then the server would take care of the security permissions and whether you're able to download, and then it would allow you to download the file. So for example, if I click "Download CV" now, I would download the file, in this case PNG.

So how to implement that? For that you would need to implement your own route with controller probably that would take care of all the permissions as I said, and then return the download as a response.

So here's the code. In the Blade you have a route `download-cv`. It could have parameters probably, which file to download. In this case I simplified all of that.

```blade
<a href="{{ route('download-cv') }}">Download CV</a>

```

And then in the `routes/web.php` we have this route to the controller with middleware `auth` at least probably it should be, and with the route name.

```php
<?php

use App\Http\Controllers\DownloadCvController;
use Illuminate\Support\Facades\Route;

Route::get('/download-cv', DownloadCvController::class)
    ->middleware(['auth'])
    ->name('download-cv');

```

And then in the controller, in this case it's invocable controller with just one method, single action controller it is also called, in here you will probably add some `if` statement of some check for which file to download, and then the return should be again `Storage::disk('local')` from local disk, not from public, and then you return the `download()`.

```php
<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DownloadCvController extends Controller
{
    public function __invoke(Request $request): StreamedResponse
    {
        // Add permission checks here...

        return Storage::disk('local')->download($request->user()->cv);
    }
}

```

And this is the file name, then as you saw the browser would automatically download the file. So it's not publicly visible with the URL, but it is possible to return that as a file from the server in Laravel controller or routes.

The next topic is the file name. So those long encoded names `.png` or `.pdf` or whatever, how can we overwrite those? And technically it is unsafe to overwrite, or in other words Laravel does that for a reason to encode the file names, because if you fully trust the file names from the browser from your client, they may be overwritten on the front-end with malicious intent.

In Laravel documentation you may find something like this: so `getClientOriginalName()` and `getClientOriginalExtension()` are available as methods, but they are considered unsafe.

So a bit safer way is to get an extension from `$request->file()`, but then still generate a random name just with your different logic. So it shouldn't be `image.png` or `avatar.png`, it still should be somehow encoded.

But if you want to, for example for `cv`, if you want to get that file downloaded with some kind of file name, you can generate that file name on the fly based on current date for example or some kind of other logic.

And this is the code to change that logic of Laravel default encoding into something else. You still get the extension from `$request->file('avatar')->extension()`, and I've put that into a separate variable because it is repeated a few times, so here and then extension, but then the file name is `Str::uuid()` and then `.extension`.

```php
<?php

use Illuminate\Support\Str;

if ($request->hasFile('avatar')) {
    $file = $request->file('avatar');
    $extension = $file->extension();
    $fileName = Str::uuid() . '.' . $extension;

    $path = $file->storeAs('avatars', $fileName, 'public');
}

```

So now if we try to register, this is the result, and in the file name we have another `avatar` name file name with `uuid` still encoded, but in a different way.

The next topic is subfolders. What if you have different types of files and you want to for example save avatars in its own folder, but save some other images in another subfolder of `storage/app/public` and then `avatars`?

The most straightforward way is to provide the path here, which is by default just `/`, but you can provide `avatars` here like this, and then what happens? The registration is still successful, but the file is saved in a different location: `storage/app/public/avatars` here.

Interestingly then, the file name returned from here contains the folder then. So then I didn't show you, but we save those files as Eloquent model field names, and then in the database if we refresh, we have something like this: so `avatars/` becomes part of the database column value, which may or may not be your preference. That's also one of the options as I'm showing in this video.

In general there are a lot of options of how you store the files, where you store them, and how you access them. But then in the Blade, for example in the navigation Blade, we don't need to change anything. Just `Storage::url()` becomes the file name including the folder from the database.

But if you don't want to specify that subfolder each time you access that file somewhere, you may define a separate `disk` for avatars. So in the `config/filesystems.php`, in addition to `public`, you may have something like this: so almost the same parameter, almost copy-paste from `public`, with one difference: `root` is `storage_path('app/public/avatars')`, and then you don't need to provide it here, the path should be just `/`.

```php
<?php

return [
    'disks' => [
        // ...
        'avatars' => [
            'driver' => 'local',
            'root' => storage_path('app/public/avatars'),
            'url' => env('APP_URL').'/storage/avatars',
            'visibility' => 'public',
            'throw' => false,
        ],
    ],
];

```

The database would not contain the folder name, instead folder name would be taken from the config here. And this is a typical way of using `disk`s in `config/filesystems.php`. So on the same `driver`, whether it's local file system or S3 or something else, you may have different folders, or in S3 it's called buckets, for different types of files.

Now so far, all that information is based on assumption that you can run `php artisan storage:link` on your server. But what if you have the case that you cannot run that command on the production server, because maybe you have some shared hosting without SSH, or you just generally want to save those files in `public` folder, which is directly accessible in the browser, not in `storage`?

No problem here. You just need to change the route from `storage_path()` to just `public_path()`. There's a separate Laravel function for that.

```php
<?php

return [
    'disks' => [
        'public_uploads' => [
            'driver' => 'local',
            'root' => public_path('storage/avatars'),
            'url' => env('APP_URL').'/storage/avatars',
            'visibility' => 'public',
        ],
    ],
];

```

So this would be `public_path()` without any folder, and in this case would be `public_path()` with `avatars`. But I still recommend you to create a separate subfolder called `storage`. So in this case I would provide `storage` as a subfolder in `public_path()`, and in this case I would provide `storage/avatars` like this.

And finally in this video, I will recommend a package that I use myself in multiple projects, which is Spatie Laravel Media Library (`spatie/laravel-medialibrary`), super popular package. It takes care of a lot of things for you: placing the file names in their own subfolders, it allows you to make some kind of manipulations with files including thumbnails and more.

So I will demonstrate you the difference if you use Spatie Laravel Media Library. It creates a `media` table with polymorphic relationships with the model that file is attached to, in our case it's a `user_id`, and then saves a lot of information about the file for the future use.

Then in the registration, this is what you need to add: `addMediaFromRequest('avatar')->toMediaCollection('avatar')`, and also specify that it's a private file in this case.

```php
<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class RegisteredUserController extends Controller
{
    public function store(Request $request)
    {
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => bcrypt($request->password),
        ]);

        if ($request->hasFile('avatar')) {
            $user->addMediaFromRequest('avatar')
                ->toMediaCollection('avatar');
        }

        if ($request->hasFile('cv')) {
            $user->addMediaFromRequest('cv')
                ->toMediaCollection('cv');
        }

        // ...
    }
}

```

And then in the navigation where you need to access that image, you just do `auth()->user()->getFirstMediaUrl('avatar')`.

And on the Eloquent level, you need to configure your `User` model to have `InteractsWithMedia` trait and implement `HasMedia` interface here.

```php
<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class User extends Authenticatable implements HasMedia
{
    use InteractsWithMedia;

    // ...
}

```

The result, let's try to register, and it is successful. And if we right click, the image actually has the same file name, but it is accessible in `/storage/1/`... Why `/1/`? Because it is saved in `storage/app/public/1`. So each file will actually be stored in its own folder with the file ID.

And in the database we have a `media` table as I mentioned, and we have `collection_name` `avatar` and `collection_name` `cv` with `model_id` `5` with `User`, which means it belongs to user number five. And here's the file name in the database also saved.

So yeah, I do recommend using Spatie Media Library for file uploads to take away a lot of your pain in Laravel.

And briefly, let's mention another `driver` S3, which is a cloud-based service Amazon S3, which means your files would be stored elsewhere on the Amazon servers, but then it's much more scalable and also separate. So for example, if your server breaks down, then the files may get lost. In S3 they are kind of separated and protected a bit more I guess from this to happen.

But it requires to configure quite a few things on Amazon servers before using that in Laravel.

```php
<?php

return [
    'disks' => [
        's3' => [
            'driver' => 's3',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION'),
            'bucket' => env('AWS_BUCKET'),
            'url' => env('AWS_URL'),
            'endpoint' => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
            'throw' => false,
        ],
    ],
];

```

So as you can see, there's no `root`, there are more parameters with `env()`. So the code of Laravel would not change: you would still have `Storage::disk('s3')` and then `put()` file or `get()` file. But the configuration part of this is pretty tricky, and this is described in another article on laraveldaily.com, which I will link in the description below.

It contains pretty much similar information to what I've described in this video, but as a separate section there's "Remote server: setting up Amazon S3", which contains all the instructions from creating the user credentials and a lot of details.

This is a premium article on laraveldaily.com accessible for premium members of Laravel Daily website, and by becoming a premium member you also support this channel to be still daily and still free for upcoming future.

I hope this video clears up at least a few small details and questions that you had before. If you have any more questions about file upload, shoot in the comments below, and see you guys in other videos.

---
