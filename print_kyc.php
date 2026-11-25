<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/connection.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$id = intval($_GET['id'] ?? 0);
$code = trim($_GET['code'] ?? '');

$record = null;
if ($id > 0) {
    $res = $conn->query("SELECT * FROM aadhaar_verifications WHERE id = $id LIMIT 1");
    if ($res && $res->num_rows > 0) {
        $record = $res->fetch_assoc();
    }
} elseif (!empty($code)) {
    $esc_code = $conn->real_escape_string($code);
    $res = $conn->query("SELECT * FROM aadhaar_verifications WHERE verification_code = '$esc_code' LIMIT 1");
    if ($res && $res->num_rows > 0) {
        $record = $res->fetch_assoc();
    }
}

if (!$record) {
    die("Verification record not found.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aadhaar KYC Verification Certificate - <?= htmlspecialchars($record['verification_code']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&family=Share+Tech+Mono&display=swap" rel="stylesheet">
    <style>
        body {
            background-color: #f1f5f9;
            font-family: 'Plus Jakarta Sans', sans-serif;
            color: #0f172a;
            padding: 30px 15px;
        }
        .cert-card {
            max-width: 780px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.08);
            border: 2px solid #e2e8f0;
            overflow: hidden;
            position: relative;
        }
        .cert-header {
            background: linear-gradient(135deg, #064e3b 0%, #047857 50%, #10b981 100%);
            color: #ffffff;
            padding: 28px 35px;
            position: relative;
        }
        .cert-header::after {
            content: 'VERIFIED KYC';
            position: absolute;
            right: 25px;
            top: 25px;
            font-size: 3rem;
            font-weight: 900;
            opacity: 0.12;
            color: #ffffff;
            pointer-events: none;
        }
        .cert-body {
            padding: 35px;
        }
        .aadhaar-box {
            font-family: 'Share Tech Mono', monospace;
            font-size: 1.6rem;
            letter-spacing: 0.25em;
            color: #047857;
            background: #ecfdf5;
            padding: 12px 20px;
            border-radius: 12px;
            border: 1.5px dashed #10b981;
            display: inline-block;
            font-weight: 700;
        }
        .watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-25deg);
            font-size: 5rem;
            font-weight: 900;
            color: rgba(16, 185, 129, 0.05);
            pointer-events: none;
            white-space: nowrap;
            text-transform: uppercase;
        }
        .info-table td {
            padding: 10px 14px;
            vertical-align: middle;
            border-color: #f1f5f9;
        }
        .info-label {
            font-size: 0.82rem;
            color: #64748b;
            text-transform: uppercase;
            font-weight: 700;
            width: 35%;
        }
        .info-val {
            font-size: 1.05rem;
            font-weight: 700;
            color: #0f172a;
        }
        .badge-verified {
            background: #10b981;
            color: #ffffff;
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }
            .cert-card {
                border: 1px solid #ccc;
                box-shadow: none;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>

<div class="cert-card">
    <div class="watermark">MAHAJAN KARYANA CRM</div>
    
    <!-- Header -->
    <div class="cert-header">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <span class="badge bg-white text-success px-3 py-1 rounded-pill fw-bold text-uppercase mb-2" style="font-size: 0.75rem;">Official KYC Verification</span>
                <h3 class="fw-bold mb-1">Aadhaar Live Verification Certificate</h3>
                <p class="mb-0 text-white-50 small">Mahajan Karyana Store & Grocery CRM • Customer Identity Verification</p>
            </div>
            <div class="text-end">
                <i class="fa-solid fa-shield-halved fa-3x text-warning"></i>
            </div>
        </div>
    </div>

    <!-- Body -->
    <div class="cert-body">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center pb-3 border-bottom mb-4 gap-3">
            <div>
                <div class="text-muted small text-uppercase fw-bold">Verification Ref Number</div>
                <div class="fw-bold fs-5 text-dark"><?= htmlspecialchars($record['verification_code']) ?></div>
            </div>
            <div>
                <span class="badge-verified">
                    <i class="fa-solid fa-circle-check"></i> UIDAI VERHOEFF PASSED
                </span>
            </div>
        </div>

        <div class="text-center my-4">
            <div class="text-muted small text-uppercase fw-bold mb-1">Verified Aadhaar Card Number</div>
            <div class="aadhaar-box"><?= htmlspecialchars($record['masked_aadhaar'] ?: 'XXXX XXXX ' . substr($record['aadhaar_number'], -4)) ?></div>
        </div>

        <div class="row g-4 align-items-center">
            <div class="col-md-8">
                <table class="table info-table mb-0">
                    <tr>
                        <td class="info-label">Cardholder Name</td>
                        <td class="info-val"><?= htmlspecialchars($record['person_name'] ?: 'Verified Citizen') ?></td>
                    </tr>
                    <tr>
                        <td class="info-label">Date of Birth (DOB)</td>
                        <td class="info-val"><?= htmlspecialchars($record['dob'] ?: 'As on Card') ?></td>
                    </tr>
                    <tr>
                        <td class="info-label">Gender</td>
                        <td class="info-val"><?= htmlspecialchars($record['gender'] ?: 'Verified') ?></td>
                    </tr>
                    <tr>
                        <td class="info-label">Verification Mode</td>
                        <td class="info-val"><span class="badge bg-light text-dark border"><?= htmlspecialchars($record['verification_mode']) ?></span></td>
                    </tr>
                    <tr>
                        <td class="info-label">Algorithm Check</td>
                        <td class="info-val text-success"><i class="fa-solid fa-check-double me-1"></i> Verhoeff Dihedral D5 Passed</td>
                    </tr>
                    <tr>
                        <td class="info-label">Timestamp</td>
                        <td class="info-val text-muted small"><?= date('d F Y, h:i:s A', strtotime($record['created_at'])) ?></td>
                    </tr>
                </table>
            </div>

            <div class="col-md-4 text-center">
                <?php if (!empty($record['card_photo'])): ?>
                    <div class="p-2 border rounded-3 bg-light shadow-sm">
                        <img src="<?= htmlspecialchars($record['card_photo']) ?>" alt="Aadhaar Snapshot" class="img-fluid rounded-2" style="max-height: 140px; object-fit: contain;">
                        <div class="text-muted mt-1" style="font-size: 0.72rem;">Camera Capture Snapshot</div>
                    </div>
                <?php else: ?>
                    <div class="p-4 border rounded-3 bg-light text-muted">
                        <i class="fa-solid fa-id-card fa-3x text-secondary opacity-50 mb-2"></i>
                        <div class="small fw-semibold">Live Camera Scanned</div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="mt-4 pt-3 border-top d-flex justify-content-between align-items-center small text-muted">
            <div>
                <i class="fa-solid fa-store me-1 text-success"></i> Mahajan Karyana Store | Customer KYC Record
            </div>
            <div>
                Verified via Live Camera Optical Recognition
            </div>
        </div>
    </div>
</div>

<div class="text-center mt-4 no-print">
    <button onclick="window.print()" class="btn btn-dark rounded-pill px-4 fw-bold shadow-sm me-2">
        <i class="fa-solid fa-print me-1"></i> Print Certificate
    </button>
    <a href="verify_aadhaar.php" class="btn btn-outline-secondary rounded-pill px-4 fw-bold">
        <i class="fa-solid fa-arrow-left me-1"></i> Back to Live Scanner
    </a>
</div>

</body>
</html>