@props ([
    'categories',
    'categoryLinks',
    'elements',
    'relationshipCandidates',
    'selectedElement',
    'worldSearch',
    'worldMode',
    'worldChartView',
    'worldChartPillar',
    'showWorldElementForm' => false,
])

<div class="space-y-5">
    <div class="surface-card flex flex-col justify-between gap-4 p-4 sm:flex-row sm:items-center">
        <div>
            <h3 class="font-display text-lg font-bold text-slate-900 dark:text-slate-100">World Creation Chart</h3>
            <p class="mt-1 max-w-3xl text-xs leading-relaxed text-slate-500">Use Geography, Population, and History as optional prompts. Categories are a planning taxonomy, not pre-created world entities; saved chart elements and their links are your authored notes.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2" role="group" aria-label="World chart view">
            <button type="button" wire:click="setWorldChartView('grid')" aria-pressed="{{ $worldChartView === 'grid' ? 'true' : 'false' }}" class="rounded-lg px-3 py-1.5 text-xs font-semibold {{ $worldChartView === 'grid' ? 'bg-teal-600 text-white' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300' }}">
                <i class="fa-solid fa-table-cells-large mr-1" aria-hidden="true"></i>
                Grid
            </button>
            <button type="button" wire:click="setWorldChartView('graph')" aria-pressed="{{ $worldChartView === 'graph' ? 'true' : 'false' }}" class="rounded-lg px-3 py-1.5 text-xs font-semibold {{ $worldChartView === 'graph' ? 'bg-teal-600 text-white' : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300' }}">
                <i class="fa-solid fa-diagram-project mr-1" aria-hidden="true"></i>
                Graph
            </button>
        </div>
    </div>

    @if ($worldChartView === 'grid')
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h4 class="font-display text-base font-bold text-slate-900 dark:text-slate-100">Chart elements</h4>
                <p class="text-xs text-slate-500">{{ $elements->count() }} matching {{ \Illuminate\Support\Str::plural('element', $elements->count()) }} · arranged by category and pillar</p>
            </div>
            <p class="text-[11px] text-slate-500">Choose a card to inspect its details and connections.</p>
        </div>
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4 xl:grid-cols-6 2xl:grid-cols-8">
            @forelse ($elements as $element)
                <article class="surface-card flex min-h-36 flex-col gap-3 p-3 {{ $selectedElement?->id === $element->id ? 'ring-2 ring-teal-500' : '' }}">
                    <button type="button" wire:click="selectWorldElement({{ $element->id }})" class="min-w-0 text-left focus-visible:rounded focus-visible:outline-2 focus-visible:outline-teal-600">
                        <span class="block truncate text-[10px] font-semibold tracking-wide text-teal-700 uppercase dark:text-teal-300">{{ $element->category->label }}</span>
                        <span class="mt-1 line-clamp-2 block text-sm font-bold text-slate-900 dark:text-slate-100">{{ $element->name }}</span>
                        @if ($element->description)
                            <span class="mt-1 line-clamp-3 block text-xs leading-relaxed text-slate-500">{{ $element->description }}</span>
                        @endif
                    </button>
                    <div class="mt-auto flex items-center justify-between border-t border-slate-100 pt-2 dark:border-slate-800">
                        <span class="text-[10px] text-slate-400 capitalize">{{ $element->category->pillar }}</span>
                        <div class="flex items-center gap-2">
                            <button type="button" wire:click="editWorldElement({{ $element->id }})" class="text-[11px] font-semibold text-teal-700 hover:underline dark:text-teal-300" aria-label="Edit {{ $element->name }}">Edit</button>
                            <button type="button" wire:click="deleteWorldElement({{ $element->id }})" wire:confirm="Delete {{ $element->name }} and its chart relationships?" class="text-slate-400 hover:text-rose-600" aria-label="Delete {{ $element->name }}">
                                <i class="fa-solid fa-trash-can text-[11px]" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>
                </article>
            @empty
                <div class="surface-card col-span-full p-8 text-center">
                    <p class="text-sm font-semibold text-slate-700 dark:text-slate-200">{{ $worldSearch !== '' || $worldChartPillar !== 'all' ? 'No chart elements match these filters.' : 'No chart elements yet.' }}</p>
                    <p class="mt-1 text-xs text-slate-500">Prompts never create fictional entities on their own. Add only the chart notes you want to develop.</p>
                    @if ($worldSearch === '' && $worldChartPillar === 'all')
                        <button type="button" wire:click="startCreatingWorldElement" class="mt-3 text-xs font-semibold text-teal-700 hover:underline dark:text-teal-300">Add your first element</button>
                    @endif
                </div>
            @endforelse
        </div>
    @else
        <div class="surface-card space-y-4 p-4 sm:p-5">
            <div class="rounded-xl border border-teal-200 bg-teal-50/60 p-4 text-center dark:border-teal-900 dark:bg-teal-950/30">
                <span class="text-[10px] font-bold tracking-widest text-teal-700 uppercase dark:text-teal-300">Root</span>
                <h4 class="font-display mt-1 text-base font-bold text-slate-900 dark:text-slate-100">Creation / Beginning</h4>
                <p class="mt-1 text-xs text-slate-500">A starting prompt that branches into the three world pillars below. It is not a required entity.</p>
                <span class="mt-2 inline-flex rounded-full border border-dashed border-slate-300 px-2 py-1 text-[10px] text-slate-500 dark:border-slate-700">Optional deity prompt: {{ $categories->firstWhere('slug', 'gods_optional')?->label }}</span>
            </div>
            <p class="text-center text-[11px] text-slate-500">The pillar layout remains visible as a map; search and pillar filters narrow the authored chart notes within it.</p>

            <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
                @foreach (['geography' => 'Geography', 'population' => 'Population', 'history' => 'History'] as $pillar => $label)
                    <section class="min-w-0 rounded-xl border border-slate-200 p-3 dark:border-slate-800" aria-label="{{ $label }} pillar">
                        @php
                            $pillarPrompts = $categories->where('pillar', $pillar)->where('branch', '!=', 'pillar');
                        @endphp
                        <div class="mb-3 flex items-center justify-between border-b border-slate-100 pb-2 dark:border-slate-800">
                            <h4 class="font-display text-base font-bold text-slate-900 dark:text-slate-100">{{ $label }}</h4>
                            <span class="text-[10px] text-slate-400">{{ $pillarPrompts->count() }} prompts</span>
                        </div>

                        <div class="space-y-3">
                            @foreach ($pillarPrompts->groupBy('branch') as $branch => $branchCategories)
                                <div>
                                    <h5 class="mb-1.5 text-[10px] font-bold tracking-wide text-slate-400 uppercase">{{ $branch === 'lens' ? 'Historical lenses' : ucfirst($branch) }} branch</h5>
                                    <div class="grid grid-cols-1 gap-2 2xl:grid-cols-2">
                                        @foreach ($branchCategories as $category)
                                            @php
                                                $categoryElements = $elements->where('category_id', $category->id);
                                                $connectedCategories = $categoryLinks->filter(fn ($link) => $link->category_id === $category->id || $link->related_category_id === $category->id);
                                            @endphp
                                            <article class="rounded-lg border border-slate-200 bg-white/70 p-2.5 dark:border-slate-800 dark:bg-slate-900/50">
                                                <div class="flex items-start justify-between gap-2">
                                                    <h6 class="text-xs font-bold text-slate-800 dark:text-slate-200">{{ $category->label }}</h6>
                                                    @if ($category->slug === 'gods_optional')
                                                        <span class="shrink-0 rounded bg-slate-100 px-1.5 py-0.5 text-[9px] text-slate-500 dark:bg-slate-800">Optional</span>
                                                    @endif
                                                </div>

                                                @if ($categoryElements->isNotEmpty())
                                                    <div class="mt-2 space-y-2">
                                                        @foreach ($categoryElements as $element)
                                                            <button type="button" wire:click="selectWorldElement({{ $element->id }})" aria-label="Inspect {{ $element->name }}" class="block w-full truncate rounded-md bg-teal-50 px-2 py-1.5 text-left text-[11px] font-semibold text-teal-800 hover:bg-teal-100 dark:bg-teal-950/50 dark:text-teal-200 dark:hover:bg-teal-900/60">{{ $element->name }}</button>
                                                            @if ($worldChartView === 'graph')
                                                                @foreach ($element->relationships as $relationship)
                                                                    <button type="button" wire:click="selectWorldElement({{ $relationship->relatedElement->id }})" aria-label="{{ $relationship->style === 'dashed' ? 'Secondary connection to' : 'Primary connection to' }} {{ $relationship->relatedElement->name }}" class="ml-2 flex max-w-[calc(100%-0.5rem)] items-center gap-2 truncate rounded-md border-l-4 bg-slate-50 px-2 py-1 text-left text-[10px] text-slate-600 dark:bg-slate-800/70 dark:text-slate-300 {{ $relationship->style === 'dashed' ? 'border-dashed border-slate-400' : 'border-solid border-teal-500' }}" title="{{ ucfirst($relationship->style) }} relationship to {{ $relationship->relatedElement->name }}">
                                                                        <i class="fa-solid fa-arrows-left-right shrink-0 text-[9px]" aria-hidden="true"></i>
                                                                        <span class="min-w-0 flex-1 truncate">{{ $relationship->relatedElement->name }}</span>
                                                                        <span class="shrink-0 text-[9px]">{{ $relationship->style === 'dashed' ? 'Secondary' : 'Primary' }}</span>
                                                                    </button>
                                                                @endforeach
                                                                @foreach ($element->relatedRelationships as $relationship)
                                                                    <button type="button" wire:click="selectWorldElement({{ $relationship->element->id }})" aria-label="{{ $relationship->style === 'dashed' ? 'Secondary connection to' : 'Primary connection to' }} {{ $relationship->element->name }}" class="ml-2 flex max-w-[calc(100%-0.5rem)] items-center gap-2 truncate rounded-md border-l-4 bg-slate-50 px-2 py-1 text-left text-[10px] text-slate-600 dark:bg-slate-800/70 dark:text-slate-300 {{ $relationship->style === 'dashed' ? 'border-dashed border-slate-400' : 'border-solid border-teal-500' }}" title="{{ ucfirst($relationship->style) }} relationship to {{ $relationship->element->name }}">
                                                                        <i class="fa-solid fa-arrows-left-right shrink-0 text-[9px]" aria-hidden="true"></i>
                                                                        <span class="min-w-0 flex-1 truncate">{{ $relationship->element->name }}</span>
                                                                        <span class="shrink-0 text-[9px]">{{ $relationship->style === 'dashed' ? 'Secondary' : 'Primary' }}</span>
                                                                    </button>
                                                                @endforeach
                                                            @endif
                                                        @endforeach
                                                    </div>
                                                @endif

                                                @if ($categoryElements->isEmpty() && $worldSearch === '' && ($worldChartPillar === 'all' || $worldChartPillar === $pillar))
                                                    <p class="mt-2 text-[10px] text-slate-400">No authored chart notes in this prompt yet.</p>
                                                @endif

                                                @if ($connectedCategories->isNotEmpty())
                                                    <div class="mt-2 flex flex-wrap gap-1">
                                                        @foreach ($connectedCategories as $link)
                                                            @php $connectedCategory = $link->category_id === $category->id ? $link->relatedCategory : $link->category; @endphp
                                                            <span class="rounded border px-1.5 py-0.5 text-[9px] text-slate-500 {{ $link->style === 'dashed' ? 'border-dashed' : 'border-solid' }}" title="{{ ucfirst($link->style) }} category connection">{{ $connectedCategory->label }}</span>
                                                        @endforeach
                                                    </div>
                                                @endif
                                            </article>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endforeach
            </div>

            <div class="flex flex-wrap items-center gap-4 border-t border-slate-100 pt-3 text-[10px] text-slate-500 dark:border-slate-800">
                <span class="inline-flex items-center gap-1.5">
                    <span class="h-0.5 w-5 bg-teal-600"></span>
                    Primary/direct
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="w-5 border-t border-dashed border-slate-500"></span>
                    Secondary/cross-pillar
                </span>
                <span>Category links are chart prompts; element links are your saved world relationships.</span>
            </div>
        </div>
    @endif

    @if ($selectedElement)
        <section class="surface-card space-y-4 p-4 sm:p-5" aria-labelledby="selected-world-element-title">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="text-[10px] font-semibold tracking-wide text-teal-700 uppercase dark:text-teal-300">{{ $selectedElement->category->pillar }} / {{ $selectedElement->category->label }}</p>
                    <h4 id="selected-world-element-title" class="font-display mt-1 text-lg font-bold text-slate-900 dark:text-slate-100">{{ $selectedElement->name }}</h4>
                    <p class="mt-1 text-xs leading-relaxed whitespace-pre-line text-slate-600 dark:text-slate-300">{{ $selectedElement->description ?: 'No notes added yet.' }}</p>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" wire:click="editWorldElement({{ $selectedElement->id }})" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">Edit details</button>
                    <button type="button" wire:click="deleteWorldElement({{ $selectedElement->id }})" wire:confirm="Delete {{ $selectedElement->name }} and its chart relationships?" class="rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-semibold text-rose-600 hover:bg-rose-50 dark:border-rose-900 dark:text-rose-400">Delete</button>
                </div>
            </div>

            @if ($showWorldElementForm)
                <div class="grid grid-cols-1 gap-3 border-t border-slate-100 pt-4 sm:grid-cols-2 dark:border-slate-800">
                    <div>
                        <label for="world-element-category" class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-300">Chart category</label>
                        <select id="world-element-category" wire:model="worldElementCategoryId" class="field-input text-sm">
                            <option value="">Choose a prompt</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}">{{ ucfirst($category->pillar) }} — {{ $category->label }}</option>
                            @endforeach
                        </select>
                        @error ('worldElementCategoryId')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="world-element-name" class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-300">Element name</label>
                        <input id="world-element-name" type="text" wire:model="worldElementName" class="field-input text-sm" maxlength="255" />
                        @error ('worldElementName')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label for="world-element-description" class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-300">Notes and details</label>
                        <textarea id="world-element-description" wire:model="worldElementDescription" rows="3" class="field-input text-sm"></textarea>
                    </div>
                    <div class="flex flex-wrap justify-end gap-2 sm:col-span-2">
                        <button type="button" wire:click="$set('showWorldElementForm', false)" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 dark:border-slate-700 dark:text-slate-300">Cancel</button>
                        <x-atoms.button type="button" wire:click="saveWorldElement" variant="primary" icon="fa-floppy-disk">Save Element</x-atoms.button>
                    </div>
                </div>
            @endif

            <div class="border-t border-slate-100 pt-4 dark:border-slate-800">
                <h5 class="text-xs font-bold text-slate-700 dark:text-slate-200">Related worldbuilding elements</h5>
                <div class="mt-2 flex flex-wrap gap-2">
                    @foreach ($selectedElement->relationships as $relationship)
                        <div class="inline-flex items-center gap-1 rounded-lg border px-2 py-1 text-xs {{ $relationship->style === 'dashed' ? 'border-dashed border-slate-400' : 'border-solid border-teal-500' }}">
                            <button type="button" wire:click="selectWorldElement({{ $relationship->relatedElement->id }})" class="font-medium text-teal-700 hover:underline dark:text-teal-300">{{ $relationship->relatedElement->name }}</button>
                            <span class="text-[9px] text-slate-400">{{ $relationship->style }}</span>
                            <button type="button" wire:click="deleteWorldRelationship({{ $relationship->id }})" aria-label="Remove relationship to {{ $relationship->relatedElement->name }}" class="ml-1 text-slate-400 hover:text-rose-600"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
                        </div>
                    @endforeach
                    @foreach ($selectedElement->relatedRelationships as $relationship)
                        <div class="inline-flex items-center gap-1 rounded-lg border px-2 py-1 text-xs {{ $relationship->style === 'dashed' ? 'border-dashed border-slate-400' : 'border-solid border-teal-500' }}">
                            <button type="button" wire:click="selectWorldElement({{ $relationship->element->id }})" class="font-medium text-teal-700 hover:underline dark:text-teal-300">{{ $relationship->element->name }}</button>
                            <span class="text-[9px] text-slate-400">{{ $relationship->style }}</span>
                            <button type="button" wire:click="deleteWorldRelationship({{ $relationship->id }})" aria-label="Remove relationship to {{ $relationship->element->name }}" class="ml-1 text-slate-400 hover:text-rose-600"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
                        </div>
                    @endforeach
                    @if ($selectedElement->relationships->isEmpty() && $selectedElement->relatedRelationships->isEmpty())
                        <p class="text-xs text-slate-500">No relationships recorded.</p>
                    @endif
                </div>
                <div class="mt-3 grid grid-cols-1 gap-2 sm:grid-cols-[minmax(0,1fr)_auto_auto]">
                    <label class="sr-only" for="world-related-element">Related element</label>
                    <select id="world-related-element" wire:model="worldRelatedElementId" class="field-input text-xs">
                        <option value="">Choose an element to connect</option>
                        @foreach ($relationshipCandidates->where('id', '!=', $selectedElement->id) as $candidate)
                            <option value="{{ $candidate->id }}">{{ $candidate->name }} — {{ $candidate->category->label }}</option>
                        @endforeach
                    </select>
                    <label class="sr-only" for="world-relationship-style">Relationship style</label>
                    <select id="world-relationship-style" wire:model="worldRelationshipStyle" class="field-input text-xs">
                        <option value="solid">Solid — primary</option>
                        <option value="dashed">Dashed — secondary</option>
                    </select>
                    <x-atoms.button type="button" wire:click="connectWorldElements" variant="secondary" icon="fa-link">Connect</x-atoms.button>
                    @error ('worldRelatedElementId')
                        <p class="text-xs text-rose-600 sm:col-span-3">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </section>
    @elseif ($showWorldElementForm)
        <section class="surface-card space-y-3 p-4 sm:p-5" aria-labelledby="new-world-element-title">
            <h4 id="new-world-element-title" class="font-display text-base font-bold">New chart element</h4>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label for="world-element-category" class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-300">Chart category</label>
                    <select id="world-element-category" wire:model="worldElementCategoryId" class="field-input text-sm">
                        <option value="">Choose a prompt</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}">{{ ucfirst($category->pillar) }} — {{ $category->label }}</option>
                        @endforeach
                    </select>
                    @error ('worldElementCategoryId')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="world-element-name" class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-300">Element name</label>
                    <input id="world-element-name" type="text" wire:model="worldElementName" class="field-input text-sm" maxlength="255" />
                    @error ('worldElementName')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
                <div class="sm:col-span-2">
                    <label for="world-element-description" class="mb-1 block text-xs font-semibold text-slate-600 dark:text-slate-300">Notes and details</label>
                    <textarea id="world-element-description" wire:model="worldElementDescription" rows="3" class="field-input text-sm"></textarea>
                </div>
                <div class="flex justify-end gap-2 sm:col-span-2">
                    <button type="button" wire:click="$set('showWorldElementForm', false)" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 dark:border-slate-700 dark:text-slate-300">Cancel</button>
                    <x-atoms.button type="button" wire:click="saveWorldElement" variant="primary" icon="fa-floppy-disk">Save Element</x-atoms.button>
                </div>
            </div>
        </section>
    @endif
</div>
