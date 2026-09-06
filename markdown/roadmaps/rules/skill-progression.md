# Laravel Learning Path and Skill Progression

## Introducing the Laravel Learning Path: Beginner and Advanced Beginner Levels

Hello guys, today I want to present you my new project, new work, which is Laravel roadmap or in other words learning path. So for some time I've been thinking, I've shot a lot of videos on YouTube like 700 videos by now, same amount of articles and demo projects, but it's all kind of fragmented, so I decided to compile it in some kind of step by step what people need to learn about Laravel from the very beginning. And I've divided that into levels, which is beginner level, then at the bottom there's advanced beginner level, and I will explain it in a minute why, then there's mid-level and senior level. And for every level, I've gathered the topic step by step what people need to learn with links to mostly official documentation. And later in the future, I will add more links to my own videos, courses, and maybe something external. But generally, the goal is that you go through that list and check yourself if you know that topic and check the docs if you know everything about that topic.

So there's beginner level, and the goal is at the end of it to be familiar with Laravel syntax and be able to create some project for yourself like locally, like your own blog for example, your own mini small database of movies or something really small, so it's not enough to get a job yet. So this is kind of familiarity with the syntax and how Laravel works.

```php
<?php

Route::get('/', function () {
    return view('welcome');
});
```

Then advanced beginner level is for those who want to get a job or their first project on like Upwork or freelancing somewhere. And advanced beginner level contains some of the topics, but in a bit more advanced level. It's not that advanced, advanced like really complex, but a bit more complex. And that is my goal actually. The thing that I'm noticing how people learn from the very beginning, first they need some kind of a milestone with a lot of effort not being taken. So with a small amount of effort, they create something which is kind of bad or something really small, something really insignificant. Then the next step of the spiral is the same topics with a bit more depth, and then they create something more meaningful, and step by step they rise higher in the spiral or hierarchy. And if we try to teach them advanced stuff from the very beginning, for example everything about routing, they would likely be overwhelmed and demotivated and don't learn much about Laravel. They would learn a lot about just routing, but not other important topics.

So the advanced beginner level contains the same topics deeper, but also some new topics like `Route::middleware()`, API basics is also advanced beginner, and debugging is really important for advanced beginners, also separate topics like sending email and automated testing at least with some small scale and small scope, and also deployment with Git version control and deployment on live server.

```php
<?php

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', function () {
        return view('dashboard');
    });
});
```

So by this point, the goal is for a person to be able to get a job, the first job, or be able to create the freelance project by themselves without a team. So these are two levels of topic that I've prepared, and it's free on GitHub. You can check it out, the links are all working. And if you see something is missing here or maybe in the wrong order, you would place some topic in beginner or advanced beginner or vice versa, you can create issues or pull requests like in any open-source repository.

Also, by the way, this thing is available also as SQL export, because I've prepared that locally. So SQL is full of the structure, so links, topics, and all of that data is in SQL. So you can download that SQL, import it locally, and maybe transform it into some other format, some chart, or whatever you want, and I will update that as well.

And actually, I see already one thing incorrect which I will change in a day or so. In the beginner level, I have added starter kits, Laravel Breeze or Laravel UI, depending on which front-end framework you choose. But the thing is with Breeze, Breeze uses Blade components, so you cannot use Breeze or customize Breeze at the beginner level if you are not familiar with Blade components, which come really, really later. I thought that Blade components are kind of a mid-level thing, so I've added that only here. And by the way, mid-level is in progress, so I will move Blade components probably to the beginner level to be able to use Laravel Breeze.

```blade
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Dashboard') }}
        </h2>
    </x-slot>
</x-app-layout>
```

So things like that are always changing, some things are interconnected, the topics between each other, so if you have any suggestions let me know, or maybe links to some topic or subtopic.

Next, what I wanted to do, what is in plan, is to create sample projects which would illustrate the level, kind of completion of the level. So beginner level, the project will be simple blog for yourself with all those features or majority of those features included. And advanced beginner level will be a mini CRM with as many of those features included. So in the future, in probably a few weeks' time, I will shoot another video or a few videos about sample projects, and we will go step by step through all those topics one by one.

And also in the future, I will complete the mid-level and the senior level topics. For now, they are not done. For now, I want to focus on beginner and advanced beginner and make it a complete roadmap for you guys or for your friends who want to learn Laravel to have step by step. It's kind of like Laravel documentation, but in ordered way, because if you go to Laravel documentation, it's just topic, topic, topic, topic, and you don't know where to start, you don't know what depends on which topic, and stuff like that.

