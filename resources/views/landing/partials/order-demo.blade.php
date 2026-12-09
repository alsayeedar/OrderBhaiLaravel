<div x-data="orderDemo()" class="border border-ink rounded-md overflow-hidden bg-paper text-ink">
    <div class="flex items-start justify-between gap-4 border-b border-line p-4">
        <div>
            <p class="font-semibold">Order OB-000124</p>
            <p class="text-sm text-muted">Rahima Akter, Mirpur 10, Dhaka</p>
        </div>
        <span class="badge" :class="current.badge" aria-live="polite" x-text="current.label"></span>
    </div>

    <dl class="divide-y divide-line px-4 text-sm">
        <div class="flex justify-between py-3">
            <dt>Cotton kurti, red, 2 pieces</dt>
            <dd class="tabular-nums">৳ 2,400</dd>
        </div>
        <div class="flex justify-between py-3">
            <dt>Delivery charge</dt>
            <dd class="tabular-nums">৳ 100</dd>
        </div>
        <div class="flex justify-between py-3 font-semibold">
            <dt>To collect from the buyer</dt>
            <dd class="tabular-nums">৳ 2,500</dd>
        </div>
    </dl>

    <p class="border-t border-line px-4 py-3 text-sm" x-text="current.note"></p>

    <div class="flex items-end justify-between gap-4 border-t border-ink p-4">
        <div aria-live="polite">
            <p class="text-sm font-medium">Courier owes you</p>
            <p class="text-3xl font-semibold tabular-nums" x-text="'৳ ' + owed.toLocaleString('en-US')"></p>
        </div>
        <button type="button" x-ref="next" @click="advance()" class="btn-primary" x-text="current.action"></button>
    </div>
</div>

<script>
    function orderDemo() {
        return {
            step: 0,
            steps: [
                { label: 'Pending', badge: 'badge-pending', action: 'Confirm order', note: 'Stock is checked when you confirm.', owed: 0 },
                { label: 'Confirmed', badge: 'badge-confirmed', action: 'Send to courier', note: 'Stock updated: 6 left.', owed: 0 },
                { label: 'Shipped', badge: 'badge-shipped', action: 'Mark delivered', note: 'Tracking code BD48210377. The courier will collect ৳ 2,500.', owed: 0 },
                { label: 'Delivered', badge: 'badge-delivered', action: 'Record payment', note: 'Delivered. The cash is now waiting for you.', owed: 2500 },
                { label: 'Settled', badge: 'badge-settled', action: 'Start over', note: 'Received ৳ 2,380 after a ৳ 120 courier fee. Nothing is short.', owed: 0 },
            ],
            get current() {
                return this.steps[this.step];
            },
            get owed() {
                return this.current.owed;
            },
            advance() {
                this.step = this.step === this.steps.length - 1 ? 0 : this.step + 1;
                this.$nextTick(() => this.$refs.next.focus());
            },
        };
    }
</script>
