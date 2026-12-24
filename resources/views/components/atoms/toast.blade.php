@php
    $flashNotifications = collect([
        ['type' => 'success', 'message' => session('success')],
        ['type' => 'success', 'message' => session('status')],
        ['type' => 'error', 'message' => session('error')],
        ['type' => 'warning', 'message' => session('warning')],
        ['type' => 'info', 'message' => session('info')],
    ])
        ->filter(fn (array $notification): bool => is_string($notification['message']) && $notification['message'] !== '')
        ->unique(fn (array $notification): string => $notification['type'] . ':' . $notification['message'])
        ->values();
@endphp

@if ($flashNotifications->isNotEmpty())
    <div x-data x-init="$nextTick(() => { @js($flashNotifications->all()).forEach(notification => $dispatch('toast', notification)) })" class="hidden" aria-hidden="true"></div>
@endif

@persist ('global-toasts')
    <section
        x-data="{
            nextId: 0,
            maxVisible: 7,
            notifications: [],
            queue: [],
            add(notification) {
                if (!notification || typeof notification.message !== 'string' || notification.message.length === 0) {
                    return;
                }

                const types = ['success', 'error', 'warning', 'info'];
                const type = types.includes(notification.type) ? notification.type : 'info';
                const item = {
                    id: `toast-${++this.nextId}`,
                    message: notification.message,
                    type,
                    visible: true,
                    closing: false,
                    timeout: null,
                    removalTimeout: null,
                };

                if (this.notifications.length >= this.maxVisible) {
                    this.queue.push(item);
                    return;
                }

                this.showItem(item);
            },
            showItem(item) {
                this.notifications.push(item);
                item.timeout = window.setTimeout(() => this.dismiss(item.id), 5000);
            },
            dismiss(id) {
                const item = this.notifications.find((notification) => notification.id === id);
                if (!item || item.closing) {
                    return;
                }

                item.closing = true;
                window.clearTimeout(item.timeout);
                item.visible = false;
                item.removalTimeout = window.setTimeout(() => {
                    this.notifications = this.notifications.filter((notification) => notification.id !== id);
                    while (this.queue.length > 0 && this.notifications.length < this.maxVisible) {
                        this.showItem(this.queue.shift());
                    }
                }, 300);
            },
            destroy() {
                this.notifications.forEach((item) => {
                    window.clearTimeout(item.timeout);
                    window.clearTimeout(item.removalTimeout);
                });
            },
        }"
        @toast.window="add($event.detail)"
        role="region"
        aria-label="Notifications"
        class="pointer-events-none fixed right-4 bottom-4 z-[60] flex max-h-[calc(100vh-2rem)] w-[calc(100vw-2rem)] flex-col items-end gap-3 overflow-x-hidden overflow-y-auto sm:right-5 sm:bottom-5 sm:w-[25rem]"
    >
        <div
            id="toast-live-region-status"
            role="status"
            aria-live="polite"
            aria-atomic="true"
            class="sr-only"
            x-text="
                notifications
                    .filter((item) => item.type !== 'error')
                    .map((item) => item.message)
                    .join('. ')
            "
        ></div>
        <div
            id="toast-live-region-alert"
            role="alert"
            aria-live="assertive"
            aria-atomic="true"
            class="sr-only"
            x-text="
                notifications
                    .filter((item) => item.type === 'error')
                    .map((item) => item.message)
                    .join('. ')
            "
        ></div>

        <template x-for="item in notifications" :key="item.id">
            <article
                x-show="item.visible"
                x-transition:enter="transform transition ease-out duration-300 motion-reduce:transition-none"
                x-transition:enter-start="opacity-0 -translate-x-5"
                x-transition:enter-end="opacity-100 translate-x-0"
                x-transition:leave="transform transition ease-in duration-300 motion-reduce:transition-none"
                x-transition:leave-start="opacity-100 translate-x-0"
                x-transition:leave-end="opacity-0 translate-x-full"
                class="pointer-events-auto relative flex w-full items-start gap-3 overflow-hidden rounded-2xl border border-slate-200 bg-white p-4 pb-5 text-slate-900 shadow-2xl dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100"
                :class="{
                    'border-emerald-200 dark:border-emerald-800': item.type === 'success',
                    'border-red-200 dark:border-red-800': item.type === 'error',
                    'border-orange-200 dark:border-orange-800': item.type === 'warning',
                    'border-blue-200 dark:border-blue-800': item.type === 'info',
                }"
            >
                <i
                    class="fa-solid mt-0.5 shrink-0 text-base"
                    :class="{
                        'fa-circle-check text-emerald-600 dark:text-emerald-400': item.type === 'success',
                        'fa-circle-xmark text-red-600 dark:text-red-400': item.type === 'error',
                        'fa-triangle-exclamation text-orange-600 dark:text-orange-400': item.type === 'warning',
                        'fa-circle-info text-blue-600 dark:text-blue-400': item.type === 'info',
                    }"
                    aria-hidden="true"
                ></i>

                <div class="min-w-0 flex-1">
                    <p
                        class="text-xs font-bold capitalize"
                        :class="{
                            'text-emerald-700 dark:text-emerald-300': item.type === 'success',
                            'text-red-700 dark:text-red-300': item.type === 'error',
                            'text-orange-700 dark:text-orange-300': item.type === 'warning',
                            'text-blue-700 dark:text-blue-300': item.type === 'info',
                        }"
                        x-text="item.type"
                    ></p>
                    <p class="mt-1 text-sm leading-5 break-words text-slate-700 dark:text-slate-200" x-text="item.message"></p>
                </div>

                <button type="button" @click="dismiss(item.id)" class="shrink-0 rounded-md p-1 text-slate-500 hover:bg-slate-100 hover:text-slate-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-white" aria-label="Dismiss notification">
                    <i class="fa-solid fa-xmark text-xs" aria-hidden="true"></i>
                </button>

                <span
                    class="toast-progress absolute inset-x-0 bottom-0 h-1 origin-left"
                    :class="{
                        'bg-emerald-500': item.type === 'success',
                        'bg-red-500': item.type === 'error',
                        'bg-orange-500': item.type === 'warning',
                        'bg-blue-500': item.type === 'info',
                    }"
                    aria-hidden="true"
                ></span>
            </article>
        </template>
    </section>
@endpersist
