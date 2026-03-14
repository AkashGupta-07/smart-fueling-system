<?php
require_once 'db.php';
requireLogin();

// Check if user has viewed safety guidelines recently
if (!hasViewedSafety($_SESSION['user_id'])) {
    $_SESSION['error'] = "Please review safety guidelines first!";
    header("Location: safety.php");
    exit();
}

// Check if user has confirmed location
$location_confirmed = false;
$selected_station = null;

if (isset($_SESSION['location_confirmed']) && $_SESSION['location_confirmed'] === true) {
    $location_confirmed = true;
    if (isset($_SESSION['selected_station'])) {
        $selected_station = $_SESSION['selected_station'];
    }
}

// If location not confirmed, redirect to location confirmation
if (!$location_confirmed) {
    header("Location: confirm_location.php");
    exit();
}

// Get available pumps for the selected station
if (isset($selected_station['id'])) {
    $pumps = getAvailablePumpsForStation($selected_station['id']);
} else {
    $pumps = getAvailablePumps();
}

// If no pumps available at this station, get from all stations
if (empty($pumps)) {
    $pumps = getAvailablePumps();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Smart Fueling System</title>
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

        /* ====== LOADING OVERLAY ====== */
        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(12, 36, 97, 0.95);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 9999;
            backdrop-filter: blur(10px);
        }

        .loading-spinner {
            width: 70px;
            height: 70px;
            border: 5px solid rgba(255, 255, 255, 0.1);
            border-top-color: var(--fuel-yellow);
            border-radius: 50%;
            animation: spin 1s linear infinite;
            position: relative;
        }

        .loading-spinner::after {
            content: '';
            position: absolute;
            top: -5px;
            left: -5px;
            right: -5px;
            bottom: -5px;
            border: 5px solid transparent;
            border-radius: 50%;
            background: linear-gradient(45deg, transparent, rgba(255, 159, 26, 0.3), transparent);
            animation: spin 2s linear infinite reverse;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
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
            position: sticky;
            top: 0;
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
            animation: pulse 2s infinite;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }

        .user-avatar {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, var(--fuel-blue), var(--fuel-yellow));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 1.3rem;
            color: white;
            box-shadow: 0 5px 15px rgba(0, 168, 255, 0.4);
            border: 2px solid rgba(255, 255, 255, 0.2);
        }

        .logout-btn {
            background: linear-gradient(135deg, #ff3838, #ff6b6b);
            color: white;
            border: none;
            padding: 10px 25px;
            border-radius: 50px;
            font-weight: 600;
            text-decoration: none;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 10px;
            box-shadow: 0 5px 15px rgba(255, 56, 56, 0.3);
        }

        .logout-btn:hover {
            transform: translateY(-3px) scale(1.05);
            box-shadow: 0 8px 25px rgba(255, 56, 56, 0.5);
        }

        /* ====== CONTAINER & LAYOUT ====== */
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 2.5rem;
        }

        /* ====== WELCOME SECTION ====== */
        .welcome-box {
            background: linear-gradient(135deg, 
                rgba(0, 168, 255, 0.15) 0%, 
                rgba(255, 159, 26, 0.15) 100%);
            border: 2px solid rgba(255, 255, 255, 0.15);
            border-radius: var(--radius);
            padding: 3.5rem;
            text-align: center;
            margin-bottom: 3rem;
            backdrop-filter: blur(10px);
            position: relative;
            overflow: hidden;
            box-shadow: var(--shadow);
        }

        .welcome-box::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: linear-gradient(90deg, 
                var(--fuel-yellow), 
                var(--fuel-blue), 
                var(--fuel-green),
                var(--fuel-orange));
            animation: gradientFlow 3s linear infinite;
        }

        @keyframes gradientFlow {
            0% { background-position: 0% 50%; }
            100% { background-position: 100% 50%; }
        }

        .welcome-box h1 {
            font-size: 3rem;
            background: linear-gradient(135deg, #ffffff, #a0e7ff);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 1rem;
            font-weight: 900;
            text-shadow: 0 2px 10px rgba(0, 168, 255, 0.3);
        }

        .welcome-box p {
            color: #a0e7ff;
            font-size: 1.2rem;
            max-width: 700px;
            margin: 0 auto;
            line-height: 1.6;
        }

        .welcome-badges {
            display: flex;
            justify-content: center;
            gap: 1.5rem;
            margin-top: 2rem;
        }

        .welcome-badge {
            padding: 12px 24px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50px;
            font-size: 0.95rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: var(--transition);
            backdrop-filter: blur(5px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .welcome-badge:hover {
            transform: translateY(-3px);
            background: rgba(255, 255, 255, 0.15);
        }

        /* ====== SELECTED STATION INFO ====== */
        .station-info {
            background: linear-gradient(135deg, 
                rgba(0, 168, 255, 0.15) 0%, 
                rgba(255, 159, 26, 0.1) 100%);
            border: 2px solid rgba(255, 255, 255, 0.1);
            border-radius: var(--radius);
            padding: 2rem;
            margin-bottom: 2.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            backdrop-filter: blur(10px);
            box-shadow: var(--shadow);
            position: relative;
            overflow: hidden;
        }

        .station-info::before {
            content: '⛽';
            position: absolute;
            font-size: 8rem;
            opacity: 0.05;
            right: -20px;
            top: 50%;
            transform: translateY(-50%);
        }

        .station-info-content {
            display: flex;
            align-items: center;
            gap: 20px;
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
            box-shadow: 0 5px 15px rgba(0, 168, 255, 0.4);
        }

        .station-details h3 {
            font-size: 1.4rem;
            color: #ffffff;
            margin-bottom: 5px;
            font-weight: 700;
        }

        .station-details p {
            color: #a0e7ff;
            font-size: 1rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .station-badge {
            padding: 10px 20px;
            background: linear-gradient(135deg, rgba(50, 255, 126, 0.2), rgba(0, 168, 255, 0.2));
            color: var(--fuel-green);
            border-radius: 50px;
            font-size: 0.9rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 8px;
            border: 1px solid rgba(50, 255, 126, 0.3);
        }

        .change-station-btn {
            padding: 10px 20px;
            background: rgba(255, 255, 255, 0.1);
            color: white;
            text-decoration: none;
            border-radius: var(--radius-sm);
            font-size: 0.9rem;
            font-weight: 600;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 8px;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .change-station-btn:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: translateX(5px);
        }

        /* ====== STATS GRID ====== */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 2rem;
            margin-bottom: 3rem;
        }

        .stat-card {
            background: linear-gradient(135deg, 
                rgba(255, 255, 255, 0.1) 0%, 
                rgba(255, 255, 255, 0.05) 100%);
            border: 2px solid rgba(255, 255, 255, 0.1);
            border-radius: var(--radius);
            padding: 2rem;
            transition: var(--transition);
            position: relative;
            overflow: hidden;
            backdrop-filter: blur(10px);
            cursor: pointer;
        }

        .stat-card:hover {
            transform: translateY(-10px) scale(1.02);
            box-shadow: var(--shadow-lg);
            border-color: rgba(0, 168, 255, 0.3);
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--fuel-yellow), var(--fuel-blue));
        }

        .stat-card:nth-child(2)::before {
            background: linear-gradient(90deg, #ff3838, #ff9f1a);
        }

        .stat-card:nth-child(3)::before {
            background: linear-gradient(90deg, #32ff7e, #00a8ff);
        }

        .stat-card:nth-child(4)::before {
            background: linear-gradient(90deg, #9b59b6, #00a8ff);
        }

        .stat-icon {
            font-size: 3rem;
            margin-bottom: 1.5rem;
            background: linear-gradient(135deg, var(--fuel-yellow), var(--fuel-blue));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .stat-value {
            font-size: 2.8rem;
            font-weight: 900;
            background: linear-gradient(135deg, #ffffff, #a0e7ff);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 0.5rem;
            text-shadow: 0 2px 10px rgba(0, 168, 255, 0.3);
        }

        .stat-card div:last-child {
            color: #a0e7ff;
            font-size: 0.95rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 600;
        }

        /* ====== PUMPS SECTION ====== */
        .section-title {
            font-size: 2.2rem;
            font-weight: 900;
            margin-bottom: 2.5rem;
            display: flex;
            align-items: center;
            gap: 15px;
            background: linear-gradient(135deg, #ffffff, #a0e7ff);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            position: relative;
            padding-left: 20px;
        }

        .section-title::before {
            content: '';
            display: block;
            width: 8px;
            height: 40px;
            background: linear-gradient(180deg, var(--fuel-yellow), var(--fuel-blue));
            border-radius: 4px;
            position: absolute;
            left: 0;
        }

        .pumps-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 2rem;
            margin-bottom: 3.5rem;
        }

        .pump-card {
            background: linear-gradient(135deg, 
                rgba(255, 255, 255, 0.08) 0%, 
                rgba(255, 255, 255, 0.04) 100%);
            border: 2px solid rgba(255, 255, 255, 0.1);
            border-radius: var(--radius);
            padding: 2rem;
            transition: var(--transition);
            cursor: pointer;
            position: relative;
            overflow: hidden;
            backdrop-filter: blur(10px);
        }

        .pump-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--fuel-yellow), var(--fuel-blue));
        }

        .pump-card.available:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(50, 255, 126, 0.2);
            border-color: rgba(50, 255, 126, 0.4);
        }

        .pump-card.busy:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(255, 77, 77, 0.2);
            border-color: rgba(255, 77, 77, 0.4);
        }

        .pump-card.maintenance:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(255, 175, 64, 0.2);
            border-color: rgba(255, 175, 64, 0.4);
        }

        .pump-status {
            position: absolute;
            top: 1.5rem;
            right: 1.5rem;
            padding: 8px 20px;
            border-radius: 50px;
            font-size: 0.85rem;
            font-weight: 700;
            letter-spacing: 0.5px;
            display: flex;
            align-items: center;
            gap: 8px;
            backdrop-filter: blur(5px);
        }

        .status-available {
            background: linear-gradient(135deg, 
                rgba(50, 255, 126, 0.2) 0%, 
                rgba(50, 255, 126, 0.1) 100%);
            color: var(--fuel-green);
            border: 1px solid rgba(50, 255, 126, 0.3);
        }

        .status-busy {
            background: linear-gradient(135deg, 
                rgba(255, 77, 77, 0.2) 0%, 
                rgba(255, 77, 77, 0.1) 100%);
            color: var(--danger);
            border: 1px solid rgba(255, 77, 77, 0.3);
        }

        .status-maintenance {
            background: linear-gradient(135deg, 
                rgba(255, 175, 64, 0.2) 0%, 
                rgba(255, 175, 64, 0.1) 100%);
            color: var(--warning);
            border: 1px solid rgba(255, 175, 64, 0.3);
        }

        .pump-number {
            font-size: 2.8rem;
            font-weight: 900;
            background: linear-gradient(135deg, var(--fuel-yellow), var(--fuel-blue));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 15px;
            text-shadow: 0 2px 10px rgba(255, 159, 26, 0.3);
        }

        .pump-location {
            color: #a0e7ff;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 1rem;
        }

        .pump-details {
            margin: 1.5rem 0;
            background: rgba(255, 255, 255, 0.05);
            border-radius: var(--radius-sm);
            padding: 1.5rem;
        }

        .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }

        .detail-row:last-child {
            border-bottom: none;
        }

        .detail-label {
            color: #a0e7ff;
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .detail-value {
            font-weight: 700;
            color: #ffffff;
            font-size: 1.1rem;
        }

        .select-btn {
            width: 100%;
            padding: 18px;
            background: linear-gradient(135deg, var(--fuel-blue), var(--fuel-yellow));
            color: white;
            border: none;
            border-radius: var(--radius-sm);
            font-size: 1.1rem;
            font-weight: 700;
            cursor: pointer;
            margin-top: 1rem;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            text-transform: uppercase;
            letter-spacing: 1px;
            position: relative;
            overflow: hidden;
            box-shadow: 0 10px 20px rgba(0, 168, 255, 0.3);
        }

        .select-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: 0.5s;
        }

        .select-btn:hover::before {
            left: 100%;
        }

        .select-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 30px rgba(0, 168, 255, 0.5);
        }

        .select-btn:disabled {
            background: #475569;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        /* ====== FUEL SELECTION ====== */
        .fuel-selection {
            background: linear-gradient(135deg, 
                rgba(0, 168, 255, 0.15) 0%, 
                rgba(255, 159, 26, 0.1) 100%);
            border: 2px solid rgba(255, 255, 255, 0.1);
            border-radius: var(--radius);
            padding: 3rem;
            margin-top: 2rem;
            backdrop-filter: blur(10px);
            position: relative;
            overflow: hidden;
            box-shadow: var(--shadow);
        }

        .fuel-selection::before {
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
        }

        .selected-pump-info {
            background: linear-gradient(135deg, 
                rgba(0, 168, 255, 0.1) 0%, 
                rgba(255, 159, 26, 0.05) 100%);
            padding: 1.5rem 2rem;
            border-radius: var(--radius-sm);
            margin-bottom: 2.5rem;
            border-left: 5px solid var(--fuel-green);
            font-size: 1.2rem;
            display: flex;
            align-items: center;
            gap: 15px;
            backdrop-filter: blur(5px);
        }

        .fuel-options {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
            margin: 2.5rem 0;
        }

        .fuel-option {
            background: linear-gradient(135deg, 
                rgba(255, 255, 255, 0.1) 0%, 
                rgba(255, 255, 255, 0.05) 100%);
            border: 2px solid rgba(255, 255, 255, 0.1);
            border-radius: var(--radius);
            padding: 2.5rem;
            text-align: center;
            cursor: pointer;
            transition: var(--transition);
            position: relative;
            overflow: hidden;
            backdrop-filter: blur(10px);
        }

        .fuel-option:hover {
            transform: translateY(-8px);
            border-color: rgba(0, 168, 255, 0.3);
            box-shadow: 0 15px 35px rgba(0, 168, 255, 0.2);
        }

        .fuel-option.selected {
            background: linear-gradient(135deg, 
                rgba(0, 168, 255, 0.25) 0%, 
                rgba(255, 159, 26, 0.15) 100%);
            border-color: var(--fuel-blue);
            box-shadow: 0 20px 40px rgba(0, 168, 255, 0.3);
        }

        .fuel-icon {
            font-size: 4rem;
            margin-bottom: 1.5rem;
            background: linear-gradient(135deg, var(--fuel-yellow), var(--fuel-blue));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            text-shadow: 0 2px 10px rgba(255, 159, 26, 0.3);
        }

        .fuel-option h3 {
            font-size: 1.8rem;
            margin-bottom: 1rem;
            color: #ffffff;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .fuel-price {
            font-size: 2.5rem;
            font-weight: 900;
            color: var(--fuel-green);
            margin: 1.5rem 0;
            text-shadow: 0 2px 10px rgba(50, 255, 126, 0.3);
        }

        .fuel-option p {
            color: #a0e7ff;
            font-size: 1rem;
            line-height: 1.6;
        }

        /* ====== QUANTITY INPUT ====== */
        .quantity-container {
            background: linear-gradient(135deg, 
                rgba(255, 255, 255, 0.1) 0%, 
                rgba(255, 255, 255, 0.05) 100%);
            padding: 2.5rem;
            border-radius: var(--radius);
            margin: 2.5rem 0;
            backdrop-filter: blur(10px);
            border: 2px solid rgba(255, 255, 255, 0.1);
        }

        .quantity-label {
            display: block;
            font-size: 1.3rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            color: #ffffff;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .quantity-input {
            width: 100%;
            padding: 1.5rem;
            font-size: 1.4rem;
            background: rgba(12, 36, 97, 0.5);
            border: 2px solid rgba(255, 255, 255, 0.2);
            border-radius: var(--radius-sm);
            color: white;
            text-align: center;
            transition: var(--transition);
            font-weight: 600;
        }

        .quantity-input:focus {
            outline: none;
            border-color: var(--fuel-blue);
            box-shadow: 0 0 0 4px rgba(0, 168, 255, 0.3);
            transform: scale(1.02);
        }

        .quantity-hint {
            display: block;
            color: #a0e7ff;
            font-size: 1rem;
            margin-top: 1rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* ====== BUTTONS ====== */
        .calculate-btn {
            width: 100%;
            padding: 1.5rem;
            background: linear-gradient(135deg, var(--fuel-yellow), var(--fuel-orange));
            color: white;
            border: none;
            border-radius: var(--radius-sm);
            font-size: 1.2rem;
            font-weight: 700;
            cursor: pointer;
            margin: 1.5rem 0;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
            text-transform: uppercase;
            letter-spacing: 1px;
            position: relative;
            overflow: hidden;
            box-shadow: 0 10px 20px rgba(255, 159, 26, 0.3);
        }

        .calculate-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 30px rgba(255, 159, 26, 0.5);
        }

        /* ====== RESULT BOX ====== */
        .result-box {
            background: linear-gradient(135deg, 
                rgba(0, 168, 255, 0.2) 0%, 
                rgba(255, 159, 26, 0.1) 100%);
            border: 2px solid rgba(255, 255, 255, 0.15);
            border-radius: var(--radius);
            padding: 3rem;
            text-align: center;
            margin-top: 2.5rem;
            backdrop-filter: blur(10px);
            animation: slideUp 0.6s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            box-shadow: var(--shadow);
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

        .result-box h3 {
            font-size: 1.4rem;
            color: #a0e7ff;
            margin-bottom: 1.5rem;
            text-transform: uppercase;
            letter-spacing: 2px;
            font-weight: 700;
        }

        .result-value {
            font-size: 4.5rem;
            font-weight: 900;
            background: linear-gradient(135deg, var(--fuel-green), var(--fuel-blue));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin: 1.5rem 0;
            text-shadow: 0 2px 20px rgba(50, 255, 126, 0.3);
            animation: amountPulse 2s infinite;
        }

        @keyframes amountPulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }

        #breakdown {
            color: #a0e7ff;
            font-size: 1.3rem;
            margin-bottom: 2.5rem;
            font-weight: 600;
        }

        .proceed-btn {
            width: 100%;
            padding: 1.5rem;
            background: linear-gradient(135deg, var(--fuel-green), var(--fuel-blue));
            color: white;
            border: none;
            border-radius: var(--radius-sm);
            font-size: 1.3rem;
            font-weight: 800;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            position: relative;
            overflow: hidden;
            box-shadow: 0 10px 20px rgba(50, 255, 126, 0.3);
        }

        .proceed-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 20px 40px rgba(50, 255, 126, 0.4);
        }

        .proceed-btn:disabled {
            background: #475569;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        /* ====== FOOTER ====== */
        .footer {
            text-align: center;
            padding: 2.5rem;
            color: #a0e7ff;
            margin-top: 5rem;
            border-top: 2px solid rgba(255, 255, 255, 0.1);
            font-size: 1rem;
            background: rgba(12, 36, 97, 0.5);
            backdrop-filter: blur(10px);
        }

        /* ====== RESPONSIVE ====== */
        @media (max-width: 1200px) {
            .container {
                padding: 2rem;
            }
            
            .welcome-box h1 {
                font-size: 2.5rem;
            }
            
            .result-value {
                font-size: 3.5rem;
            }
        }

        @media (max-width: 768px) {
            .container {
                padding: 1.5rem;
            }
            
            .navbar {
                padding: 1rem 1.5rem;
                flex-direction: column;
                gap: 1rem;
            }
            
            .welcome-box {
                padding: 2rem 1.5rem;
            }
            
            .welcome-box h1 {
                font-size: 2rem;
            }
            
            .welcome-badges {
                flex-direction: column;
                align-items: center;
            }
            
            .station-info {
                flex-direction: column;
                align-items: flex-start;
                gap: 1.5rem;
            }
            
            .stats-grid,
            .pumps-grid,
            .fuel-options {
                grid-template-columns: 1fr;
            }
            
            .section-title {
                font-size: 1.8rem;
            }
            
            .result-value {
                font-size: 2.8rem;
            }
            
            .fuel-selection {
                padding: 2rem 1.5rem;
            }
        }

        @media (max-width: 480px) {
            .container {
                padding: 1rem;
            }
            
            .welcome-box h1 {
                font-size: 1.8rem;
            }
            
            .station-icon {
                width: 50px;
                height: 50px;
            }
            
            .stat-value {
                font-size: 2.2rem;
            }
            
            .pump-number {
                font-size: 2.2rem;
            }
        }

        /* ====== ANIMATIONS ====== */
        @keyframes glow {
            0%, 100% { 
                box-shadow: 0 0 20px rgba(0, 168, 255, 0.3),
                           0 0 40px rgba(255, 159, 26, 0.2); 
            }
            50% { 
                box-shadow: 0 0 30px rgba(0, 168, 255, 0.5),
                           0 0 60px rgba(255, 159, 26, 0.3); 
            }
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.1); }
            100% { transform: scale(1); }
        }

        .glow {
            animation: glow 3s ease-in-out infinite;
        }

        .pulse {
            animation: pulse 2s infinite;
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

        /* ====== FLOATING ANIMATIONS ====== */
        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-20px); }
        }

        .stat-card:hover .stat-icon {
            animation: float 2s infinite;
        }

        /* ====== GRADIENT TEXT ANIMATION ====== */
        .gradient-text {
            background: linear-gradient(45deg, 
                #00a8ff, 
                #32ff7e, 
                #ff9f1a, 
                #ff3838,
                #00a8ff);
            background-size: 400% 400%;
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            animation: gradientShift 8s ease infinite;
        }

        @keyframes gradientShift {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }
    </style>
</head>
<body>
    <!-- Loading Overlay -->
    <div class="loading-overlay" id="loadingOverlay">
        <div class="loading-spinner"></div>
    </div>
    
    <!-- Navigation Bar -->
    <nav class="navbar">
        <div class="logo">
            <div class="logo-icon">
                <i class="fas fa-gas-pump"></i>
            </div>
            <span>Smart Fueling System</span>
        </div>
        <div class="user-info">
            <div class="user-avatar">
                <?php echo strtoupper(substr($_SESSION['user_name'], 0, 1)); ?>
            </div>
            <div>
                <div style="font-weight: 700;"><?php echo htmlspecialchars($_SESSION['user_name']); ?></div>
                <small style="color: #a0e7ff; font-size: 0.9rem;"><?php echo htmlspecialchars($_SESSION['user_email']); ?></small>
            </div>
            <a href="logout.php" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </nav>
    
    <div class="container">
        <!-- Welcome Section -->
        <div class="welcome-box glow">
            <h1>Welcome to Smart Fueling</h1>
            <p>Select a pump and fuel type to start your seamless fueling experience</p>
            <div class="welcome-badges">
                <span class="welcome-badge">
                    <i class="fas fa-bolt"></i> Fast & Secure Fueling
                </span>
                <span class="welcome-badge">
                    <i class="fas fa-shield-alt"></i> Safe Transactions
                </span>
                <span class="welcome-badge">
                    <i class="fas fa-clock"></i> 24/7 Service
                </span>
            </div>
        </div>
        
        <!-- Selected Station Info -->
        <?php if ($selected_station): ?>
        <div class="station-info">
            <div class="station-info-content">
                <div class="station-icon">
                    <i class="fas fa-gas-pump"></i>
                </div>
                <div class="station-details">
                    <h3><?php echo htmlspecialchars($selected_station['name']); ?></h3>
                    <p>
                        <i class="fas fa-map-marker-alt"></i>
                        <?php echo htmlspecialchars($selected_station['address']); ?>
                    </p>
                </div>
            </div>
            <div>
                <span class="station-badge">
                    <i class="fas fa-check-circle"></i>
                    Selected Station
                </span>
                <a href="confirm_location.php?change=1" class="change-station-btn">
                    <i class="fas fa-exchange-alt"></i>
                    Change
                </a>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Quick Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-gas-pump"></i>
                </div>
                <div class="stat-value"><?php echo count($pumps); ?></div>
                <div>Available Pumps</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-fire"></i>
                </div>
                <div class="stat-value">₹<?php echo getFuelPrice('Petrol'); ?></div>
                <div>Petrol Price/Liter</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-oil-can"></i>
                </div>
                <div class="stat-value">₹<?php echo getFuelPrice('Diesel'); ?></div>
                <div>Diesel Price/Liter</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="stat-value pulse" style="color: var(--success);">₹0</div>
                <div>Today's Spending</div>
            </div>
        </div>
        
        <!-- Available Pumps -->
        <div class="pumps-section">
            <h2 class="section-title">
                <i class="fas fa-map-marker-alt" style="color: var(--success);"></i>
                Available Fuel Pumps
            </h2>
            
            <?php if (empty($pumps)): ?>
                <div style="text-align: center; padding: 4rem; background: linear-gradient(135deg, rgba(255, 255, 255, 0.08) 0%, rgba(255, 255, 255, 0.04) 100%); border-radius: var(--radius); border: 2px dashed rgba(255, 255, 255, 0.1); backdrop-filter: blur(10px);">
                    <div style="font-size: 4rem; margin-bottom: 1.5rem; color: #a0e7ff; opacity: 0.5;">
                        <i class="fas fa-times-circle"></i>
                    </div>
                    <h3 style="font-size: 1.8rem; margin-bottom: 1rem; color: #ffffff; font-weight: 700;">No pumps available</h3>
                    <p style="color: #a0e7ff; max-width: 400px; margin: 0 auto; line-height: 1.6;">
                        All pumps are currently busy or under maintenance. Please check back in a few minutes or try a different station.
                    </p>
                </div>
            <?php else: ?>
                <div class="pumps-grid">
                    <?php foreach ($pumps as $pump): ?>
                        <div class="pump-card <?php echo strtolower($pump['status']); ?>"
                             data-pump-id="<?php echo $pump['id']; ?>"
                             data-pump-number="<?php echo htmlspecialchars($pump['pump_number']); ?>"
                             data-fuel-type="<?php echo $pump['fuel_type']; ?>">
                            <div class="pump-status status-<?php echo strtolower($pump['status']); ?>">
                                <i class="fas fa-circle" style="font-size: 0.6rem;"></i>
                                <?php echo $pump['status']; ?>
                            </div>
                            
                            <div class="pump-number">
                                <i class="fas fa-gas-pump"></i>
                                <?php echo htmlspecialchars($pump['pump_number']); ?>
                            </div>
                            <div class="pump-location">
                                <i class="fas fa-map-pin"></i>
                                <?php echo htmlspecialchars($pump['location']); ?>
                            </div>
                            
                            <div class="pump-details">
                                <div class="detail-row">
                                    <span class="detail-label">
                                        <i class="fas fa-oil-can"></i>
                                        Fuel Type
                                    </span>
                                    <span class="detail-value"><?php echo $pump['fuel_type']; ?></span>
                                </div>
                                <div class="detail-row">
                                    <span class="detail-label">
                                        <i class="fas fa-tag"></i>
                                        Price/Liter
                                    </span>
                                    <span class="detail-value" style="color: var(--fuel-green);">
                                        ₹<?php echo $pump['price_per_liter']; ?>
                                    </span>
                                </div>
                            </div>
                            
                            <button class="select-btn" 
                                    data-pump-id="<?php echo $pump['id']; ?>"
                                    data-fuel-type="<?php echo $pump['fuel_type']; ?>"
                                    data-pump-number="<?php echo htmlspecialchars($pump['pump_number']); ?>">
                                <i class="fas fa-check-circle"></i>
                                SELECT THIS PUMP
                            </button>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Fuel Selection (Initially Hidden) -->
        <div class="fuel-selection" id="fuelSelection" style="display: none;">
            <h2 class="section-title">
                <i class="fas fa-sliders-h" style="color: var(--accent);"></i>
                Fuel Type & Quantity
            </h2>
            
            <div class="selected-pump-info">
                <i class="fas fa-gas-pump"></i>
                Selected Pump: <strong id="selectedPumpInfo">None</strong>
            </div>
            
            <div class="fuel-options">
                <div class="fuel-option" onclick="selectFuel('Petrol')" id="petrolOption">
                    <div class="fuel-icon">
                        <i class="fas fa-fire"></i>
                    </div>
                    <h3>PETROL</h3>
                    <div class="fuel-price" id="petrolPrice">
                        ₹<?php echo getFuelPrice('Petrol'); ?>/L
                    </div>
                    <p>Premium unleaded gasoline for optimal engine performance</p>
                </div>
                
                <div class="fuel-option" onclick="selectFuel('Diesel')" id="dieselOption">
                    <div class="fuel-icon">
                        <i class="fas fa-industry"></i>
                    </div>
                    <h3>DIESEL</h3>
                    <div class="fuel-price" id="dieselPrice">
                        ₹<?php echo getFuelPrice('Diesel'); ?>/L
                    </div>
                    <p>High-efficiency compression-ignition fuel</p>
                </div>
            </div>
            
            <div class="quantity-container">
                <label class="quantity-label">
                    <i class="fas fa-weight-hanging"></i>
                    Enter Fuel Quantity (Liters)
                </label>
                <input type="number" 
                       id="fuelQuantity" 
                       class="quantity-input" 
                       placeholder="Enter amount (e.g., 10.5)" 
                       min="1" 
                       max="50" 
                       step="0.5"
                       oninput="calculateTotal()">
                <span class="quantity-hint">
                    <i class="fas fa-info-circle"></i>
                    Maximum: 50 liters per transaction
                </span>
            </div>
            
            <button class="calculate-btn" onclick="calculateTotal()">
                <i class="fas fa-calculator"></i>
                CALCULATE TOTAL
            </button>
            
            <div class="result-box" id="resultBox" style="display: none;">
                <h3>TOTAL AMOUNT</h3>
                <div class="result-value" id="totalAmount">₹0.00</div>
                <p id="breakdown" style="font-size: 1.1rem;">0 liters × ₹0 = ₹0.00</p>
                <button class="proceed-btn" onclick="proceedToPayment()" id="proceedBtn">
                    <i class="fas fa-lock"></i>
                    PROCEED TO SECURE PAYMENT
                </button>
                <p style="margin-top: 1rem; color: #a0e7ff; font-size: 0.9rem;">
                    <i class="fas fa-shield-alt"></i>
                    256-bit SSL encryption • No card details stored
                </p>
            </div>
        </div>
    </div>
    
    <div class="footer">
        <p>
            <i class="fas fa-gas-pump"></i>
            Smart Fueling System v2.0 • Always follow safety guidelines • 
            <span style="color: var(--fuel-green); font-weight: 600;">Need help? Contact station attendant</span>
        </p>
        <p style="margin-top: 0.8rem; font-size: 0.9rem; color: #a0e7ff; opacity: 0.8;">
            © 2024 Smart Fueling. All rights reserved. | 
            <i class="fas fa-heart" style="color: var(--accent); margin: 0 5px;"></i>
            Made with passion for better fueling experience
        </p>
    </div>

    <script>
        let selectedPumpId = null;
        let selectedFuelType = null;
        let selectedFuelPrice = 0;
        
        // FIXED: Safe selectPump function
        function selectPump(pumpId, fuelType, element) {
            console.log('selectPump called:', pumpId, fuelType);
            
            selectedPumpId = pumpId;
            selectedFuelType = fuelType;
            
            // Get the element that was clicked
            const clickedElement = element || event?.currentTarget;
            if (!clickedElement) {
                console.error('No element found!');
                return;
            }
            
            // Update UI - remove selection from all pumps
            document.querySelectorAll('.pump-card').forEach(card => {
                if (card && card.style) {
                    card.style.borderColor = '';
                    card.classList.remove('glow');
                }
            });
            
            // Add border to selected pump
            if (clickedElement.style) {
                clickedElement.style.borderColor = '#32ff7e';
                clickedElement.classList.add('glow');
            }
            
            // Show fuel selection
            const fuelSection = document.getElementById('fuelSelection');
            if (fuelSection) {
                fuelSection.style.display = 'block';
                
                // Get pump number safely
                const pumpNumberElement = clickedElement.querySelector('.pump-number');
                const pumpInfo = document.getElementById('selectedPumpInfo');
                
                if (pumpInfo) {
                    if (pumpNumberElement && pumpNumberElement.textContent) {
                        // Extract just the pump number (remove icon)
                        const pumpText = pumpNumberElement.textContent.replace('⛽', '').trim();
                        pumpInfo.textContent = pumpText + ' - ' + fuelType;
                    } else {
                        // Fallback: get from data attribute
                        const pumpNumber = clickedElement.getAttribute('data-pump-number');
                        pumpInfo.textContent = (pumpNumber || pumpId) + ' - ' + fuelType;
                    }
                }
            }
            
            // Auto-select the pump's fuel type
            selectFuel(fuelType);
            
            // Scroll to fuel selection
            const fuelSelection = document.getElementById('fuelSelection');
            if (fuelSelection) {
                fuelSelection.scrollIntoView({ behavior: 'smooth' });
            }
        }
        
        function selectFuel(fuelType) {
            console.log('selectFuel called:', fuelType);
            
            selectedFuelType = fuelType;
            selectedFuelPrice = fuelType === 'Petrol' ? <?php echo getFuelPrice('Petrol'); ?> : <?php echo getFuelPrice('Diesel'); ?>;
            
            // Update UI safely
            const petrolOption = document.getElementById('petrolOption');
            const dieselOption = document.getElementById('dieselOption');
            
            if (petrolOption) petrolOption.classList.remove('selected');
            if (dieselOption) dieselOption.classList.remove('selected');
            
            if (fuelType === 'Petrol' && petrolOption) {
                petrolOption.classList.add('selected');
            } else if (fuelType === 'Diesel' && dieselOption) {
                dieselOption.classList.add('selected');
            }
            
            // Recalculate if quantity is entered
            calculateTotal();
        }
        
        function calculateTotal() {
            const quantityInput = document.getElementById('fuelQuantity');
            if (!quantityInput) return;
            
            const quantity = parseFloat(quantityInput.value);
            
            if (!quantity || quantity <= 0 || quantity > 50) {
                alert('Please enter a valid quantity between 1 and 50 liters.');
                return;
            }
            
            if (!selectedFuelType) {
                alert('Please select a fuel type first.');
                return;
            }
            
            const total = (quantity * selectedFuelPrice).toFixed(2);
            
            // Show result safely
            const resultBox = document.getElementById('resultBox');
            const totalAmount = document.getElementById('totalAmount');
            const breakdown = document.getElementById('breakdown');
            
            if (resultBox) resultBox.style.display = 'block';
            if (totalAmount) totalAmount.textContent = '₹' + total;
            if (breakdown) breakdown.textContent = quantity + ' liters × ₹' + selectedFuelPrice + ' = ₹' + total;
            
            // Add pulse animation to result
            if (totalAmount) {
                totalAmount.classList.add('pulse');
                setTimeout(() => totalAmount.classList.remove('pulse'), 1000);
            }
        }
        
        // SIMPLIFIED: Direct redirect without AJAX
        function proceedToPayment() {
            const quantityInput = document.getElementById('fuelQuantity');
            if (!quantityInput) return;
            
            const quantity = parseFloat(quantityInput.value);
            
            if (!selectedPumpId || !selectedFuelType || !quantity) {
                alert('Please complete all selections.');
                return;
            }
            
            // Show loading
            const proceedBtn = document.getElementById('proceedBtn');
            const loadingOverlay = document.getElementById('loadingOverlay');
            
            if (proceedBtn) {
                proceedBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
                proceedBtn.disabled = true;
            }
            if (loadingOverlay) loadingOverlay.style.display = 'flex';
            
            // SIMPLE REDIRECT - No AJAX
            console.log('Redirecting to payment with:', {
                pump_id: selectedPumpId,
                fuel_type: selectedFuelType,
                quantity: quantity
            });
            
            // Add a small delay for better UX
            setTimeout(() => {
                window.location.href = `payment.php?pump_id=${selectedPumpId}&fuel_type=${encodeURIComponent(selectedFuelType)}&quantity=${quantity}`;
            }, 1000);
        }
        
        // Initialize with event listeners
        document.addEventListener('DOMContentLoaded', function() {
            console.log('Dashboard initialized');
            
            // Add click handlers to pump cards
            document.querySelectorAll('.pump-card').forEach(card => {
                card.addEventListener('click', function(e) {
                    e.stopPropagation();
                    const pumpId = this.getAttribute('data-pump-id');
                    const fuelType = this.getAttribute('data-fuel-type');
                    selectPump(pumpId, fuelType, this);
                });
            });
            
            // Add click handlers to select buttons
            document.querySelectorAll('.select-btn').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    e.preventDefault();
                    
                    const pumpId = this.getAttribute('data-pump-id');
                    const fuelType = this.getAttribute('data-fuel-type');
                    const pumpNumber = this.getAttribute('data-pump-number');
                    const pumpCard = this.closest('.pump-card');
                    
                    console.log('Button clicked:', pumpId, fuelType);
                    selectPump(pumpId, fuelType, pumpCard);
                });
            });
            
            // Add glow effect to welcome box periodically
            setInterval(() => {
                const welcomeBox = document.querySelector('.welcome-box');
                if (welcomeBox) {
                    welcomeBox.classList.toggle('glow');
                }
            }, 3000);
            
            // Error handling
            window.addEventListener('error', function(e) {
                console.error('Global error:', e.message, 'at', e.filename, e.lineno);
                const loadingOverlay = document.getElementById('loadingOverlay');
                if (loadingOverlay) loadingOverlay.style.display = 'none';
            });
        });
    </script>
</body>
</html>