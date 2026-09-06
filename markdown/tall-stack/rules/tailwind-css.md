# Tailwind CSS

## Tailwind CSS for Laravel Developers

Hello guys, today I want to present to you a new course, another new course on Laravel Daily. We released a few dozen courses in 2023, and the last one for this year will be this one: Tailwind CSS for Laravel Developers.

I saw a real gap in the market and a real need in the market because everyone needs to be a full-stack developer these days, which means even if you are a core back-ender like myself—a backend developer—you still need to know some JavaScript and some CSS. The level of that depends on the project and the company you work with, but generally Tailwind became kind of a standard for full-stack development from the CSS side. And a lot of back-enders lack the fundamentals of how Tailwind works, how to configure that, how to troubleshoot if something doesn't work, what are the classes available, and stuff like that. So I decided to compile all that fundamental knowledge about Tailwind for those of you who have to work with Tailwind but don't know enough to feel comfortable.

So in this video, I will read some parts of that course to give you some random tips and tricks and an overview of Tailwind in Laravel, and I will link the full course in the description below.

And disclaimer: this is not a course about Tailwind 101. This is Tailwind for Laravel developers specifically from the context of how Tailwind works and how it is compiled in Laravel projects. That's why the very first lesson is about Laravel Breeze, because ironically Laravel Breeze is the fastest way to start with Tailwind in Laravel, not to install Tailwind from scratch. But Laravel Breeze comes with preconfigured Tailwind, even if you don't use Laravel Breeze and even if you will change that design.

So if you take a look at the code of Laravel Breeze, it has Blade components like `x-input-label`, `x-text-input`, but also has on top some Tailwind classes like `mt-2` (margin top 2), `w-full`, and others:

```html
<input {{ $attributes->merge(['class' => 'border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm mt-2 w-full']) }}>
```

So how does it all work together? As an experiment, if we change that to `mt-4` from `mt-1`, you see the margin is bigger, so margin 4 instead of 1. And this is how you manipulate the classes for each input, like for example with margin here, and this is what makes Tailwind convenient to change and experiment with various small attributes like margins and fonts and colors without even going to CSS files, doing that directly in Blade.

But also, if you start with Laravel Breeze, you may change to margin top 8 (`mt-8`) and see that it doesn't work, and this is one of the most common problems for Laravel developers. I see questions on Stack Overflow, Laracasts, and Twitter: so it doesn't work, and even worse, the `mt-1` is gone, then there's no margin at all! So why is that?

This happens because Tailwind classes are compiled, and the resulting `app.css` has only the actual classes that are used in the Blade files or in the files that you can configure in the Tailwind configuration. So if you use any new class that hasn't been used before in the project, you need to recompile it into the final CSS. For that, you run:

```bash
npm run dev
```

Or:

```bash
npm run build
```

If you're building for production, and then that margin will appear as margin top 8 (`mt-8`). Normally, one of the biggest benefits of such compilation instead of just loading the CSS from a CDN is the actual size of the final CSS file, which is 30 kilobytes instead of a few megs if you load the full CSS from a CDN.

And another lesson from this course that I want to read to you is about Blade components and Laravel helpers with Tailwind, because this is the most often use case you would use. So if we take a look at the `text-input.blade.php` of Laravel Breeze, it looks like this:

```html
@props(['disabled' => false])

<input {{ $disabled ? 'disabled' : '' }} {!! $attributes->merge(['class' => 'border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm']) !!}>
```

So we have `input`, then `disabled` or not, and then `$attributes->merge()`, and then there's a set of Tailwind classes for `border`, for `focus`, `rounded`, and `shadow`. So these are the default classes that come with that component, but you can add something on top. So if you just put `<x-text-input />`, then all those classes will apply. But if you add something else, like for example `<x-text-input class="uppercase" />`, or `class="mt-1"` as we saw above, or `class="..."` whatever, then the attributes will merge.

You can also pass properties not as classes—so this is a topic outside of Tailwind CSS probably, but I will still mention it here—on top of `disabled="false"`. In addition to that, you may pass more properties to the Blade components, and then the result could be this.

