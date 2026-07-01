@props(['align' => 'right', 'width' => '48', 'contentClasses' => ''])

<div class="dropdown" x-data="{ open: false }">
    <div @click="open = !open" x-ref="trigger">
        {{ $trigger }}
    </div>

    <div x-show="open"
         x-transition
         @click.outside="open = false"
         @close.stop="open = false"
         class="dropdown-menu {{ $align === 'left' ? '' : 'dropdown-menu-end' }}"
         style="display: none;"
         x-cloak>
        {{ $content }}
    </div>
</div>
