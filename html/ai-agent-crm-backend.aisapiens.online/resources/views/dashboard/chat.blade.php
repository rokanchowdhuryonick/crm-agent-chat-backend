@extends('layouts.app')

@section('title', 'Chat Session')

@section('content')

<style>
    /* ... existing styles ... */
    .attachment-container {
        margin-top: 5px;
        max-width: 320px; /* Limit attachment width */
    }
    .attachment-container img,
    .attachment-container video {
        max-width: 100%;
        height: auto;
        border-radius: 5px;
    }
    .processing-indicator,
    .failed-indicator {
        display: flex;
        align-items: center;
        padding: 10px;
        border: 1px solid #eee;
        border-radius: 5px;
        background-color: #f9f9f9;
        color: #666;
        font-size: 0.9em;
    }
    .processing-indicator .loader {
        width: 20px;
        height: 20px;
        border-width: 2px;
        margin-right: 8px;
    }
    .failed-indicator {
        background-color: #fff5f5;
        border-color: #fecaca;
        color: #dc2626;
    }
    .failed-indicator svg { /* Basic error icon */
        width: 20px;
        height: 20px;
        margin-right: 8px;
        fill: currentColor;
    }
    .progress-container {
        margin-top: 5px;
    }
    .sending-indicator.error {
        color: red;
        cursor: pointer;
    }
    /* Add styles for video player if needed */
    .video-js { /* Example for Video.js */
        width: 100%;
        max-width: 320px;
    }

    /* Loader styles (copied from previous version) */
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
    {{-- ... existing HTML structure ... --}}
    <div class="w-2/3 p-4">
        <h1 class="text-2xl font-bold mb-4">
            {{ $chatSession->name ?? 'Chat Session ' . $chatSession->uuid }}
        </h1>
        <div id="chatBox" class="bg-white p-4 rounded shadow mb-4 h-96 overflow-y-auto">
            <!-- Loading Spinner for Messages -->
            <div id="messageLoading" class="hidden flex items-center justify-center">
                <div class="loader"></div>
            </div>
            {{-- Messages will be loaded here by JS --}}
        </div>
        {{-- Resumable Upload Form Area --}}
        <div id="uploadArea">
            <div class="flex items-center">
                <input type="text" id="messageInput" placeholder="Type your message..." class="border rounded w-full p-2">
                {{-- Use a button or div as the browse target for Resumable --}}
                <button type="button" id="browseButton" class="bg-gray-300 text-black p-2 rounded ml-2">Attach</button>
                <button type="button" id="sendMessageButton" class="bg-blue-500 text-white p-2 rounded ml-2">Send</button>
            </div>
            {{-- Hidden file input, Resumable will use it --}}
            <input type="file" id="attachmentInput" style="display: none;" accept="image/*,video/*">
        </div>
        {{-- End Resumable Upload Form Area --}}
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

    {{-- Include Resumable.js --}}
    <script src="https://cdn.jsdelivr.net/npm/resumablejs@1/resumable.js"></script>
    {{-- Include HLS.js (or Video.js) if you need HLS playback --}}
    <script src="https://cdn.jsdelivr.net/npm/hls.js@latest"></script>
    {{-- Include Select2, jQuery etc. --}}
    <link href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css" rel="stylesheet" />
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>

    <script>
        // --- Loading Indicator Helpers --- (Copied from previous version)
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

        // --- Constants and Setup --- (Copied and updated)
        const chatSessionId = {{ $chatSession->id }};
        const chatSessionUuid = '{{ $chatSession->uuid }}';
        const customerId = {{ $chatSession->customer_id }}; // Assuming this is correct
        const currentUserId = {{ auth()->id() }}; // ID of the currently logged-in user (agent/admin)
        let pendingNewStage = null;
        let pendingStageAction = null;

        // --- Echo Setup --- (Copied from previous version)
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

        const channel = Echo.private(`chat.${chatSessionUuid}`);

        channel.subscribed(() => {
            console.log('Subscribed to channel: chat.' + chatSessionUuid);
        });

        // --- Helper Function to Render Attachments --- (New)
        function renderMessageAttachment(message) {
            if (!message.attachment_original_path && !message.attachment_processed_path && !message.attachment) {
                return ''; // No attachment data
            }

            let attachmentHTML = '';
            // Use new CDN URLs if available, otherwise fallback to old attachment path for compatibility
            const thumbnailUrl = message.thumbnail_url;
            const attachmentUrl = message.attachment_url;
            const oldAttachmentUrl = message.attachment ? `/public-files/${message.attachment}` : null;

            const status = message.processing_status || 'completed'; // Default to completed if status is missing

            switch (status) {
                case 'pending':
                case 'processing':
                    attachmentHTML = `
                        <div class="processing-indicator">
                            <div class="loader" style="width: 20px; height: 20px; border-width: 2px;"></div>
                            <span>Processing ${message.type}...</span>
                        </div>
                    `;
                    // Optionally show thumbnail during processing if available
                    if (thumbnailUrl) {
                        attachmentHTML = `
                            <div class="attachment-preview" style="position: relative; display: inline-block;">
                                <img src="${thumbnailUrl}" style="max-width: 150px; max-height: 150px; opacity: 0.5;">
                                <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%);">
                                    <div class="loader" style="width: 20px; height: 20px; border-width: 2px;"></div>
                                </div>
                            </div>
                            <div>Processing ${message.type}...</div>
                        `;
                    }
                    break;

                case 'completed':
                    const finalUrl = attachmentUrl || oldAttachmentUrl;
                    if (!finalUrl) {
                         attachmentHTML = `<div class="failed-indicator">Missing attachment URL.</div>`;
                         break;
                    }
                    if (message.type === 'image') {
                        attachmentHTML = `
                            <a href="${finalUrl}" target="_blank" rel="noopener noreferrer">
                                <img src="${thumbnailUrl || finalUrl}" alt="Chat Attachment">
                            </a>`;
                    } else if (message.type === 'video') {
                        // Basic video tag setup for HLS.js
                        attachmentHTML = `
                            <video id="video-${message.id || message.temp_id}" class="video-js" controls preload="metadata" poster="${thumbnailUrl || ''}" width="320" height="180">
                                <source src="${finalUrl}" type="${attachmentUrl ? 'application/x-mpegURL' : 'video/mp4'}"> <!-- Adjust type based on URL source -->
                                Your browser does not support the video tag or HLS playback.
                            </video>`;
                        // Add HLS.js initialization logic after appending if it's an HLS URL
                        if (attachmentUrl) {
                            setTimeout(() => initializeHlsPlayer(`video-${message.id || message.temp_id}`), 0);
                        }
                    } else { // Fallback for other types or old text messages with attachment paths
                         attachmentHTML = `<a href="${finalUrl}" target="_blank" rel="noopener noreferrer">View Attachment</a>`;
                    }
                    break;

                case 'failed':
                    attachmentHTML = `
                        <div class="failed-indicator">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path d="M10 18a8 8 0 100-16 8 8 0 000 16zm-1-9V5h2v4h-2zm0 4V11h2v2h-2z"/></svg>
                            <span>Processing failed. ${message.processing_error ? message.processing_error.substring(0, 50)+'...' : ''}</span>
                        </div>`;
                    break;

                default: // Should not happen, but handle defensively
                    attachmentHTML = `<div>Attachment status unknown.</div>`;
            }

            return `<div class="attachment-container">${attachmentHTML}</div>`;
        }

        // --- Helper Function to Initialize HLS Player --- (New)
        function initializeHlsPlayer(videoId) {
            const videoElement = document.getElementById(videoId);
            if (!videoElement) return;
            const sourceElement = videoElement.querySelector('source');
            if (!sourceElement || !sourceElement.src) return;

            // Only use HLS.js if the source type indicates HLS
            if (sourceElement.type === 'application/x-mpegURL') {
                if (Hls.isSupported()) {
                    const hls = new Hls();
                    hls.loadSource(sourceElement.src);
                    hls.attachMedia(videoElement);
                    hls.on(Hls.Events.MANIFEST_PARSED, function() {
                      // videoElement.play(); // Optional: auto-play
                    });
                     hls.on(Hls.Events.ERROR, function (event, data) {
                        if (data.fatal) {
                            console.error('HLS Fatal Error:', data);
                            // Handle fatal errors, maybe show a message
                        } else {
                            console.warn('HLS Non-Fatal Error:', data);
                        }
                    });
                } else if (videoElement.canPlayType('application/vnd.apple.mpegurl')) {
                    // Native HLS support (e.g., Safari)
                    // videoElement.play(); // Optional: auto-play
                } else {
                     console.warn("HLS.js is not supported in this browser.");
                     // Optionally display a message to the user
                }
            }
        }

        // --- Update Message Rendering --- (New combined logic)
        function renderSingleMessage(message, customerId) {
            const messageDiv = document.createElement('div');
            // Use final message ID if available, otherwise keep temporary ID
            messageDiv.id = message.temp_id ? message.temp_id : `msg-${message.id}`;
            // Determine if the sender is the current logged-in user (agent/admin)
            const isCurrentUserSender = message.sender_id === currentUserId;
            const isCustomerSender = message.sender_id === customerId;
            const isSystemMessage = !message.sender_id;

            // Basic structure and styling
            let justifyClass = 'justify-start';
            let bgClass = 'bg-gray-200 text-black';
            if (isCurrentUserSender) {
                justifyClass = 'justify-end';
                bgClass = 'bg-blue-500 text-white';
            } else if (isSystemMessage) {
                justifyClass = 'justify-center'; // Center system messages
                bgClass = 'bg-yellow-100 text-yellow-800 text-sm italic'; // Style for system/stage messages
            }

            messageDiv.className = `flex mb-2 ${justifyClass}`;

            let senderName = 'System'; // Default for system messages
            if (message.sender) {
                senderName = isCurrentUserSender ? 'You' : message.sender.name;
            } else if (isCustomerSender) {
                // Attempt to get customer name if sender object is missing but ID matches
                // This might require fetching customer details separately if not always loaded
                senderName = 'Customer'; // Placeholder
            }

            // Render attachment based on status and type
            const attachmentHTML = renderMessageAttachment(message);

            // Inner content
            messageDiv.innerHTML = `
                <div class="max-w-xs ${bgClass} p-2 rounded-lg shadow">
                    ${!isSystemMessage ? `<p class="font-semibold text-sm mb-1">${senderName}</p>` : ''} <!-- Hide sender name for system messages -->
                    ${message.message ? `<p class="text-sm">${message.message}</p>` : ''}
                    ${attachmentHTML}
                    <div class="text-xs text-right mt-1 ${isCurrentUserSender ? 'text-blue-200' : (isSystemMessage ? 'text-yellow-600' : 'text-gray-500') }">
                        ${new Date(message.created_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}
                        ${message.temp_id && message.status !== 'failed' ? '<span class="sending-indicator ml-1">Sending...</span>' : ''}
                        ${message.temp_id && message.status === 'failed' ? '<span class="sending-indicator error ml-1" onclick="retryFailedUpload(\''+message.temp_id+'\')">Failed (Retry)</span>' : ''} <!-- Add retry handler -->
                    </div>
                </div>
            `;

            // Add progress bar container if it's an optimistic message with an upload
             if (message.temp_id && message.show_progress) {
                 const innerDiv = messageDiv.querySelector('.max-w-xs'); // Find the inner div
                 innerDiv.insertAdjacentHTML('beforeend', `
                     <div class="progress-container mt-1">
                         <progress value="0" max="100" style="width:100%; height: 5px;"></progress>
                         <span class="progress-label text-xs ${isCurrentUserSender ? 'text-blue-200' : 'text-gray-500'}">0%</span>
                     </div>
                 `);
             }

            return messageDiv;
        }

        // --- Update Echo Listener --- (New combined logic)
        channel.listen('.NewMessage', (e) => {
            console.log('New message or update received:', e.message);
            const chatBox = document.getElementById('chatBox');
            const messageData = e.message;
            const messageId = messageData.id;
            const existingMessageElement = document.getElementById(`msg-${messageId}`);

            if (existingMessageElement) {
                // --- Update existing message --- (Likely due to processing completion/failure)
                console.log(`Updating existing message element: msg-${messageId}`);
                // Re-render the whole message content for simplicity, ensuring status updates are reflected
                const updatedMessageDiv = renderSingleMessage(messageData, customerId);
                existingMessageElement.replaceWith(updatedMessageDiv);

            } else {
                // --- Append new message --- (Could be text, or initial state of an upload)
                console.log(`Appending new message: msg-${messageId}`);
                const messageDiv = renderSingleMessage(messageData, customerId);
                chatBox.appendChild(messageDiv);
            }

            chatBox.scrollTop = chatBox.scrollHeight; // Scroll to the bottom
        });

        // --- Update loadMessages --- (New combined logic)
        function loadMessages() {
            showMessageLoading();
            axios.get(`/chat/${chatSessionUuid}/messages`)
                .then(response => {
                    const chatBox = document.getElementById('chatBox');
                    chatBox.innerHTML = ''; // Clear existing messages

                    const customerId = response.data.customer_id;

                    response.data.messages.forEach(message => {
                        const messageDiv = renderSingleMessage(message, customerId);
                        chatBox.appendChild(messageDiv);
                    });
                    chatBox.scrollTop = chatBox.scrollHeight;
                })
                .catch(error => {
                    console.error('Error loading messages:', error);
                    const chatBox = document.getElementById('chatBox');
                    chatBox.innerHTML = '<p class="text-red-500 text-center">Failed to load messages.</p>';
                })
                .finally(() => {
                    hideMessageLoading();
                });
        }

        loadMessages(); // Initial load

        // --- Resumable.js Setup --- (New)
        document.addEventListener('DOMContentLoaded', function() {
            const messageInput = document.getElementById('messageInput');
            const browseButton = document.getElementById('browseButton');
            const attachmentInput = document.getElementById('attachmentInput'); // Hidden input
            const sendMessageButton = document.getElementById('sendMessageButton');

            // Store file data associated with temp IDs for retry
            const optimisticUploads = {};

            const r = new Resumable({
                target: `/chat/${chatSessionUuid}/upload-chunk`,
                query: {_token: '{{ csrf_token() }}'},
                chunkSize: 5 * 1024 * 1024, // 5MB
                simultaneousUploads: 1,
                testChunks: false,
                throttleProgressCallbacks: 1,
                maxFiles: 1,
                maxFileSize: 1024 * 1024 * 1024, // 1GB
                fileType: ['mp4','mov','avi','mkv','webm','jpg','jpeg','png','gif'], // Allowed types
                generateUniqueIdentifier: function(file){ // Use timestamp + filename for identifier
                    return Date.now() + '-' + file.name.replace(/[^a-zA-Z0-9_-]/g, '');
                }
            });

            // Assign browse targets
            r.assignBrowse(browseButton);
            r.assignBrowse(attachmentInput); // Can assign to hidden input too

            let currentFile = null; // Track the file being uploaded

            r.on('fileAdded', function(file) {
                console.log('Resumable file added:', file.fileName);
                currentFile = file; // Store the file object
                // Optionally update UI to show selected file name
                browseButton.textContent = file.fileName.substring(0, 15) + '...';
                // Disable send button until upload starts or is cancelled
                sendMessageButton.disabled = true;
                sendMessageButton.textContent = 'Uploading...';

                // Show optimistic UI immediately
                const tempId = addOptimisticMessage(file);
                optimisticUploads[tempId] = { file: file, message: messageInput.value }; // Store for retry

                // Start the upload
                r.opts.query.message = messageInput.value; // Get message text at time of upload start
                r.opts.query.type = file.file.type.startsWith('image/') ? 'image' : 'video';
                r.upload();
            });

            r.on('uploadStart', function(){
                 console.log('Resumable upload started.');
                 // Keep send button disabled during upload
                 sendMessageButton.disabled = true;
                 sendMessageButton.textContent = 'Uploading...';
            });

            r.on('fileProgress', function(file) {
                // Update progress bar in optimistic UI
                const tempId = `msg-temp-${file.uniqueIdentifier}`;
                const progress = Math.floor(file.progress() * 100);
                const progressBar = document.querySelector(`#${tempId} .progress-container progress`);
                const progressLabel = document.querySelector(`#${tempId} .progress-label`);
                if (progressBar && progressLabel) {
                    progressBar.value = progress;
                    progressLabel.textContent = progress + '%';
                }
            });

            r.on('fileSuccess', function(file, response) {
                console.log('Resumable file success:', file.fileName, 'Response:', response);
                const tempId = `msg-temp-${file.uniqueIdentifier}`;
                const optimisticMessage = document.getElementById(tempId);
                delete optimisticUploads[tempId]; // Remove from retry map on success
                let res;
                try {
                    res = JSON.parse(response);
                } catch (e) {
                    console.error("Failed to parse fileSuccess response:", response);
                    // Handle error - update UI to show failure
                    if (optimisticMessage) {
                        const indicator = optimisticMessage.querySelector('.sending-indicator');
                        if(indicator) {
                            indicator.textContent = 'Failed (Retry)';
                            indicator.classList.add('error');
                            indicator.onclick = () => retryFailedUpload(tempId); // Add retry handler
                        }
                        const progressContainer = optimisticMessage.querySelector('.progress-container');
                        if(progressContainer) progressContainer.remove();
                    }
                    resetUploadState();
                    return;
                }

                if (optimisticMessage) {
                    // Update the temporary ID to the actual message ID from the response
                    if (res.message_data && res.message_data.id) {
                        optimisticMessage.id = `msg-${res.message_data.id}`;
                        console.log(`Updated optimistic message ID to: msg-${res.message_data.id}`);
                    } else {
                         console.warn("Response did not contain message_data.id, cannot update temp ID.");
                    }

                    // Remove progress bar
                    const progressContainer = optimisticMessage.querySelector('.progress-container');
                    if (progressContainer) progressContainer.remove();

                    // Update status based on response
                    const indicator = optimisticMessage.querySelector('.sending-indicator');
                    if (indicator) {
                        if (res.status === 'uploaded_processing') {
                            indicator.textContent = 'Processing...';
                            // Replace preview with processing state
                            const attachmentContainer = optimisticMessage.querySelector('.attachment-container');
                            if(attachmentContainer) attachmentContainer.innerHTML = renderMessageAttachment(res.message_data); // Render initial processing state

                        } else {
                            // Should ideally not happen if backend always returns uploaded_processing
                            indicator.remove(); // Assume completed if status is not processing
                        }
                    }
                }

                resetUploadState();
            });

            r.on('fileError', function(file, message) {
                console.error('Resumable file error:', file.fileName, 'Message:', message);
                const tempId = `msg-temp-${file.uniqueIdentifier}`;
                const optimisticMessage = document.getElementById(tempId);
                if (optimisticMessage) {
                    const indicator = optimisticMessage.querySelector('.sending-indicator');
                    if (indicator) {
                        indicator.textContent = 'Failed (Retry)';
                        indicator.classList.add('error');
                        indicator.onclick = () => retryFailedUpload(tempId); // Add retry handler
                    }
                    const progressContainer = optimisticMessage.querySelector('.progress-container');
                    if (progressContainer) progressContainer.remove(); // Remove progress on error
                }
                // alert('Upload failed: ' + message); // Maybe avoid alert
                resetUploadState();
            });

            // Handle sending text-only messages
            sendMessageButton.addEventListener('click', function() {
                if (currentFile) {
                    // This button shouldn't be clickable if an upload is in progress,
                    // but handle defensively.
                    console.log("Upload in progress or file selected.");
                    return;
                }

                const message = messageInput.value.trim();
                if (!message) return; // Don't send empty text messages

                // Add optimistic UI for text message
                const tempId = 'msg-temp-' + Date.now();
                const optimisticData = {
                    id: null, // No final ID yet
                    temp_id: tempId,
                    sender_id: currentUserId,
                    sender: { name: 'You' }, // Assuming 'You' for current user
                    message: message,
                    attachment_original_path: null,
                    type: 'text',
                    created_at: new Date().toISOString(),
                    processing_status: 'completed', // Text messages are instantly 'completed'
                    show_progress: false, // No progress bar for text
                    status: 'sending' // Custom status for optimistic UI
                };
                const messageDiv = renderSingleMessage(optimisticData, customerId);
                const chatBox = document.getElementById('chatBox');
                chatBox.appendChild(messageDiv);
                chatBox.scrollTop = chatBox.scrollHeight;

                // Clear input
                messageInput.value = '';

                // Send to backend
                axios.post(`/chat/${chatSessionUuid}/send`, {
                    message: message,
                    type: 'text'
                })
                .then(response => {
                    console.log('Text message sent successfully:', response.data);
                    // Update optimistic message ID and remove sending indicator
                    const sentMessage = document.getElementById(tempId);
                    if (sentMessage && response.data.data && response.data.data.id) {
                        sentMessage.id = `msg-${response.data.data.id}`;
                        const indicator = sentMessage.querySelector('.sending-indicator');
                        if (indicator) indicator.remove();
                    }
                })
                .catch(error => {
                    console.error('Error sending text message:', error);
                    // Update optimistic message to show error
                    const sentMessage = document.getElementById(tempId);
                    if (sentMessage) {
                        const indicator = sentMessage.querySelector('.sending-indicator');
                        if (indicator) {
                            indicator.textContent = 'Failed';
                            indicator.classList.add('error');
                        }
                    }
                });
            });

            function addOptimisticMessage(file) {
                const chatBox = document.getElementById('chatBox');
                const tempId = `msg-temp-${file.uniqueIdentifier}`;
                const messageText = messageInput.value; // Get message text at time of adding

                let previewHTML = '';
                if (file.file.type.startsWith('image/')) {
                    previewHTML = `<img src="${URL.createObjectURL(file.file)}" style="max-width: 150px; max-height: 150px; opacity: 0.8;">`;
                } else if (file.file.type.startsWith('video/')) {
                     previewHTML = `<video src="${URL.createObjectURL(file.file)}" style="max-width: 150px; max-height: 150px; opacity: 0.8;" controls muted></video>`; // Show small video preview
                } else {
                    previewHTML = `<span>📎 ${file.fileName}</span>`;
                }

                const optimisticData = {
                    id: null, // No final ID yet
                    temp_id: tempId,
                    sender_id: currentUserId,
                    sender: { name: 'You' },
                    message: messageText,
                    attachment_original_path: 'local', // Indicate it's local for now
                    type: file.file.type.startsWith('image/') ? 'image' : 'video',
                    created_at: new Date().toISOString(),
                    processing_status: 'pending', // Starts as pending upload
                    show_progress: true, // Show progress bar
                    status: 'uploading' // Custom status
                };

                 // Use renderSingleMessage but pass optimistic data
                 const messageDiv = renderSingleMessage(optimisticData, customerId);
                 // Override attachment area with local preview initially
                 const attachmentContainer = messageDiv.querySelector('.attachment-container');
                 if(attachmentContainer) attachmentContainer.innerHTML = previewHTML;

                chatBox.appendChild(messageDiv);
                chatBox.scrollTop = chatBox.scrollHeight;

                // Clear message input after adding optimistic UI
                messageInput.value = '';
                return tempId; // Return the tempId used
            }

            function resetUploadState() {
                 currentFile = null;
                 attachmentInput.value = ''; // Clear hidden file input
                 browseButton.textContent = 'Attach'; // Reset button text
                 sendMessageButton.disabled = false; // Re-enable send button
                 sendMessageButton.textContent = 'Send';
                 // Ensure Resumable knows the file is done
                 r.files = [];
            }

            // --- Retry Logic --- (New)
            window.retryFailedUpload = function(tempId) {
                const uploadData = optimisticUploads[tempId];
                if (!uploadData || !uploadData.file) {
                    console.error("Could not find upload data to retry for:", tempId);
                    return;
                }

                const optimisticMessage = document.getElementById(tempId);
                if (optimisticMessage) {
                    // Reset UI to uploading state
                    const indicator = optimisticMessage.querySelector('.sending-indicator');
                    if (indicator) {
                        indicator.textContent = 'Retrying...';
                        indicator.classList.remove('error');
                        indicator.onclick = null; // Remove retry handler while retrying
                    }
                    // Re-add progress bar if it was removed
                    if (!optimisticMessage.querySelector('.progress-container')) {
                        const innerDiv = optimisticMessage.querySelector('.max-w-xs');
                        innerDiv.insertAdjacentHTML('beforeend', `
                            <div class="progress-container mt-1">
                                <progress value="0" max="100" style="width:100%; height: 5px;"></progress>
                                <span class="progress-label text-xs ${optimisticMessage.querySelector('.bg-blue-500') ? 'text-blue-200' : 'text-gray-500'}">0%</span>
                            </div>
                        `);
                    }
                }

                console.log("Retrying upload for:", tempId, uploadData.file.fileName);
                // Reset Resumable state for this file and retry
                uploadData.file.retry();
            }

        }); // End DOMContentLoaded for Resumable

        // --- Other JS (Tasks, Modals, etc.) --- (Copied from previous version)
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
                    $(stageSelect).select2({
                        tags: true,
                        createTag: function(params) {
                            var term = $.trim(params.term);
                            if (term === '') {
                                return null;
                            }
                            return {
                                id: 'new:' + term,
                                text: term,
                                newTag: true // add additional parameters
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

            if (selectedValue.startsWith('new:')) {
                const stageName = selectedValue.replace('new:', '');
                pendingNewStage = stageName;
                pendingStageAction = 'add-to-task';
                document.getElementById('newStageName').value = stageName;
                document.getElementById('displayStageName').textContent = stageName;
                document.getElementById('stageRoleModal').classList.remove('hidden');
                return;
            }

            const selectedStageId = selectedOption.value;
            const selectedStageText = selectedOption.text;

            if (!selectedStageId) {
                alert('Please select a stage to add.');
                return;
            }
            if (addedStages.has(selectedStageId)) {
                alert('This stage has already been added.');
                return;
            }
            addedStages.add(selectedStageId);

            const stagePositionsContainer = document.getElementById('stagePositionsContainer');
            const stageRow = document.createElement('div');
            stageRow.className = 'flex items-center mb-2';
            stageRow.dataset.stageId = selectedStageId; // Store ID for submission
            stageRow.innerHTML = `
                <span class="mr-2">${selectedStageText}</span>
                <input type="number" placeholder="Position" class="border border-gray-300 rounded-md shadow-sm p-2 focus:ring focus:ring-blue-500 w-20" required>
                <button type="button" class="ml-2 text-red-500" onclick="removeStage(this, '${selectedStageId}')">Remove</button>
            `;
            stagePositionsContainer.appendChild(stageRow);
        });

        function removeStage(button, stageId) {
            button.parentElement.remove();
            addedStages.delete(stageId);
        }

        document.getElementById('taskForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const taskName = document.getElementById('taskName').value;
            const stageRows = document.querySelectorAll('#stagePositionsContainer > div');
            const stagesWithPositions = [];

            let valid = true;
            stageRows.forEach(row => {
                const stageId = row.dataset.stageId;
                const positionInput = row.querySelector('input[type="number"]');
                const position = positionInput.value;
                if (!position) {
                    valid = false;
                    positionInput.classList.add('border-red-500');
                } else {
                    positionInput.classList.remove('border-red-500');
                    stagesWithPositions.push({ id: stageId, position: parseInt(position) });
                }
            });

            if (!valid) {
                alert('Please enter a position for all added stages.');
                return;
            }

            axios.post(`/chat/${chatSessionUuid}/tasks`, { name: taskName, stages: stagesWithPositions })
                .then(response => {
                    loadTasks();
                    closeModal();
                    document.getElementById('taskName').value = '';
                    document.getElementById('stagePositionsContainer').innerHTML = '';
                    addedStages.clear();
                    $('#stageSelect').val(null).trigger('change'); // Clear select2
                })
                .catch(error => {
                    console.error('Error creating task:', error);
                    alert('Error creating task: ' + (error.response?.data?.message || error.message));
                });
        });

        // --- Stage Management Modal Logic --- (Copied from previous version)
        let currentTaskId = null;

        function openStageModal(taskId) {
            currentTaskId = taskId;
            document.getElementById('stageModal').classList.remove('hidden');
            loadStagesForUpdateModal();
            loadTaskStages(taskId);
        }

        function closeStageModal() {
            document.getElementById('stageModal').classList.add('hidden');
            loadTasks();
        }

        function loadStagesForUpdateModal() {
            axios.get('/get-stages')
                .then(response => {
                    const newStageSelect = document.getElementById('newStageSelect');
                    newStageSelect.innerHTML = '';
                    response.data.forEach(stage => {
                        const option = document.createElement('option');
                        option.value = stage.id;
                        option.textContent = stage.name;
                        newStageSelect.appendChild(option);
                    });
                    $(newStageSelect).select2({
                        tags: true,
                        createTag: function(params) {
                            var term = $.trim(params.term);
                            if (term === '') {
                                return null;
                            }
                            return {
                                id: 'new:' + term,
                                text: term,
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
                    stageListContainer.innerHTML = '';
                    response.data.sort((a, b) => a.position - b.position).forEach(stage => {
                        const stageItem = document.createElement('div');
                        stageItem.className = 'stage-item flex items-center justify-between mb-2 p-2 border rounded';
                        stageItem.innerHTML = `
                            <div class="flex items-center">
                                <input type="checkbox" class="mr-2" ${stage.is_completed ? 'checked' : ''} onchange="updateStageStatus(${stage.id}, this.checked); toggleStrikeThrough(this);">
                                <span class="stage-name ${stage.is_completed ? 'line-through' : ''}">${stage.name} (Role: ${stage.stage_role || 'N/A'})</span>
                            </div>
                            <div class="flex items-center">
                                <input type="number" value="${stage.position}" class="border border-gray-300 rounded-md shadow-sm p-1 w-16 mr-2" onchange="updateStagePosition(${stage.id}, this.value)">
                                <button type="button" class="text-red-500" onclick="removeStageFromTask(${stage.id})">Remove</button>
                            </div>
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

            if (selectedValue.startsWith('new:')) {
                const stageName = selectedValue.replace('new:', '');
                pendingNewStage = stageName;
                pendingStageAction = 'add-to-task-stage';
                document.getElementById('newStageName').value = stageName;
                document.getElementById('displayStageName').textContent = stageName;
                document.getElementById('stageRoleModal').classList.remove('hidden');
                return;
            }

            const selectedStageId = selectedOption.value;
            if (selectedStageId) {
                addStageToTask(selectedStageId);
            } else {
                alert('Please select a stage to add.');
            }
        });

        function addStageToTask(stageId) {
             axios.post(`/chat/${currentTaskId}/stages`, { stageId: stageId })
                .then(response => {
                    console.log('Stage added to task successfully:', response.data);
                    loadTaskStages(currentTaskId); // Refresh the list
                    $('#newStageSelect').val(null).trigger('change'); // Clear select2
                })
                .catch(error => {
                    console.error('Error adding stage to task:', error);
                    alert('Error adding stage: ' + (error.response?.data?.message || error.message));
                });
        }

        function removeStageFromTask(stageId) {
            if (!confirm('Are you sure you want to remove this stage from the task?')) return;
            axios.delete(`/chat/stages/${stageId}`)
                .then(response => {
                    console.log('Stage removed successfully:', response.data);
                    loadTaskStages(currentTaskId); // Refresh the list
                })
                .catch(error => {
                    console.error('Error removing stage:', error);
                    alert('Error removing stage: ' + (error.response?.data?.message || error.message));
                });
        }

        function updateStagePosition(stageId, position) {
            axios.post(`/chat/stages/${stageId}/update-position`, { position: position })
                .then(response => {
                    console.log('Stage position updated successfully:', response.data);
                    loadTaskStages(currentTaskId); // Refresh list to reflect new order
                })
                .catch(error => {
                    console.error('Error updating stage position:', error);
                    alert('Error updating position: ' + (error.response?.data?.message || error.message));
                });
        }

        function updateStageStatus(stageId, isCompleted) {
            axios.post(`/chat/stages/${stageId}/update-status`, { is_completed: isCompleted })
            .then(response => {
                console.log('Stage status updated successfully:', response.data);
                // No need to reload all tasks, just update UI locally is handled by toggleStrikeThrough
            })
            .catch(error => {
                console.error('Error updating stage status:', error);
                alert('Error updating status: ' + (error.response?.data?.message || error.message));
                // Revert checkbox state on error
                const checkbox = document.querySelector(`input[onchange*="updateStageStatus(${stageId}"]`);
                if (checkbox) checkbox.checked = !isCompleted;
                toggleStrikeThrough(checkbox);
            });
        }

        function toggleStrikeThrough(checkbox) {
            const stageItem = checkbox.closest('.stage-item');
            const stageName = stageItem.querySelector('.stage-name');
            if (checkbox.checked) {
                stageName.style.textDecoration = 'line-through';
            } else {
                stageName.style.textDecoration = 'none';
            }
        }

        // --- New Stage Role Modal Logic --- (Copied from previous version)
        document.getElementById('stageRoleForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const stageName = document.getElementById('newStageName').value;
            const stageRole = document.getElementById('stageRole').value;

            if (!stageName || !stageRole) {
                alert('Both stage name and role are required.');
                return;
            }

            axios.post('/stages', {
                name: stageName,
                stage_role: stageRole
            })
            .then(response => {
                const newStage = response.data;
                closeStageRoleModal();

                if (pendingStageAction === 'add-to-task') {
                    const stagePositionsContainer = document.getElementById('stagePositionsContainer');
                    const stageRow = document.createElement('div');
                    stageRow.className = 'flex items-center mb-2';
                    stageRow.dataset.stageId = newStage.id; // Store ID
                    stageRow.innerHTML = `
                        <span class="mr-2">${newStage.name}</span>
                        <input type="number" placeholder="Position" class="border border-gray-300 rounded-md shadow-sm p-2 focus:ring focus:ring-blue-500 w-20" required>
                        <button type="button" class="ml-2 text-red-500" onclick="removeStage(this, '${newStage.id}')">Remove</button>
                    `;
                    stagePositionsContainer.appendChild(stageRow);
                    addedStages.add(newStage.id.toString());
                } else if (pendingStageAction === 'add-to-task-stage') {
                    addStageToTask(newStage.id);
                }

                loadStages();
                if (document.getElementById('stageModal').classList.contains('hidden') === false) {
                    loadStagesForUpdateModal();
                }
            })
            .catch(error => {
                console.error('Error creating new stage:', error);
                alert('Failed to create new stage: ' + (error.response?.data?.message || error.message));
            });
        });

        function closeStageRoleModal() {
            document.getElementById('stageRoleModal').classList.add('hidden');
            document.getElementById('stageRole').value = '';
            pendingNewStage = null;
            pendingStageAction = null;
        }

        // --- Load Tasks Initial --- (Copied from previous version)
        function loadTasks() {
            showTaskLoading();
            axios.get(`/chat/${chatSessionUuid}/tasks`)
                .then(response => {
                    const taskList = document.getElementById('taskList');
                    taskList.innerHTML = ''; // Clear existing tasks

                    response.data.forEach(task => {
                        const taskCard = document.createElement('div');
                        taskCard.className = 'task-card bg-white p-4 rounded shadow mb-4';

                        const taskHeader = document.createElement('div');
                        taskHeader.className = 'task-header flex justify-between items-center mb-2';

                        const taskTitle = document.createElement('h3');
                        taskTitle.className = 'task-title font-semibold';
                        taskTitle.textContent = task.name;

                        const taskStatus = document.createElement('span');
                        taskStatus.className = `task-status text-xs font-bold px-2 py-1 rounded ${task.status === 'completed' ? 'bg-green-200 text-green-800' : 'bg-yellow-200 text-yellow-800'}`;
                        taskStatus.textContent = task.status.toUpperCase();

                        taskHeader.appendChild(taskTitle);
                        taskHeader.appendChild(taskStatus);

                        const manageButton = document.createElement('button');
                        manageButton.className = 'manage-stages text-sm text-blue-500 hover:underline';
                        manageButton.textContent = 'Manage Stages';
                        manageButton.onclick = () => openStageModal(task.id);

                        const stageList = document.createElement('div');
                        stageList.className = 'stage-list mt-2';

                        task.stages.sort((a, b) => a.position - b.position).forEach(stage => {
                            const stageItem = document.createElement('div');
                            stageItem.className = 'stage-item flex items-center mb-1';
                            stageItem.innerHTML = `
                                <input type="checkbox" class="mr-2" ${stage.is_completed ? 'checked' : ''} onchange="updateStageStatus(${stage.id}, this.checked); toggleStrikeThrough(this);">
                                <span class="stage-name text-sm ${stage.is_completed ? 'line-through text-gray-500' : ''}">${stage.name} (Pos: ${stage.position})</span>
                            `;
                            stageList.appendChild(stageItem);
                        });

                        taskCard.appendChild(taskHeader);
                        taskCard.appendChild(manageButton);
                        taskCard.appendChild(stageList);
                        taskList.appendChild(taskCard);
                    });
                })
                .catch(error => {
                    console.error('Error loading tasks:', error);
                    document.getElementById('taskList').innerHTML = '<p class="text-red-500">Failed to load tasks.</p>';
                })
                .finally(() => {
                    hideTaskLoading();
                });
        }

        loadTasks(); // Initial task load

    </script>

@endsection

@endsection