So I wanted to fix that with this roadmap. You can find it for free on GitHub, and some of those topics you may find in my courses at laraveldaily.teachable.com. For example, if we scroll down, something from the beginner is roles and permissions in Laravel, file uploads, PHPUnit for beginners, and there's also a free course Laravel 7 for Beginners. It's a bit older, but majority of that still stands. I'm planning to reshoot that with Laravel 8 or even Laravel 9 in the future, but for now it's Laravel 7, and it is free to take if you want to.

That's it for this time. Subscribe to the channel, tell your friends to subscribe, and see you guys in other videos!

---

## Laravel Learning Roadmap Web Version on Laravel Daily

Hello guys, today I want to show you a new function, a new feature on laraveldaily.com website which is called learning roadmap. If we click here on top, we have a list of topics to learn Laravel step by step, and this is part of my vision for Laravel Daily to consolidate all of my knowledge and all of my resources from different places into one website. So this is a web version of a thing that I actually launched a year ago on GitHub called Laravel roadmap learning path, 4,000 GitHub stars, which is basically listing the topics of Laravel grouped into four levels, with links to each of them to learn about that specific topic, both from the documentation, articles from online, my own articles and courses, and for some of them, there are even tests. So I've launched that a year ago, and today you can find it on the web in a table that looks like this, with ability to check personally whether you covered some topic or not.

```php
<?php

Route::get('/roadmap', function () {
    return view('roadmap.index');
});
```

So this is what I meant a few weeks ago when I launched laraveldaily.com, that it won't be just a blog. I will release more features that will help you to learn Laravel, to consolidate your knowledge and follow your path in a more structured way. On that roadmap, we have four levels: beginner level, then advanced beginner level. So how I view them is beginner level is just who learned the syntax of Laravel and can create some project for themselves locally. Then advanced beginner level is after this level you will be able to find your first job, so you can create a project for someone publicly, and then with years you reach the mid-level and then senior level, with a lot of topics in each level.

And the goal with this roadmap was to provide step by step as much as possible. Of course, there are different paths you can check and take, but more or less, especially in the beginning level, there can be a structured path which is different from the official docs in Laravel or any framework for that matter. The docs are about the syntax, but not necessarily about step by step. So you can take that roadmap, the link will be in the description below, and you can also mark some topics as completed. For example, if you click here, it will be marked as completed for you personally, so the next time you log into laraveldaily.com, you see that as saved.

```php
<?php

use App\Models\Topic;
use Illuminate\Support\Facades\Auth;

Route::post('/topics/{topic}/complete', function (Topic $topic) {
    Auth::user()->topics()->toggle($topic->id);

    return back();
});
```

You can untick that if you want, or you can tick the full group of like this bold Routing and Controllers basics. So this is the group, you can tick that one, and then all of the group becomes completed. This personalized roadmap feature is for premium members of laraveldaily.com, so that's another reason for you to sign up for the premium, not only for my courses and premium tutorials, but also this will be a new feature for premium members. If you're not a premium member, here I open that in another browser, not logged in, you will have a pop-up with an invitation to register. You can still view the roadmap as a not logged in user, but you won't be able to mark them as completed.

The final thing I want to mention is that recently official Laravel team launched this bootcamp, which is another good way to learn Laravel from a practical way step by step with a small project. And they have two ways of creating the same demo project: with Blade and with Inertia. So if you choose the Blade way, then you are introduced to installation, then launching the homepage, installing Laravel Breeze as a starter kit, then start creating so-called chirps with `Model`, `migrations`, and controllers, and step by step you get practical experience with your first Laravel project.

```blade
<x-app-layout>
    <div class="max-w-2xl mx-auto p-4 sm:p-6 lg:p-8">
        <form method="POST" action="{{ route('chirps.store') }}">
            @csrf
            <textarea
                name="message"
                placeholder="{{ __('What\'s on your mind?') }}"
                class="block w-full border-gray-300 focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50 rounded-md shadow-sm"
            >{{ old('message') }}</textarea>
            <x-input-error :messages="$errors->get('message')" class="mt-2" />
            <x-primary-button class="mt-4">{{ __('Chirp') }}</x-primary-button>
        </form>
    </div>
</x-app-layout>
```

