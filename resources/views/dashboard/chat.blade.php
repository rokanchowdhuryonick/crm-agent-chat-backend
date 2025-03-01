@extends('layouts.app')

@section('title', 'Chat Session')

@section('content')

<style>
    .loader {
        border: 4px solid rgba(0, 0, 0, 0.1);
        border-radius: 50%;
        border-top: 4px solid #007bff; /* Change color as needed */
        width: 40px;
        height: 40px;
        animation: spin 1s linear infinite;
    }

    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
</style>

<div class="flex">
<div class="w-2/3 p-4">
    <h1 class="text-2xl font-bold mb-4">Chat Session #{{ $chatSession->id }}</h1>
    {{-- <div id="chatBox" class="bg-white p-4 rounded shadow mb-4" style="height: 300px; overflow-y: auto;">
        <!-- Messages will load here -->
    </div> --}}
    <div id="chatBox" class="bg-white p-4 rounded shadow mb-4 h-96 overflow-y-auto">
        <!-- Loading Spinner for Messages -->
        <div id="messageLoading" class="hidden flex items-center justify-center">
            <div class="loader"></div>
        </div>

        {{-- @foreach($chatSession->messages as $message)
            <div class="flex mb-2 {{ $message->sender_id === auth()->id() ? 'justify-end' : 'justify-start' }}">
                <div class="max-w-xs {{ $message->sender_id === auth()->id() ? 'bg-blue-500 text-white' : 'bg-gray-200 text-black' }} p-2 rounded-lg">
                    <p class="font-semibold">{{ $message->sender->name }}</p>
                    <p>{{ $message->message }}</p>
                    @if($message->attachment)
                        <div class="mt-2">
                            <a href="{{ asset($message->attachment) }}" target="_blank" class="text-blue-300 underline">View Attachment</a>
                        </div>
                    @endif
                </div>
            </div>
        @endforeach --}}
    </div>
    <form method="POST" action="/chat/{{ $chatSession->id }}/send" id="chatForm" enctype="multipart/form-data" class="flex items-center">
        @csrf
        <input type="text" id="message" name="message" placeholder="Type your message..." class="border rounded w-full p-2" required>
        <input type="file" id="attachment" name="attachment" class="border rounded ml-2 p-2" accept="image/*,video/*">
        <button type="submit" class="bg-blue-500 text-white p-2 rounded ml-2">Send</button>
    </form>
</div>
<div class="w-1/3 p-4 bg-gray-100 rounded-lg shadow">
    <h2 class="text-xl font-bold mb-2">Tasks</h2>
    <button onclick="openModal()" class="mb-4 bg-blue-500 text-white font-semibold py-2 px-4 rounded-md hover:bg-blue-600 transition duration-200">Add Task</button>
    <div id="taskList" class="mb-4">
        <!-- Task items will be dynamically loaded here -->

        <!-- Loading Spinner for Task List -->
        <div id="taskLoading" class="hidden flex items-center justify-center">
            <div class="loader"></div>
        </div>
    </div>
    
</div>
</div>

<!-- Task Creation Modal -->
<div id="taskModal" class="modal hidden fixed inset-0 bg-gray-600 bg-opacity-50 flex items-center justify-center">
    <div class="bg-white rounded-lg shadow-lg p-6 max-w-md w-full">
        <h2 class="text-2xl font-bold mb-4">Create Task</h2>
        <form id="taskForm">
            <div class="mb-4">
                <label for="taskName" class="block text-sm font-medium text-gray-700">Task Name</label>
                <input type="text" id="taskName" name="taskName" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-2 focus:ring focus:ring-blue-500" required>
            </div>
            <div class="mb-4">
                <label for="stageSelect" class="block text-sm font-medium text-gray-700">Select Stages</label>
                <select id="stageSelect" class="select2" style="width: 100%;">
                    <!-- Options will be populated dynamically -->
                </select>
                <button type="button" id="addStageButton" class="mt-2 bg-blue-500 text-white font-semibold py-2 px-4 rounded-md hover:bg-blue-600 transition duration-200">Add Stage</button>
            </div>
            <div id="stagePositionsContainer" class="mb-4">
                <!-- Added stages will be displayed here -->
            </div>
            <button type="submit" class="w-full bg-green-500 text-white font-semibold py-2 rounded-md hover:bg-green-600 transition duration-200">Create Task</button>
            <button type="button" class="mt-2 w-full bg-gray-300 text-gray-700 font-semibold py-2 rounded-md hover:bg-gray-400 transition duration-200" onclick="closeModal()">Cancel</button>
        </form>
    </div>
</div>

