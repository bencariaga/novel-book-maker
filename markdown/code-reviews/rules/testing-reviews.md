# Testing Reviews

Hello guys, for quite a while I haven't done code reviews on this channel, and I received a tweet mentioning me about tests. So someone asks to review a test suite in Laravel: "I'm sure I'm not doing some things right." First, before doing that, I want to congratulate that person on courage, on attitude, and on behavior. So you have to be really humble and with the right attitude to tweet to someone who has a lot of followers, publicly admit that "I'm sure I'm not doing some things right," have a public repository, and also have the courage to ask me to review, as I'm a busy person and I don't have much free time. So that in itself is already a huge achievement in my opinion, and that's why I decided to spend some time and help that person with my review. It won't be a code review; it will be just a review of some of the tests, and I will show you why "some." So there's `tests/Feature` and `tests/Integration`. A few tests I haven't even looked at in the project—I haven't even launched the project visually. I'm looking just at the tests and will comment on what I find missing or incorrect, or maybe could be done better.

So I started my review by downloading the code and just trying to launch `php artisan test`. The only thing I've changed is in `phpunit.xml`: uncommented the in-memory SQLite database, because I like for smaller test suites to start with SQLite unless I find some feature which is MySQL-specific. Anyway, `php artisan test`, and here the first thing that I will mention: if you put your code into code review by your colleague or in public, prepare that code. Prepare that code so that the reviewer wouldn't have to spend time to polish it, to configure something, or to understand something. So, for example, "Test suite 'Unit' not found." What do you mean not found? So now I need to debug why. Okay, let's close that and let's see `phpunit.xml`. Yeah, there's `Feature` and there's `Integration` folders to be launched, and there's also `Unit`, but there's no `Unit` folder here—there's only `Feature` and `Integration`. So that person added the `Integration` but forgot to remove the `Unit` tests if they don't have any.

Next launch: `php artisan test`. Now it is successfully passing—I mean, the process is working, but 46 failed tests. And now, if you asked me to review your code, which ones should I focus on? I thought it would be like two or three failing tests, or maybe all passing with just some syntax to be improved. But now we have a lot of failed tests. While just browsing the code, I realized that it doesn't use `Illuminate\Foundation\Testing\RefreshDatabase` in many test cases and many files, that's why the error is "no such table." But I didn't spend more time—for all of you I have like 30 minutes or something. I didn't spend time on fixing that. What I did spend time on was a few tests that were actually working and passing, so let's focus on those and I will show you a few of my comments.

So `AddCommentTest` is the first in the line, and if we launch that with `--filter=AddCommentTest`: pass, pass, pass. Great! Now let's see what's inside of that `AddCommentTest` and what can we improve.

So the setup is: create a new user. What is that `createUser()`? It's a function inside of `Tests\TestCase`. So they added another function `createUser()` for creating a new user, which would be used in any test, in any feature, in any method. That's a good thing to have.

Go back to `AddCommentTest`: `test_endpoint()`, test what endpoint? And this is the first thing I've noticed: the naming of the tests. So `pass_endpoint_comment_edit_success`, I would actually improve the naming. Not just `wrong_post_pass`, but `cannot_add_comment_if_post_is_wrong`. Also `cannot_add_comment_if_body_is_missing`. Also `cannot_add_comment_if_body_is_less_than_10_characters`. That would be much more readable for other developers in the future. So I will change `test_endpoint()` to `comment_store_endpoint_works()`, something like that.

But even here, actually, this test is questionable: so it tests that the endpoint works, which means the route works, and it asserts that it redirects, but redirects to what? I don't think that test is really useful. It tests that the route exists, basically, so you don't have 404. But you would get that error from any of the tests below separately. Test that the route exists? I don't think that's really useful to be honest.

And then I see that `self::HTTP_REDIRECT` and `self::HTTP_NOT_FOUND` are constants from the same `TestCase`. Not sure if you're aware, but you don't need to define those constants—they are in Symfony, which is used by Laravel. So you can do something like `Response::HTTP_FOUND`. That `Illuminate\Http\Response` or `Symfony\Component\HttpFoundation\Response` class contains all those status codes.

```php
<?php

namespace Tests\Feature;

use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class AddCommentTest extends TestCase
{
    public function test_comment_store_endpoint_works()
    {
        $response = $this->get('/comments');

        $response->assertStatus(Response::HTTP_FOUND);
    }
}
```

This is the list of `HTTP_` whatever you want. `HTTP_FOUND` should be here somewhere. `HTTP_FOUND`, that's an interesting name, but anyway, all those status codes exist already in Symfony. No need to redefine them in `TestCase` unless you want different names.

