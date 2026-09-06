# Laritor: Laravel Monitor

Hello guys. In this video, I want to show you a very useful tool called Laritor to monitor your Laravel application from all possible angles. So, when the home page says connect everything that happens in your Laravel application, it's pretty much everything. Look at the menu items on the left. I've been trying Laritor for a few weeks now and I can show you real numbers, charts, and entries what Laritor can do. So, if you're currently using something like Laravel Night Watch or similar service, Laritor is another alternative and a pretty strong one. And disclaimer, this video is sponsored by Laritor, but I've been following the journey of the product and its author, Srinath. I hope I pronounced it correctly. So, here's him on Twitter and this is a fascinating story of a person genuinely going deeper with the product trying to deliver a very useful thing for the community. So, let me show you what's inside and how you can use Laritor and what are its advantages over something like Laravel Night Watch.

So, first to install Laritor, you need to sign up on their website. This is the documentation and then you follow the installation guide which looks like this. It's pretty similar to Laravel Night Watch and other similar services. You install a package, you get your API keys, and then you put Laritor sync after deployment and also optionally you can send more metrics which I did in my case.

```bash
composer require binarybuilds/laritor-client
```

```php
<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use BinaryBuilds\LaritorClient\Laritor;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Laritor::register();
    }
}
```

And I've tested it on my website AI Coding Deal .com which gets like a few hundred visitors per day and these are the numbers you saw that in the beginning of this video. So, in addition to the default dashboard of requests and sessions and most active users, which is important because it integrates with your well, Laravel everything, `User` model, sessions, and stuff like that. Then we can scroll down and see more metrics on the dashboard like total jobs, requests, cache events, queries, and average query duration. and you for example may take a look and see some weird peak here and yesterday's evening there were 975 database queries for some reason and you may start investigating.

Then let's briefly go through the menu items. So issues with 404s here. Also interesting thing here is bot requests. So those are tracked as well. So I realized how many bots are attacking the websites at the moment. So there's Feedly, OpenAI. Feedly is still alive with three subscribers. That's cool. Then Net NewsWire and others. So I felt even I felt important with my small website with this one.

Then routes. What routes are the most popular and average duration and P95 and you can of course filter by days or hours in this case. Requests is a bit different from routes. In a way similar thing but with statuses and with charts visually and also you can see 404s here and again trying to hack in a way. So looking at those lists and charts, this is another proof how many automations we have these days, bots and crawlers and malicious things on our website.

Then there are sessions for example and I can click on any session and see what that bot actually was going for. So it got only to one page but maybe others non-bot users would go for more. So I can open my own session where I was browsing through benchmarking and this is how you get those results.

Then there are artisan commands which some of them are in the scheduler or actually in this case all of them are in the scheduler and you can see again how much does it schedule tasks. This is almost the same thing and also status healthy or not healthy and if there are failures here as well.

Jobs. So I'm using another system called Simple Stats, which we'll probably demonstrate in another video on this channel. So, jobs from that one and processed. Let's see. Those are the details about specific jobs and also job insights. This is interesting. Insights about specific job and duration and average wait time and stuff like that.

Exceptions. Pretty recently, I got one exception with unique slug, I remember. So, Laravel is also an exception tracker.

Database queries. This is a typical thing for such tracking systems. So, yeah, the data is here.

What else? For example, logs. You can view the logs from your Laravel log also here. So, all of that from just installing Laravel and enabling that. So, I didn't actually enable manually anything. And this is kind of the point and advantage here. Almost zero config system with a lot of data based on your Laravel application.

And a few things kind of cherry on top. So, for example, you can have DB schema here. You can have your health check. And those are inactive at the moment, but I can activate it with additional configuration. There are feature flags, which I don't have in my project. You can add custom events and alerts. For example, alert on exceptions. So, yeah, a lot of things.