<!-- Stage Management Modal -->
<div id="stageModal" class="modal hidden fixed inset-0 bg-gray-600 bg-opacity-50 flex items-center justify-center">
    <div class="bg-white rounded-lg shadow-lg p-6 max-w-md w-full">
        <h2 class="text-2xl font-bold mb-4">Manage Stages for Task</h2>
        <div id="stageListContainer"></div>
        <div class="mb-4">
            <label for="newStageSelect" class="block text-sm font-medium text-gray-700">Add New Stage</label>
            <select id="newStageSelect" class="select2" style="width: 100%;">
                <!-- Options will be populated dynamically -->
            </select>
            <button type="button" id="addNewStageButton" class="mt-2 bg-blue-500 text-white font-semibold py-2 px-4 rounded-md hover:bg-blue-600 transition duration-200">Add Stage</button>
        </div>
        <button type="button" class="w-full bg-gray-300 text-gray-700 font-semibold py-2 rounded-md hover:bg-gray-400 transition duration-200" onclick="closeStageModal()">Close</button>
    </div>
</div>

    @section('scripts')

    <link href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css" rel="stylesheet" />
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>

    <script>
        function showTaskLoading() {
            const loadingElement = document.getElementById('taskLoading');
            if (loadingElement) {
                loadingElement.classList.remove('hidden');
            }
        }

        function hideTaskLoading() {
            const loadingElement = document.getElementById('taskLoading');
            if (loadingElement) {
                loadingElement.classList.add('hidden');
            }
        }

        function showMessageLoading() {
            const loadingElement = document.getElementById('messageLoading');
            if (loadingElement) {
                loadingElement.classList.remove('hidden');
            }
        }

        function hideMessageLoading() {
            const loadingElement = document.getElementById('messageLoading');
            if (loadingElement) {
                loadingElement.classList.add('hidden');
            }
        }
    </script>


    <script>
        // Use the dynamic chat session ID
        const chatSessionId = {{ $chatSession->id }};
        const customerId = {{ $chatSession->customer_id }}; // Pass the customer ID to JavaScript

        window.Echo = new Echo({
            broadcaster: 'pusher',
            key: '{{ env('PUSHER_APP_KEY') }}',
            cluster: '{{ env('PUSHER_APP_CLUSTER') }}',
            forceTLS: true,
        });

        Echo.connector.pusher.connection.bind('connected', function() {
            console.log('Pusher connected successfully!');
        });

        Echo.connector.pusher.connection.bind('state_change', function(states) {
            console.log('Pusher state changed from', states.previous, 'to', states.current);
        });

        Echo.connector.pusher.connection.bind('error', function(err) {
            console.error('Pusher connection error:', err);
        });
        
        // Subscribe to the private channel for this chat session
        const channel = Echo.private(`chat.${chatSessionId}`);

        channel.listen('.NewMessage', (e) => {
            console.log('New message received:', e.message);
            const chatBox = document.getElementById('chatBox');
            const messageDiv = document.createElement('div');
            messageDiv.className = e.message.sender_id === customerId ? 'message customer' : 'message agent';
            messageDiv.innerHTML = `
                <strong>${e.message.sender.name}</strong>
                <p>${e.message.content}</p>
                <span class="timestamp">${new Date(e.message.created_at).toLocaleString()}</span>
            `;
            chatBox.appendChild(messageDiv);
            chatBox.scrollTop = chatBox.scrollHeight; // Scroll to the bottom
        });

        channel.subscribed(() => {
            console.log('Subscribed to channel: chat.' + chatSessionId);
        });

        function loadMessages() {
            showMessageLoading(); // Show loading spinner for messages
            axios.get(`/chat/${chatSessionId}/messages`)
                .then(response => {
                    const chatBox = document.getElementById('chatBox');
                    chatBox.innerHTML = ''; // Clear existing messages
                    
                    const customerId = response.data.customer_id; // Get customer_id from the response
                    
                    response.data.messages.forEach(message => {
                        const messageDiv = document.createElement('div');
                        messageDiv.className = message.sender_id === customerId ? 'message customer' : 'message agent';
                        messageDiv.innerHTML = `
                            <strong>${message.sender.name}</strong>
                            <p>${message.message}</p>
                            <span class="timestamp">${new Date(message.created_at).toLocaleString()}</span>
                        `;
                        chatBox.appendChild(messageDiv);
                    });
                    chatBox.scrollTop = chatBox.scrollHeight; // Scroll to the bottom
                })
                .catch(error => {
                    console.error('Error loading messages:', error);
                })
                .finally(() => {
                    hideMessageLoading(); // Hide loading spinner regardless of success or failure
                });
        }

        loadMessages();

        // Handle sending messages via AJAX (using axios)
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('chatForm').addEventListener('submit', function(e) {
                e.preventDefault();
                const message = document.getElementById('message').value;
                const attachment = document.getElementById('attachment').files[0];
                const formData = new FormData();
                formData.append('chat_session_id', chatSessionId);
                formData.append('message', message);
                formData.append('attachment', attachment);
                formData.append('type', attachment ? attachment.type.split('/')[0] : 'text');

                axios.post(`/chat/${chatSessionId}/send`, formData, {
                    headers: {
                        'Content-Type': 'multipart/form-data'
                    }
                }).then(response => {
                    document.getElementById('message').value = '';
                    document.getElementById('attachment').value = '';
                }).catch(error => {
                    console.error('Error sending message:', error);
                });
            });
        });


        function loadTasks() {
            showTaskLoading(); // Show loading spinner for tasks
            axios.get(`/chat/${chatSessionId}/tasks`)
                .then(response => {
                    const taskList = document.getElementById('taskList');
                    taskList.innerHTML = ''; // Clear existing tasks
                    response.data.forEach(task => {
                        const taskItem = document.createElement('div');
                        taskItem.className = 'p-2 border-b';
                        taskItem.innerHTML = `
                            <strong>${task.name}</strong> - Status: ${task.status}
                            <button onclick="openStageModal(${task.id})" class="ml-2 bg-blue-500 text-white rounded px-2">Manage Stages</button>
                            <div class="mt-2">
                                ${task.stages.map(stage => `
                                    <div class="flex items-center">
                                        <span class="stage-text" style="${stage.is_completed ? 'text-decoration: line-through;' : ''}">
                                            ${stage.name} - Position: ${stage.position}
                                        </span>
                                        <input type="checkbox" 
                                            ${stage.is_completed ? 'checked' : ''} 
                                            onchange="updateStageStatus(${stage.id}, this.checked); toggleStrikeThrough(this)" 
                                            class="ml-2">
                                    </div>
                                `).join('')}
                            </div>
                        `;
                        taskList.appendChild(taskItem);
                    });
                })
                .catch(error => {
                    console.error('Error loading tasks:', error);
                })
                .finally(() => {
                    hideTaskLoading(); // Hide loading spinner regardless of success or failure
                });
        }

        loadTasks();

        function updateTaskStatus(taskId, status) {
            axios.post(`/tasks/${taskId}/update-status`, { status: status })
                .then(response => {
                    loadTasks();
                })
                .catch(error => {
                    console.error('Error updating task status:', error);
                });
        }


        
    </script>


