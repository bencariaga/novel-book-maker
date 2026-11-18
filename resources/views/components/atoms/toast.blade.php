<div
    x-data="{
        notifications: [],
        add(notification) {
            const id = Date.now() + Math.random().toString(36).substring(2, 9);
            const item = {
                id,
                message: notification.message || '',
                type: notification.type || 'info', // 'success', 'error', 'warning', 'info'
                timeout: null
            };

            this.notifications.push(item);

            item.timeout = setTimeout(() => {
                this.remove(id);
            }, 4500);
        },
        remove(id) {
            const index = this.notifications.findIndex(n => n.id === id);
            if (index !== -1) {
                clearTimeout(this.notifications[index].timeout);
                this.notifications.splice(index, 1);
            }
        }
    }"
    x-init="
        @if (session('success'))
            add({ message: '{{ addslashes(session('success')) }}', type: 'success' });
        @endif
        @if (session('status'))
            add({ message: '{{ addslashes(session('status')) }}', type: 'success' });
        @endif
        @if (session('error'))
            add({ message: '{{ addslashes(session('error')) }}', type: 'error' });
        @endif
        @if (session('warning'))
            add({ message: '{{ addslashes(session('warning')) }}', type: 'warning' });
        @endif
        @if (session('info'))
            add({ message: '{{ addslashes(session('info')) }}', type: 'info' });
        @endif

        window.addEventListener('toast', event => {
            const detail = event.detail || {};
            add(detail);
        });

        if (window.Livewire) {
            Livewire.on('toast', event => {
                const detail = Array.isArray(event) ? event[0] : event;
                add(detail);
            });
        }
    "
    class="fixed top-5 right-5 z-50 flex w-full max-w-sm flex-col gap-2.5 pointer-events-none"
    role="status"
    aria-live="polite"
>
    <template x-for="item in notifications" :key="item.id">
        <div
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0 translate-y-2 scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
            x-transition:leave-end="opacity-0 translate-y-2 scale-95"
            class="pointer-events-auto flex items-start gap-3 rounded-2xl border p-4 shadow-xl backdrop-blur-md transition-all duration-200"
            :class="{
                'bg-emerald-50/95 border-emerald-200 text-emerald-950 dark:bg-emerald-950/90 dark:border-emerald-800 dark:text-emerald-100': item.type === 'success',
                'bg-rose-50/95 border-rose-200 text-rose-950 dark:bg-rose-950/90 dark:border-rose-800 dark:text-rose-100': item.type === 'error',
                'bg-amber-50/95 border-amber-200 text-amber-950 dark:bg-amber-950/90 dark:border-amber-800 dark:text-amber-100': item.type === 'warning',
                'bg-slate-50/95 border-slate-200 text-slate-900 dark:bg-slate-900/90 dark:border-slate-800 dark:text-slate-100': item.type === 'info' || !['success','error','warning'].includes(item.type)
            }"
        >
            <div class="shrink-0 mt-0.5">
                <i
                    class="fa-solid text-sm"
                    :class="{
                        'fa-circle-check text-emerald-600 dark:text-emerald-400': item.type === 'success',
                        'fa-circle-exclamation text-rose-600 dark:text-rose-400': item.type === 'error',
                        'fa-triangle-exclamation text-amber-600 dark:text-amber-400': item.type === 'warning',
                        'fa-circle-info text-teal-600 dark:text-teal-400': item.type === 'info' || !['success','error','warning'].includes(item.type)
                    }"
                ></i>
            </div>

            <div class="flex-1 text-xs font-medium leading-relaxed" x-text="item.message"></div>

            <button
                type="button"
                @click="remove(item.id)"
                class="shrink-0 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 p-0.5"
                aria-label="Dismiss notification"
            >
                <i class="fa-solid fa-xmark text-xs"></i>
            </button>
        </div>
    </template>
</div>
