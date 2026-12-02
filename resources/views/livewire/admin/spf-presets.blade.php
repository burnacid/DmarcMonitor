<?php

use App\Models\SpfPreset;
use App\Rules\SpfMechanisms;
use App\Support\AuditLogger;
use App\Support\SpfRecord;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

/**
 * The sending services the SPF editor offers under "Add a service", each
 * with the mechanisms it adds to the record.
 */
new #[Layout('layouts.app')] class extends Component
{
    public ?int $editingId = null;

    public string $label = '';
    public string $mechanisms = '';

    public function create(): void
    {
        $this->resetValidation();
        $this->reset(['editingId', 'label', 'mechanisms']);
        $this->dispatch('open-modal', 'spf-preset-form');
    }

    public function edit(int $id): void
    {
        $this->resetValidation();
        $preset = SpfPreset::findOrFail($id);
        $this->editingId = $preset->id;
        $this->label = $preset->label;
        $this->mechanisms = $preset->mechanisms;
        $this->dispatch('open-modal', 'spf-preset-form');
    }

    public function save(): void
    {
        $this->label = trim($this->label);
        $this->mechanisms = trim((string) preg_replace('/\s+/', ' ', $this->mechanisms));

        $validated = $this->validate([
            'label' => ['required', 'string', 'max:100', Rule::unique('spf_presets', 'label')->ignore($this->editingId)],
            'mechanisms' => ['required', 'string', 'max:500', new SpfMechanisms],
        ]);

        $wasNew = $this->editingId === null;
        $preset = SpfPreset::updateOrCreate(['id' => $this->editingId], [
            'label' => $validated['label'],
            'mechanisms' => implode(' ', array_map(
                fn (array $term) => SpfRecord::termToString(SpfRecord::mechanismTerm($term['name'], substr($term['argument'], 1), $term['qualifier'])),
                SpfRecord::parse($validated['mechanisms']),
            )),
        ]);

        AuditLogger::record(
            action: $wasNew ? 'spf_preset.created' : 'spf_preset.updated',
            description: ($wasNew ? 'Created' : 'Updated').' SPF preset '.$preset->label,
            subject: $preset,
            context: $wasNew ? null : AuditLogger::describeChanges($preset),
        );

        $this->dispatch('close-modal', 'spf-preset-form');
        $this->reset(['editingId', 'label', 'mechanisms']);
    }

    public function delete(int $id): void
    {
        $preset = SpfPreset::findOrFail($id);

        AuditLogger::record(
            action: 'spf_preset.deleted',
            description: 'Deleted SPF preset '.$preset->label,
            context: ['label' => $preset->label, 'mechanisms' => $preset->mechanisms],
        );

        $preset->delete();
    }

    public function with(): array
    {
        return [
            'presets' => SpfPreset::orderBy('label')->get(),
        ];
    }
}; ?>

<div>
    <div class="space-y-4">
        <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6 text-sm text-gray-600 dark:text-gray-300">
            {{ __('The services offered under "Add a service" in the SPF editor. A preset adds one or more mechanisms, separated by spaces, for example include:_spf.example.com or ip4:192.0.2.0/24 include:mail.example.net. Allowed: :mechanisms.', ['mechanisms' => implode(', ', SpfRecord::ADDABLE_MECHANISMS)]) }}
        </div>

        <div class="flex justify-end">
            <x-primary-button wire:click="create">{{ __('Add preset') }}</x-primary-button>
        </div>

        <div class="bg-white dark:bg-gray-800 overflow-x-auto shadow-sm sm:rounded-lg">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                <thead class="bg-gray-50 dark:bg-gray-700">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">{{ __('Service') }}</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">{{ __('Mechanisms') }}</th>
                        <th class="px-6 py-3"></th>
                    </tr>
                </thead>
                <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                    @forelse ($presets as $preset)
                        <tr wire:key="spf-preset-{{ $preset->id }}">
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-100">{{ $preset->label }}</td>
                            <td class="px-6 py-4 font-mono text-sm text-gray-500 dark:text-gray-400 break-all">{{ $preset->mechanisms }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm space-x-3">
                                <button wire:click="edit({{ $preset->id }})" class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-900 dark:hover:text-indigo-300">{{ __('Edit') }}</button>
                                <button wire:click="delete({{ $preset->id }})" wire:confirm="{{ __('Delete this preset?') }}" class="text-red-600 dark:text-red-400 hover:text-red-900 dark:hover:text-red-300">{{ __('Delete') }}</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-6 py-8 text-center text-gray-400 dark:text-gray-500">{{ __('No presets yet — the SPF editor shows no "Add a service" buttons.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <x-modal name="spf-preset-form" focusable>
        <form wire:submit="save" class="p-6">
            <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
                {{ $editingId ? __('Edit SPF Preset') : __('Add SPF Preset') }}
            </h2>

            <div class="mt-6">
                <x-input-label for="label" :value="__('Service')" />
                <x-text-input wire:model="label" id="label" type="text" :placeholder="__('e.g. Microsoft 365')" class="mt-1 block w-full" />
                <x-input-error :messages="$errors->get('label')" class="mt-2" />
            </div>

            <div class="mt-6">
                <x-input-label for="mechanisms" :value="__('Mechanisms')" />
                <x-text-input wire:model="mechanisms" id="mechanisms" type="text" placeholder="include:spf.protection.outlook.com" class="mt-1 block w-full font-mono" />
                <x-input-error :messages="$errors->get('mechanisms')" class="mt-2" />
            </div>

            <div class="mt-6 flex justify-end space-x-3">
                <x-secondary-button type="button" x-on:click="show = false">{{ __('Cancel') }}</x-secondary-button>
                <x-primary-button type="submit">{{ __('Save') }}</x-primary-button>
            </div>
        </form>
    </x-modal>
</div>