Next, what I can see in that `AddCommentTest`: `$this->be($user)` and then `$this->post()`. I didn't even know that there's this `be()` feature! What I've been using so far, and it's actually shorter or maybe a more convenient way, is `actingAs()`. So `$this->actingAs($user)->post()`. So there's no need to have separately `$this->be()` here. This is shorter, or if it becomes longer, you can of course make that in separate lines like this, more readable maybe:

```php
<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class AddCommentTest extends TestCase
{
    public function test_user_can_post_comment()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->post('/comments', [
                'body' => 'This is a valid comment text.',
            ]);

        $response->assertStatus(200);
    }
}
```

So this is what I would improve as well. This looks pretty good: comment store with post and assert the validation. Great! Then post and body and `assertSessionHasErrors()` for less than 10 characters. This is also good because it generates the text with 5 characters. Then another test of another case generates some fake data, pass that, and validate something else. Also good!

So there's not much to improve here either, except maybe what I would do is not create the data with `Illuminate\Foundation\Testing\WithFaker` or `$this->faker` here all the time. Factory for the models, yes, it's definitely needed, but the data passed to the API should be more specific, like real. I even like to have meanings to those, for example, `'valid comment text'`, something like this. So it should be readable, not just any sentence. Besides, factory sentences may create something unexpectedly invalid, so the test may be failing just because something goes wrong with the factory generator. So maybe I would improve that one.

So we'll reach the end of this file. Nothing really major wrong here, a few things to tweak.

And then I want to touch on the second file, which is `DeleteCommentTest`, which also almost works. So if we launch that `php artisan test` with filtering that class, it fails because there's no such table `users`. So that's how I found out that there's no `RefreshDatabase` happening. And when I add it:

```php
<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeleteCommentTest extends TestCase
{
    use RefreshDatabase;

    // ...
}
```

and relaunch, then one of the tests passed. Cool!

And now let's see why the other fails. It's actually the same reason: `Comment::factory()` tries to create a comment from `$user` and the `$post`, but they don't exist in the database. If you want to create some data in the factories that relies on other models, you need to fill them somehow. One option is to have seeds automatically launched with `RefreshDatabase`, or another way is to actually create the user like this. And that person did half of the job, so `user_id` is here, but `post_id` isn't. So we need to also have `user_id` and duplicate `post_id` with `Post::factory()`. Will it work? Let's see:

```php
<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeleteCommentTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_delete_own_comment()
    {
        $user = User::factory()->create();
        $post = Post::factory()->create();

        $comment = Comment::factory()->create([
            'user_id' => $user->id,
            'post_id' => $post->id,
        ]);

        $response = $this->actingAs($user)
            ->delete("/comments/{$comment->id}");

        $response->assertStatus(200);
    }
}
```

And the same thing for another method: we just don't need to pass `user_id` with factory, we need to pass the exact `$user` like this. And let's see if it works now. Relaunch: now three tests passed!

So one of the important things while working with automated tests is actually setting up the test. It's called "arrange" sometimes. It's about creating the data you need to create—with or without factories, that's your personal choice. But you need to set up the right scenario. What needs to be overridden should be overridden for this specific test, although factory says differently. And also you need to make sure that the data for that delete actually exists in the database.

So that's it for that quick review. I had planned 30 minutes on that, so 15 minutes while actually setting up and reading the code, then 15 minutes to shoot this video. It will be probably edited down to a 10-minute video or something, but I hope it's still helpful. The tests are going in the right direction, just needed to be implemented for all the other files in that test suite.

If you want to find out more about automated testing in Laravel or my approach to doing that, I have two courses: *Laravel Testing for Beginners* for those who haven't even started, and then for those who want more practice and more interesting and challenging scenarios like faking, mocking, and external APIs, there's *Advanced Laravel Testing*. Both video courses available as part of my membership on laraveldaily.com, so subscribe to yearly or monthly membership there.

That's it for this time, and see you guys in other videos!

---

---

## Reacting to Testing Best Practices: A Critical Review

Hello guys, one of the most popular types of YouTube videos online are actually reaction videos, so someone reacting to something. So I thought, why don't I do something similar reacting to tutorials of my colleagues and friends online, commenting myself: do I agree with everything, maybe I can suggest anything, or maybe I learn something myself? So I will try it based on an article by Benjamin, who is really active in the Laravel community recently, and he's really good at writing so-called listicles or step-by-step tutorials emphasizing the main things you need to know about a certain topic. And in this case, the topic is testing. So he's listing 10 testing best practices. Do I agree with all of them? Let me find out together!

And the first tip by Benjamin is **simplify your tests with Pest**. And here's an example test method and class with PHPUnit and a much shorter one with Pest:

```php
<?php

// PHPUnit example
namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }
}
```

```php
<?php

// Pest example
test('the application returns a successful response', function () {
    $response = $this->get('/');

    $response->assertStatus(200);
});
```

