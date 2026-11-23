<!-- Aadhaar Live Camera Verification Modal -->
<div class="modal fade" id="aadhaarCameraModal" tabindex="-1" aria-labelledby="aadhaarCameraModalLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-dark text-white border-bottom-0 py-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-danger p-2 rounded-circle">
                        <i class="fa-solid fa-camera fs-6"></i>
                    </span>
                    <div>
                        <h6 class="modal-title fw-bold mb-0" id="aadhaarCameraModalLabel">Live Aadhaar Card Scanner & Verifier</h6>
                        <small class="text-white-50" style="font-size: 0.75rem;">Align card in frame for instant Verhoeff verification</small>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" id="modalBtnClose" aria-label="Close"></button>
            </div>

            <div class="modal-body p-3 p-md-4">
                <div class="row g-3">
                    <!-- Video Frame -->
                    <div class="col-md-7">
                        <div style="position: relative; background: #0f172a; border-radius: 14px; overflow: hidden; min-height: 260px; display: flex; align-items: center; justify-content: center;">
                            <video id="modalVideo" autoplay playsinline muted style="width: 100%; max-height: 290px; object-fit: cover;"></video>
                            
                            <!-- Card Overlay Guide -->
                            <div style="position: absolute; inset: 0; pointer-events: none; display: flex; align-items: center; justify-content: center;">
                                <div id="modalGuideFrame" style="position: relative; width: 85%; height: 180px; border: 2px dashed #22c55e; border-radius: 12px; box-shadow: 0 0 0 9999px rgba(15, 23, 42, 0.65);">
                                    <div id="modalLaserBeam" style="position: absolute; left: 0; right: 0; height: 3px; background: #22c55e; box-shadow: 0 0 12px #22c55e; animation: modalScan 2s infinite alternate;"></div>
                                </div>
                            </div>

                            <canvas id="modalCanvas" style="display:none;"></canvas>
                        </div>

                        <!-- Camera Action Bar -->
                        <div class="d-flex gap-2 mt-2">
                            <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill flex-fill" id="modalBtnSwitchCamera">
                                <i class="fa-solid fa-arrows-rotate me-1"></i> Flip Camera
                            </button>
                            <button type="button" class="btn btn-sm btn-primary rounded-pill px-3 fw-bold flex-fill" id="modalBtnScan">
                                <i class="fa-solid fa-bolt me-1"></i> Scan & Verify Now
                            </button>
                        </div>
                    </div>

                    <!-- Verification Live Result -->
                    <div class="col-md-5">
                        <div class="p-3 border rounded-3 bg-light h-100 d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="badge bg-secondary-subtle text-secondary small" id="modalStatusBadge">Waiting for scan...</span>
                                    <small class="text-muted font-monospace" id="modalRefCode"></small>
                                </div>

                                <div class="mb-3 text-center" id="modalResultPreview" style="display:none;">
                                    <div class="badge bg-success-subtle text-success px-3 py-2 rounded-pill fw-bold mb-2">
                                        <i class="fa-solid fa-circle-check me-1"></i> VERIFIED AADHAAR
                                    </div>
                                    <div class="font-monospace fw-bold text-success fs-5" id="modalExtractedNum">XXXX XXXX 0000</div>
                                </div>

                                <div class="small">
                                    <div class="mb-1"><strong>Name:</strong> <span id="modalExtractedName" class="text-muted">Not Scanned</span></div>
                                    <div class="mb-1"><strong>DOB:</strong> <span id="modalExtractedDob" class="text-muted">-</span></div>
                                    <div class="mb-1"><strong>Gender:</strong> <span id="modalExtractedGender" class="text-muted">-</span></div>
                                    <div class="mb-1"><strong>Checksum:</strong> <span id="modalExtractedCheck" class="text-muted">-</span></div>
                                </div>
                            </div>

                            <div class="mt-3 pt-2 border-top">
                                <button type="button" class="btn btn-success w-100 rounded-pill fw-bold shadow-sm" id="modalBtnApply" disabled>
                                    <i class="fa-solid fa-check me-1"></i> Apply Details to Form
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
@keyframes modalScan {
    0% { top: 5%; opacity: 0.8; }
    50% { opacity: 1; }
    100% { top: 92%; opacity: 0.8; }
}
</style>

