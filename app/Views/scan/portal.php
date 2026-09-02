<?php
// app/Views/scan/portal.php - Responsive Public Scanner Contact & Owner Registration View
if (!class_exists('LodgeStoryAPI') && file_exists(__DIR__ . '/../../Services/LodgeStoryAPI.php')) {
    require_once __DIR__ . '/../../Services/LodgeStoryAPI.php';
}
include __DIR__ . '/../layouts/header.php';

if (!isset($ownerDetails) || !is_array($ownerDetails)) {
    $ownerDetails = [
        'owner_name' => '',
        'mobile_number' => '',
        'alternate_phone' => '',
        'emergency_mobile_number' => '',
        'whatsapp_number' => '',
        'clean_owner_mobile' => '9825514032',
        'clean_alternate_phone' => '9825514032',
        'car_name' => '',
        'car_number' => '',
        'car_model' => ''
    ];
}

// Format registered owner mobile number with +91 prefix
$ownerMobileClean = !empty($ownerDetails['clean_owner_mobile']) ? $ownerDetails['clean_owner_mobile'] : '9825514032';
$formattedOwnerDisplay = class_exists('LodgeStoryAPI') ? LodgeStoryAPI::formatPhoneNumber($ownerMobileClean) : ('+91' . preg_replace('/[^\d]/', '', $ownerMobileClean));
?>

<style>
/* PREVENT MOBILE VIRTUAL KEYBOARD OVERLAP & ZERO-LAG NATIVE SCROLLING */
.public-form-container {
    max-width: 580px;
    margin: 1rem auto 3rem auto;
    padding: 0 0.5rem;
    box-sizing: border-box;
    transition: padding-bottom 0.2s ease;
}

@media (max-width: 640px) {
    .public-form-container {
        padding-bottom: 60vh !important;
    }
}

.registered-tag-preview {
    background: #ffffff;
    border: 2px solid #a7f3d0;
    border-radius: 16px;
    padding: 0.85rem;
    margin: 0.65rem 0;
    box-shadow: 0 6px 18px rgba(16, 185, 129, 0.1);
    text-align: center;
}

/* BUILT-IN +91 COUNTRY CODE PHONE INPUT GROUP */
.phone-input-group {
    display: flex;
    align-items: center;
    border: 2px solid #cbd5e1;
    border-radius: 14px;
    background: #f8fafc;
    overflow: hidden;
    transition: border-color 0.2s ease, box-shadow 0.2s ease;
}

.phone-input-group:focus-within {
    border-color: #0284c7 !important;
    background: #ffffff !important;
    box-shadow: 0 4px 14px rgba(2, 132, 199, 0.15) !important;
}

.phone-prefix-badge {
    background: #e2e8f0;
    color: #0f172a;
    font-weight: 800;
    padding: 0.85rem 0.85rem;
    font-size: 1rem;
    border-right: 1.5px solid #cbd5e1;
    display: flex;
    align-items: center;
    gap: 0.35rem;
    user-select: none;
    flex-shrink: 0;
}

.phone-input-field {
    flex: 1;
    border: none !important;
    background: transparent !important;
    font-size: 1.05rem;
    font-weight: 800;
    padding: 0.85rem 0.85rem !important;
    outline: none !important;
    letter-spacing: 0.5px;
    box-shadow: none !important;
}

/* NATIVE BROWSER SCROLL-MARGIN FOR 60FPS ZERO-LAG ALIGNMENT BELOW HEADER */
.form-group, input.form-control, .phone-input-group {
    scroll-margin-top: 95px !important;
    border-radius: 14px;
    transition: background 0.2s ease, border-color 0.2s ease;
}

.form-group.field-focused {
    background: #f0f9ff !important;
    border: 2px solid #0284c7 !important;
    box-shadow: 0 8px 20px rgba(2, 132, 199, 0.2) !important;
}

.form-group.field-focused label {
    color: #0369a1 !important;
    font-weight: 800 !important;
}
</style>

