# 2025 Monthly Tips

## January 2025

Hello guys, time for our monthly tradition of quick Laravel tips. Here's the video from December edition. Now I've compiled the tips for January from Twitter. In this video, I will have around 15 Laravel tips. I will try to make it a bit quicker this time. So the links to all the tweets will be in the description below if you want to read the comments and more details.

### Tip 1

comes from Mohammad Emran and he's suggesting to make data updates a bit quicker if you use `chunkById` and then update the records in this case by chunk, and also selecting only the ID field. So those two improvements may make your mass update quicker. Also, did you know that the `toQuery()` method on invoices, then update, will perform the mass update for that specific chunk of invoices?

```php
use App\Models\Invoice;

Invoice::where('status', 'pending')
    ->where(/* more clauses */)
    ->doesntHave('transactions')
    ->select('id')
    ->chunkById(100, function ($invoices) {
        $invoices
            ->toQuery()
            ->update(['status' => 'cancelled']);
    });
```

### Tip 2

comes from myself and it's about HTTP macros. So if you have HTTP requests with repeating headers, for example, or some repeating functionality, you may move those repeating parts into the `AppServiceProvider` into a macro, and that would make the HTTP call shorter every time. So here's the zoomed-in example: Here's the `AppServiceProvider` and then you define an HTTP macro, assign some kind of name, and then define whatever you need, like `withHeaders`, for example. And not only that, for example, you may introduce a logger inside of that macro. Similarly, an HTTP macro for OpenAI calls. And then whenever you need to make calls with that HTTP client, you just do `Http::job()` or `Http::openai()`, and that would automatically apply your rules from the `AppServiceProvider`.

```php
// AppServiceProvider:
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;

public function boot() : void
{
    Http::macro('job', function () {
        $apiKey = DB::table('api_keys')
            ->where('api_name', '=', ApiName::JOB->value)
            ->orderByDesc('request_remaining')
            ->first();
        logger('API Key for request', [
            'API Key' => $apiKey->api_key,
            'Request Remaining' => $apiKey->request_remaining
        ]);
        return Http::withHeaders([
            'X-RapidAPI-Host' => 'jsearch.p.rapidapi.com',
            'X-RapidAPI-Key' => $apiKey->api_key,
        ])->baseUrl('https://jsearch.p.rapidapi.com');
    });

    Http::macro('openai', function () {
        $apiKey = config('ai.chat_gpt_api_key');

        return Http::withHeaders([
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer '. $apiKey,
        ])->baseUrl('https://api.openai.com/v1/chat');
    });
}
```

Then usage:

```php
// In Controller or wherever, use Http::job()
$response = Http::job()->retry([100, 200])->get('/search', [
    'query' => $category->query_name,
    'page' => $page,
    'num_pages' => $category->num_page,
    'date_posted' => $category->timeframe,
    'api_key_id' => $apiKey->id,
]);

// In Controller or wherever, use Http::openai()
$response = Http::openai()->post('/completions', [
    'model' => 'gpt-3.5-turbo-16k',
    'messages' => [
        'role' => 'system',
        'content' => 'You are a helpful assistant.',
        'role' => 'user',
        'content' => $prompt,
    ],
    'temperature' => 0.7,
    'max_tokens' => 1000,
]);
```

### Tip 3

comes from myself again, which I saw in one open source project: how to clear the cache if some data changed in the database. One of the most convenient places are observers. And here's the example again zoomed in: whenever something is created, updated, or deleted, you have `clearCache()`, and that `clearCache()` in this case is a method in the same Observer class, in this case protected, which would clear the cache for multiple keys that you defined around that specific Eloquent model.

```php
class JobListingObserver
{
    public function created(JobListing $jobListing): void
    {
        $this->clearCache();
    }

    public function updated(JobListing $jobListing): void
    {
        $this->clearCache();
    }

    protected function clearCache(): void
    {
        Cache::forget('jobs_page_*');
        Cache::forget('mostViewedJobs');
        Cache::forget('lastWeekAddedJobsCount');
        Cache::forget('job_*');
        Cache::forget('related_jobs_*');
        Cache::forget('latestJobs');
        Cache::forget('jobCategories');
        Cache::forget('todayAddedJobsCount');
        Cache::forget('jobCategoriesJobsCount');
        Cache::forget('jobCategoriesCount');
        Cache::forget('jobCategoriesAll');
    }
}
```

### Tip 4

comes from myself again and I noticed there are a lot of tips from me in this video, so apparently I was pretty active on Twitter in January with a lot of likes received on my tweets. In this tweet I explain when you would use so-called DTO (Data Transfer Objects) with an example – actually the example is about what happens if you don't use DTO in this specific case. So here's the example: you want to perform the shipping with some details about that product: weight, dimensions, and address. If you do that as an array, there's no validation, there's no set of rules what should be inside of the values of that array. For example, someone may pass strings, someone may pass different measurements, for example height in meters or centimeters or millimeters. So basically you're not validating the data enough. Instead, you could define classes with the rules inside of them. For example, `ShippingLabelDTO` consists of `weight` which is `float`, not `string`, so that would be validation on PHP level, and then inside of that class you may validate the value itself. And then inside of the DTO you may have other DTOs, other classes like `Dimensions` which would validate width and height, for example, and then `Address` would be validated as well with another class that defines the data for address specifically. Those are not necessarily DTOs for data transfer objects; you may call them value objects as well. There's a thin line in difference between them, but the main message here is that for complex structure you need to put some kind of validation, which is a good example of putting that into a PHP class and call it DTO or value object.

```php
// WITHOUT DTO - Shipping API integration
class ShippingService {
    public function createLabel(array $data) {
        // Developer assumes array structure
        $response = $this->client->post('/labels', [
            'weight' => $data['weight'],
            'dimensions' => [
                'length' => $data['length'],
                'width' => $data['width'],
                'height' => $data['height']
            ],
            'address' => $data['shipping_address']
        ]);
    }
}

// DANGER ZONE!
$data = [
    'weight' => '2.5', // String instead of float
    'length' => 10,
    'width' => 15,
    'height' => '20cm', // Oops, wrong format!
    'shipping_address' => ['...']
];

// WITH DTO and with DTO classes for Dimensions and Address
class ShippingLabelDTO {
    public function __construct(
        public readonly float $weight,
        public readonly Dimensions $dimensions,
        public readonly Address $address
    ) {}
}
```

### Tip 5

also from myself – this will be a quick one. If you want to restrict some Artisan commands to be run on production server, in your `AppServiceProvider` you may provide this: there's a function `DB::prohibitDestructiveCommands()`, and what are destructive commands? Those below. So inside of that function you may see this code, so those are prohibited, which means that in the terminal if someone tries to execute those commands, it will not be just a warning, it will be an error, so it would be even impossible to run those commands. And from what I've noticed recently in the latest Laravel version, they added one more here: `migrate:rollback` as well.

```php
use Illuminate\Support\Facades\DB;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        DB::prohibitDestructiveCommands($this->app->isProduction());
    }

    // If your .env file you have APP_ENV=production,
    // then it will prohibits these Artisan commands:
    // - db:wipe
    // - migrate:fresh
    // - migrate:refresh
    // - migrate:reset
}
```

And internally, the method prohibits those commands:

```php
class DB extends Facade
{
    /**
     * Indicate if destructive Artisan commands should be prohibited.
     *
     * Prohibits: db:wipe, migrate:fresh, migrate:refresh, and migrate:reset
     *
     * @param bool $prohibit
     * @return void
     */
    public static function prohibitDestructiveCommands(bool $prohibit = true)
    {
        FreshCommand::prohibit($prohibit);
        RefreshCommand::prohibit($prohibit);
        ResetCommand::prohibit($prohibit);
        WipeCommand::prohibit($prohibit);
    }
}
```

### Tip 6

for myself again – it's about Faker and Faker rules. This is the set of examples of how creative you can be to not just use fake text or fake number; you may be much more specific like timezone, like user agent which would generate something like this. So this list of examples will have its link in the description below as well as other tweets, so you can analyze it slowly outside of this video. But the main point is the better data you specify for Faker, the more real-life scenario you're actually testing with Faker, which would help you to prevent bugs with that realistic data.

```php
class BlogPostFactory extends Factory
{
    public function definition()
    {
        return [
            // Don't just use fake()->text()
            'title' => fake()->sentence(),
            
            // Generates semantically correct catch phrases
            // Ex. "Right-sized high-level synergy" or "Compatible didactic array"
            'subtitle' => fake()->catchPhrase(),
            
            // Generates timezone strings like "America/New_York"
            'publishing_timezone' => fake()->timezone(),
            
            // Creates realistic browser User Agent strings
            // Ex. "Mozilla/5.0 (Macintosh; Intel Mac OS X 10_7_3 rv:6.0; en-US)
            // AppleWebKit/532.38.3 (KHTML, like Gecko)
            // Version/5.0.5 Safari/532.38.3"
            'created_from_client' => fake()->userAgent(),
            
            // Creates a semantic version number like "2.0.1"
            'editor_version' => fake()->semver(),
            
            // Don't just use a longer fake()->text()
            'content' => fake()->paragraphs(3, true),
            
            // You can limit date/times to only this year
            'published_at' => fake()->dateTimeThisYear(),
            
            // Generates currency amounts like "525.52"
            'sponsorship_amount' => fake()->randomFloat(2, 500, 5000),
            
            // Examples: "Cremin Group", "Nienow Ltd"
            'sponsor_name' => fake()->company(),
            
            // Creates a file path like: "/path/to/file/document.pdf"
            'pdf_path' => fake()->filePath(),
            
            // Creates a MIME type like: "application/pdf", "video/mp4"
            'document_type' => fake()->mimeType(),
            
            // Generates an RGB color in hex format like: #cccccc
            'tag_color' => fake()->hexColor(),
            
            // Customize the period ranges for timestamps
            'created_at' => fake()->dateTimeBetween('-1 year', 'now'),
            'updated_at' => fake()->dateTimeBetween('-1 month', 'now'),
        ];
    }
}
```

### Tip 7

comes from Steve Bauman and he's talking about creating a Laravel package and using Validator inside. But with that example I want to emphasize a different message: that you may use Validator from Laravel not only in controllers and in form requests. Look at an example – in this case it's a Facebook service provider within the package – but look here: `Validator::make()` with two parameters: `$config` and `$rules`, and both are arrays, so `$rules` is an array of validation rules, and `$config` is array from config file. So in this way you may use Validator `make()` anywhere, in a controller, outside of a controller, in some kind of service class, just validate the array with a set of rules which is another array. It is not restricted to usage just in controllers.

```php
// Validating Configuration in Laravel Package

namespace LaravelFacebook\Facebook;

use Illuminate\SupportServiceProvider;
use Illuminate\Support\Facades\Validator;
use Illuminate\Contracts\Foundation\Application;

class FacebookServiceProvider extends ServiceProvider
{
    // ...
    public function register(): void
    {
        $this->app->singleton(FacebookManager::class, function (Application $app) {
            $config = $app['config']->get('services.facebook');
            $rules = [
                'redirect' => 'required|url',
                'config_id' => 'required|string',
                'client_id' => 'required|string',
                'client_secret' => 'required|string',
            ];
            Validator::make($config, $rules)
                ->setException(FacebookConfigException::class)
                ->validate();
            return new FacebookManager($config);
        });
    }
}

namespace LaravelFacebook\Facebook;

use Illuminate\Validation\ValidationException;

class FacebookConfigException extends ValidationException {}
```

### Tip 8

is another quick one – I think I noticed in the code of Laravel Jetstream about pivot tables, many-to-many relationships. Here's an example that if you want to update a field in your pivot table, the extra field, this is how you may do it. So `team` and `users` are belongs-to-many many-to-many relationships and that pivot table contains another column called `role`. So within that team we update the user of team member ID and assign a different role with the method called `updateExistingPivot()`.

```php
class UpdateTeamMemberRole
{
    /**
     * Update the role for the given team member.
     *
     * @param mixed $user
     * @param mixed $team
     * @param int $teamMemberId
     * @param string $role
     * @return void
     */
    public function update($user, $team, $teamMemberId, string $role)
    {
        Gate::forUser($user)->authorize('updateTeamMember', $team);

        Validator::make([
            'role' => $role,
        ], [
            'role' => ['required', 'string', new Role],
        ])->validate();

        $team->users()->updateExistingPivot($teamMemberId, [
            'role' => $role,
        ]);

        TeamMemberUpdated::dispatch($team->fresh(), Jetstream::findUserByIdOrFail($teamMemberId));
    }
}
```

### Tip 9

is about email verification which is a function inside of Laravel, so you can enable that verification after registration, but you can also easily customize the email that has been sent if you want to add your branding or just change the texts inside. And here's an example from an open source project called Lua – inside of `AppServiceProvider` you just overwrite `VerifyEmail::toMailUsing()` and then you define your mail message providing the view blade mail email verification with some parameters, and then inside of that Blade this is the part of the Blade on screen, you may construct full HTML of your code including more parameters like username, URL, and whatever you want to provide inside of that email text.

```php
// lua / app / Providers / AppServiceProvider.php

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Custom email verification template
        VerifyEmail::toMailUsing(function (User $user, string $url) {
            return (new MailMessage)
                ->subject('Verify Email Address')
                ->view('mail.email-verification', [
                    'title' => 'Confirm your email address',
                    'previewText' => 'Please confirm your email address.',
                    'user' => $user,
                    'url' => $url
                ]);
        });
    }
}
```

### Tip 10

went pretty viral – it's about PHP traits. This is kind of a philosophical thought of when should you use a trait, and again it is based on an open source example of when it is used in a Laravel project. The idea is this: I've been using traits personally most often when the code is duplicated, so if I can reuse that trait for multiple Eloquent models, this is my preferred and standard way. But I found this interesting example with a trait for example `HasWorkspaces` – I was expecting that to be used in multiple models, but apparently it's only used in one model. So when I search the GitHub in the same project, it's only model User who has workspaces, and similarly an example of a trait called `WorkspaceUsage` with calculations and it is also used only in one model called `Workspace`. So this is an example of using traits if you want to just offload some bigger functionality from your Eloquent model or your main class. So in this case it serves kind of an include file you can call it, with maybe potential reusability in the future if someone wants to reuse that functionality.

```php
// Trait definition
namespace App\Models\Traits;

use App\Enums\UserRole as UserRole;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Builder;

trait HasWorkspaces
{
    public function workspaces()
    {
        return $this->belongsToMany(Workspace::class, [
            'withPivot' => ['role'],
            'wherePivotNotNull' => ['role'],
            'as' => ['membership'],
            'withTimestamps'
        ]);
    }

    public function isCurrentWorkspace($workspace)
    {
        return $workspace->id === $this->currentWorkspaceId;
    }

    public function allWorkspaces()
    {
        return $this->belongsToMany(Workspace::class, [
            'withPivot' => ['role'],
            'wherePivotNotNull' => ['role'],
            'as' => ['membership'],
            'withTimestamps'
        ]);
    }

    public function currentWorkspace()
    {
        return $this->belongsTo(Workspace::class);
    }

    public function belongsToWorkspace($workspace)
    {
        return $this->belongsToMany(Workspace::class, [
            'withPivot' => ['role'],
            'wherePivotNotNull' => ['role'],
            'as' => ['membership'],
            'withTimestamps'
        ]);
    }

    public function workspaceRole($workspace)
    {
        return $this->belongsTo(Role::class, [
            'withPivot' => ['role'],
            'wherePivotNotNull' => ['role'],
            'as' => ['membership'],
            'withTimestamps'
        ]);
    }
}

// Usage in User model
use App\Models\Traits\HasWorkspaces;

class User extends Model
{
    use HasWorkspaces, Notifiable, HasUuids, InteractsWithMedia;
}
```

### Tip 11

is another quick tip – this video is full of examples – about queues again. I found a good example code illustrating the case of when you would need a queue job. For example, you have a link to redirect to, but you need to log where the link comes from (the visit) and when logging you need to compile the data about that visitor: IP address, then country from IP, user agent, and stuff like that, and that may take time. So instead of doing that in sync within the same controller, the controller looks like this: link validation for permissions and then dispatching the job to log the data, which then resides in queue and may be executed much later, and you don't care about that that much, and then you redirect wherever you need to redirect the user. So basically the outcome for the user is quick, a better user experience. Meanwhile in the background you have a job and inside of that job you have to get the geographical data with a lot of things like `getBrowser()`, `getDevice()`, and other internal functions of `UserAgentService` for example. So a lot of custom logic, but that is happening in the background in the queue.

