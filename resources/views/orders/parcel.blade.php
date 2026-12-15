@once
<script>
function courierParcel(provider, url, initial) {
    return {
        provider, url, values: initial, lists: {}, manual: false, message: '', version: 0,
        async request(params) {
            const response = await fetch(url + '?' + new URLSearchParams({provider, ...params}), {headers: {Accept: 'application/json'}});
            if (!response.ok) throw new Error();
            return response.json();
        },
        async start() {
            if (this.manual || Object.keys(this.lists).length) return;
            for (const level of provider === 'pathao' ? ['city','zone','area'] : ['area']) {
                const parent = provider === 'redx' || level === 'city' ? null : this.values[level === 'zone' ? 'city_id' : 'zone_id'];
                if (parent === '') break;
                if (!await this.load(level, parent)) break;
            }
        },
        async load(level, parent) {
            const version = ++this.version;
            this.message = @js(__('Loading destinations…'));
            try {
                const {options} = await this.request({level, ...(parent ? {parent} : {})});
                if (version !== this.version) return false;
                if (!options.length) throw new Error();
                this.lists[level] = options;
                this.message = '';
                await this.$nextTick();
                this.$refs[level].value = this.values[level + '_id'];
                return true;
            } catch {
                if (version === this.version) this.message = @js(__('Destinations unavailable. Enter the IDs manually or retry.'));
                return false;
            }
        },
        change(level, id) {
            ++this.version;
            this.message = '';
            this.values[level + '_id'] = id;
            if (level === 'area') {
                if (provider === 'redx') this.values.area_name = this.lists.area?.find(a => String(a.id) === id)?.name || '';
                return;
            }
            if (level === 'city') { this.values.zone_id = ''; delete this.lists.zone; }
            this.values.area_id = '';
            delete this.lists.area;
            if (id) this.load(level === 'city' ? 'zone' : 'area', id);
        },
        async quote() {
            const version = ++this.version;
            const fields = new FormData(this.$el.closest('form'));
            const params = {level: 'quote'};
            for (const key of ['weight_g','area_id','city_id','zone_id']) if (fields.get(key)) params[key] = fields.get(key);
            this.message = @js(__('Checking price…'));
            try {
                const {amount} = await this.request(params);
                if (version === this.version) {
                    const suffix = provider === 'pathao' ? @js(__('before COD fees')) : @js(__('including COD fees'));
                    this.message = @js(__('Estimated delivery')) + ': ৳' + amount.toFixed(2) + ' ' + suffix;
                }
            } catch {
                if (version === this.version) this.message = @js(__('Check weight, destination and pickup store. A quote is unavailable.'));
            }
        }
    };
}
</script>
@endonce
@php
    $pathao = $defaultCourier === 'pathao';
    $initial = collect(['city_id','zone_id','area_id','area_name'])->mapWithKeys(fn ($key) => [$key => ($batch ?? false) ? '' : old($key, '')])->all();
@endphp
<fieldset x-show="courier !== 'mock'" x-bind:disabled="courier === 'mock'" x-cloak class="space-y-3"
    x-data="courierParcel(@js($defaultCourier), @js(route('orders.lookup', $order)), @js($initial))"
    x-init="if (courier !== 'mock' && selected) start(); $watch('selected', value => { if (value) start() }); $watch('courier', value => { if (value !== 'mock') start() })" @input="message = ''">
    <p class="text-sm text-muted">{{ __('Submitting books a real parcel.') }}</p>
    <label class="block text-sm">{{ __('Weight in grams') }} {{ $pathao ? '(500–10,000)' : '' }}
        <x-input name="weight_g" type="number" required :min="$pathao ? 500 : 1" :max="$pathao ? 10000 : null" :value="($batch ?? false) ? '' : old('weight_g')" />
    </label>
    @foreach ($pathao ? ['city','zone','area'] : ['area'] as $level)
        <label class="block text-sm">{{ __(ucfirst($level)) }} {{ $level === 'area' && $pathao ? __('(optional)') : '' }}
            <select class="field-control" name="{{ $level }}_id" x-ref="{{ $level }}" x-show="!manual" :disabled="manual"
                @change="change('{{ $level }}', $event.target.value)" @required($level !== 'area' || ! $pathao)>
                <option value="">{{ __('Select :level', ['level' => __($level)]) }}</option>
                <template x-for="item in lists.{{ $level }} || []" :key="item.id">
                    <option :value="item.id" x-text="item.name"></option>
                </template>
            </select>
            <input class="field-control" x-show="manual" :disabled="!manual" name="{{ $level }}_id" type="number" min="1"
                placeholder="{{ __('Courier :level ID', ['level' => __($level)]) }}" x-model="values.{{ $level }}_id" @required($level !== 'area' || ! $pathao)>
        </label>
    @endforeach
    @unless ($pathao)
        <label x-show="manual" class="block text-sm">{{ __('RedX area name') }}
            <input class="field-control" name="area_name" x-model="values.area_name" :required="manual">
        </label>
        <label class="block text-sm">{{ __('Declared parcel value (BDT)') }}
            <x-input type="number" required min="0" step="0.01" name="declared_value" :value="($batch ?? false) ? '' : old('declared_value')" />
        </label>
    @endunless
    <div class="flex flex-wrap gap-4 text-sm">
        <button type="button" class="underline underline-offset-[3px]" @click="manual = !manual; lists = {}; message = ''; ++version; if (!manual) start()" x-text="manual ? @js(__('Load destinations')) : @js(__('Enter IDs manually'))"></button>
        <button type="button" class="underline underline-offset-[3px]" @click="quote()">{{ __('Estimate delivery charge') }}</button>
    </div>
    <p role="status" class="text-sm" x-text="message"></p>
    @unless ($batch ?? false)
        @foreach (['weight_g','city_id','zone_id','area_id','area_name','declared_value'] as $field)
            <x-field-error :messages="$errors->get($field)" />
        @endforeach
    @endunless
</fieldset>
