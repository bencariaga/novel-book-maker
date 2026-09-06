# Actions, Services, and Naming

Hello guys, today let's talk about actions in Laravel. So, you may structure your code as actions and then launch them from wherever, and this is one of the possible design patterns. There are so many possible design patterns that I even tweeted recently that Laravel has so much flexibility, and it's a blessing and a curse of the framework.

One of the ways that I've started seeing pretty recently to separate things from your controllers is actions. On the screen, you can see one example from Laravel Jetstream. So, if you go to the Jetstream repository on GitHub, you see `app/Actions`, then inside of that, there are Fortify actions and there are Jetstream actions—something like delete a team, create a team, or something like that.

In this video, I will show you three examples from three different creators and three different repositories. In this case, it's not me teaching you what actions are; it's a review that we do together looking at how other people do that. Personally, I haven't implemented actions in my projects, and generally not everything on this YouTube channel is implemented by me because I don't have so many projects to practice on. So, let me know your opinion whether it's worth using—shoot in the comments below, and let me know. Jetstream actually will be example number three, the most complex one.

Let's start with the more simple one, which is from Spatie almost two years ago. Back in 2019, Freek released an article, "Refactoring to Actions," where he explains step-by-step what actions are and how to use them. Let's see how they use actions generally. An action can be any method of the controller, potentially, which you may call like this: so, in addition to general CRUD actions, you have something like `publish`. But instead of having that inside of the controller, one of the steps to separate that from the `PostController` is to have a separate publish controller, and this thing is called an invokable controller. So, you may have a controller with only one method, `__invoke()`, which performs one specific action, and this is where the word "action" comes from:

```php
<?php

namespace App\Http\Controllers;

use App\Models\Post;

class PublishPostController extends Controller
{
    public function __invoke(Post $post)
    {
        $post->update(['published_at' => now()]);

        return redirect()->back();
    }
}

```

So, step one towards separation is a separate controller. But we can take it even further and transform that into a separate PHP class, put that into a folder `app/Actions`, call it `PublishPostAction`, and then inside of that class, you may specify the parameters and then you have a method, for example, `execute()`, which executes the action:

```php
<?php

namespace App\Actions;

use App\Models\Post;

class PublishPostAction
{
    public function execute(Post $post): void
    {
        $post->update(['published_at' => now()]);
    }
}

```

So, it's not even a Laravel class; it can be a PHP class where you can do whatever and whenever you want to call that class. You can call that class, for example, from an Artisan command by just type-hinting it and calling `execute()`:

```php
<?php

namespace App\Console\Commands;

use App\Actions\PublishPostAction;
use App\Models\Post;
use Illuminate\Console\Command;

class PublishPostCommand extends Command
{
    protected $signature = 'post:publish {post}';

    public function handle(PublishPostAction $action): void
    {
        $post = Post::findOrFail($this->argument('post'));

        $action->execute($post);
    }
}

```

You may call it from a test and then check if the result is okay. You may call it from a controller—which can be invokable or another controller—just type-hint (so, dependency injection) and then execute that, and then the controller code would be shorter.

After reading this article, I realized that actions are really similar to jobs. If we open up the Laravel documentation on queues and jobs, it's really similar to here. So, in your controller, you do the main action, and then you dispatch a job, which separately takes care of some part of your application and makes the controller shorter:

```php
<?php

namespace App\Http\Controllers;

use App\Jobs\PublishPostJob;
use App\Models\Post;

class PostController extends Controller
{
    public function publish(Post $post)
    {
        PublishPostJob::dispatch($post);

        return redirect()->back();
    }
}

```

This separation of the code from the controller to somewhere may be done in so many different ways. So, whatever you use—use services, jobs, or actions like in this video—everything is correct, so there's no one way.

