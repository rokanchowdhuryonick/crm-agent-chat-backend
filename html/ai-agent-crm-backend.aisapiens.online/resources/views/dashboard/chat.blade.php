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
    <h1 class="text-2xl font-bold mb-4">
    {{ $chatSession->name ?? 'Chat Session ' . $chatSession->uuid }}
    </h1>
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


<!-- New Stage Role Modal -->
<div id="stageRoleModal" class="modal hidden fixed inset-0 bg-gray-600 bg-opacity-50 flex items-center justify-center">
    <div class="bg-white rounded-lg shadow-lg p-6 max-w-md w-full">
        <h2 class="text-2xl font-bold mb-4">Create New Stage</h2>
        <form id="stageRoleForm">
            <input type="hidden" id="newStageName">
            <div class="mb-4">
                <label for="stageRole" class="block text-sm font-medium text-gray-700">Stage Name:</label>
                <p id="displayStageName" class="font-bold mb-2"></p>
            </div>
            <div class="mb-4">
                <label for="stageRole" class="block text-sm font-medium text-gray-700">Role Required:</label>
                <input type="text" id="stageRole" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-2 focus:ring focus:ring-blue-500" required>
            </div>
            <div class="flex justify-between">
                <button type="submit" class="bg-blue-500 text-white font-semibold py-2 px-4 rounded-md hover:bg-blue-600 transition duration-200">Create Stage</button>
                <button type="button" class="bg-gray-300 text-gray-700 font-semibold py-2 px-4 rounded-md hover:bg-gray-400 transition duration-200" onclick="closeStageRoleModal()">Cancel</button>
            </div>
        </form>
    </div>
