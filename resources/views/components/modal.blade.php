@props([
    'name',
    'show' => false,
    'maxWidth' => '2xl'
])

@php
$maxWidth = [
    'sm' => 'modal-sm',
    'md' => '',
    'lg' => 'modal-lg',
    'xl' => 'modal-xl',
    '2xl' => '',
][$maxWidth];
@endphp

<div x-data="{
    show: @js($show),
    init() {
        this.$watch('show', value => {
            if (value) {
                document.body.classList.add('overflow-hidden');
            } else {
                document.body.classList.remove('overflow-hidden');
            }
        });
    }
}"
    x-on:open-modal.window="$event.detail == '{{ $name }}' ? show = true : null"
    x-on:close-modal.window="$event.detail == '{{ $name }}' ? show = false : null"
    x-on:keydown.escape.window="show = false"
    x-show="show"
    class="modal fade d-block"
    tabindex="-1"
    style="display: {{ $show ? 'block' : 'none' }}; background-color: rgba(0,0,0,0.5);">
    <div class="modal-dialog {{ $maxWidth }}">
        <div class="modal-content" @click.outside="show = false">
            {{ $slot }}
        </div>
    </div>
</div>