Actions are similar to jobs in a way, just instead of dispatching the job, you call something like `execute()`, and the main benefit of that is that this action can be executed from wherever, can be reused, can be executed—as I've shown—from a test, from a controller, from an Artisan command, from wherever. So, you don't need to repeat the same code in every controller or wherever.

Also, Spatie guys released a separate package to make those queueable: `spatie/laravel-queueable-action`. So, you may take a look at how to execute actions with queues with their vision of what actions are. So, this is example number one.

Example number two is a separate package called `laravel-actions`. It was re-released with version 2 and described in Laravel News. This is an example: you create a PHP class—let's zoom in a bit—you create a PHP class, use `AsAction`, and then you can call it something like `RunAction::run()` with the parameters you want, or you may use the same action as a controller. There are more features within this package that allow you to use actions with something like even validation rules.

If we go to that `laravel-actions` documentation, here are the examples. I really love the packages that have sections like "Learn with Examples," because syntax is pretty easy to learn, but when you need to use something, this is really important.

For example, `GenerateReservationCode`: you can create a separate action, so a PHP class, put it in `app/Actions`, use the `handle()` method to do whatever you want there, and then call it from the controller—something like `GenerateReservationCode::run()`:

```php
<?php

namespace App\Actions;

use Lorisleiva\Actions\Concerns\AsAction;

class GenerateReservationCode
{
    use AsAction;

    public function handle(): string
    {
        return 'RES-' . strtoupper(str_random(8));
    }
}

```

Another example is `DemoTeamMembership`: if you need to make some changes on the team, you may separate that as an action of `DemoTeamMembership`, put the logic inside of the `handle()` method, and then whenever you need that, you just do `DemoTeamMembership::run()`.

Again, this package of `laravel-actions` allows actions to be reusable, and you can find examples of that in the documentation. So, that's example number two, and now you see the pattern, probably. An action is kind of a job which is separated from the controller, and you may call it from the controller, or from an Artisan command, or from a test, or from whatever. In Spatie's case, the method is called `execute()`; in this `laravel-actions` case, the method is called `handle()`, but it's the same logic.

This is where we get to the third example of Jetstream. This is where Taylor made it a bit more complex than just a job which could be called or executed. So, if we take a look at the actual code, I've installed Jetstream locally. Let's get back to `CreateNewUser`, and if we search for the usages of that class in my PhpStorm, we land on this `FortifyServiceProvider`. Jetstream auth is powered by Laravel Fortify, and here you can replace the whole class. So, the action class creating a user may be replaced with whatever class you may provide. You may have a totally different logic of `CreateNewUser`. You may create another PHP class that should implement `CreatesNewUsers`, and `CreatesNewUsers` is an interface:

```php
<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    public function create(array $input): User
    {
        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => $this->passwordRules(),
        ])->validate();

        return User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => Hash::make($input['password']),
        ]);
    }
}

```

In `FortifyServiceProvider`, you may replace a lot of Fortify actions with your own action classes: `createUsersUsing()`, `updateUserProfileInformationUsing()`, `resetUserPasswordsUsing()`, and all of those are action classes. Similarly, `deleteUser`—and `deleteUser` is a Jetstream thing, not Fortify—so if we look for find usages, we land on `JetstreamServiceProvider`. So, there is a separate `JetstreamServiceProvider` which has the same logic: you may replace that `DeleteUser` class with whatever action class and implement that `delete` method however you want. The rule is that it should implement the interface of `DeletesUsers` in this case.

Actions seem to me more like repository patterns: so, there's an interface, there's some class that implements that interface, which could be replaced in a service provider. Quite recently, I've shot a few videos on repositories, specifically repositories and services, and I will link them in the description below.

In Jetstream's case, those actions are more like repositories to me, but they are just called actions. This is the best proof that in Laravel you have freedom to call things however you want, and "action" is basically just a fancy word for any PHP class that could be executed from anywhere. It's similar to a job, but you don't need to dispatch that as a job; it's similar to a service, but a service is usually a class of methods, and an action is just one action. It's kind of like an invokable controller with one action, but it's not a controller—though it can be used as a controller if you use the `laravel-actions` package.