```php
// Controller
class RedirectController extends Controller
{
    public function __invoke($key, Request $request): RedirectResponse
    {
        $link = Link::where('link', $request->url())
            ->with('workspace')
            ->firstOrFail();

        $reachEventLimit = Gate::inspect('reached-event-limit', $link->workspace);

        $utms = [
            'utm_source' => $request->input('utm_source'),
            'utm_medium' => $request->input('utm_medium'),
            'utm_campaign' => $request->input('utm_campaign'),
            'utm_term' => $request->input('utm_term'),
            'utm_content' => $request->input('utm_content')
        ];

        ProcessLinkStat::dispatchIf(
            $reachEventLimit->allowed(),
            $link,
            $request->userAgent(),
            $request->getLanguages(),
            $request->ip(),
            $request->input('qr') ? true : false,
            $utms,
            $request->header('Referer')
        );

        // If the link has an iOS or Android redirect URL, we need to check the user's OS
        // and redirect to the appropriate URL.
        if ($link->ios || $link->android) {
            $service = new UserAgentService();
            $os = $service->getOS($request->userAgent());

            if ($os === OS::IOS->value && $link->ios) {
                return redirect($link->ios, 302);
            }

            if ($os === OS::ANDROID->value && $link->android) {
                return redirect($link->android, 302);
            }
        }

        return redirect($link->url, 302);
    }
}

// Job
class ProcessLinkStat implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public Link $link,
        public string $userAgent,
        public array $languages,
        public string $ip,
        public bool $qr,
        public array $utms,
        public ?string $referrer
    ) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $service = new UserAgentService();

        // user geo
        $geo = geoip($this->ip);

        LinkStat::create([
            'workspace_id' => $this->link->workspace_id,
            'link_id' => $this->link->id,
            'event' => $this->qr ? Event::QR_SCAN : Event::CLICK,
            'country' => $geo->iso_code,
            'region' => $geo->state_name,
            'city' => $geo->city,
            'browser' => $service->getBrowser($this->userAgent),
            'os' => $service->getOS($this->userAgent),
            'device' => $service->getDevice($this->userAgent),
            'utm_medium' => $this->utms['utm_medium'],
            'utm_source' => $this->utms['utm_source'],
            'utm_campaign' => $this->utms['utm_campaign'],
            'utm_content' => $this->utms['utm_content'],
            'utm_term' => $this->utms['utm_term'],
            'ip' => $this->ip,
        ]);

        $this->link->update([
            'clicks' => $this->link->clicks + 1,
            'last_click' => now(),
        ]);
    }
}
```

### Tip 12

comes from Mohammad Emran and it's about calculating grouped data – creating a specific function inside of, for example, a base model or one model that you want to particularly count, but the goal is for that function to be reusable potentially in multiple models. So for example from controller you could just call that model `::columnCounts()` which would calculate whatever grouping you need. So this is not about grouping that tip is not that much about grouping but about creating a custom function that you may call from wherever multiple times.

```php
// Add to your base model
public static function columnCounts(string $column): array {
    return self::query()
        ->select($column, \DB::raw('COUNT(*) as count'))
        ->groupBy($column)
        ->pluck('count', $column)
        ->toArray();
}

// Usage
Course::columnCounts('level');

// Result:
[
    "beginner" => 10,
    "intermediate" => 20,
    "advanced" => 5
]
```

Finally, I want to finish with two tweets which are not quick tips but links to some valuable resources which went pretty viral on Twitter with more than 100 likes. So this is an article by Vincent Bean about scaling PHP applications – I will just briefly scroll through that, great images illustrating the setups step by step: "Ready?" this is what happens, and then I will leave it for you to read until the end. The link will be in the description below – this is a great article kind of in storytelling way to explain pretty complex concepts. And also another tweet which went unexpectedly viral, which is linked to our own resource, almost 300 likes – so we created a database example, database structure for big e-commerce project in Laravel, and this is a part of our new feature on Laravel Daily called Project Examples. So one of the repositories, the first one actually, is a multi-vendor e-commerce database example. So we try to simulate a typical e-commerce example with this database structure which is pretty big, around 50 tables or so. So here you see products with vendor ID, then product tags, we can scroll up and down, product categories, sessions that come from Laravel, coupons, and many more functions. And the goal here was not just to build the structure and export it to that image, but we also provide the factories and seeders with some fake or realistic data so you would be able to simulate some situations, try to write some queries, measure the performance, optimize, and see if this structure would be a fit for your e-commerce projects in the future or which table you would restructure and for what reason. This is kind of a playground for you for a pretty large database in Laravel. This is free, no membership required, and again the link will be in the description below as well as the links to other tweets mentioned in this video.

What do you think, which one was new to you or the most impressive? As usual, we can discuss in the comments below. That's it for this time and see you guys in other videos.

## February 2025

Hello guys, time for our monthly tradition on this channel: tips and tricks about Laravel from Twitter for the last month. It was pretty hard to squeeze this video in with the huge amount of topics about Laravel 12, cloud, and all the other things, so that's why this video for tips for February isn't out until almost mid-March. But still, in this video, as usual, 10 to 12 tips in roughly 10 minutes or so.

### Tip 1

is a video from Nuno Maduro, and I will link that in the description below. It takes a minute to watch, but basically in case of this code when you have a database transaction and dispatching a job, it's beneficial to change one setting in the database driver for the queues: change `after_commit` to `true` to avoid issues. Watch the full video of Nuno explaining that in more details.

### Tip 2

comes from Punyapal Shah and it's about trait method conflicts. What happens if you use two traits which add some methods and the method name is the same? Ideally you should not get to that situation, but maybe you're using traits from packages for example which are in conflict. So you can actually put the aliases with `insteadof` and `as` with syntax like this. I don't remember personally ever doing that or being in that specific situation, but apparently there is a solution.

```php
// We have two traits, and both define a `delete` method.

class Post {
    use SoftDeletes, Archivable {
        // ✅ Specify which trait's method to use when there's a conflict
        SoftDeletes::delete insteadof Archivable;

        // ❌ Optionally, if you want to use both methods,
        // you can alias the other one with a different name
        Archivable::delete as archive;
    }
}

$post = new Post();
$post->delete(); // ✅ Soft deleting the record...
$post->archive(); // ✅ Archiving the record...
```

### Tip 3

comes from myself on Twitter. In one of the latest versions in Laravel 11.42, they released a new feature by Jason McCreary, creator of Laravel Shift, with a lot of methods that shorten the operations with dates: `wherePast`, `whereFuture`, and a lot of kind of sub-methods for the same methods. Personally, I'm not a huge fan of such Laravel magic, so to speak, but if you prefer it, you can use it from Laravel 11 and 12 as well.

```php
// New methods in Laravel 11.42:

Model::wherePast($columns)

Model::whereNowOrPast($columns)

Model::orWherePast($columns)

Model::orWhereNowOrPast($columns)

Model::whereFuture($columns)

Model::whereNowOrFuture($columns)

Model::orWhereFuture($columns)

Model::orWhereNowOrFuture($columns)

Model::wherePastOrFuture($columns, $operator, $boolean)

Model::whereToday($columns, $boolean = 'and')

Model::whereBeforeToday($columns)

Model::whereTodayOrBefore($columns)

Model::whereAfterToday($columns)

Model::whereTodayOrAfter($columns)

Model::orWhereToday($columns)

Model::orWhereBeforeToday($columns)

Model::orWhereTodayOrBefore($columns)

Model::orWhereAfterToday($columns)

Model::orWhereTodayOrAfter($columns)

Model::whereTodayBeforeOrAfter($columns, $operator, $boolean)

// P.S. $columns may be a string of ONE column,
// or an array of MULTIPLE columns
```

### Tip 4

comes from Laracasts and from Newton Job, who works at Laracasts now to handle tweet tips. This is about Eloquent resources which may be used not only for APIs. Look at this example: there's a `StripePaymentResource` which is `toArray` similarly how you would use that in API, but it is used not in API; it is making the array which is passed to another function of Stripe. Also, the interesting part I've noticed in the official documentation of Laravel: they are called API resources, but the URL for that is "eloquent resources" which doesn't mention API, so you can use it outside of APIs as well.

```php
class StripePaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'amount' => $this->amount,
            'currency' => config('cashier.currency'),
            'customer' => StripeCustomerResource::make($payment->user),
            $this->mergeWhen($payment->account, [
                'stripe_account' => $payment->account,
            ]),
            // ...
        ];
    }
}

// Usage

$response = stripe()->paymentIntents->create(
    StripePaymentResource::make($payment)
);
```

### Tip 5

comes from myself and this is about PHP. I didn't expect that tweet to get so viral with 800 likes, but basically you have three syntax options for this case. For example, you may or may not have that `$title` variable defined with the value, and then you need to check if it is set and then assign the default value otherwise. So majority of people actually prefer the second option; the third one is too much magic, so to speak.

```php
// Classical ternary operator
$title = isset($title) ? $title : "default";

// Shorter with ??
$title = $title ?? "default";

// Even shorter with ??=
$title ??= "default";
```

### Tip 6

comes from Laracasts and from Newton Job again, and in this case it's about Laravel 12. The `request->merge()` operation in Laravel 12 works differently and gives a different result. So here's the zoomed-in version of the same image: `request->merge()` is from Laravel 11 and it doesn't include sub keys; it returns that as a separate thing. In Laravel 12 it's not the case anymore; if you provide the sub-element of the array, it would be merged successfully with two levels.

```php
dump($request->all());
// [
//    'user' => ['first_name' => 'Newton']
// ]

// LARAVEL <= 11.x
$request->merge(['user.last_name' => 'Job']);
// [
//    'user' => ['first_name' => 'Newton'],
//    'user.last_name' => 'Job'
// ]

// LARAVEL >= 12.x
$request->merge(['user.last_name' => 'Job']);
// [
//    'user' => ['first_name' => 'Newton', 'last_name' => 'Job'],
// ]
```

### Tip 7

comes from myself, so I'm mixing Laravel tips and PHP tips. In this case with PHP, I was reviewing one project and noticed this code with `max` and `min` functions, and I realized it was hard for me to understand what the logic is. And this `if` statement is longer but actually more readable. So this is an example of not necessarily and not always you need to shorten the code or use fancy methods if they are provided in the framework or package. Good old `if` statements, `for` loops, and similar structures are readable since the beginning of time and will be readable forever, no matter which tool you use.

```php
// Longer code with 2 if-statements.
if ($quantity < 1) {
    $quantity = 1;
}
if ($quantity > $product->max_quantity) {
    $quantity = $product->max_quantity;
}

// Shorter code below.
$quantity = max(1, $quantity);
$quantity = min($quantity, $product->max_quantity);

// Quicker to read? Yes.
// Easier to understand? HELL no.
```

### Tip 8

comes from Taylor Otwell, who announced that in Laravel 12 there's a new feature called `assertOnlyInvalid` with very simple syntax. It will assert that the given fields are the only fields with validation errors.

```php
If you would like to assert that the given fields are the only fields with validation errors, you may use the `assertOnlyInvalid` method:

$response->assertOnlyInvalid(['name', 'email']);
```

### Tip 9

comes from Punyapal Shah again, and this is an interesting syntax which I haven't used myself, so I learned that as well. So in the `authorize` method of a form request, if I understand correctly, you can inject the current user and route parameters like this with PHP attributes. Even after learning that, I'm not sure I would actually use that because it doesn't seem really readable to me. But yeah, another example of PHP attributes in Laravel – more and more examples of PHP attributes I see for various use cases, including new starter kits and Laravel 12, so you may adopt that logic if you want as well.

```php
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Container\Attributes\RouteParameter;

/**
 * Determine if the user is authorized to make this request.
 */
public function authorize(
    #[CurrentUser] // Injects current user
    ?User $currentUser,
    #[RouteParameter('user')] // Injects route parameter
    User $user
): bool {
    return (bool) $currentUser->can('update', $user);
}
```

The final two tips are actually links to external resources on Twitter. They announced that Laracon EU all talks are available on YouTube, so you can go to the Laracon EU YouTube channel and watch Taylor's keynote, Jess Archer speaking about Nightwatch, and other presentations. And finally, my own tweet announcing the premium tutorial about Laravel security, but three of those tips are free without any membership. So if we open this post:

- The first tip is: don't use `$request->all()` like this – always validate the data and use either `$request->only()` or `$request->validated()`. Otherwise someone would be able to inject the data and you may not like that.

```php
public function store(StoreUserRequest $request) {
    User::create($request->all()); // A BIG NO-NO!!!
    return redirect()->route('dashboard');
}
```

- The second tip is, of course, for raw SQL queries: bind the parameters with question marks and don't do anything like this because you will have SQL injection problems.

- The third tip is: do not leave `APP_DEBUG=true` in production, because otherwise people would see your errors including the internal server data for Laravel, and you do not want to expose that.

```php
# 3. Don't Leave `APP_DEBUG=true` In Production

Leaving `APP_DEBUG` set as `true` can end with serious consequences. If you do that, in case of error the user receives the full information instead of a general message like "Server Error" or "Service Unavailable".

So, they could see sensitive information through detailed error messages, including stack traces, environment variables, database credentials, etc. This information could give an attacker a lot of information for further exploitation.

In other words, `APP_DEBUG=true` will allow users to see the same error information as you see locally.

---

## Internal Server Error

**Illuminate\Database\QueryException**

SQLSTATE[HY000][1049] Unknown database 'project2' (Connection: mysql, SQL: select * from `sessions` where `id` = J4JUEgRe89WyvNDP2T4wRuOumotfpa8mMH5t74n limit 1)
```

I will link the full article with all the other tips in the description below as well. So yeah, these are the tips for February now published in March. Which ones were new to you? Which tips will you actually adopt in your projects? Let's discuss in the comments below. That's it for this time and see you guys in other videos.

## March 2025

Hello guys, time for our monthly tradition which is every month on this channel: tips and tricks about Laravel from Twitter. This month I've gathered and collected and curated around a dozen of tips, so without further ado, rapid fire, let's go!

### Tip 1

comes from Ash Allen. Did you know that there's a method `Number::fileSize()`? For example, if you want to display the number in kilobytes or megabytes or something like that, there's `Number::fileSize()` with different parameters, so you can just specify the bytes. And by the way, did you know that you can represent the number with underscore and also you may define the precision if you want to show megabytes with some digits after the dot? Here's the same image in the zoomed-in version so you would see more clearly.

```php
// You can use the `Number::fileSize` method in your Laravel apps
// to convert file sizes (in bytes) to more human-readable
// representations.

// This is handy for displaying file sizes in your UI!

use Illuminate\Support\Number;

Number::fileSize(bytes: 1024); // 1 KB
Number::fileSize(bytes: 2135); // 2 KB
Number::fileSize(bytes: 2000_000); // 2 MB
Number::fileSize(bytes: 3048_000); // 3 MB
Number::fileSize(bytes: 4000_000_000); // 4 GB

Number::fileSize(bytes: 1024, precision: 2); // 1.00 KB
Number::fileSize(bytes: 2135, precision: 2); // 2.08 KB
Number::fileSize(bytes: 2000_000, precision: 2); // 1.91 MB
Number::fileSize(bytes: 3048_000, precision: 2); // 2.91 MB
Number::fileSize(bytes: 4000_000_000, precision: 2); // 3.73 GB
```

### Tip 2

comes from Harris Raftopoulos and it's about HTTP calls which you can record, so to speak. So for example in your testing, instead of doing `Http::fake()` to fake the requests, if you want to debug the real requests, you can record them kind of upfront and then do something like this. There's a tutorial with this tweet by the same Harris and he provides a real-world example: you start the recording, you perform some kind of API call and then do something else, and then sometime later you can launch `Http::recorded()` and then make some check and make some debugging and log something. Personally, I've never used it; I didn't even know about such feature, but it seems useful in some cases. And by the way, in the description below I will put the links to all those tweets so you can read them with the comments yourself.

```php
Http::record();

Http::recorded(function ($request, $response) {
    // Analyze request/response details
});
```

### Tip 3

comes from Laracasts or from Newton Job, who now works at Laracasts, and this is about 500 error on the API. So if you have a public API, you never know who would consume it and how, and a pretty typical mistake by developers is to not accept `application/json`. This is a typical mistake even for your own APIs while working with Postman – I've noticed that in my own comments on YouTube and in courses. So with this piece of code, the exception would be overridden with actually rendering JSON instead of throwing 500 error. Again, the same image and the zoomed-in version so you would see more clearly.

