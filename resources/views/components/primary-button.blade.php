<button {{ $attributes->merge(['type' => 'submit', 'class' => 'crew-btn-primary inline-flex items-center justify-center px-4 py-2 text-xs font-semibold text-white cursor-pointer']) }}>
    {{ $slot }}
</button>
