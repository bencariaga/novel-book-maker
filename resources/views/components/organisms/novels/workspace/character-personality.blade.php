@props ([
    'selectedCharacter',
    'personalityTraits',
    'personalityFramework',
    'charPersonalityOverview',
])

@php
    $mbtiPreferences = [
        $personalityFramework['mbti_energy'] ?? '',
        $personalityFramework['mbti_information'] ?? '',
        $personalityFramework['mbti_decision'] ?? '',
        $personalityFramework['mbti_lifestyle'] ?? '',
    ];
    $mbtiType = collect($mbtiPreferences)->every(fn ($preference) => $preference !== '')
        ? implode('', $mbtiPreferences)
        : 'Incomplete';
    $mbtiPreferenceCount = collect($mbtiPreferences)->filter(fn ($preference) => $preference !== '')->count();
    $enneagramTypes = [
        1 => 'Reformer', 2 => 'Helper', 3 => 'Achiever', 4 => 'Individualist', 5 => 'Investigator',
        6 => 'Loyalist', 7 => 'Enthusiast', 8 => 'Challenger', 9 => 'Peacemaker',
    ];
    $enneagramType = $personalityFramework['enneagram_type'] ?? null;
    $bigFiveDimensions = [
        ['name' => 'Openness', 'score' => 'big_five_openness', 'notes' => 'big_five_openness_notes', 'description' => 'Creativity, curiosity, imagination, and exploration.'],
        ['name' => 'Conscientiousness', 'score' => 'big_five_conscientiousness', 'notes' => 'big_five_conscientiousness_notes', 'description' => 'Organization, discipline, responsibility, and self-control.'],
        ['name' => 'Extraversion', 'score' => 'big_five_extraversion', 'notes' => 'big_five_extraversion_notes', 'description' => 'Sociability, assertiveness, energy, and enthusiasm.'],
        ['name' => 'Agreeableness', 'score' => 'big_five_agreeableness', 'notes' => 'big_five_agreeableness_notes', 'description' => 'Cooperation, compassion, trust, and consideration.'],
        ['name' => 'Neuroticism', 'score' => 'big_five_neuroticism', 'notes' => 'big_five_neuroticism_notes', 'description' => 'Emotional sensitivity, anxiety, and vulnerability to stress.'],
    ];
    $bigFiveRatedCount = collect($bigFiveDimensions)->filter(fn ($dimension) => ($personalityFramework[$dimension['score']] ?? null) !== null && ($personalityFramework[$dimension['score']] ?? null) !== '')->count();
    $tkiModes = [
        ['name' => 'Competing', 'score' => 'tki_competing', 'description' => 'Assertive and less cooperative; pursuing one’s own position.'],
        ['name' => 'Collaborating', 'score' => 'tki_collaborating', 'description' => 'Assertive and cooperative; working toward a shared solution.'],
        ['name' => 'Compromising', 'score' => 'tki_compromising', 'description' => 'Seeking a mutually acceptable middle ground.'],
        ['name' => 'Avoiding', 'score' => 'tki_avoiding', 'description' => 'Neither immediately pursuing one’s own concern nor the other’s.'],
        ['name' => 'Accommodating', 'score' => 'tki_accommodating', 'description' => 'Cooperative and less assertive; prioritizing the other concern.'],
    ];
    $tkiRatedCount = collect($tkiModes)->filter(fn ($mode) => ($personalityFramework[$mode['score']] ?? null) !== null && ($personalityFramework[$mode['score']] ?? null) !== '')->count();
    $selectedTraitCount = $selectedCharacter->traits->count();
    $traitCategories = [
        'positive' => 'Positive',
        'negative' => 'Negative',
        'neutral' => 'Neutral / context-dependent',
        'emotional' => 'Emotional',
        'intellectual' => 'Intellectual',
        'social' => 'Social',
        'moral' => 'Moral',
        'behavioral' => 'Behavioral',
    ];
