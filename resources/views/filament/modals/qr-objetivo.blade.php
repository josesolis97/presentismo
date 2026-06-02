<div class="flex flex-col items-center gap-4 p-4">
    <p class="text-sm font-medium text-gray-700 dark:text-gray-300">
        {{ $objetivo->nombre }}
    </p>
    <div class="bg-white p-3 rounded-lg shadow">
        <img src="{{ $qrImage }}" alt="QR {{ $objetivo->nombre }}" class="w-48 h-48" />
    </div>
    <p class="text-xs text-gray-500 dark:text-gray-400">
        El QR se actualiza cada 5 minutos
    </p>
    <p class="text-xs text-gray-400">
        Expira en: <span class="font-mono">{{ $expiresInSeconds }}s</span>
    </p>
</div>
