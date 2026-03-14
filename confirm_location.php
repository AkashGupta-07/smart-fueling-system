<?php
// confirm_location.php
require_once 'db.php';
requireLogin();

$stations = getNearbyStations(); // You'll need to implement this function

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['station_id'])) {
        $station_id = intval($_POST['station_id']);
        $station = getStationById($station_id);
        
        if ($station) {
            $_SESSION['location_confirmed'] = true;
            $_SESSION['selected_station'] = $station;
            $_SESSION['station_id'] = $station_id;
            header("Location: dashboard.php");
            exit();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirm Location - Smart Fueling System</title>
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

        /* ====== LOCATION CONTAINER ====== */
        .location-container {
            background: linear-gradient(135deg, 
                rgba(0, 168, 255, 0.15) 0%, 
                rgba(255, 159, 26, 0.15) 100%);
            border: 2px solid rgba(255, 255, 255, 0.15);
            border-radius: var(--radius);
            padding: 3rem;
            width: 100%;
            max-width: 900px;
            box-shadow: var(--shadow-lg);
            backdrop-filter: blur(10px);
            position: relative;
            overflow: hidden;
            margin-top: 100px;
        }

        .location-container::before {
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

        /* ====== STEP INDICATOR ====== */
        .step-indicator {
            display: flex;
            justify-content: space-between;
            margin-bottom: 3rem;
            position: relative;
        }

        .step-indicator::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50px;
            right: 50px;
            height: 3px;
            background: linear-gradient(90deg, 
                rgba(255, 255, 255, 0.1) 0%, 
                rgba(255, 255, 255, 0.05) 50%, 
                rgba(255, 255, 255, 0.1) 100%);
            transform: translateY(-50%);
            z-index: 1;
        }

        .step {
            text-align: center;
            position: relative;
            z-index: 2;
        }

        .step-number {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, 
                rgba(255, 255, 255, 0.1) 0%, 
                rgba(255, 255, 255, 0.05) 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 900;
            font-size: 1.3rem;
            margin: 0 auto 10px;
            color: #a0e7ff;
            border: 2px solid rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(5px);
            transition: var(--transition);
        }

        .step.active .step-number {
            background: linear-gradient(135deg, var(--fuel-blue), var(--fuel-yellow));
            color: white;
            border-color: var(--fuel-green);
            box-shadow: 0 10px 25px rgba(0, 168, 255, 0.4);
            transform: scale(1.1);
        }

        .step-label {
            font-size: 0.95rem;
            color: #a0e7ff;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: var(--transition);
        }

        .step.active .step-label {
            color: #ffffff;
            text-shadow: 0 2px 10px rgba(0, 168, 255, 0.3);
        }

        /* ====== TITLES ====== */
        .step-title {
            font-size: 2.5rem;
            text-align: center;
            margin-bottom: 0.5rem;
            background: linear-gradient(135deg, #ffffff, #a0e7ff);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-weight: 900;
            text-shadow: 0 2px 10px rgba(0, 168, 255, 0.3);
        }

        .step-subtitle {
            text-align: center;
            color: #a0e7ff;
            margin-bottom: 3rem;
            font-size: 1.2rem;
            line-height: 1.6;
        }

        /* ====== LOCATION BOX ====== */
        .location-box {
            background: linear-gradient(135deg, 
                rgba(255, 255, 255, 0.08) 0%, 
                rgba(255, 255, 255, 0.04) 100%);
            border-radius: var(--radius);
            padding: 2.5rem;
            margin-bottom: 2rem;
            border: 2px solid rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
        }

        /* ====== CURRENT LOCATION ====== */
        .current-location {
            display: flex;
            align-items: center;
            gap: 1.5rem;
            margin-bottom: 2.5rem;
            padding: 2rem;
            background: linear-gradient(135deg, 
                rgba(0, 168, 255, 0.1) 0%, 
                rgba(255, 159, 26, 0.05) 100%);
            border-radius: var(--radius-sm);
            border: 1px solid rgba(255, 255, 255, 0.05);
        }

        .location-icon {
            width: 70px;
            height: 70px;
            background: linear-gradient(135deg, var(--fuel-blue), var(--fuel-yellow));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            color: white;
            box-shadow: 0 10px 20px rgba(0, 168, 255, 0.3);
        }

        .location-info h3 {
            color: #ffffff;
            margin-bottom: 0.5rem;
            font-size: 1.4rem;
            font-weight: 700;
        }

        .location-info p {
            color: #a0e7ff;
            font-size: 1rem;
        }

        #locationStatus {
            font-size: 1.1rem;
        }

        /* ====== ACTION BUTTONS ====== */
        .action-buttons {
            display: flex;
            gap: 1.5rem;
            margin-top: 2rem;
        }

        .btn-location {
            flex: 1;
            padding: 1.2rem;
            border: none;
            border-radius: var(--radius-sm);
            font-size: 1.1rem;
            font-weight: 700;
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
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
        }

        .btn-location::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: 0.5s;
        }

        .btn-location:hover::before {
            left: 100%;
        }

        .btn-get-location {
            background: linear-gradient(135deg, var(--fuel-blue), var(--fuel-yellow));
            color: white;
        }

        .btn-get-location:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 30px rgba(0, 168, 255, 0.4);
        }

        .btn-confirm {
            background: linear-gradient(135deg, var(--fuel-green), var(--fuel-blue));
            color: white;
            display: none;
        }

        .btn-confirm:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 30px rgba(50, 255, 126, 0.4);
        }

        .btn-skip {
            background: linear-gradient(135deg, 
                rgba(255, 255, 255, 0.1) 0%, 
                rgba(255, 255, 255, 0.05) 100%);
            color: #a0e7ff;
            border: 2px solid rgba(255, 255, 255, 0.1);
        }

        .btn-skip:hover {
            background: linear-gradient(135deg, 
                rgba(255, 255, 255, 0.15) 0%, 
                rgba(255, 255, 255, 0.1) 100%);
            transform: translateY(-3px);
            color: #ffffff;
        }

        /* ====== STATIONS LIST ====== */
        .stations-list {
            margin-top: 2rem;
        }

        .station-card {
            background: linear-gradient(135deg, 
                rgba(255, 255, 255, 0.08) 0%, 
                rgba(255, 255, 255, 0.04) 100%);
            border: 2px solid rgba(255, 255, 255, 0.1);
            border-radius: var(--radius);
            padding: 2rem;
            margin-bottom: 1.5rem;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 1.5rem;
            backdrop-filter: blur(10px);
            position: relative;
            overflow: hidden;
        }

        .station-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--fuel-yellow), var(--fuel-blue));
        }

        .station-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 40px rgba(0, 168, 255, 0.2);
            border-color: rgba(0, 168, 255, 0.3);
        }

        .station-card.selected {
            background: linear-gradient(135deg, 
                rgba(0, 168, 255, 0.25) 0%, 
                rgba(255, 159, 26, 0.15) 100%);
            border-color: var(--fuel-blue);
            box-shadow: 0 20px 40px rgba(0, 168, 255, 0.3);
            transform: translateY(-8px);
        }

        .station-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, var(--fuel-blue), var(--fuel-yellow));
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
            box-shadow: 0 10px 20px rgba(0, 168, 255, 0.3);
            flex-shrink: 0;
        }

        .station-details {
            flex-grow: 1;
        }

        .station-details h4 {
            color: #ffffff;
            margin-bottom: 0.5rem;
            font-size: 1.3rem;
            font-weight: 800;
        }

        .station-details p {
            color: #a0e7ff;
            font-size: 1rem;
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 0.8rem;
        }

        .station-distance {
            display: inline-block;
            padding: 8px 18px;
            background: linear-gradient(135deg, 
                rgba(50, 255, 126, 0.15) 0%, 
                rgba(0, 168, 255, 0.1) 100%);
            color: var(--fuel-green);
            border-radius: 50px;
            font-size: 0.9rem;
            font-weight: 700;
            border: 1px solid rgba(50, 255, 126, 0.3);
            backdrop-filter: blur(5px);
        }

        /* ====== LOADING ====== */
        .loading {
            text-align: center;
            padding: 4rem;
        }

        .loading-spinner {
            width: 60px;
            height: 60px;
            border: 4px solid rgba(255, 255, 255, 0.1);
            border-top-color: var(--fuel-yellow);
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin: 0 auto 1.5rem;
        }

        .loading p {
            color: #a0e7ff;
            font-size: 1.1rem;
            font-weight: 600;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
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
            .location-container {
                padding: 2rem 1.5rem;
                margin-top: 80px;
            }
            
            .step-title {
                font-size: 2rem;
            }
            
            .step-indicator {
                flex-direction: column;
                gap: 2rem;
            }
            
            .step-indicator::before {
                display: none;
            }
            
            .step {
                display: flex;
                align-items: center;
                gap: 1rem;
                text-align: left;
            }
            
            .step-number {
                margin: 0;
                width: 50px;
                height: 50px;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .btn-location {
                padding: 1rem;
            }
            
            .current-location {
                flex-direction: column;
                text-align: center;
                gap: 1rem;
            }
            
            .station-card {
                flex-direction: column;
                text-align: center;
                gap: 1rem;
            }
            
            .station-details p {
                justify-content: center;
            }
        }

        @media (max-width: 480px) {
            .location-container {
                padding: 1.5rem 1rem;
                margin-top: 70px;
            }
            
            .step-title {
                font-size: 1.8rem;
            }
            
            .step-subtitle {
                font-size: 1rem;
            }
            
            .location-box {
                padding: 1.5rem;
            }
            
            .location-icon {
                width: 60px;
                height: 60px;
                font-size: 1.5rem;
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
    
    <div class="location-container">
        <div class="step-indicator">
            <div class="step active">
                <div class="step-number">1</div>
                <div class="step-label">Location Confirmation</div>
            </div>
            <div class="step">
                <div class="step-number">2</div>
                <div class="step-label">Station Selection</div>
            </div>
            <div class="step">
                <div class="step-number">3</div>
                <div class="step-label">Fuel Up</div>
            </div>
        </div>
        
        <h1 class="step-title">Confirm Your Location</h1>
        <p class="step-subtitle">Get nearby gas stations for faster and more accurate fueling experience</p>
        
        <form id="locationForm" method="POST">
            <div class="location-box">
                <div id="locationStep1">
                    <div class="current-location">
                        <div class="location-icon">
                            <i class="fas fa-map-marker-alt"></i>
                        </div>
                        <div class="location-info">
                            <h3>Current Location Detection</h3>
                            <p id="locationStatus">Click the button below to allow location access and find nearby fueling stations</p>
                        </div>
                    </div>
                    
                    <div class="action-buttons">
                        <button type="button" class="btn-location btn-get-location pulse" onclick="getLocation()">
                            <i class="fas fa-location-crosshairs"></i>
                            DETECT MY LOCATION
                        </button>
                        <button type="button" class="btn-location btn-skip" onclick="skipLocation()">
                            <i class="fas fa-forward"></i>
                            SKIP FOR NOW
                        </button>
                    </div>
                </div>
                
                <div id="locationStep2" style="display: none;">
                    <h3 style="color: #ffffff; margin-bottom: 1.5rem; font-size: 1.5rem; display: flex; align-items: center; gap: 12px;">
                        <i class="fas fa-gas-pump" style="color: var(--fuel-yellow);"></i> 
                        Nearby Fueling Stations
                    </h3>
                    
                    <div id="stationsList">
                        <?php if (empty($stations)): ?>
                            <div class="loading">
                                <div class="loading-spinner"></div>
                                <p>Searching for nearby fueling stations...</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($stations as $station): ?>
                                <div class="station-card" onclick="selectStation(<?php echo $station['id']; ?>, this)">
                                    <div class="station-icon">
                                        <i class="fas fa-gas-pump"></i>
                                    </div>
                                    <div class="station-details">
                                        <h4><?php echo htmlspecialchars($station['name']); ?></h4>
                                        <p>
                                            <i class="fas fa-map-marker-alt"></i>
                                            <?php echo htmlspecialchars($station['address']); ?>
                                        </p>
                                        <div class="station-distance">
                                            <i class="fas fa-route"></i>
                                            <?php echo round($station['distance'], 2); ?> km away
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    
                    <input type="hidden" name="station_id" id="selectedStationId">
                    
                    <div class="action-buttons">
                        <button type="button" class="btn-location btn-skip" onclick="goBack()">
                            <i class="fas fa-arrow-left"></i>
                            BACK
                        </button>
                        <button type="submit" class="btn-location btn-confirm" id="confirmBtn">
                            <i class="fas fa-check-circle"></i>
                            CONFIRM & PROCEED
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <script>
        let userLocation = null;
        let selectedStationId = null;
        
        function getLocation() {
            const locationStatus = document.getElementById('locationStatus');
            const step1 = document.getElementById('locationStep1');
            const step2 = document.getElementById('locationStep2');
            
            if (!navigator.geolocation) {
                locationStatus.innerHTML = '<span style="color: var(--danger);">Geolocation is not supported by your browser</span>';
                return;
            }
            
            locationStatus.innerHTML = '<span style="color: var(--warning);">🔍 Detecting your location... Please wait</span>';
            
            navigator.geolocation.getCurrentPosition(
                function(position) {
                    userLocation = {
                        latitude: position.coords.latitude,
                        longitude: position.coords.longitude
                    };
                    
                    // Show success message with coordinates
                    locationStatus.innerHTML = 
                        `<span style="color: var(--fuel-green);">📍 Location detected successfully!</span><br>
                         <small style="color: #a0e7ff; font-size: 0.9rem;">Latitude: ${userLocation.latitude.toFixed(6)}, Longitude: ${userLocation.longitude.toFixed(6)}</small>`;
                    
                    // Show step 2 after 1 second
                    setTimeout(() => {
                        step1.style.display = 'none';
                        step2.style.display = 'block';
                        
                        // Update step indicator
                        document.querySelectorAll('.step')[0].classList.remove('active');
                        document.querySelectorAll('.step')[1].classList.add('active');
                        
                        // Simulate loading stations near location
                        simulateStations();
                    }, 1000);
                },
                function(error) {
                    let errorMessage = "❌ Unable to retrieve your location. ";
                    switch(error.code) {
                        case error.PERMISSION_DENIED:
                            errorMessage += "Location permission denied.";
                            break;
                        case error.POSITION_UNAVAILABLE:
                            errorMessage += "Location information unavailable.";
                            break;
                        case error.TIMEOUT:
                            errorMessage += "Location request timed out.";
                            break;
                        default:
                            errorMessage += "An unknown error occurred.";
                            break;
                    }
                    locationStatus.innerHTML = `<span style="color: var(--danger);">${errorMessage}</span>`;
                },
                {
                    enableHighAccuracy: true,
                    timeout: 10000,
                    maximumAge: 0
                }
            );
        }
        
        function selectStation(stationId, element) {
            // Remove selection from all stations
            document.querySelectorAll('.station-card').forEach(card => {
                card.classList.remove('selected');
            });
            
            // Add selection to clicked station
            element.classList.add('selected');
            selectedStationId = stationId;
            document.getElementById('selectedStationId').value = stationId;
            
            // Show confirm button with animation
            const confirmBtn = document.getElementById('confirmBtn');
            confirmBtn.style.display = 'flex';
            confirmBtn.classList.add('pulse');
            
            // Animate the selected station
            element.style.transform = 'translateY(-8px) scale(1.02)';
            setTimeout(() => {
                element.style.transform = 'translateY(-8px)';
            }, 300);
        }
        
        function goBack() {
            document.getElementById('locationStep1').style.display = 'block';
            document.getElementById('locationStep2').style.display = 'none';
            
            // Update step indicator
            document.querySelectorAll('.step')[1].classList.remove('active');
            document.querySelectorAll('.step')[0].classList.add('active');
        }
        
        function skipLocation() {
            // Skip location and go to dashboard
            window.location.href = 'dashboard.php?skip_location=1';
        }
        
        function simulateStations() {
            // In a real app, you would AJAX call to get stations near userLocation
            const stationsList = document.getElementById('stationsList');
            
            // For demo, show some stations with enhanced styling
            stationsList.innerHTML = `
                <div class="station-card" onclick="selectStation(1, this)">
                    <div class="station-icon">
                        <i class="fas fa-gas-pump"></i>
                    </div>
                    <div class="station-details">
                        <h4>Sageer Brothers Fuel Station</h4>
                        <p><i class="fas fa-map-marker-alt"></i> Uran Kotnaka Main Road</p>
                        <div class="station-distance"><i class="fas fa-route"></i> You are at sageer Brother  • ⭐ 4.5/5</div>
                    </div>
                </div>
                
                <div class="station-card" onclick="selectStation(2, this)">
                    <div class="station-icon">
                        <i class="fas fa-gas-pump"></i>
                    </div>
                    <div class="station-details">
                        <h4>Hindustan Petroleum Corporation</h4>
                        <p><i class="fas fa-map-marker-alt"></i> Uran Sheva Care Point Highway</p>
                        <div class="station-distance"><i class="fas fa-route"></i> 1.2 km away • ⭐ 4.7/5</div>
                    </div>
                </div>
                
                <div class="station-card" onclick="selectStation(3, this)">
                    <div class="station-icon">
                        <i class="fas fa-gas-pump"></i>
                    </div>
                    <div class="station-details">
                        <h4>Indian Oil Fuel Center</h4>
                        <p><i class="fas fa-map-marker-alt"></i> Uran, Koliwada Industrial Area</p>
                        <div class="station-distance"><i class="fas fa-route"></i> 2.5 km away • ⭐ 4.3/5</div>
                    </div>
                </div>
                
                <div class="station-card" onclick="selectStation(4, this)">
                    <div class="station-icon">
                        <i class="fas fa-gas-pump"></i>
                    </div>
                    <div class="station-details">
                        <h4>BPCL Fuel Point</h4>
                        <p><i class="fas fa-map-marker-alt"></i> Uran Phata, Near Railway Station</p>
                        <div class="station-distance"><i class="fas fa-route"></i> 3.1 km away • ⭐ 4.6/5</div>
                    </div>
                </div>
            `;
        }
        
        // Auto-trigger location request on page load
        window.addEventListener('DOMContentLoaded', function() {
            setTimeout(getLocation, 800);
        });
    </script>
</body>
</html>