If you are still listening, and if you still understand what I'm saying, then I give you a thumbs up, because that's how complex it is to structure the code in Laravel! Maybe "complex" is the wrong word—that's how *flexible* it is to structure something in Laravel. That was my main goal of shooting this video about actions: to show you that actions—it's not about actions, it's about the flexibility of Laravel code.

Let's discuss in the comments: do you use actions? Have you tried, or if you haven't, would you use that? Generally, what do you think about that idea?

If you want more discussions from me and discussions with you about Laravel design patterns and how to structure things in Laravel, subscribe to the channel! Support the channel financially by checking out one of the three products that you can see on the screen. One of the products is my Laravel courses at `laraveldaily.teachable.com`. One of the courses is *How to Structure Laravel Projects*, where I discuss a lot of those things in detail, so you may check that out.

See you guys in other videos!

---

---

Hello guys, today we'll be talking about services in Laravel: so how to call service classes, how to create them, how to use them. Recently, I've tweeted asking you to share some examples of how you use services, and I've got three examples for you today. First, I will show you the simple way how to use services for just simple actions, then the more complex way to use services kind of like repositories, and we will discuss that. Then, third example will be a really complex application with a lot of layers, including services. So let me dive in!

The first example, here's the controller code for the `store` method where `SplitCostService` is called:

```php
<?php

namespace App\Http\Controllers;

use App\Http\Requests\SplitCostRequest;
use App\Services\SplitCostService;

class SplitCostController extends Controller
{
    public function store(SplitCostRequest $request)
    {
        $splitCostService = new SplitCostService();
        $data = $splitCostService->splitCost($request);

        // ...
    }
}

```

Usually I see two examples of how services are being used. First example is to manipulate some data, so perform some calculations in the service method and return back the result—so just kind of a black box to perform some operation with data manipulation, and this is exactly this example. Another example, which we'll see in a minute, is performing some actions in a service.

`SplitCostService` has a method of `splitCost` with `$request` as a parameter. It takes the request, performs some manipulations, some splitting the data, and returns `compact()`—so returns the array of `$dataPilot` and `$dataCoPilot`—and then the data later in the controller is being used for other stuff:

```php
<?php

namespace App\Services;

use App\Http\Requests\SplitCostRequest;

class SplitCostService
{
    public function splitCost(SplitCostRequest $request): array
    {
        try {
            $dataPilot = $request->pilot_cost / 2;
            $dataCoPilot = $request->copilot_cost / 2;

            return compact('dataPilot', 'dataCoPilot');
        } catch (\Exception $e) {
            return redirect()->back();
        }
    }
}

```

So this is a good example of a so-called black box. Basically, if you have a method to perform something with `$request`, you create a separate class, call it something `Service` in `app/Services` folder with `App\Services` namespace, and just call it from the controller initializing that service just-in-time when you need it. So you don't do any injections anywhere, you just create a service object, call the method, and go on with your life.

I have one comment, however, in this case: what I dislike here in the service is that the service catches the exception. So there is a `try`/`catch` block in the service method, and if something goes wrong—although it's hard to imagine what could go wrong in just performing the request assigning operations—but anyway, if something goes wrong, then `return back()`.

In my opinion, in my experience, that black box service should not perform anything with web requests. It should not redirect something, it should not `abort(404)`. It should just return the result to the controller, and then the controller performs anything related to web operations. So if anything, the service should throw an exception and not catch it. So if something goes wrong here, an exception is thrown, and then `try`/`catch` is inside of the controller, not inside of the service:

```php
<?php

namespace App\Http\Controllers;

use App\Http\Requests\SplitCostRequest;
use App\Services\SplitCostService;

class SplitCostController extends Controller
{
    public function store(SplitCostRequest $request)
    {
        try {
            $splitCostService = new SplitCostService();
            $data = $splitCostService->splitCost($request);
        } catch (\Exception $e) {
            return redirect()->back();
        }
    }
}

```