In addition, you get emails like this for exceptions. So, it's exception tracker again with more details. And also yesterday, I released this email, which I didn't even know I would get. The period and weekly performance snapshot, which looks like this. Interesting PDF that you can present during your meeting to your colleagues, for example.

In addition to that, there are quite a few customization options. So, here in the documentation, you can have environment variables with enable or disable something or, for example, max events per occurrence. Also, you can filter stuff. So, what events to log or not to log. There are a lot of available overrides, like ignore specific requests, like these ones.

```php
<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use BinaryBuilds\LaritorClient\Laritor;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Laritor::ignoreRequests(function ($request) {
            return $request->is('health-check') || $request->is('horizon/*');
        });
    }
}
```

Also, for personal data or sensitive data, there's redacting, so you can register redactor, which would hide or redact email addresses, IP addresses, and other user details like this.

```php
<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use BinaryBuilds\LaritorClient\Laritor;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Laritor::redactFields([
            'password',
            'password_confirmation',
            'credit_card_number',
            'email',
        ]);
    }
}
```

Or you can go the opposite direction and add additional information for authenticated user, like user ID, something specific. This is also possible.

And now, let's check the pricing page and compare to something like Nightwatch. So, here's pricing. Free trial, 300K events, which may be a lot or not a lot, depending on your project. And then the price may look similar to Nightwatch, $20 per month for 20 million events and then extra per events. But, what is an event? For all those things that I've shown you in this video, how many events did I get? So, this is my billing page and currently I'm on free plan, but the author assigned me 1 million events. But, during this period, I received that many events per day or per month, and this is probably the main number, projected end of month event usage. So, I would run out of free trial. On this case, it's not 300,000, it's more. But, the usage is pretty stable and then I would pay $20 for this month, which again contains 20 million events. So, I would totally not jump over $20 per month.

And we can actually compare that pricing to Nightwatch. So, Laritor creator smartly added a separate page comparison against Nightwatch. And of course, he is biased and of course, he will say everything that it's best Laravel Nightwatch alternative and Laritor gives you more. So, it's a bit too salesy in my opinion. And of course, in head-to-head capabilities, he will emphasize what Laritor has, what Nightwatch doesn't have. But also, there are things the other way around. So, for example, deployment tracking is supported by Nightwatch and not supported by Laritor. So, it's pretty fair.

But in terms of pricing, there's the calculator. But in general, let me zoom that in a bit. Nightwatch for $20 per month gives 7.5 million events at the time of shooting this video, and Laritor gives more for the same $20 per month. And then there's calculator at the bottom, which with default values like 500K requests per month, and these numbers are pre-filled. And it shows, of course, again, very good move from marketing and sales point of view, it feels like Laritor is cheaper than Nightwatch. But this comes if you are over $20 plan on Nightwatch.

And the final note about Laritor is changelog and about page, and I do want to emphasize. I like the stories of the builders, and by using Laritor, you will support a builder who is really passionate about what he does. So, this is the changelog with new things appearing in August and in July. So, pretty active. But also, in about section, the story behind why Laritor exists, and it started way back in '24. So, it's not vibe coded, it's not a one-shot thing. It has been around for, well, a few years now. And it started even before Laravel Nightwatch, the idea, the initial commit. But the release was a year after, and the first paying customer was a few months even later. And now it feels like Laritor is ready for expansion, and you may participate in that.

So, go to laritor.com. As you saw, free trial for 300k events is available and try it for yourself on some small project. I was personally pretty impressed. Again, this video is sponsored by Laritor, but I'm genuinely impressed. I'm trying to be unbiased reviewer on this channel, but in this case, I don't have anything bad to say, to be honest. It just works.

What do you guys think about such tools in general? What are you use? Are you using Nightwatch, other competitors? And what do you think about the future and potential of Laritor? Let's discuss in the comments below. That's it for this time and see you guys in other videos.

---

---

