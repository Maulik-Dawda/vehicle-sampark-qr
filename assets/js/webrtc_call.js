/**
 * assets/js/webrtc_call.js - Complete P2P WebRTC Voice Calling & Dual-Side Audio Engine
 */

class VehicleSamparkWebRTC {
    constructor() {
        this.peerConnection = null;
        this.localStream = null;
        this.remoteStream = null;
        this.audioContext = null;
        this.analyser = null;
        this.ringtoneOsc1 = null;
        this.ringtoneOsc2 = null;
        this.ringtoneInterval = null;
        
        this.sessionId = 0;
        this.codeNumber = 'QRC-853B-32D7';
        this.role = 'caller'; // 'caller' or 'callee'
        this.pollInterval = null;
        this.ownerListenerInterval = null;
        this.secondsElapsed = 0;
        this.callTimerInterval = null;
        this.isMuted = false;

        this.iceServers = [
            { urls: 'stun:stun.l.google.com:19302' },
            { urls: 'stun:stun1.l.google.com:19302' },
            { urls: 'stun:stun2.l.google.com:19302' }
        ];

        this.initDOM();
    }

    initDOM() {
        // 1. Caller Outgoing Call Modal
        if (!document.getElementById('webrtcCallModal')) {
            const callerModalHTML = `
            <div id="webrtcCallModal" class="webrtc-modal-overlay" style="display: none;">
                <div class="webrtc-modal-card">
                    <div class="webrtc-header">
                        <span class="webrtc-live-badge"><i class="fa-solid fa-signal"></i> WebRTC P2P Voice</span>
                        <h3 id="webrtcVehicleTitle" class="webrtc-title">Contacting Vehicle Owner...</h3>
                        <p id="webrtcCallStatus" class="webrtc-subtitle">Requesting Microphone Access...</p>
                    </div>

                    <div class="webrtc-avatar-wrapper">
                        <div class="webrtc-pulse-ring ring-1"></div>
                        <div class="webrtc-pulse-ring ring-2"></div>
                        <div class="webrtc-avatar-icon">
                            <i class="fa-solid fa-user-shield"></i>
                        </div>
                    </div>

                    <div id="webrtcTimer" class="webrtc-timer">00:00</div>

                    <canvas id="webrtcWaveCanvas" width="280" height="45" class="webrtc-wave-canvas"></canvas>

                    <!-- Hidden Remote Audio Element for Live Owner Voice Output -->
                    <audio id="webrtcRemoteAudio" autoplay></audio>

                    <div class="webrtc-controls">
                        <button type="button" id="webrtcMuteBtn" class="webrtc-btn btn-mute" title="Mute Microphone">
                            <i class="fa-solid fa-microphone"></i>
                            <span>Mute</span>
                        </button>

                        <button type="button" id="webrtcEndBtn" class="webrtc-btn btn-end" title="End Voice Call">
                            <i class="fa-solid fa-phone-slash"></i>
                            <span>End Call</span>
                        </button>
                    </div>

                    <div class="webrtc-footer-note">
                        <i class="fa-solid fa-shield-halved"></i> Direct Encrypted P2P Voice Stream
                    </div>
                </div>
            </div>`;
            document.body.insertAdjacentHTML('beforeend', callerModalHTML);
            document.getElementById('webrtcMuteBtn').addEventListener('click', () => this.toggleMute());
            document.getElementById('webrtcEndBtn').addEventListener('click', () => this.endCall());
        }

        // 2. Callee (Owner) Incoming Call Modal
        if (!document.getElementById('webrtcIncomingModal')) {
            const incomingModalHTML = `
            <div id="webrtcIncomingModal" class="webrtc-modal-overlay" style="display: none;">
                <div class="webrtc-modal-card" style="border: 2px solid #10b981; box-shadow: 0 0 40px rgba(16, 185, 129, 0.5);">
                    <div class="webrtc-header">
                        <span class="webrtc-live-badge" style="background: rgba(16, 185, 129, 0.2); color: #10b981;">
                            <i class="fa-solid fa-bell fa-bounce"></i> INCOMING WEBRTC CALL
                        </span>
                        <h3 id="webrtcIncomingTitle" class="webrtc-title" style="color: #34d399;">Incoming Bystander Call</h3>
                        <p id="webrtcIncomingSubtitle" class="webrtc-subtitle">Someone is scanning your QR tag!</p>
                    </div>

                    <div class="webrtc-avatar-wrapper">
                        <div class="webrtc-pulse-ring ring-1" style="border-color: #10b981;"></div>
                        <div class="webrtc-pulse-ring ring-2" style="border-color: #34d399;"></div>
                        <div class="webrtc-avatar-icon" style="background: linear-gradient(135deg, #10b981, #059669);">
                            <i class="fa-solid fa-phone-volume fa-shake"></i>
                        </div>
                    </div>

                    <div style="display: flex; gap: 1rem; justify-content: center; margin-top: 1.5rem;">
                        <button type="button" id="webrtcAcceptBtn" class="btn" style="flex: 1; padding: 1.1rem; background: #10b981; color: #fff; font-weight: 800; border-radius: 16px; font-size: 1.1rem; border: none; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 0.5rem; box-shadow: 0 8px 20px rgba(16, 185, 129, 0.4);">
                            <i class="fa-solid fa-phone"></i> Accept Call
                        </button>
                        <button type="button" id="webrtcDeclineBtn" class="btn" style="flex: 1; padding: 1.1rem; background: #e11d48; color: #fff; font-weight: 800; border-radius: 16px; font-size: 1.1rem; border: none; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 0.5rem; box-shadow: 0 8px 20px rgba(225, 29, 72, 0.4);">
                            <i class="fa-solid fa-phone-slash"></i> Decline
                        </button>
                    </div>
                </div>
            </div>`;
            document.body.insertAdjacentHTML('beforeend', incomingModalHTML);
            document.getElementById('webrtcAcceptBtn').addEventListener('click', () => this.acceptIncomingCall());
            document.getElementById('webrtcDeclineBtn').addEventListener('click', () => this.declineIncomingCall());
        }
    }