So I would do `try`/`catch` here: so `try` something, and then if something goes wrong, then `catch` here. So service is about the data and about the action with that data, but not about redirecting or anything with web requests.

Let's take a look at another example within the same repository, another `store` method in another controller:

```php
<?php

namespace App\Http\Controllers;

use App\Http\Requests\BookingRequest;
use App\Services\AvailabilityService;

class BookingController extends Controller
{
    public function store(BookingRequest $request)
    {
        $availabilityService = new AvailabilityService();

        if ($availabilityService->checkAvailability($request)) {
            // create something
            return redirect()->back();
        }

        return redirect()->back()->with('error', 'Not available');
    }
}

```

And this is an example how services can be used with checking something or with performing some operation, and general purpose of services is to make the controllers shorter. So if the contents of those methods would be in the controller, the controller would be too long and harder to read. In this case, the controller is really easy to read: `if` availability, then we create something and redirect back, otherwise we redirect that something is not available—really readable! And again, you create the service, initialize whenever you need that, so no injections or anything more complex.

Let's take a look what is here if availability check passed: database query to check something and then `return true` or `return false`, and also `try`/`catch`. Same thing I dislike: that it should return `true` or `false`, this method, but generally it's the same black box method of getting the data from the service.

Another service, however, is a different example. So the second one, `BookingStatusService`, creates status, and it actually creates the data: so it performs saving the data for the booking and then returns `true`. This is maybe a questionable thing what to return, but since the result of that service isn't used anywhere, it just should return `true` or `false`, it's okay, but again, `try`/`catch` I would throw it out.

So that was the first project example: really simple, calling the service, getting the results, and that's it.

Let's take a look at the second project, a bit more complex. The second project, and let's start from a simple example of that project with a different way to initialize the service. So if you create a service, for example `CouponService`, in the same `app/Services` folder, you can initialize it by type-hinting like this:

```php
<?php

namespace App\Http\Controllers;

use App\Services\CouponService;

class CouponController extends Controller
{
    public function index(CouponService $couponService)
    {
        return $couponService->getCouponDataTable();
    }
}

```

So you don't need to call `new CouponService()`; Laravel will initialize it for you if you type-hinted it. Then inside of the controller method, you can just call the actual service method.

In this case, however, I'm not sure about the structure of the service. So there is a coupon list which is here, and then inside of that `index.blade.php`, jQuery DataTables are used, and then there's an AJAX request to return the actual result of the data table, which then is called here, and then there's that service to return just data table result like this. So result of that is JSON of that data table package—well-known data table package which we use inside of our QuickAdminPanel, and it works well.

But to create a separate service and then do it inside that `app/Services/Coupon`—so subfolder with one service with one method—not sure. I would probably restructure that into `DataTableService`, because I see there is also `PackageService` which does the same thing: data table of packages, which is actually pretty similar to that one. So I would use probably `DataTableService` with method `packageDataTable()`, `couponDataTable()`, something like that, because if the service is called `CouponService`, I expect that it works with coupons in general: some `createCoupon()`, check if it's available, check the amount of available coupons, something like that. `PackageService`, as the name, it kind of tells me that it works with packages, but actually both of them work with data table. So it is kind of like a `DataTableService`, that's how I would structure that.

And now let's take a look at a more complex example which looks like a service, but actually it's not a service: it's a design pattern called repository pattern. I have a separate video—pretty recently I've shot a video that you should not use repository pattern and call it a service instead. And this example is 180 degrees in the opposite direction: this developer calls it a service, but actually it's a repository, and it's not fully implemented yet, but structurally I will explain it.

So if you take a look at the controller of `BookingController`, it is injected in the constructor of the full controller class with the thought that you will use it in the methods of that controller, which is cool:

