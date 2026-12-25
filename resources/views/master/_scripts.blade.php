{{--
    Skrip bersama halaman master data: DataTables + modal tambah/edit.
    Form modal wajib ber-id "masterForm", punya input hidden #formMethod (disabled = POST/tambah),
    dan atribut data-store-url + data-title pada form.
--}}
<link rel="stylesheet" href="https://cdn.datatables.net/2.1.8/css/dataTables.dataTables.min.css">
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/2.1.8/js/dataTables.min.js"></script>
<script>
    $(document).ready(function() {
        $('#masterTable').DataTable({
            language: {
                search: "Cari:",
                lengthMenu: "Tampilkan _MENU_ data",
                info: "Menampilkan _START_ - _END_ dari _TOTAL_ data",
                infoEmpty: "Tidak ada data",
                zeroRecords: "Data tidak ditemukan",
                paginate: { first: "Awal", last: "Akhir", next: "Berikutnya", previous: "Sebelumnya" }
            },
            columnDefs: [{ orderable: false, targets: -1 }]
        });
    });

    // openModal()        -> mode tambah
    // openModal(button)  -> mode edit (data-url & data-fields dari tombol)
    function openModal(button) {
        const form = document.getElementById('masterForm');
        const method = document.getElementById('formMethod');
        const title = document.getElementById('modalTitle');
        const label = form.dataset.title;

        form.reset();

        if (button) {
            form.action = button.dataset.url;
            method.disabled = false; // kirim _method=PUT
            title.textContent = 'Edit ' + label;
            Object.entries(JSON.parse(button.dataset.fields)).forEach(([name, value]) => {
                if (form.elements[name]) form.elements[name].value = value ?? '';
            });
        } else {
            form.action = form.dataset.storeUrl;
            method.disabled = true;
            title.textContent = 'Tambah ' + label;
        }

        document.getElementById('formModal').classList.remove('hidden');
    }

    function closeModal() {
        document.getElementById('formModal').classList.add('hidden');
    }
</script>
