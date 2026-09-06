# Consuming External APIs with Laravel HTTP Client

Hello guys, today I want to show you a few simple examples how to get some data from external API into Laravel and with that I will show you Laravel HTTP client which appeared in Laravel 7 and replaced older Guzzle or in fact built on top of that. So first historical change and what is HTTP client and then we will look at three examples.

So historically there was a Guzzle package which is PHP package for any PHP API requests. It's PHP HTTP client which you can use in Laravel, Symfony, or without any framework. And this was used historically in Laravel and you may have seen in the past something like this:

```php
<?php

use GuzzleHttp\Client;

$client = new Client();
$response = $client->request('GET', 'https://api.github.com/user', [
    'headers' => [
        'User-Agent' => 'testing/1.0',
        'Accept'     => 'application/json',
        'X-Foo'      => ['Bar', 'Baz']
    ]
]);
```

So these requests to get some data from the external API like GitHub in this case. In Laravel 7 there was a new thing on the market and here I opened Laravel News article at the time, so March 12, 2020, so more than a year ago. HTTP client introduced a Laravel way on top of Guzzle. So the syntax was more Laravel-ish, so `Http::get()`, then `body()`, then `json()`, and it's more easy to use and it also added some Laravel stuff on top of that. So for example, no boilerplate setup, meaning that you didn't have to install Guzzle before that. Every time you wanted to do the Guzzle request, you needed to `composer require guzzlehttp/guzzle`. From Laravel 7 and until now, if you go to `laravel/laravel` official `composer.json`, you have Guzzle as a required dependency for any Laravel project, which means that in new Laravel project, without any installation or boilerplate or anything, you can do requests like this, just include the facade, use the facade and do `Http::get()`:

```php
<?php

use Illuminate\Support\Facades\Http;

$response = Http::get('https://api.github.com/users/octocat');
```

So it's much easier to start and then quite a lot of Laravel methods of failing requests, of chaining the setup, and we will take a look at a few examples now.

The first example is from Spatie CBE open-source repository, and here I'm showing my Laravel Examples page with this example. FreeGeoIP is an open API, free API to get the country from IP address. So for example, if we launch that in the browser directly and I have put my IP address here, I will zoom it in, the result is country code Republic of Lithuania and latitude and longitude and time zone. So to get that, all you need to do with HTTP client, if we go back to our example, is just do `Http::get()` like this:

```php
<?php

use Illuminate\Support\Facades\Http;

$response = Http::get('https://freegeoip.app/json/' . $ip);

if ($response->status() === 200) {
    $countryCode = $response->json()['country_code'] ?? 'US';
}
```

Then you have `$response->status()` and `$response->json()`, and that JSON is actually this one. And what was used in that Spatie example is just `country_code`, so I would get the `LT` value, and there's also fallback value of `US`. So this is example of a free public open API and how to get the data from it without any authorization.

Second example is from the same Laravel Examples, but it's source code to update the GitHub repositories. So in the project we have open-source projects and every project has the amount of stars and when it was updated. So to update those, we have an Artisan command every night to update the GitHub repository. So for each of the project we do a request to API of GitHub, and here we have `withToken()`. And GitHub works, GitHub API if we open the documentation of API, it requires API token, which can be personal access token which you can access from settings, developer settings in your GitHub account. So that token is then passed with a method `Http::withToken()`:

```php
<?php

use Illuminate\Support\Facades\Http;

$response = Http::withToken($githubToken)
    ->get('https://api.github.com/repos/' . $repository);

if ($response->status() === 200) {
    $data = $response->json();
}
```

And under the hood `withToken()` can be traced to this:

```php
<?php

use Illuminate\Support\Facades\Http;

$response = Http::withHeaders([
    'Authorization' => 'Bearer ' . $token,
])->get('https://api.github.com/repos/' . $repository);
```

With header `Authorization` and then type of authorization and then space `token`. By default the type of authorization is `Bearer` token, which is exactly used in this case, but you can do something differently. So `withToken()` and then again `$response->status()` and `$response->json()` is the result of what we get. So this is also pretty similar way to get the data, with one difference that is not public, it's with token.

And the third example that I wanted to show you is chaining of HTTP request. So in the open-source repository Astrotomic `opendoor.me`, there is a `GET` request to get the JSON of GitHub colors. There is a specific repository called `ozh/github-colors` that returns the colors of programming languages for any list that you want, and the whole colors are listed in the `colors.json` file here hardcoded. And if you click on raw here, it provides the same JSON in the public URL without any authorization or authentication. So this is exactly what was done in that `opendoor.me` example: `Http::get()` from that JSON. An interesting thing, you can then chain the results with a lot of operations afterwards, so `Http::get()`, then `collect()`, then put into collection, then map over collection within one sentence:

```php
<?php

use Illuminate\Support\Facades\Http;

$languages = Http::get('https://raw.githubusercontent.com/ozh/github-colors/master/colors.json')
    ->collect()
    ->map(function ($item, $key) {
        return [
            'name'  => $key,
            'color' => $item['color'] ?? null,
        ];
    });
```

So `$languages` equals and then all that long stuff. And the beginning of that stuff, it's `Http::get()`, the result is JSON, and then you put JSON into collection and do whatever you want. So this is also an advantage of using HTTP client, because it has that chaining stuff.

Also there are more options like timeouts, like retries. You can specify the amount of seconds when it times out, the amount of times to retry, how to handle the errors, so for example if it's failed, if it's server error exceptions and all of that:

```php
<?php

use Illuminate\Support\Facades\Http;

$response = Http::timeout(3)
    ->retry(3, 100)
    ->get('https://api.example.com/data');

if ($response->failed()) {
    // Handle error...
}
```

So I encourage you to read all the official documentation and I will link that in the description below. So a lot of options of HTTP client like for example `dd()` even exists here:

```php
<?php

use Illuminate\Support\Facades\Http;

Http::dd()->get('https://api.example.com/data');
```

And in this video of course I discussed only the getting of the data, but the same HTTP client is good for posting the data like this: `Http::post()`, `PUT`, and `PATCH` requests:

```php
<?php

use Illuminate\Support\Facades\Http;

$response = Http::post('https://api.example.com/users', [
    'name' => 'Steve',
    'role' => 'Network Administrator',
]);
```

So you can also interact with external APIs with posting the data with the same HTTP client.

If you want any more examples with HTTP requests, then list below in the comments what APIs or what external services do you want me to cover, and I will cover it either on my Laravel Examples with example code or in the next video on this YouTube channel. And subscribe to the channel and see you guys in other videos!

---