```php
<?php

namespace App\Http\Controllers;

use App\Contracts\PaymentContract;

class BookingController extends Controller
{
    protected PaymentContract $paymentService;

    public function __construct(PaymentContract $paymentService)
    {
        $this->paymentService = $paymentService;
    }

    public function processPayment()
    {
        $this->paymentService->charge();
    }
}

```

So we have this `PaymentService`, and then in the controller we have `$this->paymentService->charge()`. Now let's dig deeper: what is a `PaymentService`? `PaymentService` is actually a `PaymentContract`, which is an interface. So if we take a look at the `PaymentContract`, it's an interface—it's not a class—interface with one method:

```php
<?php

namespace App\Contracts;

interface PaymentContract
{
    public function charge();
}

```

And then there is a file `RepositoryServiceProvider`. It was created manually, so you can create any service providers in your application and then call them from `config/app.php`. So there should be probably a `RepositoryServiceProvider` like this: you just add your service provider in the list of providers:

```php
<?php

'providers' => [
    // Other Service Providers...
    App\Providers\RepositoryServiceProvider::class,
],

```

And then in that service provider, you can bind a specific repository class to specific interface:

```php
<?php

namespace App\Providers;

use App\Contracts\PaymentContract;
use App\Repositories\CardRepository;
use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PaymentContract::class, CardRepository::class);
    }
}

```

So this line means that `PaymentContract` is resolved by `CardRepository`. Let's take a look what is in `CardRepository`. `CardRepository`—it's a class with `charge` method to be implemented later. Okay, fine, I told you it's not implemented yet, but structurally it's a good path to follow. What could be another repository, you would ask? `PayPalRepository`, which is also to be implemented later:

```php
<?php

namespace App\Repositories;

use App\Contracts\PaymentContract;

class CardRepository implements PaymentContract
{
    public function charge()
    {
        // Card charge implementation...
    }
}

class PayPalRepository implements PaymentContract
{
    public function charge()
    {
        // PayPal charge implementation...
    }
}

```

But basically that means that every repository has to obey the rules of the interface of the contract, which is one method `charge()`. Whenever you want to switch the repository here, you don't change anything in the controller that should still work—you just change in your provider, in `RepositoryServiceProvider` or wherever you bind that, to change that `PaymentContract` should be resolved with `PayPalRepository` from now on.

So this is a good example of repositories, which is two classes of the same interface which could be changed. Although in this example this developer may have trouble to actually implement `charge()` in the same way with card and with PayPal, because the flow of the payment may be different. So it's really hard to create such interface that would be identical in all the repositories, which is like card, PayPal, it may be in the future bitcoin, whatever. So if you structure your code with repository, you have to be really aware of what you're doing and what could be the methods and what could be the repeating parts.

And our third example is actually public, so you can take a look at the full project, which is SendPortal for self-hosted email marketing solutions. It has its own website, and it can be installed as a package into your Laravel application or it can be used as a standalone software.

So let's take a look what's inside of that `src`, and part of that is `Services`. It has a pattern of both services and repositories. So the things that we've discussed previously, I'm kind of growing in this video with more complex stuff. What we just discussed in the services and repositories in another project, it is implemented here, and let's take a look how exactly.

So in the `ImportController`, we have a service type-hinted and injected in the constructor:

```php
<?php

namespace Sendportal\Base\Http\Controllers;

use Sendportal\Base\Services\Subscribers\SubscriberService;

class ImportController extends Controller
{
    protected SubscriberService $subscriberService;

    public function __construct(SubscriberService $subscriberService)
    {
        $this->subscriberService = $subscriberService;
    }

    public function store()
    {
        $this->subscriberService->import();
    }
}

```