So that's a great initiative by Laravel team for the very beginners, but if you want to dive deeper, I offer my Laravel learning roadmap. If you have any suggestions how to improve the roadmap, add more links, add different topics which are missing, or maybe with research or something, I leave the email to you here on the page, or you can see it on the screen as well. You can email me <povilas@laraveldaily.com> with all the suggestions, or maybe that roadmap could be restructured in some kind of different functionality. All ideas are welcome! That's it for this time, and see you guys in other videos!

---

## Updated Laravel Learning Roadmap for 2024: Five Levels of Expertise

Hello guys, I often advise to everyone to read Laravel docs more often, because it contains a lot of information. But at the same time, the docs are overwhelming because there's a lot of information. So for juniors and newcomers, where do you even start? Is it in the right order to start? Do I have to read everything? And if not, how to pick the topics?

And yes, it's quite a lot. If you don't believe me, here's a challenge by Josh and he printed out all the 1,472 pages of the docs, he will read them for you. Follow him on Twitter! And also, in one of the comments, Jason calculated that it should took around 33 hours to read the docs. Of course, that's a lot!

So that's why back in 2021, I prepared Laravel learning roadmap to help those who are at a crossroad, like which part to read. I try to put everything in sequence as I envision it, with extra links on top of Laravel documentation. And recently, I updated this roadmap for 2024 with one totally new level section. So I will comment about that and generally quickly run through levels, what you need to learn in which order in my opinion.

First, the overview of the levels. I identified five levels:

* Beginner (so from scratch)
* Advanced Beginner (and I will talk about difference in a minute)
* Level 3 is Mid-level
* New Level 4 is Full-Stack Mid-level (which I will talk about that in a bit)
* And then finally, Senior level

And each level has kind of a challenge and kind of a goal to accomplish. So let's start from the beginner level, where you basically install Laravel and you need to create your first CRUD project. I've grouped the topics how I would try to learn them. So for example, routing first and controller fundamentals, and all the MVC. So `V` is for view and Blade, so those two topics are probably the most important ones.

```php
<?php

use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/users', [UserController::class, 'index']);
```

And by the way, for many of the topics, I have tests, so you can test yourself by completing the tasks. I'm currently working on updating those tests to Laravel 11, but you can try them even now. The links will be in the roadmap, and I will link the full roadmap in the description below.

So first MVC, then OOP basics, then database basics with `migrations` and `Eloquent` and relationships. And then with that, you can kind of build all the simple structure for the CRUD application. And I have a separate free course for that, Laravel for Beginners: Your First Project, or you can go through official Laravel Bootcamp, both for free.

So yeah, the goal of the beginner level, in my opinion, is to create something for yourself to understand Laravel, how it works, how it is structured, and understand the main concepts. But by the end of this level, you're not ready yet for applying to real jobs in my opinion.

That's why I identified Advanced Beginner level, which is with the goal of actually getting a job or a freelance project. So basically, level one is to create something for yourself internally locally, and level two is for others. Here's where you get familiar with more advanced concepts like route model binding, middlewares, `Eloquent` with advanced things like `factories` and polymorphic relationships and `Collections`. You introduce roles and permissions into your application, uploading files to S3 for example Amazon, work with APIs, and as kind of a proof that you can create real-life application for others, debugging errors is very important section. So how to log, how to debug, how to catch the exceptions, what are the tools, I have a lot of links here.

```php
<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::get('/users/{user}', function (User $user) {
    return view('users.show', ['user' => $user]);
})->middleware('auth');
```

Then also, sending email is important, automated tests, this is where it comes to automated tests with PHPUnit or Pest, also multi-language, and finally deployment of the project to real server.

So it seems like a lot, the list is pretty big, but this is where we get back to the official documentation, which is pretty big. Laravel has a lot of features, but by the end of this level, you would be able to probably find a job. Of course, every situation is individual, and that roadmap is kind of like my own path as I see it generally, but there may be exceptions. You may land a job earlier, you may get lucky, or you may land a project that doesn't require all of those features.

But as a typical project in the first few levels, I have demo project, so simple CRM project. Let me open that up, Advanced Beginner challenge, which actually suggests you to build a project also kind of a CRUD, but with more complex functionality and features listed here. So you can create something like that, put it out on GitHub as a proof that you can actually perform the job.