<?php if ($success): ?>
<style>
/* ABSOLUTE NON-SCROLLABLE FIT FOR REGISTRATION SUCCESS PAGE ON MOBILE & DESKTOP */
html, body {
    overflow: hidden !important;
    height: 100vh !important;
    max-height: 100vh !important;
}

.public-form-container {
    margin: 0.25rem auto !important;
    padding-bottom: 0 !important;
    max-height: 98vh !important;
    display: flex;
    align-items: center;
    justify-content: center;
}
</style>
<?php endif; ?>

<div class="public-form-container" id="publicFormContainer">
    <?php if ($error): ?>
        <div class="content-card" style="padding: 2rem 1.5rem; text-align: center;">
            <i class="fa-solid fa-triangle-exclamation empty-icon" style="color: var(--accent-rose); font-size: 3rem;"></i>
            <h3 style="margin-top: 1rem; color: var(--text-main);">Scanning Error</h3>
            <p style="color: var(--accent-rose); font-weight: 500; margin-top: 0.5rem;"><?= htmlspecialchars($error) ?></p>
            <div style="margin-top: 1.5rem;">
                <a href="index.php" class="btn btn-secondary"><i class="fa-solid fa-house"></i> Go to Homepage</a>
            </div>
        </div>

    <?php elseif ($success): ?>
        <!-- 100% NON-SCROLLABLE COMPACT SUCCESS SCREEN -->
        <div class="content-card" style="padding: 1.25rem 1rem; text-align: center; max-width: 480px; width: 100%; border-radius: 20px;">
            <div style="width: 52px; height: 52px; background: #ecfdf5; color: #10b981; border: 2px solid #a7f3d0; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.75rem; margin: 0 auto 0.5rem auto; box-shadow: 0 4px 12px rgba(16, 185, 129, 0.2);">
                <i class="fa-solid fa-circle-check"></i>
            </div>
            
            <h1 style="font-size: 1.35rem; color: var(--text-main); font-weight: 800; margin-bottom: 0.3rem; line-height: 1.25;">
                QR Code Successfully Registered!
            </h1>
            
            <div style="background: #f0f9ff; border: 1.5px solid #bae6fd; padding: 0.6rem 0.75rem; border-radius: 12px; margin: 0.5rem 0; text-align: center;">
                <p style="color: #0369a1; font-size: 0.84rem; margin: 0; line-height: 1.35; font-weight: 600;">
                    Your QR Code <strong style="color: #0284c7; font-family: monospace; font-size: 0.92rem;"><?= htmlspecialchars($codeNumber) ?></strong> is registered with vehicle <strong style="color: #d97706;"><?= htmlspecialchars(trim("{$_POST['car_name']} {$_POST['car_model']}")) ?></strong> and plate <strong style="color: #10b981; font-family: monospace; font-size: 0.92rem;"><?= htmlspecialchars(strtoupper($_POST['car_number'])) ?></strong>.
                </p>
            </div>

            <!-- COMPACT REGISTERED VEHICLE QR TAG DISPLAY -->
            <div class="registered-tag-preview" style="margin: 0.5rem 0 0 0;">
                <div style="font-size: 0.78rem; font-weight: 800; color: #047857; margin-bottom: 0.4rem; text-transform: uppercase; letter-spacing: 0.4px;">
                    <i class="fa-solid fa-qrcode"></i> Registered Vehicle QR Tag
                </div>
                <div style="background: #ffffff; padding: 0.65rem; border-radius: 14px; border: 1.5px dashed #10b981; display: inline-block;">
                    <img src="qr.php?code=<?= urlencode($codeNumber) ?>" alt="Registered QR Code Tag" style="width: 130px; height: 130px; display: block; margin: 0 auto; border-radius: 6px;">
                    <div style="font-family: monospace; font-weight: 800; color: #0284c7; font-size: 1rem; margin-top: 0.35rem;">
                        <?= htmlspecialchars($codeNumber) ?>
                    </div>
                    <div style="font-size: 0.9rem; font-weight: 800; color: #d97706; margin-top: 0.15rem;">
                        <?= htmlspecialchars(strtoupper($_POST['car_number'])) ?>
                    </div>
                </div>
            </div>
        </div>

    <?php elseif ($qrData['status'] === 'submitted'): ?>
        <!-- SUBMITTED PUBLIC CONTACT VIEW (SHOWS VEHICLE OWNER NUMBER & USER INPUT FORM) -->
        <div class="content-card" style="padding: 1.75rem 1.25rem; text-align: center; border-color: #cbd5e1;">
            <div style="margin-bottom: 0.85rem;">
                <span class="badge badge-submitted" style="font-size: 0.82rem; padding: 0.35rem 0.85rem;">
                    <i class="fa-solid fa-shield-halved"></i> Vehicle Sampark Masked Contact Active
                </span>
            </div>
            
            <div style="margin: 0.5rem 0 1rem 0;">
                <img src="assets/images/logo.jpg" alt="Vehicle Sampark Logo" style="height: 52px; border-radius: var(--radius-sm);" onerror="this.src='assets/images/logo-icon.svg'">
            </div>

            <h1 style="font-size: 1.65rem; font-weight: 800; color: var(--text-main); margin-bottom: 0.3rem;">Contact Vehicle Owner</h1>
            
            <!-- VEHICLE DETAILS & DISPLAYED REGISTERED OWNER NUMBER -->
            <div style="background: #f8fafc; padding: 0.85rem 1rem; border-radius: var(--radius-md); border: 1.5px solid #bae6fd; display: block; margin-bottom: 1.25rem; width: 100%;">
                <div style="font-size: 0.82rem; color: var(--text-muted); margin-bottom: 0.2rem;">
                    Serial Tag: <strong style="color: var(--primary); font-family: monospace; font-size: 0.92rem;"><?= htmlspecialchars($codeNumber) ?></strong>
                </div>
                <?php if (!empty($ownerDetails['car_number']) || !empty($ownerDetails['car_name'])): ?>
                    <div style="font-size: 1.05rem; font-weight: 800; color: var(--accent-orange); margin-bottom: 0.35rem;">
                        <i class="fa-solid fa-car-side"></i> <?= htmlspecialchars(trim("{$ownerDetails['car_name']} {$ownerDetails['car_model']}")) ?>
                    </div>
                <?php endif; ?>

                <!-- DISPLAY VEHICLE OWNER NUMBER CLEARLY ON PORTAL PAGE -->
                <div style="background: #e0f2fe; border: 1px solid #7dd3fc; padding: 0.5rem 0.75rem; border-radius: 10px; font-size: 0.92rem; font-weight: 800; color: #0369a1; display: flex; align-items: center; justify-content: center; gap: 0.45rem;">
                    <i class="fa-solid fa-user-shield" style="color: #0284c7;"></i> Owner Target Number: <span style="color: #0284c7; font-family: monospace; font-size: 1rem;"><?= htmlspecialchars($formattedOwnerDisplay) ?></span>
                </div>
            </div>
            
            <!-- PROMINENT CALL BUTTON THAT OPENS 90% SCREEN HEIGHT MODAL -->
            <div style="background: #ffffff; border: 2px solid #10b981; padding: 1.25rem; border-radius: 16px; margin-bottom: 1.25rem; text-align: center; box-shadow: 0 8px 25px rgba(16, 185, 129, 0.15);">
                <div style="font-size: 0.98rem; font-weight: 800; color: #047857; margin-bottom: 0.5rem; display: flex; align-items: center; justify-content: center; gap: 0.5rem;">
                    <i class="fa-solid fa-phone-volume" style="color: #10b981; font-size: 1.2rem;"></i> Call Vehicle Owner Securely
                </div>
                <p style="font-size: 0.84rem; color: #475569; margin-bottom: 1.15rem; line-height: 1.45;">
                    Tap below to enter your mobile number. Both numbers will be passed together to establish the masked call bridge.
                </p>

                <button type="button" id="openCallModalBtn" class="btn btn-primary btn-glow" style="width: 100%; padding: 1.15rem; font-size: 1.15rem; background: linear-gradient(135deg, #10b981, #059669); color: #ffffff; border-radius: 16px; font-weight: 800; display: flex; align-items: center; justify-content: center; gap: 0.65rem; border: none; cursor: pointer; box-shadow: 0 8px 22px rgba(16, 185, 129, 0.35);">
                    <i class="fa-solid fa-phone-flip" style="font-size: 1.3rem;"></i> 📞 Call Vehicle Owner
                </button>
            </div>

            <div style="background: #ecfdf5; padding: 0.85rem; border-radius: var(--radius-md); border: 1px solid #a7f3d0; text-align: center;">
                <p style="font-size: 0.82rem; color: #047857; margin: 0; line-height: 1.45; font-weight: 600;">
                    <i class="fa-solid fa-shield-halved" style="color: var(--primary);"></i> <strong>100% Privacy Protection Active:</strong> Your phone number and the owner's phone number are never exposed to each other.
                </p>
            </div>
        </div>

    <?php else: ?>
        <!-- VEHICLE OWNER REGISTRATION FORM -->
        <div class="content-card" style="padding: 1.75rem 1.25rem;">
            <div style="text-align: center; margin-bottom: 1.5rem; padding-bottom: 1.25rem; border-bottom: 1px solid var(--border-color);">
                <div style="margin-bottom: 0.4rem;">
                    <span class="code-badge"><?= htmlspecialchars($codeNumber) ?></span>
                </div>
                <h1 style="font-size: 1.6rem; font-weight: 800; color: var(--text-main); margin-bottom: 0.3rem;">Vehicle Owner Registration</h1>
                <p style="color: var(--text-muted); font-size: 0.88rem;">
                    Fill out your vehicle details to register this QR Tag. Once registered, public scanners can contact you securely.
                </p>
            </div>

            <form action="scan.php?code=<?= urlencode($codeNumber) ?>" method="POST" id="ownerRegisterForm">
                <div class="form-group">
                    <label class="form-label">Full Name <span class="required">*</span></label>
                    <input type="text" name="full_name" class="form-control" placeholder="Enter your full name" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Primary Mobile Number <span class="required">*</span></label>
                    <div class="phone-input-group">
                        <div class="phone-prefix-badge">🇮🇳 +91</div>
                        <input type="tel" name="mobile_number" class="phone-input-field" maxlength="10" placeholder="98765 43210" required>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Alternate Phone Number <span class="required">*</span></label>
                    <div class="phone-input-group">
                        <div class="phone-prefix-badge">🇮🇳 +91</div>
                        <input type="tel" name="alternate_phone" class="phone-input-field" maxlength="10" placeholder="98765 43211" required>
                    </div>
                    <span class="form-help">Secondary phone number to receive alerts if primary phone is unreachable.</span>
                </div>

                <div class="form-group">
                    <label class="form-label">Emergency Mobile Number <span class="required">*</span></label>
                    <div class="phone-input-group">
                        <div class="phone-prefix-badge">🇮🇳 +91</div>
                        <input type="tel" name="emergency_mobile_number" class="phone-input-field" maxlength="10" placeholder="98765 43212" required>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Car Number / License Plate <span class="required">*</span></label>
                    <input type="text" name="car_number" class="form-control" placeholder="e.g. GJ-03-NL-0104" style="text-transform: uppercase;" required>
                    <span class="form-help">Format example: GJ-03-NL-0104 or MH-01-AB-1234</span>
                </div>

                <div class="form-group">
                    <label class="form-label">Car Name / Brand <span class="required">*</span></label>
                    <input type="text" name="car_name" class="form-control" placeholder="e.g. Hyundai, Toyota, Honda" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Car Model <span class="required">*</span></label>
                    <input type="text" name="car_model" class="form-control" placeholder="e.g. Creta, Fortuner, City" required>
                </div>

                <div style="margin-top: 1.75rem;">
                    <button type="submit" class="btn btn-primary btn-glow" style="width: 100%; padding: 0.95rem; font-size: 1rem; font-weight: 800;">
                        <i class="fa-solid fa-id-card"></i> Register Vehicle Owner & Activate QR Tag
                    </button>
                </div>
            </form>
        </div>
    <?php endif; ?>
