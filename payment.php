<?php
require_once 'db.php';
requireLogin();

// Check if user has selected pump and fuel
if (!isset($_SESSION['selected_pump_id']) && !isset($_GET['pump_id'])) {
    $_SESSION['error'] = "Please select a pump and fuel first!";
    header("Location: dashboard.php");
    exit();
}

// Get selection data (from session or URL)
if (isset($_GET['pump_id'])) {
    $pump_id = (int)$_GET['pump_id'];
    $fuel_type = escapeString($_GET['fuel_type']);
    $quantity = (float)$_GET['quantity'];
} else {
    $pump_id = $_SESSION['selected_pump_id'];
    $fuel_type = $_SESSION['selected_fuel_type'];
    $quantity = $_SESSION['selected_quantity'];
}

// Get pump details
$pump = fetchSingle("SELECT * FROM pumps WHERE id = $pump_id");
if (!$pump) {
    $_SESSION['error'] = "Invalid pump selected!";
    header("Location: dashboard.php");
    exit();
}

// Get fuel price
$price_per_liter = $pump['price_per_liter'];
$total_amount = round($quantity * $price_per_liter, 2);

// Store in session for later use
$_SESSION['transaction_data'] = [
    'pump_id' => $pump_id,
    'fuel_type' => $fuel_type,
    'quantity' => $quantity,
    'total_amount' => $total_amount,
    'pump_number' => $pump['pump_number']
];

// Generate transaction ID
$transaction_id = 'TXN' . date('YmdHis') . rand(100, 999);
$_SESSION['transaction_id'] = $transaction_id;

// Create transaction record in database
$sql = "INSERT INTO transactions (transaction_id, user_id, pump_id, fuel_type, quantity, total_amount, payment_status, transaction_date) 
        VALUES ('$transaction_id', {$_SESSION['user_id']}, $pump_id, '$fuel_type', $quantity, $total_amount, 'Pending', NOW())";