```php
bootstrap/app.php

->withExceptions(function (Exceptions $exceptions) {
    $exceptions->shouldRenderJsonWhen(
        fn ($request) => $request->is('api/*') || $request->expectsJson()
    );
});
```

### Tip 4

comes from Ash Allen again. He's repeating guest in this video, and in general you probably notice the same people month after month tweeting, so I suggest to follow them personally to get those tips first before I do a monthly video. So when you run `route:list`, you may specify `--only-vendor` for example, and that would list only the routes from the packages. So this is the result – a bit blurry, maybe I should zoom it even more. In this case you see routes from Ignition and from a package by Ash himself. There's also an opposite key: if you provide `route:list --except-vendor`, it would show only your app routes excluding the vendor routes. If you don't provide any key, then it shows both.

### Tip 5

comes from Aniket Magadum, also a regular guest of this monthly series. So if you see the data with Faker, by default the Faker locale is English (US). But when seeding the data with different Faker locale – let me zoom in – if you provide `APP_FAKER_LOCALE=en_IN` for example (India), the result: foreign names, phone numbers, and addresses may be drastically different. So if you want to provide more local and more culturally fit results for testing for your clients, just change the locale of Faker.

```php
<?php

echo "Before (en_US Locale):\n";
echo "Name: " . fake()->name . " // Aliya Nader PhD\n";
echo "Phone: " . fake()->phoneNumber . " // 929-259-2193\n";
echo "Address: " . fake()->address . " // 5441 Keven Track, Florianfort, PA 72096-9722\n";
echo "Email: " . fake()->email . " // corrine36@rau.com\n";

// Set Faker locale in .env
// APP_FAKER_LOCALE=en_IN

echo "After (en_IN Locale):\n";
echo "Name: " . fake()->name . " // Ritika Mehta\n";
echo "Phone: " . fake()->phoneNumber . " // +91 68 28116154\n";
echo "Address: " . fake()->address . " // 55, VivekGarh, Thiruvananthapuram - 440724\n";
echo "Email: " . fake()->email . " // fkamdar@kanda.com\n";
```

### Tip 6

comes from Liam Hammett and it's not even a Laravel tip – Laravel was the last step of a series of how to implement calculating the distance with various languages. So first Liam implemented it in PHP and this is called Haversine formula. It's about proximity to target location and there's a mathematical formula for that: latitude and longitude, and second latitude and longitude. And this is how it would look in PHP – the distance. And now we get back to the original Laravel Eloquent query: almost the same thing but with scope for Eloquent model like this. This Haversine becomes a condition which you put inside of a raw query, and the goal for this Eloquent scope is not to calculate the distance but find nearby drivers according to that distance.

```php
function haversine(float $lat1, float $lon1, float $lat2, float $lon2): float
{
    // Convert degrees to radians
    $lat1 = deg2rad($lat1);
    $lon1 = deg2rad($lon1);
    $lat2 = deg2rad($lat2);
    $lon2 = deg2rad($lon2);

    // Differences
    $dLat = $lat2 - $lat1;
    $dLon = $lon2 - $lon1;

    // Haversine formula
    $a = sin($dLat / 2) ** 2 + cos($lat1) * cos($lat2) * sin($dLon / 2) ** 2;

    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

    // Distance
    return 6371 * $c;
}

// Example usage
$distance = haversine(40.7128, -74.0060, 34.0522, -118.2437); // NYC to LA
```

```php
<?php

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class User extends Model
{
    public function scopeNearbyDrivers(Builder $query, $latitude, $longitude, $radius = 50)
    {
        $haversine = '(6371 * acos(cos(radians(?)) * cos(radians(latitude)) * cos(radians(longitude) - radians(?)) + sin(radians(?)) * sin(radians(latitude))))';

        return $query->where('role', UserRole::DRIVER)
            ->whereRaw("$haversine < ?", [$latitude, $longitude, $latitude, $radius])
            ->select('users.*')
            ->selectRaw("$haversine AS distance", [$latitude, $longitude, $latitude])
            ->orderBy('distance');
    }
}
```

### Tip 7

comes from Punyapal Shah here, and this is about a method called `Str::swap()`. This is an example from Laravel: swap "Tacos" with "Burritos" and "great" with "fantastic". And the documentation says that it's using PHP function `strtr` under the hood. But also I want to point Punyapal's comment down below that you may probably use multiple things with `str_replace` as well. I'm not sure if those two are absolutely identical, so if you know the answer put it in the comments below. But this is quite a typical thing that you may use a PHP function or you may use another PHP function for strings or arrays, or there are helpers in Laravel. And it's a typical question: are Laravel helpers slower because they use framework instead of native functions? And sometimes theoretically yes, they are slower by definition because they come through layers, but in real applications for just string manipulation you wouldn't feel that slowness unless you're running like billions of operations. And Laravel helpers often provide a better syntax for readability. Again, it's a personal preference and depends on the function, and `Str::swap()` is just one example of that.

```php
# Str::swap()

The `Str::swap` method replaces multiple values in the given string using PHP's `strtr` function:

use Illuminate\Support\Str;
$string = Str::swap([
    'Tacos' => 'Burritos',
    'great' => 'fantastic',
], 'Tacos are great!');
// Burritos are fantastic!
```

### Tip 8

comes from Zacharias Creutznacher here, and this is kind of a reminder: what is multi-tenancy in general? This is one of the hottest topics ever in Laravel or in any framework – how to build multi-tenant applications. And the thing is that definition of multi-tenancy and tenant in general may be very complex with multiple databases, teams, and stuff like that, or it could be just a field in the database table like `team_id` or a user ID. User maybe tenant as well; tenant doesn't necessarily have to be a team or a company. So in this case what Zacharias is suggesting for simple cases: just add `team_id` field to whatever table you're working with, then have current `team_id` for each user, and then add scope to each model where you want to use that multi-tenancy. And then inside of that model within scope, when saving the data it would set the `team_id`, and when querying the data it would query by that `team_id`. This is kind of the most simple implementation of multi-tenancy for simple cases.

```php
// HasTeamScope.php
namespace App\Concerns;

use Illuminate\Database\Eloquent\Builder;

trait HasTeamScope
{
    public static function bootHasTeamScope(): void
    {
        parent::addGlobalScope('team', function (Builder $query) {
            if (auth()->check()) {
                $query->where('team_id', auth()->user()->current_team_id);
            }
        });

        static::saving(function ($model) {
            if (auth()->check()) {
                $model->team_id = auth()->user()->current_team_id;
            }
        });
    }

    // Project.php
    namespace App\Models;

    use App\Concerns\HasTeamScope;

    class Project extends Model
    {
        use HasTeamScope;

        // ...
    }

    // only returns projects which has the auth users team id
    Project::all();

    // automatically adds team_id as an attribute
    Project::create([
        'name' => 'new project'
    ]);
}
```

And here's an alternative with context:

```php
// HasTeamScope.php
namespace App\Concerns;

trait HasTeamScope
{
    public static function bootHasTeamScope(): void
    {
        parent::addGlobalScope('team', function (Builder $query) {
            if ($teamId = Context::get('team_id')) {
                $query->where('team_id', $teamId);
            }
        });

        static::saving(function ($model) {
            if ($teamId = Context::get('team_id')) {
                $model->team_id = $teamId;
            }
        });
    }

    // SetTeamContext.php
    namespace App\Http\Middleware;

    class SetTeamContext
    {
        public function handle(Request $request, Closure $next)
        {
            if (auth()->check()) {
                Context::set('team_id', auth()->user()->current_team_id);
            }
            return $next($request);
        }
    }

    // Project.php
    namespace App\Models;

    use App\Concerns\HasTeamScope;

    class Project extends Model
    {
        use HasTeamScope;
        // ...
    }

    // CreateProjectJob.php
    namespace App\Jobs;

    class CreateProjectJob implements ShouldQueue
    {
        use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

        public function handle()
        {
            // automatically adds team_id as an attribute
            Project::create([
                'name' => 'new project'
            ]);
        }
    }

    // controller
    dispatch(new CreateProjectJob());
```

### Tip 9

comes from Aniket Magadum again, repeating in the same video. It's about testing the responses. If you for example encounter some bug, so response isn't as expected, and then you can dump the response in many other ways, not just `dd`. You can `dump()` or `dd()` and which part do you want to dump: the body, the JSON, the headers, whatever you want. And `dd` methods will stop right away after dumping, and `dump` will just well dump to the terminal and then proceed with other tests.

```php
Laravel's TestResponse class helper methods - @magadum_aniket

use App\Models\User;
use function Pest\Laravel\actingAs;

it('returns the authenticated user profile', function () {
    $user = User::factory()->create();

    $response = actingAs($user)->get('/api/profile');

    // Assertions
    $response->assertOk()
        ->assertJsonPath('data.email', $user->email);

    // Debugging helpers (uncomment when needed)
    $response->dump();
    $response->dumpHeaders();
    $response->dumpBody();
    $response->dumpJson();
    $response->dumpSession();

    // Stopping execution after debugging
    $response->ddHeaders();
    $response->ddBody();
    $response->ddJson();
    $response->ddSession();
});
```

### Tip 10

comes from Jordan Dalton and this is an example how we can use PHP enums with route binding in Laravel. Again, let's take a look at the zoomed-in version. So there's the enum and then in your route you may provide the enum as a parameter. It doesn't have to be an Eloquent model for route model binding; there's also route enum binding. And what it does – not just forming the route but also adds validation. So if there's a value which is not in the enum values, then Laravel would automatically return 404 like in the route model binding with Eloquent models.

```php
<?php

namespace App\Enums;

enum Category: string
{
    case Fruits = 'fruits';
    case People = 'people';
}

// Then in your routes file...

use App\Enums\Category;
use Illuminate\Support\Facades\Route;

Route::get('/categories/{category}', function (Category $category) {
    return $category->value;
});
```

### Tip 11

comes from Aniket Magadum again, third time in this video, but it's so good that I didn't want to miss that. So there's a method called `getDirty()` in Eloquent that contains all the changes for your order like this. Again let's zoom in – so these would be the contents of `$order->getDirty()` if you call that. But did you know there's also one more method, `getChanges()`, that saves the changes after the update, after it's saved in the database? So you can get not the full model but only the fields that were actually changed in the last update operation.

```php
getChanges() method in Laravel Eloquent - @magadum_aniket

<?php

$order = Order::find(1);

$order->status; // processing
$order->amount; // 250.00

$order->update([
    'status' => 'completed',
    'amount' => 275.00,
]);

$order->getChanges();

/*
[
    'status' => 'completed',
    'amount' => 275.00,
]
*/
```

### Tip 12

comes from Oussama Mater here, and if you create Artisan commands, you may be interested in the prompts for missing input functionality. Again let's zoom in – and if your command implements `PromptsForMissingInput`, here is the input for user. And if someone launches the command with just `mail:send` not providing the user, then Artisan command would prompt it like this.

```php
<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Contracts\Console\PromptsForMissingInput;

class SendEmails extends Command implements PromptsForMissingInput
{
    /**
     * @var string
     */
    protected $signature = 'mail:send {user}';

    public function handle(): void
    {
        $user = $this->argument('user');

        // ...
    }
}

// If the "user" argument is not provided, Laravel automatically prompts for it.
// php artisan mail:send
// What is the user?
// oussama
```

### Tip 13

comes from Gary Clarke – not that much about Laravel but about Composer scripts. So if you tend to run a few commands each time, for example on checking something, you may specify that as an array of commands like `vendor/bin/phpstan`, `php artisan test`, something else. And then when you run `composer test` it would execute everything inside of that array. And by the way, side note: follow Gary if you're interested in microservices. So many people are asking me to create some content about microservices, but I'm not an expert in that field, and Gary is creating a course about microservices. By the time this video airs, that course is probably already released, and there are a few videos on YouTube from what I remember by Gary explaining the fundamentals. So yeah, follow his Twitter and watch his videos on microservices.

```json
Composer Scripts

"scripts": {
    "test": [
        "vendor/bin/phpstan",
        "php artisan test"
    ]
}

composer test
```

The final thing in this video – I want to remind you that on the Laravel Daily website we have a free learning roadmap for Laravel developers, which is very detailed, point by point, with links to official Laravel docs. And also on top we have kind of an overview of the ecosystem: what does it mean to be a full-stack developer and what are the different paths, with links to our own courses. And as you can see, all courses are Laravel 12, so we updated recently 12 courses to Laravel 12 which is a symbolic number. So I will link that roadmap in the description below so you may check that out and see for yourself which part is the most relevant to you. That's it for this time and see you guys in other videos.

## April 2025

Hello guys. Time for good old tradition on this channel. Once a month I gather tips and tricks from Twitter into one video for the last month. So this time I gathered 10 random Laravel tips and tricks from Twitter for April. Let's dive into them.

### Tip 1

comes from Axel Libori Roch and it's about seeders and about the possibility to run seeders on different environments. For example, you need categories to be seeded on all environments. But if it's not production, then you also seed admins and posts. And also here you can change `isProduction()` to `isLocal()` for example and it depends on the value of `APP_ENV` in `.env` file.

```php
// DatabaseSeeder.php

declare(strict_types=1);

namespace Database\Seeders;

use Database\Seeders\Data\CategoriesTableSeeder;
use Database\Seeders\Mock\AdminsTableSeeder;
use Database\Seeders\Mock\PostsTableSeeder;
use Illuminate\Database\Seeder;

final class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            CategoriesTableSeeder::class,
        ]);

        if (! app()->isProduction()) {
            $this->call([
                AdminsTableSeeder::class,
                PostsTableSeeder::class,
            ]);
        }
    }
}
```

### Tip 2

is very short from Newton Job from Laracasts. How to test if email is working. Here's the zoomed-in version of the same image. Basically, `Mail::raw()` just will send this text to your email. This is probably the quickest way to test if you configured email correctly without creating any mailables, notifications, or any more files than this. You can run it in `php artisan tinker` for example, or just put it randomly in your routes as a callback function.

```php
// php artisan tinker

Mail::raw('Did you get this?', function ($message) {
    $message->subject('Testing')->to('newton@laracasts.com');
});
```

### Tip 3

comes from Hiren Keraliya and he's talking about `validateWithBag` in Laravel validation. For many years I didn't understand that concept of "bag" and why you would need that. But from documentation you can see the example of `validateWithBag` for post which also doesn't say much of when would you need to use it. But Hiren explains it brilliantly: if you have multiple forms on your page and you want to call validation separately, then if you use bags of validation, login errors won't mess with your registration form errors. And recently, I've been posting similar things on Twitter and here on YouTube in short – taking something from the docs and then explaining it with real example. What is the impact? What actually happens when you run some function? I even have a hashtag on Twitter for that – "practical Laravel docs" or "docs with screenshots." So great job by Hiren explaining when you would use the feature.

```php
# Automatic Redirection

// If you would like to create a validator instance manually but still take advantage of the automatic redirection offered by the HTTP request's `validate` method, you may call the `validate` method on an existing validator instance. If validation fails, the user will automatically be redirected or, in the case of an XHR request, a JSON response will be returned:

Validator::make($request->all(), [
    'title' => 'required|unique:posts|max:255',
    'body' => 'required',
])->validate();

// You may use the `validateWithBag` method to store the error messages in a named "error bag" if validation fails:

Validator::make($request->all(), [
    'title' => 'required|unique:posts|max:255',
    'body' => 'required',
])->validateWithBag('post');
```

### Tip 4

comes from myself and it's about extra security layer for returning HTTP status code. For example, in the policies, by default, if the policy returns `false`, then the automatic response is `403` status code, which means forbidden, which actually means that the resource exists, but you don't have the permission to view it or to update it. But maybe you want to add another layer and return `404`, which would mean that the resource may or may not exist, which would kind of hide another information from potential hackers. So this is code example from policy – zoomed-in version. So you return either `Response::allow()` or `Response::denyAsNotFound()`.

```php
// app/Policies/ProjectPolicy.php
class ProjectPolicy
{
    public function view(User $user, Project $project): Response
    {
        // If user isn't a member, don't even reveal the project exists
        return $project->team->hasUser($user)
            ? Response::allow()
            : Response::denyAsNotFound(); // This returns a 404 instead of 403
    }
}

// ProjectController
public function show(Project $project)
{
    Gate::authorize('view', $project);

    return view('projects.show', compact('project'));
}
```

### Tip 5

