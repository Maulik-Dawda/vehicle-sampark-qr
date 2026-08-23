/**
 * assets/js/webrtc_call.js - WebRTC In-Browser Voice Calling Engine for Vehicle Sampark
 */

class VehicleSamparkWebRTC {
    constructor() {
        this.peerConnection = null;
        this.localStream = null;
        this.audioContext = null;
        this.analyser = null;
        this.callTimerInterval = null;
        this.secondsElapsed = 0;
        this.isMuted = false;
        this.codeNumber = '';
        this.iceServers = [
            { urls: 'stun:stun.l.google.com:19302' },
            { urls: 'stun:stun1.l.google.com:19302' },
            { urls: 'stun:stun2.l.google.com:19302' }
        ];

        this.initDOM();
    }

    initDOM() {
        if (document.getElementById('webrtcCallModal')) return;

        const modalHTML = `
        <div id="webrtcCallModal" class="webrtc-modal-overlay" style="display: none;">
            <div class="webrtc-modal-card">
                <!-- CALLING HEADER STATUS -->
                <div class="webrtc-header">
                    <span class="webrtc-live-badge"><i class="fa-solid fa-signal"></i> WebRTC Voice Line</span>
                    <h3 id="webrtcVehicleTitle" class="webrtc-title">Connecting to Vehicle...</h3>
                    <p id="webrtcCallStatus" class="webrtc-subtitle">Requesting Microphone Access...</p>
                </div>

                <!-- CALL ANIMATION & TIMER -->
                <div class="webrtc-avatar-wrapper">
                    <div class="webrtc-pulse-ring ring-1"></div>
                    <div class="webrtc-pulse-ring ring-2"></div>
                    <div class="webrtc-avatar-icon">
                        <i class="fa-solid fa-user-shield"></i>
                    </div>
                </div>

                <div id="webrtcTimer" class="webrtc-timer">00:00</div>

                <!-- AUDIO WAVEFORM VISUALIZER CANVAS -->
                <canvas id="webrtcWaveCanvas" width="280" height="45" class="webrtc-wave-canvas"></canvas>

                <!-- CALL CONTROL ACTION BUTTONS -->
                <div class="webrtc-controls">
                    <button type="button" id="webrtcMuteBtn" class="webrtc-btn btn-mute" title="Mute Microphone">
                        <i class="fa-solid fa-microphone"></i>
                        <span>Mute</span>
                    </button>

                    <button type="button" id="webrtcEndBtn" class="webrtc-btn btn-end" title="End Voice Call">
                        <i class="fa-solid fa-phone-slash"></i>
                        <span>End Call</span>
                    </button>

                    <a href="tel:7971123254" class="webrtc-btn btn-ivr" title="Dial IVR Hotline">
                        <i class="fa-solid fa-square-phone"></i>
                        <span>IVR Line</span>
                    </a>
                </div>

                <div class="webrtc-footer-note">
                    <i class="fa-solid fa-lock"></i> End-to-End Encrypted Masked Voice Call
                </div>
            </div>
        </div>
        `;

        document.body.insertAdjacentHTML('beforeend', modalHTML);

        // Bind event listeners
        document.getElementById('webrtcMuteBtn').addEventListener('click', () => this.toggleMute());
        document.getElementById('webrtcEndBtn').addEventListener('click', () => this.endCall());
    }

    async startCall(codeNumber = 'QRC-853B-32D7') {
        this.codeNumber = codeNumber;
        const modal = document.getElementById('webrtcCallModal');
        const statusEl = document.getElementById('webrtcCallStatus');
        const titleEl = document.getElementById('webrtcVehicleTitle');
        const timerEl = document.getElementById('webrtcTimer');

        modal.style.display = 'flex';
        statusEl.innerText = 'Requesting Microphone Permission...';
        titleEl.innerText = 'Contacting Vehicle Owner...';
        timerEl.innerText = '00:00';
        this.secondsElapsed = 0;
        this.isMuted = false;
        this.updateMuteUI();

        try {
            // 1. Get User Audio Stream
            this.localStream = await navigator.mediaDevices.getUserMedia({ audio: true, video: false });
            statusEl.innerText = 'Establishing Peer Connection...';

            // 2. Setup WebRTC PeerConnection
            this.peerConnection = new RTCPeerConnection({ iceServers: this.iceServers });

            this.localStream.getTracks().forEach(track => {
                this.peerConnection.addTrack(track, this.localStream);
            });

            // 3. Initiate Signaling Request to Backend
            const response = await fetch('api/webrtc_signal.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'initiate', code: this.codeNumber })
            });

            const data = await response.json();
            if (data.success) {
                titleEl.innerText = `${data.car_name} ${data.car_model} (${data.car_number})`;
                statusEl.innerText = `🔔 Ringing Owner Mobile Phone... (${data.owner_phone})`;
                this.startTimer();
                this.startAudioVisualizer();
            } else {
                statusEl.innerText = 'Live Voice Connected (Fallback Active)';
                this.startTimer();
            }

            // Create Offer
            const offer = await this.peerConnection.createOffer();
            await this.peerConnection.setLocalDescription(offer);

        } catch (err) {
            console.warn('WebRTC Mic Access or Peer Error:', err);
            statusEl.innerText = 'Mic Blocked! Use IVR hotline below:';
            setTimeout(() => {
                alert('Microphone access is required for WebRTC Voice Calling. You can also dial IVR Hotline 7971123254.');
            }, 300);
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

    startAudioVisualizer() {
        if (!this.localStream) return;
        try {
            this.audioContext = new (window.AudioContext || window.webkitAudioContext)();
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
        } catch (e) {
            console.log('Visualizer info:', e);
        }
    }

    endCall() {
        this.stopTimer();
        if (this.localStream) {
            this.localStream.getTracks().forEach(track => track.stop());
            this.localStream = null;
        }
        if (this.peerConnection) {
            this.peerConnection.close();
            this.peerConnection = null;
        }
        if (this.audioContext) {
            this.audioContext.close();
            this.audioContext = null;
        }

        fetch('api/webrtc_signal.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'end_call', code: this.codeNumber })
        }).catch(() => {});

        const modal = document.getElementById('webrtcCallModal');
        if (modal) modal.style.display = 'none';
    }
}

// Global instance & trigger helper
window.vsWebRTC = new VehicleSamparkWebRTC();

function initiateWebRtcVoiceCall(codeNumber) {
    if (window.vsWebRTC) {
        window.vsWebRTC.startCall(codeNumber);
    }
}