@endphp

<div class="space-y-5">
    <section class="surface-card space-y-3 border-l-4 border-teal-500 p-4 sm:p-5" aria-labelledby="personality-development-title">
        <div>
            <p class="text-[10px] font-bold tracking-widest text-teal-700 uppercase dark:text-teal-300">Character profile</p>
            <h3 id="personality-development-title" class="font-display mt-1 text-xl font-bold text-slate-900 dark:text-slate-100">{{ $selectedCharacter->name }}’s personality workspace</h3>
            <p class="mt-1 text-xs leading-relaxed text-slate-500">Build an author-directed profile from independent frameworks, intended development, and scene-grounded traits. Leave any framework unfinished or unassigned.</p>
        </div>
        <div class="grid grid-cols-2 gap-2 xl:grid-cols-4">
            <article class="rounded-lg border border-slate-200 bg-slate-50/70 p-3 dark:border-slate-800 dark:bg-slate-900/50">
                <p class="text-[10px] font-bold tracking-wide text-slate-500 uppercase">MBTI preferences</p>
                <p class="mt-1 font-mono text-lg font-bold text-teal-700 dark:text-teal-300">{{ $mbtiType }}</p>
                <p class="text-[10px] text-slate-500">{{ $mbtiPreferenceCount }} of 4 selected</p>
            </article>
            <article class="rounded-lg border border-slate-200 bg-slate-50/70 p-3 dark:border-slate-800 dark:bg-slate-900/50">
                <p class="text-[10px] font-bold tracking-wide text-slate-500 uppercase">Enneagram</p>
                <p class="mt-1 text-sm font-bold text-slate-800 dark:text-slate-200">{{ $enneagramType ? 'Type ' . $enneagramType . ' · ' . $enneagramTypes[$enneagramType] : 'Unassigned' }}</p>
                <p class="text-[10px] text-slate-500">{{ !empty($personalityFramework['enneagram_wing']) ? 'Wing ' . $personalityFramework['enneagram_wing'] : 'Optional wing' }}</p>
            </article>
            <article class="rounded-lg border border-slate-200 bg-slate-50/70 p-3 dark:border-slate-800 dark:bg-slate-900/50">
                <p class="text-[10px] font-bold tracking-wide text-slate-500 uppercase">Big Five / OCEAN</p>
                <p class="mt-1 text-sm font-bold text-slate-800 dark:text-slate-200">{{ $bigFiveRatedCount }} of 5 rated</p>
                <p class="text-[10px] text-slate-500">Optional author-assigned scores</p>
            </article>
            <article class="rounded-lg border border-slate-200 bg-slate-50/70 p-3 dark:border-slate-800 dark:bg-slate-900/50">
                <p class="text-[10px] font-bold tracking-wide text-slate-500 uppercase">Thomas–Kilmann modes</p>
                <p class="mt-1 text-sm font-bold text-slate-800 dark:text-slate-200">{{ $tkiRatedCount }} of 5 rated</p>
                <p class="text-[10px] text-slate-500">{{ $selectedTraitCount }} selected {{ \Illuminate\Support\Str::plural('trait', $selectedTraitCount) }}</p>
            </article>
        </div>
    </section>

    <div class="rounded-lg bg-teal-50/70 p-3 text-xs leading-relaxed text-teal-900 dark:bg-teal-950/30 dark:text-teal-200">
        <i class="fa-solid fa-brain mr-1.5" aria-hidden="true"></i>
        Capture how {{ $selectedCharacter->name }} thinks, acts under pressure, and presents to the world. These are author-created characterization notes, not clinical or validated assessment results.
    </div>

    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
        <div class="space-y-1">
            <label for="personality-overview" class="text-xs font-semibold text-slate-700 dark:text-slate-300">Personality Overview</label>
            <textarea id="personality-overview" wire:model.defer="charPersonalityOverview" rows="3" class="field-input text-sm" placeholder="General temperament, behavioral tendencies, social posture..."></textarea>
        </div>
        <div class="space-y-1">
            <label for="personality-temperament" class="text-xs font-semibold text-slate-700 dark:text-slate-300">Temperament & Emotional Patterns</label>
            <textarea id="personality-temperament" wire:model.defer="charPersonalityTemperament" rows="3" class="field-input text-sm" placeholder="How do they react to fear, anger, betrayal, or victory?"></textarea>
        </div>
        <div class="space-y-1">
            <label for="personality-mannerisms" class="text-xs font-semibold text-slate-700 dark:text-slate-300">Mannerisms & Speech Habits</label>
            <textarea id="personality-mannerisms" wire:model.defer="charPersonalityMannerisms" rows="3" class="field-input text-sm" placeholder="Physical ticks, cadence of speech, recurring phrases, gestures..."></textarea>
        </div>
    </div>

    <div class="space-y-3">
        <h4 class="font-display text-lg font-bold text-slate-900 dark:text-slate-100">Personality Classification Method</h4>
        <p class="text-xs leading-relaxed text-slate-500">Use any combination of frameworks—or none. The frameworks offer different lenses and should not be treated as interchangeable tests.</p>

        <details id="personality-mbti" open class="surface-card p-4">
            <summary class="cursor-pointer font-semibold text-slate-800 dark:text-slate-200">
                MBTI preferences
                <span class="ml-2 font-mono text-teal-700 dark:text-teal-300">{{ $mbtiType }}</span>
            </summary>
            <p class="mt-2 text-xs text-slate-500">A popular characterization vocabulary; its categorical theory has received scientific criticism. Select each preference independently. The four-letter type below is derived, never separately entered.</p>
            <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ([
                    ['field' => 'mbti_energy', 'label' => 'Energy orientation', 'description' => 'Where they tend to direct attention and restore energy.', 'left' => 'Extraversion (E)', 'right' => 'Introversion (I)', 'leftValue' => 'E', 'rightValue' => 'I'],
                    ['field' => 'mbti_information', 'label' => 'Information processing', 'description' => 'Concrete observations or patterns and possibilities.', 'left' => 'Sensing (S)', 'right' => 'Intuition (N)', 'leftValue' => 'S', 'rightValue' => 'N'],
                    ['field' => 'mbti_decision', 'label' => 'Decision-making', 'description' => 'Impersonal consistency or values and people impact.', 'left' => 'Thinking (T)', 'right' => 'Feeling (F)', 'leftValue' => 'T', 'rightValue' => 'F'],
                    ['field' => 'mbti_lifestyle', 'label' => 'Lifestyle orientation', 'description' => 'Preference for structure or keeping options open.', 'left' => 'Judging (J)', 'right' => 'Perceiving (P)', 'leftValue' => 'J', 'rightValue' => 'P'],
                ] as $dimension)
                    <div class="space-y-1">
                        <label for="{{ $dimension['field'] }}" class="text-xs font-semibold text-slate-700 dark:text-slate-300">{{ $dimension['label'] }}</label>
                        <p class="text-[10px] leading-relaxed text-slate-500">{{ $dimension['description'] }}</p>
                        <select id="{{ $dimension['field'] }}" wire:model.defer="personalityFramework.{{ $dimension['field'] }}" class="field-input text-xs">
                            <option value="">Unassigned</option>
                            <option value="{{ $dimension['leftValue'] }}">{{ $dimension['left'] }}</option>
                            <option value="{{ $dimension['rightValue'] }}">{{ $dimension['right'] }}</option>
                        </select>
                    </div>
                @endforeach
            </div>
            <div class="mt-3 space-y-1">
                <label for="mbti-notes" class="text-xs font-semibold text-slate-700 dark:text-slate-300">Interpretation and behavioral evidence</label>
                <textarea id="mbti-notes" wire:model.defer="personalityFramework.mbti_notes" rows="2" class="field-input text-sm" placeholder="What scenes or choices support your interpretation?"></textarea>
            </div>
        </details>

        <details id="personality-enneagram" class="surface-card p-4">
            <summary class="cursor-pointer font-semibold text-slate-800 dark:text-slate-200">Enneagram motivations</summary>
            <p class="mt-2 text-xs text-slate-500">A literary motivation lens. Empirical support for the complete nine-type model and secondary concepts such as wings is mixed; a wing is optional.</p>
            <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label for="enneagram-type" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Core type</label>
                    <select id="enneagram-type" wire:model.defer="personalityFramework.enneagram_type" class="field-input text-sm">
                        <option value="">Unassigned</option>
                        @foreach ($enneagramTypes as $type => $name)
                            <option value="{{ $type }}">Type {{ $type }} — {{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="enneagram-wing" class="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">Optional wing</label>
                    <select id="enneagram-wing" wire:model.defer="personalityFramework.enneagram_wing" class="field-input text-sm">
                        <option value="">No wing assigned</option>
                        @foreach ($enneagramTypes as $type => $name)
                            <option value="{{ $type }}">Type {{ $type }} — {{ $name }}</option>
                        @endforeach
                    </select>
                    @error ('personalityFramework.enneagram_wing')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>
            <div class="mt-3 grid grid-cols-1 gap-3 md:grid-cols-2">
                @foreach ([
                    ['field' => 'enneagram_motivations', 'label' => 'Core motivations'],
                    ['field' => 'enneagram_fears', 'label' => 'Core fears'],
                    ['field' => 'enneagram_desires', 'label' => 'Core desires'],
                    ['field' => 'enneagram_tendencies', 'label' => 'Behavioral tendencies'],
                ] as $field)
                    <div class="space-y-1">
                        <label for="{{ $field['field'] }}" class="text-xs font-semibold text-slate-700 dark:text-slate-300">{{ $field['label'] }}</label>
                        <textarea id="{{ $field['field'] }}" wire:model.defer="personalityFramework.{{ $field['field'] }}" rows="2" class="field-input text-sm"></textarea>
                    </div>
                @endforeach
            </div>
            <div class="mt-3 space-y-1">
                <label for="enneagram-notes" class="text-xs font-semibold text-slate-700 dark:text-slate-300">Author interpretation and evidence</label>
                <textarea id="enneagram-notes" wire:model.defer="personalityFramework.enneagram_notes" rows="2" class="field-input text-sm"></textarea>
            </div>
        </details>

        <details id="personality-big-five" class="surface-card p-4">
            <summary class="cursor-pointer font-semibold text-slate-800 dark:text-slate-200">Big Five (OCEAN) dimensions</summary>
            <p class="mt-2 text-xs text-slate-500">A well-established dimensional framework. Optional scores are your characterization estimates, not measured or clinical results.</p>
            <div class="mt-4 grid grid-cols-1 gap-3 xl:grid-cols-2">
                @foreach ($bigFiveDimensions as $dimension)
                    @php $score = $personalityFramework[$dimension['score']] ?? null; @endphp
                    <div class="rounded-lg border border-slate-200 p-3 dark:border-slate-800">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <label for="{{ $dimension['score'] }}" class="text-xs font-bold text-slate-800 dark:text-slate-200">{{ $dimension['name'] }}</label>
                                <p class="mt-0.5 text-[11px] leading-relaxed text-slate-500">{{ $dimension['description'] }}</p>
                            </div>
                            <span class="shrink-0 rounded bg-slate-100 px-2 py-1 text-[10px] font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                {{ $score === null || $score === '' ? 'Not rated' : $score . ' / 100' }}
                                @if ($score !== null && $score !== '')
                                    <span class="block text-center font-normal">{{ $score < 20 ? 'Very low' : ($score < 40 ? 'Low' : ($score <= 60 ? 'Balanced' : ($score <= 80 ? 'High' : 'Very high'))) }}</span>
                                @endif
                            </span>
                        </div>
                        <input id="{{ $dimension['score'] }}" type="range" min="0" max="100" step="1" value="{{ $score ?? 50 }}" wire:model.live.debounce.150ms="personalityFramework.{{ $dimension['score'] }}" class="mt-3 w-full accent-teal-600" aria-label="{{ $dimension['name'] }} author-assigned score from 0 to 100" aria-valuetext="{{ $score === null || $score === '' ? 'Not rated; slider thumb starts centered' : $score . ' out of 100' }}" />
                        <div class="mt-1 flex justify-between text-[10px] text-slate-400">
                            <span>0</span>
                            <span>100</span>
                        </div>
                        <button type="button" wire:click="$set('personalityFramework.{{ $dimension['score'] }}', null)" class="mt-1 text-[10px] font-semibold text-teal-700 hover:underline dark:text-teal-300">Clear score</button>
                        <label for="{{ $dimension['notes'] }}" class="mt-2 block text-[11px] font-medium text-slate-600 dark:text-slate-300">Optional explanation</label>
                        <textarea id="{{ $dimension['notes'] }}" wire:model.defer="personalityFramework.{{ $dimension['notes'] }}" rows="2" class="field-input mt-1 text-xs" placeholder="What behavior supports this estimate?"></textarea>
                    </div>
                @endforeach
            </div>
            <div class="mt-3 space-y-1">
                <label for="big-five-notes" class="text-xs font-semibold text-slate-700 dark:text-slate-300">Framework notes</label>
                <textarea id="big-five-notes" wire:model.defer="personalityFramework.big_five_notes" rows="2" class="field-input text-sm" placeholder="How do the dimensions combine for this character?"></textarea>
            </div>
        </details>

        <details id="personality-tki" class="surface-card p-4">
            <summary class="cursor-pointer font-semibold text-slate-800 dark:text-slate-200">Thomas–Kilmann conflict modes</summary>
            <p class="mt-2 text-xs text-slate-500">TKI describes conflict-management approaches, not a comprehensive personality type. Tendencies can vary by situation. Assertiveness and cooperativeness are separate author-assigned dimensions.</p>
            <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                @foreach ([
                    ['field' => 'tki_assertiveness', 'label' => 'Assertiveness'],
                    ['field' => 'tki_cooperativeness', 'label' => 'Cooperativeness'],
                ] as $dimension)
                    @php $score = $personalityFramework[$dimension['field']] ?? null; @endphp
                    <div class="rounded-lg border border-slate-200 p-3 dark:border-slate-800">
                        <div class="flex items-center justify-between gap-2">
                            <label for="{{ $dimension['field'] }}" class="text-xs font-semibold text-slate-700 dark:text-slate-300">{{ $dimension['label'] }}</label>
                            <span class="text-[10px] text-slate-500">{{ $score === null || $score === '' ? 'Not rated' : $score . ' / 100' }}</span>
                        </div>
                        <input id="{{ $dimension['field'] }}" type="range" min="0" max="100" step="1" value="{{ $score ?? 50 }}" wire:model.live.debounce.150ms="personalityFramework.{{ $dimension['field'] }}" class="mt-2 w-full accent-teal-600" aria-label="{{ $dimension['label'] }} author-assigned score from 0 to 100" aria-valuetext="{{ $score === null || $score === '' ? 'Not rated; slider thumb starts centered' : $score . ' out of 100' }}" />
                        <button type="button" wire:click="$set('personalityFramework.{{ $dimension['field'] }}', null)" class="mt-1 text-[10px] font-semibold text-teal-700 hover:underline dark:text-teal-300">Clear score</button>
                    </div>
                @endforeach
            </div>
            <div class="mt-3 grid grid-cols-1 gap-3 md:grid-cols-2">
                @foreach ($tkiModes as $mode)
                    @php $score = $personalityFramework[$mode['score']] ?? null; @endphp
                    <div class="rounded-lg border border-slate-200 p-3 dark:border-slate-800">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <label for="{{ $mode['score'] }}" class="text-xs font-bold text-slate-800 dark:text-slate-200">{{ $mode['name'] }}</label>
                                <p class="mt-0.5 text-[11px] leading-relaxed text-slate-500">{{ $mode['description'] }}</p>
                            </div>
                            <span class="shrink-0 text-[10px] text-slate-500">{{ $score === null || $score === '' ? 'Not rated' : $score . ' / 100' }}</span>
                        </div>
                        <input id="{{ $mode['score'] }}" type="range" min="0" max="100" step="1" value="{{ $score ?? 50 }}" wire:model.live.debounce.150ms="personalityFramework.{{ $mode['score'] }}" class="mt-2 w-full accent-teal-600" aria-label="{{ $mode['name'] }} author-assigned tendency score from 0 to 100" aria-valuetext="{{ $score === null || $score === '' ? 'Not rated; slider thumb starts centered' : $score . ' out of 100' }}" />
                        <button type="button" wire:click="$set('personalityFramework.{{ $mode['score'] }}', null)" class="mt-1 text-[10px] font-semibold text-teal-700 hover:underline dark:text-teal-300">Clear score</button>
                    </div>
                @endforeach
            </div>
            <div class="mt-3 grid grid-cols-1 gap-3 md:grid-cols-2">
                <div class="space-y-1">
                    <label for="tki-examples" class="text-xs font-semibold text-slate-700 dark:text-slate-300">Supporting behavioral examples</label>
                    <textarea id="tki-examples" wire:model.defer="personalityFramework.tki_examples" rows="3" class="field-input text-sm" placeholder="How do their responses change with stakes, power, or trust?"></textarea>
                </div>
                <div class="space-y-1">
                    <label for="tki-notes" class="text-xs font-semibold text-slate-700 dark:text-slate-300">Author notes</label>
                    <textarea id="tki-notes" wire:model.defer="personalityFramework.tki_notes" rows="3" class="field-input text-sm"></textarea>
                </div>
            </div>
        </details>
    </div>

    <section class="space-y-3" aria-labelledby="expected-personality-title">
        <div>
            <h4 id="expected-personality-title" class="font-display text-lg font-bold text-slate-900 dark:text-slate-100">Expected Personality</h4>
            <p class="mt-1 text-xs text-slate-500">Your intended or anticipated characterization. Compare this with the documented profile below; changes remain author-directed and are not inferred from story progression.</p>
        </div>
        <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
            @foreach ([
                ['field' => 'expected_tendencies', 'label' => 'Expected behavioral tendencies'],
                ['field' => 'expected_strengths', 'label' => 'Intended strengths'],
                ['field' => 'expected_weaknesses', 'label' => 'Potential weaknesses'],
                ['field' => 'expected_development', 'label' => 'Desired character development'],
                ['field' => 'expected_changes', 'label' => 'Anticipated personality changes'],
                ['field' => 'expected_notes', 'label' => 'Supporting notes'],
            ] as $field)
                <div class="space-y-1">
                    <label for="{{ $field['field'] }}" class="text-xs font-semibold text-slate-700 dark:text-slate-300">{{ $field['label'] }}</label>
                    <textarea id="{{ $field['field'] }}" wire:model.defer="personalityFramework.{{ $field['field'] }}" rows="2" class="field-input text-sm"></textarea>
                </div>
            @endforeach
        </div>
        <div class="rounded-lg border border-slate-200 bg-slate-50/70 p-3 text-xs dark:border-slate-800 dark:bg-slate-900/50">
            <h5 class="font-semibold text-slate-700 dark:text-slate-200">Currently documented profile — for comparison</h5>
            <p class="mt-1 whitespace-pre-line text-slate-500">{{ $charPersonalityOverview ?: 'No personality overview documented.' }}</p>
            @if ($selectedCharacter->traits->isNotEmpty())
                <p class="mt-2 text-slate-500">Selected traits: {{ $selectedCharacter->traits->map(fn ($trait) => $trait->personalityTrait?->name)->filter()->join(', ') }}</p>
            @endif
        </div>
    </section>

    <section class="space-y-3 border-t border-slate-200 pt-4 dark:border-slate-800" aria-labelledby="personality-trait-palette-title">
        <div>
            <h4 id="personality-trait-palette-title" class="font-display text-lg font-bold text-slate-900 dark:text-slate-100">Personality Trait Palette</h4>
            <p class="mt-1 text-xs text-slate-500">Browse the shared adjective vocabulary, add descriptors to {{ $selectedCharacter->name }}, and capture the context in which each trait appears.</p>
        </div>

        <div class="rounded-xl border border-dashed border-teal-300 bg-teal-50/40 p-3 dark:border-teal-900 dark:bg-teal-950/20" @dragover.prevent @drop.prevent="Number.isInteger(Number($event.dataTransfer.getData('text/plain'))) && Number($event.dataTransfer.getData('text/plain')) > 0 && $wire.addPersonalityTrait(Number($event.dataTransfer.getData('text/plain')))">
            <h5 class="text-xs font-bold text-slate-700 dark:text-slate-200">
                Selected traits
                <span class="font-normal text-slate-500">(drop a word here or use the add buttons)</span>
            </h5>
            <div class="mt-2 grid grid-cols-1 gap-2 md:grid-cols-2">
                @forelse ($selectedCharacter->traits as $assignment)
                    <div wire:key="selected-personality-trait-{{ $assignment->id }}" class="rounded-lg border border-slate-200 bg-white p-3 dark:border-slate-800 dark:bg-slate-900">
                        <div class="flex items-start justify-between gap-2">
                            <span class="rounded-full bg-teal-50 px-2 py-1 text-xs font-semibold text-teal-800 dark:bg-teal-950/50 dark:text-teal-200">{{ $assignment->personalityTrait?->name }}</span>
                            <button type="button" wire:click="removePersonalityTrait({{ $assignment->id }})" class="text-[11px] font-semibold text-rose-600 hover:underline" aria-label="Remove {{ $assignment->personalityTrait?->name }}">Remove</button>
                        </div>
                        <div class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-[auto_minmax(0,1fr)]">
                            <label class="sr-only" for="trait-polarity-{{ $assignment->id }}">Trait context</label>
                            <select id="trait-polarity-{{ $assignment->id }}" wire:model.defer="traitAssignmentPolarity.{{ $assignment->id }}" class="field-input text-xs">
                                <option value="Positive">Positive</option>
                                <option value="Negative">Negative</option>
                                <option value="Neutral">Context-dependent</option>
                            </select>
                            <label class="sr-only" for="trait-notes-{{ $assignment->id }}">Context notes</label>
                            <input id="trait-notes-{{ $assignment->id }}" type="text" wire:model.defer="traitAssignmentNotes.{{ $assignment->id }}" class="field-input text-xs" placeholder="Context, scene, or example" />
                        </div>
                        <button type="button" wire:click="savePersonalityTraitDetails({{ $assignment->id }})" class="mt-2 text-[10px] font-semibold text-teal-700 hover:underline dark:text-teal-300">Save context</button>
                    </div>
                @empty
                    <p class="text-xs text-slate-500">No traits selected. Add a vocabulary word to start this character’s palette.</p>
                @endforelse
            </div>
        </div>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-[minmax(0,1fr)_auto]">
            <div class="relative">
                <label for="trait-palette-search" class="sr-only">Search personality adjectives</label>
                <x-molecules.search-input wire-model="traitSearch" placeholder="Search adjectives..." aria-label="Search personality adjectives" wrapper-class="relative w-full" input-class="field-input pl-9 pr-3 text-sm" icon-class="pl-3" :show-shortcut="false" />
            </div>
            <label class="sr-only" for="trait-category-filter">Filter personality adjective category</label>
            <select id="trait-category-filter" wire:model.live="traitCategoryFilter" class="field-input text-sm">
                <option value="all">All categories</option>
                @foreach ($traitCategories as $category => $label)
                    <option value="{{ $category }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div class="flex flex-wrap gap-2" aria-label="Available personality adjectives">
            @forelse ($personalityTraits as $trait)
                @php $alreadyAssigned = $selectedCharacter->traits->contains(fn ($assignment) => $assignment->personality_trait_id === $trait->id); @endphp
                <div wire:key="personality-trait-pool-{{ $trait->id }}" draggable="{{ $alreadyAssigned ? 'false' : 'true' }}" @if (!$alreadyAssigned) @dragstart="$event.dataTransfer.setData('text/plain', '{{ $trait->id }}'); $event.dataTransfer.effectAllowed = 'copy'" @endif class="inline-flex items-center gap-1 rounded-full border border-slate-200 bg-white px-2.5 py-1 text-xs dark:border-slate-700 dark:bg-slate-900">
                    <span class="text-slate-800 dark:text-slate-200">{{ $trait->name }}</span>
                    <span class="text-[9px] text-slate-400">{{ $traitCategories[$trait->category] ?? 'Context-dependent' }}</span>
                    @if ($alreadyAssigned)
                        <span class="text-[9px] font-semibold text-teal-700 dark:text-teal-300">Added</span>
                    @else
                        <button type="button" wire:click="addPersonalityTrait({{ $trait->id }})" class="rounded px-1 text-teal-700 hover:bg-teal-50 focus-visible:outline-2 focus-visible:outline-teal-600 dark:text-teal-300 dark:hover:bg-teal-950" aria-label="Add {{ $trait->name }} to {{ $selectedCharacter->name }}">
                            <i class="fa-solid fa-plus" aria-hidden="true"></i>
                        </button>
                    @endif
                </div>
            @empty
                <p class="text-xs text-slate-500">No vocabulary words match this search or category. Add a custom adjective below.</p>
            @endforelse
        </div>
        @if ($personalityTraits->count() === 60)
            <p class="text-[10px] text-slate-500">Showing the first 60 matching words. Narrow your search to find other vocabulary.</p>
        @endif

        <div class="grid grid-cols-1 gap-2 sm:grid-cols-[minmax(0,1fr)_auto_auto]">
            <label class="sr-only" for="new-personality-trait">Custom adjective</label>
            <input id="new-personality-trait" type="text" wire:model.defer="newPersonalityTraitName" maxlength="100" class="field-input text-sm" placeholder="Add a custom adjective" />
            <label class="sr-only" for="new-personality-trait-category">Custom adjective category</label>
            <select id="new-personality-trait-category" wire:model.defer="newPersonalityTraitCategory" class="field-input text-sm">
                @foreach ($traitCategories as $category => $label)
                    <option value="{{ $category }}">{{ $label }}</option>
                @endforeach
            </select>
            <x-atoms.button type="button" wire:click="createPersonalityTrait" variant="secondary" icon="fa-plus">Add custom</x-atoms.button>
            @error ('newPersonalityTraitName')
                <p class="text-xs text-rose-600 sm:col-span-3">{{ $message }}</p>
            @enderror
        </div>
    </section>

    <div class="flex justify-end border-t border-slate-200 pt-4 dark:border-slate-800">
        <x-atoms.button type="button" wire:click="saveCharacterPersonality" variant="primary" icon="fa-floppy-disk">Save Personality Details</x-atoms.button>
    </div>
</div>
