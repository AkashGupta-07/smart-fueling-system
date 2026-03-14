<?php
require_once 'db.php';
// session_start();
requireLogin();

/*
 FIX 1:
 Do NOT redirect user if transaction_data is missing.
 Payment success page must be allowed to load.
*/

// Get transaction data safely
$transaction_data = $_SESSION['transaction_data'] ?? null;

/*
 FIX 2:
 Accept transaction id from URL as fallback
*/
$transaction_id = $_GET['txn']
    ?? ($_SESSION['transaction_id'] ?? 'UNKNOWN');

/*
 FIX 3:
 If session data is missing, allow page to load
 with placeholder values instead of redirecting
*/
if (!$transaction_data) {
    $transaction_data = [
        'pump_number' => 'N/A',
        'fuel_type' => 'N/A',
        'quantity' => 'N/A',
        'total_amount' => 'N/A',
        'pump_id' => null
    ];
}

// Update transaction status ONLY if DB id exists
if (isset($_SESSION['transaction_db_id'])) {
    $update_sql = "UPDATE transactions 
                   SET payment_status = 'Success', 
                       payment_method = 'Online',
                       transaction_date = NOW()
                   WHERE id = {$_SESSION['transaction_db_id']}";
    executeQuery($update_sql);
}

// Update pump status ONLY if pump id exists
if (!empty($transaction_data['pump_id'])) {
    $update_pump = "UPDATE pumps 
                    SET status = 'Busy' 
                    WHERE id = {$transaction_data['pump_id']}";
    executeQuery($update_pump);
}

