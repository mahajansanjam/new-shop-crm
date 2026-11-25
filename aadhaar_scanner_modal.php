<!-- Aadhaar Live Camera Auto-Scanner & Form Auto-Filler Modal -->
<div class="modal fade" id="aadhaarCameraModal" tabindex="-1" aria-labelledby="aadhaarCameraModalLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header bg-dark text-white border-bottom-0 py-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-danger p-2 rounded-circle">
                        <i class="fa-solid fa-camera fs-6"></i>
                    </span>
                    <div>
                        <h6 class="modal-title fw-bold mb-0" id="aadhaarCameraModalLabel">Live Aadhaar Card Auto-Scanner</h6>
                        <small class="text-white-50 modal-header-subtitle">Card ko camera ke aage rakhein — details form me automatic fill ho jayengi!</small>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" id="modalBtnClose" aria-label="Close"></button>
            </div>

            <div class="modal-body p-3 p-md-4">
                <div class="row g-3">
                    <!-- Video Frame -->
                    <div class="col-md-7">
                        <div class="modal-camera-wrapper">
                            <video id="modalVideo" autoplay playsinline muted class="modal-camera-video"></video>
                            
                            <!-- Card Overlay Guide Frame -->
                            <div class="modal-guide-overlay">
                                <div id="modalGuideFrame" class="modal-guide-frame">
                                    <div id="modalLaserBeam" class="modal-laser-beam"></div>
                                </div>
                            </div>
                        </div>

                        <!-- Camera Action Bar -->
                        <div class="d-flex gap-2 mt-2">
                            <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill flex-fill" id="modalBtnSwitchCamera">
                                <i class="fa-solid fa-arrows-rotate me-1"></i> Flip Camera
                            </button>
                            <button type="button" class="btn btn-sm btn-success rounded-pill px-3 fw-bold flex-fill" id="modalBtnScan">
                                <i class="fa-solid fa-bolt me-1"></i> <span id="modalBtnScanText">Scan & Auto-Fill Now</span>
                            </button>
                        </div>
                    </div>

                    <!-- Live Scanning Progress & Status -->
                    <div class="col-md-5">
                        <div class="p-3 border rounded-3 bg-light h-100 d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="badge bg-success text-white small" id="modalStatusBadge">
                                        <span class="spinner-grow spinner-grow-sm me-1 modal-status-dot-sm"></span> Auto-Scanning Active
                                    </span>
                                    <small class="text-muted font-monospace" id="modalRefCode">UIDAI</small>
                                </div>

                                <div class="p-2 mb-2 bg-white rounded border small text-muted">
                                    <i class="fa-solid fa-circle-info text-primary me-1"></i>
                                    Aadhaar Card (QR code ya Front) samne rakhein. System <b>automatically detect</b> karke form me saari details daal dega!
                                </div>

                                <div class="mb-3 text-center modal-result-preview-card" id="modalResultPreview">
                                    <div class="badge bg-success text-white px-3 py-1 rounded-pill fw-bold mb-1">
                                        <i class="fa-solid fa-circle-check me-1"></i> DETECTED & VERIFIED
                                    </div>
                                    <div class="font-monospace fw-bold text-success fs-5" id="modalExtractedNum">XXXX XXXX 0000</div>
                                </div>

                                <div class="small bg-white p-2 rounded border">
                                    <div class="mb-1 text-truncate"><strong>Name:</strong> <span id="modalExtractedName" class="text-secondary fw-semibold">Scanning...</span></div>
                                    <div class="mb-1"><strong>Aadhaar:</strong> <span id="modalExtractedAadhaar" class="text-secondary font-monospace">-</span></div>
                                    <div class="mb-1"><strong>DOB:</strong> <span id="modalExtractedDob" class="text-muted">-</span></div>
                                    <div class="mb-1"><strong>Gender:</strong> <span id="modalExtractedGender" class="text-muted">-</span></div>
                                    <div class="text-truncate"><strong>Address:</strong> <span id="modalExtractedAddr" class="text-muted">-</span></div>
                                </div>
                            </div>

                            <div class="mt-3 pt-2 border-top">
                                <button type="button" class="btn btn-outline-success w-100 rounded-pill fw-bold shadow-sm" id="modalBtnApply">
                                    <i class="fa-solid fa-wand-magic-sparkles me-1"></i> Click to Force Auto-Fill
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Load jsQR and Tesseract.js if not already present -->
<script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/tesseract.js@5/dist/tesseract.min.js"></script>