Usually that is done not to replace the service like repository, but mostly to have this `SubscriberService` for whatever methods are inside. So if you have five methods in the controller, instead of initializing and creating new object every time, you have this `SubscriberService` which you can use wherever in that controller. And if we search for that `SubscriberService` in the whole class, we have this: `$this->subscriberService->import()`. What is `import()`? It's a method inside of that `SubscriberService`.

Let's scroll up, and here we see an interesting thing: so service uses repository pattern! So there's another layer: controller, then service, and inside of that service we see `SubscriberTenantRepositoryInterface`. In here, the naming is really good, so I know that this is an interface—it's not a service, it's not a repository, it's an interface:

```php
<?php

namespace Sendportal\Base\Services\Subscribers;

use Sendportal\Base\Repositories\Subscribers\SubscriberTenantRepositoryInterface;

class SubscriberService
{
    protected SubscriberTenantRepositoryInterface $subscribers;

    public function __construct(SubscriberTenantRepositoryInterface $subscribers)
    {
        $this->subscribers = $subscribers;
    }
}

```

So if we click and take a look what's inside, there are four methods inside of that interface of `SubscriberTenantRepositoryInterface`. Let's take a look if we search through all the project where it is bound: it's in the service provider, so `SendportalAppServiceProvider`, and all the repositories are bound here, including the subscriber repository:

```php
<?php

namespace Sendportal\Base\Providers;

use Illuminate\Support\ServiceProvider;
use Sendportal\Base\Repositories\Subscribers\SubscriberTenantRepositoryInterface;
use Sendportal\Base\Repositories\Subscribers\MysqlSubscriberTenantRepository;
use Sendportal\Base\Repositories\Subscribers\PostgresSubscriberTenantRepository;

class SendportalAppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        if (config('database.default') === 'pgsql') {
            $this->app->bind(
                SubscriberTenantRepositoryInterface::class,
                PostgresSubscriberTenantRepository::class
            );
        } else {
            $this->app->bind(
                SubscriberTenantRepositoryInterface::class,
                MysqlSubscriberTenantRepository::class
            );
        }
    }
}

```

And this is a good example where you can see different repositories of the same interface. So if we use Postgres, there is a repository for Postgres subscribers which uses `DB::table()` and probably doesn't use Eloquent because Postgres has some different syntax—that thing `to_char`, probably it's Postgres only. If we take a look at MySQL repository, we probably will not see that `to_char`—yep, so `DATE_FORMAT()`, yeah, that's the actual difference! So `DATE_FORMAT()` is in MySQL, and in Postgres it's `to_char`. So that's a good example of repository with interface with exact implementation. Again, that repository is public, this one, and I will link that in the description of this video.

So these are my three code reviews, you may call them, or just examples of services, but along the way we touch repositories as well, and at the end even more about repositories. So I hope you understand the difference. In short, service is any PHP class which you put in `app/Services`, you initialize that in the controller and call it. If you want a more complex structure, you could use repositories or any other patterns, but generally services is probably the most simple thing to offload from your controller to somewhere else to perform some operations and make the controllers shorter.

If you want more reviews on this channel about some topic, shoot in the comments below your ideas, and I will take a look. Subscribe to the channel because there are new videos daily now! Support the channel financially by checking out one of the three products which you can see on the screen. One of the products is actually my courses, and one of the courses is *How to Structure Laravel Projects*. It's an old course, but it's like 95% still relevant, and I talk about services and repositories there as well. So you may check that out.

See you guys in other videos!

---

Hello guys. Today let's talk about how to name things in Laravel, cuz often I see inconsistencies in people's code which has two problems, lead to two problems. First, code is less readable, or in some cases it doesn't work with Laravel standards or PHP standards and may even break the code. So, this example on the screen, when you're making the model, `php artisan make:model`, is it singular or plural? Also, controller, singular or plural? Do you need suffixes or prefixes in file name, class name? Let's talk about all of that in this video.

And I have around a dozen of tips on naming different things in Laravel and PHP. Some of them will be Laravel specific, some of them PHP specific, some of them will be my personal recommendation and advice just from personal experience.