Personally, I don't fully agree that it should be number one on the list. All I remember, there was a poll in the Laravel community: what do you use, PHPUnit or Pest? And it was relatively similar, almost 50/50, so it's a personal preference. Yes, Pest is a great tool, and I have videos about that, and it makes your code shorter, but it's not necessarily—I wouldn't call it a best practice. It's one of the tools you may choose to use.

Let me go to tip number two: **run your tests on the production stack**. At first, I've read that as "run tests on production", which is a totally separate topic. But what Benjamin means here is that the testing environment should be identical, as identical as possible, to your live server. So, for example, if your live server is MySQL, you shouldn't run tests on SQLite or other database drivers. Similar with caching driver or whatever other configuration you have, PHP versions, and stuff like that. That should be identical, ideally identical on all the environments: your local environments of all of the colleagues on your team, testing, and production. So this tip is not that much about testing, but specifically used in the context of testing. So I do agree, and I encourage you to do what Benjamin says here.

Tip number three: **write feature tests, not unit tests**. And this is interesting. The term "unit test" is kind of a global thing, not only in Laravel, and it's mostly used to describe automated tests. In Laravel, historically, there are two folders: `tests/Feature` and `tests/Unit`. And in most cases, what developers do in Laravel, they test features:

```php
<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    public function test_user_can_access_dashboard(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertStatus(200);
    }
}
```

So my opinion is the same as Benjamin's here, so you should write feature tests first, focusing on the most risky and important features, like permissions or payments, or just start with the page loading at all with different endpoints and pages. And only in some cases it makes sense to write unit tests for specific units of your application, like service classes and stuff like that. I've seen many projects, open source and closed source, with just feature tests, and the `Unit` folder is not even present, and that's totally fine in Laravel.

The next tip by Benjamin is **faking remote services using Laravel HTTP client**. Testing third-party APIs is a separate big challenge, and I have an article about that, and I'll link that in the description below. But what Benjamin is trying to say here is that you should use `Http::fake()` to avoid the actual HTTP call, the API call, and assume that the API call will actually be successful, and what your test is about to test is your application behavior:

```php
<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaymentGatewayTest extends TestCase
{
    public function test_payment_process_calls_external_api(): void
    {
        Http::fake([
            'api.paymentgateway.com/*' => Http::response(['status' => 'success'], 200),
        ]);

        $response = $this->post('/pay', ['amount' => 100]);

        $response->assertStatus(200);
    }
}
```

An HTTP client of Laravel has a great feature around that.

The next tip is to **run tests automatically, for example, with GitHub Actions**. And this is a very, very good tip, and this unlocks the whole power of automated testing, making it truly automated. So whenever you commit to a GitHub repository or make a pull request, for example, from `develop` branch to the `main` branch, before the review of the person who is responsible for deploying the project, it will be reviewed by automated tests on the virtual environment of GitHub. It's such a mental relief to know that even if you forgot to launch tests, GitHub will do that for you and will flag anything you missed. Of course, provided that the tests are written and they are good tests. But basically, you can configure any MySQL environment, which again should be as identical as possible to your live environment, and then at the end it runs `php artisan test` and tells you if it is successful. Very, very good tip, especially if you work in a team.

The next tip: **deploy Laravel code automatically when your tests pass**. I wouldn't sign for that. That's my personal opinion, and of course it depends on the projects, on the team, and on the structure and the plan of your deployments in general. In some projects, so-called continuous deployment and many deployments per day are kind of a natural thing. But for smaller projects within smaller teams, I still prefer someone manually clicking the button like a stamp of approval that we can actually deploy when we need, not automatically. But again, it's a personal preference of the team and depends on the situation.

Next: **write a test to confirm a bug fix**. So whenever a bug happens, the tip is to fix the bug and write the test so it wouldn't repeat. And this is generally a good tip, except for the scenarios where writing that test and preparing all that scenario for some edge case would take a really long time. That's what often happened to me over my career: in some cases, writing an automated test requires a lot of preparation of specific data, specific situation, configuration, and stuff like that. So I wouldn't be so religious about this tip. It's a good tip if it's a quick test to write.

The next tip: **test your views**. And this is the code: `$response->assertSee()` and `$response->assertViewIs()`. And in this case, I'm a bit skeptical about that. For example, `assertSee('type="email"')`: it may be `type="email"`, but in a different field, for example. And in some cases, that HTML of the Blade is repeating, with different like CSS classes repeating in various places, so it's pretty hard to guarantee that, for example, `assertSee('button')` means the actual button that you're testing for:

