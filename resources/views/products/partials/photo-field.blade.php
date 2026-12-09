@php
    $existingUrl = isset($product) ? $product->photoUrl() : null;
@endphp

<div
    x-data="{
        previewUrl: @js($existingUrl),
        removed: false,
        onFileChange(event) {
            const file = event.target.files?.[0];
            if (!file) {
                return;
            }
            this.removed = false;
            this.previewUrl = URL.createObjectURL(file);
        }
    }"
    class="space-y-3"
>
    <x-label for="photo" :value="__('Product photo (optional)')" />

    <div class="flex flex-col sm:flex-row sm:items-center gap-4">
        <div class="w-20 h-20 rounded-md border border-line bg-surface flex items-center justify-center overflow-hidden shrink-0">
            <template x-if="previewUrl && !removed">
                <img :src="previewUrl" alt="{{ __('Product photo preview') }}" class="w-full h-full object-cover">
            </template>
            <template x-if="!previewUrl || removed">
                <span class="text-xs text-muted px-2 text-center">{{ __('No photo') }}</span>
            </template>
        </div>

        <div class="flex-1 space-y-2 min-w-0">
            <input
                id="photo"
                name="photo"
                type="file"
                accept="image/jpeg,image/png,image/webp"
                @change="onFileChange($event)"
                class="block w-full text-sm text-ink file:mr-3 file:py-2 file:px-3 file:rounded-md file:border file:border-ink file:text-xs file:font-medium file:bg-paper file:text-ink hover:file:bg-ink hover:file:text-paper cursor-pointer"
            >
            <p class="text-xs text-muted">{{ __('JPG, PNG, or WEBP up to 2 MB. Shown in orders and your public storefront.') }}</p>

            @if ($existingUrl)
                <label for="remove_photo" class="inline-flex items-center gap-2 cursor-pointer">
                    <input
                        id="remove_photo"
                        name="remove_photo"
                        type="checkbox"
                        value="1"
                        x-model="removed"
                        class="ob-checkbox"
                    >
                    <span class="text-xs text-ink">{{ __('Remove current photo') }}</span>
                </label>
            @endif
        </div>
    </div>

    <x-field-error :messages="$errors->get('photo')" />
</div>
