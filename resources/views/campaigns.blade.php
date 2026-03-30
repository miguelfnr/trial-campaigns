@extends('layouts.app')

@section('content')
    <section class="flex flex-col justify-center items-center w-full">
        <h2 class="text-2xl font-bold mb-4">Campaigns Management</h2>

        <div id="successMsg" class="mb-4 p-2 bg-green-200 text-green-800 rounded shadow w-96 text-center hidden"></div>

        <!-- Campaigns Table -->
        <table class="w-3/4 bg-white shadow rounded overflow-hidden p-4">
            <thead class="bg-gray-200">
            <tr>
                <th class="p-2 text-left">Subject</th>
                <th class="p-2 text-left">Contact List</th>
                <th class="p-2 text-left">Status</th>
                <th class="p-2 text-left">Scheduled At</th>
                <th class="p-2">Actions</th>
            </tr>
            </thead>
            <tbody id="campaignsTableBody" class="divide-y divide-gray-200"></tbody>
        </table>

        <!-- Add Campaign Form -->
        <h2 class="text-2xl font-bold mb-4 mt-6">Create Campaign</h2>
        <form id="addCampaignForm" class="flex flex-col space-y-3 w-96">
            <input type="text" id="campaignSubject" placeholder="Subject" class="p-2 border border-gray-500 rounded-full" required>
            <textarea id="campaignBody" placeholder="Body" class="p-2 border border-gray-500 rounded" rows="4" required></textarea>

            <select id="campaignList" class="p-2 border border-gray-500 rounded-full" required>
                <option value="">Select Contact List</option>
            </select>

            <input type="datetime-local" id="campaignScheduled" class="p-2 border border-gray-500 rounded-full">

            <button type="submit" id="submitBtn" class="bg-gray-400 text-white p-2 rounded-full cursor-not-allowed" disabled>
                Add Campaign
            </button>
        </form>
    </section>

    <script>
        const API_BASE = '{{ url("api/campaigns") }}';
        const LISTS_API = '{{ url("api/contact-lists") }}';

        const tableBody = document.getElementById('campaignsTableBody');
        const successMsg = document.getElementById('successMsg');

        const subjectInput = document.getElementById('campaignSubject');
        const bodyInput = document.getElementById('campaignBody');
        const listSelect = document.getElementById('campaignList');
        const scheduledInput = document.getElementById('campaignScheduled');
        const submitBtn = document.getElementById('submitBtn');

        // Enable/disable submit button
        function toggleButton() {
            if(subjectInput.value.trim() !== '' && bodyInput.value.trim() !== '' && listSelect.value !== '') {
                submitBtn.disabled = false;
                submitBtn.classList.remove('bg-gray-400','cursor-not-allowed');
                submitBtn.classList.add('bg-green-500','hover:bg-green-600','cursor-pointer');
            } else {
                submitBtn.disabled = true;
                submitBtn.classList.add('bg-gray-400','cursor-not-allowed');
                submitBtn.classList.remove('bg-green-500','hover:bg-green-600','cursor-pointer');
            }
        }

        [subjectInput, bodyInput, listSelect].forEach(el => el.addEventListener('input', toggleButton));

        // Show success message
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

        // Load contact lists into select
        async function loadLists() {
            const res = await fetch(LISTS_API);
            const lists = await res.json();
            listSelect.innerHTML = '<option value="">Select Contact List</option>';
            lists.forEach(list => {
                const option = document.createElement('option');
                option.value = list.id;
                option.textContent = list.name;
                listSelect.appendChild(option);
            });
        }

        // Load campaigns
        async function loadCampaigns() {
            const res = await fetch(API_BASE);
            const campaigns = await res.json();
            console.log(campaigns);
            tableBody.innerHTML = '';
            campaigns.forEach(c => {
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td>${c.subject}</td>
                    <td>${c.contact_list_id}</td>
                    <td>${c.status}</td>
                    <td>${c.scheduled_at ?? '-'}</td>
                    <td class="flex space-x-2 justify-center">
                        <button class="bg-blue-500 text-white p-1 rounded updateBtn" data-id="${c.id}">Update</button>
                        <button class="bg-gray-500 text-white p-1 rounded viewBtn" data-id="${c.id}">View</button>
                        <button class="bg-green-500 text-white p-1 rounded dispatchBtn" data-id="${c.id}">Dispatch</button>
                        <button class="bg-red-500 text-white p-1 rounded deleteBtn" data-id="${c.id}">Delete</button>
                    </td>
                `;
                tableBody.appendChild(tr);
            });

            attachDispatchEvents();
            attachUpdateEvents();
            attachViewEvents();
            attachDeleteEvents();
        }

        function attachDispatchEvents() {
            document.querySelectorAll('.dispatchBtn').forEach(btn => {
                btn.addEventListener('click', async () => {
                    const id = btn.dataset.id;

                    if(!confirm('Are you sure you want to dispatch this campaign now?')) return;

                    try {
                        const res = await fetch(`${API_BASE}/${id}/dispatch`, {
                            method: 'POST',
                            headers: {'Content-Type':'application/json'}
                        });

                        const data = await res.json();

                        if (res.ok) {
                            showSuccess(data.message || 'Campaign dispatched successfully!');
                            loadCampaigns();
                        } else {
                            alert(data.message || 'Error dispatching campaign');
                        }
                    } catch (err) {
                        console.error(err);
                        alert('Error dispatching campaign');
                    }
                });
            });
        }

        function attachUpdateEvents() {
            document.querySelectorAll('.updateBtn').forEach(btn => {
                btn.addEventListener('click', async () => {
                    const id = btn.dataset.id;
                    const row = btn.closest('tr');
                    const subject = row.querySelector('input').value;

                    await fetch(`${API_BASE}/update/${id}`, {
                        method: 'PUT',
                        headers: {'Content-Type':'application/json'},
                        body: JSON.stringify({subject})
                    });

                    showSuccess('Campaign updated!');
                    loadCampaigns();
                });
            });
        }

        function attachViewEvents() {
            document.querySelectorAll('.viewBtn').forEach(btn => {
                btn.addEventListener('click', async () => {
                    const id = btn.dataset.id;
                    const res = await fetch(`${API_BASE}/${id}`);
                    const c = await res.json();
                    alert(
                        `Subject: ${c.subject}\n\n` +
                        `Body: ${c.body}\n\n` +
                        `Contact List: ${c.contact_list_id}\n` +
                        `Status: ${c.status}\n` +
                        `Scheduled At: ${c.scheduled_at ?? '-'}\n` +
                        `Pending: ${c.pending_count}\nSent: ${c.sent_count}\nFailed: ${c.failed_count}`
                    );
                });
            });
        }

        function attachDeleteEvents() {
            document.querySelectorAll('.deleteBtn').forEach(btn => {
                btn.addEventListener('click', async () => {
                    const id = btn.dataset.id;
                    if(!confirm('Are you sure you want to delete this campaign?')) return;

                    const res = await fetch(`${API_BASE}/delete/${id}`, { method:'DELETE' });
                    const data = await res.json();

                    if (!res.ok) {
                        showSuccess(data.message || 'Error deleting campaign', true);
                        return;
                    }

                    showSuccess('Campaign deleted!');
                    loadCampaigns();
                });
            });
        }

        // Add campaign
        document.getElementById('addCampaignForm').addEventListener('submit', async (e)=>{
            e.preventDefault();
            const data = {
                subject: subjectInput.value,
                body: bodyInput.value,
                contact_list_id: listSelect.value,
                scheduled_at: scheduledInput.value || null
            };

            await fetch(API_BASE, {
                method:'POST',
                headers:{'Content-Type':'application/json'},
                body:JSON.stringify(data)
            });

            e.target.reset();
            toggleButton();
            showSuccess('Campaign created successfully!');
            loadCampaigns();
        });

        // Initial load
        loadLists();
        loadCampaigns();
        toggleButton();
    </script>
@endsection