/*
 IMPORTANT:
 Do NOT clear session here.
 Session will be cleared after fueling / receipt.
*/
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Successful - Smart Fueling System</title>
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

        /* ====== SUCCESS CONTAINER ====== */
        .success-container {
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
            animation: slideUp 0.6s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px) scale(0.95);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        .success-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: linear-gradient(90deg, 
                var(--fuel-green), 
                var(--fuel-blue), 
                var(--fuel-yellow));
            animation: gradientFlow 3s linear infinite;
        }

        @keyframes gradientFlow {
            0% { background-position: 0% 50%; }
            100% { background-position: 100% 50%; }
        }

        /* ====== SUCCESS HEADER ====== */
        .success-header {
            background: linear-gradient(135deg, 
                rgba(50, 255, 126, 0.25) 0%, 
                rgba(0, 168, 255, 0.2) 100%);
            color: white;
            padding: 2.5rem;
            text-align: center;
            border-bottom: 2px solid rgba(255, 255, 255, 0.1);
        }

        .success-icon {
            font-size: 5rem;
            margin-bottom: 1.5rem;
            background: linear-gradient(135deg, var(--fuel-green), var(--fuel-blue));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            text-shadow: 0 2px 20px rgba(50, 255, 126, 0.3);
            animation: bounce 2s infinite;
        }

        @keyframes bounce {
            0%, 100% { transform: translateY(0) scale(1); }
            50% { transform: translateY(-10px) scale(1.1); }
        }

        .success-header h1 {
            font-size: 2.5rem;
            background: linear-gradient(135deg, #ffffff, #a0e7ff);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 0.5rem;
            font-weight: 900;
            text-shadow: 0 2px 10px rgba(0, 168, 255, 0.3);
        }

        .success-header p {
            color: #a0e7ff;
            font-size: 1.2rem;
        }

        /* ====== SUCCESS CONTENT ====== */
        .success-content {
            padding: 2.5rem;
        }

        .success-message {
            font-size: 1.5rem;
            color: var(--fuel-green);
            margin-bottom: 2rem;
            font-weight: 700;
            text-align: center;
            text-shadow: 0 2px 10px rgba(50, 255, 126, 0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
        }

        /* ====== TRANSACTION DETAILS ====== */
        .transaction-details {
            background: linear-gradient(135deg, 
                rgba(255, 255, 255, 0.08) 0%, 
                rgba(255, 255, 255, 0.04) 100%);
            padding: 2rem;
            border-radius: var(--radius-sm);
            margin-bottom: 2rem;
            border: 2px solid rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
        }

        .detail-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 1rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }

        .detail-row:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }

        .detail-label {
            color: #a0e7ff;
            font-weight: 500;
        }

        .detail-value {
            font-weight: 700;
            color: #ffffff;
        }

        .success-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 15px;
            background: rgba(50, 255, 126, 0.15);
            color: var(--fuel-green);
            border-radius: 50px;
            font-weight: 700;
            border: 1px solid rgba(50, 255, 126, 0.3);
        }

        /* ====== ACTION BUTTONS ====== */
        .action-buttons {
            display: flex;
            gap: 1.5rem;
            margin: 2.5rem 0;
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
            text-decoration: none;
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

        .btn-primary {
            background: linear-gradient(135deg, var(--fuel-green), var(--fuel-blue));
            color: white;
            box-shadow: 0 10px 20px rgba(50, 255, 126, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 30px rgba(50, 255, 126, 0.4);
        }

        .btn-secondary {
            background: linear-gradient(135deg, 
                rgba(255, 255, 255, 0.1) 0%, 
                rgba(255, 255, 255, 0.05) 100%);
            color: #a0e7ff;
            border: 2px solid rgba(255, 255, 255, 0.1);
        }

        .btn-secondary:hover {
            background: linear-gradient(135deg, 
                rgba(255, 255, 255, 0.15) 0%, 
                rgba(255, 255, 255, 0.1) 100%);
            transform: translateY(-3px);
            color: #ffffff;
        }

        /* ====== NEXT STEPS ====== */
        .next-steps {
            background: linear-gradient(135deg, 
                rgba(0, 168, 255, 0.1) 0%, 
                rgba(255, 159, 26, 0.05) 100%);
            padding: 1.5rem;
            border-radius: var(--radius-sm);
            margin-bottom: 2rem;
            border: 2px solid rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(5px);
        }

        .next-steps h3 {
            color: #ffffff;
            margin-bottom: 1rem;
            font-size: 1.2rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .next-steps h3 i {
            color: var(--fuel-yellow);
        }

        .next-steps ul {
            list-style: none;
            padding-left: 0;
        }

        .next-steps li {
            margin-bottom: 0.8rem;
            padding-left: 2rem;
            position: relative;
            color: #a0e7ff;
        }

        .next-steps li:before {
            content: "✓";
            position: absolute;
            left: 0;
            color: var(--fuel-green);
            font-weight: bold;
            font-size: 1.1rem;
        }

        .next-steps li:last-child {
            margin-bottom: 0;
        }

        /* ====== COUNTDOWN ====== */
        .countdown {
            text-align: center;
            padding: 1rem;
            background: linear-gradient(135deg, 
                rgba(255, 159, 26, 0.1) 0%, 
                rgba(255, 56, 56, 0.05) 100%);
            border-radius: var(--radius-sm);
            border: 2px solid rgba(255, 159, 26, 0.2);
        }

        .countdown p {
            color: #a0e7ff;
            font-size: 1rem;
            margin-bottom: 0.5rem;
        }

        .countdown-number {
            color: var(--fuel-yellow);
            font-weight: 900;
            font-size: 1.5rem;
            text-shadow: 0 2px 10px rgba(255, 159, 26, 0.3);
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.1); }
            100% { transform: scale(1); }
        }

        /* ====== RESPONSIVE ====== */
        @media (max-width: 768px) {
            .success-container {
                margin-top: 80px;
                max-width: 95%;
            }
            
            .success-header h1 {
                font-size: 2rem;
            }
            
            .success-content {
                padding: 2rem 1.5rem;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .success-icon {
                font-size: 4rem;
            }
        }

        @media (max-width: 480px) {
            .success-container {
                margin-top: 70px;
            }
            
            .success-header {
                padding: 2rem 1.5rem;
            }
            
            .success-header h1 {
                font-size: 1.8rem;
            }
            
            .success-message {
                font-size: 1.3rem;
                flex-direction: column;
                text-align: center;
            }
            
            .transaction-details {
                padding: 1.5rem;
            }
            
            .detail-row {
                flex-direction: column;
                gap: 0.5rem;
            }
            
            .btn {
                padding: 1rem;
                font-size: 1rem;
            }
            
            .success-icon {
                font-size: 3.5rem;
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
    
    <div class="success-container">
        <div class="success-header">
            <div class="success-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <h1>Payment Successful!</h1>
            <p>Your transaction has been completed successfully</p>
        </div>

        <div class="success-content">
            <div class="success-message">
                <i class="fas fa-gas-pump"></i>
                You can now proceed to fueling
            </div>

            <div class="transaction-details">
                <div class="detail-row">
                    <span class="detail-label">Transaction ID:</span>
                    <span class="detail-value"><?php echo htmlspecialchars($transaction_id); ?></span>
                </div>

                <div class="detail-row">
                    <span class="detail-label">Pump Number:</span>
                    <span class="detail-value"><?php echo htmlspecialchars($transaction_data['pump_number']); ?></span>
                </div>

                <div class="detail-row">
                    <span class="detail-label">Fuel Type:</span>
                    <span class="detail-value"><?php echo htmlspecialchars($transaction_data['fuel_type']); ?></span>
                </div>

                <div class="detail-row">
                    <span class="detail-label">Quantity:</span>
                    <span class="detail-value"><?php echo $transaction_data['quantity']; ?> Liters</span>
                </div>

                <div class="detail-row">
                    <span class="detail-label">Total Amount:</span>
                    <span class="detail-value" style="color: var(--fuel-green); font-weight: 900;">₹<?php echo $transaction_data['total_amount']; ?></span>
                </div>

                <div class="detail-row">
                    <span class="detail-label">Payment Status:</span>
                    <span class="detail-value">
                        <span class="success-badge">
                            <i class="fas fa-check-circle"></i>
                            Success
                        </span>
                    </span>
                </div>
            </div>

            <!-- Next Steps -->
            <div class="next-steps">
                <h3>
                    <i class="fas fa-info-circle"></i>
                    What to do next:
                </h3>
                <ul>
                    <li>Proceed to the selected pump number <?php echo htmlspecialchars($transaction_data['pump_number']); ?></li>
                    <li>Verify the pump is ready for fueling</li>
                    <li>Insert the nozzle and begin fueling</li>
                    <li>Follow all safety guidelines during fueling</li>
                </ul>
            </div>

            <div class="action-buttons">
                <a href="fueling.php" class="btn btn-primary">
                    <i class="fas fa-play-circle"></i>
                    Start Fueling Now
                </a>
                <a href="dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i>
                    Back to Dashboard
                </a>
            </div>

            <div class="countdown">
                <p>Auto-redirect to fueling in</p>
                <div class="countdown-number" id="countdown">10</div>
                <p>seconds</p>
            </div>
        </div>
    </div>

    <script>
        let countdown = 10;
        const countdownElement = document.getElementById('countdown');

        const countdownInterval = setInterval(() => {
            countdown--;
            countdownElement.textContent = countdown;

            if (countdown <= 0) {
                clearInterval(countdownInterval);
                window.location.href = 'fueling.php';
            }
        }, 1000);
        
        // Add celebration confetti effect
        window.addEventListener('DOMContentLoaded', function() {
            // Simple celebration effect
            setTimeout(() => {
                const successIcon = document.querySelector('.success-icon');
                successIcon.style.transform = 'scale(1.2)';
                successIcon.style.transition = 'transform 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275)';
                
                setTimeout(() => {
                    successIcon.style.transform = 'scale(1)';
                }, 500);
            }, 500);
        });
    </script>
</body>
</html>