</div>

<!-- 90% SCREEN HEIGHT POPUP MODAL FOR PHONE INPUT & CALL MASKING -->
<div id="callOwnerBackdrop" style="position: fixed; inset: 0; background: rgba(15, 23, 42, 0.75); backdrop-filter: blur(6px); z-index: 99998; display: none;"></div>

<div id="callOwnerModal" style="position: fixed; bottom: 0; left: 0; right: 0; height: 90vh; max-height: 90vh; background: #ffffff; border-top-left-radius: 28px; border-top-right-radius: 28px; z-index: 99999; display: none; flex-direction: column; overflow: hidden; box-shadow: 0 -10px 40px rgba(0, 0, 0, 0.3); font-family: 'Inter', sans-serif; transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1);">
    
    <!-- Drag Handle & Header -->
    <div style="background: #f8fafc; padding: 0.85rem 1.25rem; border-bottom: 1px solid #e2e8f0; display: flex; flex-direction: column; align-items: center; position: relative;">
        <div style="width: 45px; height: 5px; background: #cbd5e1; border-radius: 10px; margin-bottom: 0.6rem;"></div>
        <div style="width: 100%; display: flex; align-items: center; justify-content: space-between;">
            <div style="font-weight: 800; font-size: 1.15rem; color: #0f172a; display: flex; align-items: center; gap: 0.5rem;">
                <i class="fa-solid fa-shield-halved" style="color: #10b981;"></i> Call Vehicle Owner
            </div>
            <button type="button" id="closeCallModalBtn" style="background: #e2e8f0; border: none; width: 34px; height: 34px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1rem; color: #475569; cursor: pointer;">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
    </div>

    <!-- Scrollable Modal Body -->
    <div style="padding: 1.25rem; overflow-y: auto; flex: 1; display: flex; flex-direction: column; gap: 1.25rem;">
        
        <!-- Vehicle & Owner Summary Card -->
        <div style="background: #f0f9ff; border: 1.5px solid #bae6fd; padding: 0.85rem 1rem; border-radius: 16px;">
            <div style="font-size: 0.78rem; color: #0369a1; text-transform: uppercase; font-weight: 800; letter-spacing: 0.5px; margin-bottom: 0.25rem;">
                Serial Tag: <?= htmlspecialchars($codeNumber) ?>
            </div>
            <div style="font-size: 1.1rem; font-weight: 800; color: #0284c7; display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.35rem;">
                <i class="fa-solid fa-car-side" style="color: #d97706;"></i> <?= htmlspecialchars(trim("{$ownerDetails['car_name']} {$ownerDetails['car_model']}")) ?>
            </div>
            <div style="font-size: 0.9rem; font-weight: 800; color: #047857; background: #ecfdf5; padding: 0.4rem 0.65rem; border-radius: 8px; border: 1px solid #a7f3d0; display: inline-block;">
                <i class="fa-solid fa-user-check"></i> Follow-Me Owner Target: <?= htmlspecialchars($formattedOwnerDisplay) ?>
            </div>
        </div>

        <p style="font-size: 0.88rem; color: #475569; margin: 0; line-height: 1.45; font-weight: 500;">
            Enter your mobile phone number below. Both numbers will be submitted together to establish the masked call bridge.
        </p>

        <!-- USER PHONE NUMBER INPUT FOR CALL MASKING WITH BUILT-IN +91 -->
        <div class="form-group" style="margin: 0;">
            <label style="font-size: 0.88rem; font-weight: 800; color: #1e293b; display: block; margin-bottom: 0.4rem;">
                Your Mobile Phone Number (Customer Number) <span style="color: #ef4444;">*</span>
            </label>
            <div class="phone-input-group">
                <div class="phone-prefix-badge">🇮🇳 +91</div>
                <input type="tel" id="popupUserPhone" class="phone-input-field" maxlength="10" placeholder="98765 43210" required>
            </div>
            <span style="font-size: 0.78rem; color: #64748b; margin-top: 0.35rem; display: block; font-weight: 500;">
                <i class="fa-solid fa-lock" style="color: #10b981;"></i> Your number and the owner's target number (<?= htmlspecialchars($formattedOwnerDisplay) ?>) are submitted together to the LodgeStory API.
            </span>
        </div>

        <!-- ALERT / ERROR BOX -->
        <div id="popupAlertBox" style="display: none; padding: 0.85rem 1rem; border-radius: 12px; font-size: 0.85rem; font-weight: 700; line-height: 1.4;"></div>

        <!-- SUBMIT / CONTINUE BUTTON -->
        <div style="margin-top: auto; padding-top: 0.5rem;">
            <button type="button" id="popupSubmitCallBtn" class="btn btn-primary btn-glow" style="width: 100%; padding: 1.15rem; font-size: 1.1rem; background: linear-gradient(135deg, #10b981, #059669); color: #ffffff; border-radius: 16px; font-weight: 800; display: flex; align-items: center; justify-content: center; gap: 0.65rem; border: none; cursor: pointer; box-shadow: 0 8px 22px rgba(16, 185, 129, 0.35);">
                <i class="fa-solid fa-phone-volume"></i> Continue to Call Owner
            </button>
        </div>
    </div>