And then we go to the mid-level. This is where you practice with a lot of kind of less used features in Laravel while while probably already working at a company or freelancing. So stuff like caching, like `Eloquent` extra features and other features of Laravel, also `jobs` and `queues`. Actually, now I'm thinking some of them should be in the Advanced Beginner level earlier, that part is a bit debatable.

```php
<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProcessPodcast implements ShouldQueue
{
    use Queueable;

    public function handle(): void
    {
        // ...
    }
}
```

So API advanced also include preparing API for front-end like Vue, React, or Flutter, and we will talk about that in a minute. Also Jetstream, I made it in a mid-level because for majority of cases Breeze is a good starter kit, and Jetstream is needed only when you actually know what you're doing and you need Jetstream features. Also in mid-level, you would probably handle payments, advanced testing stuff, full text search, and maybe create your own Laravel packages.

So it's an open debate which of those features are for advanced beginners and which are for mid-level, but basically what I see in mid-level is that you just practice more with the same features, getting deeper into them with more examples, more various different examples of using the same feature, and just get more practice.

And now we come back to the level which I added just now in 2024, because it seems like everyone needs to be full-stack these days. So there's almost no such thing as Laravel developer without being full-stack Laravel developer, or even full-stack PHP developer. And that full-stack in Laravel most mean two things: either VILT stack with Vue.js and Inertia, or TALL stack with Livewire and Alpine. And for both of those cases, I have again links to the docs and my courses.

```php
<?php

namespace App\Livewire;

use Livewire\Component;

class Counter extends Component
{
    public int $count = 0;

    public function increment(): void
    {
        $this->count++;
    }

    public function render()
    {
        return view('livewire.counter');
    }
}
```

And then finally, as you grow in your career, at some point there's time to make architectural decisions. For example, create bigger projects, architect them from scratch so others would use them, make important decisions about scaling, handling the team, and stuff like that. So that senior level contains stuff like design patterns, like SOLID, stuff for scalable, maintainable, and just overall well-written and well-structured code. Also, we're talking about large data sets with NoSQL for example, working with high traffic projects, CI/CD, and general ensuring code quality.

So this is my roadmap as I see it. It's quite a lot again, but wherever you are on your path, I think you can slice some part of that roadmap and get through the links of that particular section in upcoming weeks or months to be further on that Laravel learning path.

In upcoming months, I have an idea to slice that roadmap for particular use cases of like personal stories of types of developers. We'll see how it goes. If I manage to do something useful, then I will of course shoot it on YouTube as a video. So subscribe to the channel to get those mini roadmaps in the future! And if you have any ideas how to improve that roadmap, or maybe update the links to tutorials, articles, or courses, shoot in the comments below. That's it for this time, and see you guys in another videos!

---

---

## Mid-Level Laravel Developer Roadmap: Topics and Skills

Hello guys, quite recently I released this video about Laravel roadmap learning path about my new project on GitHub: Laravel Learning Path, where you can see the topics to learn step by step, ordered in a way how I would envision the learning process with links.

In today's video, this is a step two. So I've just released part two, which is medium level, mid-level developers. So there's actually four levels in this repository, in these links, and I've made three of them finished: beginner, advanced beginner, mid-level. And there's also senior, which is empty for now.

So today let me go through mid-level, and I will try to explain my vision of how to become a mid-level medium Laravel developer.

First, general difference in my opinion between beginner and mid-level. Beginner is someone who gets the first job or the first freelance projects. So they know enough about syntax, about fundamentals of Laravel, and what they need to know. It's still quite a lot, as you can see many topics, but they can get a job already as a beginner, as a junior level developer.

Mid-level usually happens after three to five years in my practice, and I even have some surveys locally in my own Lithuanian community, how people on their own judge their own junior, mid, or senior experience, and how many years they are on the job. So the average was around four years, so only around four years of development means that you're kind of mid-level.

But there's no like badge of honor or medal for like being officially mid-level. It's all about experience and practice, and then you get a job in mid-level position, like try to accept the offers or apply to the ads.

Now let's get to technical details. What's inside of features which I envision as mid-level? An important notice here: not everything is required here.

So mid-level practice depends on which projects do you work with, what is the team size, what is the budget, what is the niche that you work in. In reality, only like 30% of all those topics are really, really required for everyone. Everything else depends on something you work with.

You may never need invocable controllers because that's not something you would choose to do or choose to use.

