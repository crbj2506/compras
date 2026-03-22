@php
    $user = auth()->user();
    $nomeUsuario = $user?->name ?? 'Visitante';
    $perfilUsuario = $user?->getRoleNames()->first() ?? 'Sem perfil';

    $hashRaw = trim((string) @shell_exec('/usr/bin/git -C /var/www/compras -c safe.directory=/var/www/compras rev-parse --short HEAD 2>/dev/null'));
    $hash = ($hashRaw === '' || str_contains(strtolower($hashRaw), 'fatal')) ? 'Sem commit' : $hashRaw;

    $dataRaw = trim((string) @shell_exec('/usr/bin/git -C /var/www/compras -c safe.directory=/var/www/compras log -1 --format=%cd --date=format:%d/%m/%Y 2>/dev/null'));
    $dataVersao = ($dataRaw === '' || str_contains(strtolower($dataRaw), 'fatal')) ? '--/--/----' : $dataRaw;
@endphp

<footer class="fixed inset-x-0 bottom-0 z-40 w-full border-t border-orange-100 bg-white/95 text-xs text-gray-600 shadow-lg shadow-orange-100/40 backdrop-blur">
    <div class="mx-auto w-full max-w-7xl px-3 py-2 sm:px-8">
        <div class="grid grid-cols-1 items-center text-center sm:grid-cols-3 sm:gap-3 sm:text-left">
            <div class="hidden sm:block sm:justify-self-start sm:text-left">
                <span class="inline-block whitespace-nowrap">Usuário: <strong>{{ $nomeUsuario }}</strong> | Perfil: <strong>{{ ucfirst($perfilUsuario) }}</strong></span>
            </div>
            <div class="text-center sm:justify-self-center">
                <span class="inline-block whitespace-nowrap">Desenvolvido por <strong>Custódio Junior</strong></span>
            </div>
            <div class="hidden sm:block sm:justify-self-end sm:text-right">
                <span class="inline-block whitespace-nowrap">Versão: <strong>{{ $hash }}</strong> em <strong>{{ $dataVersao }}</strong></span>
            </div>
        </div>
    </div>
</footer>