comes from Punyapal Shah. And by the way, the sunlight outside is very weird today, so it goes up and down in and out of clouds, so I imagine this video will be with very different colors behind my face just because of the sun. Anyway, back to Laravel: rendering Blade fragments. Did you know about that? Again, the zoomed version, but this is actually a screenshot from the docs. So you can define the fragment and then you may define that only that fragment should be included in the response. Personally I never remember using that or having the case for that. The docs mention Turbo and htmx. So for me it's just cool thing to know. I wouldn't know where I would use it but still wanted to share it because the tweet got a lot of likes on Twitter.

```php
# Rendering Blade Fragments

// When using frontend frameworks such as Turbo and htmx, you may occasionally need to only return a portion of a Blade template within your HTTP response. Blade "fragments" allow you to do just that. To get started, place a portion of your Blade template within `@fragment` and `@endfragment` directives:

@fragment('user-list')
    <ul>
        @foreach ($users as $user)
            <li>{{ $user->name }}</li>
        @endforeach
    </ul>
@endfragment

// Then, when rendering the view that utilizes this template, you may invoke the `fragment` method to specify that only the specified fragment should be included in the outgoing HTTP response:

return view('dashboard', ['users' => $users])->fragment('user-list');

// The `fragmentIf` method allows you to conditionally return a fragment of a view based on a given condition. Otherwise, the entire view will be returned:

return view('dashboard', ['users' => $users])
    ->fragmentIf($request->hasHeader('HX-Request'), 'user-list');

// The `fragments` and `fragmentIf` methods allow you to return multiple view fragments in the response. The fragments will be concatenated together:

view('dashboard', ['users' => $users])
    ->fragments(['user-list', 'comment-list']);

view('dashboard', ['users' => $users])
    ->fragmentsIf($request->hasHeader('HX-Request'), ['user-list', 'comment-list']);
```

### Tip 6

comes from Oussama Mater and it's about monitoring failed jobs. There are a few different ways to monitor failed jobs and I haven't seen this approach – again the zoomed-in version. So in the `AppServiceProvider` you may define in the boot `Queue::failing()` and define the global behavior for any failing job. From that you get information about event, about exception, about the job itself, and you may want to notify someone for any jobs. Of course, you can set those notifications and behavior for each job separately, but this would be kind of like a global behavior. And also, Oussama suggests that you can even specify some kind of interface for certain jobs to be notifiable. In this case, the code wouldn't work because `$notifiable` isn't present here in any parameter from what I understand. So, this is just the concept that you can set that globally in the `AppServiceProvider`.

```php
<?php

namespace App\Providers;

use Illuminate\Support\Facades\Queue;
use Illuminate\Support\ServiceProvider;
use Illuminate\Queue\Events\JobFailed;
use App\Jobs\Contracts\ShouldNotifyOnFailures;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Queue::failing(function (JobFailed $event) {
            $event->exception->getMessage(); // Exception message
            $event->job->getName(); // Job class
            $event->job->getRawBody(); // Job body
            $event->exception->getTraceAsString(); // Exception trace

            // You can even mark the jobs with a contract to decide
            // whether to send notifications or not
            if ($event->job instanceof ShouldNotifyOnFailures) {
                $notifiable->notify(new JobFailedNotification($event));
            }
        });
    }
}
```

### Tip 7

comes from myself and let's talk again about APIs and status codes and `404` error messages which may be insecure – maybe "insecure" is not the right word – but let's see the default behavior. If you return `404` with route model binding, this is the default, so the message itself tells that we're using Laravel and what is the path to our models, which may be useful information in theory for potential hackers. A much better way is to have something like this: just "something not found" and more information but not revealing that we have Laravel under the hood. And this is the code for that in the `bootstrap/app.php` file where we define exceptions. Since Laravel 11, you get to define `ModelNotFoundException`. And interestingly, we need to get `previous` because by default it throws `HttpNotFoundException` from Symfony, so we need to check the previous exception, which is `ModelNotFoundException`. From there we can get the name of the model and after some string operations would transform it into "Order" and then parse it as a variable.

```php
// bootstrap/app.php
->withExceptions(function (Exceptions $exceptions) {
    $exceptions->renderable(function (Throwable $e) {
        $previous = $e->getPrevious();
        if ($previous instanceof ModelNotFoundException) {
            $fullModel = $previous->getModel();
            // App\Models\Order

            $model = str($fullModel)->afterLast('\\');
            // Order

            return response()->json([
                'errors' => $model . ' not found',
                'status' => Response::HTTP_NOT_FOUND,
            ], Response::HTTP_NOT_FOUND);
        }
        // ... other exceptions
    });
});
```

### Tip 8

comes from ayzerobug. It's about `whereNot` and `whereNull`, and this is an interesting thing, kind of a silly thing, but it may cost you so dearly if you don't notice it. Let me zoom in again. So this is the code. If you just check for `whereNot('sender_id', $user->id)` and that `sender_id` may be `null`, that `null` will not be taken into account. So this is – it's called accurate query – the method `whereNot` or `whereNull`. So as the tweet points out, `null` is not a value, it is not `true`. Again it sounds like fundamental thing but sometimes you may skip it, forget it, or maybe just not think about the case where the value in the database may be `null` and your condition may not work the way you intended.

```php
<?php

namespace App\Services\Messaging;

use App\Models\User;

class MessageService
{
    public function inaccurateQuery(User $user)
    {
        $unreadMessages = Message::whereNot('sender_id', $user->id)
            ->canBeSeenBy($user)
            ->notSeenBy($user)
            ->count();
    }

    public function accurateQuery(User $user)
    {
        $unreadMessages = Message::query()
            ->where(function ($query) {
                $query->whereNot('sender_id', $user->id)->orWhereNull('sender_id');
            })
            ->canBeSeenBy($user)
            ->notSeenBy($user)
            ->count();
    }
}
```

### Tip 9

comes from Aniket Magadum and this is a configuration option `binary_operator_spaces` by Pint. This is kind of a quick thing. If you prefer this styling of arrays, then `align_single_space` will allow you to reformat it with Pint automatically. The opposite option which is the default is called `single_space` and it would format the arrays like this.

```php
// Pint binary_operator_spaces rule configuration

// Before (default: single_space)
return [
    'id' => 1,
    'name' => 'Aniket',
    'email' => 'aniket@example.com',
    'is_admin' => true,
];

// After (with align_single_space)
return [
    'id'       => 1,
    'name'     => 'Aniket',
    'email'    => 'aniket@example.com',
    'is_admin' => true,
];
```

### Tip 10

comes from Newton Job from Laracasts. Again, this is a very handy method called `owns`, which you may add to your user model for shorter syntax elsewhere. This is the zoomed-in version. So whether the user owns the model – this is very flexible with model object and relation name – and it calls `is()` which doesn't query the database and just compares the objects. So the usage is this: `$user->owns()` and then the object of that Eloquent model. It's very, very readable. For example, you can use this in the policies. That said, I'm not a huge fan of doing some kind of shortcut syntax, new methods, because for new developers on the team, they may be new, maybe unclear, and they would wonder where that comes from. Maybe it's a package or something else. But if you prefer such short-term methods, this is a very good candidate to become a part of your `User` model.

```php
class User extends Authenticatable
{
    /**
     * Determine if the user owns the given model.
     */
    public function owns(Model $model, $relation = 'user'): bool
    {
        return $model->$relation()->is($this);
    }
}

// Usage

$user->owns($order);
$user->owns($team);
$user->owns($book, relation: 'author');

// OrderPolicy.php

public function view(User $user, Order $order): bool
{
    return $user->owns($order);
}
```

So yeah, that's it. 10 tips for this time. Which one did you prefer or what new have you learned? Let's discuss in the comments below.

## May 2025

Hello guys, time for our monthly tradition on this channel. Tips and tricks about Laravel for the last month that I collected on Twitter. Today I have 14 tips and tricks for you in a rapid-fire way as usual. But if any of those tips is more interesting to you and you want me to dive deeper, let me know in the comments and I may shoot separate videos on some of the topics. Also, I will announce that I will take a little bit of a break from this channel for the rest of this week. I will be traveling to London to Laravel Live UK where I will look closely at Filament 4 announcement and its details and more topics and I will cover that next week on this channel.

So let's begin with ### Tip 1
and this is actually a LiveWire optimization story – a thread by Quentin Gabriele. He found unexpected performance bottleneck in LiveWire and if we scroll down – and I will link all the tweets in the description below and you may read them in full – but this is basically the main thing: `getComputedPropertyNames()` was called too many times. And the actual reason, as Quentin is saying, every time you access a computed property in LiveWire, it runs a method that resolves all the available computed methods in your component. So yeah, the main tip from that is be careful with computed properties if you have a lot of them and check the full thread by Quentin for more details.

### Tip 2

comes from myself. It's a quick way to introduce a middleware to throttle some of the routes, for example, registration or login to protect from bots and spammers. It's very easy. Just add middleware `throttle`, how many times per one minute. And this is not only a technical tip, also why you would want to do that is to avoid overwhelming your queue and extra bills from providers if you're sending SMS messages or emails after the registration.

```php
// routes/web.php:
Route::post('/register', RegisterController::class)
    ->middleware('throttle:6,1')
    // ^ max 6 attempts in 1 minute
    ->name('register');
```

### Tip 3

comes from Steve Bauman and he's talking about a new validation rule called `in_array_keys` in Laravel 12. And this is the example. So in this case, the validation rule checks if `config` array contains at least one of those three: either `api_key` or `access_token` or `oauth_token`. Pretty practical example. In general I like that new features or new syntax options are released with very practical examples instead of just "foobar" or "hello world" in the code.

```php
$validator = Validator::make($request->all(), [
    'config' => 'array|in_array_keys:api_key,access_token,oauth_token',
    'config.api_key' => 'nullable|string|min:32|max:64',
    'config.access_token' => 'nullable|string|min:40',
    'config.oauth_token' => 'nullable|string|starts_with:oauth_',
]);
```

### Tip 4

comes from myself and this is another thing about Laravel 12, a new `toResource` thing. I shared that already on this channel in a YouTube short from what I remember. But I want to emphasize one thing. So this new syntax in Laravel 12 allows you to not do `return new UserResource()`; instead from Eloquent model or Eloquent collection you do `toResource()`. And if you have that resource with the naming convention like `UserResource` in the `app/Http/Resources` folder, then Laravel will automatically find it. But this is not only about automating the finding process. It's also no import on top. So when you're doing `UserResource` or `UserResourceCollection`, you need to autocomplete with your IDE or manually add `use` on top. With `toResource` you don't need to add anything anywhere. So just from that point of view, it may be more convenient.

```php
// Old way - need to import the resource class
use App\Http\Resources\UserResource;

Route::get('/users/{id}', function (string $id) {
    return new UserResource(User::findOrFail($id));
});

// New way - no import needed!
Route::get('/users/{id}', function (string $id) {
    return User::findOrFail($id)->toResource();
});

// Works with collections too! Laravel automatically
// finds the right UserCollection class
Route::get('/users', function () {
    return User::all()->toResourceCollection();
});
```

### Tip 5

comes from Axel Libori Roch and this is about the cases where you want to fake the data but somehow in a realistic way. So for realistic avatars you may use something like this. Here's the zoomed-in version of the code in the factory in the `configure()` method. After creating in this case creating user record in user factory, you may call the API of "this person does not exist". It's not even an API, you just call the URL like this. If I refresh a few times, a few more pictures appear. I'm actually not sure if that person really does not exist. So, comment below if you know more about this project, but I thought it was just a cool tip to make avatars more realistic.

```php
declare(strict_types=1);

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

/**
 * @extends Factory<\User>
 */
final class UserFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            // ...
            'profile_picture' => null,
        ];
    }

    public function configure(): UserFactory
    {
        return $this->afterCreating(function (User $user): void {
            $response = Http::get('https://thispersondoesnotexist.com');

            $imageName = 'profile-picture.jpg';

            Storage::disk('public')->put('your-path/'.$imageName, $response->body());

            $user->update([
                'profile_picture' => 'your-path/'.$imageName,
            ]);
        });
    }
}
```

### Tip 6

comes from myself and it's about updating the Eloquent model. I'm not sure whether this tweet became popular with 139 likes because of the tip itself or because I presented it in a meme, but the main message is this: `touch()` method on Eloquent model will update the specified column value with `now()`. These are identical:

```php
$user->verified_at = now();
$user->save();

$user->touch('verified_at');
```

And if you don't specify any column, it would touch or update the `updated_at` column. Simple. For readability, you may prefer still the two-line way, but I just shared it on Twitter and apparently a lot of people liked it.

### Tip 7

comes from Ash Allen and it's about PHP, not about Laravel. Did you know that `str_replace()` function may accept an array of strings? Again, the zoomed-in version of the picture: `$keywords` is an array where for example you want to replace "laravel" to "UPDATED" in all of those strings. And this would be the result. It's one of those examples where a PHP language function is powerful and totally usable. You don't have to necessarily have `Str` helper from Laravel. And this was one of my points for the course called "PHP for Laravel Developers" released a few years ago but still relevant. So in Laravel you may use a lot of PHP features like try-catches, if-else and others which are kind of fundamentals, but there are quite a lot of details that people don't know, including for example one of the tutorials was about string functions and similar array functions. So Ash is presenting one of those kind of less known features of a well-known PHP function. And another kind of side note on PHP versus Laravel: recently on Laravel Daily, we published an article called "Large open-source projects built with PHP without any framework". So there's no Symfony or Laravel. So we found seven big projects like this and we listed them in this article. I will link that in the description below. It's free, no membership required.

```php
// You can pass an array to the "str_replace" function in PHP and
// it will perform the replacement on each entry in the array.

// Here's an example of replacing "laravel" with "UPDATED":

$keywords = [
    'laravel development',
    'laravel framework',
    'laravel web dev',
    'php development',
];

$copiedKeywords = str_replace(
    search: 'laravel',
    replace: 'UPDATED',
    subject: $keywords,
);

// $copiedKeywords will now be:

// [
//    'UPDATED development',
//    'UPDATED framework',
//    'UPDATED web dev',
//    'php development',
// ]
```

### Tip 8

comes from myself and I tweet a lot about #practicalLaravelDocs. So I gather Laravel docs topics and then come up with a different example than the default docs and I've collected the most popular ones. This one got 130 likes. So this is the example of Eloquent accessor. But what some developers don't realize is that you can combine accessor from different attributes of the same model. So it doesn't have to be one attribute or the same attribute transformed (like for example first name uppercased could be an example accessor) but also full address with multiple attributes is also possible.

```php
// User model with separate address columns
class User extends Model
{
    protected function fullAddress(): Attribute
    {
        return Attribute::make(
            get: fn (mixed $value, array $attributes) =>
                "{$attributes['street']}, {$attributes['city']}, {$attributes['state']} {$attributes['zip']}"
        );
    }
}

// Now you can access the combined value as a single property
$user = User::find(1);
echo $user->full_address; // "123 Main St, Anytown, CA 90210"

// This works in views, API responses, etc.
// No need to concatenate columns manually each time
```

### Tip 9

– we're not running away from attributes. Attributes is actually a property in Eloquent model if you want to set the default values for Eloquent fields (database columns) but not in the database. The default most common place to do that is in Laravel migration: so `default(false)` or `default(0)` or default whatever. But did you know you may also do that on Eloquent level? So then for example you may change the default value logic in the code without touching the database. So for example you change your mind or client change their mind and then from now on from tomorrow's deployment for example the default value should be different, and for that you just change the Eloquent model logic and all the records of the same database table stay with older defaults. So sometimes in some cases doing that in the database is more flexible, but doing it in the model gives you code-level control.

```php
class Product extends Model
{
    // Default values for attributes - stored in the DB this way
    // if not otherwise specified
    protected $attributes = [
        'status' => 'draft',
        'featured' => false,
        'options' => '[]', // For a JSON column
        'view_count' => 0,
    ];
}
```

### Tip 10

comes from Freek Van der Herten from Spatie. So did you know that Laravel has a `Timebox` class? And even if you notice that class being released, it's not really obvious when and in what cases you would use that. So in this case, the zoomed-in version ensures that this call happens in at least 100 milliseconds, even if it actually takes fewer amount of milliseconds. So here's the documentation about it: that class ensures that given callback always takes a fixed amount of time. And this is kind of a security prevention as you can see in the docs. So this is an example from Freek related to one-time password in the project by Spatie.

