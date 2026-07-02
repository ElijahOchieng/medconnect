/**
 * MedConnect - Virtual Clinic Telemedicine Chat JS Engine
 * Features secure AJAX message polling, file/image sharing streams, and video/voice call simulation
 */

let lastMessageId = 0;
let chatInterval = null;
const apptId = document.getElementById('chat-appt-id')?.value;
const currentUserId = document.getElementById('chat-user-id')?.value;
const targetUserId = document.getElementById('chat-target-user-id')?.value;

document.addEventListener('DOMContentLoaded', () => {
    if (!apptId) return;

    // 1. Initial message load and starting polling interval
    loadMessages();
    chatInterval = setInterval(loadMessages, 2500); // Poll every 2.5 seconds

    // 2. Chat Send Form Handler
    const chatForm = document.getElementById('chat-send-form');
    if (chatForm) {
        chatForm.addEventListener('submit', (e) => {
            e.preventDefault();
            sendMessage();
        });
    }

    // 3. File upload click handlers
    const attachBtn = document.getElementById('chat-attach-btn');
    const fileInput = document.getElementById('chat-file-input');
    if (attachBtn && fileInput) {
        attachBtn.addEventListener('click', () => fileInput.click());
        fileInput.addEventListener('change', uploadChatFile);
    }
});

// Load messages via AJAX GET request
function loadMessages() {
    if (!apptId) return;
    
    fetch(`telemessage.php?action=get_messages&appt_id=${apptId}&last_id=${lastMessageId}`)
        .then(res => res.json())
        .then(data => {
            const body = document.getElementById('chat-body-target');
            if (!body) return;

            let shouldScroll = false;
            
            // Check if user scroll is near bottom to auto scroll later
            if (body.scrollHeight - body.scrollTop - body.clientHeight < 100) {
                shouldScroll = true;
            }

            if (data.length > 0) {
                data.forEach(msg => {
                    const bubble = document.createElement('div');
                    const isOutgoing = msg.sender_id == currentUserId;
                    bubble.className = `message-bubble ${isOutgoing ? 'outgoing' : 'incoming'}`;
                    
                    let content = '';
                    if (msg.message_text) {
                        content += `<p>${msg.message_text}</p>`;
                    }
                    
                    // Render file attachments if present
                    if (msg.file_path) {
                        const isImage = ['jpg', 'jpeg', 'png', 'webp', 'gif'].includes(msg.file_type);
                        const fileUrl = `uploads/${msg.file_path}`;
                        
                        if (isImage) {
                            content += `<a href="${fileUrl}" target="_blank"><img src="${fileUrl}" style="max-width: 100%; border-radius: 12px; margin-top: 8px; border: 1px solid rgba(255,255,255,0.1);" alt="Uploaded Image"></a>`;
                        } else {
                            content += `<div style="margin-top: 8px;"><a href="${fileUrl}" target="_blank" style="display: inline-flex; align-items: center; gap: 8px; background: rgba(255,255,255,0.1); padding: 8px 12px; border-radius: 8px; font-size: 0.85rem; color: #fff;"><i class="fa-solid fa-file-pdf"></i> View Attachment (${msg.file_type.toUpperCase()})</a></div>`;
                        }
                    }

                    // Add date stamp
                    const timeStamp = new Date(msg.created_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
                    content += `<span style="font-size: 0.65rem; color: rgba(255,255,255,0.6); display: block; margin-top: 5px; text-align: right;">${timeStamp}</span>`;
                    
                    bubble.innerHTML = content;
                    body.appendChild(bubble);
                    
                    lastMessageId = Math.max(lastMessageId, msg.id);
                });

                if (shouldScroll || lastMessageId === 0) {
                    body.scrollTop = body.scrollHeight;
                }
            }
        });
}

// Send standard text message
function sendMessage() {
    const input = document.getElementById('chat-msg-input');
    const msgText = input.value.trim();
    if (!msgText) return;

    input.value = '';

    const formData = new FormData();
    formData.append('appt_id', apptId);
    formData.append('receiver_id', targetUserId);
    formData.append('message_text', msgText);
    formData.append('action', 'send_message');

    fetch('telemessage.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            loadMessages(); // Load immediately
        } else {
            showToast(data.error || 'Failed to send message', 'error');
        }
    });
}

// Upload file attachments via AJAX POST
function uploadChatFile() {
    const fileInput = document.getElementById('chat-file-input');
    if (!fileInput.files || fileInput.files.length === 0) return;

    const file = fileInput.files[0];
    showToast(`Uploading: ${file.name}...`, 'info');

    const formData = new FormData();
    formData.append('appt_id', apptId);
    formData.append('receiver_id', targetUserId);
    formData.append('chat_file', file);
    formData.append('action', 'send_file');

    fetch('telemessage.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        fileInput.value = ''; // Reset input
        if (data.success) {
            showToast('File shared successfully.', 'success');
            loadMessages();
        } else {
            showToast(data.error || 'Failed to upload file', 'error');
        }
    });
}

