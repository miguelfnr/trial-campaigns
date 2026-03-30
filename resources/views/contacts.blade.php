@extends('layouts.app')

@section('content')
    <section class="flex flex-col justify-center items-center w-full">
        <h2 class="text-2xl font-bold mb-4">Contacts Management</h2>

        <div id="successMsg" class="mb-4 p-2 bg-green-200 text-green-800 rounded shadow w-96 text-center hidden"></div>

        <table class="w-2/3 bg-white shadow rounded overflow-hidden p-4">
            <thead class="bg-gray-200">
            <tr>
                <th class="p-2 text-left">Name</th>
                <th class="p-2 text-left">Email</th>
                <th class="p-2 text-left">Status</th>
                <th class="p-2">Actions</th>
            </tr>
            </thead>
            <tbody id="contactsTableBody" class="divide-y divide-gray-200"></tbody>
        </table>

        <div id="pagination" class="flex justify-between w-96 mt-4"></div>

        <h2 class="text-2xl font-bold">Create contact</h2>

        <form id="addContactForm" class="flex flex-col space-y-3 w-96 mt-6">
            <input type="text" placeholder="Name" id="contactName" class="p-2 border border-gray-500 rounded-full" required>
            <input type="email" placeholder="Email" id="contactEmail" class="p-2 border border-gray-500 rounded-full" required>
            <select id="contactStatus" class="p-2 border border-gray-500 rounded-full">
                <option value="active">Active</option>
                <option value="unsubscribed">Unsubscribed</option>
            </select>

            <button type="submit" id="submitBtn" class="bg-gray-400 text-white p-2 rounded-full cursor-not-allowed" disabled>
                Add Contact
            </button>
        </form>
    </section>

    <script>
        const API_BASE = '{{ url("api/contacts") }}';
        const tableBody = document.getElementById('contactsTableBody');
        const successMsg = document.getElementById('successMsg');

        const nameInput = document.getElementById('contactName');
        const emailInput = document.getElementById('contactEmail');
        const statusSelect = document.getElementById('contactStatus');
        const submitBtn = document.getElementById('submitBtn');

        function toggleButton() {
            if(nameInput.value.trim() !== '' && emailInput.value.trim() !== '') {
                submitBtn.disabled = false;
                submitBtn.classList.remove('bg-gray-400','cursor-not-allowed');
                submitBtn.classList.add('bg-green-500','hover:bg-green-600','cursor-pointer');
            } else {
                submitBtn.disabled = true;
                submitBtn.classList.add('bg-gray-400','cursor-not-allowed');
                submitBtn.classList.remove('bg-green-500','hover:bg-green-600','cursor-pointer');
            }
        }
        [nameInput,emailInput].forEach(el => el.addEventListener('input', toggleButton));

        function showSuccess(msg){
            successMsg.textContent = msg;
            successMsg.classList.remove('hidden');
            setTimeout(()=> successMsg.classList.add('hidden'),3000);
        }

        let currentPage = 1;

        async function loadContacts(page = 1){
            currentPage = page;
            const res = await fetch(`${API_BASE}?page=${page}`);
            const json = await res.json();
            const contacts = json.data;

            tableBody.innerHTML = '';
            contacts.forEach(contact => {
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td><input type="text" value="${contact.name}" data-id="${contact.id}" data-field="name" class="border p-1 rounded w-full"></td>
                    <td><input type="email" value="${contact.email}" data-id="${contact.id}" data-field="email" class="border p-1 rounded w-full"></td>
                    <td>
                        <select data-id="${contact.id}" data-field="status" class="border p-1 rounded w-full">
                            <option value="active" ${contact.status==='active'?'selected':''}>Active</option>
                            <option value="unsubscribed" ${contact.status==='unsubscribed'?'selected':''}>Unsubscribed</option>
                        </select>
                    </td>
                    <td class="flex space-x-2 justify-center">
                        <button class="bg-yellow-500 text-white p-1 rounded unsubscribeBtn" data-id="${contact.id}">Unsubscribe</button>
                        <button class="bg-blue-500 text-white p-1 rounded updateBtn" data-id="${contact.id}">Update</button>
                        <button class="bg-red-500 text-white p-1 rounded deleteBtn" data-id="${contact.id}">Delete</button>
                    </td>
                `;
                tableBody.appendChild(tr);
            });

            attachRowEvents();
            createPagination(json.current_page, json.last_page);
        }

        function attachRowEvents(){
            document.querySelectorAll('.updateBtn').forEach(btn => {
                btn.addEventListener('click', async () => {
                    const id = btn.dataset.id;
                    const row = btn.closest('tr');
                    const name = row.querySelector('input[data-field="name"]').value;
                    const email = row.querySelector('input[data-field="email"]').value;
                    const status = row.querySelector('select[data-field="status"]').value;

                    await fetch(`${API_BASE}/update/${id}`, {
                        method: 'PUT',
                        headers: {'Content-Type':'application/json'},
                        body: JSON.stringify({name,email,status})
                    });
                    showSuccess('Contact updated!');
                    loadContacts(currentPage);
                });
            });

            document.querySelectorAll('.deleteBtn').forEach(btn => {
                btn.addEventListener('click', async () => {
                    const id = btn.dataset.id;
                    if(!confirm('Are you sure you want to delete this contact?')) return;

                    await fetch(`${API_BASE}/delete/${id}`, {method:'DELETE'});
                    showSuccess('Contact deleted!');
                    loadContacts(currentPage);
                });
            });

            document.querySelectorAll('.unsubscribeBtn').forEach(btn => {
                btn.addEventListener('click', async () => {
                    const id = btn.dataset.id;
                    if(!confirm('Do you want to unsubscribe this contact?')) return;

                    await fetch(`${API_BASE}/${id}/unsubscribe`, {
                        method: 'POST',
                        headers: {'Content-Type':'application/json'}
                    });

                    showSuccess('Contact unsubscribed!');
                    loadContacts(currentPage);
                });
            });
        }

        document.getElementById('addContactForm').addEventListener('submit', async (e)=>{
            e.preventDefault();
            const name = nameInput.value;
            const email = emailInput.value;
            const status = statusSelect.value;

            await fetch(API_BASE, {
                method:'POST',
                headers:{'Content-Type':'application/json'},
                body:JSON.stringify({name,email,status})
            });

            e.target.reset();
            toggleButton();
            showSuccess('Contact added successfully!');
            loadContacts(currentPage);
        });

        function createPagination(current, last) {
            const paginationDiv = document.getElementById('pagination');
            paginationDiv.innerHTML = '';
            paginationDiv.className = 'flex justify-between w-96 my-5';

            const prev = document.createElement('button');
            prev.textContent = 'Previous';
            prev.className = current > 1 ? 'bg-green-200 p-2 rounded-full hover:bg-green-400' : 'bg-gray-200 p-2 rounded-full cursor-not-allowed';
            if(current > 1) prev.addEventListener('click', () => loadContacts(current-1));
            paginationDiv.appendChild(prev);

            const pagesDiv = document.createElement('div');
            pagesDiv.className = 'flex space-x-2';
            for(let i=1; i<=last; i++){
                const btn = document.createElement('button');
                btn.textContent = i;
                btn.className = i === current ? 'bg-green-500 text-white p-2 rounded-full' : 'bg-green-200 p-2 rounded-full hover:bg-green-400';
                btn.addEventListener('click', () => loadContacts(i));
                pagesDiv.appendChild(btn);
            }
            paginationDiv.appendChild(pagesDiv);

            const next = document.createElement('button');
            next.textContent = 'Next';
            next.className = current < last ? 'bg-green-200 p-2 rounded-full hover:bg-green-400' : 'bg-gray-200 p-2 rounded-full cursor-not-allowed';
            if(current < last) next.addEventListener('click', () => loadContacts(current+1));
            paginationDiv.appendChild(next);
        }

        loadContacts();
        toggleButton();
    </script>
@endsection
