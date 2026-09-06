# Notifications in Laravel

Hello guys, recently on Twitter I posted about database notifications in Laravel and in this video I want to expand on that with real example. So some of you use Laravel notifications for example to notify a user that they are assigned to some task via email right and for that you would do something like this in the controller `user()->notify()` and then notification class from Laravel.

```php
<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\User;
use App\Notifications\TaskAssignedNotification;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    public function store(Request $request)
    {
        $task = Task::create($request->validated());
        $user = User::find($request->user_id);

        $user->notify(new TaskAssignedNotification($task));

        return redirect()->back();
    }
}
```

So did you know that in that Laravel notification class you may assign not only `mail` driver but also `database` driver like this.

```php
<?php

namespace App\Notifications;

use App\Models\Task;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class TaskAssignedNotification extends Notification
{
    use Queueable;

    public function __construct(public Task $task)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'task_id' => $this->task->id,
            'title' => $this->task->title,
        ];
    }
}
```

Then that notification is saved in the database which then allows you to show that notification to that user on the website as internal notification or a message. Let me show you visually. So if I assign some task to that user and I save the task, we send the notification and then I'm logged in as that user in another browser in Firefox. I refresh my dashboard and see on the top right I see number `1` and the bell with that notification. So this comes from the database in the database table called `notifications`. We refresh and we have something like this. This is the database table created by Laravel and I will show you that in a minute. But basically we have notification `type` the class who is notified and then some `data` that you may want to assign. Also important `read_at` is it processed or not. And this is the thing if I click mark as red then that becomes red with timestamps.

And in the Blade navigation let me show you that in the header Blade we have this. This is Livewire starter kit with Flux. So this is `auth()->user()->unreadNotifications->count()`. So this is for showing the number `0` or `1` and then also `@foreach` or `@forelse` of `notifications`. You may add `div`s and then add in this case Flux button. One button is to show the notification or show anything related to that notification and another button with form to update the notification to be read. In this case in the route we have route `PUT` to mark notification as red like this.

```blade
<div>
    <button>
        Notifications ({{ auth()->user()->unreadNotifications->count() }})
    </button>

    @forelse (auth()->user()->unreadNotifications as $notification)
        <div>
            <p>{{ $notification->data['title'] }}</p>
            <form action="{{ route('notifications.update', $notification->id) }}" method="POST">
                @csrf
                @method('PUT')
                <button type="submit">Mark as Read</button>
            </form>
        </div>
    @empty
        <p>No new notifications</p>
    @endforelse
</div>
```

```php
<?php

use Illuminate\Support\Facades\Route;

Route::put('/notifications/{id}', function (string $id) {
    auth()->user()->notifications()->findOrFail($id)->markAsRead();

    return back();
})->name('notifications.update');
```

For that all to work in the `User` model we need to add trait `Notifiable`. Nothing really more to change in the `User` model and also with the database table.

```php
<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;
}
```

If you take a look at the official documentation one of the prerequisites is to run this command `php artisan notifications:table` which will create the migration for `notifications` table and you need to run it yourself. And to define the structure for those notifications, you need to in that notification class define `toArray()` or `toDatabase()`. Both would work. And while scrolling the docs, I also realized that there's `unreadNotifications` instead of separate Eloquent modifiers. So I can change `notifications->unread` to just this probably. Let's refresh if there's an error. No, there's no error. So that would be another potential syntax option.

Another application of this database notifications is actually in Filament. So Filament uses database notifications of Laravel with pretty cool slide over with the numbers. So styling with more functionality and I have a separate video about that on my second channel Filament Daily. There's database notifications in action. So if you want to see how it works in Filament, I will put the link to that video in the description below. Subscribe to both channels. Laravel Daily and Filament Daily to get more tips on both.

---

## Livewire Database Notifications: Real‑Time Bell Component

Hello guys, in this short video you will see an excerpt a part of a longer video about Livewire database notifications from my course on building on Laravel Daily on building a typical Laravel SaaS. So I've shot a video about database notifications about the bell that you can see in the top right corner of typical SaaS and I thought why not show it on YouTube as example of Livewire because I'm using Livewire starter kit inside of this course. So in this video in a few minutes I will show you the main things that you need to know. If you want the full video as well as other videos as well as source code of that repository the full course is for premium members of LaravelDaily.com and the link will be in the description below. Now let's see the database notifications with Livewire.

So for that I added one new field to the `Task` model and when creating a new task you can assign a `User` and then what happens if I for example use Fake Filler Chrome extension assign myself in this case create task and then if I navigate somewhere else in the background there's a queue job assigning the notification and I have this here so in the official docs of Laravel about notifications there may be email notifications and other types and one of the types is database notifications.

So if you run those `php artisan notifications:table` and then `php artisan migrate` this creates exactly this migration with `notifications` database table.

```bash
php artisan notifications:table
php artisan migrate
```

This is the Laravel notification class accepting task as a public property and then you can define the notification so-called channels to send notifications to. You may add one channel or multiple. So in this case we have `database` as a channel and then if that user has enabled notifications then we add `mail` to the channel and then each channel has its own method. So `toMail()` this is the email message content and then with the database we have `toArray()` or there could be `toDatabase()` from what I remember and this is the structure actually assigned to the database record. So in the `notifications` table you may find this JSON with `data` inside.

```php
<?php

namespace App\Notifications;

use App\Models\Task;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TaskAssignedNotification extends Notification
{
    use Queueable;

    public function __construct(public Task $task)
    {
    }

    public function via(object $notifiable): array
    {
        $channels = ['database'];

        if ($notifiable->email_notifications_enabled) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('New Task Assigned')
            ->line('You have been assigned a new task: ' . $this->task->title);
    }

    public function toArray(object $notifiable): array
    {
        return [
            'task_id' => $this->task->id,
            'title' => $this->task->title,
        ];
    }
}
```

The next part how to view the notifications. So this bell and this was pretty tricky because default Livewire starter kit has sidebar navigation on the left and not header. So I'll be honest since I'm not a frontender I asked AI to do that Claude Opus in this case and it suggested this solution. In the `sidebar.blade.php` at the very bottom, we add another Flux header with that Livewire component for notification bell.

That Livewire component has a few properties notifications themselves and then `$unreadCount` for the number behind the bell. Then we have `render()` with typical Livewire Blade and then function `markAllAsRead()`. You saw that already in the demo.

```php
<?php

namespace App\Livewire;

use Livewire\Component;

class NotificationBell extends Component
{
    public function markAllAsRead()
    {
        auth()->user()->unreadNotifications->markAsRead();
    }

    public function render()
    {
        return view('livewire.notification-bell', [
            'notifications' => auth()->user()->notifications()->take(5)->get(),
            'unreadCount' => auth()->user()->unreadNotifications()->count(),
        ]);
    }
}
```

And then inside of that notification bell we have `wire:poll.30s`. So each 30 seconds it will ask the server for new notifications or it would of course appear if someone navigates to another menu item. And then this is how it looks. If we have `$unreadCount` more than `0`, we have mark all as read and then `@forelse` or `@foreach` show the notification or in case of empty we show no new notifications.

```blade
<div wire:poll.30s>
    <button>
        Bell ({{ $unreadCount }})
    </button>

    @if ($unreadCount > 0)
        <button wire:click="markAllAsRead">Mark all as read</button>
    @endif

    @forelse ($notifications as $notification)
        <div>
            {{ $notification->data['title'] }}
        </div>
    @empty
        <div>No new notifications</div>
    @endforelse
</div>
```

---