Hello guys. In this video I want to quickly demonstrate to you a package called Laravel Fuse, which grew in popularity massively over the last months and this is created by Harris from Laravel News with already 430 stars on GitHub. And also last time Harris tweeted, it blew right past 50k installs and last time I checked on Packagist, it's already at 55,000 installs. So pretty popular and what it does, the problem with some packages including this one is that the description doesn't really explain what the package does well enough. So circuit breaker, what does that actually mean? And also protect your queue workers from cascading failures. What does it mean cascading failures? Let me demonstrate. And side note, it's very sunny outside. I usually don't shoot videos at this time of the day, but yeah, it's summer all over Europe. Pretty sunny, but I don't want to change anything in my setup. I just want to shoot this video. So bear with me with this sunny and almost unseen face in the corner. Anyway, it's not about me, it's about the package. So this is the problem how Harris described it himself. When some of external service goes down, then you have a problem not only with queue workers, but also with other queues that are waiting for resources. Let me demonstrate that with demo. So I asked Claude Code to create me a dashboard using Fuse package to simulate the scenario. Imagine some kind of e-shop and you have a few external services for each order. So when some order happens, you have to accept the payment, you have to send an email, you have to send SMS and you have to call some kind of shipping API. So four external calls for each order. And if you simulate for example 100 orders or 500 orders, there will be jobs in a queue. I will enable that in a minute. And then what happens when the fuse is off? This is a toggle switch. Look what happens. I place 100 orders, which puts 400 jobs in the queue, and they complete successfully by default. I'll show you the code in a minute, but I can enable or disable the health of each external payment to simulate, for example, Stripe goes down. I click this, it is failing, and now we have wasted calls to the dead service. So, some jobs are completed, those three, but also wasted calls to Stripe, which is still down. They are more and more increasing, which takes the resources of the server, and other jobs fight for those resources as well. Now, if I enable that again healthy, then it should be going up again. And for example, if we make two services failing, then this wasted calls is increasing. So, basically, the queue worker keeps calling that external service. Of course, it depends on the queue job parameters like max retries, back off, and stuff like that, but the problem is exactly that, as Harris describes, that your entire queue system freezes because of, well, the queue is stuck, potentially. And if it goes down at 11:00 p.m. when no one is around to support or do something, then it may break the whole queue mechanism for the rest of the night or something like that. Now, look what happens if I enable fuse. In this case, we have 400 jobs completed after all, so I re-enabled the services successfully. So, 400 jobs for 100 orders. Okay. Now, let's enable fuse, and let's again place 100 orders, and those jobs should increase again as successfully completed. And now, again, let's put the Stripe down with 500. And this is the main thing. Stripe started failing, fuse is watching. And if fuse detects enough failures from some Stripe or whatever service, then it will activate should activate. Yes, exactly. Fuse tripped the breaker. So, that means that it will not call that dead service anymore for a while, for some time, while others are successfully processed with the queue. And of course, this may be not the right example because if the payment is down, then you shouldn't send emails for successful payment, but you get the idea. The resources of the server are not taken for that external service. And then as soon as I get the Stripe up and running again, then all services healthy orders are flowing normally and wasted calls don't grow again. So, this is the demonstration. Now, let me show you the configuration and the code. So, this is the main mechanism how it works. If threshold is reached for some kind of number of failures, then timeout period is enabled and only after that timeout, fuse is trying again once, if I understand correctly. And if that is open again, Stripe is up again, then it is back to normal. So, the fuse gets out of the way. That's why it's called circuit breaker. The circuit is closed again, something like electricity circuit and fuse got its job done. So, this is the explanation in text form. Now, how does it work? The installation is simple:

```bash
composer require harris21/laravel-fuse
```

