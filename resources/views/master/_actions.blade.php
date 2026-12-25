{{--
    Tombol aksi baris master data.
    Parameter: $updateUrl, $destroyUrl, $fields (nilai awal form edit), $label (untuk konfirmasi hapus),
               $locked (opsional: true = data inti sistem, tidak bisa diubah/dihapus).
--}}
@if ($locked ?? false)
    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs bg-gray-100 text-gray-600"
        title="Data inti sistem, tidak dapat diubah atau dihapus">
        <i class="fa-solid fa-lock"></i> Inti sistem
    </span>
@else
    <button type="button" onclick="openModal(this)" data-url="{{ $updateUrl }}" data-fields='@json($fields)'
        class="px-2.5 py-1 bg-amber-500 text-white rounded-lg text-xs hover:bg-amber-600" title="Edit">
        <i class="fa-solid fa-pen"></i>
    </button>
    <form action="{{ $destroyUrl }}" method="POST" class="inline"
        onsubmit="return confirm('Hapus {{ e($label) }}? Tindakan ini tidak dapat dibatalkan.')">
        @csrf
        @method('DELETE')
        <button type="submit" class="px-2.5 py-1 bg-red-600 text-white rounded-lg text-xs hover:bg-red-700" title="Hapus">
            <i class="fa-solid fa-trash"></i>
        </button>
    </form>
@endif