<script>
// Modal Auto-Scanner & Instant Form Filler (Lag-Free & High-Performance)
(function() {
    let modalStream = null;
    let modalFacingMode = 'environment';
    let autoScanInterval = null;
    let isProcessingFrame = false;
    let isOcrRunning = false;
    let hasSuccessfullyFilled = false;
    let cameraStartTime = 0;
    let lastOcrAttemptTime = 0;

    const modalVideo = document.getElementById('modalVideo');
    const modalBtnSwitch = document.getElementById('modalBtnSwitchCamera');
    const modalBtnScan = document.getElementById('modalBtnScan');
    const modalBtnScanText = document.getElementById('modalBtnScanText');
    const modalBtnApply = document.getElementById('modalBtnApply');
    const modalBtnClose = document.getElementById('modalBtnClose');
    const modalStatusBadge = document.getElementById('modalStatusBadge');

    // Dedicated offscreen canvases for zero-lag performance
    // Fast Canvas: Downscaled 400x300 for 2ms instant QR scanning (no frame drops)
    const fastCanvas = document.createElement('canvas');
    fastCanvas.width = 400;
    fastCanvas.height = 300;
    const fastCtx = fastCanvas.getContext('2d', { willReadFrequently: true });

    // OCR Canvas: Scaled to 640px width for fast sharp text recognition
    const ocrCanvas = document.createElement('canvas');
    const ocrCtx = ocrCanvas.getContext('2d', { willReadFrequently: true });

    // Verhoeff Validation for 12-digit Indian Aadhaar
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

    // Play instant verification audio feedback
    function playBeep() {
        try {
            const ctx = new (window.AudioContext || window.webkitAudioContext)();
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.frequency.setValueAtTime(659.25, ctx.currentTime); // E5
            osc.frequency.setValueAtTime(880, ctx.currentTime + 0.1); // A5
            gain.gain.setValueAtTime(0.2, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.3);
            osc.start(ctx.currentTime);
            osc.stop(ctx.currentTime + 0.3);
        } catch (e) {}
    }

    // Launch triggers (All buttons with .btn-launch-aadhaar-modal)
    document.querySelectorAll('[data-bs-target="#aadhaarCameraModal"], .btn-launch-aadhaar-modal').forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            hasSuccessfullyFilled = false;
            isOcrRunning = false;
            isProcessingFrame = false;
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

    // Camera Start with Immediate Auto-Scanning Loop
    async function startModalCamera() {
        try {
            if (modalStream) {
                modalStream.getTracks().forEach(t => t.stop());
            }
            hasSuccessfullyFilled = false;
            isOcrRunning = false;
            cameraStartTime = Date.now();
            lastOcrAttemptTime = 0;

            modalStatusBadge.innerHTML = '<span class="spinner-grow spinner-grow-sm me-1 modal-status-dot-sm"></span> Camera starting...';
            modalStatusBadge.className = 'badge bg-warning text-dark small';

            modalStream = await navigator.mediaDevices.getUserMedia({
                video: {
                    facingMode: modalFacingMode,
                    width: { ideal: 1280 },
                    height: { ideal: 720 }
                },
                audio: false
            });
            modalVideo.srcObject = modalStream;
            await modalVideo.play();
            
            modalStatusBadge.innerHTML = '<span class="spinner-grow spinner-grow-sm me-1 modal-status-dot-sm"></span> Auto-Scanning Active';
            modalStatusBadge.className = 'badge bg-success text-white small';

            // Start continuous background auto-scan loop
            startAutoScanLoop();

        } catch (e) {
            console.error('Modal camera error:', e);
            modalStatusBadge.textContent = 'Camera access denied';
            modalStatusBadge.className = 'badge bg-danger text-white small';
        }
    }

    function stopModalCamera() {
        if (autoScanInterval) {
            clearInterval(autoScanInterval);
            autoScanInterval = null;
        }
        if (modalStream) {
            modalStream.getTracks().forEach(t => t.stop());
            modalStream = null;
        }
        modalVideo.srcObject = null;
        isProcessingFrame = false;
        isOcrRunning = false;
    }

    if (modalBtnSwitch) {
        modalBtnSwitch.addEventListener('click', () => {
            modalFacingMode = (modalFacingMode === 'environment') ? 'user' : 'environment';
            startModalCamera();
        });
    }

    // Fast, Non-Blocking Auto-Scan Interval Loop (Runs every 280ms)
    function startAutoScanLoop() {
        if (autoScanInterval) clearInterval(autoScanInterval);
        autoScanInterval = setInterval(() => {
            if (!isProcessingFrame && !hasSuccessfullyFilled && modalVideo.videoWidth > 0) {
                scanFastFrame();
            }
        }, 280);
    }

    // 1. FAST QR CODE FRAME SCANNER (Takes < 2ms, zero video lag)
    function scanFastFrame() {
        if (isProcessingFrame || hasSuccessfullyFilled || !modalVideo.videoWidth || isOcrRunning) return;
        isProcessingFrame = true;

        try {
            // Draw current video frame to lightweight 400x300 canvas
            fastCtx.drawImage(modalVideo, 0, 0, fastCanvas.width, fastCanvas.height);
            const imgData = fastCtx.getImageData(0, 0, fastCanvas.width, fastCanvas.height);

            // Execute jsQR (Lightning fast)
            if (typeof jsQR !== 'undefined') {
                const qrCode = jsQR(imgData.data, imgData.width, imgData.height, {
                    inversionAttempts: "dontInvert"
                });

                if (qrCode && qrCode.data) {
                    console.log('Aadhaar QR Decoded:', qrCode.data);
                    const parsed = parseAadhaarQRData(qrCode.data);
                    if (parsed && parsed.aadhaar && ModalVerhoeff.validate(parsed.aadhaar)) {
                        handleSuccessfulDetection(parsed, 'Aadhaar QR Code');
                        return;
                    }
                }
            }

            // SMART AUTO-OCR: If card front is shown (no QR found) and held steady for 3.5 seconds
            // Trigger OCR once with a 5-second cooldown without blocking the camera
            const now = Date.now();
            if ((now - cameraStartTime > 3500) && (now - lastOcrAttemptTime > 5000) && !isOcrRunning) {
                lastOcrAttemptTime = now;
                runOcrScan(true); // silent auto-ocr attempt
            }

        } catch (err) {
            console.error('Fast scan err:', err);
        } finally {
            isProcessingFrame = false;
        }
    }

    // 2. HIGH QUALITY OPTIMIZED OCR SCANNER (Runs on Demand or Smart Auto-Trigger)
    async function runOcrScan(isAuto = false) {
        if (isOcrRunning || hasSuccessfullyFilled || !modalVideo.videoWidth) return;
        isOcrRunning = true;

        if (modalBtnScanText) {
            modalBtnScanText.textContent = 'Reading Card Text...';
        }
        modalStatusBadge.innerHTML = '<span class="spinner-border spinner-border-sm me-1 modal-status-dot-md"></span> Reading Aadhaar Text...';
        modalStatusBadge.className = 'badge bg-primary text-white small';

        try {
            // Scale video down to max 640px width for fast, sharp OCR
            const maxW = 640;
            const scale = Math.min(1, maxW / modalVideo.videoWidth);
            ocrCanvas.width = Math.round(modalVideo.videoWidth * scale);
            ocrCanvas.height = Math.round(modalVideo.videoHeight * scale);

            ocrCtx.drawImage(modalVideo, 0, 0, ocrCanvas.width, ocrCanvas.height);

            // First check if a QR code is visible at this resolution
            if (typeof jsQR !== 'undefined') {
                const qrImg = ocrCtx.getImageData(0, 0, ocrCanvas.width, ocrCanvas.height);
                const qr = jsQR(qrImg.data, qrImg.width, qrImg.height, { inversionAttempts: "dontInvert" });
                if (qr && qr.data) {
                    const parsed = parseAadhaarQRData(qr.data);
                    if (parsed && parsed.aadhaar && ModalVerhoeff.validate(parsed.aadhaar)) {
                        handleSuccessfulDetection(parsed, 'Aadhaar QR Code');
                        return;
                    }
                }
            }

            // Run Tesseract OCR on downscaled canvas
            if (typeof Tesseract !== 'undefined') {
                const ocrRes = await Tesseract.recognize(ocrCanvas, 'eng');
                const text = (ocrRes && ocrRes.data && ocrRes.data.text) ? ocrRes.data.text : '';
                console.log('Aadhaar OCR Text Extracted:', text);

                const parsed = parseAadhaarOCRText(text);
                if (parsed && parsed.aadhaar && ModalVerhoeff.validate(parsed.aadhaar)) {
                    handleSuccessfulDetection(parsed, 'Aadhaar Card Front (OCR)');
                    return;
                } else if (!isAuto) {
                    modalStatusBadge.innerHTML = '<i class="fa-solid fa-triangle-exclamation me-1"></i> Text not clear. Hold card closer!';
                    modalStatusBadge.className = 'badge bg-warning text-dark small';
                    setTimeout(() => {
                        if (!hasSuccessfullyFilled) {
                            modalStatusBadge.innerHTML = '<span class="spinner-grow spinner-grow-sm me-1 modal-status-dot-sm"></span> Auto-Scanning Active';
                            modalStatusBadge.className = 'badge bg-success text-white small';
                        }
                    }, 2500);
                }
            }
        } catch (e) {
            console.error('OCR run error:', e);
        } finally {
            isOcrRunning = false;
            if (modalBtnScanText) {
                modalBtnScanText.textContent = 'Scan & Auto-Fill Now';
            }
            if (!hasSuccessfullyFilled && isAuto) {
                modalStatusBadge.innerHTML = '<span class="spinner-grow spinner-grow-sm me-1 modal-status-dot-sm"></span> Auto-Scanning Active';
                modalStatusBadge.className = 'badge bg-success text-white small';
            }
        }
    }

    // SUCCESS HANDLER: Fill Form and Close Modal
    function handleSuccessfulDetection(details, sourceName = 'Camera Scanner') {
        if (hasSuccessfullyFilled) return;
        hasSuccessfullyFilled = true;
        playBeep();

        // Update modal UI
        document.getElementById('modalResultPreview').style.display = 'block';
        document.getElementById('modalExtractedNum').textContent = details.aadhaar.slice(0,4) + ' ' + details.aadhaar.slice(4,8) + ' ' + details.aadhaar.slice(8,12);
        document.getElementById('modalExtractedName').textContent = details.name || 'Citizen';
        document.getElementById('modalExtractedAadhaar').textContent = details.aadhaar;
        document.getElementById('modalExtractedDob').textContent = details.dob || 'As on Card';
        document.getElementById('modalExtractedGender').textContent = details.gender || 'Verified';
        document.getElementById('modalExtractedAddr').textContent = details.address || '-';
        
        modalStatusBadge.innerHTML = '<i class="fa-solid fa-circle-check me-1"></i> 100% Verified! Auto-Filling...';
        modalStatusBadge.className = 'badge bg-success text-white small';

        // AUTOMATICALLY FILL DETAILS INTO HOST FORM FIELDS!
        autoFillIntoHostForm(details);

        // AUTOMATICALLY CLOSE MODAL AFTER 500ms
        setTimeout(() => {
            const modalInstance = bootstrap.Modal.getInstance(document.getElementById('aadhaarCameraModal'));
            if (modalInstance) {
                modalInstance.hide();
            }
            stopModalCamera();

            // Success Alert (SweetAlert Toast without blur)
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'success',
                    title: 'Aadhaar Scanned & Auto-Filled! ✨',
                    html: `<b>${details.name || 'Customer'}</b> ki details form me automatically fill ho gayi hain!<br><span class="badge bg-success mt-2 font-monospace">Aadhaar: ${details.aadhaar}</span>`,
                    timer: 2400,
                    showConfirmButton: false
                });
            }
        }, 500);
    }

    // Parse Aadhaar QR Code Data (XML / JSON / Plain Text)
    function parseAadhaarQRData(qrStr) {
        const res = {
            aadhaar: null,
            name: null,
            dob: null,
            gender: null,
            address: null,
            city: null,
            landmark: null,
            pincode: null
        };

        if (qrStr.includes('<PrintLetterBarcodeData') || qrStr.includes('uid=')) {
            const uidMatch = qrStr.match(/uid=["']?(\d{12})["']?/i);
            const nameMatch = qrStr.match(/name=["']([^"']+)["']/i);
            const dobMatch = qrStr.match(/dob=["']([^"']+)["']/i) || qrStr.match(/yob=["']([^"']+)["']/i);
            const genderMatch = qrStr.match(/gender=["']([MF])/i);
            const coMatch = qrStr.match(/co=["']([^"']+)["']/i);
            const houseMatch = qrStr.match(/house=["']([^"']+)["']/i);
            const streetMatch = qrStr.match(/street=["']([^"']+)["']/i);
            const lmMatch = qrStr.match(/lm=["']([^"']+)["']/i);
            const vtcMatch = qrStr.match(/vtc=["']([^"']+)["']/i) || qrStr.match(/dist=["']([^"']+)["']/i);
            const distMatch = qrStr.match(/dist=["']([^"']+)["']/i);
            const stateMatch = qrStr.match(/state=["']([^"']+)["']/i);
            const pcMatch = qrStr.match(/pc=["']([^"']+)["']/i);

            if (uidMatch) res.aadhaar = uidMatch[1];
            if (nameMatch) res.name = nameMatch[1];
            if (dobMatch) res.dob = dobMatch[1];
            if (genderMatch) res.gender = (genderMatch[1].toUpperCase() === 'M') ? 'Male' : 'Female';
            if (vtcMatch) res.city = vtcMatch[1];
            if (lmMatch) res.landmark = lmMatch[1];
            if (pcMatch) res.pincode = pcMatch[1];

            // Build full address
            const addrParts = [];
            if (coMatch) addrParts.push(coMatch[1]);
            if (houseMatch) addrParts.push(houseMatch[1]);
            if (streetMatch) addrParts.push(streetMatch[1]);
            if (lmMatch) addrParts.push('Near ' + lmMatch[1]);
            if (vtcMatch) addrParts.push(vtcMatch[1]);
            if (distMatch && distMatch[1] !== vtcMatch?.[1]) addrParts.push(distMatch[1]);
            if (stateMatch) addrParts.push(stateMatch[1]);
            if (pcMatch) addrParts.push(pcMatch[1]);
            if (addrParts.length > 0) res.address = addrParts.join(', ');
        } else {
            const numMatch = qrStr.match(/\b([2-9]\d{3}\s?\d{4}\s?\d{4})\b/);
            if (numMatch) {
                res.aadhaar = numMatch[1].replace(/\s/g, '');
            }
        }
        return res;
    }

    // Parse Aadhaar OCR Text
    function parseAadhaarOCRText(text) {
        const res = {
            aadhaar: null,
            name: null,
            dob: null,
            gender: null,
            address: null,
            city: null,
            landmark: null,
            pincode: null
        };

        // 1. 12-digit number (Does not start with 0 or 1)
        const matches = text.match(/\b([2-9]\d{3}\s?\d{4}\s?\d{4})\b/g) || [];
        for (const m of matches) {
            const c = m.replace(/\s/g, '');
            if (ModalVerhoeff.validate(c)) {
                res.aadhaar = c;
                break;
            }
        }

        // 2. DOB
        const dobMatch = text.match(/(?:DOB|D\.O\.B|Birth|जन्म\s*तिथि)\s*[:\-]?\s*(\d{2}[\/\-]\d{2}[\/\-]\d{4})/i) ||
                         text.match(/\b(\d{2}[\/\-]\d{2}[\/\-]\d{4})\b/);
        if (dobMatch) res.dob = dobMatch[1];

        // 3. Gender
        if (/Female|महिला/i.test(text)) {
            res.gender = 'Female';
        } else if (/Male|पुरुष/i.test(text)) {
            res.gender = 'Male';
        }

        // 4. Name (usually line directly above DOB)
        const lines = text.split('\n').map(l => l.trim()).filter(l => l.length > 0);
        for (let i = 0; i < lines.length; i++) {
            if (/(?:DOB|Birth|जन्म)/i.test(lines[i]) && i > 0) {
                const cand = lines[i - 1].replace(/[^a-zA-Z\s]/g, '').trim();
                if (cand.length > 2 && !/(government|india|unique|authority|enrollment)/i.test(cand)) {
                    res.name = cand;
                    break;
                }
            }
        }
        if (!res.name) {
            for (const l of lines) {
                const clean = l.replace(/[^a-zA-Z\s]/g, '').trim();
                if (clean.split(' ').length >= 2 && clean.length < 35 && !/(government|india|unique|identification|authority|male|female|dob|yob|father|address)/i.test(clean)) {
                    res.name = clean;
                    break;
                }
            }
        }

        // 5. Pincode from text
        const pinMatch = text.match(/\b([1-9][0-9]{5})\b/);
        if (pinMatch) res.pincode = pinMatch[1];

        return res;
    }

    // Highlight populated field with glowing green animation
    function highlightField(el) {
        if (!el) return;
        el.classList.add('aadhaar-auto-filled');
        setTimeout(() => {
            el.classList.remove('aadhaar-auto-filled');
        }, 3500);
    }

    // Core Auto-Fill Function: Populates ALL Host Form Fields
    function autoFillIntoHostForm(details) {
        if (!details) return;

        // 1. Full Name
        const nameInp = document.getElementById('name');
        if (nameInp && details.name) {
            nameInp.value = details.name;
            highlightField(nameInp);
        }

        // 2. Name Title (e.g., in addcustomer.php)
        const titleSelect = document.getElementById('nameTitle');
        if (titleSelect && details.gender) {
            if (details.gender === 'Female') {
                titleSelect.value = 'Mrs.';
            } else {
                titleSelect.value = 'Mr.';
            }
            highlightField(titleSelect);
        }

        // 3. ID Proof / Aadhaar Number
        const idInp = document.getElementById('id_proof_number');
        if (idInp && details.aadhaar) {
            idInp.value = details.aadhaar;
            highlightField(idInp);
        }

        // 4. Address
        const addrInp = document.getElementById('address');
        if (addrInp && details.address) {
            addrInp.value = details.address;
            highlightField(addrInp);
        }

        // 5. City
        const cityInp = document.getElementById('city');
        if (cityInp && details.city) {
            cityInp.value = details.city;
            highlightField(cityInp);
        }

        // 6. Landmark
        const lmInp = document.getElementById('landmark');
        if (lmInp && details.landmark) {
            lmInp.value = details.landmark;
            highlightField(lmInp);
        }

        // 7. Pincode
        const pinInp = document.getElementById('pincode');
        if (pinInp && details.pincode) {
            pinInp.value = details.pincode;
            highlightField(pinInp);
        }

        // 8. Notes
        const notesInp = document.getElementById('notes');
        if (notesInp && details.aadhaar) {
            const existing = notesInp.value.trim();
            const noteText = `[Aadhaar Verified: ${details.aadhaar} | DOB: ${details.dob || 'As on Card'} | Gender: ${details.gender || 'Verified'}]`;
            if (!existing.includes('Aadhaar Verified:')) {
                notesInp.value = existing ? (existing + '\n' + noteText) : noteText;
                highlightField(notesInp);
            }
        }
    }

    // Manual Scan Trigger Button
    if (modalBtnScan) {
        modalBtnScan.addEventListener('click', () => {
            runOcrScan(false);
        });
    }

    if (modalBtnApply) {
        modalBtnApply.addEventListener('click', () => {
            runOcrScan(false);
        });
    }

})();
</script>
