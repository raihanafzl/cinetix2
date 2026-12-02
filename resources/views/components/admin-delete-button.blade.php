@props(['action', 'label'])

<form method="POST" action="{{ $action }}" class="inline"
      onsubmit="return confirm(@js('Hapus '.$label.'? Tindakan ini tidak bisa dibatalkan.'))">
    @csrf
    @method('DELETE')
    <button type="submit" class="text-red-600 hover:text-red-800 font-medium">Hapus</button>
</form>
