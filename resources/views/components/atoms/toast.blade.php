<div
    x-data="{
        notifications: [],
        add(notification) {
            const id = Date.now() + Math.random().toString(36).substring(2, 9);
            const item = {
                id,
                message: notification.message || '',
                type: notification.type || 'info', // 'success', 'error', 'warning', 'info'
                timeout: null,
            };

            this.notifications.push(item);

            item.timeout = setTimeout(() => {
                this.remove(id);
            }, 4500);
        },
        remove(id) {
            const index = this.notifications.findIndex((n) => n.id === id);
            if (index !== -1) {
                clearTimeout(this.notifications[index].timeout);
                this.notifications.splice(index, 1);
            }
        },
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

        if (window.Livewire) {
            Livewire.on('toast', event => {
                const detail = Array.isArray(event) ? event[0] : event;
                add(detail);
            });
        }
    "
    class="pointer-events-none fixed top-5 right-5 z-50 flex w-full max-w-sm flex-col gap-2.5"
>
    {{-- Accessible Live Regions for Assistive Technologies --}}
    <div
        id="toast-live-region-status"
        role="status"
        aria-live="polite"
        aria-atomic="true"
        class="sr-only"
        x-text="
            notifications
                .filter((n) => n.type !== 'error')
                .map((n) => n.message)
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
                .filter((n) => n.type === 'error')
                .map((n) => n.message)
                .join('. ')
        "
    ></div>

    <template x-for="item in notifications" :key="item.id">
        <div
            class="pointer-events-auto flex items-start gap-3 rounded-2xl border p-4 shadow-xl backdrop-blur-md"
            :class="{
                'bg-emerald-50/95 border-emerald-200 text-emerald-950 dark:bg-emerald-950/90 dark:border-emerald-800 dark:text-emerald-100': item.type === 'success',
                'bg-rose-50/95 border-rose-200 text-rose-950 dark:bg-rose-950/90 dark:border-rose-800 dark:text-rose-100': item.type === 'error',
                'bg-amber-50/95 border-amber-200 text-amber-950 dark:bg-amber-950/90 dark:border-amber-800 dark:text-amber-100': item.type === 'warning',
                'bg-slate-50/95 border-slate-200 text-slate-900 dark:bg-slate-900/90 dark:border-slate-800 dark:text-slate-100': item.type === 'info' || !['success', 'error', 'warning'].includes(item.type),
            }"
        >
            <div class="mt-0.5 shrink-0">
                <i
                    class="fa-solid text-sm"
                    :class="{
                        'fa-circle-check text-emerald-600 dark:text-emerald-400': item.type === 'success',
                        'fa-circle-exclamation text-rose-600 dark:text-rose-400': item.type === 'error',
                        'fa-triangle-exclamation text-amber-600 dark:text-amber-400': item.type === 'warning',
                        'fa-circle-info text-teal-600 dark:text-teal-400': item.type === 'info' || !['success', 'error', 'warning'].includes(item.type),
                    }"
                ></i>
            </div>

            <div class="flex-1 text-xs leading-relaxed font-medium" x-text="item.message"></div>

            <button type="button" @click="remove(item.id)" class="shrink-0 p-0.5 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200" aria-label="Dismiss notification">
                <i class="fa-solid fa-xmark text-xs"></i>
            </button>
        </div>
    </template>
</div>