Then quick start is just adding this middleware to your queue job. That's it. Circuit breaker middleware with name and some parameters. Or if you prefer the syntax with attributes, this is the attribute `UseCircuitBreaker`. Also, there are quite a few configuration options. You can look at them in the documentation, but I will just show you the code of that specific project. Also, there are peak hours and more things. So, the documentation is pretty big. Also, it depends on what is failure. So, 429 is it a failure or not? So, connection refused. Is it a failure or not? So, Fuse has opinions on that, but you can override them. You can have custom failure classification like this. So, in my demo project, I have four queued jobs as I mentioned, and there's one external service job kind of an overarching class that uses Fuse inside. So, let me zoom that in with the code. So, this is kind of the parent class that has middleware here inside:

```php
<?php

namespace App\Jobs;

use Harris21\Fuse\Middleware\CircuitBreakerMiddleware;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

abstract class ExternalServiceJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    protected string $serviceName;

    public function middleware(): array
    {
        return [
            new CircuitBreakerMiddleware($this->serviceName),
        ];
    }

    abstract public function handle(): void;
}
```

And that handle just calls something. It's a fake demo. I'm not actually using Stripe or any external service, but no matter what this does, this is what we're talking about, middleware, that is then used in all four queued jobs. `UseCircuitBreaker`, and then it extends external service job, the parent class, and then specify which service to increase an increment for the dashboard:

```php
<?php

namespace App\Jobs;

use Harris21\Fuse\Attributes\UseCircuitBreaker;

#[UseCircuitBreaker('stripe')]
class ProcessStripePaymentJob extends ExternalServiceJob
{
    protected string $serviceName = 'stripe';

    public function handle(): void
    {
        // Simulated Stripe API Call
    }
}
```

So, this is a fake example, but pretty good for demonstration, in my opinion. Also, if we take a look at app Fuse, I have custom failure classifier. So, for example, exception of duplicate charge custom exception should not count in this case, return `false`:

```php
<?php

namespace App\Fuse;

use App\Exceptions\DuplicateChargeException;
use Throwable;

class CustomFailureClassifier
{
    public function __invoke(Throwable $exception): bool
    {
        if ($exception instanceof DuplicateChargeException) {
            return false;
        }

        return true;
    }
}
```

And on the dashboard, for example, if we enable Fuse on, but make Stripe as rate limited 429, it will not count as failure by default. So, if we start placing the orders, and that number should go up, wasted calls are still happening because 429 is not really a failure. It's a rate limit or whatever you call that. Maybe we're out of API calls or AI tokens for that external service or something like that. But, if we go to server error, then failing and then fuse starts watching because the code is 500, which is our server error and not 429 external. And yeah, as you can see, at some point, fuse tripped the breaker, and let me show you what is the configuration. So, if I understand correctly, minimum request five, and after that, fuse is taking over. But, also, in addition to my own custom dashboard, fuse itself has a status page, which you can reach at `/fuse`, which looks like this. Circuit open protection active, opened at And now, if we change, for example, Stripe to healthy again, let's see what the dashboard shows. Yep, closed, all systems operating. And you can also filter this by different circuits, so there are payments, email, SMS, and shipping by the name of each circuit. And as you can see, we are down to zero because all the jobs are completed, 1,200 jobs, so three times 400. So, thank you, Harris, for this open-source and free package. Interestingly, credits built by Harris for Laracon India 2026. So, the package that was built for the conference, it seems like now it's getting popular with 55,000 downloads and installs. Great job, Harris. The link to that package will be in the description below. What do you think about it? Will you use it in your project or what other similar problems with queues you can remember? We can discuss all of that in the comments below. That's it for this time, and see you guys in other videos.

---

---

