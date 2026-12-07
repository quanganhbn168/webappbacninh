<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div wire:key="{{ $getStatePath() }}">
        @include('filament.forms.icon-grid', [
            'path' => $getStatePath(),
            'current' => $getState(),
            'live' => false,
            'brandsFirst' => $field->showsBrandsFirst(),
            'disabled' => $isDisabled(),
        ])
    </div>
</x-dynamic-component>