```php
class ConsumeOneTimePasswordAction
{
    /**
     * @param Authenticable&HasOneTimePasswords&Model $user
     */
    public function execute(
        Authenticable&Model $user,
        string $password,
        Request $request
    ): ConsumeOneTimePasswordAction {
        return new Timebox()->call(
            $this->consumeOneTimePassword($user, $password, $request),
            microseconds: CarbonInterval::milliseconds(100)->microseconds,
        );
    }
}
```

### Tip 11

is also about Eloquent and also comes from myself and this is such a classical thing but I saw so many people liked it that it's kind of worth repeating – maybe some of you would not know that you can specify `with()` relationship and specify the columns of that related table. But also don't forget as the comment says to specify the ID because otherwise it may not work. Just try it out yourself and see what happens.

```php
// Before: Loading ALL columns (wasteful)
$books = Book::with('author')->get();
foreach ($books as $book) {
    echo $book->author->name;
}

// After: Loading only the columns you need
$books = Book::with('author:id,name,book_id')->get();
foreach ($books as $book) {
    echo $book->author->name;
}

// Note: Always include 'id' and any foreign key columns
```

### Tip 12

comes from Oussama Mater. And with config, you may want to wrap the config in classes. Let's take a look at an example. And here's the zoomed-in version of the class called `ScrapingBeeConfig`, which uses the config under the hood as a helper (`config()->boolean()`, `config()->string()` and others). But also it may have internal methods for more complex logic or for repeating logic. And then instead of referencing that by `config()` with string and dot notation, you reference that with class which is autocompleted with your IDE. This is kind of a general thing of object-oriented programming. If you have more complex logic with like a few lines or a few conditions, it may be worth to create a method just for clearer naming. For those of you who would consume that method, who don't really care about what's inside, they want to just know "is enabled or not" – just call that method and the logic is hidden in the config class.

```php
namespace App\Support\Config;

use Exception;

final class ScrapingBeeConfig
{
    public static function isEnabled(): bool
    {
        return config()->boolean('services.scrapingbee.enabled');
    }

    public function getApiKey(): string
    {
        return config()->string('services.scrapingbee.api_key');
    }

    public function getApiUrl(): string
    {
        return config()->string('services.scrapingbee.api_url');
    }

    public function isConfigured(): bool
    {
        return self::getApiKey() !== null && self::getApiUrl() !== null;
    }

    public function ensureConfigured(): void
    {
        if (! self::isConfigured()) {
            throw new Exception('ScrapingBee is not configured');
        }
    }
}

Route::get('/', function () {
    // Using this in many places becomes painful over time
    return config('services.scrapingbee.enabled');

    // With a dedicated class, your config becomes cleaner and much easier
    // to manage and update
    return ScrapingBeeConfig::isEnabled();
});
```

### Tip 13

comes from Axel Libori Roch (repeating guest in this video) and he shares a tip which is also kind of a classic and obvious but so practical. If you have files associated with your Eloquent models, you may create an observer so on `deleted` and `forceDeleted` events automatically delete the related files. An example that Laravel tips don't have to be groundbreaking or very complex. Practical tips are also great.

```php
PostObserver.php

declare(strict_types=1);

namespace App\Observers;

use App\Models\Post;
use Illuminate\Support\Facades\Storage;

final class PostObserver
{
    /**
     * Handle the Post "deleted" event.
     */
    public function deleted(Post $post): void
    {
        Storage::disk('public')->delete($post->thumbnail);
    }

    /**
     * Handle the Post "force deleted" event.
     */
    public function forceDeleted(Post $post): void
    {
        Storage::disk('public')->delete($post->thumbnail);
    }
}
```

### Tip 14

– the final tip for this video also comes from myself, also about Eloquent and also about attributes. We're talking about attributes again. This time about the method called `withAttributes()`. So look at this example zoomed in. I hear I'm already losing my voice, so sorry, bear with me for one more tip here. So user has many posts and `featuredPosts()` is the relationship for specifically `featured` true. And if you want to create a featured post for the user, you may do `$user->featuredPosts()->create(['title' => 'My Post'])` and you need to still provide `featured` true because that `featuredPosts()` notation works for `where` condition but it doesn't work for `create`. So if you want to reuse the same thing for `create`, then `withAttributes()` would help you with that. It will cover both `where` condition and `create` as well. So if we zoom out again, the `create` now doesn't require `featured` true if you provided that in `withAttributes()`. Quite a rare case scenario and I found out pretty recently, but again, judging from the people who liked it I thought it would be a cool thing to share.

```php
// BEFORE: No consistent way to set featured=true for queries and new models
class User extends Model
{
    public function posts()
    {
        return $this->hasMany(Post::class);
    }

    public function featuredPosts()
    {
        return $this->posts()->where('featured', true);
    }
}

// Creating a featured post requires manually setting featured
$post = $user->featuredPosts()->create(['title' => 'My Post', 'featured' => true]);

// AFTER: Using withAttributes()
class User extends Model
{
    public function posts()
    {
        return $this->hasMany(Post::class);
    }

    public function featuredPosts()
    {
        return $this->posts()->withAttributes(['featured' => true]);
    }
}

// Now featured is set automatically!
$post = $user->featuredPosts()->create(['title' => 'My Post']);
echo $post->featured; // true
```

So yeah, that's it – the tips for this month for the month of May from Twitter. I will keep compiling tweets, so also follow me on Twitter and subscribe to the channel to get the collection of tips for June in July on YouTube. That's it for this time and see you guys in other videos.

## June 2025

Hello guys, it's time for our good old monthly tradition. Laravel tips in 10 minutes or so. For June, I've prepared 10 tips about various things in Laravel from Twitter. Let's dive in.

### Tip 1

is from myself. What if you want to preview your emails without actually sending them? You can create a special route and probably do that only in a local environment and just return the mailable class, and that would immediately render the email in your browser.

```php
// Instant preview in browser (local only)
// routes/web.php
if (app()->environment('local')) {
    Route::get('/preview/order-shipped', function () {
        $order = Order::factory()->make([
            'id' => 12345,
            'total' => 99.99
        ]);
        return new OrderShipped($order);
    });
}
```

And by the way, not sure if you noticed on Twitter I'm doing a "practical Laravel" hashtag kind of mission or series. Every day I'm taking something from the docs. So I put the link to the docs but come up with more creative and practical example. That's why it's called practical Laravel docs. So follow me on Twitter for those tips from Laravel docs.

### Tip 2

comes from Punyapal Shah here and he's saying that we should stop using `empty()` for value checks and instead use `blank()` or `filled()`. And this is the zoomed-in version for that image. So here are true or false values based on different parameters for `blank()`. And both of those `blank()` and `filled()` are actually Laravel helpers. So if you go to the official Laravel docs in the miscellaneous section, here you see `blank()` and here you see `filled()`. So you can read more on them in the docs and experiment yourself. This would be actually an interesting discussion in the comments whether you use those helpers or use `empty()`. Also there's `isset()`, also there's negative value. There are so many options. So do you have your preference? Let's discuss.

```php
// Use blank() instead of empty()
// Use filled() instead of !empty()

use App\Models\User;

class Foo {}

blank(null);          // true - null
blank(' ');           // true - string with only spaces
blank('Laravel');     // false - non-empty string
blank(0);             // false - numeric zero
blank(false);         // false - boolean false
blank([]);            // true - empty array
blank(['a']);         // false - non-empty array
blank(collect());     // true - empty Collection
blank(collect([1, 2, 3])); // false - Collection with items
blank(str(' '));      // true - Stringable with spaces
blank(str('Laravel'));// false - Stringable with content
blank(new User);      // false - Eloquent model
blank(new Foo);       // false - generic object

// For all other unhandled types, it falls back to empty($value)
```

### Tip 3

comes from Axel Libori Roch. And did you know that `DB::transaction()` has a second parameter? It specifies how many times would it try that transaction before giving up? Because maybe that transaction failed because of some specific situation at that second, and that situation would be different if you try the same transaction after a second or after 2 seconds.

```php
use Illuminate\Support\Facades\DB;
use App\Models\Order;
use App\Models\OrderItem;

DB::transaction(function () {
    Order::create([
        // ...
    ]);
    OrderItem::insert([
        // ...
    ]);
}, 5); // Retry up to 5 times
```

### Tip 4

comes from myself and here we can see another retry – similar to retry with DB transaction from the previous tip. Retry for HTTP client requests. So if some exception happens on an HTTP call, you may do a manual reattempt with `retry()`, or you can use `Http::retry()` with how many times to retry, every for example 100 milliseconds, or you can provide custom logic implementing a larger backoff for every next retry. So a pretty logical example would be: try HTTP call, something is down for example, server is down or whatever, then try in a second. If it's still down then it's probably down for a while, then let's try in a minute, for example. A better way for such case would be of course a queued job and backoff on the queues, but still you can do that in HTTP retry with these parameters.

```php
// Before: Manual retry logic
$attempts = 0;
do {
    try {
        $response = Http::post('api/payment', $data);
        break;
    } catch (Exception $e) {
        $attempts++;
        sleep($attempts * 100);
    }
} while ($attempts < 3);

// After: Built-in retry with backoff
$response = Http::retry(3, 100)->post('api/payment', $data);

// Or with custom logic
$response = Http::retry(3, function ($attempt, $exception) {
    return $attempt * 100; // 100ms, 200ms, 300ms
})->post('api/payment', $data);
```

### Tip 5

again from myself and we're not going away from HTTP. We have `Http::pool()`. So did you know that you can create concurrent requests instead of doing manual separate HTTP `get()` and wait for the results? This is what the `Http::pool()` method is for.

```php
// Before: Sequential requests (slow)
$user = Http::get('api/user/1');
$posts = Http::get('api/posts');
$stats = Http::get('api/stats');

// After: Concurrent requests (fast)
$responses = Http::pool(fn (Pool $pool) => [
    $pool->as('user')->get('api/user/1'),
    $pool->as('posts')->get('api/posts'),
    $pool->as('stats')->get('api/stats')
]);

$user = $responses['user']->json();
$posts = $responses['posts']->json();
$stats = $responses['stats']->json();
```

And by the way, currently I'm working on a separate course about Laravel HTTP client and third-party APIs. So if you have any questions or topics you want me to discuss about that, shoot your questions in the comments below.

### Tip 6

comes from Punyapal Shah again, he's a repeating guest in this series of tips. In the newest Laravel version, one of the newest ones, there's a cast called `AsFluent`. And again, the zoomed version of the example. So this is the example before: if you have a multi-level array, this is how you would return the value or this is how you would update the value. And in the newest Laravel version, you can set that casting logic and then it's much easier to get the data with dot notation or to set the data with the same syntax.

```php
// BEFORE: Manual JSON array handling

// Reading a nested value – verbose and error-prone
$darkMode = $user->settings['appearance']['dark_mode'] ?? false;

// Updating a nested value – overwrite risk!
$user->settings = array_merge(
    $user->settings,
    ['appearance' => ['dark_mode' => true]]
);

// AFTER: Using AsFluent Cast (Laravel 12.19+)

use Illuminate\Database\Eloquent\Casts\AsFluent;

class User extends Model {
    protected function casts(): array {
        return [
            'settings' => AsFluent::class,
        ];
    }
}

// Reading is cleaner
$darkMode = $user->settings->get('appearance.dark_mode');

// Updating just the nested key – no merge needed
$user->settings->set('appearance.dark_mode', true);
```

### Tip 7

comes from Oussama Mater, also a repeating guest in multiple Laravel tips videos monthly. So if you're doing HTTP client requests, you can use the Guzzle `progress` option to show the progress of downloading. Again, the zoomed-in version of that image. And look at this number – by the way, I want to emphasize tip #337. So this is how many tips roughly Oussama already has shared on Twitter and elsewhere. So with `Http::withOptions()`, we have a `progress` key and you can emit the event with what are the current numbers for what has been downloaded, and then that event could be listened to in your chosen component visually.

```php
use Illuminate\Support\Facades\Http;

Http::withToken('an-api-token')
    ->get('https://api.example.com/plugins/some-theme')
    ->timeout(30)
    ->withOptions([
        'sink' => storage_path('plugins/some-theme.zip'),
        'progress' => function ($downloadTotal, $downloadedBytes) {
            // You can emit an event to the frontend for real-time updates,
            event(new PluginDownloadProgress($downloadedBytes, $downloadTotal));
            // Or update a progress bar in a console command, etc...
        }
    ]);
```

### Tip 8

or actually the next tool comes from Marcel Pociot from Beyond Code and he has solved a typical problem for Google OAuth and generally Laravel Socialite – probably it doesn't work well with test local sites. So how do you redirect to test? For that he built a special `fwd.host` which basically works exactly as it's shown in the picture. Important notice here in the second reply to the tweet that redirect will only work for test domains specifically.

```
https://fwd.host/http://my-site.test
```

### Tip 9

comes from Newton Job and this is about UX improvement for your users or your API clients. Typical default exception messages are often not that helpful for humans. So here's one example: the throttle request exception may have additional data of when the person can log in again or can try the same endpoint or URL again, and this is how it is calculated from the header `X-RateLimit-Reset`.

```php
// bootstrap/app.php
$exceptions->map(fn (ThrottleRequestsException $e) => new ThrottleRequestsException(
    "Too Many Attempts. Please try again in ". Date::make($e->getHeaders()['X-RateLimit-Reset'])->fromNow(),
    headers: $e->getHeaders()
));
```

### Tip 10

comes from Taylor Otwell himself. It's not a tweet but it's such a short article on the official Laravel blog that it fits on the screen. Finally, after all those years of asking, Taylor decided to put an official answer on the Laravel blog about Laravel certification. Does it exist? Currently it doesn't exist. There were attempts in the past. But I want to emphasize the main message. What is Taylor trying to say here? Again, let me zoom in. So the point is those three steps are your certification: build projects, contribute to open source, and ship real applications. So most of the clients, except maybe some government institutions, prefer your practical experience that you have done things in the past than some paper or PDF or other form of certification. And I love how Taylor phrased it at the end: "If I were starting today, I would skip the certificate and open my editor." So this is kind of the philosophical note I want to leave you with for this video. Inspirational tip from Taylor. And if you want to get such series of tips every month, subscribe to the channel and see you guys in other videos.

## July 2025

Hello guys, time for our monthly tradition on this channel. Tips and tricks from Twitter or X if you like to call it this way about Laravel that I curated over the last month of July, publishing it in the first days of August. Today I have 12 tips for you and let's dive in.

### Tip 1

comes from myself and it's about Eloquent scopes and about a thing I've noticed in one open-source project by actually the author is Nabil Hassen from larasense.com. In that larasense which is open source, I saw something like this in Eloquent scope: while defining the scope, if some column is repeating in multiple tables, then you are at risk of getting SQL error that column is ambiguous. To avoid that, you may add a prefix to the table which is this `getTable()`. So this is one example from one model and this is another example from another model. Both have `is_displayed` field column but it will not give you errors. Also interestingly in the reply to that tweet, Oussama Mater pointed out that there's a different method to achieve that: there's `qualifyColumn()`, but to be honest and I reply to that tweet by Oussama, to me this `getTable()` is more readable. I wouldn't know what `qualifyColumn()` means if I saw that just in the codebase.

```php
// larasense/app/Models/Publisher.php
class Publisher extends Model
{
    public function scopeDisplayed(Builder $query): void
    {
        $query->where("{$this->getTable()}.is_displayed", 1);
    }
}

// larasense/app/Models/Material.php
class Material extends Model
{
    public function scopeDisplayed(Builder $query): void
    {
        $query
            ->where("{$this->getTable()}.is_displayed", 1)
            ->whereHas('source', fn (Builder $q) => $q->displayed());
    }
}
```

### Tip 2

comes from Oussama Mater himself. Now he's the author of the tip and it's about Carbon. Do you know that Carbon has a lot of methods `isSomething()`? Let me zoom that in. So there's `isToday()`, `isTomorrow()`, `isYesterday()`. Then you can check `isWeekend()` or `isWeekday()`. Then compare `isSameDay()` or something. And as Oussama ends his tip, the list goes on. There are more. And you can check the Carbon official documentation for that. If you need some method for comparing dates, there's a high chance that Carbon has it. Check the docs.

```php
use Illuminate\Support\Carbon;

$date = Carbon::createFromDate(2025, 7, 28);

$date->isToday();     // true
$date->isTomorrow();  // false
$date->isYesterday(); // false

$date->isWeekday();   // true
$date->isWeekend();   // false

$date->isFuture();    // false
$date->isPast();      // false

// But wait, there's more
$date->isSameDay(now());   // true
$date->isSameWeek(now());  // true
$date->isSameMonth(now()); // true
$date->isSameYear(now());  // true

// You can even specify a unit
$date->isSameUnit('year', now()); // true
// And the list goes on...
```

