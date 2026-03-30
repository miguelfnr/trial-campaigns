@extends('layouts.app')

@section('content')
    <section class="flex flex-col justify-center items-center w-full">
        <h2 class="text-2xl font-bold mb-4">Contact Lists Management</h2>

        <div id="successMsg" class="mb-4 p-2 bg-green-200 text-green-800 rounded shadow w-96 text-center hidden"></div>

        <table class="w-2/3 bg-white shadow rounded overflow-hidden p-4">
            <thead class="bg-gray-200">
            <tr>
                <th class="p-2 text-left">Name</th>
                <th class="p-2 text-left">Contacts Count</th>
                <th class="p-2">Actions</th>
            </tr>
            </thead>
            <tbody id="listsTableBody" class="divide-y divide-gray-200"></tbody>
        </table>

        <div id="pagination" class="flex justify-between w-96 mt-4"></div>

        <h2 class="text-2xl font-bold mb-4 mt-6">Associate Contact to List</h2>
        <form id="associateForm" class="flex flex-col space-y-3 w-96">
            <select id="listSelect" placeholder="Select a list..." required></select>
            <select id="contactSelect" multiple placeholder="Select a contact..." required></select>
            <button type="submit" id="associateBtn" class="bg-gray-400 text-white p-2 rounded-full cursor-not-allowed" disabled>
                Add Contact to List
            </button>
        </form>

        <!-- Adicionar Tom Select -->
        <link href="https://cdn.jsdelivr.net/npm/tom-select/dist/css/tom-select.css" rel="stylesheet">
        <script src="https://cdn.jsdelivr.net/npm/tom-select/dist/js/tom-select.complete.min.js"></script>

        <h2 class="text-2xl font-bold mb-4 mt-6">Create Contact List</h2>
        <form id="addListForm" class="flex flex-col space-y-3 w-96">
            <input type="text" placeholder="List Name" id="listName" class="p-2 border border-gray-500 rounded-full" required>
            <button type="submit" id="submitBtn" class="bg-gray-400 text-white p-2 rounded-full cursor-not-allowed" disabled>
                Add List
            </button>
        </form>
    </section>

    <script>
        const API_BASE = '{{ url("api/contact-lists") }}';
        const tableBody = document.getElementById('listsTableBody');
        const successMsg = document.getElementById('successMsg');
        const nameInput = document.getElementById('listName');
        const submitBtn = document.getElementById('submitBtn');

        function toggleButton() {
            if(nameInput.value.trim() !== '') {
                submitBtn.disabled = false;
                submitBtn.classList.remove('bg-gray-400','cursor-not-allowed');
                submitBtn.classList.add('bg-green-500','hover:bg-green-600','cursor-pointer');
            } else {
                submitBtn.disabled = true;
                submitBtn.classList.add('bg-gray-400','cursor-not-allowed');
                submitBtn.classList.remove('bg-green-500','hover:bg-green-600','cursor-pointer');
            }
        }
        nameInput.addEventListener('input', toggleButton);

        function showSuccess(msg, isError = false){
            successMsg.textContent = msg;
            successMsg.classList.remove('hidden');

            if(isError){
                successMsg.classList.remove('bg-green-200','text-green-800');
                successMsg.classList.add('bg-red-200','text-red-800');
            } else {
                successMsg.classList.remove('bg-red-200','text-red-800');
                successMsg.classList.add('bg-green-200','text-green-800');
            }

            setTimeout(() => successMsg.classList.add('hidden'), 3000);
        }

        async function loadLists() {
            const res = await fetch(API_BASE);
            const lists = await res.json();
            console.log(lists);
            tableBody.innerHTML = '';
            lists.forEach(list => {
                const tr = document.createElement('tr');
                tr.innerHTML = `
            <td><input type="text" value="${list.name}" data-id="${list.id}" data-field="name" class="border p-1 rounded w-full"></td>
            <td>${list.contacts_count ?? 0}</td>
            <td class="flex space-x-2 justify-center">
                <button class="bg-blue-500 text-white p-1 rounded updateBtn" data-id="${list.id}">Update</button>
                <button class="bg-red-500 text-white p-1 rounded deleteBtn" data-id="${list.id}">Delete</button>
            </td>
        `;
                tableBody.appendChild(tr);
            });

            attachRowEvents();
        }

        function attachRowEvents(){
            document.querySelectorAll('.updateBtn').forEach(btn => {
                btn.addEventListener('click', async () => {
                    const id = btn.dataset.id;
                    const row = btn.closest('tr');
                    const name = row.querySelector('input[data-field="name"]').value;

                    await fetch(`${API_BASE}/update/${id}`, {
                        method: 'PUT',
                        headers: {'Content-Type':'application/json'},
                        body: JSON.stringify({name})
                    });
                    showSuccess('List updated!');
                    loadLists();
                });
            });

            document.querySelectorAll('.deleteBtn').forEach(btn => {
                btn.addEventListener('click', async () => {
                    const id = btn.dataset.id;
                    if(!confirm('Are you sure you want to delete this list?')) return;

                    try {
                        const res = await fetch(`${API_BASE}/delete/${id}`, { method:'DELETE' });
                        const data = await res.json();

                        if (!res.ok) {
                            showSuccess(data.message || 'Error deleting list', true);
                            return;
                        }

                        showSuccess(data.message);
                        loadLists();
                    } catch (err) {
                        console.error(err);
                        showSuccess('An unexpected error occurred', true);
                    }
                });
            });
        }

        document.getElementById('addListForm').addEventListener('submit', async (e)=>{
            e.preventDefault();
            const name = nameInput.value;

            await fetch(API_BASE, {
                method:'POST',
                headers:{'Content-Type':'application/json'},
                body:JSON.stringify({name})
            });

            e.target.reset();
            toggleButton();
            showSuccess('Contact list added successfully!');
            loadLists();
        });

        const listSelect = document.getElementById('listSelect');
        const contactSelect = document.getElementById('contactSelect');
        const associateBtn = document.getElementById('associateBtn');

        let listTom, contactTom;

        function initSelects(lists, contacts) {
            if(listTom) listTom.destroy();
            if(contactTom) contactTom.destroy();

            listTom = new TomSelect(listSelect, {
                options: lists.map(l => ({value: l.id, text: l.name})),
                placeholder: "Select a list...",
                allowEmptyOption: false
            });

            contactTom = new TomSelect(contactSelect, {
                options: contacts.map(c => ({
                    value: c.id,
                    text: `${c.name} (${c.email})`
                })),
                placeholder: "Select contacts...",
                plugins: ['remove_button'],
                maxItems: null
            });
        }

        [listSelect, contactSelect].forEach(el => {
            el.addEventListener('change', () => {
                if(listSelect.value && contactSelect.value) {
                    associateBtn.disabled = false;
                    associateBtn.classList.remove('bg-gray-400','cursor-not-allowed');
                    associateBtn.classList.add('bg-green-500','hover:bg-green-600','cursor-pointer');
                } else {
                    associateBtn.disabled = true;
                    associateBtn.classList.add('bg-gray-400','cursor-not-allowed');
                    associateBtn.classList.remove('bg-green-500','hover:bg-green-600','cursor-pointer');
                }
            });
        });

        async function loadForAssociation() {
            const listsRes = await fetch('{{ url("api/contact-lists") }}');
            const lists = await listsRes.json();

            const contactsRes = await fetch('{{ url("api/contacts/all") }}');
            const contacts = await contactsRes.json();
            initSelects(lists, contacts);

            listTom.on('change', toggleAssociateButton);
            contactTom.on('change', toggleAssociateButton);

            toggleAssociateButton();
        }

        function toggleAssociateButton() {
            const listSelected = listSelect.value;
            const contactsSelected = contactTom.getValue(); // array

            if (listSelected && contactsSelected.length > 0) {
                associateBtn.disabled = false;
                associateBtn.classList.remove('bg-gray-400','cursor-not-allowed');
                associateBtn.classList.add('bg-green-500','hover:bg-green-600','cursor-pointer');
            } else {
                associateBtn.disabled = true;
                associateBtn.classList.add('bg-gray-400','cursor-not-allowed');
                associateBtn.classList.remove('bg-green-500','hover:bg-green-600','cursor-pointer');
            }
        }

        document.getElementById('associateForm').addEventListener('submit', async e => {
            e.preventDefault();

            const listId = listSelect.value;

            const contactIds = contactTom.getValue(); // array

            await fetch(`{{ url("api/contact-lists") }}/${listId}/contacts`, {
                method: 'POST',
                headers: {'Content-Type':'application/json'},
                body: JSON.stringify({ contact_ids: contactIds })
            });

            showSuccess('Contacts added to list!');
            loadLists();
            loadForAssociation();
        });

        loadForAssociation();

        loadLists();
        toggleButton();
    </script>
@endsection