<script>
    function openModal() {
        document.getElementById('taskModal').classList.remove('hidden');
        loadStages(); // Load stages when opening the modal
    }

    function closeModal() {
        document.getElementById('taskModal').classList.add('hidden');
    }

    function loadStages() {
        axios.get('/stages') // Adjust the endpoint to fetch stages
            .then(response => {
                const stageSelect = document.getElementById('stageSelect');
                stageSelect.innerHTML = ''; // Clear existing options
                response.data.forEach(stage => {
                    const option = document.createElement('option');
                    option.value = stage.id;
                    option.textContent = stage.name;
                    stageSelect.appendChild(option);
                });
                $(stageSelect).select2(); // Initialize Select2
            })
            .catch(error => {
                console.error('Error loading stages:', error);
            });
    }

    const addedStages = new Set(); // To keep track of added stage IDs

    document.getElementById('addStageButton').addEventListener('click', function() {
        const stageSelect = document.getElementById('stageSelect');
        const selectedStageId = stageSelect.value;
        const selectedStageText = stageSelect.options[stageSelect.selectedIndex].text;

        // Check if a stage is selected
        if (!selectedStageId) {
            alert('Please select a stage to add.');
            return;
        }

        // Check if the stage has already been added
        if (addedStages.has(selectedStageId)) {
            alert('This stage has already been added.');
            return;
        }

        // Add the stage ID to the set
        addedStages.add(selectedStageId);

        const stagePositionsContainer = document.getElementById('stagePositionsContainer');
        const stageRow = document.createElement('div');
        stageRow.className = 'flex items-center mb-2';
        stageRow.innerHTML = `
            <span class="mr-2">${selectedStageText}</span>
            <input type="number" placeholder="Position" class="border border-gray-300 rounded-md shadow-sm p-2 focus:ring focus:ring-blue-500" required>
            <button type="button" class="ml-2 text-red-500" onclick="removeStage(this, '${selectedStageId}')">Remove</button>
        `;
        stagePositionsContainer.appendChild(stageRow);
    });

    // Function to remove a stage
    function removeStage(button, stageId) {
        button.parentElement.remove();
        addedStages.delete(stageId); // Remove the stage ID from the set
    }


    document.getElementById('taskForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const taskName = document.getElementById('taskName').value;
        const stageRows = document.querySelectorAll('#stagePositionsContainer > div');
        const stagesWithPositions = [];

        stageRows.forEach(row => {
            const positionInput = row.querySelector('input[type="number"]');
            const stageName = row.querySelector('span').textContent; // Get the stage name
            const position = positionInput.value;

            stagesWithPositions.push({ name: stageName, position: parseInt(position) });
        });

        axios.post(`/chat/${chatSessionId}/tasks`, { name: taskName, stages: stagesWithPositions })
            .then(response => {
                loadTasks(); // Reload tasks after creating a new task
                closeModal(); // Close the modal
                document.getElementById('taskName').value = ''; // Reset the task name
                document.getElementById('stagePositionsContainer').innerHTML = ''; // Clear position inputs
                addedStages.clear(); // Clear the added stages set
            })
            .catch(error => {
                console.error('Error creating task:', error);
            });
    });
    </script>

    <script>
        
        let currentTaskId = null;

        function openStageModal(taskId) {
            currentTaskId = taskId;
            document.getElementById('stageModal').classList.remove('hidden');
            loadStagesForUpdateModal(); // Load stages for the select dropdown
            loadTaskStages(taskId); // Load existing stages for the task
        }

        function closeStageModal() {
            document.getElementById('stageModal').classList.add('hidden');
            loadTasks(); // Refresh the task list
        }

        function loadStagesForUpdateModal() {
            axios.get('/stages') // Adjust the endpoint to fetch stages
                .then(response => {
                    const newStageSelect = document.getElementById('newStageSelect');
                    newStageSelect.innerHTML = ''; // Clear existing options
                    response.data.forEach(stage => {
                        const option = document.createElement('option');
                        option.value = stage.id;
                        option.textContent = stage.name;
                        newStageSelect.appendChild(option);
                    });
                    $(newStageSelect).select2(); // Initialize Select2
                })
                .catch(error => {
                    console.error('Error loading stages:', error);
                });
        }

        function loadTaskStages(taskId) {
            axios.get(`/chat/${taskId}/stages`)
                .then(response => {
                    const stageListContainer = document.getElementById('stageListContainer');
                    stageListContainer.innerHTML = ''; // Clear existing stages
                    response.data.forEach(stage => {
                        const stageItem = document.createElement('div');
                        stageItem.className = 'flex items-center mb-2';
                        stageItem.innerHTML = `
                            <span class="mr-2">${stage.name} - Position:</span>
                            <input type="number" value="${stage.position}" class="border border-gray-300 rounded-md shadow-sm p-2 focus:ring focus:ring-blue-500" onchange="updateStagePosition(${stage.id}, this.value)">
                        `;
                        stageListContainer.appendChild(stageItem);
                    });
                })
                .catch(error => {
                    console.error('Error loading task stages:', error);
                });
        }


        document.getElementById('addNewStageButton').addEventListener('click', function() {
            const newStageSelect = document.getElementById('newStageSelect');
            const selectedStageId = newStageSelect.value;
            const selectedStageText = newStageSelect.options[newStageSelect.selectedIndex].text;

            if (selectedStageId) {
                // Check if the stage already exists for this task
                axios.get(`/chat/${currentTaskId}/stages`)
                    .then(response => {
                        const existingStages = response.data.map(stage => stage.name);
                        if (existingStages.includes(selectedStageText)) {
                            alert('This stage has already been added to the task.');
                            return;
                        }

                        // If not, add the new stage
                        axios.post(`/chat/${currentTaskId}/stages`, { stageId: selectedStageId })
                            .then(response => {
                                loadTaskStages(currentTaskId); // Reload stages after adding
                            })
                            .catch(error => {
                                console.error('Error adding new stage:', error);
                            });
                    })
                    .catch(error => {
                        console.error('Error checking existing stages:', error);
                    });
            } else {
                alert('Please select a stage to add.');
            }
        });

        function updateStagePosition(stageId, position) {
            axios.post(`/chat/stages/${stageId}/update-position`, { position: position })
                .then(response => {
                    console.log('Stage position updated successfully:', response.data);
                    loadTasks(); // Refresh the task list after updating the position
                })
                .catch(error => {
                    console.error('Error updating stage position:', error);
                });
        }


        function updateStageStatus(stageId, isCompleted) {
            axios.post(`/chat/stages/${stageId}/update-status`, { is_completed: isCompleted })
            .then(response => {
                console.log('Stage status updated successfully:', response.data);
                loadTasks(); // Refresh the task list after updating the status
            })
            .catch(error => {
                console.error('Error updating stage status:', error);
            });
        }

        function toggleStrikeThrough(checkbox) {
            const stageText = checkbox.parentElement.querySelector('.stage-text');
            if (checkbox.checked) {
                stageText.style.textDecoration = 'line-through'; // Strike-through
            } else {
                stageText.style.textDecoration = 'none'; // Remove strike-through
            }
        }

    </script>


    

    @endsection
    
@endsection