<div class="space-y-3 text-sm">
    <p class="text-gray-500">Tujuan {{ $pesan->targetTersamar() }} · {{ $pesan->kejadian->label() }}</p>
    <pre class="whitespace-pre-wrap rounded-lg bg-gray-50 p-3 font-sans dark:bg-gray-800">{{ $pesan->pesan }}</pre>
    @if ($pesan->respons)
        <p class="break-words text-xs text-gray-500">Respons: {{ $pesan->respons }}</p>
    @endif
</div>