Hello guys. In this video I want to show you a new Laravel package called Trace Replay by Ismael Azaran, which has very unclear description if you ask me, but the screenshots say it all. This is the main screenshot dashboard to basically watch the processes in your Laravel application. And I have tried it out and I will show you that in action. The author himself positions that package against three competitors: Telescope, Debugbar, and Clockwork. And of course, as every package creator ever, their own package is best ever against any other competitor. That's cool. But also when I shared that package on Twitter and that tweet got more than 100 likes, which means that people liked it. This was the comment, so it seems more like Laravel night watch in a way. So let's see what it actually does. And I tried it on this demo project I created with Laravel and Livewire a few months ago. And if I click, for example, some expert to book appointment, each request will be logged with Trace Replay. And if I select a service, select a slot to book the appointment, continue, then I need to fill in my details, so I'll use Fake Filler Chrome extension, review booking, and then confirm booking. The UX is pretty bad. It was just a demo project with AI actually. So yeah, some actions happened. Now what do I see on the dashboard of Trace Replay? So this was the view before all of those actions. Now I refresh and I should see more numbers. Let's zoom that in. And let's see what actually happened. So `GET` request for the page, then `POST` Livewire update. And you can go, for example, to any page and see the request. So this feel to me more like Laravel night watch, to be honest. And the package is called Trace Replay because of this button, so you can replay any HTTP request, and then you see original response and replayed response. For example, if you fix some bugs and then you want to retry. Now if we get back on the dashboard, you may see these things, `booking.something`. And these are kind of breakpoints or login points, if you wish, in your Laravel controller or Livewire component in this case. You may have this, `TraceReplay::start()`. So, set service is the actual kind of process, which may contain more subprocesses:

```php
<?php

namespace App\Livewire;

use Livewire\Component;
use TraceReplay\Facades\TraceReplay;

class BookingComponent extends Component
{
    public function setService(int $serviceId): void
    {
        TraceReplay::start('set_service', ['service_id' => $serviceId]);

        TraceReplay::step('fetching_weekdays');
        // Logic to fetch weekdays...

        TraceReplay::end();
    }
}
```

So, if I click this, set service, then weekdays, then HTTP request, then payload, and what were the database queries, and service ID one is attached here. So, this is the context with service ID, then `TraceReplay::step()`, and then end success. So, this is kind of for debugging what happens inside of, for example, a method inside of controller or Livewire component, or basically wherever in your code. Start context, and then step and end. And then in here, you may switch, for example, to booking weekdays, and then see the SQL query and other data for the user. Let me zoom that in even more. So, these are the queries visible for this checkpoint. Also, for example, we may throw an exception, so let's simulate that, and let's see what happens:

```php
<?php

namespace App\Http\Controllers;

use Exception;

class HomeController extends Controller
{
    public function __invoke()
    {
        throw new Exception('Simulated application exception.');
    }
}
```

So, on the homepage, there's exception, and then on the dashboard of trace replay, we have 500, and we may trace the stuff. And not only trace, there's a button AI fix prompt, which is actually similar to exception page on Laravel button copy as markdown. So, AI fix prompt gets you the data maybe in a better format than copy as markdown, maybe fewer tokens, but basically you paste this one into whatever you want, cloud code or codex, so it could maybe fix your errors. This is the documentation part. AI debugging, no API key required. But also, you may specify your API key to your AI driver, in this case, OpenAI, Anthropic, or Ollama are shown. And then maybe you would not need to copy-paste it anywhere. And yeah, in this video I just scratched the surface of that package. These are the features listed on readme, which is pretty big, so you can read that in full and try it out yourself. There are some export artisan commands and stuff like `php artisan trace:replay-bar`, whatever that is, probably something like the bug bar, and more features. So, yeah. What do you think? Would you use something like this? Compared to Laravel Night Watch, it's local and free. But, of course, has smaller amount of features than Night Watch, probably, if I understand correctly. And compared to other local debuggers, is it that better as this screenshot shows? Not sure. If you try it for extensive amount of time, please tell me in the comments whether this package is that great and worth attention, so maybe I will shoot more in-depth and deeper dive video on this channel, or maybe even as a course, if it's proven to be valuable. Let's discuss, as usual, in the comments below. That's it for this time, and see you guys in other videos.

---
