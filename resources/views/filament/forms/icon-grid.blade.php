{{-- Icon chooser bound to the Livewire value at $path: shows drawings, never asks for a name.
     $current, $live (send each choice at once), $brandsFirst, $disabled. --}}
<div
    class="icon-picker"
    wire:ignore
    x-data="{
        value: $wire.$entangle(@js($path), @js($live)),
        icons: {}, open: false, search: '',
        first: { name: @js($current), drawing: @js((string) \App\Support\Icons::svg($current)) },
        async load() {
            window.siteIcons ??= fetch(@js(\App\Support\Icons::drawingsUrl())).then(response => response.json())
                .catch(() => { delete window.siteIcons; return {} })
            this.icons = await window.siteIcons
        },
        drawing(name) { return this.icons[name] ?? (name === this.first.name ? this.first.drawing : '') },
        names() {
            const names = Object.keys(this.icons).filter(name => name.includes(this.search.trim().toLowerCase()))
            return @js($brandsFirst) ? names.sort((a, b) => b.startsWith('brand-') - a.startsWith('brand-')) : names
        },
        pick(name) { this.value = name; this.open = false },
    }"
    x-init="load()"
    x-on:keydown.escape="open = false"
    x-on:click.outside="open = false"
>
    <div class="icon-picker__bar">
        <button type="button" class="icon-picker__current" x-on:click="open = ! open" :aria-expanded="open" :aria-label="value ? 'Đổi biểu tượng (đang chọn ' + value + ')' : 'Chọn biểu tượng'" @disabled($disabled)>
            <span class="icon-picker__drawing" x-show="value" x-html="drawing(value)"></span>
            <span x-text="value ? 'Đổi' : 'Chọn biểu tượng'"></span>
        </button>
        @unless ($disabled)
            <button type="button" class="icon-picker__clear" x-show="value" x-on:click="pick(null)">Bỏ</button>
        @endunless
    </div>

    <template x-if="open">
        <div class="icon-picker__panel">
            <input type="search" class="icon-picker__search" x-model="search" x-on:keydown.enter.prevent x-init="$el.focus()" placeholder="Tìm bằng tiếng Anh: phone, home, cart…" aria-label="Tìm biểu tượng">
            <div class="icon-picker__grid">
                <template x-for="name in names()" :key="name">
                    <button type="button" :aria-label="name" :aria-pressed="value === name" x-on:click="pick(name)" x-html="icons[name]"></button>
                </template>
            </div>
            <p class="icon-picker__empty" x-show="names().length === 0">Không có biểu tượng nào khớp.</p>
        </div>
    </template>
</div>