</div>

    @section('scripts')

    <script src="https://cdn.jsdelivr.net/npm/resumablejs@1/resumable.js"></script>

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
        const chatSessionUuid = '{{ $chatSession->uuid }}';


        // Use the dynamic customer ID
        const customerId = {{ $chatSession->customer_id }}; // Pass the customer ID to JavaScript

        let pendingNewStage = null;
        let pendingStageAction = null;


        window.Echo = new Echo({
            broadcaster: 'pusher',
            key: '{{ config('broadcasting.connections.pusher.key') }}',
            cluster: '{{ config('broadcasting.connections.pusher.options.cluster') }}',
            forceTLS: true,
            authEndpoint: '/broadcasting/auth',
            csrfToken: '{{ csrf_token() }}'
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
        const channel = Echo.private(`chat.${chatSessionUuid}`);

        channel.listen('.NewMessage', (e) => {
            console.log('New message received:', e.message);
            const chatBox = document.getElementById('chatBox');

            // Handle different message types
            if (e.message.type === 'stage' || !e.message.sender_id) {
                // This is a stage update message
                const messageDiv = document.createElement('div');
                messageDiv.className = 'message stage';
                messageDiv.innerHTML = `
                    <code>Triggered By: ${e.message.sender_id? e.message.sender.name :'NULL'}</code>
                    <p>${e.message.message}</p>
                    <span class="timestamp">${new Date(e.message.created_at).toLocaleString()}</span>
                `;
                chatBox.appendChild(messageDiv);
            } else {
                // Regular message
                const messageDiv = document.createElement('div');
                messageDiv.className = e.message.sender_id === customerId ? 'message customer' : 'message agent';
                
                // Handle attachment display based on type
                let attachmentHTML = '';
                if (e.message.attachment) {
                    const attachmentUrl = `/public-files/${e.message.attachment}`;
                    if (e.message.type === 'image') {
                        attachmentHTML = `
                            <div class="attachment-container">
                                <a href="${attachmentUrl}" target="_blank">
                                    <img src="${attachmentUrl}" class="message-attachment">
                                </a>
                            </div>`;
                    } else if (e.message.type === 'video') {
                        attachmentHTML = `
                            <div class="attachment-container">
                                <a href="${attachmentUrl}" target="_blank">
                                    <video controls class="message-attachment">
                                        <source src="${attachmentUrl}">
                                        Your browser does not support the video tag.
                                    </video>
                                </a>
                            </div>`;
                    }
                }

                messageDiv.innerHTML = `
                    <strong>${e.message.sender_id === customerId ? e.message.sender.name : 'AI Agent'}</strong>
                    ${e.message.message ? `<p>${e.message.message}</p>` : ''}
                    ${attachmentHTML}
                    <span class="timestamp">${new Date(e.message.created_at).toLocaleString()}</span>
                `;
                chatBox.appendChild(messageDiv);
            }

            chatBox.scrollTop = chatBox.scrollHeight; // Scroll to the bottom
        });

        channel.subscribed(() => {
            console.log('Subscribed to channel: chat.' + chatSessionUuid);
        });

        function loadMessages() {
            showMessageLoading(); // Show loading spinner for messages
            axios.get(`/chat/${chatSessionUuid}/messages`)
                .then(response => {
                    const chatBox = document.getElementById('chatBox');
                    chatBox.innerHTML = ''; // Clear existing messages
                    
                    const customerId = response.data.customer_id; // Get customer_id from the response
                    
                    response.data.messages.forEach(message => {
                        // Handle different message types
                        if (!message.sender_id || message.type === 'stage') {
                            // Stage update message
                            const messageDiv = document.createElement('div');
                            messageDiv.className = 'message stage';
                            messageDiv.innerHTML = `
                                <code>Triggered By: ${message.sender_id? message.sender.name :'NULL'}</code>
                                <p>${message.message}</p>
                                <span class="timestamp">${new Date(message.created_at).toLocaleString()}</span>
                            `;
                            chatBox.appendChild(messageDiv);
                        } else {
                            // Regular message
                            const messageDiv = document.createElement('div');
                            messageDiv.className = message.sender_id === customerId ? 'message customer' : 'message agent';

                            // Handle attachment display based on type
                            let attachmentHTML = '';
                            if (message.attachment) {
                                // const attachmentUrl = `/storage/${message.attachment}`;
                                const attachmentUrl = `/public-files/${message.attachment}`;

                                if (message.type === 'image') {
                                    attachmentHTML = `
                                        <div class="attachment-container">
                                            <a href="${attachmentUrl}" target="_blank">
                                                <img src="${attachmentUrl}" class="message-attachment">
                                            </a>
                                        </div>`;
                                } else if (message.type === 'video') {
                                    attachmentHTML = `
                                        <div class="attachment-container">
                                            <a href="${attachmentUrl}" target="_blank">
                                                <video controls class="message-attachment">
                                                    <source src="${attachmentUrl}">
                                                    Your browser does not support the video tag.
                                                </video>
                                            </a>
                                        </div>`;
                                }
                            }


                            messageDiv.innerHTML = `
                                <strong>${message.sender_id === customerId ? message.sender.name: 'AI Agent'}</strong>
                                ${message.message ? `<p>${message.message}</p>` : ''}
                                ${attachmentHTML}
                                <span class="timestamp">${new Date(message.created_at).toLocaleString()}</span>
                            `;
                            chatBox.appendChild(messageDiv);
                        }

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

        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('chatForm').addEventListener('submit', function(e) {
                e.preventDefault();
                const messageInput = document.getElementById('message');
                const message = messageInput.value;
                const attachmentInput = document.getElementById('attachment');
                const attachment = attachmentInput.files[0];
                
                if (!message.trim() && !attachment) return; // Don't send empty messages
                
                // OPTIMISTIC UI UPDATE - Immediately show the message
                const chatBox = document.getElementById('chatBox');
                const tempMessageId = 'msg-' + Date.now(); // Temporary ID to identify message
                const messageDiv = document.createElement('div');
                messageDiv.id = tempMessageId;
                messageDiv.className = 'message agent';

                // Add preview of attachment if it exists
                let attachmentPreview = '';
                if (attachment) {
                    const isImage = attachment.type.startsWith('image/');
                    if (isImage) {
                        const objectURL = URL.createObjectURL(attachment);
                        attachmentPreview = `<div class="attachment-preview"><img src="${objectURL}" style="max-width: 200px; max-height: 200px;"></div>`;
                    } else {
                        attachmentPreview = `<div class="attachment-preview"><span>📎 ${attachment.name}</span></div>`;
                    }
                }

                messageDiv.innerHTML = `
                    <strong>AI Agent</strong>
                    <p>${message}</p>
                    ${attachmentPreview}
                    <span class="timestamp">${new Date().toLocaleString()}</span>
                    <span class="sending-indicator">Sending...</span>
                `;
                chatBox.appendChild(messageDiv);
                chatBox.scrollTop = chatBox.scrollHeight;
                
                // Clear input fields immediately
                messageInput.value = '';
                attachmentInput.value = '';
                
                // Then send the message to the server
                const formData = new FormData();
                // formData.append('chat_session_id', chatSessionId);
                if (message) formData.append('message', message);
                if (attachment) formData.append('attachment', attachment);
                
                // Determine message type based on attachment
                let messageType = 'text';
                if (attachment) {
                    messageType = attachment.type.startsWith('image/') ? 'image' : 'video';
                }
                formData.append('type', messageType);
                
                axios.post(`/chat/${chatSessionUuid}/send`, formData, {
                    headers: {
                        'Content-Type': 'multipart/form-data'
                    }
                }).then(response => {
                    // Success - remove the sending indicator
                    const sentMessage = document.getElementById(tempMessageId);
                    if (sentMessage) {
                        const indicator = sentMessage.querySelector('.sending-indicator');
                        if (indicator) indicator.remove();
                        // If there was an attachment, replace the preview with the actual image/video
                        if (response.data.attachment_url) {
                            const attachmentPreview = sentMessage.querySelector('.attachment-preview');
                            if (attachmentPreview) {
                                if (messageType === 'image') {
                                    attachmentPreview.innerHTML = `<a href="${response.data.attachment_url}" target="_blank">
                                        <img src="${response.data.attachment_url}" style="max-width: 200px; max-height: 200px;">
                                    </a>`;
                                } else {
                                    attachmentPreview.innerHTML = `<a href="${response.data.attachment_url}" target="_blank">
                                        <video controls style="max-width: 200px; max-height: 200px;">
                                            <source src="${response.data.attachment_url}" type="${attachment.type}">
                                        </video>
                                    </a>`;
                                }
                            }
                        }
                    }
                }).catch(error => {
                    // Show error state on the message
                    const sentMessage = document.getElementById(tempMessageId);
                    if (sentMessage) {
                        const indicator = sentMessage.querySelector('.sending-indicator');
                        if (indicator) {
                            indicator.textContent = 'Failed to send. Tap to retry.';
                            indicator.classList.add('error');
                            indicator.onclick = () => retryMessage(message, attachment, tempMessageId);
                        }
                    }
                    console.error('Error sending message:', error);
                });
            });
        });

        // Function to retry sending failed messages
        function retryMessage(message, attachment, messageId) {
            // Implementation of retry logic here
            console.log('Retrying message:', message, attachment, messageId);
            const sentMessage = document.getElementById(messageId);
            if (sentMessage) {
                const indicator = sentMessage.querySelector('.sending-indicator');
                if (indicator) {
                    indicator.textContent = 'Retrying...';
                    indicator.classList.remove('error');
                }
            }
            
            // Prepare form data
            const formData = new FormData();
            // formData.append('chat_session_id', chatSessionId);
            formData.append('message', message);
            
            if (attachment) {
                formData.append('attachment', attachment);
                formData.append('type', attachment.type.split('/')[0]);
            } else {
                formData.append('type', 'text');
            }
            
            // Try sending again
            axios.post(`/chat/${chatSessionUuis}/send`, formData, {
                headers: {
                    'Content-Type': 'multipart/form-data'
                }
            }).then(response => {
                // Success - remove the sending indicator
                const sentMessage = document.getElementById(messageId);
                if (sentMessage) {
                    const indicator = sentMessage.querySelector('.sending-indicator');
                    if (indicator) indicator.remove();
                }
            }).catch(error => {
                // Show error state on the message again
                const sentMessage = document.getElementById(messageId);
                if (sentMessage) {
                    const indicator = sentMessage.querySelector('.sending-indicator');
                    if (indicator) {
                        indicator.textContent = 'Failed to send. Tap to retry.';
                        indicator.classList.add('error');
                    }
                }
                console.error('Error retrying message:', error);
            });
        }


        function loadTasks() {
            showTaskLoading(); // Show loading spinner for tasks
            axios.get(`/chat/${chatSessionUuid}/tasks`)
                .then(response => {
                    const taskList = document.getElementById('taskList');
                    taskList.innerHTML = ''; // Clear existing tasks
                    
                    // Create main container
                    const taskContainer = document.createElement('div');
                    taskContainer.className = 'task-container';
                    
                    response.data.forEach(task => {
                        // Create task card
                        const taskCard = document.createElement('div');
                        taskCard.className = 'task-card';
                        
                        // Create task header
                        const taskHeader = document.createElement('div');
                        taskHeader.className = 'task-header';
                        
                        // Add title
                        const taskTitle = document.createElement('h2');
                        taskTitle.className = 'task-title';
                        taskTitle.textContent = task.name;
                        
                        // Add status
                        const taskStatus = document.createElement('span');
                        taskStatus.className = `task-status ${task.status.toLowerCase()}`;
                        taskStatus.textContent = task.status.toUpperCase();
                        
                        // Append title and status to header
                        taskHeader.appendChild(taskTitle);
                        taskHeader.appendChild(taskStatus);
                        
                        // Create manage stages button
                        const manageButton = document.createElement('button');
                        manageButton.className = 'manage-stages';
                        manageButton.textContent = 'Manage Stages';
                        manageButton.onclick = () => openStageModal(task.id);
                        
                        // Create stage list container
                        const stageList = document.createElement('div');
                        stageList.className = 'stage-list';
                        
                        // Add stages
                        task.stages.forEach(stage => {
                            const stageItem = document.createElement('div');
                            stageItem.className = stage.is_completed ? 'stage-item completed' : 'stage-item';
                            
                            // Stage name
                            const stageName = document.createElement('span');
                            stageName.className = 'stage-name';
                            stageName.textContent = stage.name;
                            // Apply strike-through if completed
                            if (stage.is_completed) {
                                stageName.style.textDecoration = 'line-through';
                            }
                            
                            // Stage position
                            const stagePosition = document.createElement('span');
                            stagePosition.className = 'stage-position';
                            stagePosition.textContent = `Position: ${stage.position}`;
                            
                            // Checkbox
                            const checkbox = document.createElement('input');
                            checkbox.type = 'checkbox';
                            checkbox.checked = stage.is_completed;
                            checkbox.onchange = function() {
                                updateStageStatus(stage.id, this.checked);
                                toggleStrikeThrough(this);
                            };
                            
                            // Append all elements to stage item
                            stageItem.appendChild(stageName);
                            stageItem.appendChild(stagePosition);
                            stageItem.appendChild(checkbox);
                            
                            // Add stage item to stage list
                            stageList.appendChild(stageItem);
                        });
                        
                        // Assemble the task card
                        taskCard.appendChild(taskHeader);
                        taskCard.appendChild(manageButton);
                        taskCard.appendChild(stageList);
                        
                        // Add task card to container
                        taskContainer.appendChild(taskCard);
                    });
                    
                    // Add the container to the task list
                    taskList.appendChild(taskContainer);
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
        axios.get('/get-stages') // Adjust the endpoint to fetch stages
            .then(response => {
                const stageSelect = document.getElementById('stageSelect');
                stageSelect.innerHTML = ''; // Clear existing options
                response.data.forEach(stage => {
                    const option = document.createElement('option');
                    option.value = stage.id;
                    option.textContent = stage.name;
                    stageSelect.appendChild(option);
                });
                // $(stageSelect).select2(); // Initialize Select2
                // Initialize Select2 with tags option
                $(stageSelect).select2({
                    tags: true,
                    createTag: function(params) {
                        return {
                            id: 'new:' + params.term,
                            text: params.term,
                            newTag: true
                        }
                    }
                });
            })
            .catch(error => {
                console.error('Error loading stages:', error);
            });
    }

    const addedStages = new Set(); // To keep track of added stage IDs

    document.getElementById('addStageButton').addEventListener('click', function() {
        const stageSelect = document.getElementById('stageSelect');
        const selectedOption = stageSelect.options[stageSelect.selectedIndex];
        const selectedValue = selectedOption.value;
        
        // Check if this is a new tag
        if (selectedValue.startsWith('new:')) {
            const stageName = selectedValue.replace('new:', '');
            pendingNewStage = stageName;
            pendingStageAction = 'add-to-task';
            
            // Show the role input modal
            document.getElementById('newStageName').value = stageName;
            document.getElementById('displayStageName').textContent = stageName;
            document.getElementById('stageRoleModal').classList.remove('hidden');
            return;
        }

        const selectedStageId = selectedOption.value;
        const selectedStageText = selectedOption.text;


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

        axios.post(`/chat/${sessionUuid}/tasks`, { name: taskName, stages: stagesWithPositions })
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
            axios.get('/get-stages') // Adjust the endpoint to fetch stages
                .then(response => {
                    const newStageSelect = document.getElementById('newStageSelect');
                    newStageSelect.innerHTML = ''; // Clear existing options
                    response.data.forEach(stage => {
                        const option = document.createElement('option');
                        option.value = stage.id;
                        option.textContent = stage.name;
                        newStageSelect.appendChild(option);
                    });
                    // $(newStageSelect).select2(); // Initialize Select2
                    // Initialize Select2 with tags option
                    $(newStageSelect).select2({
                        tags: true,
                        createTag: function(params) {
                            return {
                                id: 'new:' + params.term,
                                text: params.term,
                                newTag: true
                            }
                        }
                    });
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
            const selectedOption = newStageSelect.options[newStageSelect.selectedIndex];
            const selectedValue = selectedOption.value;
            
            // Check if this is a new tag
            if (selectedValue.startsWith('new:')) {
                const stageName = selectedValue.replace('new:', '');
                pendingNewStage = stageName;
                pendingStageAction = 'add-to-task-stage';
                
                // Show the role input modal
                document.getElementById('newStageName').value = stageName;
                document.getElementById('displayStageName').textContent = stageName;
                document.getElementById('stageRoleModal').classList.remove('hidden');
                return;
            }
            
            const selectedStageId = selectedOption.value;
            const selectedStageText = selectedOption.text;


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
            // Get the parent stage-item element
            const stageItem = checkbox.closest('.stage-item');
            // Get the stage name element inside the stage item
            const stageName = stageItem.querySelector('.stage-name');
            
            if (checkbox.checked) {
                // Apply strike-through style directly to the stage name
                stageName.style.textDecoration = 'line-through';
                stageItem.classList.add('completed');
            } else {
                // Remove strike-through style
                stageName.style.textDecoration = 'none';
                stageItem.classList.remove('completed');
            }
        }


        // Handle the stage role form submission
        document.getElementById('stageRoleForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const stageName = document.getElementById('newStageName').value;
            const stageRole = document.getElementById('stageRole').value;
            
            if (!stageName || !stageRole) {
                alert('Both stage name and role are required.');
                return;
            }
            
            // Create the new stage
            axios.post('/stages', {
                name: stageName,
                stage_role: stageRole
            })
            .then(response => {
                const newStage = response.data;
                closeStageRoleModal();
                
                // Handle different contexts
                if (pendingStageAction === 'add-to-task') {
                    // Add to task creation form
                    const stagePositionsContainer = document.getElementById('stagePositionsContainer');
                    const stageRow = document.createElement('div');
                    stageRow.className = 'flex items-center mb-2';
                    stageRow.innerHTML = `
                        <span class="mr-2">${newStage.name}</span>
                        <input type="number" placeholder="Position" class="border border-gray-300 rounded-md shadow-sm p-2 focus:ring focus:ring-blue-500" required>
                        <button type="button" class="ml-2 text-red-500" onclick="removeStage(this, '${newStage.id}')">Remove</button>
                    `;
                    stagePositionsContainer.appendChild(stageRow);
                    addedStages.add(newStage.id.toString());
                } else if (pendingStageAction === 'add-to-task-stage') {
                    // Add to existing task
                    axios.post(`/chat/${currentTaskId}/stages`, { stageId: newStage.id })
                        .then(response => {
                            loadTaskStages(currentTaskId);
                        })
                        .catch(error => {
                            console.error('Error adding new stage to task:', error);
                        });
                }
                
                // Reload stages in both dropdowns
                loadStages();
                if (document.getElementById('stageModal').classList.contains('hidden') === false) {
                    loadStagesForUpdateModal();
                }
            })
            .catch(error => {
                console.error('Error creating new stage:', error);
                alert('Failed to create new stage.');
            });
        });

        function closeStageRoleModal() {
            document.getElementById('stageRoleModal').classList.add('hidden');
            document.getElementById('stageRole').value = '';
            pendingNewStage = null;
            pendingStageAction = null;
        }

    </script>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Only allow video/image files
        const allowedTypes = ['video/', 'image/'];
    
        // Initialize Resumable.js
        const r = new Resumable({
            target: `/chat/${chatSessionUuid}/upload-chunk`,
            query: {_token: '{{ csrf_token() }}'}, // Laravel CSRF
            chunkSize: 5 * 1024 * 1024, // 5MB per chunk
            simultaneousUploads: 1,
            testChunks: false,
            throttleProgressCallbacks: 1,
            maxFiles: 1,
            maxFileSize: 1024 * 1024 * 1024, // 1GB
            fileType: ['mp4','mov','avi','mkv','webm','jpg','jpeg','png','gif']
        });
    
        // Assign browse button
        r.assignBrowse(document.getElementById('attachment'));
    
        // Show progress bar under the message being sent
        r.on('fileAdded', function(file) {
            // Hide the normal form submit
            document.getElementById('chatForm').onsubmit = (e) => e.preventDefault();
    
            // Show optimistic UI message
            const chatBox = document.getElementById('chatBox');
            const tempId = 'msg-' + Date.now();
            const message = document.getElementById('message').value;
            let preview = '';
            if (file.file.type.startsWith('image/')) {
                preview = `<img src="${URL.createObjectURL(file.file)}" style="max-width:200px;max-height:200px;">`;
            } else {
                preview = `<span>📎 ${file.file.name}</span>`;
            }
            chatBox.insertAdjacentHTML('beforeend', `
                <div id="${tempId}" class="message agent">
                    <strong>AI Agent</strong>
                    <p>${message}</p>
                    <div class="attachment-preview">${preview}</div>
                    <div class="progress-container"><progress value="0" max="100" style="width:200px;"></progress> <span class="progress-label">0%</span></div>
                    <span class="sending-indicator">Uploading...</span>
                </div>
            `);
            chatBox.scrollTop = chatBox.scrollHeight;
    
            // Start upload
            r.opts.query.message = message;
            r.opts.query.type = file.file.type.startsWith('image/') ? 'image' : 'video';
            r.opts.query.temp_id = tempId;
            r.upload();
        });
    
        r.on('fileProgress', function(file) {
            // Update progress bar
            const tempId = r.opts.query.temp_id;
            const progress = Math.floor(file.progress() * 100);
            const progressBar = document.querySelector(`#${tempId} .progress-container progress`);
            const progressLabel = document.querySelector(`#${tempId} .progress-label`);
            if (progressBar && progressLabel) {
                progressBar.value = progress;
                progressLabel.textContent = progress + '%';
            }
        });
    
        r.on('fileSuccess', function(file, response) {
            const tempId = r.opts.query.temp_id;
            const sentMessage = document.getElementById(tempId);
            if (sentMessage) {
                sentMessage.querySelector('.sending-indicator').remove();
                sentMessage.querySelector('.progress-container').remove();
                // Replace preview with actual link
                const res = JSON.parse(response);
                if (res.attachment_url) {
                    const preview = sentMessage.querySelector('.attachment-preview');
                    if (r.opts.query.type === 'image') {
                        preview.innerHTML = `<a href="${res.attachment_url}" target="_blank"><img src="${res.attachment_url}" style="max-width:200px;max-height:200px;"></a>`;
                    } else {
                        preview.innerHTML = `<a href="${res.attachment_url}" target="_blank"><video controls style="max-width:200px;max-height:200px;"><source src="${res.attachment_url}"></video></a>`;
                    }
                }
            }
            // Reset form
            document.getElementById('message').value = '';
            document.getElementById('attachment').value = '';
            document.getElementById('chatForm').onsubmit = null;
        });
    
        r.on('fileError', function(file, message) {
            const tempId = r.opts.query.temp_id;
            const sentMessage = document.getElementById(tempId);
            if (sentMessage) {
                sentMessage.querySelector('.sending-indicator').textContent = 'Failed to upload. Tap to retry.';
                sentMessage.querySelector('.sending-indicator').classList.add('error');
            }
            alert('Upload failed: ' + message);
        });
    });
    </script>


    

    @endsection
    
@endsection