    // CALLER: START OUTGOING CALL
    async startCall(codeNumber = 'QRC-853B-32D7') {
        this.codeNumber = codeNumber;
        this.role = 'caller';
        const modal = document.getElementById('webrtcCallModal');
        const statusEl = document.getElementById('webrtcCallStatus');
        const titleEl = document.getElementById('webrtcVehicleTitle');

        modal.style.display = 'flex';
        statusEl.innerText = 'Requesting Microphone Access...';
        titleEl.innerText = 'Contacting Vehicle Owner...';

        try {
            // 1. Get Microphone Audio Stream
            this.localStream = await navigator.mediaDevices.getUserMedia({ audio: true, video: false });
            statusEl.innerText = 'Ringing Owner... (Waiting for Owner to Accept)';

            // 2. Setup PeerConnection
            this.peerConnection = new RTCPeerConnection({ iceServers: this.iceServers });

            this.localStream.getTracks().forEach(track => {
                this.peerConnection.addTrack(track, this.localStream);
            });

            // Handle incoming remote audio track from owner
            this.peerConnection.ontrack = (event) => {
                const remoteAudio = document.getElementById('webrtcRemoteAudio');
                if (remoteAudio) {
                    remoteAudio.srcObject = event.streams[0];
                }
            };

            // Handle ICE Candidates
            this.peerConnection.onicecandidate = (event) => {
                if (event.candidate && this.sessionId) {
                    fetch('api/webrtc_signal.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({
                            action: 'candidate',
                            session_id: this.sessionId,
                            role: 'caller',
                            candidate: event.candidate
                        })
                    }).catch(() => {});
                }
            };

            // 3. Create Offer SDP
            const offer = await this.peerConnection.createOffer();
            await this.peerConnection.setLocalDescription(offer);

            // 4. Send Offer to Signaling Server
            const resp = await fetch('api/webrtc_signal.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'offer',
                    code: this.codeNumber,
                    sdp: offer
                })
            });

            const data = await resp.json();
            if (data.success) {
                this.sessionId = data.session_id;
                titleEl.innerText = `${data.car_name} ${data.car_model} (${data.car_number})`;
                statusEl.innerText = `🔔 Ringing Owner Phone...`;
                this.startAudioVisualizer();
                this.startCallerPolling();
            }

        } catch (err) {
            console.error('WebRTC Start Call Error:', err);
            statusEl.innerText = 'Microphone permission denied!';
            alert('Microphone access is required for WebRTC Voice Calling.');
        }
    }

    // CALLER POLLING FOR OWNER ANSWER
    startCallerPolling() {
        this.stopPolling();
        this.pollInterval = setInterval(async () => {
            if (!this.sessionId) return;
            try {
                const resp = await fetch(`api/webrtc_signal.php?action=poll_session&session_id=${this.sessionId}`);
                const data = await resp.json();

                if (data.success && data.status === 'connected' && data.answer_sdp) {
                    this.stopPolling();
                    const statusEl = document.getElementById('webrtcCallStatus');
                    if (statusEl) statusEl.innerText = '🎙️ Live Voice Connected to Owner!';
                    
                    const answerDesc = new RTCSessionDescription(
                        typeof data.answer_sdp === 'string' ? JSON.parse(data.answer_sdp) : data.answer_sdp
                    );
                    if (this.peerConnection && this.peerConnection.signalingState !== 'stable') {
                        await this.peerConnection.setRemoteDescription(answerDesc);
                    }
                    this.startTimer();
                } else if (data.status === 'ended') {
                    this.endCall();
                }
            } catch (e) {
                console.log('Poll error:', e);
            }
        }, 1000);
    }

    // CALLEE / OWNER: LISTEN FOR INCOMING CALLS
    startOwnerCallListener(codeNumber = 'QRC-853B-32D7') {
        this.codeNumber = codeNumber;
        if (this.ownerListenerInterval) clearInterval(this.ownerListenerInterval);

        this.ownerListenerInterval = setInterval(async () => {
            try {
                const resp = await fetch(`api/webrtc_signal.php?action=check_incoming&code=${this.codeNumber}`);
                const data = await resp.json();

                if (data.success && data.incoming_call && data.session_id !== this.sessionId) {
                    this.sessionId = data.session_id;
                    this.incomingOfferSDP = data.offer_sdp;
                    this.showIncomingCallModal(data);
                }
            } catch (e) {}
        }, 2000);
    }

    showIncomingCallModal(data) {
        const modal = document.getElementById('webrtcIncomingModal');
        const titleEl = document.getElementById('webrtcIncomingTitle');
        const subEl = document.getElementById('webrtcIncomingSubtitle');

        if (titleEl) titleEl.innerText = `Incoming Call for ${data.car_name} (${data.car_number})`;
        if (subEl) subEl.innerText = `Bystander is calling your QR tag ${data.code_number}`;
        if (modal) modal.style.display = 'flex';

        this.playRingtoneSound();
    }

    async acceptIncomingCall() {
        this.stopRingtoneSound();
        const incomingModal = document.getElementById('webrtcIncomingModal');
        if (incomingModal) incomingModal.style.display = 'none';

        const modal = document.getElementById('webrtcCallModal');
        const statusEl = document.getElementById('webrtcCallStatus');
        const titleEl = document.getElementById('webrtcVehicleTitle');

        if (modal) modal.style.display = 'flex';
        statusEl.innerText = 'Connecting voice...';
        titleEl.innerText = 'Live Voice Connected';

        try {
            // Get Owner Microphone
            this.localStream = await navigator.mediaDevices.getUserMedia({ audio: true, video: false });

            this.peerConnection = new RTCPeerConnection({ iceServers: this.iceServers });
            this.localStream.getTracks().forEach(track => this.peerConnection.addTrack(track, this.localStream));

            this.peerConnection.ontrack = (event) => {
                const remoteAudio = document.getElementById('webrtcRemoteAudio');
                if (remoteAudio) remoteAudio.srcObject = event.streams[0];
            };

            // Set Remote Description from Caller's Offer
            const offerObj = typeof this.incomingOfferSDP === 'string' ? JSON.parse(this.incomingOfferSDP) : this.incomingOfferSDP;
            await this.peerConnection.setRemoteDescription(new RTCSessionDescription(offerObj));

            // Create Answer
            const answer = await this.peerConnection.createAnswer();
            await this.peerConnection.setLocalDescription(answer);

            // Send Answer to Server
            await fetch('api/webrtc_signal.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'answer',
                    session_id: this.sessionId,
                    code: this.codeNumber,
                    sdp: answer
                })
            });

            statusEl.innerText = '🎙️ Live Voice Connected to Bystander!';
            this.startTimer();
            this.startAudioVisualizer();

        } catch (err) {
            console.error('Accept call error:', err);
            alert('Failed to access microphone for incoming call.');
        }
    }

    declineIncomingCall() {
        this.stopRingtoneSound();
        const incomingModal = document.getElementById('webrtcIncomingModal');
        if (incomingModal) incomingModal.style.display = 'none';

        fetch('api/webrtc_signal.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'end_call', session_id: this.sessionId })
        }).catch(() => {});

        this.sessionId = 0;
    }

    // TELEPHONE RINGTONE AUDIO SYNTHESIZER
    playRingtoneSound() {
        try {
            if (!this.audioContext) {
                this.audioContext = new (window.AudioContext || window.webkitAudioContext)();
            }

            const playBurst = () => {
                if (!this.audioContext) return;
                const osc1 = this.audioContext.createOscillator();
                const osc2 = this.audioContext.createOscillator();
                const gain = this.audioContext.createGain();

                osc1.type = 'sine';
                osc2.type = 'sine';
                osc1.frequency.setValueAtTime(440, this.audioContext.currentTime); // Standard phone ring tone
                osc2.frequency.setValueAtTime(480, this.audioContext.currentTime);

                gain.gain.setValueAtTime(0.15, this.audioContext.currentTime);

                osc1.connect(gain);
                osc2.connect(gain);
                gain.connect(this.audioContext.destination);

                osc1.start();
                osc2.start();
                osc1.stop(this.audioContext.currentTime + 1.2);
                osc2.stop(this.audioContext.currentTime + 1.2);
            };

            playBurst();
            this.ringtoneInterval = setInterval(playBurst, 2500);

        } catch (e) {}
    }

    stopRingtoneSound() {
        if (this.ringtoneInterval) {
            clearInterval(this.ringtoneInterval);
            this.ringtoneInterval = null;
        }
    }

    toggleMute() {
        if (!this.localStream) return;
        this.isMuted = !this.isMuted;
        this.localStream.getAudioTracks().forEach(track => {
            track.enabled = !this.isMuted;
        });
        this.updateMuteUI();
    }

    updateMuteUI() {
        const muteBtn = document.getElementById('webrtcMuteBtn');
        if (!muteBtn) return;
        if (this.isMuted) {
            muteBtn.classList.add('muted');
            muteBtn.querySelector('i').className = 'fa-solid fa-microphone-slash';
            muteBtn.querySelector('span').innerText = 'Unmute';
        } else {
            muteBtn.classList.remove('muted');
            muteBtn.querySelector('i').className = 'fa-solid fa-microphone';
            muteBtn.querySelector('span').innerText = 'Mute';
        }
    }

    startTimer() {
        this.stopTimer();
        this.secondsElapsed = 0;
        this.callTimerInterval = setInterval(() => {
            this.secondsElapsed++;
            const mins = String(Math.floor(this.secondsElapsed / 60)).padStart(2, '0');
            const secs = String(this.secondsElapsed % 60).padStart(2, '0');
            const timerEl = document.getElementById('webrtcTimer');
            if (timerEl) timerEl.innerText = `${mins}:${secs}`;
        }, 1000);
    }

    stopTimer() {
        if (this.callTimerInterval) {
            clearInterval(this.callTimerInterval);
            this.callTimerInterval = null;
        }
    }

    stopPolling() {
        if (this.pollInterval) {
            clearInterval(this.pollInterval);
            this.pollInterval = null;
        }
    }

    startAudioVisualizer() {
        if (!this.localStream) return;
        try {
            if (!this.audioContext) {
                this.audioContext = new (window.AudioContext || window.webkitAudioContext)();
            }
            const source = this.audioContext.createMediaStreamSource(this.localStream);
            this.analyser = this.audioContext.createAnalyser();
            this.analyser.fftSize = 64;
            source.connect(this.analyser);

            const canvas = document.getElementById('webrtcWaveCanvas');
            if (!canvas) return;
            const ctx = canvas.getContext('2d');
            const bufferLength = this.analyser.frequencyBinCount;
            const dataArray = new Uint8Array(bufferLength);

            const draw = () => {
                if (!this.localStream) return;
                requestAnimationFrame(draw);
                this.analyser.getByteFrequencyData(dataArray);
                ctx.clearRect(0, 0, canvas.width, canvas.height);

                const barWidth = (canvas.width / bufferLength) * 1.5;
                let x = 0;
                for (let i = 0; i < bufferLength; i++) {
                    const barHeight = (dataArray[i] / 255) * canvas.height;
                    ctx.fillStyle = '#10b981';
                    ctx.beginPath();
                    ctx.roundRect(x, canvas.height - barHeight, barWidth - 2, barHeight, [4]);
                    ctx.fill();
                    x += barWidth;
                }
            };
            draw();
        } catch (e) {}
    }

    endCall() {
        this.stopTimer();
        this.stopPolling();
        this.stopRingtoneSound();

        if (this.localStream) {
            this.localStream.getTracks().forEach(track => track.stop());
            this.localStream = null;
        }
        if (this.peerConnection) {
            this.peerConnection.close();
            this.peerConnection = null;
        }

        fetch('api/webrtc_signal.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'end_call', session_id: this.sessionId })
        }).catch(() => {});

        this.sessionId = 0;
        const modal = document.getElementById('webrtcCallModal');
        if (modal) modal.style.display = 'none';
        const incomingModal = document.getElementById('webrtcIncomingModal');
        if (incomingModal) incomingModal.style.display = 'none';
    }
}

// Global instance & trigger helper
window.vsWebRTC = new VehicleSamparkWebRTC();

function initiateWebRtcVoiceCall(codeNumber) {
    if (window.vsWebRTC) {
        window.vsWebRTC.startCall(codeNumber);
    }
}

// Automatically start background incoming call listener for owner
document.addEventListener("DOMContentLoaded", function() {
    if (window.vsWebRTC) {
        const urlParams = new URLSearchParams(window.location.search);
        const code = urlParams.get('code') || 'QRC-853B-32D7';
        window.vsWebRTC.startOwnerCallListener(code);
    }
});
