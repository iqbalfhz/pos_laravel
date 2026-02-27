<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Filters Form --}}
        <x-filament::section>
            <x-slot name="heading">
                Filters
            </x-slot>

            <form wire:submit="$refresh" class="space-y-6">
                {{ $this->form }}

                <div>
                    <x-filament::button type="submit">
                        Apply Filters
                    </x-filament::button>
                </div>
            </form>
        </x-filament::section>

        {{-- Shifts Table --}}
        {{ $this->table }}
    </div>
</x-filament-panels::page>