```php
<?php

namespace Tests\Feature;

use Tests\TestCase;

class ProfileTest extends TestCase
{
    public function test_profile_page_displays_correct_information(): void
    {
        $response = $this->get('/profile');

        $response->assertStatus(200);
        $response->assertViewIs('profile.show');
        $response->assertSee('User Profile');
    }
}
```

So in most cases, if you want to test that something is in Blade, I would limit that to basically the most important text pieces, for example, and not the HTML code like in this case. But again, as with everything, it's a personal preference. For that specific case, there's Laravel Dusk for testing within the browser, so you can configure that and then have kind of more features to test different parts of your HTML in the browser.

And the final pieces of advice of Benjamin's article is **don't overthink your tests**. And I would totally agree and emphasize: if you are at a point with no tests or very minimal, don't think you need to have 100% test coverage, or write tests for every route and every feature and every Blade view or Livewire components or whatever. Start simple: test if page loads, test if `POST` request to that endpoint returns 200, test if validation works. So don't forget to test good and bad scenarios, but even if you write 5 or 10 tests, it's much better than zero. And from there you can iterate, you can write more with time, and when you get to the complex tests, then you make it more complex and think a bit deeper. But on the surface, the majority of the projects would benefit from just simple so-called "smoke tests", just checking the endpoints and routes to work.

So yeah, this is my reaction to Benjamin's article. The link to that article will be in the description below. What do you think? Do you agree with my opinion on various things, and what do you think in general about such types of videos, reaction to tutorials by others? And if you have maybe an idea for a specific tutorial that I should react on, put the link in the description below. That's it for this time, and see you guys in another video!

---

## Feature Tests vs Unit Tests in Laravel

Hello guys. Today let's talk about feature tests and unit tests in Laravel and what is the difference, and I will show you one example of unit test and how it is beneficial on top of feature tests. While working on my course about Laravel testing for beginners, I've been hearing this question a lot of times: so what is the difference between unit test, feature test, behavioral test, integration tests, and there are a lot of other buzzwords. And it's all pretty confusing because those terms come from different authors of different languages and different backgrounds with different tools for testing, so that's why I liked that Laravel simplified it to just feature and unit. So in most cases, as a simplified version, you don't need to know any other buzzwords or types of tests, you just work with feature and unit. And feature is a very good word because it tests, well, the features. So you load the API, you load the page, you load exactly the feature that would be loaded from your browser as a user. You try to recreate the behavior—sometimes it is called the behavioral test as well.

So the example of the feature test, in this table for example: you have a table of videos, you load that URL of videos, and you test that the page is loaded successfully and you see some data that you expect to see. Like for example, I have a video test that table contains a video, so I create a video and a user. This is actually a feature. I test the feature that I'm getting the URL of videos, and I test that the page is successful with showing the text that I expect. So this is a typical feature test:

```php
<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VideoTest extends TestCase
{
    use RefreshDatabase;

    public function test_videos_page_contains_video(): void
    {
        $user = User::factory()->create();
        $video = Video::factory()->create([
            'title' => 'Laravel Testing Basics',
        ]);

        $response = $this->actingAs($user)->get('/videos');

        $response->assertStatus(200);
        $response->assertSee('Laravel Testing Basics');
    }
}
```

And even Laravel documentation about testing mentions in bold this sentence: so feature tests should be the majority of your tests, or maybe even the only types of tests you write, because then you're making sure that your features work.

So then what about the unit tests? What are the unit tests and how they may be beneficial in addition to feature tests? In general, the word unit and unit testing as a term, if we go outside of Laravel ecosystem, it is sometimes used in a broader sense for all automated testing, so don't get confused by that. Unit testing may be referred as general any automated testing, or in this case in our application, unit test is about types of tests within the Laravel application. And let me show you the example within the same page. So I've shown you how to test that the whole page is loading, but maybe some element of that page has a specific logic, calculated logic, or logic implemented in some kind of function or even service class, and you need to make sure that that calculation or that data is implemented correctly with various cases. In this example, for example, video has a duration, and these numbers are not coincidental—this is the number from the database, duration of the video in seconds, and this is what is shown visually to the user on the page or should be shown. In this case, I've shown both for demonstration purposes. And this duration is calculated as an attribute on `Video` model. So here's a function and attribute on `Video` model: attribute can be described with another syntax from Laravel 8, and also this function may be optimized maybe, but that's not the point. The point is that you have an attribute calculated from this duration returning the `string`, and then in the Blade you use that as `$video->duration_formatted`.

```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class Video extends Model
{
    protected $fillable = [
        'title',
        'duration',
    ];

    protected function durationFormatted(): Attribute
    {
        return Attribute::make(
            get: function (mixed $value, array $attributes) {
                $seconds = $attributes['duration'] ?? 0;
                $minutes = floor($seconds / 60);
                $remainingSeconds = $seconds % 60;

                return sprintf('%02d:%02d', $minutes, $remainingSeconds);
            }
        );
    }
}
```