### Tip 3

comes from myself. And by the way, I will link all those tweets and tips in the description below so you may check them out. But now, let's talk about responses from API. And one of the ways to make consistent API responses – there are multiple ways like controllers, traits, but one interesting way maybe non-traditional way is service provider. And here's a zoomed-in version: in your service provider, it may be a separate `ResponseServiceProvider` or in general `AppServiceProvider`, you may define a response macro. `Response` is here on top, you define the name and then define what that returns. Then in this case we register our service provider, or as I said it could be in the `AppServiceProvider`, and then what it allows you to do in controller: you can do `response()` and then that becomes the method, so `response()->apiSuccess()` and you may add parameters as you can see some parameters are optional or have their default values. And to be honest, this would be not the first option I would go to; I'm personally a bigger fan of doing that in base controller, but you may also prefer response macros like in this example.

```php
// app/Providers/ResponseServiceProvider.php:

use Illuminate\Support\Facades\Response;

class ResponseServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Response::macro('apiSuccess', function ($data, $message = null, int $code = 200): JsonResponse {
            return response()->json([
                'status' => true,
                'message' => $message,
                'data' => $data
            ], $code);
        });

        Response::macro('apiError', function ($message, $code = 400, $data = null, $error = null): JsonResponse {
            return response()->json([
                'status' => false,
                'message' => $message,
                'data' => $data,
                'error' => $error
            ], $code);
        });
    }
}

// bootstrap/providers.php
return [
    App\Providers\AppServiceProvider::class,
    App\Providers\AuthServiceProvider::class,
    App\Providers\ResponseServiceProvider::class, // <== adding here
];

// Then, in Controller:
public function __invoke(): JsonResponse
{
    // ... getting $data
    return response()->apiSuccess($data, __('common.success'));
}
```

### Tip 4

comes from Martin Joo and this is very simple. A new feature in the latest Laravel 12.29: `in_array_keys` validation. Not much more to add here. Validates that specific keys exist in your arrays. So in this case we have `permissions` array and then `selected_permission` value which should be one of the keys of that array.

```php
$request->validate([
    'permissions' => ['required', 'array'],
    'selected_permission' => [
        'required',
        'in_array_keys:permissions',
    ],
]);
```

### Tip 5

comes from myself and it's about PHP, not Laravel, and about `isset()` method which – I will be honest with you – this code was generated by AI to me. I was playing around with some demos and then I received this code and I didn't know that `isset()` may accept multiple parameters. And then I went to the official docs of php.net. And then if we scroll down, we have this: if multiple parameters are supplied, it will return `true` only if all parameters are set. Which means if at least one of `$articles['data']` or `$articles['meta']` are empty, then the exception would be thrown. And actually, this is one of the perks of coding with AI assistance. Sometimes you learn new stuff that you didn't know. But of course, you need to triple check if that method or that parameter even exists because sometimes AI does generate something new but non-existent or deprecated or from previous versions. So please double check and if you want to follow my journey of coding with AI, now I have a separate channel "AI Coding Daily". So subscribe to that to see my coding experiments with AI.

```php
if (! isset($articles['data'], $articles['meta'])) {
    throw new \Exception('Unexpected format');
}
```

Let's move on and the next tip comes from Wendell Adriel. This is PHP/Laravel tip about exceptions. So usually what we think about exceptions is one exception and one method to process that exception. But that is not necessarily the case. This is the zoomed-in example. Imagine `PaymentException` and that exception may have different methods with different error messages, and then in some action (or it could be controller or something else) you may throw exceptions specific method with that specific message. To be honest, I wouldn't do that this way because usually exception is about specific events, so for example `CardExpiredException` or `InsufficientFundsException`, but if you want to group similar exceptions into one exception class with different messages, this may be your way.

```php
class PaymentException extends Exception
{
    public static function insufficientFunds()
    {
        return new self("Insufficient funds available for this transaction.");
    }

    public static function cardExpired()
    {
        return new self("The payment card has expired.");
    }
}

class ProcessPaymentAction
{
    public function handle(ProcessPaymentDTO $dto): void
    {
        if ($this->isCardExpired($dto)) {
            throw PaymentException::cardExpired();
        }

        if (! $this->hasSufficientFunds($dto)) {
            throw PaymentException::insufficientFunds();
        }

        // PROCESS PAYMENT
    }
}
```

### Tip 7

comes from myself and this is actually new features in Laravel framework. I used to shoot separate videos on those but those are kind of small sugar in the framework, not really worth the full video, so I often group them into like monthly tips and this is one of them. There's a new feature `whereValueBetween()`. So this is the original pull request by DarkGhostHunter. So you can see before and after: if you have multiple `where` conditions from and to, now you can make it shorter with `whereValueBetween()` and also a few more methods are included with the same pull request. This was released in Laravel 12.21.

```php
use App\Models\Post;

// Before
Post::whereRaw('? between "visible_from" and "visible_to"', [now()]);
Post::where('visible_from', '<=', now())->where('visible_to', '>=', now());

// After
Post::whereValueBetween(now(), ['visible_from', 'visible_to'])->get();

// The methods added are:
// - whereValueBetween()
// - orWhereValueBetween()
// - whereValueNotBetween()
// - orWhereValueNotBetween()
```

### Tip 8

comes from Punyapal Shah, also often guest on this monthly series. If you need to generate a password, there are a few features in `Str` class in Laravel `Str` helper. There's `Str::random()` of course, but not only for passwords – specifically for password there's `Str::password()` with such parameters. Again the zoomed-in example: you can choose length, whether it should contain letters, numbers or symbols, and also allows spaces or not. And this may be the result of a pretty random strong password.

```php
use Illuminate\Support\Str;

$password = Str::password(
    length: 16,     // Length (default: 32)
    letters: true,  // a-zA-Z (default: true)
    numbers: true,  // 0-9 (default: true)
    symbols: true,  // !@#$%^&*... (default: true)
    spaces: false,  // _ space character (default: false)
);

echo $password;
// Example: "D8@Kv!sRq#2Lf$eZ"    very strong password!
```

### Tip 9

comes from myself. Again, roughly half of the tips in this video are from myself because I noticed that people like those tips more than 100 likes. So, probably it's valuable for bigger audience. It's not that I want to promote my own tweets. I just post something, see the numbers, and if it seems valuable, then I will repost it on YouTube, LinkedIn, and elsewhere. So with notifications of course we know notifications for emails usually but you can also store them in the database in the database table and then process that. There's a specific function `unreadNotifications()`, also functions like `markAsRead()` and it would update the data in the database. This is for the use case where you want to show notifications on your website usually on top something like alerts. So they would be shown from the database without being sent via email, or as in this example you may do actually both: provide multiple drivers for the same notification. As I said I will put all the links to all those tweets in the description below and most of those contain links to the documentation or some other resources to read more details.

```php
class OrderShipped extends Notification
{
    public function via($notifiable): array
    {
        return ['mail', 'database']; // Store in DB too
    }

    public function toArray($notifiable): array
    {
        return [
            'order_id' => $this->order->id,
        ];
    }
}

// Access stored notifications
foreach ($user->unreadNotifications as $notification) {
    echo $notification->data['order_id'];
}

// Mark as read
$user->unreadNotifications->markAsRead();
```

### Tip 10

comes from David (WonderingDavid) and I would call it a little bit controversial. I would probably not do it the same way but it is possible to use multiple database transactions inside each other. Let me show you. So there's a controller with kind of global `DB::transaction()`, inside it may call some action methods like `CreateUserAction::execute()` or `CreateUserProfileAction::execute()`. And then in both of those actions there's a thread on Twitter and if we zoom in, in both of those actions there's also `DB::transaction()` here and `DB::transaction()` in execute in another action class. And then what David is saying that the benefit of this is that Laravel will scope the transactions to the outermost transaction. So basically if any of the actions fail, if that action is called from the controller, it would roll back both, but also it allows you to call the action class separately from something like job, test, or elsewhere – not necessarily from controller. I don't know, personally I don't remember a real use case for that. Have you done something like this? Share in the comments below and we may discuss.

```php
// Controller
public function store(
    Request $request,
    CreateUserAction $createUser,
    CreateUserProfileAction $createProfile,
    SendWelcomeEmailAction $sendEmail
) {
    $validated = $request->validate([
        'name' => 'required|string',
        'email' => 'required|email|unique:users',
        'password' => 'required|min:8',
        'bio' => 'nullable|string',
        'avatar' => 'nullable|url',
    ]);

    // Wrap all of our actions in one transaction
    $user = DB::transaction(function () use (
        $validated,
        $createUser,
        $createProfile,
        $sendEmail
    ) {
        // 1) Create the user record
        $newUser = $createUser->execute($validated);

        // 2) Create their profile
        $createProfile->execute($newUser, [
            'bio' => $validated['bio'] ?? null,
            'avatar' => $validated['avatar'] ?? null,
        ]);

        // 3) Send them a welcome email
        // If this throws, the transaction rolls back
        $sendEmail->execute($newUser);

        return $newUser;
    });

    return response()->json([
        'message' => 'User created successfully.',
        'user' => $user,
    ], 201);
}

// In each action class, there is also DB::transaction()
// app/Actions/CreateUserAction.php
class CreateUserAction
{
    public function execute(array $data): User
    {
        return \DB::transaction(function () use ($data) {
            return User::create(Arr::only($data, ['name', 'email', 'password']));
        });
    }
}

// app/Actions/CreateUserProfileAction.php
class CreateUserProfileAction
{
    public function execute(User $user, array $profile): UserProfile
    {
        return \DB::transaction(function () use ($user, $profile) {
            return $user->profile()->create($profile);
        });
    }
}

// app/Actions/SendWelcomeEmailAction.php
class SendWelcomeEmailAction
{
    public function execute(User $user): void
    {
        Mail::to($user->email)->send(new WelcomeMail($user));
    }
}
```

### Tip 11

comes from Newton Job and this is kind of simple but he shows what he does on most projects. He changes the validation file of initial Laravel validations from the word "field" inside of that to just "attribute". So what he's saying is that the word "field" is technical but if you leave "The :attribute field must be a date" – that `:attribute` is replaced with actual field name. So the result is "The created_at must be a date equal to something." So basically humans while reading don't need that word "field". Not sure, kind of a small detail but from UX point of view error messages do matter. Maybe that's even worth making a pull request to the framework itself.

```php
// Before
'date' => 'The :attribute field must be a valid date.',
'date_equals' => 'The :attribute field must be a date equal to :date.',
// etc.

// After
'date' => 'The :attribute must be a valid date.',
'date_equals' => 'The :attribute must be a date equal to :date.',
// etc.
```

### Tip 12

comes from Lakshan and he kind of reminds – this is the documentation but a good reminder – that in Pest you may group the tests. It's a functional testing framework, so there are no classes but you can group within the same file various tests with `describe()`. So this is kind of a group of tests and on that group you may execute separate `beforeEach()`. You may add a `skip` to that block. This is exactly the screenshot from the official docs. It was released in Pest 2.9 version. Or as the documentation says, grouping of tests and sharing setup and tear down logic.

```php
beforeEach(fn () => $this->user = User::factory()->create());

describe('auth', function () {
    beforeEach(fn () => $this->actingAs($this->user));

    test('cannot login when already logged in', function () {
        // ...
    });

    test('can logout', function () {
        // ...
    });
})->skip(/* Skip the entire describe block */);

describe('guest', function () {
    test('can login', function () {
        // ...
    });
});
```

So yeah, what do you think guys? Have you learned anything new? And as usual, every month I will continue summarizing and curating best tips from Twitter. So subscribe to the channel to get those monthly videos or follow me on Twitter directly. I keep retweeting the tips that I find useful from the community and see you guys in other videos.

## August 2025

Hello guys, time for our monthly tradition of tips and tricks about Laravel from Twitter for the last month. So here's an example of video for July and this video will be 15 tips from August from Twitter. Just a rapid fire of tips and tricks and if you want me to expand on some of them just reply in the comments. Let's dive in.

### Tip 1

is about route naming and prefixes and nesting. So kind of two in one. Probably most of you know that you can do route naming. And here's a zoomed-in example. So you can do `Route::name()->prefix()`. But did you know that you can do two levels or more levels deep? So `admin.` with `Route::name()` and group number one, and then inside `Route::name('users.')` with another group, and as a result you can reference that route with name `admin.users.whatever` afterwards.

```php
// Before - Repetitive route naming
Route::get('/admin/users', [AdminController::class, 'users'])->name('admin.users');
Route::get('/admin/posts', [AdminController::class, 'posts'])->name('admin.posts');
Route::get('/admin/settings', [AdminController::class, 'settings'])->name('admin.settings');

// After - Automatic name prefixing
Route::name('admin.')->prefix('admin')->group(function () {
    Route::get('/users', [AdminController::class, 'users'])->name('users');
    // admin.users
    Route::get('/posts', [AdminController::class, 'posts'])->name('posts');
    // admin.posts
    Route::get('/settings', [AdminController::class, 'settings'])->name('settings');
    // admin.settings
});

// Nested name prefixes
Route::name('admin.')->prefix('admin')->group(function () {
    Route::name('users.')->prefix('users')->group(function () {
        Route::get('/', [UserController::class, 'index'])->name('index');
        // admin.users.index
        Route::get('/{user}', [UserController::class, 'show'])->name('show');
        // admin.users.show
        Route::get('/{user}/edit', [UserController::class, 'edit'])->name('edit');
        // admin.users.edit
    });
});

// Generate URLs with named routes
route('admin.users.show', $user);
// /admin/users/123
route('admin.settings');
// /admin/settings
```

### Tip 2

comes from Martin Joo which is actually a package recommendation more than a tip. So if you want to add reactions like likes, dislikes or something like that to your Eloquent model, there's a package `curlab/laravel-reactions`, here it is on GitHub and if we scroll down to quick documentation. So after `composer require` and migration and configuration, all you need to do is add traits to your Eloquent model and then you will have methods like `react()`, `removeReaction()`, `toggleReaction()` and so on.

```php
use Illuminate\Database\Eloquent\Model;
use Qirolab\Laravel\Reactions\Traits\Reactable;
use Qirolab\Laravel\Reactions\Contracts\ReactableInterface;

class Article extends Model implements ReactableInterface
{
    use Reactable;
}

$user->reactTo($article, 'like');
$article->react('like'); // current login user
$article->react('like', $user);
```

### Tip 3

comes from myself again. This video will contain a lot of tips from me because admittedly it's summer and not too many people are active on Twitter, and I continue my mission of shooting practical Laravel docs on Twitter here and there. So the next tip is about enums with PHP. If you have the enum, you can use that in routes like this. So instead of just having a string as a parameter and then manually validating the values, you can just type hint the enum. And let me zoom that in again – the zoomed-in version. So if you type hint the enum, then the enum value will be automatically validated and if someone passes a value which is not among those four, then Laravel will automatically show a `404` error page.

```php
// Define your Enum
enum OrderStatus: string
{
    case Pending = 'pending';
    case Processing = 'processing';
    case Shipped = 'shipped';
    case Delivered = 'delivered';
}

// Before - Manual validation in controller
Route::get('/orders/{status}', function (string $status) {
    if (!in_array($status, ['pending', 'processing', 'shipped', 'delivered'])) {
        abort(404);
    }
});

// After - Automatic enum validation
Route::get('/orders/{status}', function (OrderStatus $status) {
    // $status is guaranteed to be valid OrderStatus
    $orders = Order::where('status', $status->value)->get();
    return view('orders.index', compact('orders', 'status'));
});

// Only these URLs work (others return 404):
// /orders/pending
// /orders/invalid (404)
```

### Tip 4

comes from Wendell Adriel who became much more active on Twitter over the last few weeks or so with Laravel tips. So this tip is about HTTP pool. Did you know that Laravel HTTP client can do something like this? So if you have two API endpoints to the same server but not necessarily, you can launch them as a pool so kind of together and then combine the results, something like this. So `$responses` array will contain the keys of each API endpoint. So you get as `profile` and as `orders` and then you combine them together. Probably the best use case is if you have an API where one endpoint doesn't give you the full information so you are kind of forced to launch another API call to get more data and then combine them together.

