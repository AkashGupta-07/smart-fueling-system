<?php
require_once 'db.php';
requireLogin();

// Check if user has a successful payment
$sql = "SELECT * FROM transactions 
        WHERE user_id = {$_SESSION['user_id']} 
        AND payment_status = 'Success'
        ORDER BY transaction_date DESC 
        LIMIT 1";
$transaction = fetchSingle($sql);

if (!$transaction) {
    $_SESSION['error'] = "No active fueling session found. Please make a payment first.";
    header("Location: dashboard.php");
    exit();
}

$pump = fetchSingle("SELECT * FROM pumps WHERE id = {$transaction['pump_id']}");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fueling in Progress - Smart Fueling System</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: #0a1929;
            color: white;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            overflow-x: hidden;
        }
        
        .fueling-header {
            background: linear-gradient(135deg, #1a237e 0%, #0d47a1 100%);
            padding: 25px;
            text-align: center;
            box-shadow: 0 5px 20px rgba(0,0,0,0.3);
        }
        
        .fueling-header h1 {
            font-size: 28px;
            margin-bottom: 10px;
        }
        
        .pump-display {
            background: rgba(255,255,255,0.1);
            padding: 15px;
            border-radius: 10px;
            margin-top: 15px;
            display: inline-block;
        }
        
        .fueling-container {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 30px;
            text-align: center;
        }
        
        /* Fueling Animation Container */
        .fueling-animation {
            position: relative;
            width: 350px;
            height: 400px;
            margin: 40px auto;
        }
        
        /* Fuel Pump Base */
        .pump-base {
            width: 200px;
            height: 150px;
            background: linear-gradient(135deg, #455a64 0%, #263238 100%);
            border-radius: 20px;
            margin: 0 auto;
            position: relative;
            box-shadow: 0 10px 30px rgba(0,0,0,0.5);
        }
        
        /* Pump Nozzle */
        .pump-nozzle {
            width: 30px;
            height: 100px;
            background: linear-gradient(to bottom, #ff9800, #ff5722);
            position: absolute;
            top: -100px;
            left: 85px;
            border-radius: 10px 10px 0 0;
            transform-origin: bottom center;
            animation: nozzleMove 2s infinite alternate ease-in-out;
            box-shadow: 0 0 10px rgba(255, 152, 0, 0.5);
        }
        
        @keyframes nozzleMove {
            0% { transform: rotate(-8deg); }
            100% { transform: rotate(8deg); }
        }
        
        /* Fuel Hose */
        .fuel-hose {
            width: 8px;
            height: 120px;
            background: linear-gradient(to right, #37474f, #546e7a);
            position: absolute;
            top: -120px;
            left: 146px;
            border-radius: 4px;
            transform: rotate(15deg);
            z-index: 1;
        }
        
        /* Fuel Flow Container */
        .fuel-flow-container {
            position: absolute;
            top: 50px;
            left: 50%;
            width: 25px;
            height: 180px;
            transform: translateX(-50%);
            overflow: hidden;
            z-index: 2;
        }
        
        /* Main Fuel Flow */
        .fuel-flow {
            width: 18px;
            height: 200px;
            background: linear-gradient(to bottom, 
                transparent 0%,
                #ffd600 10%,
                #ff9800 30%,
                #ff5722 70%,
                #d84315 100%);
            position: absolute;
            animation: fuelFlow 1.5s infinite linear;
            filter: blur(1px);
            border-radius: 10px;
            box-shadow: 
                0 0 15px rgba(255, 214, 0, 0.8),
                0 0 25px rgba(255, 152, 0, 0.6),
                0 0 35px rgba(255, 87, 34, 0.4);
        }
        
        @keyframes fuelFlow {
            0% {
                transform: translateY(-200px);
                opacity: 0.9;
            }
            100% {
                transform: translateY(200px);
                opacity: 1;
            }
        }
        
        /* Fuel Particles */
        .fuel-particles {
            position: absolute;
            width: 100%;
            height: 100%;
            pointer-events: none;
        }
        
        .fuel-particle {
            position: absolute;
            width: 6px;
            height: 6px;
            background: #ff9800;
            border-radius: 50%;
            animation: particleFlow 2s infinite linear;
            box-shadow: 0 0 5px rgba(255, 152, 0, 0.8);
        }
        
        @keyframes particleFlow {
            0% {
                transform: translateY(-50px) scale(0.3);
                opacity: 0;
            }
            20% {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
            80% {
                opacity: 1;
                transform: translateY(150px) scale(1);
            }
            100% {
                transform: translateY(180px) scale(0.3);
                opacity: 0;
            }
        }
        
        /* Fuel Splash Effect */
        .fuel-splash {
            position: absolute;
            bottom: -5px;
            left: 50%;
            width: 40px;
            height: 25px;
            background: radial-gradient(circle at center, 
                rgba(255, 152, 0, 0.9) 0%,
                rgba(255, 152, 0, 0.4) 50%,
                rgba(255, 152, 0, 0) 100%);
            transform: translateX(-50%);
            animation: splash 0.8s infinite alternate;
            border-radius: 50%;
            filter: blur(4px);
            z-index: 3;
        }
        
        @keyframes splash {
            0% {
                width: 25px;
                height: 10px;
                opacity: 0.6;
            }
            100% {
                width: 45px;
                height: 20px;
                opacity: 1;
            }
        }
        
        /* Fuel Tank */
        .fuel-tank {
            width: 200px;
            height: 140px;
            background: rgba(255, 255, 255, 0.05);
            border: 3px solid rgba(79, 195, 247, 0.8);
            border-radius: 12px;
            position: absolute;
            bottom: 60px;
            left: 50%;
            transform: translateX(-50%);
            overflow: hidden;
            box-shadow: 
                inset 0 0 20px rgba(0, 0, 0, 0.5),
                0 0 15px rgba(79, 195, 247, 0.3);
        }
        
        /* Fuel Level Animation */
        .fuel-level {
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 0%;
            background: linear-gradient(to top, 
                #4fc3f7 0%,
                #29b6f6 30%,
                #0288d1 70%,
                #0277bd 100%);
            transition: height 0.5s linear;
            border-radius: 9px 9px 0 0;
            box-shadow: 
                inset 0 10px 20px rgba(255, 255, 255, 0.2),
                0 0 10px rgba(79, 195, 247, 0.5);
        }
        
        /* Fuel Bubbles in Tank */
        .tank-bubbles {
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
        }
        
        .bubble {
            position: absolute;
            width: 8px;
            height: 8px;
            background: rgba(255, 255, 255, 0.4);
            border-radius: 50%;
            bottom: 0;
            animation: bubbleRise 3s infinite ease-in;
        }
        
        @keyframes bubbleRise {
            0% {
                transform: translateY(0) scale(0.5);
                opacity: 0;
            }
            10% {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
            90% {
                opacity: 1;
            }
            100% {
                transform: translateY(-140px) scale(0.5);
                opacity: 0;
            }
        }
        
        /* Tank Gauge */
        .tank-gauge {
            position: absolute;
            right: -30px;
            top: 0;
            width: 25px;
            height: 100%;
            background: rgba(0, 0, 0, 0.4);
            border-radius: 5px;
            z-index: 2;
        }
        
        .gauge-marker {
            position: absolute;
            right: 0;
            width: 100%;
            text-align: center;
            font-size: 11px;
            color: rgba(255, 255, 255, 0.8);
            transform: translateY(-50%);
            font-weight: bold;
        }
        
        /* Fueling Status */
        .fueling-status {
            position: absolute;
            bottom: 20px;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            align-items: center;
            gap: 10px;
            background: rgba(0, 0, 0, 0.3);
            padding: 8px 15px;
            border-radius: 20px;
        }
        
        .status-light {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: #ff5252;
            animation: statusPulse 1s infinite alternate;
        }
        
        .status-light.active {
            background: #00e676;
            box-shadow: 0 0 10px rgba(0, 230, 118, 0.7);
        }
        
        @keyframes statusPulse {
            0% { opacity: 0.5; }
            100% { opacity: 1; }
        }
        
        .status-text {
            font-size: 14px;
            color: #b0bec5;
            font-weight: 600;
        }
        
        /* Other existing styles remain the same */
        .stats-panel {
            background: rgba(255,255,255,0.1);
            padding: 30px;
            border-radius: 15px;
            margin-top: 40px;
            width: 100%;
            max-width: 600px;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.2);
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-box {
            background: rgba(0,0,0,0.3);
            padding: 20px;
            border-radius: 10px;
            text-align: center;
        }
        
        .stat-value {
            font-size: 32px;
            font-weight: bold;
            color: #4fc3f7;
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: #b0bec5;
            font-size: 14px;
        }
        
        .progress-container {
            margin: 30px 0;
        }
        
        .progress-label {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            color: #b0bec5;
        }
        
        .progress-bar {
            height: 20px;
            background: rgba(255,255,255,0.1);
            border-radius: 10px;
            overflow: hidden;
        }
        
        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #00e676, #00c853);
            width: 0%;
            transition: width 1s;
            border-radius: 10px;
        }
        
        .action-buttons {
            display: flex;
            gap: 20px;
            margin-top: 30px;
        }
        
        .btn {
            padding: 15px 40px;
            font-size: 18px;
            font-weight: 600;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #00e676 0%, #00c853 100%);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 20px rgba(0, 230, 118, 0.3);
        }
        
        .btn-danger {
            background: linear-gradient(135deg, #ff5252 0%, #d32f2f 100%);
            color: white;
        }
        
        .btn-danger:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 20px rgba(255, 82, 82, 0.3);
        }
        
        .btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        .completion-message {
            background: rgba(0, 230, 118, 0.2);
            border: 2px solid #00e676;
            padding: 25px;
            border-radius: 10px;
            margin-top: 30px;
            display: none;
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% { box-shadow: 0 0 0 0 rgba(0, 230, 118, 0.4); }
            70% { box-shadow: 0 0 0 15px rgba(0, 230, 118, 0); }
            100% { box-shadow: 0 0 0 0 rgba(0, 230, 118, 0); }
        }
        
        .fueling-timer {
            font-size: 48px;
            font-weight: bold;
            color: #4fc3f7;
            margin: 20px 0;
            font-family: 'Courier New', monospace;
        }
        
        .safety-reminder {
            background: rgba(255, 152, 0, 0.2);
            border: 1px solid #ff9800;
            padding: 15px;
            border-radius: 8px;
            margin-top: 20px;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <div class="fueling-header">
        <h1>⛽ Fueling in Progress</h1>
        <p>Please stand by while your vehicle is being fueled</p>
        <div class="pump-display">
            Pump: <strong><?php echo $pump['pump_number']; ?></strong> | 
            Fuel: <strong><?php echo $transaction['fuel_type']; ?></strong> | 
            Quantity: <strong><?php echo $transaction['quantity']; ?>L</strong>
        </div>
    </div>
    
    <div class="fueling-container">
        <!-- Fueling Animation -->
        <div class="fueling-animation">
            <div class="pump-base">
                <div class="pump-nozzle"></div>
            </div>
            
            <!-- Fuel Hose -->
            <div class="fuel-hose"></div>
            
            <!-- Fuel Flow -->
            <div class="fuel-flow-container">
                <div class="fuel-flow"></div>
                <div class="fuel-splash"></div>
                
                <!-- Generate multiple fuel particles -->
                <div class="fuel-particles" id="fuelParticles"></div>
            </div>
            
            <!-- Fuel Tank -->
            <div class="fuel-tank">
                <div class="tank-gauge">
                    <div class="gauge-marker" style="top: 0%">F</div>
                    <div class="gauge-marker" style="top: 25%">¾</div>
                    <div class="gauge-marker" style="top: 50%">½</div>
                    <div class="gauge-marker" style="top: 75%">¼</div>
                    <div class="gauge-marker" style="top: 100%">E</div>
                </div>
                <div class="fuel-level" id="fuelLevel"></div>
                
                <!-- Generate multiple bubbles -->
                <div class="tank-bubbles" id="tankBubbles"></div>
            </div>
            
            <!-- Fueling Status -->
            <div class="fueling-status">
                <div class="status-light active"></div>
                <span class="status-text">FUELING ACTIVE</span>
            </div>
        </div>
        
        <!-- Timer -->
        <div class="fueling-timer" id="timer">00:00</div>
        
        <!-- Stats Panel -->
        <div class="stats-panel">
            <div class="stats-grid">
                <div class="stat-box">
                    <div class="stat-value" id="currentQuantity">0.00</div>
                    <div class="stat-label">LITERS DISPENSED</div>
                </div>
                
                <div class="stat-box">
                    <div class="stat-value" id="currentAmount">₹0.00</div>
                    <div class="stat-label">AMOUNT</div>
                </div>
                
                <div class="stat-box">
                    <div class="stat-value" id="remainingQuantity"><?php echo $transaction['quantity']; ?></div>
                    <div class="stat-label">LITERS REMAINING</div>
                </div>
                
                <div class="stat-box">
                    <div class="stat-value" id="flowRate">0.5</div>
                    <div class="stat-label">FLOW RATE (L/S)</div>
                </div>
            </div>
            
            <!-- Progress Bar -->
            <div class="progress-container">
                <div class="progress-label">
                    <span>Fueling Progress</span>
                    <span id="progressPercent">0%</span>
                </div>
                <div class="progress-bar">
                    <div class="progress-fill" id="progressFill"></div>
                </div>
            </div>
            
            <!-- Safety Reminder -->
            <div class="safety-reminder">
                ⚠️ SAFETY: Do not remove nozzle during fueling | Keep engine off | No smoking
            </div>
            
            <!-- Action Buttons -->
            <div class="action-buttons">
                <button id="stopBtn" class="btn btn-primary" onclick="stopFueling()">
                    STOP FUELING
                </button>
                <button id="emergencyBtn" class="btn btn-danger" onclick="emergencyStop()">
                    🚨 EMERGENCY STOP
                </button>
            </div>
        </div>
        
        <!-- Completion Message -->
        <div class="completion-message" id="completionMessage">
            <h2>✅ Fueling Complete!</h2>
            <p>Your vehicle has been fueled with <?php echo $transaction['quantity']; ?> liters of <?php echo $transaction['fuel_type']; ?>.</p>
            <p>Please replace the nozzle and collect your receipt.</p>
            <p>Auto-redirecting to receipt in <span id="redirectCountdown">5</span> seconds...</p>
            <button class="btn btn-primary" onclick="goToReceipt()" style="margin-top: 15px;">
                View Receipt Now
            </button>
        </div>
    </div>

    <script>
        // Configuration
        const totalQuantity = <?php echo $transaction['quantity']; ?>;
        const pricePerLiter = <?php echo $transaction['total_amount'] / $transaction['quantity']; ?>;
        const flowRate = 0.5; // liters per second
        const transactionId = '<?php echo $transaction['transaction_id']; ?>';
        
        // State variables
        let currentQuantity = 0;
        let currentAmount = 0;
        let elapsedSeconds = 0;
        let fuelingActive = true;
        let timerInterval;
        let fuelingInterval;
        
        // DOM Elements
        const timerElement = document.getElementById('timer');
        const fuelLevelElement = document.getElementById('fuelLevel');
        const currentQuantityElement = document.getElementById('currentQuantity');
        const currentAmountElement = document.getElementById('currentAmount');
        const remainingQuantityElement = document.getElementById('remainingQuantity');
        const progressFillElement = document.getElementById('progressFill');
        const progressPercentElement = document.getElementById('progressPercent');
        const completionMessageElement = document.getElementById('completionMessage');
        const stopBtn = document.getElementById('stopBtn');
        const emergencyBtn = document.getElementById('emergencyBtn');
        
        // Create dynamic particles and bubbles
        function createParticles() {
            const particlesContainer = document.getElementById('fuelParticles');
            const bubblesContainer = document.getElementById('tankBubbles');
            
            // Create fuel particles
            for (let i = 0; i < 15; i++) {
                const particle = document.createElement('div');
                particle.className = 'fuel-particle';
                particle.style.left = `${Math.random() * 100}%`;
                particle.style.animationDelay = `${Math.random() * 2}s`;
                particlesContainer.appendChild(particle);
            }
            
            // Create tank bubbles
            for (let i = 0; i < 20; i++) {
                const bubble = document.createElement('div');
                bubble.className = 'bubble';
                bubble.style.left = `${Math.random() * 100}%`;
                bubble.style.animationDelay = `${Math.random() * 3}s`;
                bubblesContainer.appendChild(bubble);
            }
        }
        
        function startFueling() {
            // Create particles
            createParticles();
            
            // Start timer
            timerInterval = setInterval(updateTimer, 1000);
            
            // Start fueling simulation
            fuelingInterval = setInterval(() => {
                if (fuelingActive && currentQuantity < totalQuantity) {
                    // Increment quantity
                    currentQuantity += flowRate;
                    if (currentQuantity > totalQuantity) {
                        currentQuantity = totalQuantity;
                    }
                    
                    // Calculate amount
                    currentAmount = (currentQuantity * pricePerLiter).toFixed(2);
                    
                    // Update UI
                    updateFuelingDisplay();
                    
                    // Check if complete
                    if (currentQuantity >= totalQuantity) {
                        completeFueling();
                    }
                }
            }, 1000);
        }
        
        function updateTimer() {
            elapsedSeconds++;
            const minutes = Math.floor(elapsedSeconds / 60).toString().padStart(2, '0');
            const seconds = (elapsedSeconds % 60).toString().padStart(2, '0');
            timerElement.textContent = `${minutes}:${seconds}`;
        }
        
        function updateFuelingDisplay() {
            // Update quantity and amount
            currentQuantityElement.textContent = currentQuantity.toFixed(2);
            currentAmountElement.textContent = '₹' + currentAmount;
            
            // Update remaining
            const remaining = (totalQuantity - currentQuantity).toFixed(2);
            remainingQuantityElement.textContent = remaining;
            
            // Update progress
            const progressPercent = (currentQuantity / totalQuantity) * 100;
            progressFillElement.style.width = progressPercent + '%';
            progressPercentElement.textContent = Math.round(progressPercent) + '%';
            
            // Update fuel level animation
            fuelLevelElement.style.height = progressPercent + '%';
        }
        
        function stopFueling() {
            if (confirm('Are you sure you want to stop fueling?')) {
                fuelingActive = false;
                clearInterval(fuelingInterval);
                stopBtn.disabled = true;
                stopBtn.textContent = 'FUELING STOPPED';
                
                // Update transaction with actual amount
                updateTransaction(currentQuantity);
                
                // Show completion message
                setTimeout(() => {
                    showCompletionMessage();
                }, 1000);
            }
        }
        
        function emergencyStop() {
            if (confirm('🚨 EMERGENCY STOP - Are you sure? This will immediately halt fueling!')) {
                fuelingActive = false;
                clearInterval(fuelingInterval);
                clearInterval(timerInterval);
                
                // Stop all animations
                document.querySelectorAll('.fuel-flow, .fuel-particle, .bubble, .fuel-splash').forEach(el => {
                    el.style.animationPlayState = 'paused';
                });
                
                // Turn buttons red
                stopBtn.style.background = 'linear-gradient(135deg, #d32f2f 0%, #b71c1c 100%)';
                emergencyBtn.style.background = 'linear-gradient(135deg, #d32f2f 0%, #b71c1c 100%)';
                stopBtn.textContent = '🚨 EMERGENCY STOPPED';
                emergencyBtn.textContent = '🚨 EMERGENCY ACTIVE';
                stopBtn.disabled = true;
                emergencyBtn.disabled = true;
                
                // Update status light
                document.querySelector('.status-light').style.background = '#ff5252';
                document.querySelector('.status-text').textContent = 'EMERGENCY STOP';
                
                // Update transaction as emergency stop
                updateTransaction(currentQuantity, true);
                
                // Show alert
                alert('EMERGENCY STOP ACTIVATED! Please contact station attendant immediately.');
            }
        }
        
        function completeFueling() {
            fuelingActive = false;
            clearInterval(fuelingInterval);
            stopBtn.disabled = true;
            stopBtn.textContent = 'FUELING COMPLETE';
            
            // Stop fuel flow animation
            document.querySelectorAll('.fuel-flow, .fuel-particle, .fuel-splash').forEach(el => {
                el.style.animationPlayState = 'paused';
            });
            
            // Update transaction
            updateTransaction(totalQuantity);
            
            // Show completion message
            setTimeout(() => {
                showCompletionMessage();
            }, 1000);
            
            // Update pump status back to Available
            setTimeout(() => {
                markPumpAvailable();
            }, 2000);
        }
        
        function updateTransaction(actualQuantity, isEmergency = false) {
            // Send AJAX request to update transaction
            const formData = new FormData();
            formData.append('transaction_id', transactionId);
            formData.append('actual_quantity', actualQuantity.toFixed(2));
            formData.append('is_emergency', isEmergency);
            
            fetch('update_fueling.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.text())
            .then(data => {
                console.log('Transaction updated:', data);
            })
            .catch(error => {
                console.error('Error updating transaction:', error);
            });
        }
        
        function markPumpAvailable() {
            // Send AJAX to mark pump as available
            fetch('update_pump_status.php', {
                method: 'POST',
                body: new URLSearchParams({
                    pump_id: <?php echo $pump['id']; ?>,
                    status: 'Available'
                })
            });
        }
        
        function showCompletionMessage() {
            completionMessageElement.style.display = 'block';
            completionMessageElement.scrollIntoView({ behavior: 'smooth' });
            
            // Start redirect countdown
            let countdown = 5;
            const countdownElement = document.getElementById('redirectCountdown');
            
            const countdownInterval = setInterval(() => {
                countdown--;
                countdownElement.textContent = countdown;
                
                if (countdown <= 0) {
                    clearInterval(countdownInterval);
                    goToReceipt();
                }
            }, 1000);
        }
        
        function goToReceipt() {
            window.location.href = `receipt.php?txn=${transactionId}`;
        }
        
        // Start fueling when page loads
        window.onload = function() {
            startFueling();
            
            // Auto-complete after calculated time (for demo)
            const totalTime = (totalQuantity / flowRate) * 1000;
            setTimeout(() => {
                if (fuelingActive) {
                    completeFueling();
                }
            }, totalTime);
        };
        
        // Prevent accidental page leave
        window.onbeforeunload = function() {
            if (fuelingActive) {
                return 'Fueling is in progress. Are you sure you want to leave?';
            }
        };
    </script>
</body>
</html>