And the final thing talking about Blade components is a Blade directive called `@class`, which allows you to have conditions. For example, you have this class all the time when you use that component, but these classes only on some conditions: so bold if it's active and gray if it's not active:

```html
<span @class([
    'p-4',
    'font-bold' => $isActive,
    'text-gray-500' => ! $isActive,
])></span>
```

So that's how you play around with Tailwind CSS classes applied to elements. This is actually not only in the Blade components; you can put that as a Blade component or you can just put that into a Blade file and choose Tailwind classes depending on the condition.

So yeah, these are just random pieces about Tailwind, how to use that in Laravel projects. Again, the link to the full course will be in the description below. Here on the right-hand side, you can see the list of lessons, like how to deploy that to production, what are generally the classes available, how do we build the layouts, and what are the component libraries available on the market—we've listed the most popular ones.

Do you have any questions about Tailwind CSS in general in Laravel, which parts maybe you don't understand or don't understand deeply enough? Shoot in the comments below, and I will try to answer either with separate videos, or maybe in the comments if it's short, or maybe we will improve the course itself by adding more lessons or more sections.

That's it for this time, and see you guys in other videos!

---

---

## Practical Use Case: Generating Tailwind Tables with AI

Hello guys, today I want to show you a very practical use case of AI Claude or ChatGPT from my personal experience. I am a backend ender at heart at core. For 20 years I've been a PHP developer and I'm not that good at front end. I mean I'm okay, you can call it good enough to be dangerous so to speak, but I don't really like styling CSS classes, it's just not my thing. So can AI help here? Of course, in fact this is a very common use case, even startups are born from that like v0 and others that generate mostly HTML front end code with some backend.

So let me show you an example with Tailwind table. So here I am in Laravel Breeze, and for example for a demo project I need to show the table of users here. So what I have in my Laravel project at this point:

`Route::resource('users', UserController::class);`

In controller I have a method `index()` returning `User::all()`:

```php
<?php

namespace App\Http\Controllers;

use App\Models\User;

class UserController extends Controller
{
    public function index()
    {
        return view('users.index', [
            'users' => User::all(),
        ]);
    }
}
```

And then in the navigation Blade I have a link to that `users.index` route, and then that controller returns `users.index` Blade which is a copy of `dashboard` Blade that comes with Laravel Breeze, just changed this part into nothing basically.

So we need HTML code with the table here and I will show you how I generated that with ChatGPT and Claude, both on free versions.

So this is the prompt in a human language, very basic without too much thinking. This is what I put inside of ChatGPT (this is by the way model GPT-4o):

> Create a Tailwind table in Blade for a `$users` variable. Show columns: Name, Email, Created At. The last column should show edit and delete buttons. Make sure it's a button, not a link.

And this is the result: the full table of Blade with `@foreach` and others, and also some explanation. So you can copy and paste the full code, and let's try to do exactly that:

```blade
<div class="overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Created At</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
            </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
            @foreach ($users as $user)
                <tr>
                    <td class="px-6 py-4 whitespace-nowrap">{{ $user->name }}</td>
                    <td class="px-6 py-4 whitespace-nowrap">{{ $user->email }}</td>
                    <td class="px-6 py-4 whitespace-nowrap">{{ $user->created_at }}</td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <button class="bg-blue-500 text-white px-4 py-2 rounded">Edit</button>
                        <button class="bg-red-500 text-white px-4 py-2 rounded">Delete</button>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
```

So paste here, and I have `npm run dev` running in the background, so it will refresh automatically. And this is the result. There you go, I think it's a pretty good style, and I can move on working with other parts of the project.

That said, of course AI assistants may miss some details, so you need to double check. So for example, ChatGPT understood too literally when I said "style it as a button, not a link". What I meant was visual styling, but what it provided actually was `<button>` without even any link. But of course you can follow up and ask for some changes, and this is exactly what I did:

> Change the edit button to a link, just make it look like a button. Then change the delete button to a form with submit.

And then the result is this: `<a>` with link, `<form>` with `DELETE`. And if we copy that code, paste again here, and the result is this. This is a link now to a page that doesn't exist because I didn't create that, and delete also works with confirmation window edit automatically.

