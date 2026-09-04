<x-app-layout>

    @if($courses->isEmpty())

        <div class="bg-white rounded-xl shadow-lg p-6 lg:p-8 max-w-2xl mx-auto">
            <p class="text-gray-500 text-sm">
                {{ auth()->user()->isFaculty() ? 'You have no courses with enrolled students yet.' : 'You are not enrolled in any courses yet.' }}
            </p>
        </div>

    @else

        <div x-data="{
                contacts: @js($contactsByCourse),
                courseId: '{{ old('course_id', request('course_id', $courses->first()->id)) }}',
                selectedIds: @js(collect(old('recipient_ids', request()->filled('recipient_id') ? [request('recipient_id')] : []))->map(fn ($id) => (int) $id)->values()),
                recipientSearch: '',
                showAll: false,
                subject: @js(old('subject', '')),
                body: @js(old('body', '')),
                submitting: false,

                courseLabel() {
                    const c = {{ Illuminate\Support\Js::from($courses->map(fn ($c) => ['id' => $c->id, 'label' => $c->code.' - '.$c->title])) }};
                    return c.find(x => String(x.id) === String(this.courseId))?.label || '—';
                },
                courseContacts() {
                    return this.contacts[this.courseId] || [];
                },
                isBrowsing() {
                    return this.recipientSearch.trim() !== '' || this.showAll;
                },
                filteredContacts() {
                    const q = this.recipientSearch.trim().toLowerCase();
                    if (!q) return this.courseContacts();
                    return this.courseContacts().filter(c => c.name.toLowerCase().includes(q) || String(c.student_number ?? '').toLowerCase().includes(q));
                },
                toggleSelectShown(checked) {
                    const shownIds = this.filteredContacts().map(c => c.id);
                    this.selectedIds = checked
                        ? Array.from(new Set([...this.selectedIds, ...shownIds]))
                        : this.selectedIds.filter(id => !shownIds.includes(id));
                },
                allShownSelected() {
                    const shown = this.filteredContacts();
                    return shown.length > 0 && shown.every(c => this.selectedIds.includes(c.id));
                },
                allSelected() {
                    const all = this.courseContacts();
                    return all.length > 0 && this.selectedIds.length === all.length;
                },
                selectedContacts() {
                    return this.courseContacts().filter(c => this.selectedIds.includes(c.id));
                },
                recipientNames() {
                    return this.selectedContacts().map(c => c.name);
                },
                removeRecipient(id) {
                    this.selectedIds = this.selectedIds.filter(x => x !== id);
                },
            }"
            @submit="if (selectedIds.length === 0) { $event.preventDefault(); alert('Select at least one recipient.'); return; } if (submitting) { $event.preventDefault(); return; } submitting = true">

        <div class="grid grid-cols-1 xl:grid-cols-[1fr_320px] gap-6 items-start">

            <div class="bg-white rounded-xl shadow-lg p-6 lg:p-8">

                <div class="flex items-center justify-between mb-6">
                    <div class="flex items-center gap-3">
                        <div class="w-11 h-11 rounded-full bg-green-50 flex items-center justify-center text-xl shrink-0">✉️</div>
                        <div>
                            <h3 class="text-xl font-bold text-gray-800">New Message</h3>
                            <p class="text-sm text-gray-500">
                                {{ auth()->user()->isFaculty() ? 'Message students enrolled in one of your courses.' : 'Message an instructor teaching one of your courses.' }}
                            </p>
                        </div>
                    </div>
                    <a href="{{ route('messages.index') }}" class="text-sm text-blue-600 hover:text-blue-800 hover:underline whitespace-nowrap">← Back to Messages</a>
                </div>

                <form method="POST" action="{{ route('messages.store') }}" class="space-y-5" id="message-form">
                    @csrf

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Course</label>
                        <select name="course_id" x-model="courseId" @change="selectedIds = []; recipientSearch = ''"
                            class="border-gray-300 rounded-md shadow-sm block w-full sm:max-w-sm">
                            @foreach($courses as $course)
                                <option value="{{ $course->id }}">{{ $course->code }} &middot; {{ $course->title }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            To ({{ auth()->user()->isFaculty() ? 'students' : 'instructor' }}) <span class="text-red-500">*</span>
                        </label>

                        <template x-if="courseContacts().length === 0">
                            <p class="text-xs text-gray-400 border rounded-lg p-3">
                                No {{ auth()->user()->isFaculty() ? 'students' : 'instructor' }} available for this course yet.
                            </p>
                        </template>

                        <div x-show="courseContacts().length > 0">

                            <input type="text" x-model="recipientSearch" placeholder="🔍 Search student name or ID..."
                                class="border-gray-300 rounded-md shadow-sm block w-full text-sm">

                            <!-- SELECTED RECIPIENT CHIPS -->
                            <div class="flex flex-wrap gap-1.5 mt-2" x-show="selectedIds.length > 0">
                                <template x-for="contact in selectedContacts()" :key="contact.id">
                                    <span class="inline-flex items-center gap-1.5 bg-green-50 text-green-800 border border-green-200 text-xs font-medium pl-2.5 pr-1.5 py-1 rounded-full">
                                        <span x-text="contact.name"></span>
                                        <button type="button" @click="removeRecipient(contact.id)" class="text-green-600 hover:text-green-900">✕</button>
                                    </span>
                                </template>
                            </div>

                            <!-- SHOW ALL TOGGLE -->
                            <button type="button" x-show="!isBrowsing()" @click="showAll = true"
                                class="mt-2 text-sm text-blue-600 hover:text-blue-800 hover:underline">
                                <span x-text="'👥 Show all students in this course (' + courseContacts().length + ')'"></span>
                            </button>

                            <!-- BROWSE LIST (search results, or everyone when \"show all\" is active) -->
                            <div x-show="isBrowsing()" class="border rounded-lg overflow-hidden mt-2">
                                <label class="flex items-center justify-between gap-2 px-3 py-2 border-b bg-gray-50 text-sm font-medium text-gray-700 cursor-pointer">
                                    <span class="flex items-center gap-2">
                                        <input type="checkbox" :checked="allShownSelected()" @change="toggleSelectShown($event.target.checked)">
                                        <span x-text="'Select all shown (' + filteredContacts().length + ')'"></span>
                                    </span>
                                    <button type="button" x-show="showAll && !recipientSearch.trim()" @click="showAll = false"
                                        class="text-xs text-gray-400 hover:text-gray-600">Hide</button>
                                </label>

                                <div class="max-h-64 overflow-y-auto divide-y">
                                    <template x-for="contact in filteredContacts()" :key="contact.id">
                                        <label class="flex items-center justify-between gap-3 px-3 py-2 text-sm hover:bg-gray-50 cursor-pointer">
                                            <span class="flex items-center gap-2 min-w-0">
                                                <input type="checkbox" :checked="selectedIds.includes(contact.id)"
                                                    @change="$event.target.checked ? selectedIds.push(contact.id) : removeRecipient(contact.id)">
                                                <span class="truncate" x-text="contact.name"></span>
                                            </span>
                                            <span class="text-xs text-gray-400 font-mono shrink-0" x-text="contact.student_number"></span>
                                        </label>
                                    </template>
                                    <p class="px-3 py-3 text-xs text-gray-400" x-show="filteredContacts().length === 0">No matches.</p>
                                </div>
                            </div>

                            <!-- Checkboxes above are UI-only (no name attribute) so a contact scrolled
                                 out of the current search/browse view can't silently vanish from the
                                 submitted list — selectedIds is the single source of truth, submitted here. -->
                            <template x-for="id in selectedIds" :key="'sel-' + id">
                                <input type="hidden" name="recipient_ids[]" :value="id">
                            </template>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Subject <span class="text-red-500">*</span></label>
                        <div class="relative">
                            <input type="text" name="subject" x-model="subject" maxlength="150" required
                                placeholder="e.g. Midterm Examination Reminder"
                                class="border-gray-300 rounded-md shadow-sm block w-full pr-14">
                            <span class="absolute right-3 top-1/2 -translate-y-1/2 text-xs text-gray-400" x-text="subject.length + ' / 150'"></span>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Message <span class="text-red-500">*</span></label>
                        <div class="relative">
                            <textarea name="body" x-model="body" maxlength="2000" rows="8" required
                                placeholder="Type your message here..."
                                class="border-gray-300 rounded-md shadow-sm block w-full"></textarea>
                            <span class="absolute right-3 bottom-2 text-xs text-gray-400" x-text="body.length + ' / 2000'"></span>
                        </div>
                    </div>

                    @error('recipient_ids')
                        <p class="text-sm text-red-600">{{ $message }}</p>
                    @enderror

                    <div class="flex gap-2 pt-2">
                        <button type="submit" :disabled="submitting"
                            class="bg-gradient-to-r from-green-500 to-blue-500 text-white px-5 py-2 rounded-lg shadow hover:opacity-90 text-sm font-medium disabled:opacity-60 disabled:cursor-not-allowed inline-flex items-center gap-1.5">
                            <span x-text="submitting ? 'Sending…' : '➤ Send Message'"></span>
                        </button>
                        <a href="{{ route('messages.index') }}" class="border px-5 py-2 rounded-lg text-sm text-gray-600 hover:bg-gray-50">Cancel</a>
                    </div>
                </form>

            </div>

            <!-- SIDEBAR -->
            <div class="bg-white rounded-xl shadow-lg p-5 xl:sticky xl:top-6">
                <h4 class="font-semibold text-gray-800 mb-1">Recipient Summary</h4>
                <p class="text-xs text-gray-500 mb-4">Review who will receive this message.</p>

                <div class="space-y-4 text-sm">
                    <div class="flex items-start gap-3">
                        <span class="text-lg shrink-0">📘</span>
                        <div>
                            <p class="text-xs font-semibold text-gray-400 uppercase">Selected Course</p>
                            <p class="text-gray-800 font-medium" x-text="courseLabel()"></p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3">
                        <span class="text-lg shrink-0">👤</span>
                        <div class="min-w-0">
                            <p class="text-xs font-semibold text-gray-400 uppercase">Recipients</p>
                            <p class="text-gray-800 font-medium" x-text="selectedIds.length + ' selected'"></p>

                            <template x-if="allSelected()">
                                <p class="text-xs text-gray-400">All students in this course</p>
                            </template>

                            <template x-if="!allSelected() && selectedIds.length > 0 && selectedIds.length <= 5">
                                <ul class="text-xs text-gray-500 mt-1 space-y-0.5">
                                    <template x-for="name in recipientNames()" :key="name">
                                        <li x-text="name"></li>
                                    </template>
                                </ul>
                            </template>

                            <template x-if="!allSelected() && selectedIds.length > 5">
                                <p class="text-xs text-gray-400">Sent as separate conversations to each student</p>
                            </template>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        </div>

    @endif

</x-app-layout>