```php
<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

class ProvisionServer extends Controller
{
    public function __invoke(Request $request)
    {
        // Handle single action routing...
    }
}
```

So some features are totally optional, but in general mid-level means that you mastered or at least know about all of the Laravel fundamental features. Like you know the framework inside out, and you have practice with most of those features. So in routing, I've picked separate features of caching, rate limiting, and invocable controllers, which are also called single action controllers.

And in learning links, I was trying to add official docs. But also I've added my own videos and some of the courses. And if you want more links to be added here, suggest them in the comments down below on YouTube video, or open the issue or pull request on GitHub.

So let me move on. `Eloquent` is probably the most important part for mid-level developers, because any project, almost any project has something with database, with queries, with their optimization, with performance if you work on more serious and bigger projects. So this part is totally not optional.

```php
<?php

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

$users = User::whereHas('posts', function (Builder $query) {
    $query->where('published_at', '>=', now()->subMonth());
})->withCount('comments')->get();
```

Next, we have various extra-level features. A lot of them optional, but a lot of them you will find. Something like events and listeners, you may choose to use that pattern or not. Like HTTP client, if you work with external APIs, you will need that. If you don't work, you don't need that function. So this is the section about various features which didn't really fit into any other section.

`Jobs` and `queues`. This is important for bigger projects, for stuff with a lot of `jobs` being in the queue, for example, and there are subsections what do you need to know about `queues`, not only how to write the code for Laravel, but also how to configure them with drivers and supervisors, and also external tool like Laravel Horizon, which is free.

```php
<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProcessPodcast implements ShouldQueue
{
    use Queueable;

    public function handle(): void
    {
        // Process podcast media files...
    }
}
```

Next, if you work with API projects, again, if you don't work with APIs, that whole section is irrelevant to you. So again, optional. But if you do work with APIs, you need to get a little deeper how to generate documentation, for example, how to version your APIs. And optionally, you should create API projects with front-end for JavaScript framework like Vue.js, or for the mobile app with authorization with like `Sanctum` or other authentication methods.

Then again, optionally, you may want to adapt Laravel Jetstream as a starter kit with Laravel Fortify inside of it. But it's kind of a next level because it also requires one or another of `Livewire` or `Inertia`. So it's kind of starter kit for advanced users.

Then payments. If you work with projects that accept payments, you may use Laravel Cashier as official provider from Laravel, or you would need to know how to adapt your own payment provider like PayPal, Mollie, or some others like Bitcoin or whatever. Laravel doesn't have anything official around it, so there are packages, there are articles, there are courses around it, and depending on your payment provider, you would need to learn that.

Next, for automated testing, you may want to adapt TDD (Test Driven Development) kind of methodology, which is writing test first and then the code later. There are a few courses around it, so you may check those out. Also `Mocking` and Laravel Dusk are optional as well.

So full text search. If you work with, for example, eShop or a big catalog of something and someone needs to search for something like text, then you need to adapt Laravel Scout with one of those drivers like Elasticsearch, Algolia, and Meilisearch. And the docs are here.

And finally, the thing that I've added for the last section is creating Laravel packages or contributing to others' Laravel packages, which makes you not only a mid-level developer, but a contributor to the community of Laravel. Which means you're an awesome person and want to give back to the community!

So this is my roadmap. What do you think? Shoot in the comments below! Maybe you want to change something, or did I miss something, or maybe you disagree with some of my topics? Let me know!

And also I want to share a video how I created that learning path. So this is the final product, the markdown version put on GitHub, but in reality, locally, I was working with this thing: admin panel with topics, links, levels, and all of that. And I have a special video about how I generated this admin panel with help of our Quick Admin Panel. So in the GitHub, there is a link to a specific video on our Quick Admin Panel channel, which is not a free tool—it's a paid tool—but by purchasing Quick Admin Panel, you support this channel, support my free missions like roadmap as well. So you may watch that video of how I generated this admin panel and filled in the roadmap.

The link to the roadmap will be in the description below, and again, any suggestions welcome, and let's make that roadmap even better! Later, I will add typical projects for junior, mid, and senior levels, and we'll fill in the last missing piece, which is senior level. And senior level will be not about Laravel features, but mostly about working in a team, architectural decisions, taking responsibility for the team, for the project outcome, and more managing stuff. But it's also important if you want to reach senior level. That's it for now, and see you guys in other videos!