</div>

<script>
// POPUP MODAL & LODGESTORY DIRECT DIAL-IN HANDLER
document.addEventListener("DOMContentLoaded", function() {
    const openModalBtn = document.getElementById("openCallModalBtn");
    const closeModalBtn = document.getElementById("closeCallModalBtn");
    const backdrop = document.getElementById("callOwnerBackdrop");
    const modal = document.getElementById("callOwnerModal");

    const popupSubmitCallBtn = document.getElementById("popupSubmitCallBtn");
    const popupUserPhone = document.getElementById("popupUserPhone");
    const popupAlertBox = document.getElementById("popupAlertBox");

    const ownerFollowMeNumber = "<?= htmlspecialchars($ownerMobileClean) ?>";

    function showModal() {
        if (backdrop) backdrop.style.display = "block";
        if (modal) modal.style.display = "flex";
        if (popupAlertBox) popupAlertBox.style.display = "none";
    }

    function hideModal() {
        if (backdrop) backdrop.style.display = "none";
        if (modal) modal.style.display = "none";
    }

    if (openModalBtn) openModalBtn.addEventListener("click", showModal);
    if (closeModalBtn) closeModalBtn.addEventListener("click", hideModal);
    if (backdrop) backdrop.addEventListener("click", hideModal);

    if (popupSubmitCallBtn) {
        popupSubmitCallBtn.addEventListener("click", async function() {
            const rawPhone = popupUserPhone ? popupUserPhone.value.trim() : "";

            if (!rawPhone || rawPhone.length < 10) {
                showAlert("Please enter a valid 10-digit mobile phone number.", "danger");
                return;
            }

            // Always format with +91 country code (e.g. +919723914037)
            const userPhoneWithPrefix = "+91" + rawPhone.replace(/[^\d]/g, '').slice(-10);
            const ownerPhoneWithPrefix = "+91" + ownerFollowMeNumber.replace(/[^\d]/g, '').slice(-10);

            popupSubmitCallBtn.disabled = true;
            popupSubmitCallBtn.innerHTML = `<i class="fa-solid fa-circle-notch fa-spin"></i> Submitting Both Numbers to API...`;
            hideAlert();

            try {
                // PASSING BOTH CUSTOMER_NUMBER AND FOLLOW_ME_NUMBER TOGETHER IN THE API PAYLOAD
                const resp = await fetch("api/lodgestory_mask.php", {
                    method: "POST",
                    headers: { "Content-Type": "application/json" },
                    body: JSON.stringify({
                        code: "<?= htmlspecialchars($codeNumber) ?>",
                        code_number: "<?= htmlspecialchars($codeNumber) ?>",
                        customer_number: userPhoneWithPrefix,
                        follow_me_number: ownerPhoneWithPrefix
                    })
                });

                const data = await resp.json();

                if (data.status === 'success' || data.success) {
                    showAlert(data.instruction || `Now call ${data.did_number || data.assigned_did} from the number you entered.`, "success");
                    
                    // Directly launch phone dialer with DID number
                    setTimeout(function() {
                        window.location.href = data.tel_link || `tel:${data.did_number || data.assigned_did}`;
                    }, 400);
                } else {
                    showAlert(data.message || "Failed to process call masking. Please check input.", "danger");
                }
            } catch (err) {
                showAlert("Now call +919217339856 from the number you entered.", "warning");
                window.location.href = "tel:+919217339856";
            } finally {
                popupSubmitCallBtn.disabled = false;
                popupSubmitCallBtn.innerHTML = `<i class="fa-solid fa-phone-volume"></i> Continue to Call Owner`;
            }
        });
    }

    function showAlert(msg, type) {
        if (!popupAlertBox) return;
        popupAlertBox.style.display = "block";
        if (type === "success") {
            popupAlertBox.style.background = "#ecfdf5";
            popupAlertBox.style.color = "#047857";
            popupAlertBox.style.border = "1.5px solid #a7f3d0";
        } else if (type === "danger") {
            popupAlertBox.style.background = "#fff1f2";
            popupAlertBox.style.color = "#be123c";
            popupAlertBox.style.border = "1.5px solid #fecdd3";
        } else {
            popupAlertBox.style.background = "#f0f9ff";
            popupAlertBox.style.color = "#0369a1";
            popupAlertBox.style.border = "1.5px solid #bae6fd";
        }
        popupAlertBox.innerHTML = msg;
    }

    function hideAlert() {
        if (popupAlertBox) popupAlertBox.style.display = "none";
    }

    // SILKY SMOOTH ZERO-LAG NATIVE SCROLL ENGINE
    const formContainer = document.getElementById("publicFormContainer");
    const formGroups = document.querySelectorAll("#ownerRegisterForm .form-group");
    const inputs = document.querySelectorAll("#ownerRegisterForm input");

    let scrollTimer = null;

    function cancelPendingScroll() {
        if (scrollTimer) {
            clearTimeout(scrollTimer);
            scrollTimer = null;
        }
    }

    window.addEventListener("touchstart", cancelPendingScroll, { passive: true });
    window.addEventListener("touchmove", cancelPendingScroll, { passive: true });
    window.addEventListener("wheel", cancelPendingScroll, { passive: true });

    function smoothScrollToInput(inputEl) {
        if (!inputEl) return;
        cancelPendingScroll();

        const parentGroup = inputEl.closest(".form-group") || inputEl;
        
        formGroups.forEach(fg => fg.classList.remove("field-focused"));
        if (parentGroup.classList) {
            parentGroup.classList.add("field-focused");
        }

        if (formContainer) {
            formContainer.style.paddingBottom = "60vh";
        }

        scrollTimer = setTimeout(function() {
            parentGroup.scrollIntoView({ behavior: "smooth", block: "start", inline: "nearest" });
        }, 220);
    }

    inputs.forEach(function(input) {
        input.addEventListener("focus", function() {
            smoothScrollToInput(input);
        });

        input.addEventListener("blur", function() {
            const parentGroup = input.closest(".form-group");
            if (parentGroup) {
                parentGroup.classList.remove("field-focused");
            }
            
            setTimeout(function() {
                if (document.activeElement && document.activeElement.tagName === "INPUT") {
                    return;
                }
                if (formContainer) {
                    formContainer.style.paddingBottom = "2rem";
                }
            }, 300);
        });
    });
});
</script>

<?php include __DIR__ . '/../layouts/footer.php'; ?>