```blade
<div>
    <p>Duration: {{ $video->duration_formatted }}</p>
</div>
```

So if you want to test the underlying logic of that function, this becomes a unit test. So unit is a separate part of your application, most often invisible parts—some kind of function, some kind of service, some kind of calculation invisible as a feature, so you cannot really load a feature of get the formatted duration of a video visually. And also what is important about unit tests, they usually typically don't interact with the database or with HTTP requests or with API requests. They interact only with the internal code of the application. I would even call them visible tests and invisible tests, so unit tests are for invisible features.

So let's generate a test for that: `php artisan make:test VideoDurationTest --unit`. It generates `tests/Unit/VideoDurationTest.php` with example test of just `assertTrue()`. But what we need to assert here is `test_video_duration_formatted_successfully()`, something like this. And what do we do here? We need to create a model object of a video—we won't create that in the database, we will just make it in the code—and then assert that the formatted duration is correct. So we create a new object `$video = new Video();` as a model, then you assign `$video->duration = 61;` seconds for example, or actually let me make it here as a fillable field. So new `Video` with title whatever and duration `61` seconds, and then we assert that the `$video->duration_formatted` `$this->assertEquals()` to what we expected to be, equals to expected value of `1` minute and `01` second. And let's remove the comments because they are irrelevant, it's not a basic unit test.

```php
<?php

namespace Tests\Unit;

use App\Models\Video;
use PHPUnit\Framework\TestCase;

class VideoDurationTest extends TestCase
{
    public function test_video_duration_formatted_successfully(): void
    {
        $video = new Video([
            'title' => 'Test Video',
            'duration' => 61,
        ]);

        $this->assertEquals('01:01', $video->duration_formatted);
    }
}
```

And let's launch that test, but I will copy here `php artisan test --filter=VideoDurationTest`, and the test is passed. As a proof that it may fail, for example, maybe you expect something like this to happen, and if we relaunch the test again, it should fail because the values are not equal.

Side note: you may create this in another way, you may use factories maybe, but the main point of unit tests that you don't touch the database, so you don't need to use database migrations or `RefreshDatabase` trait or anything like that. You just work with the object itself, with the Eloquent.

And the point of testing all that function of `formatted_duration` or `duration_formatted` is to test different cases. So I often say that testing is not about writing tests, but about writing the scenarios, like a movie scriptwriter: what are different cases, what are different scenarios for using the same function? So for example, instead of just formatting successfully, we should run different cases: formatted only seconds, for example. So we should make a duration of `5` and expectation would be `00:05`. Then another test would be, if we copy and paste, `test_video_duration_formatted_one_minute_with_zero_seconds()`, for example. So another case would be `60`, and then you assert that `01:00` comes into place like this. And only then the third case would be both minutes and seconds, for example, formatted minutes with seconds, something like this. So then you go into duration of `61` and provide something like `01:01`. Or maybe you can go to more than that, so duration would be `60 * 12 + 34` seconds, and that is actually more readable, and I will just put the calculated number here, and the expected result is `12` minutes and `34` seconds:

```php
<?php

namespace Tests\Unit;

use App\Models\Video;
use PHPUnit\Framework\TestCase;

class VideoDurationTest extends TestCase
{
    public function test_video_duration_formatted_only_seconds(): void
    {
        $video = new Video([
            'title' => 'Test Video',
            'duration' => 5,
        ]);

        $this->assertEquals('00:05', $video->duration_formatted);
    }

    public function test_video_duration_formatted_one_minute_with_zero_seconds(): void
    {
        $video = new Video([
            'title' => 'Test Video',
            'duration' => 60,
        ]);

        $this->assertEquals('01:00', $video->duration_formatted);
    }

    public function test_video_duration_formatted_minutes_with_seconds(): void
    {
        $video = new Video([
            'title' => 'Test Video',
            'duration' => (60 * 12) + 34,
        ]);

        $this->assertEquals('12:34', $video->duration_formatted);
    }
}
```

And now if we launch our test with three methods in it, I actually have one failed. This is important: oh, of course, it should not be `0005`, but instead it should be just `00:05`. Relaunch again, and now it's all passed.

And I want to finish this video with the illustration, great illustration posted by Chris Arthur on Twitter. So these unit tests that we've just built, those are for example for Titanic test of different units: that this works well, that this part works well as a separate unit, that this lamp for example shines well, that this wheel or whatever is spinning well as a separate unit. But generally as a whole feature, the Titanic didn't work, right? So your first test should be test if Titanic can swim for longer than for example something hours. Then you test all the features visible about for people attending that ship: like does it fit all the people, does it have a bar, does it swim, stop, turn around, or something. So the basic feature of the ship, and then the mechanical parts, the invisible parts, can be considered as a unit test additionally to the feature tests.