```php
$responses = Http::pool(fn (Pool $pool) => [
    $pool->as('profile')
        ->timeout(30)
        ->get("https://api.example.com/users/{$id}"),
    $pool->as('orders')
        ->timeout(30)
        ->get("https://api.example.com/users/{$id}/orders"),
]);

$userInfo = [
    ...$responses['profile']->json(),
    'orders' => $responses['orders']->json(),
];
```

### Tip 5

from me again and another tip from the docs which is actually surprising to me. So for many months I've been doing the campaign – I call it campaign hash "practical Laravel docs" and I will link in the description below how you can follow that – but people get so excited with so many likes on those tweets that I just continue basically sharing various pieces from the docs with maybe better more practical examples than just "foobar" or something like that. So anyway, routing with subdomains and there are two cases here: static subdomain like this for versioning of API, or dynamic subdomains with variable. Again the zoomed-in version: so static subdomain is pretty clear, nothing really to emphasize here, maybe namespace is important for controllers. But for dynamic subdomains, it's often used for multi-tenancy applications and then that variable becomes a required parameter in all the controller methods. So if you don't pass `string $account` here with the same name of the variable, then Laravel will probably show `404` or another error. But then what it allows you to do is in each controller method you can use that account to filter the data by tenant, by region, or by whatever that subdomain means.

```php
// Handle customer subdomains
Route::domain('{account}.myapp.com')->group(function () {
    Route::get('/dashboard', [TenantController::class, 'dashboard']);
    Route::get('/settings', [TenantController::class, 'settings']);
});

// In TenantController
class TenantController extends Controller
{
    public function dashboard(string $account)
    {
        $tenant = Tenant::where('subdomain', $account)->firstOrFail();
        return view('tenant.dashboard', compact('tenant'));
    }

    public function settings(string $account)
    {
        $tenant = Tenant::where('subdomain', $account)->firstOrFail();
        return view('tenant.settings', compact('tenant'));
    }
}

// API versioning with subdomains
Route::domain('v1.api.myapp.com')->controller(V1\ApiController::class)->group(function () {
    Route::get('/users', 'users');
    Route::get('/posts', 'posts');
});

Route::domain('v2.api.myapp.com')->controller(V2\ApiController::class)->group(function () {
    Route::get('/users', 'users');
    Route::get('/posts', 'posts');
});
```

### Tip 6

comes from Newton Job and it's actually eight tips in one. So a few things I typically change at first sight with new or reviewing the project. So let's quickly run through those – again the zoomed-in version – and it's pretty opinionated. So you may pick one or two that you may use.

- `$team->user_id == $user->id;` becomes `$team->user()->is($user);` – so comparing two models may be done not with keys or specific columns, instead just `is()`, from what I remember it compares the primary keys, the IDs.
- `abort_if($user->id == $post->user_id, 403);` becomes `Gate::allowIf($post->user()->is($user));` – `Gate::allowIf()` automatically returns `403` status code with forbidden.
- `User::orderBy('created_at', 'desc')->get();` becomes `User::latest()->get();` – order by created at descending may be shortened to just `latest()`.
- `$otherUsers = User::where('id', '!=', $user->id)->get();` becomes `$otherUsers = User::whereKeyNot($user)->get();` – where by primary key may be done by `whereKey()` or the opposite `whereKeyNot()` with Laravel Eloquent.
- `$startDate = Carbon::parse($request->start_date);` becomes `$startDate = $request->date('start_date');` – parsing the string into Carbon object may be done without Carbon directly, `$request->date()` will do that for you.
- `Carbon::make($date);` becomes `Date::make($date);` – from what I remember it's from a PHP class. I'm not too sure what would be the benefit of that because Carbon has more functionality.
- `return redirect()->back();` becomes `return back();` – return redirect back may be shortened to just `back()`.
- `return redirect()->route('users.index');` becomes `return to_route('users.index');` – return redirect route may be shortened to just `to_route()`.

```php
// Before
$team->user_id == $user->id;
abort_if($user->id == $post->user_id, 403);
User::orderBy('created_at', 'desc')->get();
$otherUsers = User::where('id', '!=', $user->id)->get();
$startDate = Carbon::parse($request->start_date);
Carbon::make($date);
return redirect()->back();
return redirect()->route('users.index');

// After
$team->user()->is($user);
Gate::allowIf($post->user()->is($user));
User::latest()->get();
$otherUsers = User::whereKeyNot($user)->get();
$startDate = $request->date('start_date');
Date::make($date);
return back();
return to_route('users.index');
```

### Tip 7

from me again and the docs again, which got surprisingly a lot of likes (150) although it felt like everyone knows that. So `password.confirm` is the middleware and here's the zoomed-in version. So if you have some sensitive route group or just one route, you may add middleware `password.confirm` which comes from Laravel. So there is no package or starter kit to install, and then the user would need to reconfirm, re-enter their password to access that area. Best example is GitHub – if you want to add collaborators or enter some sensitive change to the repository, it will prompt you for password.

```php
// Protect single route
Route::delete('/account', [AccountController::class, 'destroy'])
    ->middleware('password.confirm');

// Protect entire group
Route::middleware('password.confirm')->group(function () {
    Route::post('/billing/change-plan', [BillingController::class, 'changePlan']);
    Route::delete('/team/{team}', [TeamController::class, 'destroy']);
    Route::put('/settings/danger-zone', [SettingsController::class, 'updateSecurity']);
});

// User sees password confirmation modal before accessing these routes
```

### Tip 8

comes from Wendell Adriel, repeating guest on this video. Did you know that there are subqueries with `addSelect()` for example? So if you have a regular query and then you need to add a relationship with just one aggregated data from that related table – for example users with latest payment date – the `max()` aggregated function and the `user_id` of the payment column would be equal to `users.id` from the main query with `whereColumn()`, and that `last_payment_at` would be returned as a variable for each user which you can immediately use in the main query with `orderByDesc()` that value.

```php
$users = User::query()
    ->select('users.*')
    ->addSelect([
        'last_payment_at' => Payment::query()
            ->selectRaw('MAX(paid_at)')
            ->whereColumn('user_id', 'users.id'),
    ])
    ->orderByDesc('last_payment_at')
    ->limit(50)
    ->get();

// SQL TIP: Index payments(user_id, paid_at) for this to fly ✈️
```

### Tip 9

from myself again and from the docs again. Did you know about `response()->streamDownload()`? Sorry, my voice is getting off, but I will still continue to finish this video. So bear with me with whatever voice I have at the moment. Anyway, instead of building the CSV file on the server and downloading it, you can put the CSV on the fly like this. So `response()->streamDownload()` and you're building the CSV on the fly. One thing to notice, a comment from Andrew here: "Gotcha here. Remember to clear the buffer otherwise it still ends up in memory." But yeah, try it out and see if it works in your case.

```php
// Before: Write to disk then download (uses storage)
Route::get('/export', function () {
    $csv = "Name,Email\n";
    foreach (User::all() as $user) {
        $csv .= "{$user->name},{$user->email}\n";
    }
    file_put_contents(storage_path('export.csv'), $csv);
    return response()->download(storage_path('export.csv'));
});

// After: Stream directly without disk storage
Route::get('/export', function () {
    return response()->streamDownload(function () {
        echo "Name,Email\n";
        foreach (User::cursor() as $user) {
            echo "{$user->name},{$user->email}\n";
        }
    }, 'users-export.csv');
});

// Works great for API exports, reports, logs
```

### Tip 10

comes from Aniket Magadum and it's about SaaS registrations for free trials for example, where people can kind of cheat using the same email with `+something` at the end which Gmail allows. So how to get around that? Here's the zoomed version of the problem. So you can add `+something` to Gmail.com and it should be registered as a separate email, although it's redirected to the same email on the client side. And the solution – potential solution in three steps. First step is to add a helper function in the user model using regular expressions to clean up everything after the `+` prefix. And the next step, and this is based on my video which I will link in the description below – `prepareForValidation()`. So you can process, change the input data before validation rules. So in this case you call that `cleanEmail()` in `prepareForValidation()` and then the rules will validate the data already processed, already cleaned up. And then the third step: just use that form request and it will automatically return the validated data without any `+` or prefix at the end, also validating that it is unique. So in this way, one user would be able to use only one email address even including those prefixes. Or in fact, I just realized I told "prefixes" – they actually suffixes – but I will not reshoot this part of the video because I want to still save my voice for a few more remaining tips in this video.

```php
// app/Models/User.php
public static function cleanEmail(string $email): string
{
    return preg_replace('/^([^\+]+)\+[^@]*@(.+)$/', '$1@$2', $email);
}

// app/Http/Requests/CreateUserRequest.php
protected function prepareForValidation(): void
{
    $email = $this->input('email');
    $this->merge(['email' => User::cleanEmail($email)]);
}

public function rules(): array
{
    return [
        'email' => 'required|unique:users,email'
    ];
}

// app/Http/Controllers/UserController.php
public function store(CreateUserRequest $request)
{
    // After request transformation, the
    // 'email' property is still 'nexxai@gmail.com'
    User::create($request->validated());
}
```

### Tip 11

comes from me but not from the docs this time – from a practical thing that I found out the hard way actually in Laravel notifications in the emails. If you want to add two buttons, so by default that notification contains a button like "Go to link" or something. If you add two actions here, only the last one will be shown. And if you don't want to change that template completely, one of the workarounds that I found – just use `line()`, which will build links instead of buttons, but you can have multiple lines with routes. It may not look as good, but it will work well.

```php
// Instead of multiple actions (only last one shown)
->action('Accept Request', route(...))
->action('Reject Request', route(...))

// Use multiple lines with links
->line('[Accept Request](' . route(...) . ')')
->line('[Reject Request](' . route(...) . ')')
```

### Tip 12

comes from Benjamin Crozat and it's about seeder optimization for performance. And in addition to `--recycle`, which is a separate tip, what he's saying is that if you have images to generate during your seeders, you may offload that to the queue to a job. And he provides a short 13-second video and I will launch that here to see what is actually happening. So the seeders are running, but then in the background start development environment, then the images are generated in the background and meanwhile you can move on doing other stuff and the images would be generated sometime later and you don't care that much about that, the seeders would be finished by then.

### Tip 13

from me again and from the docs again. If you're working with external APIs which return JSON in multiple layers, multiple levels, you don't necessarily need to have something like this: `json_decode()` and then work with three levels of array keys checking. If something is not null, `$request->input()` also can use dot notation with multiple levels deep and would provide the same functionality. So you don't need to manually call `json_decode()` and also it even works with arrays and including the asterisk value. Try it out in your project and see what values are returned.

```php
// JSON payload: {"user": {"profile": {"name": "John"}}}

// Before: Manual JSON handling
$data = json_decode($request->getContent(), true);
$name = $data['user']['profile']['name'] ?? null;

// After: Dot notation access
$name = $request->input('user.profile.name');

// Works with arrays too
$firstProductName = $request->input('products.0.name');
$allProductNames = $request->input('products.*.name');
```

### Tip 14

comes from Filip Ganyicz and he has a specific example but for a more broader message: you can use Livewire but use Alpine or even Tailwind CSS effects instead if you want to get the results faster. Sometimes if you care just about the local change, you wouldn't wait for server results from Livewire. So for example instead of here you could do something like this has checked. And here's a video quick demonstration – yeah, that's using classes. As you can see the loading indicator for a second or so, but using input it is faster. But this is again just one example of a general message on the front end. If you can afford to do something on the front end with JavaScript or CSS, it may be more preferable than using Livewire directly for performance.

### Tip 15

– the last tip in this video – I told you we will get back to `$request`. So these are casting request functions. If you care about the type of the variable, for example, if you want to perform specific operations, for example `$request->date()` immediately returns Carbon, which you can then do diffs and more transformations. Or for example, `$request->enum()` would automatically validate if something is passed not in the status class values, then it would return `null` instead from what I remember.

```php
// Before: Manual casting and validation
$perPage = (int) $request->input('per_page', 10);
$archived = $request->input('archived') === 'true';
$tags = explode(', ', $request->input('tags', ''));

// After: Built-in type casting
$perPage = $request->integer('per_page');
$archived = $request->boolean('archived');
$tags = $request->array('tags');
$birthday = $request->date('birthday');
$status = $request->enum('status', Status::class);
```

So yeah, 15 tips about Laravel, random topics. What have you learned? We can discuss in the comments below. And what do you want me to expand on maybe as a separate video – also put in the comments. And also I want to remind you that I have two more YouTube channels because I received a comment on my recent video about VS Code and GitHub Copilot that you should promote this more. So okay, I will mention that I have a channel called "Filament Daily" of course about Filament with a lot of things happening around Filament 4, and also "AI Coding Daily" where I experiment with tools and practices of coding with AI but not vibe coding. It's geared towards developers who want to be more effective with AI tools in their daily work. So you can subscribe to either of those. Meanwhile, this channel is still Laravel Daily and I will continue shooting videos about our beloved framework.

## September 2025

Hello guys, time for our monthly tradition on this channel. So here you see a video – Laravel tips for August. Time for Laravel tips for September, which I collect, curate, and pick from Twitter every month. In this case there will be 12 tips on random topics with Laravel. Let's dive into the first one.

### Tip 1

– This is a tip from myself. This is `firstOrCreate()`. Not sure if you knew that in Eloquent. So if you need to check if the record exists and if it doesn't, then create one – this is the function `firstOrCreate()`. But also what I wanted to emphasize in this tweet is sometimes AI, if you ask AI to generate the code, it uses code structures that are not necessarily the shortest, not necessarily the best according to your preference. So AI may generate working code, but this is one of the examples why you should double check and reprompt or fix manually. That said, the code above isn't wrong, so you may even prefer longer code, which is maybe more readable. So it depends on your personal preference.

```php
// Example of firstOrCreate usage
$chat = Chat::firstOrCreate([
    'job_id' => $job->id,
    'developer_id' => auth()->id(),
]);
```

### Tip 2

– About PHP, and it comes from Chris Morrell. Did you know about the `array_column()` function in PHP? Look at the example. So you have the enum, you have `Status::cases()` which is an array, and you need to get the array of values of a specific array column. I have reproduced that scenario on a website called PHP playground, and this is the actual value of that array of status cases. So `value` is one of the columns, so it's an array of two levels. If you need just the values of those, there's `array_column()` in PHP, demonstrated by Chris in this tweet.

```php
enum Status: int
{
    case Pending = 1;
    case Started = 2;
    case Complete = 4;
    case Error = 8;
}

array_column(Status::cases(), 'value');

// Result: [1, 2, 4, 8]
```

### Tip 3

– From myself, and it's not even a tip – it's more like a recommendation of a tool. So if you work with API and you want to debug SQL queries, the typical way would be Laravel Debugbar. But this is a package for websites where you can use the debug bar at the bottom of your page. But what about non-visual debug bar? And for that my advice is to use Laravel Telescope as one of the options, which would show you the queries something like this. So among all the menu items of Telescope, one of them is "Queries" which will log all the queries from this – for example, Postman request – and will show you those with specific values and even with ability to debug each query separately with more details of duration and other stuff.

### Tip 4

– This is actually a piece of news from Pushpak, who works at the Laravel core team. Now starter kits have two-factor authentication finally. Taylor promised that quite a while ago and it's finally live, using the same Laravel Fortify under the hood as it used to be since Laravel 8 from what I remember in Jetstream as well. I haven't tried it myself and I will probably review that separately in a separate video, but for now it seems like all the starter kits – React, Vue, and Livewire – have two-factor authentication enabled.

### Tip 5

– From myself again. I started retweeting older tweets which were popular, so from 2023, but it's still the same syntax and same logic. If you have a database transaction and you need the result of that transaction for further processing, you have basically two options. You can use `use (&$invoice)` syntax as a variable parameter if you have that from somewhere before the transaction, or in the callback function just do `return` and then assign that return to any variable which you can proceed later after transaction. Kind of a small quick, maybe even obvious tip, but when using database transactions I needed that many times in the past, so some of you may not know that.

```php
// 1. You can pass the parameter by reference
$invoice = NULL;
DB::transaction(function () use (&$invoice) {
    $invoice = Invoice::create(...);
    $invoice->items()->attach(...);
});

// 2. Or shorter: just return transaction result
$invoice = DB::transaction(function () {
    $invoice = Invoice::create(...);
    $invoice->items()->attach(...);
    return $invoice;
});
```

### Tip 6

– From Gurmandeep Singh, it's also about array, but in this case a helper method of Laravel, not PHP. There's `Arr::hasAll()`. And I really like the tweets and tips that show the example specifically with specific data, so that would be clear what it actually does and doesn't. So array – does it have a name? True. Does it have all name and email? Yes. Then name and even two levels deep – profile.age, true. But name and phone – as you can see, there's no phone in the keys here, so that would return false.