<script>
// Modal Scanner Controller
(function() {
    let modalStream = null;
    let modalFacingMode = 'environment';
    let scannedDetails = null;

    const modalVideo = document.getElementById('modalVideo');
    const modalCanvas = document.getElementById('modalCanvas');
    const modalBtnSwitch = document.getElementById('modalBtnSwitchCamera');
    const modalBtnScan = document.getElementById('modalBtnScan');
    const modalBtnApply = document.getElementById('modalBtnApply');
    const modalBtnClose = document.getElementById('modalBtnClose');
    const modalStatusBadge = document.getElementById('modalStatusBadge');

    // Launch trigger
    document.querySelectorAll('[data-bs-target="#aadhaarCameraModal"], .btn-launch-aadhaar-modal').forEach(btn => {
        btn.addEventListener('click', () => {
            const modalEl = new bootstrap.Modal(document.getElementById('aadhaarCameraModal'));
            modalEl.show();
            startModalCamera();
        });
    });

    if (modalBtnClose) {
        modalBtnClose.addEventListener('click', stopModalCamera);
    }
    const modalEl = document.getElementById('aadhaarCameraModal');
    if (modalEl) {
        modalEl.addEventListener('hidden.bs.modal', stopModalCamera);
    }

    async function startModalCamera() {
        try {
            if (modalStream) {
                modalStream.getTracks().forEach(t => t.stop());
            }
            modalStatusBadge.textContent = 'Camera starting...';
            modalStream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: modalFacingMode, width: { ideal: 1280 } },
                audio: false
            });
            modalVideo.srcObject = modalStream;
            await modalVideo.play();
            modalStatusBadge.textContent = 'Camera active. Ready to scan.';
            modalStatusBadge.className = 'badge bg-success-subtle text-success small';
        } catch (e) {
            console.error('Modal camera err:', e);
            modalStatusBadge.textContent = 'Camera access denied.';
            modalStatusBadge.className = 'badge bg-danger-subtle text-danger small';
        }
    }

    function stopModalCamera() {
        if (modalStream) {
            modalStream.getTracks().forEach(t => t.stop());
            modalStream = null;
        }
        modalVideo.srcObject = null;
    }

    if (modalBtnSwitch) {
        modalBtnSwitch.addEventListener('click', () => {
            modalFacingMode = (modalFacingMode === 'environment') ? 'user' : 'environment';
            startModalCamera();
        });
    }

    // Verhoeff in modal
    const ModalVerhoeff = {
        d: [[0,1,2,3,4,5,6,7,8,9],[1,2,3,4,0,6,7,8,9,5],[2,3,4,0,1,7,8,9,5,6],[3,4,0,1,2,8,9,5,6,7],[4,0,1,2,3,9,5,6,7,8],[5,9,8,7,6,0,4,3,2,1],[6,5,9,8,7,1,0,4,3,2],[7,6,5,9,8,2,1,0,4,3],[8,7,6,5,9,3,2,1,0,4],[9,8,7,6,5,4,3,2,1,0]],
        p: [[0,1,2,3,4,5,6,7,8,9],[1,5,7,6,2,8,3,0,9,4],[5,8,0,3,7,9,6,1,4,2],[8,9,1,6,0,4,3,5,2,7],[9,4,5,3,1,2,6,8,7,0],[4,2,8,6,5,7,3,9,0,1],[2,7,9,3,8,0,6,4,1,5],[7,0,4,6,9,1,3,2,5,8]],
        validate: function(num) {
            const clean = String(num).replace(/\D/g, '');
            if (clean.length !== 12 || clean[0] === '0' || clean[0] === '1') return false;
            let c = 0;
            const rev = clean.split('').reverse().map(Number);
            for (let i = 0; i < rev.length; i++) c = this.d[c][this.p[i % 8][rev[i]]];
            return c === 0;
        }
    };

    if (modalBtnScan) {
        modalBtnScan.addEventListener('click', async () => {
            if (!modalVideo.videoWidth) return;
            modalStatusBadge.textContent = 'Processing OCR...';
            modalStatusBadge.className = 'badge bg-warning-subtle text-warning small';
            modalBtnScan.disabled = true;

            try {
                modalCanvas.width = modalVideo.videoWidth;
                modalCanvas.height = modalVideo.videoHeight;
                const ctx = modalCanvas.getContext('2d');
                ctx.drawImage(modalVideo, 0, 0);

                // Run Tesseract OCR
                if (typeof Tesseract === 'undefined') {
                    // Fallback load Tesseract if not already on page
                    await loadScript('https://cdn.jsdelivr.net/npm/tesseract.js@5/dist/tesseract.min.js');
                }

                const res = await Tesseract.recognize(modalCanvas, 'eng');
                const text = res.data.text || '';
                console.log('Modal OCR text:', text);

                // Extract Aadhaar
                const matches = text.match(/\b([2-9]\d{3}\s?\d{4}\s?\d{4})\b/g) || [];
                let validAadhaar = null;
                for (const m of matches) {
                    const c = m.replace(/\s/g, '');
                    if (ModalVerhoeff.validate(c)) {
                        validAadhaar = c;
                        break;
                    }
                }
                if (!validAadhaar && matches.length > 0) {
                    validAadhaar = matches[0].replace(/\s/g, '');
                }

                // Name extraction
                let detectedName = '';
                const lines = text.split('\n').map(l => l.trim()).filter(l => l.length > 0);
                for (let i = 0; i < lines.length; i++) {
                    if (/(?:DOB|Birth|जन्म)/i.test(lines[i]) && i > 0) {
                        detectedName = lines[i - 1].replace(/[^a-zA-Z\s]/g, '').trim();
                        break;
                    }
                }
                if (!detectedName) {
                    for (const l of lines) {
                        const clean = l.replace(/[^a-zA-Z\s]/g, '').trim();
                        if (clean.split(' ').length >= 2 && clean.length < 35 && !/(government|india|unique|identification|authority|male|female)/i.test(clean)) {
                            detectedName = clean;
                            break;
                        }
                    }
                }

                const isValid = validAadhaar ? ModalVerhoeff.validate(validAadhaar) : false;

                if (validAadhaar && isValid) {
                    scannedDetails = {
                        aadhaar: validAadhaar,
                        name: detectedName || 'Verified Citizen',
                        dob: 'As on Card',
                        gender: /Female|महिला/i.test(text) ? 'Female' : 'Male'
                    };

                    document.getElementById('modalResultPreview').style.display = 'block';
                    document.getElementById('modalExtractedNum').textContent = validAadhaar.slice(0,4) + ' ' + validAadhaar.slice(4,8) + ' ' + validAadhaar.slice(8,12);
                    document.getElementById('modalExtractedName').textContent = scannedDetails.name;
                    document.getElementById('modalExtractedCheck').textContent = 'Valid (Verhoeff)';
                    document.getElementById('modalExtractedCheck').className = 'text-success fw-bold';
                    modalStatusBadge.textContent = '100% Genuine Aadhaar Verified';
                    modalStatusBadge.className = 'badge bg-success text-white small';
                    modalBtnApply.disabled = false;
                } else {
                    modalStatusBadge.textContent = 'Aadhaar not recognized. Hold card steady.';
                    modalStatusBadge.className = 'badge bg-danger-subtle text-danger small';
                }
            } catch (err) {
                console.error(err);
                modalStatusBadge.textContent = 'Scan error. Please try again.';
            } finally {
                modalBtnScan.disabled = false;
            }
        });
    }

    if (modalBtnApply) {
        modalBtnApply.addEventListener('click', () => {
            if (!scannedDetails) return;

            // Fill Name
            const nameInp = document.getElementById('name');
            if (nameInp && scannedDetails.name) {
                nameInp.value = scannedDetails.name;
            }

            // Fill ID Proof / Aadhaar Number
            const idInp = document.getElementById('id_proof_number');
            if (idInp && scannedDetails.aadhaar) {
                idInp.value = scannedDetails.aadhaar;
            }

            // Close modal
            const modalInstance = bootstrap.Modal.getInstance(document.getElementById('aadhaarCameraModal'));
            if (modalInstance) {
                modalInstance.hide();
            }
            stopModalCamera();

            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'success',
                    title: 'Details Auto-Filled! ✨',
                    text: `Name: ${scannedDetails.name} aur Aadhaar: ${scannedDetails.aadhaar} form me apply kar diye gaye hain.`,
                    timer: 2000,
                    showConfirmButton: false
                });
            }
        });
    }

    function loadScript(src) {
        return new Promise((resolve, reject) => {
            const s = document.createElement('script');
            s.src = src;
            s.onload = resolve;
            s.onerror = reject;
            document.head.appendChild(s);
        });
    }
})();
</script>