Ironically, sometimes unit tests are automatically covered by the feature tests, so if you tested that the feature works, then most likely the units are covered so units do not throw errors and the feature works. But in some cases, as in our case, you want to test a specific unit which is not covered by the feature containing that unit.

And if you want to know more about testing in Laravel, sorry my voice is shaking, I probably should get some tea or something after shooting a few videos at once. So anyway, I have a full course for beginners of testing in Laravel and currently working on the second part, which is Advanced Testing in Laravel. So follow me on Twitter `@povilaskorop` to follow all the news of when that course is launched, and purchase the yearly membership to get all of my courses including the upcoming ones for a year.

That's it for this time, and see you guys in other videos!

---

---

Hello guys, we continued the review of school management system School this week on this channel. This is video number four out of five. If you missed the first videos, the link to the full playlist will be in the description below.

The topic of today is automated testing. This project has a lot of automated tests—specifically, if I run them, it's 229 tests. Quite a lot! Let's take a look at how they work, what's inside, what we can learn from them, what we can maybe improve, and also I will show you the difference between running the tests on MySQL and on SQLite in memory. Let's dive into the code!

---

## Structure of a Typical Feature Test

So the typical test, if we take a look at `tests/Feature` and open the first test, is with refreshing the database, testing the permissions first: so unauthorized user cannot access something, then unauthorized user something something, and more things about unauthorized users.

```php
<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AcademicYearTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthorized_user_cannot_access_academic_years_index(): void
    {
        $response = $this->get(route('academic-years.index'));

        $response->assertStatus(302);
        $response->assertRedirect(route('login'));
    }
}
```

But then here's the first successful test: user can create a record academic year. Creating the user with a factory, giving the permission to that user (it uses Spatie permission under the hood, the package, and I've reviewed that in the third video of the series; again, the link will be in the description below), and then acting as that user, we try to post, and then check if the record is in the database:

```php
<?php

public function test_authorized_user_can_create_academic_year(): void
{
    $user = User::factory()->create();
    $user->givePermissionTo('create academic year');

    $response = $this->actingAs($user)->post(route('academic-years.store'), [
        'name' => '2026/2027',
        'start_date' => '2026-09-01',
        'end_date' => '2027-06-30',
    ]);

    $response->assertStatus(302);
    $this->assertDatabaseHas('academic_years', [
        'name' => '2026/2027',
    ]);
}
```

So this is a great example of just simple tests trying to replicate, recreate the same feature as you would do that in the browser, just writing automated tests for that. This is the message for those of you who don't know what to test or how to start testing: it is just basically calling your URL and testing if it was successful.

More tests about can and cannot edit the record, can update—so it's more of the same—can delete, `assertForbidden()` (which means `assertStatus(403)`), and stuff like that. Nothing really fancy here; it's just recreating the situation: posting to the URL with specific data, creating dummy data with factories, and then checking the database.

And factories, if we take a look at `AcademicYearFactory`, it is just simply faking some data to perform the tests:

```php
<?php

namespace Database\Factories;

use App\Models\AcademicYear;
use Illuminate\Database\Eloquent\Factories\Factory;

class AcademicYearFactory extends Factory
{
    protected $model = AcademicYear::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->year() . '/' . ($this->faker->year() + 1),
            'start_date' => $this->faker->date(),
            'end_date' => $this->faker->date(),
        ];
    }
}
```

The majority of those tests, if we take a look at the list of those 200 and more tests, are just "unauthorized user can do something," "authorized user can do something"—it's just entity by entity: syllabus, timetable, subject, student. This has more tests because for students there are more features, like promotions and graduations. If you just set up all the tests model by model or controller by controller like this, you will be already miles ahead versus if you didn't have the automated tests at all.

---

## Refactoring Test Setup with Traits

But then, if we can optimize the tests, in some tests we see a `FeatureTestTrait`. What is that? It contains a few helper methods to shorten the tests themselves. If we click here, `unauthorizedUser()` creates the user and performs `actingAs()`, and also there's `authorizedUser()` with specific permissions:

```php
<?php

namespace Tests;

use App\Models\User;

trait FeatureTestTrait
{
    public function authorizedUser(array|string $permissions = []): User
    {
        $user = User::factory()->create();
        $user->givePermissionTo($permissions);

        return $user;
    }

    public function unauthorizedUser(): User
    {
        return User::factory()->create();
    }
}
```

So instead of doing like in `AcademicYearTest`:

```php
<?php

$user = User::factory()->create();
$user->givePermissionTo('read academic year');
$this->actingAs($user);
```