```php
use Illuminate\Support\Arr;

$array = [
    'name' => 'Gurmandeep Singh',
    'email' => 'gurmandeexamp1e.com',
    'profile' => [
        'age' => 30,
        'city' => 'Toronto',
    ],
];

Arr::hasAll($array, ['name']); // true
Arr::hasAll($array, ['name', 'email']); // true
Arr::hasAll($array, ['name', 'profile.age']); // true
Arr::hasAll($array, ['name', 'phone']); // false
```

### Tip 7

– From myself. After reviewing the code of Laravel.io, I noticed one very simple way to manage roles. So, in four screenshots, I decided to show it on Twitter. So, in the user table, there's a `type` column – just a number, no spicy permission package, no foreign key, nothing. Then in the user model those numbers are assigned as constants. It may be enum as well, but in this case it's constants. Then also in the user model it has some helper methods which makes it more user friendly if you use it outside of the user model. And how it is actually used outside of the user model in the policy – it goes like this: user is admin, user is moderator, and others. So this is one of the most simple setups for user roles, which probably will be static in this project, rarely changed. Of course you never know, but if you do need a new role in this setup, you just probably add more constants here in this list and you don't need database changes probably at all.

```php
// User model constants
const DEFAULT = 1;
const MODERATOR = 2;
const ADMIN = 3;

// Helper methods
public function isRegularUser(): bool
{
    return $this->type == self::DEFAULT;
}

public function isModerator(): bool
{
    return $this->type == self::MODERATOR;
}

public function isAdmin(): bool
{
    return $this->type == self::ADMIN;
}

// Usage in policy
public function admin(User $user): bool
{
    return $user->isAdmin() || $user->isModerator();
}
```

### Tip 8

– From Aniket Magadum, and he's presenting a new function released in Laravel 12.30: `ordinal-position` for placeholders. Look at this example for validation. This is the zoomed-in version. So imagine you have this request input and you have an error in the second item on the list. But as we know, array count starts from zero in development in general. But a more human-friendly numbering starts from one. That's why the placeholder is called `ordinal-position`, which would return the error "The 2nd task title is required." So it's not just the number, but also 2nd, 3rd, etc. New feature in a minor Laravel 12 version.

```php
use Illuminate\Support\Facades\Validator;

$input = [
    'tasks' => [
        ['title' => 'Buy groceries'],
        ['title' => ''],
        ['title' => 'Finish report'],
    ],
];

Validator::validate($input, [
    'tasks.*.title' => 'required',
], [
    'tasks.*.title.required' => 'The :ordinal-position task title is required.',
]);

// Example output:
// "The 2nd task title is required."
```

### Tip 9

– From myself again, and also from AI. So when working with AI and generating some scaffolding starter projects and demos, I noticed that when generating the model, it immediately generates quite often scopes and helper methods. Similar how you saw that already in this video in the Laravel.io roles – there's `isAdmin()` and something. So similarly, if I ask AI to generate a model with some functionality, then I often get code like this. So my advice and tip here is probably to do the same when you're coding manually. Think about what scope methods would you need for filtering. Think about what helper methods would make the code in controllers and in blades more readable. So you wouldn't need to put `where` statements each time in each file, especially if this condition would be reusable in many places.

Side note: if you're interested in my adventures and experiments with AI, I have a separate channel, "AI Coding Daily". Just this morning, at the time of shooting this video, I released Sonnet 4.5 first test. So I will link that channel in the description below as well, and you may subscribe for AI examples, but most of them with Laravel.

```php
class Post extends Model
{
    public function scopePublished($query)
    {
        return $query->where('status_id', 2)->whereNotNull('published_at');
    }

    public function scopeFeatured($query)
    {
        return $query->whereNotNull('featured_image');
    }
}

class User extends Authenticatable
{
    public function isDoctor(): bool
    {
        return $this->role === 'doctor';
    }
}
```

### Tip 10

– From Wendell Adriel, who is very active recently sharing tips on Twitter. This one is for rate limits for API. Look at the example and how practical it is. So you can protect your API with limits per minute but configurable. For example, rate limit is dynamic based on the plan of the user, or if the user doesn't have a plan or if there is no logged-in user in the request, then it falls back to 60 requests per minute. And also that limit is scoped by `team_id` if it exists from the user. So this actually means 60 requests per minute per team or per IP address if there's no user. This is a great example not only of rate limiting but practical usage for different use cases.

```php
RateLimiter::for('api', function ($request) {
    $rpm = $request->user()->plan->rate_limit ?? 60;
    
    return Limit::perMinute($rpm)
        ->by($request->user()->team_id ?? $request->ip());
});
```

### Tip 11

– From myself. First is about making factory data more realistic. So for something like testing – again I've been playing around with a lot of demos recently and one of the demos was a schedule of classes or lessons. If in your factories you just do something like `fake()->time('H:i:s')`, that time may be anything, not realistic. So instead you may implement – or you may ask AI to implement – more complicated logic, more realistic, so that lessons would start at 8:00 a.m., finish also at certain hours, and duration should be 30 minutes, 60 minutes, or similar. And then the result in your testing process is much more realistic instead of having seconds at nighttime or something like that. This is particularly useful if you're showing the project to a client for the first time. You can immediately see realistic data, so the client would be more impressed with how the project works with realistic data simulated automatically, instead of the client spending that time and entering that manually, record by record.

```php
// In ClassScheduleFactory
public function definition(): array
{
    $startHour = fake()->numberBetween(8, 18);
    $startTime = sprintf('%02d:%02d:00', $startHour, fake()->randomElement([0, 30]));
    $endHour = $startHour + fake()->numberBetween(1, 3);
    $endTime = sprintf('%02d:%02d:00', $endHour, fake()->randomElement([0, 30]));

    return [
        'scheduled_date' => fake()->dateTimeBetween('now','+3 months')->format('Y-m-d'),
        'start_time' => $startTime,
        'end_time' => $endTime,
        // other fields...
    ];
}
```

### Tip 12

– The final quick tip, more like a reminder in the genre of "whoever needs to hear this." So I often see unique validation in Laravel validation in form requests or in controllers. But do not forget to set `unique` in that case in the database as well, because maybe in the future that request would come not from the same controller, will not pass through the same form request for validation. It may be a test, it may be a terminal command, it may be a job, it may be something like that in the future. It may be some API by other developers. So the final frontier, the final validation should be always on the database level. Otherwise, you either get random errors or incorrect data in the database, which is even worse.

```php
Schema::table('users', function (Blueprint $table) {
    $table->string('email')->unique();
});
```

So, yeah, these were the tips for September. What do you think? Have you learned anything new? Or maybe you want to discuss one of the tips. Let's do that in the comments below as usual. And of course, subscribe to the channel to get such set of tips every month. I will continue that. And the next set for October will be published in the first days of November. That's it for this time and see you guys in other videos.

## October 2025

Hello guys, time for our monthly tradition on this channel: tips and tricks which I collect from Twitter for the past month. And today for the month of October, I have nine tips for you. So we'll talk about Eloquent, new features in Laravel, hashing passwords, and much more. Let's dive in.

### Tip 1

comes from Martin Joo and this is more like a recommendation or reminder of a package which can help you to sort, filter, and add relationships instead of adding Eloquent queries. This is kind of more elegant syntax if you prefer this syntax. This is optional but look at this beauty. So you write this syntax – here's the zoomed-in version – and then that package Laravel Query Builder will parse your GET request and transform this to actual SQL queries. So yeah, kind of a quick reminder and we will see Martin later in this video as well. He became much more active with Twitter tips, sometimes retweeting his old tips and tricks. So I do recommend to follow him on Twitter if you don't yet.

```php
use Spatie\QueryBuilder\QueryBuilder;

public function index(GetEmployeesRequest $request)
{
    $employees = QueryBuilder::for(Employee::class)
        ->allowedFilters(['full_name', 'job_title', 'department.name'])
        ->allowedIncludes(['department'])
        ->allowedSorts('full_name')
        ->get();

    return EmployeeResource::collection($employees);
}
```

### Tip 2

comes from Liam Hammett who is also pretty active on Twitter sharing tips and tricks about PHP and Laravel. So you know the function `sleep()` of PHP, but did you know that Laravel has its own facade `Sleep` which allows you to have more readable syntax like `Sleep::for()->seconds()`? Because if you use that in PHP you have like `sleep(2)` and that `2` is what – seconds or milliseconds? This is not perfectly clear. So this is clear for readability and also you can use something like that in tests to even test the sleeping process, so to speak. So quick tip by Liam.

```php
// In app code
Sleep::for(duration: 2)->seconds();

// In tests
Sleep::fake();
Sleep::assertSleptTimes(expected: 1);
Sleep::assertNeverSlept();
```

### Tip 3

comes from myself and this is about Eloquent. So did you know that you can use `withCount()` with a condition like this? So in this case user has many metrics, then you assign `login_count` as the result of that subquery which would have `name` as condition, and then as usual you can do `orderByDesc('login_count')`. So use the same result with ordering. Again, a quick Eloquent tip.

```php
public function getTopUsersProperty()
{
    $query = User::query()
        ->withCount(['metrics as login_count' => function ($query) {
            $query->where('name', 'auth:logins');
        }])
        ->orderByDesc('login_count')
        ->take(10);

    return $query->get();
}
```

### Tip 4

comes from Pushpak who works at Laravel. Now it's not a tip, it's more like an announcement, but I guess majority of you don't check the Laravel installer new versions. So there is a new thing that you can choose not only `npm` by default, but you can choose `bun`, `pnpm`, or `yarn` with just a flag with `laravel new`. Thanks to Joe Tannenbaum for this. To use that feature, upgrade your Laravel installer to the latest version.

```bash
laravel new secret --vue --bun
laravel new secret --react --npm
laravel new secret --livewire --yarn
```

### Tip 5

comes from Punyapal Shah who is also very active on Twitter. So I do recommend to follow as well – actually all people mentioned here in this video are worth following if you use Twitter for Laravel content. So this tip is about hashing passwords. So from the early days of Laravel we use `Hash::make()` to well, hash password. So did you know you don't have to do that necessarily? If you have `password` hashed in your Eloquent model, then you can just provide the password as it is as plain text and that `password` hashed would automatically hash whatever string you pass here. Also interestingly, if you ask AI to generate something like that – like password update form or something like that – AI is pretty much always using `Hash::make()` by default because well, this is one of the examples that AI is trained on. So if you want to use `password` hashed as cast, you should provide that in the guidelines or somewhere in the prompt. And side note about AI, I'm planning a video about Laravel Boost new features. They released quite a few things in the last month. So subscribe to the channel to not miss that video later this week probably. But yeah, getting back to this tip, you don't have to use `Hash::make()` specifically.

```php
// remove that unwanted Hash::make() ✖
$user->update([
    'password' => Hash::make('password'),
]);

// Instead, just use this ✅
$user->update([
    'password' => 'password',
]);

// As Laravel by default comes with `hashed` cast
// just check your User model
protected function casts(): array
{
    return [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];
}

// And if it's not there just add it. 😊
```

### Tip 6

comes from Wendell Adriel and it's about Laravel collections. Did you know about the method called `mode()`? So this is the zoomed version where we have a `where` condition plus shipping method which returns the array of shipping methods and then `mode()` will – if we get back to the original tweet – automatically select the most used shipping method. So if we open the official Laravel docs, there's an example here. For example, you have a collection from those four items and `mode()` will return `10` because it's repeated twice. But also if there's a tie, then it would return the array of elements. So if you have a tie – if we get back to the example by Wendell – if we have a tie then we take only the first method in this example. And for the context I'm guessing that shipping method in this case is an enum. So you have standard value or value from methods zero.

```php
final readonly class TeamMostUsedShippingMethod
{
    public function handle(int $teamId): ShippingMethod
    {
        $methods = Order::query()
            ->where('team_id', $teamId)
            ->where('created_at', '>=', now()->subDays(30))
            ->pluck('shipping_method')
            ->mode();

        if (is_null($methods)) {
            return ShippingMethod::STANDARD;
        }

        return ShippingMethod::from($methods[0]);
    }
}
```

And here's how `mode()` works in Laravel collections:

```php
$mode = collect([
    ['foo' => 10],
    ['foo' => 10],
    ['foo' => 20],
    ['foo' => 40]
])->mode('foo');

// [10]

$mode = collect([1, 1, 2, 1])->mode();

// [1]

$mode = collect([1, 1, 2, 2])->mode();

// [1, 2]
```

### Tip 7

comes from Liam Hammett, a repeating guest in this video. Did you know that you can set in the `config/app.php` file of your Laravel application, you can set `APP_EDITOR` and if you have an exception on your page, you can click on that exception in your browser and it would automatically open the specific file in your preferred IDE for you. I haven't tried with all of them, but Liam reports that it works with PHPStorm, VS Code, and Cursor as it is a VS Code fork. So, probably it works with other VS Code forks as well.

```php
// config/app.php
return [
    'editor' => env(key: 'APP_EDITOR'),
];
```

### Tip 8

comes from Punyapal Shah, a repeating guest here again. So I see, by the way, quite a few people repeating guests here who are very active at posting tips on Laravel and PHP. I would count roughly 10 or so people who do that pretty actively. So anyway, this tip from Punyapal is about – he calls it – "one-time values without a DB column." And this is the zoomed-in example. So sometimes you need some value for example for 10 minutes. You can use cache for that. Cache put the token for 10 minutes. If it's within 10 minutes, you can do cache get and then perform some more operations depending on whether the cache is still active. But basically the idea here – this is just one example – the idea here that you don't always need a database column or table. Sometimes for temporary things, there may be temporary solutions like session for example or in this case cache.

```php
// For temporary values like email/OTP tokens,
// avoid adding unused columns in DB.
// Use cache instead (auto-expiry + cleaner schema).

// Store token in cache for 10 minutes
Cache::put('verify:' . $user->id, $token, now()->addMinutes(10));

// Later, when verifying:
$cached = Cache::get('verify:' . $user->id);

if (is_null($cached)) {
    // Token expired
} elseif ($cached == $request->token) {
    // Verified
    Cache::forget('verify:' . $user->id);
} else {
    // Invalid token
}
```

### Tip 9

– I told you that Martin Joo will be back in this video: five lesser known Eloquent tips. So I will put the link to this tweet and all other tweets mentioned in this video in the description below. But for example, let's scroll a few of those tips.

### Tip 9.1

– Did you know about `whereBelongsTo()` instead of doing `where('user_id', $id)` with ID value?

```php
// Instead of this
$sum = Order::where('user_id', $user->id)
    ->sum('total_amount');

// You can use the whereBelongsTo
$sum = Order::whereBelongsTo($user)
    ->sum('total_amount');
```

### Tip 9.2

– Invisible database column from MySQL 8 which is one of the protection mechanisms for passwords, tokens, or payment related information.

```php
Schema::table('users', function (Blueprint $table) {
    $table->string('secret')->invisible();
});

$user = User::first();
$user->secret === null;
```

### Tip 9.3

– Default attribute values. Did you know that you can specify default attribute values not only in migrations or in the logic like in controller, but directly in the model `$attributes` array? You default to `draft` and if you don't specify the value while creating a new model, it would default to that value you specified.

```php
class Order extends Model
{
    protected $attributes = [
        'status' => App\Enums\OrderStatuses::DRAFT,
    ];
}

$order = new Order();
$order->status === 'draft';
```

### Tip 9.4

– Instead of this:

```php
$apple = Holding::select('holdings.*')
    ->leftJoin('stocks', 'stocks.id', 'holdings.stock_id')
    ->where('stocks.ticker', 'AAPL')
    ->get();
```

You can use this. However, `whereRelation` uses `EXISTS` so it won't load data from the stock relationship.

```php
$apple = Holding::whereRelation('stock', 'ticker', 'AAPL')->get();
```

### Tip 9.5

– `updateOrCreate()` is a handy method:

```php
public function index(StoreProductRequest $request)
{
    $product = Product::updateOrCreate(
        [
            'id' => $request->id,
        ],
        $request->validated()
    );
}
```

So yeah, what do you think about this series? Have you learned anything new? What is your favorite of this month's series? And I will keep doing that monthly recap on tips that I notice on Twitter and maybe elsewhere. So subscribe to the channel to get those videos and not miss any of them. So the next collection of tips for November will be in the first days of December. That's it for this time and see you guys in other videos.
