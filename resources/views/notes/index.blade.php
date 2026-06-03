<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Мои заметки') }}
            </h2>
            <a href="{{ route('notes.create') }}"
                class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-4 rounded-lg transition">
                + Новая заметка
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            @if(session('success'))
            <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded">
                {{ session('success') }}
            </div>
            @endif

            <div x-data="notesApp" x-init="fetchNotes">
                <div class="mb-8">
                    <input type="text"
                        x-model="searchQuery"
                        @input.debounce.300ms="searchNotes"
                        placeholder="Поиск по заголовку..."
                        class="w-full px-4 py-3 rounded-lg border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                </div>

                <div x-show="loading" class="text-center py-12">
                    <div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-indigo-600"></div>
                    <p class="mt-2 text-gray-500">Загрузка...</p>
                </div>

                <div x-show="!loading && notes.length > 0"
                    class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
                    <template x-for="note in notes" :key="note.id">
                        <div class="bg-white rounded-lg shadow-md overflow-hidden hover:shadow-lg transition-shadow">
                            <div class="h-2" :style="{ backgroundColor: note.color }"></div>

                            <div class="p-5">
                                <div class="flex justify-between items-start mb-3">
                                    <h3 class="font-bold text-xl text-gray-800 flex-1 mr-2" x-text="note.title"></h3>

                                    <button @click="togglePin(note)"
                                        class="focus:outline-none transition-transform hover:scale-110">
                                        <svg class="w-5 h-5"
                                            :class="note.is_pinned ? 'text-yellow-500 fill-current' : 'text-gray-400'"
                                            fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z"></path>
                                        </svg>
                                    </button>
                                </div>

                                <p class="text-gray-600 mb-4 line-clamp-3" x-text="note.content || 'Нет содержимого'"></p>

                                <div class="flex justify-between items-center pt-3 border-t border-gray-200">
                                    <span class="text-xs text-gray-400" x-text="formatDate(note.updated_at)"></span>
                                    <div class="space-x-2">
                                        <a :href="`/notes/${note.id}/edit`"
                                            class="text-indigo-600 hover:text-indigo-800 text-sm font-medium">
                                            Редактировать
                                        </a>
                                        <button @click="deleteNote(note.id)"
                                            class="text-red-600 hover:text-red-800 text-sm font-medium">
                                            Удалить
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                <div x-show="!loading && notes.length === 0"
                    class="text-center py-12 text-gray-500">
                    Заметок не найдено
                </div>

                <div x-show="!loading && notes.length > 0" class="mt-6">
                    <div class="flex justify-center space-x-2">
                        <button @click="goToPage(currentPage - 1)"
                            :disabled="currentPage === 1"
                            :class="{'opacity-50 cursor-not-allowed': currentPage === 1}"
                            class="px-4 py-2 border rounded-lg hover:bg-gray-50 transition">
                            ← Назад
                        </button>

                        <span class="px-4 py-2 text-gray-600">
                            Страница <span x-text="currentPage"></span> из <span x-text="lastPage"></span>
                        </span>

                        <button @click="goToPage(currentPage + 1)"
                            :disabled="currentPage === lastPage"
                            :class="{'opacity-50 cursor-not-allowed': currentPage === lastPage}"
                            class="px-4 py-2 border rounded-lg hover:bg-gray-50 transition">
                            Вперед →
                        </button>
                    </div>
                </div>
            </div>
        </div>
</x-app-layout>

<script>
    function notesApp() {
        return {
            notes: [],
            searchQuery: '',
            currentPage: 1,
            lastPage: 1,
            loading: false,

            fetchNotes() {
                this.loading = true;
                const url = `/notes?page=${this.currentPage}${this.searchQuery ? '&q=' + encodeURIComponent(this.searchQuery) : ''}`;

                fetch(url, {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        }
                    })
                    .then(response => response.json())
                    .then(data => {
                        this.notes = data.data;
                        this.lastPage = data.last_page;
                        this.loading = false;
                    })
                    .catch(() => {
                        this.loading = false;
                    });
            },

            goToPage(page) {
                if (page < 1 || page > this.lastPage) return;
                if (page === this.currentPage) return;
                this.currentPage = page;
                this.fetchNotes();
                window.scrollTo({
                    top: 0,
                    behavior: 'smooth'
                });
            },

            searchNotes() {
                this.currentPage = 1;
                this.fetchNotes();
            },

            togglePin(note) {
                fetch(`/notes/${note.id}/toggle-pin`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({})
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            note.is_pinned = data.is_pinned;
                            this.notes.sort((a, b) => b.is_pinned - a.is_pinned);
                        }
                    })
                    .catch(() => {});
            },

            deleteNote(id) {
                if (!confirm('Вы уверены, что хотите удалить эту заметку?')) return;

                fetch(`/notes/${id}/delete`, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                            'Accept': 'application/json'
                        }
                    })
                    .then(response => {
                        if (response.ok) {
                            this.fetchNotes();
                        }
                    })
                    .catch(() => {});
            },

            formatDate(date) {
                if (!date) return '';
                const d = new Date(date);
                return d.toLocaleDateString('ru-RU') + ' ' + d.toLocaleTimeString('ru-RU', {
                    hour: '2-digit',
                    minute: '2-digit'
                });
            }
        }
    }
</script>