And the first one is around model. So, the thing you see on the screen. The rule of thumb for Laravel is that model names should be singular. `make:model Book`, not `Books`. Why is that? Because in Laravel model, when it is generated and it's empty, it assumes that the table name that model will work with will be plural from this English word. And by the way, English is important. Please, please, please do not name things like classes in your native language if it's not English. For two reasons. First, you make the code not readable for anyone who is not your language speaker and you never know when the team expands internationally even if it's in your language currently. And second thing, you may break a Laravel stuff. So, for example, if you generate `make:model`, for example, in German, `Buch`, right? Then it generates the model `Buch`, which assumes that your database table name will be `buchs`, "s" at the end, because Laravel is trying to make plural from this word. And in German, plural of "Buch" is not "buchs", it's "buecher" from what I remember. And imagine for a non-German speaker to read that class, it doesn't make sense what it does and what it is. So, singular English word.

And if you want to make a database table from two words, from multiple, not just for example `Review` but `BookReview`, it should be in camel case or in Pascal case, I think it is called. So, uppercase each word, and it would assume that the table that works with is plural for the last part. So, it should be `book_reviews` by default the table name of the database:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BookReview extends Model
{
    // Default table name is "book_reviews"
}

```

But if you already have the table name differently, for example, and you need to customize that, you can of course customize it in the `$table` property. For example, if you have `books_reviews` already, just tell Laravel that your database table name is different from your model convention:

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BookReview extends Model
{
    protected $table = 'books_reviews';
}

```

Next thing, controller name. Should it be `BookController` or `BooksController`? And in fact, both options are okay. There's no error if you have `BooksController` or `BookController`, but the preferred method is `BookController`. And how do I know that? Let's try to generate the model with all the options. So, there is `php artisan make:model Book -a`, which would generate a lot of files with that model. So, factory, migration, seeder, and controller. And let's see what controller it generates. `app/Http/Controllers/BookController.php`, singular. So, Laravel itself recommends and automatically generates singular controller, but there's no strict rule. Here is just uh what Laravel generates, but if you have `BooksController`, it's all okay.

Next tip is about naming Blade files and structuring them into folders. Please try to keep it in order in sub-folders according to the action that they have and according to the object that they work with. So, I often see, especially in junior developers' code, and this is an example from one of my junior developers I currently mentor, the method is called `show`, but the view is called `book_view`. And if you look at the folder structure of the views, it is inconsistent. So in some cases, there's `admin/book`, and then really well, `index`, `show`, and `edit` exactly for the actions. And in some cases, `edit` is for like in no subfolder. So `admin/edit` for what? And in main Blade is `book_index`, `book_view`.

So instead of that, it should be `books` subfolder and then `index` and `show` Blade corresponding to the methods. `genre_view` probably should be `genres.show` or `genres/show.blade.php`. `search_view`, that's debatable. Could be `books.search`, for example. But `_view` doesn't really give any more value here:

```php
<?php

namespace App\Http\Controllers;

use App\Models\Book;

class BookController extends Controller
{
    public function index()
    {
        return view('books.index');
    }

    public function show(Book $book)
    {
        return view('books.show', compact('book'));
    }
}

```

And it comes from the Laravel resource controller. So I advise, it's not a rule, but it's kind of more readable to others like myself when I'm doing code reviews. When I see those actions, I immediately understand what the method does, whereas the Blade and stuff like that. So those route names and those method names should be probably the names of the Blade files as well in a subfolder related to that, for example, `photos` or in that cases, `books`.

And in general, in more simple projects, I advise, it's a personal opinion, some people could disagree, that you should stick to CRUD resource controller structure. There's a wonderful video about that called "CRUD by Design" by Adam Wathan, and I will link to that in the description. So watch that one, and maybe you will like that philosophy as much as I do. But that's not the rule, that's just an advice.

