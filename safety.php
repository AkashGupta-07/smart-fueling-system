<?php
require_once 'db.php';
requireLogin(); // Make sure user is logged in

// Check if user has already viewed safety in last 24 hours
$has_viewed = hasViewedSafety($_SESSION['user_id']);

// Log this safety view
logSafetyView($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Safety Guidelines - Smart Fueling System</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 1000px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }
        
        .header {
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .header h1 {
            font-size: 32px;
            margin-bottom: 10px;
        }
        
        .warning-icon {
            font-size: 50px;
            margin-bottom: 15px;
            display: block;
        }
        
        .timer-box {
            background: #fff3cd;
            border: 2px solid #ffc107;
            border-radius: 10px;
            padding: 15px;
            margin: 20px auto;
            text-align: center;
            max-width: 300px;
        }
        
        .timer {
            font-size: 28px;
            font-weight: bold;
            color: #e74c3c;
            margin: 10px 0;
        }
        
        .safety-content {
            padding: 30px;
        }
        
        .safety-section {
            margin-bottom: 40px;
        }
        
        .section-title {
            color: #2c3e50;
            font-size: 24px;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 3px solid #3498db;
        }
        
        .rules-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .rule-card {
            background: #f8f9fa;
            border-left: 4px solid #3498db;
            padding: 20px;
            border-radius: 8px;
            transition: transform 0.3s;
        }
        
        .rule-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .rule-card.danger {
            border-left-color: #e74c3c;
            background: #fff5f5;
        }
        
        .rule-card.warning {
            border-left-color: #f39c12;
            background: #fffbf0;
        }
        
        .rule-icon {
            font-size: 24px;
            margin-bottom: 10px;
            display: block;
        }
        
        .rule-title {
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 8px;
        }
        
        .instruction-steps {
            counter-reset: step-counter;
            margin: 25px 0;
        }
        
        .step {
            display: flex;
            align-items: flex-start;
            margin-bottom: 20px;
            padding: 15px;
            background: #e8f4f8;
            border-radius: 8px;
        }
        
        .step-number {
            background: #3498db;
            color: white;
            width: 35px;
            height: 35px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            margin-right: 15px;
            flex-shrink: 0;
        }
        
        .step-content {
            flex: 1;
        }
        
        .step-title {
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 5px;
        }
        
        .checkbox-container {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin: 30px 0;
            text-align: center;
        }
        
        .checkbox-label {
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            cursor: pointer;
        }
        
        .checkbox-label input {
            width: 20px;
            height: 20px;
            margin-right: 10px;
            cursor: pointer;
        }
        
        .action-buttons {
            display: flex;
            gap: 20px;
            justify-content: center;
            padding: 30px;
            border-top: 1px solid #eee;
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
            background: linear-gradient(135deg, #2ecc71 0%, #27ae60 100%);
            color: white;
        }
        
        .btn-primary:hover:not(:disabled) {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(46, 204, 113, 0.3);
        }
        
        .btn-secondary {
            background: #95a5a6;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #7f8c8d;
        }
        
        .btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        .footer-note {
            text-align: center;
            color: #7f8c8d;
            font-size: 14px;
            padding: 20px;
            border-top: 1px solid #eee;
        }
        
        @media (max-width: 768px) {
            .rules-grid {
                grid-template-columns: 1fr;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="warning-icon">⚠️</div>
            <h1>MANDATORY SAFETY GUIDELINES</h1>
            <p>Read carefully before proceeding to fueling</p>
            
            <div class="timer-box">
                <p>You must read for at least <strong>15 seconds</strong></p>
                <div class="timer" id="timer">00:15</div>
                <p>Timer must complete before you can proceed</p>
            </div>
        </div>
        
        <div class="safety-content">
            <!-- Section 1: Safety Rules -->
            <div class="safety-section">
                <h2 class="section-title">🚨 CRITICAL SAFETY RULES</h2>
                <p>Failure to follow these rules may result in fire, explosion, or serious injury.</p>
                
                <div class="rules-grid">
                    <div class="rule-card danger">
                        <div class="rule-icon">🔥</div>
                        <div class="rule-title">NO SMOKING</div>
                        <p>Smoking or open flames are strictly prohibited within 15 meters of fueling area.</p>
                    </div>
                    
                    <div class="rule-card danger">
                        <div class="rule-icon">🚫</div>
                        <div class="rule-title">ENGINE MUST BE OFF</div>
                        <p>Turn off your vehicle engine completely before starting to fuel.</p>
                    </div>
                    
                    <div class="rule-card danger">
                        <div class="rule-icon">📱</div>
                        <div class="rule-title">NO MOBILE PHONES</div>
                        <p>Do not use mobile phones during fueling. Static electricity can cause ignition.</p>
                    </div>
                    
                    <div class="rule-card warning">
                        <div class="rule-icon">👥</div>
                        <div class="rule-title">STAY WITH YOUR VEHICLE</div>
                        <p>Never leave the pump unattended while fueling is in progress.</p>
                    </div>
                    
                    <div class="rule-card warning">
                        <div class="rule-icon">🚨</div>
                        <div class="rule-title">KNOW EMERGENCY PROCEDURES</div>
                        <p>Locate fire extinguishers and emergency shut-off switches before starting.</p>
                    </div>
                    
                    <div class="rule-card">
                        <div class="rule-icon">👷</div>
                        <div class="rule-title">PROPER ATTIRE</div>
                        <p>Avoid loose clothing and tie back long hair during fueling.</p>
                    </div>
                </div>
            </div>
            
            <!-- Section 2: Step-by-Step Instructions -->
            <div class="safety-section">
                <h2 class="section-title">⛽ HOW TO SELF-FUEL SAFELY</h2>
                <p>Follow these steps in order for safe fueling:</p>
                
                <div class="instruction-steps">
                    <div class="step">
                        <div class="step-number">1</div>
                        <div class="step-content">
                            <div class="step-title">PARK CORRECTLY</div>
                            <p>Position your vehicle so the fuel tank is aligned with the pump. Engage parking brake.</p>
                        </div>
                    </div>
                    
                    <div class="step">
                        <div class="step-number">2</div>
                        <div class="step-content">
                            <div class="step-title">TURN OFF & PREPARE</div>
                            <p>Turn off engine, extinguish cigarettes, and disable all electronic devices.</p>
                        </div>
                    </div>
                    
                    <div class="step">
                        <div class="step-number">3</div>
                        <div class="step-content">
                            <div class="step-title">REMOVE FUEL CAP</div>
                            <p>Remove fuel cap and place it in a safe location (on your vehicle roof or holder).</p>
                        </div>
                    </div>
                    
                    <div class="step">
                        <div class="step-number">4</div>
                        <div class="step-content">
                            <div class="step-title">INSERT NOZZLE PROPERLY</div>
                            <p>Insert the nozzle fully into the tank opening until it clicks or seats securely.</p>
                        </div>
                    </div>
                    
                    <div class="step">
                        <div class="step-number">5</div>
                        <div class="step-content">
                            <div class="step-title">START FUELING</div>
                            <p>Lift the lever to start fuel flow. Do not lock the handle - hold it manually.</p>
                        </div>
                    </div>
                    
                    <div class="step">
                        <div class="step-number">6</div>
                        <div class="step-content">
                            <div class="step-title">MONITOR & STOP</div>
                            <p>Watch the display and stop fueling when desired amount is reached or tank is full.</p>
                        </div>
                    </div>
                    
                    <div class="step">
                        <div class="step-number">7</div>
                        <div class="step-content">
                            <div class="step-title">REPLACE & CLEAN</div>
                            <p>Replace nozzle on pump, tighten fuel cap securely, and clean any spills.</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Section 3: Emergency Procedures -->
            <div class="safety-section">
                <h2 class="section-title">🚨 EMERGENCY PROCEDURES</h2>
                <div class="rules-grid">
                    <div class="rule-card danger">
                        <div class="rule-title">FIRE OR SPILL</div>
                        <p>Immediately press the EMERGENCY STOP button (red) and move to a safe distance.</p>
                    </div>
                    
                    <div class="rule-card danger">
                        <div class="rule-title">FUEL LEAK</div>
                        <p>Stop fueling immediately. Do not start engine. Notify station attendant.</p>
                    </div>
                    
                    <div class="rule-card danger">
                        <div class="rule-title">NOZZLE WON'T RELEASE</div>
                        <p>Do not force it. Press emergency stop and seek assistance.</p>
                    </div>
                </div>
            </div>
            
            <!-- Agreement Checkbox -->
            <div class="checkbox-container">
                <label class="checkbox-label">
                    <input type="checkbox" id="safetyAgree" onchange="checkAgreement()">
                    <span>✅ I HAVE READ AND UNDERSTAND ALL SAFETY GUIDELINES ABOVE</span>
                </label>
                <p style="margin-top: 10px; color: #666; font-size: 14px;">
                    I acknowledge that failure to follow these guidelines may result in serious injury or death.
                </p>
            </div>
        </div>
        
        <!-- Action Buttons -->
        <div class="action-buttons">
            <a href="logout.php" class="btn btn-secondary">Cancel & Logout</a>
            <button id="proceedBtn" class="btn btn-primary" disabled onclick="proceedToDashboard()">
                I AGREE & PROCEED TO FUELING
            </button>
        </div>
        
        <div class="footer-note">
            <p>⏱️ Minimum viewing time: 15 seconds | 📝 Last updated: <?php echo date('F j, Y'); ?></p>
            <p>For assistance, contact station attendant or call emergency: ☎️ 101</p>
        </div>
    </div>

    <script>
        // Timer functionality
        let timeLeft = 15; // 15 seconds minimum
        let timerActive = true;
        let timerInterval;
        
        function startTimer() {
            timerInterval = setInterval(() => {
                timeLeft--;
                document.getElementById('timer').textContent = 
                    '00:' + timeLeft.toString().padStart(2, '0');
                
                if (timeLeft <= 0) {
                    clearInterval(timerInterval);
                    timerActive = false;
                    document.getElementById('timer').textContent = '✅ READY';
                    document.getElementById('timer').style.color = '#2ecc71';
                    checkAgreement(); // Re-check if user can proceed
                }
            }, 1000);
        }
        
        function checkAgreement() {
            const agreeCheckbox = document.getElementById('safetyAgree');
            const proceedBtn = document.getElementById('proceedBtn');
            
            if (agreeCheckbox.checked && !timerActive) {
                proceedBtn.disabled = false;
                proceedBtn.innerHTML = '✅ I AGREE & PROCEED TO FUELING';
            } else {
                proceedBtn.disabled = true;
                if (timerActive) {
                    proceedBtn.innerHTML = 'PLEASE READ FOR ' + timeLeft + ' MORE SECONDS';
                } else {
                    proceedBtn.innerHTML = 'PLEASE CHECK THE AGREEMENT BOX';
                }
            }
        }
        
        function proceedToDashboard() {
            // Redirect to dashboard
            window.location.href = 'dashboard.php';
        }
        
        // Prevent right-click (optional for safety guidelines)
        document.addEventListener('contextmenu', function(e) {
            e.preventDefault();
            alert('Safety guidelines are protected content.');
        });
        
        // Prevent copying (optional)
        document.addEventListener('copy', function(e) {
            e.preventDefault();
            alert('Please read the safety guidelines carefully instead of copying.');
        });
        
        // Start timer when page loads
        window.onload = startTimer;
    </script>
</body>
</html>