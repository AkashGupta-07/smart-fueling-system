<?php
require_once 'db.php';
requireLogin();

// Get transaction ID from URL or session
$transaction_id = isset($_GET['txn']) ? escapeString($_GET['txn']) : 
                 (isset($_SESSION['transaction_id']) ? $_SESSION['transaction_id'] : '');

if (!$transaction_id) {
    $_SESSION['error'] = "No transaction specified!";
    header("Location: dashboard.php");
    exit();
}

// Get transaction details
$sql = "SELECT t.*, u.name as user_name, u.email as user_email, u.phone as user_phone,
               p.pump_number, p.location as pump_location
        FROM transactions t
        LEFT JOIN users u ON t.user_id = u.id
        LEFT JOIN pumps p ON t.pump_id = p.id
        WHERE t.transaction_id = '$transaction_id' 
        AND t.user_id = {$_SESSION['user_id']}";
$transaction = fetchSingle($sql);

if (!$transaction) {
    $_SESSION['error'] = "Transaction not found!";
    header("Location: dashboard.php");
    exit();
}

// Mark receipt as generated
if (!$transaction['receipt_generated']) {
    executeQuery("UPDATE transactions SET receipt_generated = TRUE WHERE id = {$transaction['id']}");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt - Smart Fueling System</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Courier New', monospace;
        }
        
        body {
            background: #f5f5f5;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }
        
        @media print {
            body {
                background: white;
            }
            .no-print {
                display: none !important;
            }
        }
        
        .receipt-container {
            background: white;
            width: 100%;
            max-width: 400px;
            box-shadow: 0 0 30px rgba(0,0,0,0.1);
            border-radius: 10px;
            overflow: hidden;
            position: relative;
        }
        
        .receipt-header {
            background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .receipt-title {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 10px;
            letter-spacing: 2px;
        }
        
        .receipt-subtitle {
            font-size: 14px;
            opacity: 0.9;
        }
        
        .receipt-content {
            padding: 30px;
        }
        
        .receipt-details {
            margin-bottom: 30px;
        }
        
        .receipt-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 12px;
            padding-bottom: 12px;
            border-bottom: 1px dashed #ddd;
        }
        
        .receipt-label {
            color: #666;
            font-weight: bold;
        }
        
        .receipt-value {
            text-align: right;
            font-weight: 500;
        }
        
        .receipt-divider {
            height: 2px;
            background: #ddd;
            margin: 25px 0;
            position: relative;
        }
        
        .receipt-divider:before {
            content: '';
            position: absolute;
            top: -5px;
            left: 50%;
            transform: translateX(-50%);
            width: 20px;
            height: 20px;
            background: white;
            border: 2px solid #ddd;
            border-radius: 50%;
        }
        
        .receipt-total {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
            margin: 30px 0;
        }
        
        .total-label {
            font-size: 18px;
            color: #666;
            margin-bottom: 10px;
        }
        
        .total-amount {
            font-size: 36px;
            font-weight: bold;
            color: #2c3e50;
        }
        
        .barcode {
            text-align: center;
            margin: 30px 0;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        
        .barcode-text {
            font-family: 'Libre Barcode 128', cursive;
            font-size: 40px;
            letter-spacing: 5px;
        }
        
        .receipt-footer {
            text-align: center;
            padding: 20px;
            color: #666;
            font-size: 12px;
            border-top: 1px solid #eee;
        }
        
        .action-buttons {
            display: flex;
            gap: 15px;
            padding: 30px;
            background: #f8f9fa;
            border-top: 1px solid #eee;
        }
        
        .btn {
            flex: 1;
            padding: 12px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
            transition: all 0.3s;
            text-align: center;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-primary {
            background: #3498db;
            color: white;
        }
        
        .btn-primary:hover {
            background: #2980b9;
        }
        
        .btn-success {
            background: #2ecc71;
            color: white;
        }
        
        .btn-success:hover {
            background: #27ae60;
        }
        
        .btn-secondary {
            background: #95a5a6;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #7f8c8d;
        }
        
        .thank-you {
            text-align: center;
            padding: 20px;
            color: #27ae60;
            font-weight: bold;
            font-size: 18px;
            border-top: 2px dashed #27ae60;
            margin-top: 20px;
        }
        
        .safety-tips {
            background: #fff5f5;
            padding: 15px;
            border-radius: 8px;
            margin-top: 20px;
            font-size: 12px;
            color: #e74c3c;
        }
        
        .company-info {
            text-align: center;
            margin: 20px 0;
            font-size: 12px;
            color: #666;
        }
    </style>
    <link href="https://fonts.googleapis.com/css2?family=Libre+Barcode+128&display=swap" rel="stylesheet">
</head>
<body>
    <div class="receipt-container">
        <div class="receipt-header">
            <div class="receipt-title">SMART FUELING</div>
            <div class="receipt-subtitle">Self-Service Fuel Station</div>
        </div>
        
        <div class="receipt-content">
            <div class="company-info">
                <p>123 Fuel Street, Mumbai, Maharashtra 400001</p>
                <p>GSTIN: 27ABCDE1234F1Z5 | Phone: 022-12345678</p>
            </div>
            
            <div class="receipt-details">
                <div class="receipt-row">
                    <span class="receipt-label">Receipt No:</span>
                    <span class="receipt-value"><?php echo $transaction['transaction_id']; ?></span>
                </div>
                
                <div class="receipt-row">
                    <span class="receipt-label">Date & Time:</span>
                    <span class="receipt-value"><?php echo date('d/m/Y H:i:s', strtotime($transaction['transaction_date'])); ?></span>
                </div>
                
                <div class="receipt-row">
                    <span class="receipt-label">Customer:</span>
                    <span class="receipt-value"><?php echo htmlspecialchars($transaction['user_name']); ?></span>
                </div>
                
                <div class="receipt-row">
                    <span class="receipt-label">Pump No:</span>
                    <span class="receipt-value"><?php echo htmlspecialchars($transaction['pump_number']); ?></span>
                </div>
                
                <div class="receipt-divider"></div>
                
                <div class="receipt-row">
                    <span class="receipt-label">Fuel Type:</span>
                    <span class="receipt-value"><?php echo htmlspecialchars($transaction['fuel_type']); ?></span>
                </div>
                
                <div class="receipt-row">
                    <span class="receipt-label">Quantity:</span>
                    <span class="receipt-value"><?php echo $transaction['quantity']; ?> Liters</span>
                </div>
                
                <div class="receipt-row">
                    <span class="receipt-label">Rate per Liter:</span>
                    <span class="receipt-value">₹<?php echo number_format($transaction['total_amount'] / $transaction['quantity'], 2); ?></span>
                </div>
                
                <div class="receipt-row">
                    <span class="receipt-label">Payment Method:</span>
                    <span class="receipt-value"><?php echo $transaction['payment_method'] ?? 'Online Payment'; ?></span>
                </div>
                
                <div class="receipt-row">
                    <span class="receipt-label">Payment Status:</span>
                    <span class="receipt-value" style="color: #27ae60;">✅ <?php echo $transaction['payment_status']; ?></span>
                </div>
            </div>
            
            <div class="receipt-total">
                <div class="total-label">TOTAL AMOUNT</div>
                <div class="total-amount">₹<?php echo number_format($transaction['total_amount'], 2); ?></div>
            </div>
            
            <div class="barcode">
                <div class="barcode-text">*<?php echo $transaction['transaction_id']; ?>*</div>
                <div style="margin-top: 10px; font-size: 12px; color: #666;">
                    Scan for digital verification
                </div>
            </div>
            
            <div class="safety-tips">
                ⚠️ SAFETY: Drive safely | No smoking for 15 minutes | Report issues to attendant
            </div>
            
            <div class="thank-you">
                Thank you for fueling with us! 🚗
            </div>
        </div>
        
        <div class="receipt-footer">
            <p>This is a computer-generated receipt. No signature required.</p>
            <p>Valid for 30 days from date of issue</p>
            <p>For queries, contact: support@smartfueling.com</p>
        </div>
        
        <div class="action-buttons no-print">
            <button onclick="window.print()" class="btn btn-primary">🖨️ Print Receipt</button>
            <a href="dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
            <a href="history.php" class="btn btn-success">View History</a>
        </div>
    </div>

    <script>
        // Auto-print option (optional)
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('print') === 'true') {
            window.print();
        }
        
        // Generate PDF (simplified)
        function generatePDF() {
            alert('PDF generation would require a library like jsPDF. This is a demo.');
        }
        
        // Share receipt
        function shareReceipt() {
            if (navigator.share) {
                navigator.share({
                    title: 'Fueling Receipt',
                    text: 'My fueling receipt from Smart Fueling System',
                    url: window.location.href
                });
            } else {
                alert('Copy this URL to share: ' + window.location.href);
            }
        }
    </script>
</body>
</html>