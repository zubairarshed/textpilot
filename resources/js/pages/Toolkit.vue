
<script setup lang="ts">
import { computed, ref } from 'vue';
import { marked } from 'marked';
import DOMPurify from 'dompurify';
import { Head } from '@inertiajs/vue3';
import axios from 'axios';

type Tool = 'summarize' | 'rewrite' | 'extract';
type ExtractedEmailData = {
    name: string;
    date: string;
    request_type: string;
};

const extractedData = ref<ExtractedEmailData | null>(null);

const selectedTool = ref<Tool>('summarize');
const inputText = ref('');
const selectedTone = ref('professional');
const summaryStyle = ref('bullets');

const isLoading = ref(false);
const result = ref('');
const errorMessage = ref('');

const renderedResult = computed(() => {
    const html = marked.parse(result.value, { async: false });

    return DOMPurify.sanitize(html);
});


async function generate() {
    if (!inputText.value.trim()) {
        errorMessage.value = 'Please enter some text.';
        return;
    }

    isLoading.value = true;
    result.value = '';
    errorMessage.value = '';
    extractedData.value = null;

    try {
        let response;

        if (selectedTool.value === 'summarize') {
            response = await axios.post('/toolkit/summarize', {
                text: inputText.value,
                style: summaryStyle.value,
            });

            result.value = response.data.summary;
        }

        if (selectedTool.value === 'rewrite') {
            response = await axios.post('/toolkit/rewrite', {
                text: inputText.value,
                tone: selectedTone.value,
            });

            result.value = response.data.rewritten_text;
        }

        if (selectedTool.value === 'extract') {
            response = await axios.post('/toolkit/extract', {
                text: inputText.value,
            });

            extractedData.value = response.data.extracted_data;
        }

    } catch (error: unknown) {
        if (axios.isAxiosError(error)) {
            errorMessage.value =
                error.response?.data?.errors?.text?.[0] ??
                error.response?.data?.errors?.tone?.[0] ??
                error.response?.data?.message ??
                'Something went wrong. Please try again.';
        } else {
            errorMessage.value = 'An unexpected error occurred.';
        }
    } finally {
        isLoading.value = false;
    }
}


const tools = [
    {
        id: 'summarize' as Tool,
        name: 'Summarize Text',
        description: 'Turn lengthy content into concise summaries.',
        icon: '📄',
    },
    {
        id: 'rewrite' as Tool,
        name: 'Rewrite Text',
        description: 'Rewrite your content in a different tone.',
        icon: '✍️',
    },
    {
        id: 'extract' as Tool,
        name: 'Extract Email Data',
        description: 'Extract useful information from emails.',
        icon: '{ }',
    },
];

const activeTool = computed(() =>
    tools.find(tool => tool.id === selectedTool.value)!
);

const inputPlaceholder = computed(() => {
    switch (selectedTool.value) {
        case 'summarize':
            return 'Paste an article, email, document or any lengthy text...';

        case 'rewrite':
            return 'Paste the text you want to rewrite...';

        case 'extract':
            return 'Paste an email containing a name, date and request...';
    }
});

const characterCount = computed(() => inputText.value.length);

function selectTool(tool: Tool) {
    selectedTool.value = tool;
    result.value = '';
    extractedData.value = null;
    errorMessage.value = '';
}
</script>