These three lines are shortened in another class group test, for example, `authorizedUser()` with permissions that you want:

```php
<?php

namespace Tests\Feature;

use Tests\FeatureTestTrait;
use Tests\TestCase;

class GroupTest extends TestCase
{
    use FeatureTestTrait;

    public function test_user_can_view_groups(): void
    {
        $user = $this->authorizedUser('read group');

        $response = $this->actingAs($user)->get(route('groups.index'));

        $response->assertStatus(200);
    }
}
```

Probably, I imagine the tests started with the old syntax, but then at some point the author realized that it can be refactored and moved into a separate trait, and then he just forgot to change the older tests to use the new behavior. But this is generally a great way to refactor the repeating behavior into its own trait, for example.

---

## MySQL vs. SQLite In-Memory Performance and Issues

The final thing I wanted to show you here related to testing is what database to run those tests on. As you can see, the majority of the tests use `RefreshDatabase`, which means recreating the database, re-migrating every time for every test. So you need to have a testing database for that.

The tests were successful if I specify MySQL in `phpunit.xml` as a separate database:

```xml
<php>
    <env name="DB_CONNECTION" value="mysql"/>
    <env name="DB_DATABASE" value="school_testing"/>
</php>
```

So I created the empty database, and the tests are run on that.

But before doing that, I tried to use SQLite in memory. This is another popular approach to have a database in memory like this with a connection of SQLite:

```xml
<php>
    <env name="DB_CONNECTION" value="sqlite"/>
    <env name="DB_DATABASE" value=":memory:"/>
</php>
```

But when I try to launch that, let's see what happens. On MySQL, tests are successful within 10 seconds. If I run it on SQLite, see what happens: first, 55 seconds instead of 10 seconds! So that's how SQLite in memory works locally on my MacBook.

And then, 10 failed tests! So something failed related to SQLite versus MySQL. Let's take a look at a few examples of the failures:

1. First, `start_time` and `stop_time`: it is asserting `start_time` and `stop_time` with seconds, but found similar result `start_time` and `stop_time` only with minutes. So SQLite works differently with time fields.
2. Another failure is about unique constraints, something which didn't happen to me on MySQL. So I'm not even sure, but somehow SQLite screws up with the IDs of unique auto-increments.
3. Finally, "could not parse the date". And when I dig deeper, where is that date coming from? I opened up `UserFactory`, and this is the date in this format:

```php
<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => $this->faker->name(),
            'email' => $this->faker->unique()->safeEmail(),
            'birthday' => '04/05/2004', // Format causing issues
        ];
    }
}
```

Although I would probably set it like `2004-05-04` for MySQL, this works fine apparently, except in `UserSeeder` I found this format:

```php
<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::create([
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'birthday' => '04/05/2004',
        ]);
    }
}
```

So this format works well for MySQL, but it doesn't work well for SQLite. Actually, in general, I would not do that in the factories because a standard way is still `2004-05-04`, but it does work on MySQL. MySQL converts it and parses it successfully; SQLite doesn't work good with that.

So that's why I would advise probably to run your automated tests on the same database as you run in production, which is probably MySQL. Because for SQLite, it may work for simple tests, but for some cases, especially with specific fields like datetimes, it may work in a different way, showing false positives for errors or, on the contrary, passing the tests which shouldn't pass.

---

## Conclusion & Repository Info

So that's it for the quick review of the testing suite in the school management software project! You may take a look at other tests—a lot of them here. The link to the repository will be in the description below.

Tomorrow we will finish the series with a quick video about database optimization, so stay tuned for that. Subscribe to the channel, and see you guys in other videos!

---

---

Hello guys, today I want to talk about PEST, which grew in popularity recently, in recent year, as an alternative to the default PHP unit testing tool in Laravel. In this video, I will talk why PEST or why not PEST, I will show you an example, and I will show you what is the current situation with PEST, whether it will maybe become a default standard in Laravel or not.

So first, the history. It was created by Nuno Maduro, the core team member of Laravel. In his own free time, he started playing around with PEST, and here's his blog article from April 2020. At that time, it wasn't public, it wasn't released, but in this article, he explained the message why. And let's take a look at examples so you would understand. This is how default PHP unit test looks like. So it's a class with namespace, with users, with functions, and stuff like that.

```php
<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }
}
```

In Pest, the idea is that the Pest test is not the class. It's kind of like set of functions. That makes the file shorter, so you don't need to initialize class, function names, and stuff like that. So you don't need variables like this. You also don't need callback functions because of higher order messages. And I think this is the main advantage of Pest, that you can chain the methods, which sometimes allows you to get all the tests in just one line. And I will show you an example in a minute.

