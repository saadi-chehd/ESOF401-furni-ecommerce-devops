<button {{ $attributes->merge([
'class' => 'inline-flex items-center px-4 py-2 rounded-md text-white font-semibold'
]) }}
        style="background:#4f6f52;">
    {{ $slot }}
</button>
