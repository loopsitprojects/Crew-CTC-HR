<button {{ $attributes->merge(['type' => 'button', 'class' => 'crew-btn-secondary inline-flex items-center justify-center px-4 py-2 text-xs font-semibold disabled:opacity-40 cursor-pointer']) }}>
    {{ $slot }}
</button>