if (executeQuery($sql)) {
    $_SESSION['transaction_db_id'] = getLastInsertId();
} else {
    $_SESSION['error'] = "Failed to create transaction. Please try again.";
    header("Location: dashboard.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment - Smart Fueling System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* ====== VARIABLES & RESET ====== */
        :root {
            --primary: #00a8ff;
            --primary-dark: #0097e6;
            --secondary: #ff9f1a;
            --accent: #ff3838;
            --success: #32ff7e;
            --warning: #ffaf40;
            --danger: #ff4d4d;
            --dark: #0c2461;
            --darker: #1a1a2e;
            --light: #f8f9fa;
            --gray: #7f8fa6;
            --gray-light: #dcdde1;
            --fuel-yellow: #ff9f1a;
            --fuel-orange: #ff793f;
            --fuel-blue: #00a8ff;
            --fuel-green: #32ff7e;
            --shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
            --shadow-lg: 0 20px 50px rgba(0, 0, 0, 0.25);
            --radius: 20px;
            --radius-sm: 12px;
            --transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, sans-serif;
        }

        body {
            background: linear-gradient(135deg, #0c2461 0%, #1a1a2e 100%);
            color: #ffffff;
            min-height: 100vh;
            overflow-x: hidden;
            position: relative;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: 
                radial-gradient(circle at 20% 80%, rgba(255, 159, 26, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(0, 168, 255, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 40% 40%, rgba(50, 255, 126, 0.05) 0%, transparent 50%);
            z-index: -1;
        }

        /* ====== NAVBAR ====== */
        .navbar {
            background: linear-gradient(135deg, rgba(12, 36, 97, 0.95) 0%, rgba(26, 26, 46, 0.95) 100%);
            backdrop-filter: blur(20px);
            border-bottom: 2px solid rgba(255, 159, 26, 0.3);
            padding: 1.2rem 2.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.3);
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 15px;
            font-size: 1.6rem;
            font-weight: 800;
            background: linear-gradient(135deg, var(--fuel-yellow), var(--fuel-blue));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            text-shadow: 0 2px 10px rgba(0, 168, 255, 0.3);
        }

        .logo-icon {
            background: linear-gradient(135deg, var(--fuel-yellow), var(--fuel-blue));
            width: 50px;
            height: 50px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
            box-shadow: 0 5px 15px rgba(255, 159, 26, 0.4);
        }

        /* ====== PAYMENT CONTAINER ====== */
        .payment-container {
            background: linear-gradient(135deg, 
                rgba(0, 168, 255, 0.15) 0%, 
                rgba(255, 159, 26, 0.15) 100%);
            border: 2px solid rgba(255, 255, 255, 0.15);
            border-radius: var(--radius);
            width: 100%;
            max-width: 600px;
            box-shadow: var(--shadow-lg);
            backdrop-filter: blur(10px);
            position: relative;
            overflow: hidden;
            margin-top: 100px;
        }

        .payment-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: linear-gradient(90deg, 
                var(--fuel-yellow), 
                var(--fuel-blue), 
                var(--fuel-green));
            animation: gradientFlow 3s linear infinite;
        }

        @keyframes gradientFlow {
            0% { background-position: 0% 50%; }
            100% { background-position: 100% 50%; }
        }

        /* ====== PAYMENT HEADER ====== */
        .payment-header {
            background: linear-gradient(135deg, 
                rgba(0, 168, 255, 0.25) 0%, 
                rgba(255, 159, 26, 0.2) 100%);
            color: white;
            padding: 2.5rem;
            text-align: center;
            border-bottom: 2px solid rgba(255, 255, 255, 0.1);
        }

        .payment-header h1 {
            font-size: 2.2rem;
            background: linear-gradient(135deg, #ffffff, #a0e7ff);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 0.5rem;
            font-weight: 900;
            text-shadow: 0 2px 10px rgba(0, 168, 255, 0.3);
        }

        .payment-header p {
            color: #a0e7ff;
            font-size: 1.1rem;
        }

        .payment-icon {
            font-size: 3.5rem;
            margin-bottom: 1rem;
            background: linear-gradient(135deg, var(--fuel-yellow), var(--fuel-blue));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            text-shadow: 0 2px 10px rgba(255, 159, 26, 0.3);
        }

        /* ====== ORDER SUMMARY ====== */
        .order-summary {
            padding: 2.5rem;
            border-bottom: 2px solid rgba(255, 255, 255, 0.1);
        }

        .summary-title {
            color: #ffffff;
            font-size: 1.5rem;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid rgba(255, 255, 255, 0.1);
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 700;
        }

        .summary-title i {
            color: var(--fuel-yellow);
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 1rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }

        .summary-label {
            color: #a0e7ff;
            font-weight: 500;
        }

        .summary-value {
            font-weight: 700;
            color: #ffffff;
        }

        .total-row {
            background: linear-gradient(135deg, 
                rgba(50, 255, 126, 0.1) 0%, 
                rgba(0, 168, 255, 0.05) 100%);
            padding: 1.5rem;
            border-radius: var(--radius-sm);
            margin-top: 2rem;
            border: 2px solid rgba(50, 255, 126, 0.2);
        }

        .total-row .summary-row {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }

        .total-row .summary-label {
            color: #ffffff;
            font-size: 1.3rem;
        }

        .total-row .summary-value {
            font-size: 1.8rem;
            color: var(--fuel-green);
            font-weight: 900;
            text-shadow: 0 2px 10px rgba(50, 255, 126, 0.3);
        }

        /* ====== PAYMENT METHODS ====== */
        .payment-methods {
            padding: 2.5rem;
        }

        .method-title {
            color: #ffffff;
            font-size: 1.5rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 700;
        }

        .method-title i {
            color: var(--fuel-blue);
        }

        .method-options {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.5rem;
            margin-bottom: 2.5rem;
        }

        .method-option {
            background: linear-gradient(135deg, 
                rgba(255, 255, 255, 0.08) 0%, 
                rgba(255, 255, 255, 0.04) 100%);
            border: 2px solid rgba(255, 255, 255, 0.1);
            border-radius: var(--radius-sm);
            padding: 2rem 1.5rem;
            text-align: center;
            cursor: pointer;
            transition: var(--transition);
            backdrop-filter: blur(5px);
            position: relative;
            overflow: hidden;
        }

        .method-option::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, var(--fuel-yellow), var(--fuel-blue));
        }

        .method-option:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0, 168, 255, 0.2);
            border-color: rgba(0, 168, 255, 0.3);
        }

        .method-option.selected {
            background: linear-gradient(135deg, 
                rgba(0, 168, 255, 0.25) 0%, 
                rgba(255, 159, 26, 0.15) 100%);
            border-color: var(--fuel-blue);
            box-shadow: 0 15px 35px rgba(0, 168, 255, 0.3);
        }

        .method-icon {
            font-size: 2.5rem;
            margin-bottom: 1rem;
            display: block;
            background: linear-gradient(135deg, var(--fuel-yellow), var(--fuel-blue));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .method-option div:last-child {
            color: #ffffff;
            font-weight: 600;
            font-size: 1rem;
        }

        /* ====== SAFETY CONFIRMATION ====== */
        .safety-confirmation {
            background: linear-gradient(135deg, 
                rgba(255, 56, 56, 0.1) 0%, 
                rgba(255, 175, 64, 0.05) 100%);
            border: 2px solid rgba(255, 56, 56, 0.3);
            border-radius: var(--radius-sm);
            padding: 2rem;
            margin: 2rem 0;
            backdrop-filter: blur(5px);
        }

        .safety-title {
            color: #ff6b6b;
            font-weight: 800;
            margin-bottom: 1rem;
            font-size: 1.2rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .safety-confirmation p {
            color: #ffd1d1;
            margin-bottom: 1.5rem;
            line-height: 1.6;
        }

        .safety-checkbox {
            display: flex;
            align-items: center;
            margin: 1rem 0;
            padding: 0.8rem;
            background: rgba(255, 255, 255, 0.05);
            border-radius: var(--radius-sm);
            transition: var(--transition);
        }

        .safety-checkbox:hover {
            background: rgba(255, 255, 255, 0.08);
        }

        .safety-checkbox input {
            margin-right: 1rem;
            width: 22px;
            height: 22px;
            cursor: pointer;
            accent-color: var(--fuel-green);
        }

        .safety-checkbox label {
            color: #a0e7ff;
            cursor: pointer;
            font-weight: 500;
            flex: 1;
        }

        /* ====== PROCESSING ====== */
        .processing {
            display: none;
            text-align: center;
            padding: 2.5rem;
            background: linear-gradient(135deg, 
                rgba(255, 255, 255, 0.08) 0%, 
                rgba(255, 255, 255, 0.04) 100%);
            border-radius: var(--radius-sm);
            margin: 2rem 0;
            border: 2px solid rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
        }

        .spinner {
            border: 4px solid rgba(255, 255, 255, 0.1);
            border-top: 4px solid var(--fuel-yellow);
            border-radius: 50%;
            width: 50px;
            height: 50px;
            animation: spin 1s linear infinite;
            margin: 0 auto 1.5rem;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .processing p {
            color: #a0e7ff;
            font-size: 1.1rem;
            margin-bottom: 0.5rem;
        }

        /* ====== TRANSACTION ID ====== */
        .transaction-id {
            background: linear-gradient(135deg, 
                rgba(0, 168, 255, 0.1) 0%, 
                rgba(255, 159, 26, 0.05) 100%);
            padding: 1rem 1.5rem;
            border-radius: var(--radius-sm);
            text-align: center;
            margin-top: 2rem;
            font-family: 'Monaco', 'Courier New', monospace;
            font-size: 0.95rem;
            color: var(--fuel-green);
            border: 1px solid rgba(50, 255, 126, 0.2);
            font-weight: 600;
        }

        /* ====== PAYMENT ACTIONS ====== */
        .payment-actions {
            padding: 2.5rem;
            background: linear-gradient(135deg, 
                rgba(255, 255, 255, 0.05) 0%, 
                rgba(255, 255, 255, 0.02) 100%);
            border-top: 2px solid rgba(255, 255, 255, 0.1);
            display: flex;
            gap: 1.5rem;
        }

        .btn {
            flex: 1;
            padding: 1.2rem;
            font-size: 1.1rem;
            font-weight: 700;
            border: none;
            border-radius: var(--radius-sm);
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            text-transform: uppercase;
            letter-spacing: 1px;
            position: relative;
            overflow: hidden;
        }

        .btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: 0.5s;
        }

        .btn:hover::before {
            left: 100%;
        }

        .btn-pay {
            background: linear-gradient(135deg, var(--fuel-green), var(--fuel-blue));
            color: white;
            box-shadow: 0 10px 20px rgba(50, 255, 126, 0.3);
        }

        .btn-pay:hover:not(:disabled) {
            transform: translateY(-3px);
            box-shadow: 0 15px 30px rgba(50, 255, 126, 0.4);
        }

        .btn-cancel {
            background: linear-gradient(135deg, 
                rgba(255, 255, 255, 0.1) 0%, 
                rgba(255, 255, 255, 0.05) 100%);
            color: #a0e7ff;
            border: 2px solid rgba(255, 255, 255, 0.1);
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .btn-cancel:hover {
            background: linear-gradient(135deg, 
                rgba(255, 255, 255, 0.15) 0%, 
                rgba(255, 255, 255, 0.1) 100%);
            transform: translateY(-3px);
            color: #ffffff;
        }

        .btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none !important;
            box-shadow: none !important;
        }

        /* ====== ANIMATIONS ====== */
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }

        .pulse {
            animation: pulse 2s infinite;
        }

        /* ====== RESPONSIVE ====== */
        @media (max-width: 768px) {
            .payment-container {
                margin-top: 80px;
                max-width: 95%;
            }
            
            .payment-header h1 {
                font-size: 1.8rem;
            }
            
            .order-summary,
            .payment-methods,
            .payment-actions {
                padding: 2rem 1.5rem;
            }
            
            .method-options {
                grid-template-columns: 1fr;
            }
            
            .payment-actions {
                flex-direction: column;
            }
            
            .total-row .summary-value {
                font-size: 1.5rem;
            }
        }

        @media (max-width: 480px) {
            .payment-container {
                margin-top: 70px;
            }
            
            .payment-header {
                padding: 2rem 1.5rem;
            }
            
            .payment-header h1 {
                font-size: 1.6rem;
            }
            
            .summary-title,
            .method-title {
                font-size: 1.3rem;
            }
            
            .total-row .summary-value {
                font-size: 1.3rem;
            }
            
            .btn {
                padding: 1rem;
                font-size: 1rem;
            }
        }

        /* ====== SCROLLBAR ====== */
        ::-webkit-scrollbar {
            width: 12px;
        }

        ::-webkit-scrollbar-track {
            background: rgba(12, 36, 97, 0.5);
            border-radius: 10px;
        }

        ::-webkit-scrollbar-thumb {
            background: linear-gradient(180deg, var(--fuel-blue), var(--fuel-yellow));
            border-radius: 10px;
            border: 2px solid rgba(12, 36, 97, 0.5);
        }

        ::-webkit-scrollbar-thumb:hover {
            background: linear-gradient(180deg, var(--fuel-yellow), var(--fuel-blue));
        }
    </style>
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="navbar">
        <div class="logo">
            <div class="logo-icon">
                <i class="fas fa-gas-pump"></i>
            </div>
            <span>Smart Fueling System</span>
        </div>
    </nav>
    
    <div class="payment-container">
        <div class="payment-header">
            <div class="payment-icon">
                <i class="fas fa-credit-card"></i>
            </div>
            <h1>Complete Your Payment</h1>
            <p>Secure payment for fueling service</p>
        </div>
        
        <div class="order-summary">
            <h2 class="summary-title">
                <i class="fas fa-receipt"></i>
                Order Summary
            </h2>
            
            <div class="summary-row">
                <span class="summary-label">Transaction ID:</span>
                <span class="summary-value"><?php echo $transaction_id; ?></span>
            </div>
            
            <div class="summary-row">
                <span class="summary-label">Pump Number:</span>
                <span class="summary-value"><?php echo htmlspecialchars($pump['pump_number']); ?></span>
            </div>
            
            <div class="summary-row">
                <span class="summary-label">Fuel Type:</span>
                <span class="summary-value"><?php echo htmlspecialchars($fuel_type); ?></span>
            </div>
            
            <div class="summary-row">
                <span class="summary-label">Quantity:</span>
                <span class="summary-value"><?php echo $quantity; ?> Liters</span>
            </div>
            
            <div class="summary-row">
                <span class="summary-label">Price per Liter:</span>
                <span class="summary-value">₹<?php echo $price_per_liter; ?></span>
            </div>
            
            <div class="total-row">
                <div class="summary-row">
                    <span class="summary-label">Total Amount:</span>
                    <span class="summary-value">₹<?php echo $total_amount; ?></span>
                </div>
            </div>
        </div>
        
        <div class="payment-methods">
            <h2 class="method-title">
                <i class="fas fa-credit-card"></i>
                Select Payment Method
            </h2>
            
            <div class="method-options">
                <div class="method-option" onclick="selectMethod('card')" id="cardMethod">
                    <div class="method-icon">
                        <i class="fas fa-credit-card"></i>
                    </div>
                    <div>Credit/Debit Card</div>
                </div>
                
                <div class="method-option" onclick="selectMethod('upi')" id="upiMethod">
                    <div class="method-icon">
                        <i class="fas fa-mobile-alt"></i>
                    </div>
                    <div>UPI Payment</div>
                </div>
                
                <div class="method-option" onclick="selectMethod('netbanking')" id="netbankingMethod">
                    <div class="method-icon">
                        <i class="fas fa-university"></i>
                    </div>
                    <div>Net Banking</div>
                </div>
                
                <div class="method-option" onclick="selectMethod('wallet')" id="walletMethod">
                    <div class="method-icon">
                        <i class="fas fa-wallet"></i>
                    </div>
                    <div>Digital Wallet</div>
                </div>
            </div>
            
            <!-- Safety Confirmation -->
            <div class="safety-confirmation">
                <div class="safety-title">
                    <i class="fas fa-exclamation-triangle"></i>
                    FINAL SAFETY CHECK
                </div>
                <p>Before proceeding to payment, confirm you have completed these safety steps:</p>
                
                <div class="safety-checkbox">
                    <input type="checkbox" id="safety1" onchange="checkSafetyConfirm()">
                    <label for="safety1">I have turned OFF my vehicle engine</label>
                </div>
                
                <div class="safety-checkbox">
                    <input type="checkbox" id="safety2" onchange="checkSafetyConfirm()">
                    <label for="safety2">I am not using mobile phone near pump</label>
                </div>
                
                <div class="safety-checkbox">
                    <input type="checkbox" id="safety3" onchange="checkSafetyConfirm()">
                    <label for="safety3">No smoking/open flames near fueling area</label>
                </div>
            </div>
            
            <!-- Processing Animation -->
            <div class="processing" id="processing">
                <div class="spinner"></div>
                <p>Processing your payment...</p>
                <p style="font-size: 0.95rem; color: #a0e7ff;">Please wait a moment</p>
            </div>
            
            <div class="transaction-id">
                Transaction ID: <?php echo $transaction_id; ?>
            </div>
        </div>
        
        <div class="payment-actions">
            <a href="dashboard.php" class="btn btn-cancel">
                <i class="fas fa-times"></i>
                Cancel
            </a>
            <button id="payButton" class="btn btn-pay" onclick="processPayment()" disabled>
                <i class="fas fa-lock"></i>
                PAY ₹<?php echo $total_amount; ?>
            </button>
        </div>
    </div>

    <script>
        let selectedMethod = null;
        
        function selectMethod(method) {
            console.log('Selected method:', method);
            selectedMethod = method;
            
            // Update UI
            document.querySelectorAll('.method-option').forEach(option => {
                option.classList.remove('selected');
            });
            document.getElementById(method + 'Method').classList.add('selected');
            
            checkSafetyConfirm();
        }
        
        function checkSafetyConfirm() {
            const safety1 = document.getElementById('safety1').checked;
            const safety2 = document.getElementById('safety2').checked;
            const safety3 = document.getElementById('safety3').checked;
            const payButton = document.getElementById('payButton');
            
            console.log('Safety check:', safety1, safety2, safety3);
            
            if (selectedMethod && safety1 && safety2 && safety3) {
                payButton.disabled = false;
                console.log('Pay button enabled');
            } else {
                payButton.disabled = true;
            }
        }
        
        function processPayment() {
            console.log('processPayment() called');
            
            // Show processing animation
            document.getElementById('processing').style.display = 'block';
            
            // Disable pay button
            const payButton = document.getElementById('payButton');
            payButton.disabled = true;
            payButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
            
            // Get transaction data
            const transactionId = '<?php echo $transaction_id; ?>';
            console.log('Processing transaction:', transactionId);
            
            // Simulate payment processing (2 seconds)
            setTimeout(() => {
                console.log('Payment simulation complete');
                
                // Update transaction status via AJAX
                fetch('update_payment_status.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'transaction_id=' + encodeURIComponent(transactionId) + '&status=Success'
                })
                .then(response => {
                    console.log('Status update response:', response.status);
                    return response.text();
                })
                .then(data => {
                    console.log('Status update data:', data);
                    
                    // Redirect to success page
                    console.log('Redirecting to payment_success.php');
                    window.location.href = 'payment_success.php?txn=' + transactionId;
                })
                .catch(error => {
                    console.error('Error:', error);
                    // Still redirect even if AJAX fails
                    window.location.href = 'payment_success.php?txn=' + transactionId;
                });
                
            }, 2000);
            
            // Prevent form submission
            return false;
        }
        
        // Auto-select first payment method on page load
        window.onload = function() {
            console.log('Window loaded, selecting card method');
            selectMethod('card');
        };
        
        // Add debug button (remove in production)
        document.addEventListener('DOMContentLoaded', function() {
            const debugBtn = document.createElement('button');
            debugBtn.innerHTML = '<i class="fas fa-bug"></i> DEBUG: Skip Payment';
            debugBtn.style.position = 'fixed';
            debugBtn.style.top = '80px';
            debugBtn.style.right = '20px';
            debugBtn.style.padding = '10px 15px';
            debugBtn.style.background = 'linear-gradient(135deg, var(--fuel-orange), var(--accent))';
            debugBtn.style.color = 'white';
            debugBtn.style.border = 'none';
            debugBtn.style.borderRadius = 'var(--radius-sm)';
            debugBtn.style.cursor = 'pointer';
            debugBtn.style.zIndex = '1000';
            debugBtn.style.fontWeight = '600';
            debugBtn.style.fontSize = '0.9rem';
            debugBtn.style.boxShadow = '0 5px 15px rgba(255, 56, 56, 0.3)';
            debugBtn.style.transition = 'var(--transition)';
            debugBtn.onclick = function() {
                console.log('Debug: Skipping to success page');
                window.location.href = 'payment_success.php?txn=DEBUG' + Date.now();
            };
            debugBtn.onmouseenter = function() {
                this.style.transform = 'translateY(-3px)';
                this.style.boxShadow = '0 8px 20px rgba(255, 56, 56, 0.4)';
            };
            debugBtn.onmouseleave = function() {
                this.style.transform = 'translateY(0)';
                this.style.boxShadow = '0 5px 15px rgba(255, 56, 56, 0.3)';
            };
            document.body.appendChild(debugBtn);
        });
    </script>
</body>
</html>