```blade
<td class="px-6 py-4 whitespace-nowrap">
    <a href="{{ route('users.edit', $user) }}" class="bg-blue-500 text-white px-4 py-2 rounded">Edit</a>
    <form action="{{ route('users.destroy', $user) }}" method="POST" class="inline">
        @csrf
        @method('DELETE')
        <button type="submit" class="bg-red-500 text-white px-4 py-2 rounded">Delete</button>
    </form>
</td>
```

This is great, but it doesn't look great: different sizes and no spaces between them. But of course, again we can ask ChatGPT to improve it. My third follow-up prompt is this:

> Now delete button is bigger than edit. Make them identical size and smaller space between them.

So a bit more of CSS styling, and if we copy that option, paste here, this is the result:

```blade
<td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
    <a href="{{ route('users.edit', $user) }}" class="inline-block bg-blue-500 hover:bg-blue-700 text-white text-xs font-bold py-1 px-3 rounded">Edit</a>
    <form action="{{ route('users.destroy', $user) }}" method="POST" class="inline">
        @csrf
        @method('DELETE')
        <button type="submit" class="bg-red-500 hover:bg-red-700 text-white text-xs font-bold py-1 px-3 rounded">Delete</button>
    </form>
</td>
```

Now we have the link here, the button there, and the end of the story with ChatGPT. And of course you can dive in into explanations and what CSS classes were added and how can you reuse them, maybe you can create Blade components from them. But to me, it's a very practical use case with successful usage of AI.

Now I did the same thing with Claude AI. Let's see how it did. My prompt to the Claude was exactly the same, I didn't change anything. And visually Claude looks a bit differently, so the explanations on the left and the code on the right with versions of the code. So I have four versions, and we will get to that. But if we copy the contents and paste them here, but I deliberately will paste underneath the ChatGPT table, so I will compare visually. And this is how it looks. So this is the table by ChatGPT, and this is the table by Claude.

What are the differences? Actions column is aligned to the right, probably more appropriate from UI perspective, then the date is formatted as date automatically in more kind of human language, and then the buttons are a bit smaller I guess. But in terms of code, it also understood too literally that I needed buttons, so there's `button onclick` and `button onclick prevent default`, which is not exactly what I meant, and the form for delete is kind of separate.

So let's fix that, or again let's ask Claude to fix it. So this is what I did:

> Change the actions to `href` links, just make them look like buttons visually.

And this is where I made a mistake—delete should not be a link, it should be a button. So this is exactly what I fixed in the follow-up prompt:

> Delete should be a form with method DELETE and a submit button, not a link.

So visually nothing really changed, but in version 3 we have link for edit here on the right and form with method `DELETE` as it should be. But what Claude didn't accomplish and I had to ask for that specifically:

> On delete, add a confirmation "Are you sure?".

And then in the final version we have form `onsubmit="return confirm('Are you sure you want to delete this user?')"`.

```blade
<td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium space-x-2">
    <a href="{{ route('users.edit', $user) }}" class="inline-flex items-center px-2.5 py-1.5 border border-transparent text-xs font-medium rounded text-indigo-700 bg-indigo-100 hover:bg-indigo-200">
        Edit
    </a>
    <form action="{{ route('users.destroy', $user) }}" method="POST" class="inline" onsubmit="return confirm('Are you sure you want to delete this user?');">
        @csrf
        @method('DELETE')
        <button type="submit" class="inline-flex items-center px-2.5 py-1.5 border border-transparent text-xs font-medium rounded text-red-700 bg-red-100 hover:bg-red-200">
            Delete
        </button>
    </form>
</td>
```

So yeah, this is an example, just one example of how you can use AI assistance. In this case it's web assistance, probably it can be done with AI assistants in your IDE like PhpStorm AI Assistant or GitHub Copilot or others, but these are technical details. The most important thing is that by human prompt you can actually generate HTML with Tailwind styles.

So I think it's a perfect use case for us backenders who need to generate some decent UI for showcasing something. What do you think? Have you used AI in this or similar way to generate front end, and how did it do for you? Maybe you have other similar use cases, let's discuss in the comments below.

That's it for this time, and see you guys in other videos!

---
