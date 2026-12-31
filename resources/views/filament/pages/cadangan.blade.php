<x-filament-panels::page>
    <div x-data="{}" x-load-css="[@js(\Filament\Support\Facades\FilamentAsset::getStyleHref('filament-spatie-backup-styles', package: 'filament-spatie-backup'))]">
        <div class="fsb-flex fsb-flex-col fsb-gap-y-8">
            @if ($this->shouldDisplayStatusListRecords())
                <div class="fsb-mb-10">
                    @livewire(ShuvroRoy\FilamentSpatieLaravelBackup\Components\BackupDestinationStatusListRecords::class)
                </div>
            @endif
            <div>
                @livewire('custom-backup-destination-list-records')
            </div>

            <x-filament::modal id="backup-option" width="lg">
                <x-slot name="heading">
                    {{ __('filament-spatie-backup::backup.pages.backups.modal.label') }}
                </x-slot>

                <x-slot name="footer">
                    <div style="display: flex; flex-wrap: wrap; gap: 0.5rem; width: 100%;">
                        <x-filament::button wire:click="create('only-db')" color="primary" style="flex: 1 1 140px;">
                            {{ __('filament-spatie-backup::backup.pages.backups.modal.buttons.only_db') }}
                        </x-filament::button>

                        <x-filament::button wire:click="create('only-files')" color="info" style="flex: 1 1 140px;">
                            {{ __('filament-spatie-backup::backup.pages.backups.modal.buttons.only_files') }}
                        </x-filament::button>

                        <x-filament::button wire:click="create()" color="success" style="flex: 1 1 140px;">
                            {{ __('filament-spatie-backup::backup.pages.backups.modal.buttons.db_and_files') }}
                        </x-filament::button>
                    </div>
                </x-slot>
            </x-filament::modal>
        </div>
    </div>
</x-filament-panels::page>
