<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center px-4 py-2 bg-[#FF6A00] border border-transparent rounded-xl font-semibold text-xs text-white uppercase tracking-widest hover:bg-[#e55f00] focus:bg-[#e55f00] active:bg-[#cc5500] focus:outline-none focus:ring-2 focus:ring-[#FF6A00] focus:ring-offset-2 transition ease-in-out duration-150']) }}>
    {{ $slot }}
</button>