<template>
    <Head title="TextPilot - AI Text Toolkit" />

    <div class="min-h-screen bg-slate-50 text-slate-900">
        <!-- Header -->
        <header class="border-b border-slate-200 bg-white">
            <div class="mx-auto flex max-w-7xl items-center justify-between px-6 py-4">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-600 text-xl text-white">
                        ✦
                    </div>

                    <div>
                        <h1 class="text-xl font-bold tracking-tight">
                            TextPilot
                        </h1>
                        <p class="text-xs text-slate-500">
                            AI Text Toolkit
                        </p>
                    </div>
                </div>

                <span class="rounded-full bg-indigo-50 px-3 py-1 text-xs font-medium text-indigo-700">
                    AI Workspace
                </span>
            </div>
        </header>

        <main class="mx-auto max-w-7xl px-6 py-12">
            <!-- Introduction -->
            <div class="mb-10">
                <p class="mb-2 text-sm font-semibold text-indigo-600">
                    YOUR AI WRITING ASSISTANT
                </p>

                <h2 class="text-3xl font-bold tracking-tight">
                    What would you like to do today?
                </h2>

                <p class="mt-2 text-slate-500">
                    Choose a tool and let AI help you process your text.
                </p>
            </div>

            <!-- Tool selection -->
            <div class="mb-10 grid gap-5 md:grid-cols-3">
                <button
                    v-for="tool in tools"
                    :key="tool.id"
                    type="button"
                    @click="selectTool(tool.id)"
                    class="rounded-2xl border bg-white p-6 text-left transition hover:border-indigo-300 hover:shadow-md"
                    :class="selectedTool === tool.id
                        ? 'border-indigo-600 ring-2 ring-indigo-100'
                        : 'border-slate-200'"
                >
                    <div class="mb-4 flex items-center justify-between">
                        <span class="text-2xl">{{ tool.icon }}</span>

                        <span
                            v-if="selectedTool === tool.id"
                            class="text-xs font-semibold text-indigo-600"
                        >
                            SELECTED
                        </span>
                    </div>

                    <h3 class="font-semibold">
                        {{ tool.name }}
                    </h3>

                    <p class="mt-2 text-sm leading-6 text-slate-500">
                        {{ tool.description }}
                    </p>
                </button>
            </div>

            <!-- Workspace -->
            <div class="grid gap-6 lg:grid-cols-2">

                <!-- Input section -->
                <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <div class="mb-5">
                        <h3 class="text-lg font-semibold">
                            {{ activeTool.name }}
                        </h3>

                        <p class="mt-1 text-sm text-slate-500">
                            Enter your content below.
                        </p>
                    </div>

                    <!-- Tool-specific options -->
                    <div
                        v-if="selectedTool === 'summarize'"
                        class="mb-5"
                    >
                        <label class="mb-2 block text-sm font-medium">
                            Summary format
                        </label>

                        <select
                            v-model="summaryStyle"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                        >
                            <option value="bullets">Bullet points</option>
                            <option value="short">Short paragraph</option>
                            <option value="detailed">Detailed summary</option>
                        </select>
                    </div>

                    <div
                        v-if="selectedTool === 'rewrite'"
                        class="mb-5"
                    >
                        <label class="mb-2 block text-sm font-medium">
                            Choose tone
                        </label>

                        <select
                            v-model="selectedTone"
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100"
                        >
                            <option value="professional">Professional</option>
                            <option value="friendly">Friendly</option>
                            <option value="formal">Formal</option>
                            <option value="casual">Casual</option>
                            <option value="persuasive">Persuasive</option>
                        </select>
                    </div>

                    <div
                        v-if="selectedTool === 'extract'"
                        class="mb-5 rounded-lg bg-indigo-50 p-4"
                    >
                        <p class="text-sm font-medium text-indigo-900">
                            Expected fields
                        </p>

                        <p class="mt-1 text-sm text-indigo-700">
                            Name, date and request type.
                        </p>
                    </div>

                    <!-- Text input -->
                    <textarea
                        v-model="inputText"
                        :placeholder="inputPlaceholder"
                        rows="11"
                        class="w-full resize-y rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm leading-6 outline-none transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100"
                    ></textarea>

                    <div class="mt-3 flex items-center justify-between">
                        <span class="text-xs text-slate-400">
                            {{ characterCount }} characters
                        </span>

                        <button
                            type="button"
                            @click="inputText = ''"
                            class="text-xs font-medium text-slate-500 hover:text-red-600"
                        >
                            Clear text
                        </button>
                    </div>

                    <button
                        type="button"
                        @click="generate"
                        :disabled="isLoading || !inputText.trim()"
                        class="mt-6 w-full rounded-xl bg-indigo-600 px-5 py-3 font-semibold text-white transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        {{ isLoading ? 'Generating...' : 'Generate' }}
                    </button>

                    <p class="mt-3 text-center text-xs text-slate-400">
                        Your text will be processed securely through our backend.
                    </p>
                </section>

                <!-- Output section -->
                <section class="flex min-h-[450px] flex-col rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    
                    <div v-if="errorMessage" class="text-red-500 mt-4">
                        {{ errorMessage }}
                    </div>
                    
                    <div v-if="result || extractedData" class="border-b border-slate-100 pb-5">
                        <h3 class="text-lg font-semibold">
                            {{
                                selectedTool === 'rewrite'
                                    ? 'Rewritten text'
                                    : selectedTool === 'extract'
                                        ? 'Extracted email data'
                                        : 'Generated summary'
                            }}
                        </h3>

                        <div v-if="selectedTool === 'extract' && extractedData"
                            class="mt-4 grid gap-4 sm:grid-cols-2">

                            <div class="rounded-xl bg-slate-50 p-4">
                                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                                    Name
                                </p>
                                <p class="mt-2 font-semibold text-slate-800">
                                    {{ extractedData.name }}
                                </p>
                            </div>

                            <div class="rounded-xl bg-slate-50 p-4">
                                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                                    Date
                                </p>
                                <p class="mt-2 font-semibold text-slate-800">
                                    {{ extractedData.date }}
                                </p>
                            </div>

                            <div class="rounded-xl bg-slate-50 p-4 sm:col-span-2">
                                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                                    Request Type
                                </p>
                                <p class="mt-2 font-semibold text-slate-800">
                                    {{ extractedData.request_type }}
                                </p>
                            </div>

                        </div>

                        <div
                            v-else-if="result"
                            v-html="renderedResult"
                            class="markdown-content mt-4 text-sm leading-7 text-slate-700"
                        ></div>
                    </div>


                    <div 
                        v-if="!result && !extractedData && !errorMessage" 
                        class="flex flex-1 flex-col items-center justify-center py-12 text-center"
                    >
                        <div class="mb-5 flex h-16 w-16 items-center justify-center rounded-2xl bg-indigo-50 text-3xl">
                            ✦
                        </div>

                        <h4 class="font-semibold text-slate-700">
                            Ready when you are
                        </h4>

                        <p class="mt-2 max-w-xs text-sm leading-6 text-slate-400">
                            Select a tool, enter your text and your AI-generated result will appear here.
                        </p>
                    </div>
                </section>

            </div>
        </main>

        <footer class="border-t border-slate-200 bg-white py-5">
            <p class="text-center text-xs text-slate-400">
                TextPilot · AI-powered text processing
            </p>
        </footer>
    </div>
</template>

<style scoped>
.markdown-content :deep(h1),
.markdown-content :deep(h2),
.markdown-content :deep(h3) {
    font-weight: 700;
    margin-top: 1.25rem;
    margin-bottom: 0.75rem;
    color: #0f172a;
}

.markdown-content :deep(p) {
    margin-bottom: 0.875rem;
}

.markdown-content :deep(ul) {
    list-style-type: disc;
    padding-left: 1.5rem;
    margin-bottom: 1rem;
}

.markdown-content :deep(ol) {
    list-style-type: decimal;
    padding-left: 1.5rem;
    margin-bottom: 1rem;
}

.markdown-content :deep(li) {
    padding-left: 0.25rem;
    margin-bottom: 0.4rem;
}

.markdown-content :deep(strong) {
    font-weight: 700;
    color: #1e293b;
}

.markdown-content :deep(blockquote) {
    border-left: 3px solid #6366f1;
    padding-left: 1rem;
    color: #64748b;
    margin: 1rem 0;
}
</style>
