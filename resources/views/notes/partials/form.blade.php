@props(['note' => null])

<div x-data="colorPicker()" x-init="init('{{ $note->color ?? '#6366f1' }}')">
    <div class="space-y-6">
        <div>
            <label for="title" class="block text-sm font-medium text-gray-700 mb-1">Заголовок *</label>
            <input type="text"
                name="title"
                id="title"
                value="{{ old('title', $note->title ?? '') }}"
                class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                :class="{ 'border-red-500': errors.title }">
            @error('title')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="content" class="block text-sm font-medium text-gray-700 mb-1">Содержимое</label>
            <textarea name="content"
                id="content"
                rows="8"
                class="w-full rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                :class="{ 'border-red-500': errors.content }">{{ old('content', $note->content ?? '') }}</textarea>
            @error('content')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Цвет заметки</label>
            <div class="flex gap-3">
                <template x-for="color in colors" :key="color">
                    <button type="button"
                        @click="selectedColor = color"
                        class="w-10 h-10 rounded-full border-2 transition-all"
                        :style="{ backgroundColor: color }"
                        :class="{ 'border-gray-800 scale-110': selectedColor === color, 'border-transparent': selectedColor !== color }">
                    </button>
                </template>
            </div>
            <input type="hidden" name="color" x-model="selectedColor">
            @error('color')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex justify-end space-x-3 pt-4">
            <a href="{{ route('notes.index') }}"
                class="px-6 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition">
                Отмена
            </a>
            <button type="submit"
                class="px-6 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg transition">
                Сохранить
            </button>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function colorPicker() {
        return {
            colors: ['#6366f1', '#ef4444', '#10b981', '#f59e0b', '#8b5cf6', '#ec489a'],
            selectedColor: '#6366f1',
            errors: {
                title: false,
                content: false
            },

            init(initialColor) {
                if (initialColor && this.colors.includes(initialColor)) {
                    this.selectedColor = initialColor;
                }
            }
        }
    }
</script>
@endpush