So if we scroll down, a more realistic example of PEST is something like this. The name of the test, what does it do, so gets the home page and asserts status. And PEST is not alternative to phpUnit, it's built on top of phpUnit. So actually, under the hood, it's calling this `get()` from phpUnit. And `assertStatus()` also comes from phpUnit.

```php
<?php

test('gets the home page and asserts status', function () {
    $this->get('/')
        ->assertStatus(200);
});
```

So PEST is kind of another layer, another language to shorten the test classes of PHP unit to be shorter and more readable. Now let's take a look at my own example. So I had test lateral routes challenge a few months ago, and I asked my colleague Nerius to transform that from PHP unit to pest. It's a pretty simple suite of tests like test the view, test the home page, test that user page exists or non-exists. It's basically getting some URL and then assert the result. Assert redirect, assert view, assert something in the database, and stuff like that. And one of my goals was to measure how short the file can be with pest. So we don't need to define the functions, we don't need to have a `$response` variable,

We don't need to have `$this`, so sometimes it is a one-liner, and out of 124 lines, the result in PEST looks like this. So everything or most of it transformed to `it()->get()->assertStatus()`. If it fits on one line, it's cool, then

```php
<?php

use function Pest\Laravel\get;

it('returns a successful response')->get('/')->assertStatus(200);
```

have this so get something then assert redirect also others acting as users get assert okay so it's kind of the same php unit language just skipping the repeating part of `$response` this `public function` and stuff like that so the final result is actually 84 lines of code. So from 124 84, quite a significant improvement, I would say. And it's not only about being short, it's actually more readable, I would say, so it doesn't really put our attention into class structure, it focuses immediately on what is needed to be tested.

The syntax is easy to get used to in some cases you do need to google something or find out how in pest for example something is configurable so on top to be able to use `get()` you need to have `Pest\Laravel\get` which comes from another package so if you open `composer.json`

We have `Pest.php` or `Pest.pest` and also `Pest\Plugin\Laravel`. Also, one thing to notice is that there's a `Pest.php` file, which is basically configuration, what to use in all your Pest tests. Maybe you can define some functions, like I did in this case, `actingAs()`, which came from the documentation. Actually, I just copied and pasted here.

```php
<?php

use App\Models\User;
use function Pest\Laravel\actingAs;

function login(User $user = null): TestCase
{
    return actingAs($user ?? User::factory()->create());
}
```

So then I can use in the route test, I can use, let's scroll down, `actingAs()` this one. So as any tool, Pest does take time to get used to, but maybe you would prefer that over PHP unit. If you ask my opinion, I will personally not switch to Pest. Not because it's bad in itself, it's your personal preference.

But I just like that phpunit is more standard and it's more widely spread, which means that it's easier to find out some issues. If you google, you find something out on Stack Overflow. Also, a lot of tutorials and examples are based on phpunit syntax and not PEST. So, in my personal opinion, PEST is a cool tool, like an optional layer on top of phpunit, but it's not the default way how to use testing in Laravel. And speaking of default way, the author Nunu had tried to make it a default, and he opened a pull request for that, so to switch the default PHP unit on Laravel to default PEST. So here's the pull request, and on GitHub it was quite heavily downvoted for similar reasons that I just mentioned. It's not against PEST, it's against PEST being the default choice, because it's quite young. We will see what happens in the future.

And if you want to have for or against Pest some discussion, there's another GitHub issue. On Pest itself, Alex compiled the reasons and the questions about switching from phpUnit to Pest and why this, why that, arguments against, arguments in favor, so you can read all of those and decide for yourself whether you want to use Pest. And if you do want to use Pest, it's really easy to start. First, to create the new tests in Laravel itself, you can do `make:test` with option of `--pest`, and it will generate the pest test for you.

```bash
php artisan make:test UserTest --pest
```

So it's not the default choice in Laravel, but you can configure the new test to be generated like this. Also, you can convert the existing PHP unit tests into pest. There's a video by Freq from Spotty about converting that, so it was a live coding video shot in August 2021, so you can watch that. And also, there are automated tools to do that.

For example, Laravel Shift converter of basically Laravel versions. It was created as a shift from version to version in Laravel, but it expanded quite a lot beyond that. And one of the expansion is Pest converter. So for $19, it can try to convert your existing tests into Pest. What do you think about Pest? Shoot in the comments. Are you using that? Are you planning to use that?

And if not, why not? And what do you think about its future? And speaking about the future, if you want to know the future first, I have a weekly newsletter around Laravel, so you can subscribe to that. And every Thursday, I will send you the latest news that I'm reading myself, including my own articles and videos. So if something happens with Pest, something important, you will find out the first. Subscribe to the newsletter. That page is actually outdated because it's not 5,000 subscribers, it's more than 6,000 now. So join them. The link is in the description below. And see you guys in other videos.

---