The next tip is about having suffixes or class endings according to the purpose of that class in Laravel. So in that scenario, `php artisan make:model Book -a`, look what it generated. Database factories, `BookFactory`, `Factory` in the ending of the class. We already have a controller, `BookController` for controller class. There is also a seeder, `BookSeeder`, it is called `Seeder` at the end. So I really like by just seeing the file or the class name, I understand immediately what it does. Whether it's sending email notification, `Notification` at the end. If it's an exception class, so throw something `Exception` at the end.

So the only class in my opinion that should not have suffix is the model. So if it's `Book`, I know it's a model. But if it's for example `BookResource`, I know it's API resource. And related to that there was a pull request in Laravel documentation by Susanna Kunskaova uh recently a month ago, she proposed to name the resource not by `User` but `UserResource`. Let's zoom it in. So for a long time in the documentation for API resources, there was this, but it's actually `UserResource`. So if you generate `php artisan make:resource User`, it would conflict even by file name, by class name with `User` model. And then even while typing for searching for file in PhpStorm or Sublime or VS Code, you type in `User` and both would appear, and probably by typing `UserResource` you find exactly what you need.

Next thing is migration. So by default in this command it generates file name `create_books_table` with timestamp, and that is not a coincidence. When you do `php artisan make:migration` and if that migration generates a new table, the syntax should be `create_` your table name, for example `book_reviews_table`:

```bash
php artisan make:migration create_book_reviews_table

```

Then Laravel will help you to generate the part of the migration which would look like this. Let me take a look:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('book_reviews', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('book_reviews');
    }
};

```

So `book_reviews`, this part would be generated automatically. `Schema::create` because you specified that you're creating a new table and then everything that is between `create_` and `_table` will become table name here. In comparison, imagine doing `php artisan make:migration books`, for example, just like this. It would generate `books`, but without any code.

And if your migration is not about creating a new table, but rather modifying existing ones, you want to do something like this. So, whatever is in your beginning, so modify uh whatever in `book_reviews` table. So, generates correctly `Schema::table`, not `Schema::create`, which means editing of the table. And `book_reviews` is before `table`. But, I'm not sure how it defines that `in` is not a table name. I'm not sure, actually. Let's try like this. Would it have three table names out of three parts? Let's see. Okay, so it does need to have `in` or `to`. I actually prefer to, so `add_fields_to_book_reviews_table`, `modify_whatever_in_book_reviews_table`, or add fields, for example, `add_user_id_to_book_reviews_table`, something like that:

```bash
php artisan make:migration add_user_id_to_book_reviews_table

```

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('book_reviews', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->constrained();
        });
    }

    public function down(): void
    {
        Schema::table('book_reviews', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropColumn('user_id');
        });
    }
};

```

So, it also generates `book_reviews` here. So, probably you need `in` or `to` before the table name. Maybe some of you know, just shoot in the comments and help me with this video. Because as every developer, I don't know everything, apparently.

And finally, for all the other naming things in PHP and in Laravel, I advise you to use PSR standards, which is PSR-12, latest standard. And I have an article on that on our QuickAdminPanel blog about why you should use that. For example, what is the problem that the code is not readable enough? So, things like tabs or spaces, two spaces versus four spaces, snake_case or camelCase for class names and method names. Everything is in PSR-12 standard. So, for example, if we open it up, officially, there's extending coding styles on how to name things in PHP. So, please read this one and also PSR-1, which is the basic coding standard. So, there's a basic and there's extended PSR-12 on top.

And if you want to generate your code or reformat it with PhpStorm, for example, it would help you with that. I guess something similar exists in Sublime and VS Code. And then, your code will be more readable for everyone on your current team if benefits yourself in the future or in your team in the future, which may be international, which may be bigger. And it would also help me if sometime in the future I review your code and make my recommendation on how to improve that.

That's it for this time. Subscribe to the channel because it's daily now, and see you guys in other videos!

---