// Simulated High-Fidelity Call interface toggler
function triggerSimulatedCall(type) {
    showToast(`Initializing secure virtual ${type} clinic connection...`, 'info');
    
    // Create Call Overlay Markup in DOM
    const callOverlay = document.createElement('div');
    callOverlay.id = 'active-call-overlay';
    callOverlay.className = 'call-overlay';
    
    callOverlay.innerHTML = `
        <div style="text-align: center; margin-bottom: 20px;">
            <h2 style="font-family: var(--font-heading); font-size: 1.8rem;"><i class="fa-solid fa-heart-pulse" style="color: var(--accent);"></i> Secure Virtual Clinic</h2>
            <p style="color: #94a3b8; font-size: 0.9rem;">HIPAA Compliant Clinician-Patient Telehealth Channel</p>
        </div>

        <div class="call-video-grid">
            <!-- Local Feed (Simulated Web Camera) -->
            <div class="call-video-box">
                <div id="local-video-mock" style="width: 100%; height: 100%; display: flex; flex-direction: column; justify-content: center; align-items: center; background: radial-gradient(circle, #1e293b 0%, #0f172a 100%);">
                    <span style="font-size: 3rem; color: var(--accent); margin-bottom: 15px;"><i class="fa-solid fa-user-circle"></i></span>
                    <span style="font-size: 0.9rem; color: #94a3b8;">Your Device Camera (Connecting...)</span>
                </div>
                <div class="call-video-name">Local Feed (You)</div>
            </div>

            <!-- Remote Feed (Simulated Doctor/Patient Camera) -->
            <div class="call-video-box">
                <div id="remote-video-mock" style="width: 100%; height: 100%; display: flex; flex-direction: column; justify-content: center; align-items: center; background: radial-gradient(circle, #121824 0%, #090d16 100%);">
                    <div class="loader" style="width: 40px; height: 40px; border-width: 3px; margin-bottom: 15px;"></div>
                    <span style="font-size: 0.9rem; color: #94a3b8;">Physician Feed (Connecting to clinic peer...)</span>
                </div>
                <div class="call-video-name">Remote Clinic Feed</div>
            </div>
        </div>

        <div class="call-controls">
            <button class="call-btn mute" id="call-mute-btn" onclick="toggleCallMute()"><i class="fa-solid fa-microphone"></i></button>
            <button class="call-btn end" onclick="endSimulatedCall()"><i class="fa-solid fa-phone-slash"></i></button>
        </div>
    `;

    document.body.appendChild(callOverlay);
    document.body.style.overflow = 'hidden';

    // Simulate connection flow
    setTimeout(() => {
        const localMock = document.getElementById('local-video-mock');
        if (localMock) {
            localMock.innerHTML = `
                <div style="width:100%; height:100%; background: linear-gradient(135deg, rgba(6,182,212,0.2) 0%, rgba(59,130,246,0.2) 100%); display:flex; justify-content:center; align-items:center; flex-direction:column; position:relative;">
                    <i class="fa-solid fa-video" style="font-size:3rem; color:var(--accent); animation: pulse 2s infinite;"></i>
                    <span style="margin-top:10px; font-size:0.85rem; color:#fff;">HD Web Camera Stream Active</span>
                </div>
            `;
        }
    }, 1500);

    setTimeout(() => {
        const remoteMock = document.getElementById('remote-video-mock');
        if (remoteMock) {
            remoteMock.innerHTML = `
                <div style="width:100%; height:100%; background: linear-gradient(135deg, rgba(16,185,129,0.2) 0%, rgba(6,182,212,0.2) 100%); display:flex; justify-content:center; align-items:center; flex-direction:column;">
                    <i class="fa-solid fa-user-md" style="font-size:3.5rem; color:var(--success); margin-bottom:10px;"></i>
                    <span style="font-weight:600; font-size:0.95rem; color:#fff;">Connected Peer Connection Established</span>
                    <span style="font-size:0.75rem; color:#a7f3d0; margin-top:5px;"><i class="fa-solid fa-circle"></i> Live • 120 FPS • Latency 14ms</span>
                </div>
            `;
            showToast('Clinic consultation call connected.', 'success');
        }
    }, 3000);
}

function toggleCallMute() {
    const btn = document.getElementById('call-mute-btn');
    if (!btn) return;
    
    const isMuted = btn.classList.toggle('muted');
    if (isMuted) {
        btn.innerHTML = '<i class="fa-solid fa-microphone-slash"></i>';
        btn.style.background = '#f43f5e';
        showToast('Microphone muted.', 'warning');
    } else {
        btn.innerHTML = '<i class="fa-solid fa-microphone"></i>';
        btn.style.background = '#333';
        showToast('Microphone active.', 'success');
    }
}

function endSimulatedCall() {
    const overlay = document.getElementById('active-call-overlay');
    if (overlay) {
        overlay.remove();
        document.body.style.overflow = 'auto';
        showToast('Virtual clinic call hung up.', 'info');
    }
}
