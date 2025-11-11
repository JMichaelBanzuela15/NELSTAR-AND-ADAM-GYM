<?php

session_start();
if (!isset($_SESSION['user_id'])) {
  header('Location: login.php');
  exit();
} elseif ($_SESSION['role'] !== 'user') {
  if ($_SESSION['role'] == 'admin') {
    header('Location: dashboard.php');
  } else {
    header('Location: logout.php');
  }
} elseif ($_SESSION['status'] !== 'approved') { // Add this check
  header('Location: pending.php');
  exit();
}

// Add this PHP code near the top of the file, after session_start()
require 'db.php'; // Make sure this points to your database connection file

// Add this before the HTML section that shows the progress bar
try {
  $stmt = $conn->prepare("
        SELECT 
            COALESCE(SUM(CASE WHEN DATE(completed_at) = CURRENT_DATE THEN calories_burned ELSE 0 END), 0) as today_calories,
            COALESCE(SUM(calories_burned), 0) as total_calories
        FROM completed_exercises 
        WHERE user_id = ?
    ");
  $stmt->execute([$_SESSION['user_id']]);
  $calorieData = $stmt->fetch(PDO::FETCH_ASSOC);

  $todayCalories = $calorieData['today_calories'];
  $totalCalories = $calorieData['total_calories'];
} catch (PDOException $e) {
  $todayCalories = 0;
  $totalCalories = 0;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Nelstar and Adam Fitness Gym</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: Arial, sans-serif;
    }

    header {
      background: linear-gradient(rgba(0, 0, 0, 0.7), rgba(0, 0, 0, 0.7)),
        url("nelstar.jpg");
      background-size: cover;
      background-position: center;
      height: 100vh;
      color: white;
      text-align: center;
      padding-top: 200px;
    }

    nav {
      position: fixed;
      width: 100%;
      padding: 20px;
      background-color: rgba(0, 0, 0, 0.8);
    }

    nav .nav-links {
      display: flex;
      align-items: center;
    }

    .notification-bell {
      position: relative;
      cursor: pointer;
      margin-left: 15px;
      color: white;
    }

    .notification-dot {
      position: absolute;
      top: -5px;
      right: -5px;
      width: 10px;
      height: 10px;
      background-color: red;
      border-radius: 50%;
      display: none;
    }

    .notifications-dropdown {
      display: none;
      position: absolute;
      top: 100%;
      right: 0;
      background-color: white;
      min-width: 250px;
      box-shadow: 0 2px 5px rgba(0, 0, 0, 0.2);
      border-radius: 4px;
      z-index: 1000;
      max-height: 400px;
      overflow-y: auto;
    }

    .notification-item {
      padding: 15px;
      border-bottom: 1px solid #eee;
      color: #333;
      font-family: Arial, sans-serif;
      cursor: pointer;
      transition: background-color 0.2s;
    }

    .notification-item:hover {
      background-color: #f8f9fa;
    }

    .notification-item .note-content {
      margin: 8px 0;
      line-height: 1.6;
      white-space: pre-line;
    }

    .note-content .list-item {
      display: flex;
      margin: 4px 0;
      padding: 4px 0;
    }

    .note-content .list-number {
      min-width: 24px;
      color: #007bff;
      font-weight: bold;
    }

    .note-content .list-text {
      flex: 1;
    }

    .notification-item:last-child {
      border-bottom: none;
    }

    .notification-time {
      font-size: 0.8em;
      color: #666;
      margin-top: 5px;
    }

    .nav-right {
      margin-left: auto;
      display: flex;
      align-items: center;
      gap: 15px;
    }

    .nav-right a,
    .nav-right .notification-bell {
      color: white;
      text-decoration: none;
      display: flex;
      align-items: center;
      gap: 5px;
    }

    .nav-right .notification-bell {
      padding: 5px;
    }

    .dropdown {
      position: relative;
      display: inline-block;
    }

    .dropdown-content {
      display: none;
      position: absolute;
      background-color: #f9f9f9;
      min-width: 160px;
      box-shadow: 0px 8px 16px 0px rgba(0, 0, 0, 0.2);
      z-index: 1;
      border-radius: 4px;
      margin-top: 5px;
    }

    .dropdown-content a {
      color: black;
      padding: 12px 16px;
      text-decoration: none;
      display: block;
      text-align: left;
    }

    .dropdown-content a:hover {
      background-color: #f1f1f1;
      border-radius: 4px;
    }

    .dropdown:hover .dropdown-content {
      display: block;
    }

    .section-header {
      text-align: center;
      padding: 40px 0;
      background-color: #333;
      color: white;
      margin-bottom: 30px;
      border-radius: 8px;
    }

    .section-header h2 {
      margin: 0;
      font-size: 2em;
    }

    .profile-link {
      display: flex;
      align-items: center;
      gap: 5px;
      color: white;
      text-decoration: none;
    }

    .profile-icon {
      font-size: 20px;
    }

    nav a {
      color: white;
      text-decoration: none;
      margin: 0 20px;
      font-weight: bold;
    }

    .logout-btn {
      background-color: transparent;
      border: 2px solid #ff4d4d;
      color: #ff4d4d;
      padding: 8px 20px;
      border-radius: 25px;
      font-weight: bold;
      transition: all 0.3s ease;
    }

    .logout-btn:hover {
      background-color: #ff4d4d;
      color: white;
    }

    .hero-text h1 {
      font-size: 4em;
      margin-bottom: 20px;
    }

    .cta-button {
      display: inline-block;
      padding: 15px 30px;
      background-color: #ff4d4d;
      color: white;
      text-decoration: none;
      border-radius: 5px;
      margin-top: 20px;
      transition: background-color 0.3s;
    }

    .cta-button:hover {
      background-color: #ff3333;
    }

    .features {
      padding: 80px 20px;
      text-align: center;
      background-color: #f5f5f5;
    }

    .feature-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
      gap: 30px;
      padding: 20px;
    }

    .feature-card {
      background-color: white;
      border-radius: 15px;
      border: 1px solid #e1e1e1;
      box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
      padding: 20px;
      height: 100%;
    }

    .feature-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
    }

    footer {
      background-color: #333;
      color: white;
      text-align: center;
      padding: 20px;
    }

    .nav-left a,
    .nav-right a {
      color: white;
      text-decoration: none;
      margin: 0 20px;
      font-weight: bold;
    }

    .nav-right {
      display: flex;
      align-items: center;
    }

    .profile-circle {
      width: 35px;
      height: 35px;
      background-color: #ff4d4d;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      margin-right: 20px;
      transition: background-color 0.3s;
    }

    .profile-circle:hover {
      background-color: #ff3333;
    }

    .profile-icon {
      color: white;
      font-size: 18px;
    }

    /* Responsive styles */
    @media screen and (max-width: 768px) {
      nav {
        padding: 10px;
      }

      .nav-left {
        display: none;
        width: 100%;
        position: absolute;
        top: 60px;
        left: 0;
        background-color: rgba(0, 0, 0, 0.9);
        padding: 20px 0;
        text-align: center;
      }

      .nav-left.active {
        display: block;
      }

      .nav-left a {
        display: block;
        margin: 15px 0;
      }

      .menu-toggle {
        display: block;
        color: white;
        font-size: 24px;
        cursor: pointer;
      }

      .nav-right {
        margin-left: auto;
      }
    }

    .menu-toggle {
      display: none;
    }


    body {
      background-color: var(--bg-color);
      color: var(--text-color);
      transition: all 0.3s ease;
    }

    .feature-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 20px;
      padding: 20px;
      width: 100%;
      max-width: 1200px;
      margin: 0 auto;
    }

    .feature-card {
      background-color: var(--card-bg);
      width: 100%;
      min-width: 0;
      display: flex;
      flex-direction: column;
      align-items: center;
      padding: 15px;
      border-radius: 8px;
      box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    }

    @media (max-width: 768px) {
      .feature-grid {
        grid-template-columns: repeat(3, 1fr);
        gap: 10px;
        padding: 10px;
      }

      .feature-card {
        padding: 10px;
      }
    }

    .features,
    #exercises,
    #profile {
      background-color: var(--feature-bg);
    }

    nav {
      background-color: var(--nav-bg);
    }

    .theme-toggle {
      background: none;
      border: none;
      color: white;
      cursor: pointer;
      font-size: 20px;
      padding: 5px 10px;
      margin-right: 15px;
    }

    .timer-container {
      margin: 15px 0;
      padding: 10px;
      background-color: #f8f8f8;
      border-radius: 5px;
    }

    .timer-display {
      font-size: 24px;
      font-weight: bold;
      color: #333;
      margin: 10px 0;
    }

    .timer-controls {
      display: flex;
      justify-content: center;
      gap: 10px;
    }

    .timer-button {
      padding: 5px 15px;
      border: none;
      border-radius: 5px;
      cursor: pointer;
      font-weight: bold;
      transition: background-color 0.3s;
    }

    .start-btn {
      background-color: #4CAF50;
      color: white;
    }

    .pause-btn {
      background-color: #ff9800;
      color: white;
    }

    .reset-btn {
      background-color: #f44336;
      color: white;
    }

    .meal-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
      gap: 30px;
      padding: 30px;
      max-width: 1600px;
      margin: 0 auto;
    }

    .meal-card {
      background: white;
      border-radius: 10px;
      box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
      padding: 20px;
      display: flex;
      flex-direction: column;
      height: 650px;
      gap: 20px;
    }

    .meal-gallery {
      flex: 0 0 280px;
      position: relative;
      border-radius: 8px;
      overflow: hidden;
      box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
      background: #f8f9fa;
    }

    .gallery-container {
      position: absolute;
      inset: 0;
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .gallery-wrapper {
      width: 100%;
      height: 100%;
      padding: 25px;
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .gallery-image {
      display: none;
      width: 100%;
      height: 100%;
      object-fit: contain;
      opacity: 0;
      transition: opacity 0.3s ease;
      border-radius: 4px;
    }

    .gallery-image[style*="display: block"] {
      display: block !important;
      opacity: 1;
    }

    .gallery-nav {
      position: absolute;
      top: 50%;
      transform: translateY(-50%);
      background: rgba(0, 0, 0, 0.6);
      color: white;
      border: none;
      padding: 12px 16px;
      cursor: pointer;
      z-index: 10;
      font-size: 18px;
      border-radius: 4px;
      transition: all 0.3s ease;
    }

    .gallery-nav:hover {
      background: rgba(0, 0, 0, 0.8);
    }

    .gallery-nav.prev {
      left: 15px;
    }

    .gallery-nav.next {
      right: 15px;
    }

    .meal-details {
      flex: 1;
      overflow-y: auto;
      padding: 20px;
      background: #f8f9fa;
      border-radius: 8px;
    }

    .meal-option {
      margin-bottom: 15px;
      padding: 15px;
      background: white;
      border-radius: 8px;
      border: 1px solid #eee;
    }

    .meal-option h5 {
      color: #e67e22;
      margin-bottom: 10px;
      font-size: 1.1em;
    }

    .ingredients-list {
      list-style: none;
      padding-left: 10px;
      margin: 0;
    }

    .ingredients-list li {
      margin-bottom: 8px;
      color: #2c3e50;
      font-size: 0.95em;
    }

    /* Make feature cards consistent size */
    .feature-card {
      padding: 30px;
      background-color: white;
      border-radius: 10px;
      box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
      transition: transform 0.3s ease, box-shadow 0.3s ease;
      height: 100%;
      display: flex;
      flex-direction: column;
    }

    .feature-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
    }

    .feature-card h3 {
      margin-bottom: 20px;
      color: #333;
      font-size: 1.5em;
    }

    .feature-card ul {
      margin-top: 20px;
      font-size: 1.1em;
      line-height: 1.6;
    }

    .feature-card li {
      margin: 10px 0;
      color: #444;
    }

    #food .feature-grid {
      gap: 40px;
      padding: 0 20px;
    }

    .personal-info {
      background: white;
      padding: 20px;
      border-radius: 8px;
      box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
      margin-bottom: 20px;
    }

    .info-fields {
      display: grid;
      gap: 15px;
      max-width: 500px;
      margin: 0 auto;
    }

    .form-group {
      display: flex;
      flex-direction: column;
      gap: 5px;
    }

    .form-group label {
      font-weight: bold;
      color: #333;
    }

    .form-group input,
    .form-group select,
    .form-group textarea {
      padding: 8px;
      border: 1px solid #ddd;
      border-radius: 4px;
      font-size: 14px;
      background-color: white;
    }

    .form-group input[disabled],
    .form-group select[disabled],
    .form-group textarea[disabled] {
      background-color: #f5f5f5;
    }

    .form-group input:not([disabled]),
    .form-group select:not([disabled]),
    .form-group textarea:not([disabled]) {
      border-color: #007bff;
    }

    .form-group textarea {
      resize: vertical;
      min-height: 80px;
    }

    #editProfileBtn {
      background-color: #007bff;
      color: white;
      border: none;
      padding: 10px 20px;
      border-radius: 4px;
      cursor: pointer;
      transition: background-color 0.3s;
    }

    #editProfileBtn:hover {
      background-color: #0056b3;
    }

    #editProfileBtn.saving {
      background-color: #28a745;
    }

    .progress-container {
      width: 100%;
      max-width: 600px;
      margin: 20px auto;
      padding: 20px;
      box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
      border-radius: 8px;
    }

    .progress-wrapper {
      background-color: #f0f0f0;
      border-radius: 20px;
      height: 20px;
      overflow: hidden;
      margin: 10px 0;
    }

    .progress-bar {
      height: 100%;
      width: 0;
      background: linear-gradient(90deg, #4CAF50, #8BC34A);
      transition: width 0.5s ease-in-out;
    }

    .level-badge {
      display: inline-block;
      padding: 5px 15px;
      border-radius: 15px;
      color: white;
      font-weight: bold;
      margin-right: 10px;
    }

    .level-badge.beginner {
      background-color: #4CAF50;
    }

    .level-badge.intermediate {
      background-color: #2196F3;
    }

    .level-badge.advanced {
      background-color: #9C27B0;
    }

    .progress-text {
      color: #666;
      font-size: 14px;
    }

    .progress-header {
      display: flex;
      align-items: center;
      margin-bottom: 10px;
    }

    .feature-card {
      transition: all 0.3s ease;
      border: 2px solid transparent;
    }

    .feature-card:hover {
      transform: translateY(-10px);
      box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
      border-color: red;
      background: linear-gradient(to bottom right, #ffffff, #f0f8ff);
    }

    .feature-card:hover h3 {
      color: red;
    }

    .feature-card:hover p {
      color: red;
    }

    .gallery-container {
      position: relative;
      width: 100%;
      overflow: hidden;
      margin: 20px 0;
    }

    .gallery-wrapper {
      width: 100%;
    }

    .gallery-image {
      width: 100%;
      height: 250px;
      object-fit: cover;
      border-radius: 8px;
      display: none;
    }

    .gallery-nav {
      position: absolute;
      top: 50%;
      transform: translateY(-50%);
      background: rgba(0, 0, 0, 0.6);
      color: white;
      border: none;
      padding: 15px 20px;
      cursor: pointer;
      z-index: 10;
      font-size: 20px;
      border-radius: 5px;
      transition: all 0.3s ease;
    }

    .gallery-nav:hover {
      background: rgba(0, 0, 0, 0.8);
    }

    .gallery-nav.prev {
      left: 15px;
    }

    .gallery-nav.next {
      right: 15px;
    }

    /* Add these styles for exercise cards and images */
    .feature-card {
      background: white;
      border-radius: 10px;
      box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
      padding: 20px;
      margin: 15px;
      transition: transform 0.3s ease;
      width: 300px;
      display: inline-block;
      vertical-align: top;
    }

    .feature-card img {
      width: 100%;
      height: 250px;
      /* Fixed height for consistency */
      object-fit: contain;
      /* Maintains aspect ratio without cropping */
      border-radius: 5px;
      margin: 15px 0;
      background-color: #f5f5f5;
      /* Light background for GIFs */
      transition: filter 0.3s ease;
    }

    /* New styles for unassigned exercises */
    .feature-card.unassigned img {
      filter: grayscale(100%) blur(5px);
      opacity: 0.5;
      /* Freeze GIF animations for unassigned exercises */
      animation: none !important;
    }

    .feature-card.unassigned {
      position: relative;
      pointer-events: none; /* Disable clicks on unassigned cards */
    }

    .feature-card.unassigned::after {
      content: "Not Assigned";
      position: absolute;
      top: 50%;
      left: 50%;
      transform: translate(-50%, -50%);
      background-color: rgba(0, 0, 0, 0.7);
      color: white;
      padding: 8px 16px;
      border-radius: 4px;
      font-weight: bold;
      pointer-events: none;
      z-index: 2;
    }

    /* Add this to override the pointer-events for the modal close button */
    .close {
      pointer-events: auto;
    }

    .feature-card h3 {
      color: #333;
      margin-bottom: 15px;
      font-size: 1.2em;
    }

    .feature-grid {
      display: flex;
      flex-wrap: wrap;
      justify-content: center;
      gap: 20px;
      padding: 20px;
    }

    .add-to-profile {
      background-color: #007bff;
      color: white;
      border: none;
      padding: 8px 16px;
      border-radius: 4px;
      cursor: pointer;
      transition: background-color 0.3s;
    }

    .add-to-profile:hover {
      background-color: #0056b3;
    }

    .help-btn {
      position: fixed;
      right: 20px;
      bottom: 20px;
      width: 40px;
      height: 40px;
      background-color: #007bff;
      color: white;
      border: none;
      border-radius: 50%;
      font-size: 20px;
      cursor: pointer;
      display: flex;
      align-items: center;
      justify-content: center;
      box-shadow: 0 2px 5px rgba(0, 0, 0, 0.2);
      z-index: 1000;
    }

    .help-btn:hover {
      background-color: #0056b3;
    }

    .help-tooltip {
      display: none;
      position: fixed;
      right: 70px;
      bottom: 20px;
      width: 300px;
      padding: 15px;
      background-color: white;
      border-radius: 8px;
      box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
      z-index: 1000;
    }

    .help-tooltip.show {
      display: block;
    }

    /* Mobile menu styles */
    .mobile-menu {
      display: none;
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background-color: rgba(0, 0, 0, 0.95);
      z-index: 1000;
      padding-top: 60px;
    }

    .mobile-menu.active {
      display: block;
    }

    .mobile-menu a {
      display: block;
      color: white;
      text-decoration: none;
      padding: 15px 20px;
      font-size: 18px;
      text-align: center;
      border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    }

    .mobile-menu a:hover {
      background-color: rgba(255, 255, 255, 0.1);
    }

    .burger-menu {
      display: none;
      cursor: pointer;
      padding: 10px;
      z-index: 1001;
    }

    .burger-menu div {
      width: 25px;
      height: 3px;
      background-color: white;
      margin: 5px 0;
      transition: all 0.3s ease;
    }

    .burger-menu.active .line1 {
      transform: rotate(-45deg) translate(-5px, 6px);
    }

    .burger-menu.active .line2 {
      opacity: 0;
    }

    .burger-menu.active .line3 {
      transform: rotate(45deg) translate(-5px, -6px);
    }

    @media screen and (max-width: 768px) {
      .burger-menu {
        display: block;
      }

      nav .nav-links {
        display: none;
      }

      .feature-grid {
        grid-template-columns: 1fr;
      }

      .feature-card {
        margin: 10px;
      }

      header .hero-text h1 {
        font-size: 2.5em;
      }

      .meal-grid {
        grid-template-columns: 1fr;
      }

      .help-tooltip {
        width: 80%;
        right: 10%;
        left: 10%;
        bottom: 80px;
      }
    }

    /* UI Improvements */
    .feature-card {
      transition: transform 0.3s ease, box-shadow 0.3s ease;
      border-radius: 12px;
      overflow: hidden;
      box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    }

    .feature-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 8px 15px rgba(0, 0, 0, 0.2);
    }

    .add-to-profile {
      background-color: #007bff;
      color: white;
      border: none;
      padding: 10px 20px;
      border-radius: 25px;
      font-weight: bold;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      transition: all 0.3s ease;
    }

    .add-to-profile:hover {
      background-color: #0056b3;
      transform: scale(1.05);
    }

    nav {
      backdrop-filter: blur(10px);
      background-color: rgba(0, 0, 0, 0.8);
    }

    .nav-links {
      display: flex;
      gap: 20px;
    }

    .calorie-container {
      margin-top: 15px;
      text-align: center;
    }

    .calories-text {
      font-size: 1.1em;
    }

    .total-calories {
      font-weight: bold;
    }

    /*MODAL*/
    .modal {
      display: none;
      position: fixed;
      z-index: 999;
      padding: 40px;
      left: 0;
      top: 0;
      width: 100%;
      height: 100%;
      overflow: auto;
      background-color: rgba(0, 0, 0, 0.8);
    }

    .modal-content {
      background-color: white;
      margin: auto;
      padding: 20px;
      border-radius: 10px;
      width: 80%;
      max-width: 600px;
    }

    .close {
      color: white;
      position: absolute;
      top: 30px;
      right: 40px;
      font-size: 35px;
      font-weight: bold;
      cursor: pointer;
    }

    .timer-container {
      display: flex;
      justify-content: center;
      align-items: center;
      height: 150px;
      /* or use a percentage like 20% if it's inside a modal */
      width: 100%;
      background-color: #fff;
      /* match your modal background */
      flex-direction: column;
    }

    .progress-container {
      max-width: 800px;
      margin: 20px auto;
      padding: 20px;
    }

    .progress-card {
      background: white;
      border-radius: 15px;
      padding: 20px;
      box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    }

    .level-info {
      display: flex;
      align-items: center;
      gap: 10px;
      margin-bottom: 15px;
    }

    .level-badge {
      padding: 5px 15px;
      border-radius: 20px;
      color: white;
      font-weight: bold;
    }

    .level-badge.beginner {
      background-color: #4CAF50;
    }

    .level-badge.intermediate {
      background-color: #2196F3;
    }

    .level-badge.advanced {
      background-color: #9C27B0;
    }

    .points-text {
      color: #666;
      font-size: 1.1em;
    }

    .progress-bar-container {
      background-color: #f0f0f0;
      border-radius: 10px;
      height: 20px;
      overflow: hidden;
      margin: 10px 0;
    }

    .progress-bar {
      height: 100%;
      background-color: #4CAF50;
      transition: width 0.3s ease;
    }

    .calorie-info {
      margin-top: 15px;
      text-align: center;
    }

    .today-calories {
      color: #4CAF50;
      font-size: 1.2em;
      margin: 5px 0;
    }

    .total-calories {
      color: #666;
      font-size: 1.1em;
      margin: 5px 0;
    }

    .calorie-value {
      font-weight: bold;
    }

    .congratulations {
      color: #4CAF50;
      font-weight: bold;
      margin-top: 10px;
      animation: fadeIn 0.5s ease;
    }

    @keyframes fadeIn {
      from {
        opacity: 0;
      }

      to {
        opacity: 1;
      }
    }


    /* main mobile menu */
    .mobile-hamburger {
      display: none;
      position: fixed;
      top: 15px;
      left: 15px;
      z-index: 1000;
      cursor: pointer;
      background: #4CAF50;
      padding: 10px;
      border-radius: 5px;
    }

    .mobile-hamburger span {
      display: block;
      width: 25px;
      height: 3px;
      background: white;
      margin: 5px 0;
      transition: 0.3s;
    }

    .mobile-nav-menu {
      display: none;
      position: fixed;
      top: 0;
      left: -100%;
      width: 250px;
      height: 100vh;
      background: #333;
      z-index: 999;
      padding-top: 60px;
      transition: 0.3s;
    }

    .mobile-nav-menu a {
      display: block;
      color: white;
      text-decoration: none;
      padding: 15px 25px;
      border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    }

    .mobile-nav-menu a:hover {
      background: rgba(255, 255, 255, 0.1);
    }

    @media (max-width: 768px) {
      .mobile-hamburger {
        display: block;
      }

      .mobile-nav-menu.active {
        left: 0;
        display: block;
      }

      /* Hamburger animation */
      .mobile-hamburger.active span:nth-child(1) {
        transform: rotate(45deg) translate(5px, 5px);
      }

      .mobile-hamburger.active span:nth-child(2) {
        opacity: 0;
      }

      .mobile-hamburger.active span:nth-child(3) {
        transform: rotate(-45deg) translate(7px, -7px);
      }
    }

    .meal-suggestions-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
      gap: 20px;
      padding: 20px 0;
    }

    .meal-card {
      background: white;
      border-radius: 8px;
      overflow: hidden;
      box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
      transition: transform 0.2s;
    }

    .meal-card:hover {
      transform: translateY(-5px);
    }

    .meal-image {
      position: relative;
      height: 200px;
    }

    .meal-image img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }

    .admin-badge {
      position: absolute;
      top: 10px;
      right: 10px;
      background: #4CAF50;
      color: white;
      padding: 5px 10px;
      border-radius: 20px;
      font-size: 12px;
    }

    .meal-info {
      padding: 15px;
    }

    .meal-info h3 {
      margin: 0 0 10px 0;
      color: #333;
    }

    .workout-type {
      display: inline-block;
      background: #f0f0f0;
      padding: 5px 10px;
      border-radius: 15px;
      font-size: 12px;
      color: #666;
      margin-top: 10px;
    }

    .meals-section {
      padding: 40px 20px;
      background: #f8f9fa;
      margin: 20px 0;
    }

    .meals-section h2 {
      text-align: center;
      color: #333;
      margin-bottom: 30px;
    }

    .meal-type {
      max-width: 1200px;
      margin: 0 auto 40px;
    }

    .meal-type h3 {
      color: #4CAF50;
      text-align: center;
      margin-bottom: 20px;
      font-size: 1.5em;
    }

    .meal-gallery-container {
      position: relative;
      display: flex;
      align-items: center;
      gap: 10px;
    }

    .meal-gallery {
      display: flex;
      overflow-x: hidden;
      scroll-behavior: smooth;
      gap: 20px;
      padding: 20px 0;
    }

    .meal-card {
      min-width: 300px;
      background: white;
      border-radius: 10px;
      box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
      overflow: hidden;
      flex-shrink: 0;
      transition: transform 0.3s ease;
    }

    .meal-card:hover {
      transform: translateY(-5px);
    }

    .meal-image {
      position: relative;
      height: 200px;
    }

    .meal-image img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }

    .admin-badge {
      position: absolute;
      top: 10px;
      right: 10px;
      background: #4CAF50;
      color: white;
      padding: 5px 15px;
      border-radius: 20px;
      font-size: 12px;
      box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
    }

    .meal-content {
      padding: 20px;
    }

    .meal-content h4 {
      color: #333;
      margin: 0 0 15px 0;
      font-size: 1.2em;
    }

    .meal-ingredients {
      background: #f8f9fa;
      padding: 15px;
      border-radius: 8px;
    }

    .meal-ingredients h5 {
      color: #4CAF50;
      margin: 0 0 10px 0;
    }

    .meal-ingredients p {
      color: #666;
      font-size: 0.9em;
      line-height: 1.6;
      margin: 0;
      white-space: pre-line;
    }

    .nav-btn {
      background: #4CAF50;
      color: white;
      border: none;
      width: 40px;
      height: 40px;
      border-radius: 50%;
      cursor: pointer;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.2em;
      transition: all 0.3s ease;
      z-index: 2;
    }

    .nav-btn:hover {
      background: #45a049;
      transform: scale(1.1);
    }

    @media (max-width: 768px) {
      .meal-card {
        min-width: 260px;
      }

      .meal-image {
        height: 180px;
      }
    }
  </style>
</head>

<body>
  <nav>
    <div style="display: flex; justify-content: space-between; align-items: center; padding: 0 20px;">
      <div class="nav-links">
        <a href="#home">Home</a>
        <div class="dropdown">
          <a href="#exercises">Exercises</a>
          <div class="dropdown-content">
            <a href="#body-building">Body Building</a>
            <a href="#weight-reducing">Weight Reducing</a>
          </div>
        </div>
        <a href="#food">Meals</a>
        <a href="#contact">Contact</a>
      </div>
      <div class="nav-right">
        <?php if (isset($_SESSION['user_id'])): ?>
          <div class="notification-bell" onclick="toggleNotifications()">
            <i class="fas fa-bell" style="font-size: 1.2em;"></i>
            <span class="notification-dot"></span>
            <div class="notifications-dropdown" id="notificationsDropdown"></div>
          </div>
          <a href="#profile" class="profile-btn">Profile</a>
          <a href="logout.php" class="logout-btn">Logout</a>
        <?php endif; ?>
      </div>
    </div>
    </div>
  </nav>

  <div class="hamburger" onclick="toggleSidebar(this)">
    <span></span>
    <span></span>
    <span></span>
  </div>

  <!-- Add this right after your opening <body> tag -->
  <div class="mobile-hamburger" onclick="toggleMobileMenu()">
    <span></span>
    <span></span>
    <span></span>
  </div>

  <!-- Add this right after your existing nav -->
  <div class="mobile-nav-menu">
    <a href="#home">Home</a>
    <a href="#exercises">Exercises</a>
    <a href="#food">Meals</a>
    <a href="#contact">Contact</a>
    <?php if (isset($_SESSION['user_id'])): ?>
      <a href="#profile">Profile</a>
      <a href="logout.php">Logout</a>
    <?php endif; ?>
  </div>

  <header id="home">
    <div class="hero-text">
      <h1>Nelstar and Adam Fitness Gym</h1>
      <p>Transform Your Body, Transform Your Life</p>
      <a href="#contact" class="cta-button">Join Now</a>
    </div>
  </header>

  <section class="features" id="features">
    <h2>Why Choose Us?</h2>
    <div class="feature-grid">
      <div class="feature-card">
        <h3>Modern Equipment</h3>
        <p>We take your fitness journey to the next level with state-of-the-art, modern equipment designed for all
          fitness levels. Whether you're a beginner or a seasoned athlete, our cutting-edge machines ensure a safe,
          efficient, and results-driven workout experience.</p>
      </div>
      <div class="feature-card">
        <h3>Expert Trainers</h3>
        <p>Our certified trainers are dedicated to helping you achieve your fitness goals. With years of experience and
          expertise in strength training, weight loss, and personalized workouts, they provide professional guidance
          tailored to your needs.</p>
      </div>
      <div class="feature-card">
        <h3>Flexible Hours</h3>
        <p>We understand that life is busy, so we offer flexible hours to fit your routine. Whether you're an early
          riser or prefer late-night workouts, our gym is open at convenient times to accommodate your lifestyle.</p>
      </div>
    </div>
  </section>
  <style>
    .feature-card {
      transition: all 0.3s ease;
      border: 2px solid transparent;
    }

    .feature-card:hover {
      transform: translateY(-10px);
      box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
      border-color: red;
      background: linear-gradient(to bottom right, #ffffff, #f0f8ff);
    }

    .feature-card:hover h3 {
      color: red;
    }

    .feature-card:hover p {
      color: red;
    }
  </style>


  <section id="classes" style="padding: 80px 20px; text-align: center;">
    <h2>Programs</h2>
    <div class="classes-container" style="display: flex; justify-content: center; gap: 30px; margin-top: 40px;">
      <div class="class-card" onclick="showExercises('body-building')"
        style="cursor: pointer; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); width: 300px;">
        <h3 style="color: #007bff;">Body Building</h3>
        <p>Our bodybuilding section is designed for those who are serious about strength and muscle growth.</p>
      </div>
      <div class="class-card" onclick="showExercises('weight-reducing')"
        style="cursor: pointer; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); width: 300px;">
        <h3 style="color: #007bff;">Weight Loss</h3>
        <p>The perfect environment for effective weight loss with a combination of cardio machines, strength training,
          and functional workouts.</p>
      </div>
    </div>

    <!-- Exercise Display Sections -->
    <div id="body-building-section" style="display: none; margin-top: 40px;">
      <h2>Body Building Exercises</h2>
      <div id="body-building-exercises" class="feature-grid"></div>
    </div>

    <div id="weight-reducing-section" style="display: none; margin-top: 40px;">
      <h2>Weight Reducing Exercises</h2>
      <div id="weight-reducing-exercises" class="feature-grid"></div>
    </div>
  </section>

  <!-- Exercise Demonstrations Section -->
  <section id="exercises">
    <div id="body-building" class="exercise-week"
      style="padding: 80px 20px; text-align: center; background-color: #f5f5f5">
      <div class="section-header">
        <h2>Exercises for Body Building</h2>
      </div>
      <h2>Chest Workout</h2>
      <div class="feature-grid">
        <div class="feature-card" onclick="openModal(this)">
          <h3>Bench Press</h3>
          <img src="gifs/incline press.gif" alt="Bench press demonstration"
            style="width: 100%; border-radius: 5px; margin: 15px 0; height: 230px;">
          <p>For Beginner: <span style="color: blue;">8 reps & 1-2 sets</span></p>
          <p>For Intermediate: <span style="color: blue;">10-12 reps & 2-3 sets</span></p>

          <!-- Timer Component -->
          <div class="timer-container">
            <div class="timer-display" id="timer-bench-press">00:00</div>
            <div class="timer-controls">
              <button class="timer-button start-btn" onclick="startTimer('bench-press', 30)">Start</button>
              <button class="timer-button reset-btn" onclick="resetTimer('bench-press')">Reset</button>
            </div>
          </div>
          <button class="add-to-profile" style="margin-top: 10px;">Perform</button>
        </div>
        <div class="feature-card" onclick="openModal(this)">
          <h3>Incline Bench Press</h3>
          <img src="gifs/ibench.gif" alt="Squat demonstration"
            style="width: 100%; border-radius: 5px; margin: 15px 0; height: 250px; ">
          <p>For Beginner: <span style="color: blue;">8 reps & 2 sets</span></p>
          <p>For Intermediate: <span style="color: blue;">12 reps & 3 sets</span></p>
          <!-- Timer Component -->
          <div class="timer-container">
            <div class="timer-display" id="timer-ibench">00:00</div>
            <div class="timer-controls">
              <button class="timer-button start-btn" onclick="startTimer('ibench', 30)">Start</button>
              <button class="timer-button reset-btn" onclick="resetTimer('ibench')">Reset</button>
            </div>
          </div>
          <button class="add-to-profile" style="margin-top: 10px;">Perform</button>
        </div>
        <div class="feature-card" onclick="openModal(this)">
          <h3>Decline Bench Press</h3>
          <img src="gifs/dbench.gif" alt="Squat demonstration"
            style="width: 100%; border-radius: 5px; margin: 15px 0; height: 250px; ">
          <p>For Beginner: <span style="color: blue;">8 reps & 2 sets</span></p>
          <p>For Intermediate: <span style="color: blue;">12 reps & 3 sets</span></p>
          <!-- Timer Component -->
          <div class="timer-container">
            <div class="timer-display" id="timer-dbench">00:00</div>
            <div class="timer-controls">
              <button class="timer-button start-btn" onclick="startTimer('dbench', 30)">Start</button>
              <button class="timer-button reset-btn" onclick="resetTimer('dbench')">Reset</button>
            </div>
          </div>
          <button class="add-to-profile" style="margin-top: 10px;">Perform</button>
        </div>
        <div class="feature-card" onclick="openModal(this)">
          <h3>DB Fly</h3>
          <img src="gifs/db fly.gif" alt="Squat demonstration" style="width: 100%; border-radius: 5px; margin: 15px 0;">
          <p>For Beginner: <span style="color: blue;">8 reps & 2 sets</span></p>
          <p>For Intermediate: <span style="color: blue;">12 reps & 3 sets</span></p>
          <!-- Timer Component -->
          <div class="timer-container">
            <div class="timer-display" id="timer-db fly">00:00</div>
            <div class="timer-controls">
              <button class="timer-button start-btn" onclick="startTimer('db fly', 30)">Start</button>
              <button class="timer-button reset-btn" onclick="resetTimer('db fly')">Reset</button>
            </div>
          </div>
          <button class="add-to-profile" style="margin-top: 10px;">Perform</button>
        </div>
        <section id="exercises">
          <div id="body-building" class="exercise-week"
            style="padding: 80px 20px; text-align: center; background-color: #f5f5f5">
            <div class="section-header">
              <h2>Exercises for Body Building</h2>
            </div>
            <h2>Biceps and Triceps</h2>
            <div class="feature-card" onclick="openModal(this)">
              <h3>Triceps Push Down</h3>
              <img src="gifs/triceps.gif" alt="Squat demonstration"
                style="width: 100%; border-radius: 5px; margin: 15px 0;">
              <p>For Beginner: <span style="color: blue;">10 reps & 1-2 sets</span></p>
              <p>For Intermediate: <span style="color: blue;">12 reps & 3 sets</span></p>
              <!-- Timer component-->
              <div class="timer-container">
                <div class="timer-display" id="timer-triceps">00:00</div>
                <div class="timer-controls">
                  <button class="timer-button start-btn" onclick="startTimer('triceps', 30)">Start</button>
                  <button class="timer-button reset-btn" onclick="resetTimer('triceps')">Reset</button>
                </div>
              </div>
              <button class="add-to-profile" style="margin-top: 10px;">Perform</button>
            </div>
            <div class="feature-card" onclick="openModal(this)">
              <h3>DB Curl</h3>
              <img src="gifs/curl.gif" alt="Squat demonstration"
                style="width: 100%; border-radius: 5px; margin: 15px 0;">
              <p>For Beginner: <span style="color: blue;">8 reps & 2 sets</span></p>
              <p>For Intermediate: <span style="color: blue;">12 reps & 3 sets</span></p>
              <!-- Timer Component -->
              <div class="timer-container">
                <div class="timer-display" id="timer-curl">00:00</div>
                <div class="timer-controls">
                  <button class="timer-button start-btn" onclick="startTimer('curl', 30)">Start</button>
                  <button class="timer-button reset-btn" onclick="resetTimer('curl')">Reset</button>
                </div>
              </div>
              <button class="add-to-profile" style="margin-top: 10px;">Perform</button>
            </div>
            <div class="feature-card" onclick="openModal(this)">
              <h3>DB Side Raise</h3>
              <img src="gifs/as raise.gif" alt="Squat demonstration"
                style="width: 100%; border-radius: 5px; margin: 15px 0;">
              <p>For Beginner: <span style="color: blue;">8 reps & 2 sets</span></p>
              <p>For Intermediate: <span style="color: blue;">12 reps & 3 sets</span></p>
              <!-- Timer Component -->
              <div class="timer-container">
                <div class="timer-display" id="timer-as raise">00:00</div>
                <div class="timer-controls">
                  <button class="timer-button start-btn" onclick="startTimer('as raise', 30)">Start</button>
                  <button class="timer-button reset-btn" onclick="resetTimer('as raise')">Reset</button>
                </div>
              </div>
              <button class="add-to-profile" style="margin-top: 10px;">Perform</button>
            </div>
            <div class="feature-card" onclick="openModal(this)">
              <h3>DB Overhead</h3>
              <img src="gifs/db overhead.gif" alt="Squat demonstration"
                style="width: 100%; border-radius: 5px; margin: 15px 0;">
              <p>For Beginner: <span style="color: blue;">8 reps & 2 sets</span></p>
              <p>For Intermediate: <span style="color: blue;">12 reps & 3 sets</span></p>
              <!-- Timer Component -->
              <div class="timer-container">
                <div class="timer-display" id="timer-db overhead">00:00</div>
                <div class="timer-controls">
                  <button class="timer-button start-btn" onclick="startTimer('db overhead', 30)">Start</button>
                  <button class="timer-button reset-btn" onclick="resetTimer('db overhead')">Reset</button>
                </div>
              </div>
              <button class="add-to-profile" style="margin-top: 10px;">Perform</button>
            </div>
            <div class="feature-card" onclick="openModal(this)">
              <h3>DB Pull over</h3>
              <img src="gifs/db pullover.gif" alt="Squat demonstration"
                style="width: 100%; border-radius: 5px; margin: 15px 0;">
              <p>For Beginner: <span style="color: blue;">8 reps & 2 sets</span></p>
              <p>For Intermediate: <span style="color: blue;">12 reps & 3 sets</span></p>
              <!-- Timer Component -->
              <div class="timer-container">
                <div class="timer-display" id="timer-db pullover">00:00</div>
                <div class="timer-controls">
                  <button class="timer-button start-btn" onclick="startTimer('db pullover', 30)">Start</button>
                  <button class="timer-button reset-btn" onclick="resetTimer('db pullover')">Reset</button>
                </div>
              </div>
              <button class="add-to-profile" style="margin-top: 10px;">Perform</button>
            </div>
            <div class="feature-card" onclick="openModal(this)">
              <h3>DB Overhead Extn</h3>
              <img src="gifs/overhead.gif" alt="Squat demonstration"
                style="width: 100%; border-radius: 5px; margin: 15px 0;">
              <p>For Beginner: <span style="color: blue;">8 reps & 2 sets</span></p>
              <p>For Intermediate: <span style="color: blue;">12 reps & 3 sets</span></p>
              <!-- Timer Component -->
              <div class="timer-container">
                <div class="timer-display" id="timer-overhead">00:00</div>
                <div class="timer-controls">
                  <button class="timer-button start-btn" onclick="startTimer('overhead', 30)">Start</button>
                  <button class="timer-button reset-btn" onclick="resetTimer('overhead')">Reset</button>
                </div>
              </div>
              <button class="add-to-profile" style="margin-top: 10px;">Perform</button>
            </div>

            <div class="feature-card" onclick="openModal(this)">
              <h3>Barbell Curl</h3>
              <img src="gifs/barbell curl.gif" alt="Squat demonstration"
                style="width: 100%; border-radius: 5px; margin: 15px 0;">
              <p>For Beginner: <span style="color: blue;">8 reps & 2 sets</span></p>
              <p>For Intermediate: <span style="color: blue;">12 reps & 3 sets</span></p>
              <!-- Timer Component -->
              <div class="timer-container">
                <div class="timer-display" id="timer-barbell curl">00:00</div>
                <div class="timer-controls">
                  <button class="timer-button start-btn" onclick="startTimer('barbell curl', 30)">Start</button>
                  <button class="timer-button reset-btn" onclick="resetTimer('barbell curl')">Reset</button>
                </div>
              </div>
              <button class="add-to-profile" style="margin-top: 10px;">Perform</button>
            </div>
            <div class="feature-card" onclick="openModal(this)">
              <h3>Preacher Curl</h3>
              <img src="gifs/bar preacher.gif" alt="Squat demonstration"
                style="width: 100%; border-radius: 5px; margin: 15px 0;">
              <p>For Beginner: <span style="color: blue;">8 reps & 2 sets</span></p>
              <p>For Intermediate: <span style="color: blue;">12 reps & 3 sets</span></p>
              <!-- Timer Component -->
              <div class="timer-container">
                <div class="timer-display" id="timer-bar preacher">00:00</div>
                <div class="timer-controls">
                  <button class="timer-button start-btn" onclick="startTimer('bar preacher', 30)">Start</button>
                  <button class="timer-button reset-btn" onclick="resetTimer('bar preacher')">Reset</button>
                </div>
              </div>
              <button class="add-to-profile" style="margin-top: 10px;">Perform</button>
            </div>
            <section id="exercises">
              <div id="body-building" class="exercise-week"
                style="padding: 80px 20px; text-align: center; background-color: #f5f5f5">
                <div class="section-header">
                  <h2>Exercises for Body Building</h2>
                </div>
                <h2>Back Workout</h2>
                <div class="feature-card" onclick="openModal(this)">
                  <h3>Upright Row</h3>
                  <img src="gifs/bup.gif" alt="Squat demonstration"
                    style="width: 100%; border-radius: 5px; margin: 15px 0;">
                  <p>For Beginner: <span style="color: blue;">8 reps & 2 sets</span></p>
                  <p>For Intermediate: <span style="color: blue;">12 reps & 3 sets</span></p>
                  <!-- Timer Component -->
                  <div class="timer-container">
                    <div class="timer-display" id="timer-bup">00:00</div>
                    <div class="timer-controls">
                      <button class="timer-button start-btn" onclick="startTimer('bup', 30)">Start</button>
                      <button class="timer-button reset-btn" onclick="resetTimer('bup')">Reset</button>
                    </div>
                  </div>
                  <button class="add-to-profile" style="margin-top: 10px;">Perform</button>
                </div>
                <div class="feature-card" onclick="openModal(this)">
                  <h3>Lat Pulldown</h3>
                  <img src="gifs/lat.gif" alt="triceps" style="width: 100%; border-radius: 5px; margin: 15px 0;">
                  <p>For Beginner: <span style="color: blue;">10 reps & 1-2 sets</span></p>
                  <p>For Intermediate: <span style="color: blue;">12 reps & 3 sets</span></p>
                  <!-- Timer component-->
                  <div class="timer-container">
                    <div class="timer-display" id="timer-lat">00:00</div>
                    <div class="timer-controls">
                      <button class="timer-button start-btn" onclick="startTimer('lat', 30)">Start</button>
                      <button class="timer-button reset-btn" onclick="resetTimer('lat')">Reset</button>
                    </div>
                  </div>
                  <button class="add-to-profile" style="margin-top: 10px;">Perform</button>
                </div>
                <div class="feature-card" onclick="openModal(this)">
                  <h3>Behind back shrugs</h3>
                  <img src="gifs/shrugs.gif" alt="Squat demonstration"
                    style="width: 100%; border-radius: 5px; margin: 15px 0;">
                  <p>For Beginner: <span style="color: blue;">8 reps & 2 sets</span></p>
                  <p>For Intermediate: <span style="color: blue;">12 reps & 3 sets</span></p>
                  <!-- Timer Component -->
                  <div class="timer-container">
                    <div class="timer-display" id="timer-shrugs">00:00</div>
                    <div class="timer-controls">
                      <button class="timer-button start-btn" onclick="startTimer('shrugs', 30)">Start</button>
                      <button class="timer-button reset-btn" onclick="resetTimer('shrurgs')">Reset</button>
                    </div>
                  </div>
                  <button class="add-to-profile" style="margin-top: 10px;">Perform</button>
                </div>
                <div class="feature-card" onclick="openModal(this)">
                  <h3>Wrist Curl</h3>
                  <img src="gifs/wcurl.gif" alt="Squat demonstration"
                    style="width: 100%; border-radius: 5px; margin: 15px 0;">
                  <p>For Beginner: <span style="color: blue;">8 reps & 2 sets</span></p>
                  <p>For Intermediate: <span style="color: blue;">12 reps & 3 sets</span></p>
                  <!-- Timer Component -->
                  <div class="timer-container">
                    <div class="timer-display" id="timer-wcurl">00:00</div>
                    <div class="timer-controls">
                      <button class="timer-button start-btn" onclick="startTimer('wcurl', 30)">Start</button>
                      <button class="timer-button reset-btn" onclick="resetTimer('wcurl')">Reset</button>
                    </div>
                  </div>
                  <button class="add-to-profile" style="margin-top: 10px;">Perform</button>
                </div>
                <div class="feature-card" onclick="openModal(this)">
                  <h3>Back Row</h3>
                  <img src="gifs/back row.gif" alt="Squat demonstration"
                    style="width: 100%; border-radius: 5px; margin: 15px 0;">
                  <p>For Beginner: <span style="color: blue;">8 reps & 2 sets</span></p>
                  <p>For Intermediate: <span style="color: blue;">12 reps & 3 sets</span></p>
                  <!-- Timer Component -->
                  <div class="timer-container">
                    <div class="timer-display" id="timer-back row">00:00</div>
                    <div class="timer-controls">
                      <button class="timer-button start-btn" onclick="startTimer('back row', 30)">Start</button>
                      <button class="timer-button reset-btn" onclick="resetTimer('back row')">Reset</button>
                    </div>
                  </div>
                  <button class="add-to-profile" style="margin-top: 10px;">Perform</button>
                </div>
                <div class="feature-card" onclick="openModal(this)">
                  <h3>T-Bar Row</h3>
                  <img src="gifs/tbar.gif" alt="Squat demonstration"
                    style="width: 100%; border-radius: 5px; margin: 15px 0;">
                  <p>For Beginner: <span style="color: blue;">8 reps & 2 sets</span></p>
                  <p>For Intermediate: <span style="color: blue;">12 reps & 3 sets</span></p>
                  <!-- Timer Component -->
                  <div class="timer-container">
                    <div class="timer-display" id="timer-tbar">00:00</div>
                    <div class="timer-controls">
                      <button class="timer-button start-btn" onclick="startTimer('tbar', 30)">Start</button>
                      <button class="timer-button reset-btn" onclick="resetTimer('tbar')">Reset</button>
                    </div>
                  </div>
                  <button class="add-to-profile" style="margin-top: 10px;">Perform</button>
                </div> <!--last air bender of the century-->
                <div class="feature-card" onclick="openModal(this)">
                  <h3>Military Press</h3>
                  <img src="gifs/military.gif" alt="Squat demonstration"
                    style="width: 100%; border-radius: 5px; margin: 15px 0;">
                  <p>For Beginner: <span style="color: blue;">8 reps & 2 sets</span></p>
                  <p>For Intermediate: <span style="color: blue;">12 reps & 3 sets</span></p>
                  <!-- Timer Component -->
                  <div class="timer-container">
                    <div class="timer-display" id="timer-military">00:00</div>
                    <div class="timer-controls">
                      <button class="timer-button start-btn" onclick="startTimer('military', 30)">Start</button>
                      <button class="timer-button reset-btn" onclick="resetTimer('military')">Reset</button>
                    </div>
                  </div>
                  <button class="add-to-profile" style="margin-top: 10px;">Perform</button>
                </div>
                <section id="exercises">
                  <div id="body-building" class="exercise-week"
                    style="padding: 80px 20px; text-align: center; background-color: #f5f5f5">
                    <div class="section-header">
                      <h2>Exercises for Body Building</h2>
                    </div>
                    <h2>Legs Workout</h2>
                    <div class="feature-card" onclick="openModal(this)">
                      <h3>Squat</h3>
                      <img src="gifs/squat.gif" alt="Squat demonstration"
                        style="width: 100%; border-radius: 5px; margin: 15px 0; height: 250px; ">
                      <p>For Beginner: <span style="color: blue;">8 reps & 2 sets</span></p>
                      <p>For Intermediate: <span style="color: blue;">12 reps & 3 sets</span></p>
                      <!-- Timer Component -->
                      <div class="timer-container">
                        <div class="timer-display" id="timer-Squat">00:00</div>
                        <div class="timer-controls">
                          <button class="timer-button start-btn" onclick="startTimer('Squat', 30)">Start</button>
                          <button class="timer-button reset-btn" onclick="resetTimer('Squat')">Reset</button>
                        </div>
                      </div>
                      <button class="add-to-profile" style="margin-top: 10px;">Perform</button>
                    </div>
                    <div class="feature-card" onclick="openModal(this)">
                      <h3>Calf Raises</h3>
                      <img src="gifs/calf.gif" alt="Squat demonstration"
                        style="width: 100%; border-radius: 5px; margin: 15px 0;">
                      <p>For Beginner: <span style="color: blue;">8 reps & 2 sets</span></p>
                      <p>For Intermediate: <span style="color: blue;">12 reps & 3 sets</span></p>
                      <!-- Timer Component -->
                      <div class="timer-container">
                        <div class="timer-display" id="timer-calf">00:00</div>
                        <div class="timer-controls">
                          <button class="timer-button start-btn" onclick="startTimer('calf', 30)">Start</button>
                          <button class="timer-button reset-btn" onclick="resetTimer('calf')">Reset</button>
                        </div>
                      </div>
                      <button class="add-to-profile" style="margin-top: 10px;">Perform</button>
                    </div>
                    <div class="feature-card" onclick="openModal(this)">
                      <h3>Lunge</h3>
                      <img src="gifs/lunges.gif" alt="Squat demonstration"
                        style="width: 100%; border-radius: 5px; margin: 15px 0;">
                      <p>For Beginner: <span style="color: blue;">8 reps & 2 sets</span></p>
                      <p>For Intermediate: <span style="color: blue;">12 reps & 3 sets</span></p>
                      <!-- Timer Component -->
                      <div class="timer-container">
                        <div class="timer-display" id="timer-lunges">00:00</div>
                        <div class="timer-controls">
                          <button class="timer-button start-btn" onclick="startTimer('lunges', 30)">Start</button>
                          <button class="timer-button reset-btn" onclick="resetTimer('lunges')">Reset</button>
                        </div>
                      </div>
                      <button class="add-to-profile" style="margin-top: 10px;">Perform</button>
                    </div>
                    <div class="feature-card" onclick="openModal(this)">
                      <h3>Seated Leg Curl</h3>
                      <img src="gifs/seated.gif" alt="Squat demonstration"
                        style="width: 100%; border-radius: 5px; margin: 15px 0;">
                      <p>For Beginner: <span style="color: blue;">8 reps & 2 sets</span></p>
                      <p>For Intermediate: <span style="color: blue;">12 reps & 3 sets</span></p>
                      <!-- Timer Component -->
                      <div class="timer-container">
                        <div class="timer-display" id="timer-seated">00:00</div>
                        <div class="timer-controls">
                          <button class="timer-button start-btn" onclick="startTimer('seated', 30)">Start</button>
                          <button class="timer-button reset-btn" onclick="resetTimer('seated')">Reset</button>
                        </div>
                      </div>
                      <button class="add-to-profile" style="margin-top: 10px;">Perform</button>
                    </div>
                    <div class="feature-card" onclick="openModal(this)">
                      <h3>Leg Press</h3>
                      <img src="gifs/legpress.gif" alt="Squat demonstration"
                        style="width: 100%; border-radius: 5px; margin: 15px 0;">
                      <p>For Beginner: <span style="color: blue;">8 reps & 2 sets</span></p>
                      <p>For Intermediate: <span style="color: blue;">12 reps & 3 sets</span></p>
                      <!-- Timer Component -->
                      <div class="timer-container">
                        <div class="timer-display" id="timer-legpress">00:00</div>
                        <div class="timer-controls">
                          <button class="timer-button start-btn" onclick="startTimer('legpress', 30)">Start</button>
                          <button class="timer-button reset-btn" onclick="resetTimer('legpress')">Reset</button>
                        </div>
                      </div>
                      <button class="add-to-profile" style="margin-top: 10px;">Perform</button>
                    </div>
                    <div class="feature-card" onclick="openModal(this)">
                      <h3>Lying Leg Curl</h3>
                      <img src="gifs/lying.gif" alt="Back row demonstration"
                        style="width: 100%; border-radius: 5px; margin: 15px 0;">
                      <p>For Beginner: <span style="color: blue;">8 reps & 2 sets</span></p>
                      <p>For Intermediate: <span style="color: blue;">12 reps & 3 sets</span></p>
                      <!-- Timer Component -->
                      <div class="timer-container">
                        <div class="timer-display" id="timer-lying">00:00</div>
                        <div class="timer-controls">
                          <button class="timer-button start-btn" onclick="startTimer('lying', 30)">Start</button>
                          <button class="timer-button reset-btn" onclick="resetTimer('lying')">Reset</button>
                        </div>
                      </div>
                      <button class="add-to-profile" style="margin-top: 10px;">Perform</button>
                    </div>
                    <div class="feature-card" onclick="openModal(this)">
                      <h3>Crunch</h3>
                      <img src="gifs/crunch.gif" alt="Squat demonstration"
                        style="width: 100%; border-radius: 5px; margin: 15px 0;">
                      <p>For Beginner: <span style="color: blue;">8 reps & 2 sets</span></p>
                      <p>For Intermediate: <span style="color: blue;">12 reps & 3 sets</span></p>
                      <!-- Timer Component -->
                      <div class="timer-container">
                        <div class="timer-display" id="timer-crunch">00:00</div>
                        <div class="timer-controls">
                          <button class="timer-button start-btn" onclick="startTimer('crunch', 30)">Start</button>
                          <button class="timer-button reset-btn" onclick="resetTimer('crunch')">Reset</button>
                        </div>
                      </div>
                      <button class="add-to-profile" style="margin-top: 10px;">Perform</button>
                    </div>
                  </div>
              </div>
            </section>
            <!-- Modal-->
            <div id="exerciseModal" class="modal">
              <span class="close" onclick="closeModal()">&times;</span>
              <div class="modal-content" id="modalContent"></div>
            </div>
            <!-- Your JavaScript here -->
            <script>
              function openModal(card) {
                // Check if the card is unassigned
                if (card.classList.contains('unassigned')) {
                  return; // Don't open modal for unassigned exercises
                }

                const modal = document.getElementById("exerciseModal");
                const content = document.getElementById("modalContent");
                const exerciseId = card.querySelector('.timer-display').id.replace('timer-', '');

                // Clone the card content
                content.innerHTML = card.innerHTML;

                // Update timer display in modal when original timer updates
                const originalTimer = card.querySelector('.timer-display');
                const modalTimer = content.querySelector('.timer-display');
                const originalObserver = new MutationObserver((mutations) => {
                  modalTimer.textContent = originalTimer.textContent;
                });
                originalObserver.observe(originalTimer, { childList: true, characterData: true, subtree: true });

                // Sync button clicks between modal and original
                const modalStartBtn = content.querySelector('.start-btn');
                const modalResetBtn = content.querySelector('.reset-btn');
                modalStartBtn.onclick = () => {
                  card.querySelector('.start-btn').click();
                };
                modalResetBtn.onclick = () => {
                  card.querySelector('.reset-btn').click();
                };

                // Center the perform button
                const performBtn = content.querySelector('.add-to-profile');
                if (performBtn) {
                  performBtn.style.display = 'block';
                  performBtn.style.margin = '10px auto';
                  performBtn.style.width = 'fit-content';
                }

                modal.style.display = "block";
              }

              function closeModal() {
                document.getElementById("exerciseModal").style.display = "none";
              }
            </script>

            <!-- Exercise Demonstrations Section -->
            <div id="weight-reducing" class="exercise-week"
              style="padding: 80px 20px; text-align: center; background-color: #f5f5f5">
              <div class="section-header">
                <h2>Exercises for Weight Reducing</h2>
              </div>
              <div class="feature-grid">
                <h2>Chest Workout</h2>
              </div>
              <div class="feature-card" onclick="openModal(this)">
                <h3>Decline Press</h3>
                <img src="gifs/benchd.gif" alt="DB Side Raise" style="width: 100%; border-radius: 5px; margin: 15px 0;">
                <p>For Beginner: <span style="color: blue;">8 reps & 1-2 sets</span></p>
                <p>For Intermediate: <span style="color: blue;">10 reps & 1-3 sets</span></p>
                <!-- Timer Component -->
                <div class="timer-container">
                  <div class="timer-display" id="timer-benchd">00:00</div>
                  <div class="timer-controls">
                    <button class="timer-button start-btn" onclick="startTimer('benchd', 30)">Start</button>
                    <button class="timer-button reset-btn" onclick="resetTimer('benchd')">Reset</button>
                  </div>
                </div>
                <button class="add-to-profile" style="margin-top: 10px;">Perform</button>
              </div>

              <div class="feature-card" onclick="openModal(this)">
                <h3>Dumbbell Press</h3>
                <img src="gifs/incline press.gif" alt="incline press"
                  style="width: 100%; border-radius: 5px; margin: 15px 0; height: 265px;">
                <p>For Beginner: <span style="color: blue;">8 reps & 1-2 sets</span></p>
                <p>For Intermediate: <span style="color: blue;">10 reps & 1-3 sets</span></p>
                <!-- Timer Component -->
                <div class="timer-container">
                  <div class="timer-display" id="timer-incline press">00:00</div>
                  <div class="timer-controls">
                    <button class="timer-button start-btn" onclick="startTimer('incline press', 30)">Start</button>
                    <button class="timer-button reset-btn" onclick="resetTimer('incline press')">Reset</button>
                  </div>
                </div>
                <button class="add-to-profile" style="margin-top: 10px;">Perform</button>
              </div>
              <div class="feature-card" onclick="openModal(this)">
                <h3>Dumbbell Fly</h3>
                <img src="gifs/a dbfly.gif" alt="a dbfly" style="width: 100%; border-radius: 5px; margin: 15px 0;">
                <p>For Beginner: <span style="color: blue;">8 reps & 1-2 sets</span></p>
                <p>For Intermediate: <span style="color: blue;">10 reps & 1-3 sets</span></p>
                <!-- Timer Component -->
                <div class="timer-container">
                  <div class="timer-display" id="timer-a dbfly">00:00</div>
                  <div class="timer-controls">
                    <button class="timer-button start-btn" onclick="startTimer('a dbfly', 30)">Start</button>
                    <button class="timer-button reset-btn" onclick="resetTimer('a dbfly')">Reset</button>
                  </div>
                </div>
                <button class="add-to-profile" style="margin-top: 10px;">Perform</button>
              </div>
              <div class="feature-card" onclick="openModal(this)">
                <h3>Incline Bench Press</h3>
                <img src="gifs/benchi.gif" alt="DB Side Raise" style="width: 100%; border-radius: 5px; margin: 15px 0;">
                <p>For Beginner: <span style="color: blue;">8 reps & 1-2 sets</span></p>
                <p>For Intermediate: <span style="color: blue;">10 reps & 1-3 sets</span></p>
                <!-- Timer Component -->
                <div class="timer-container">
                  <div class="timer-display" id="timer-benchi">00:00</div>
                  <div class="timer-controls">
                    <button class="timer-button start-btn" onclick="startTimer('benchi', 30)">Start</button>
                    <button class="timer-button reset-btn" onclick="resetTimer('benchi')">Reset</button>
                  </div>
                </div>
                <button class="add-to-profile" style="margin-top: 10px;">Perform</button>
              </div>
              <div id="weight-reducing" class="exercise-week"
                style="padding: 80px 20px; text-align: center; background-color: #f5f5f5">
                <div class="section-header">
                  <h2>Exercises for Weight Reducing</h2>
                </div>
                <div class="feature-grid">
                  <h2>Biceps and Triceps Workout</h2>
                </div>
                <div class="feature-card" onclick="openModal(this)">
                  <h3>Barbell Curl</h3>
                  <img src="gifs/abarbell curl.gif" alt="DB Side Raise"
                    style="width: 100%; border-radius: 5px; margin: 15px 0;">
                  <p>For Beginner: <span style="color: blue;">8 reps & 1-2 sets</span></p>
                  <p>For Intermediate: <span style="color: blue;">10 reps & 1-3 sets</span></p>
                  <!-- Timer Component -->
                  <div class="timer-container">
                    <div class="timer-display" id="timer-abarbell curl">00:00</div>
                    <div class="timer-controls">
                      <button class="timer-button start-btn" onclick="startTimer('abarbell curl', 30)">Start</button>
                      <button class="timer-button reset-btn" onclick="resetTimer('abarbell curl')">Reset</button>
                    </div>
                  </div>
                  <button class="add-to-profile" style="margin-top: 10px;">Perform</button>
                </div>
                <div class="feature-card" onclick="openModal(this)">
                  <h3>DB Side Raise</h3>
                  <img src="gifs/s raise.gif" alt="DB Side Raise"
                    style="width: 100%; border-radius: 5px; margin: 15px 0; height: 265px;">
                  <p>For Beginner: <span style="color: blue;">8 reps & 1-2 sets</span></p>
                  <p>For Intermediate: <span style="color: blue;">10 reps & 1-3 sets</span></p>
                  <!-- Timer Component -->
                  <div class="timer-container">
                    <div class="timer-display" id="timer-db-side-raise">00:00</div>
                    <div class="timer-controls">
                      <button class="timer-button start-btn" onclick="startTimer('db-side-raise', 30)">Start</button>
                      <button class="timer-button reset-btn" onclick="resetTimer('db-side-raise')">Reset</button>
                    </div>
                  </div>
                  <button class="add-to-profile" style="margin-top: 10px;">Perform</button>
                </div>
                <div class="feature-card" onclick="openModal(this)">
                  <h3>DB Overhead Extn</h3>
                  <img src="gifs/aoverhead.gif" alt="Squat demonstration"
                    style="width: 100%; border-radius: 5px; margin: 15px 0; height:270px;">
                  <p>For Beginner: <span style="color: blue;">8 reps & 2 sets</span></p>
                  <p>For Intermediate: <span style="color: blue;">12 reps & 3 sets</span></p>
                  <!-- Timer Component -->
                  <div class="timer-container">
                    <div class="timer-display" id="timer-aoverhead">00:00</div>
                    <div class="timer-controls">
                      <button class="timer-button start-btn" onclick="startTimer('aoverhead', 30)">Start</button>
                      <button class="timer-button reset-btn" onclick="resetTimer('aoverhead')">Reset</button>
                    </div>
                  </div>
                  <button class="add-to-profile" style="margin-top: 10px;">Perform</button>
                </div>
                <div class="feature-card" onclick="openModal(this)">
                  <h3>Preacher Curl</h3>
                  <img src="gifs/abar preacher.gif" alt="Squat demonstration"
                    style="width: 100%; border-radius: 5px; margin: 15px 0;">
                  <p>For Beginner: <span style="color: blue;">8 reps & 2 sets</span></p>
                  <p>For Intermediate: <span style="color: blue;">12 reps & 3 sets</span></p>
                  <!-- Timer Component -->
                  <div class="timer-container">
                    <div class="timer-display" id="timer-abar preacher">00:00</div>
                    <div class="timer-controls">
                      <button class="timer-button start-btn" onclick="startTimer('abar preacher', 30)">Start</button>
                      <button class="timer-button reset-btn" onclick="resetTimer('abar preacher')">Reset</button>
                    </div>
                  </div>
                  <button class="add-to-profile" style="margin-top: 10px;">Perform</button>
                </div>
                <div class="feature-card" onclick="openModal(this)">
                  <h3>Triceps Push Down</h3>
                  <img src="gifs/atriceps.gif" alt="triceps" style="width: 100%; border-radius: 5px; margin: 15px 0;">
                  <p>For Beginner: <span style="color: blue;">10 reps & 1-2 sets</span></p>
                  <p>For Intermediate: <span style="color: blue;">12 reps & 3 sets</span></p>
                  <!-- Timer component-->
                  <div class="timer-container">
                    <div class="timer-display" id="timer-atriceps">00:00</div>
                    <div class="timer-controls">
                      <button class="timer-button start-btn" onclick="startTimer('atriceps', 30)">Start</button>
                      <button class="timer-button reset-btn" onclick="resetTimer('atriceps')">Reset</button>
                    </div>
                  </div>
                  <button class="add-to-profile" style="margin-top: 10px;">Perform</button>
                </div>
                <div id="weight-reducing" class="exercise-week"
                  style="padding: 80px 20px; text-align: center; background-color: #f5f5f5">
                  <div class="section-header">
                    <h2>Exercises for Weight Reducing</h2>
                  </div>
                  <div class="feature-grid">
                    <h2>Back Workout</h2>
                  </div>
                  <div class="feature-card" onclick="openModal(this)">
                    <h3>DB Row</h3>
                    <img src="gifs/db row.gif" alt="DB Side Raise"
                      style="width: 100%; border-radius: 5px; margin: 15px 0;">
                    <p>For Beginner: <span style="color: blue;">8 reps & 1-2 sets</span></p>
                    <p>For Intermediate: <span style="color: blue;">10 reps & 1-3 sets</span></p>
                    <!-- Timer Component -->
                    <div class="timer-container">
                      <div class="timer-display" id="timer-db row">00:00</div>
                      <div class="timer-controls">
                        <button class="timer-button start-btn" onclick="startTimer('db row', 30)">Start</button>
                        <button class="timer-button reset-btn" onclick="resetTimer('db row')">Reset</button>
                      </div>
                    </div>
                    <button class="add-to-profile" style="margin-top: 10px;">Perform</button>
                  </div>
                  <div class="feature-card" onclick="openModal(this)">
                    <h3>DB Pull Over</h3>
                    <img src="gifs/adb pullover.gif" alt="triceps"
                      style="width: 100%; border-radius: 5px; margin: 15px 0;">
                    <p>For Beginner: <span style="color: blue;">10 reps & 1-2 sets</span></p>
                    <p>For Intermediate: <span style="color: blue;">12 reps & 3 sets</span></p>
                    <!-- Timer component-->
                    <div class="timer-container">
                      <div class="timer-display" id="timer-adb pullover">00:00</div>
                      <div class="timer-controls">
                        <button class="timer-button start-btn" onclick="startTimer('adb pullover', 30)">Start</button>
                        <button class="timer-button reset-btn" onclick="resetTimer('adb pullover')">Reset</button>
                      </div>
                    </div>
                    <button class="add-to-profile" style="margin-top: 10px;">Perform</button>
                  </div>
                  <div class="feature-card" onclick="openModal(this)">
                    <h3>Lat Pulldown</h3>
                    <img src="gifs/alat.gif" alt="triceps" style="width: 100%; border-radius: 5px; margin: 15px 0;">
                    <p>For Beginner: <span style="color: blue;">10 reps & 1-2 sets</span></p>
                    <p>For Intermediate: <span style="color: blue;">12 reps & 3 sets</span></p>
                    <!-- Timer component-->
                    <div class="timer-container">
                      <div class="timer-display" id="timer-alat">00:00</div>
                      <div class="timer-controls">
                        <button class="timer-button start-btn" onclick="startTimer('alat', 30)">Start</button>
                        <button class="timer-button reset-btn" onclick="resetTimer('alat')">Reset</button>
                      </div>
                    </div>
                    <button class="add-to-profile" style="margin-top: 10px;">Perform</button>
                  </div>
                  <div class="feature-card" onclick="openModal(this)">
                    <h3>Upright Row</h3>
                    <img src="gifs/abup.gif" alt="triceps" style="width: 100%; border-radius: 5px; margin: 15px 0;">
                    <p>For Beginner: <span style="color: blue;">10 reps & 1-2 sets</span></p>
                    <p>For Intermediate: <span style="color: blue;">12 reps & 3 sets</span></p>
                    <!-- Timer component-->
                    <div class="timer-container">
                      <div class="timer-display" id="timer-abup">00:00</div>
                      <div class="timer-controls">
                        <button class="timer-button start-btn" onclick="startTimer('abup', 30)">Start</button>
                        <button class="timer-button reset-btn" onclick="resetTimer('abup')">Reset</button>
                      </div>
                    </div>
                    <button class="add-to-profile" style="margin-top: 10px;">Perform</button>
                  </div>
                  <div class="feature-card" onclick="openModal(this)">
                    <h3>Military Press</h3>
                    <img src="gifs/amilitary.gif" alt="triceps"
                      style="width: 100%; border-radius: 5px; margin: 15px 0;">
                    <p>For Beginner: <span style="color: blue;">10 reps & 1-2 sets</span></p>
                    <p>For Intermediate: <span style="color: blue;">12 reps & 3 sets</span></p>
                    <!-- Timer component-->
                    <div class="timer-container">
                      <div class="timer-display" id="timer-amilitary">00:00</div>
                      <div class="timer-controls">
                        <button class="timer-button start-btn" onclick="startTimer('amilitary', 30)">Start</button>
                        <button class="timer-button reset-btn" onclick="resetTimer('amilitary')">Reset</button>
                      </div>
                    </div>
                    <button class="add-to-profile" style="margin-top: 10px;">Perform</button>
                  </div>
                  <section id="exercises">
                    <div id="body-building" class="exercise-week"
                      style="padding: 80px 20px; text-align: center; background-color: #f5f5f5">
                      <div class="section-header">
                        <h2>Exercises for Body Building</h2>
                      </div>
                      <h2> Legs Workout</h2>
                      <div class="feature-card" onclick="openModal(this)">
                        <h3>Squat</h3>
                        <img src="gifs/squat.gif" alt="Side Bend"
                          style="width: 100%; border-radius: 5px; margin: 15px 0; height:215px;">
                        <p>For Beginner: <span style="color: blue;">8 reps & 2 sets each side</span></p>
                        <p>For Intermediate: <span style="color: blue;">10 reps & 3 sets each side</span></p>
                        <!-- Timer Component -->
                        <div class="timer-container">
                          <div class="timer-display" id="timer-squat">00:00</div>
                          <div class="timer-controls">
                            <button class="timer-button start-btn" onclick="startTimer('squat', 30)">Start</button>
                            <button class="timer-button reset-btn" onclick="resetTimer('squat')">Reset</button>
                          </div>
                        </div>
                        <button class="add-to-profile" style="margin-top: 10px;">Perform</button>
                      </div>
                      <div class="feature-card" onclick="openModal(this)">
                        <h3>Calf Raises</h3>
                        <img src="gifs/acalf.gif" alt="Squat demonstration"
                          style="width: 100%; border-radius: 5px; margin: 15px 0;">
                        <p>For Beginner: <span style="color: blue;">8 reps & 2 sets</span></p>
                        <p>For Intermediate: <span style="color: blue;">12 reps & 3 sets</span></p>
                        <!-- Timer Component -->
                        <div class="timer-container">
                          <div class="timer-display" id="timer-acalf">00:00</div>
                          <div class="timer-controls">
                            <button class="timer-button start-btn" onclick="startTimer('acalf', 30)">Start</button>
                            <button class="timer-button reset-btn" onclick="resetTimer('acalf')">Reset</button>
                          </div>
                        </div>
                        <button class="add-to-profile" style="margin-top: 10px;">Add to My Profile</button>
                      </div>
                      <div class="feature-card" onclick="openModal(this)">
                        <h3>DB lunges</h3>
                        <img src="gifs/lungedb.gif" alt="seated"
                          style="width: 100%; border-radius: 5px; margin: 15px 0;">
                        <p>For Beginner: <span style="color: blue;">10 reps & 1-2 sets</span></p>
                        <p>For Intermediate: <span style="color: blue;">12 reps & 3 sets</span></p>
                        <!-- Timer Component-->
                        <div class="timer-container">
                          <div class="timer-display" id="timer-dblunge">00:00</div>
                          <div class="timer-controls">
                            <button class="timer-button start-btn" onclick="startTimer('dblunge', 30)">Start</button>
                            <button class="timer-button reset-btn" onclick="resetTimer('dblunge')">Reset</button>
                          </div>
                        </div>
                        <button class="add-to-profile" style="margin-top: 10px;">Perform</button>
                      </div>
                      <div class="feature-card" onclick="openModal(this)">
                        <h3>Stationary Bike</h3>
                        <img src="gifs/bikee.gif" alt="Stationary Bike demonstration"
                          style="width: 100%; border-radius: 5px; margin: 15px 0; height: 250px ;">
                        <p>For Beginner: <span style="color: blue;">10 minutes</span></p>
                        <p>For Intermediate: <span style="color: blue;">30 minutes</span></p>
                        <!-- Timer Component -->
                        <div class="timer-container">
                          <div class="timer-display" id="timer-stationary-bike">00:00</div>
                          <div class="timer-controls">
                            <button class="timer-button start-btn"
                              onclick="startTimer('stationary-bike', 600)">Start</button>
                            <button class="timer-button reset-btn"
                              onclick="resetTimer('stationary-bike')">Reset</button>
                          </div>
                        </div>
                        <button class="add-to-profile" style="margin-top: 10px;">Perform</button>
                      </div>
                      <div class="feature-card" onclick="openModal(this)">
                        <h3>Seated Leg curl</h3>
                        <img src="gifs/aseated.gif" alt="seated"
                          style="width: 100%; border-radius: 5px; margin: 15px 0;">
                        <p>For Beginner: <span style="color: blue;">10 reps & 1-2 sets</span></p>
                        <p>For Intermediate: <span style="color: blue;">12 reps & 3 sets</span></p>
                        <!-- Timer Component-->
                        <div class="timer-container">
                          <div class="timer-display" id="timer-aseated">00:00</div>
                          <div class="timer-controls">
                            <button class="timer-button start-btn" onclick="startTimer('aseated', 30)">Start</button>
                            <button class="timer-button reset-btn" onclick="resetTimer('aseated')">Reset</button>
                          </div>
                        </div>
                        <button class="add-to-profile" style="margin-top: 10px;">Perform</button>
                      </div>
                      <div class="feature-card" onclick="openModal(this)">
                        <h3>Lying Leg Curl</h3>
                        <img src="gifs/alying.gif" alt="Back row demonstration"
                          style="width: 100%; border-radius: 5px; margin: 15px 0;">
                        <p>For Beginner: <span style="color: blue;">8 reps & 2 sets</span></p>
                        <p>For Intermediate: <span style="color: blue;">12 reps & 3 sets</span></p>
                        <!-- Timer Component -->
                        <div class="timer-container">
                          <div class="timer-display" id="timer-alying">00:00</div>
                          <div class="timer-controls">
                            <button class="timer-button start-btn" onclick="startTimer('alying', 30)">Start</button>
                            <button class="timer-button reset-btn" onclick="resetTimer('alying')">Reset</button>
                          </div>
                        </div>
                        <button class="add-to-profile" style="margin-top: 10px;">Perform</button>
                      </div>
                      <div id="weight-reducing" class="exercise-week"
                        style="padding: 80px 20px; text-align: center; background-color: #f5f5f5">
                        <div class="section-header">
                          <h2>Exercises for Weight Reducing</h2>
                        </div>
                        <div class="feature-grid">
                          <h2>Abs Workout</h2>
                        </div>
                        <div class="feature-card" onclick="openModal(this)">
                          <h3>Side Bend</h3>
                          <img src="gifs/s bend.gif" alt="Side Bend"
                            style="width: 100%; border-radius: 5px; margin: 15px 0; height:230px;">
                          <p>For Beginner: <span style="color: blue;">8 reps & 2 sets each side</span></p>
                          <p>For Intermediate: <span style="color: blue;">10 reps & 3 sets each side</span></p>
                          <!-- Timer Component -->
                          <div class="timer-container">
                            <div class="timer-display" id="timer-side-bend">00:00</div>
                            <div class="timer-controls">
                              <button class="timer-button start-btn"
                                onclick="startTimer('side-bend', 30)">Start</button>
                              <button class="timer-button reset-btn" onclick="resetTimer('side-bend')">Reset</button>
                            </div>
                          </div>
                          <button class="add-to-profile" style="margin-top: 10px;">Perform</button>
                        </div>
                        <div class="feature-card" onclick="openModal(this)">
                          <h3>Figure Twister</h3>
                          <img src="gifs/russian.gif" alt="Side Bend"
                            style="width: 100%; border-radius: 5px; margin: 15px 0; height: 230px;">
                          <p>For Beginner: <span style="color: blue;">8 reps & 2 sets each side</span></p>
                          <p>For Intermediate: <span style="color: blue;">10 reps & 3 sets each side</span></p>
                          <!-- Timer Component -->
                          <div class="timer-container">
                            <div class="timer-display" id="timer-russian">00:00</div>
                            <div class="timer-controls">
                              <button class="timer-button start-btn" onclick="startTimer('russian', 30)">Start</button>
                              <button class="timer-button reset-btn" onclick="resetTimer('russian')">Reset</button>
                            </div>
                          </div>
                          <button class="add-to-profile" style="margin-top: 10px;">Perform</button>
                        </div>
                        <div class="feature-card" onclick="openModal(this)">
                          <h3>Crunch</h3>
                          <img src="gifs/acrunch.gif" alt="crunch"
                            style="width: 100%; border-radius: 5px; margin: 15px 0; height: 265px;">
                          <p>For Beginner: <span style="color: blue;">10 reps & 1-2 sets</span></p>
                          <p>For Intermediate: <span style="color: blue;">12 reps & 3 sets</span></p>
                          <!-- Timer component-->
                          <div class="timer-container">
                            <div class="timer-display" id="timer-acrunch">00:00</div>
                            <div class="timer-controls">
                              <button class="timer-button start-btn" onclick="startTimer('acrunch', 30)">Start</button>
                              <button class="timer-button reset-btn" onclick="resetTimer('acrunch')">Reset</button>
                            </div>
                          </div>
                          <button class="add-to-profile" style="margin-top: 10px;">Perform</button>
                        </div>
                  </section>
                  <!-- Modal-->
                  <div id="exerciseModal" class="modal">
                    <span class="close" onclick="closeModal()">&times;</span>
                    <div class="modal-content" id="modalContent"></div>
                  </div>
                  <!-- Your JavaScript here -->
                  <script>
                    function openModal(card) {
                      // Check if the card is unassigned
                      if (card.classList.contains('unassigned')) {
                        return; // Don't open modal for unassigned exercises
                      }

                      const modal = document.getElementById("exerciseModal");
                      const content = document.getElementById("modalContent");
                      const exerciseId = card.querySelector('.timer-display').id.replace('timer-', '');

                      // Clone the card content
                      content.innerHTML = card.innerHTML;

                      // Update timer display in modal when original timer updates
                      const originalTimer = card.querySelector('.timer-display');
                      const modalTimer = content.querySelector('.timer-display');
                      const originalObserver = new MutationObserver((mutations) => {
                        modalTimer.textContent = originalTimer.textContent;
                      });
                      originalObserver.observe(originalTimer, { childList: true, characterData: true, subtree: true });

                      // Sync button clicks between modal and original
                      const modalStartBtn = content.querySelector('.start-btn');
                      const modalResetBtn = content.querySelector('.reset-btn');
                      modalStartBtn.onclick = () => {
                        card.querySelector('.start-btn').click();
                      };
                      modalResetBtn.onclick = () => {
                        card.querySelector('.reset-btn').click();
                      };

                      // Center the perform button
                      const performBtn = content.querySelector('.add-to-profile');
                      if (performBtn) {
                        performBtn.style.display = 'block';
                        performBtn.style.margin = '10px auto';
                        performBtn.style.width = 'fit-content';
                      }

                      modal.style.display = "block";
                    }

                    function closeModal() {
                      document.getElementById("exerciseModal").style.display = "none";
                    }
                  </script>
                  <!-- Food Suggestions Section -->
                  <section id="food" style="padding: 80px 20px; text-align: center; background-color: white;">
                    <h2 style="margin-bottom: 40px; color: #333; font-size: 2.5em;">Meals Recommendation</h2>
                    <div class="meal-grid">
                      <div class="meal-card">
                        <h3>Pre-Workout Meals</h3>
                        <div class="meal-gallery">
                          <div class="gallery-container">
                            <div class="gallery-wrapper" id="preworkout-gallery">
                              <img src="./meals/peanutegg.jpg" class="gallery-image" alt="Banana with peanut butter"
                                style="display: block;">
                              <img src="./meals/sandwich.jpg" class="gallery-image" alt="Egg sandwich">
                              <img src="./meals/chicken.jpg" class="gallery-image" alt="Rice and chicken">
                              <img src="./meals/smoothieavocado.jpg" class="gallery-image" alt="Smoothie rich in carbs">
                            </div>
                            <button class="gallery-nav prev" onclick="navigateGallery('preworkout', -1)">❮</button>
                            <button class="gallery-nav next" onclick="navigateGallery('preworkout', 1)">❯</button>
                          </div>
                        </div>
                        <div class="meal-details">
                          <div class="meal-option">
                            <h5>🍌 Banana with Peanut Butter</h5>
                            <p><strong>Ingredients:</strong></p>
                            <ul class="ingredients-list">
                              <li>• 1 medium banana</li>
                              <li>• 2 tbsp natural peanut butter</li>
                              <li>• 1 slice whole grain bread (optional)</li>
                              <li>• Honey drizzle (optional)</li>
                            </ul>
                            <p><small>Eat 1-2 hours before workout</small></p>
                          </div>
                          <div class="meal-option">
                            <h5>🍚 Rice and Chicken</h5>
                            <p><strong>Ingredients:</strong></p>
                            <ul class="ingredients-list">
                              <li>• 1 cup brown rice</li>
                              <li>• 150g chicken breast</li>
                              <li>• Mixed vegetables</li>
                              <li>• Light seasoning</li>
                            </ul>
                            <p><small>Eat 2-3 hours before workout</small></p>
                          </div>
                        </div>
                      </div>

                      <div class="meal-card">
                        <h3>Post-Workout Meals</h3>
                        <div class="meal-gallery">
                          <div class="gallery-container">
                            <div class="gallery-wrapper" id="postworkout-gallery">
                              <img src="./meals/fish.jpg" class="gallery-image" alt="Grilled fish"
                                style="display: block;">
                              <img src="./meals/giniling.jpg" class="gallery-image" alt="Ground meat">
                              <img src="./meals/breast.jpg" class="gallery-image" alt="Chicken breast">
                              <img src="./meals/whey.jpg" class="gallery-image" alt="Whey protein shake">
                            </div>
                            <button class="gallery-nav prev" onclick="navigateGallery('postworkout', -1)">❮</button>
                            <button class="gallery-nav next" onclick="navigateGallery('postworkout', 1)">❯</button>
                          </div>
                        </div>
                        <div class="meal-details">
                          <div class="meal-option">
                            <h5>🐟 Grilled Fish with Rice</h5>
                            <p><strong>Ingredients:</strong></p>
                            <ul class="ingredients-list">
                              <li>• 200g fried fish </li>
                              <li>• 1 cup brown rice</li>
                              <li>• Steamed vegetables</li>
                              <li>• Lemon and herbs</li>
                            </ul>
                            <p><small>High in protein for muscle recovery</small></p>
                          </div>
                          <div class="meal-option">
                            <h5>🥤 Protein Recovery Shake</h5>
                            <p><strong>Ingredients:</strong></p>
                            <ul class="ingredients-list">
                              <li>• 1 scoop whey protein</li>
                              <li>• 1 banana</li>
                              <li>• 1 cup almond milk</li>
                              <li>• 1 tbsp honey</li>
                              <li>• Ice cubes</li>
                            </ul>
                            <p><small>Consume within 30 minutes post-workout</small></p>
                          </div>
                        </div>
                      </div>
                    </div>

                  </section>

                  <!-- Suggested Meals Section by ADMIN -->
                  <section id="suggested-meals" class="meals-section">
                    <h2>Personalized Meal Suggestions</h2>
                    <div class="meal-suggestions-grid">
                      <?php
                      $userId = $_SESSION['user_id'];
                      $suggestedMeals = $conn->prepare("
                          SELECT * FROM meal_suggestions 
                          WHERE user_id = ? 
                          ORDER BY created_at DESC
                      ");
                      $suggestedMeals->execute([$userId]);

                      while ($meal = $suggestedMeals->fetch(PDO::FETCH_ASSOC)) {
                        echo "<div class='meal-card'>";
                        echo "<div class='meal-image'>";
                        echo "<img src='{$meal['image_path']}' alt='{$meal['meal_name']}'>";
                        echo "<span class='admin-badge'>Suggested by Admin</span>";
                        echo "</div>";
                        echo "<div class='meal-info'>";
                        echo "<h3>{$meal['meal_name']}</h3>";
                        echo "<p>{$meal['description']}</p>";
                        echo "<span class='workout-type'>{$meal['workout_type']}</span>";
                        echo "</div>";
                        echo "</div>";
                      }
                      ?>
                    </div>
                  </section>

                  <!-- Add this CSS -->
                  <style>
                    .meal-suggestions-grid {
                      display: grid;
                      grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
                      gap: 20px;
                      padding: 20px 0;
                    }

                    .meal-card {
                      background: white;
                      border-radius: 8px;
                      overflow: hidden;
                      box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
                      transition: transform 0.2s;
                    }

                    .meal-card:hover {
                      transform: translateY(-5px);
                    }

                    .meal-image {
                      position: relative;
                      height: 200px;
                    }

                    .meal-image img {
                      width: 100%;
                      height: 100%;
                      object-fit: cover;
                    }

                    .admin-badge {
                      position: absolute;
                      top: 10px;
                      right: 10px;
                      background: #4CAF50;
                      color: white;
                      padding: 5px 10px;
                      border-radius: 20px;
                      font-size: 12px;
                    }

                    .meal-info {
                      padding: 15px;
                    }

                    .meal-info h3 {
                      margin: 0 0 10px 0;
                      color: #333;
                    }

                    .workout-type {
                      display: inline-block;
                      background: #f0f0f0;
                      padding: 5px 10px;
                      border-radius: 15px;
                      font-size: 12px;
                      color: #666;
                      margin-top: 10px;
                    }
                  </style>

                  <!-- Profile Section -->
                  <section id="profile" style="padding: 80px 20px; text-align: center; background-color: #f5f5f5">
                    <h2>My Profile</h2>

                    <div class="feature-grid">
                      <!-- My Approved Exercises Card -->
                      <div class="feature-card">
                        <h3>My Approved Exercises</h3>
                        <div style="padding: 20px; text-align: left;">
                          <div id="approved-exercises" style="max-height: 410px; overflow-y: auto;">
                            <!-- Exercises will be loaded here dynamically -->
                          </div>
                        </div>
                        <style>
                          .exercise-item {
                            padding: 15px;
                            border-bottom: 1px solid #eee;
                            margin-bottom: 10px;
                            border-radius: 5px;
                            background-color: #fff;
                            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
                          }

                          .exercise-item h4 {
                            color: #333;
                            margin-bottom: 8px;
                            font-size: 1.1em;
                          }

                          .exercise-item p {
                            color: #666;
                            font-size: 0.9em;
                            margin: 5px 0;
                          }

                          .status-pending {
                            color: #ff9800 !important;
                            font-weight: bold;
                          }

                          .status-approved {
                            color: #4CAF50 !important;
                            font-weight: bold;
                          }

                          .status-rejected {
                            color: #f44336 !important;
                            font-weight: bold;
                          }
                        </style>
                      </div>

                      <!-- Personal Information Card -->
                      <div class="feature-card">
                        <h3>Personal Information</h3>
                        <form id="profileForm" style="padding: 20px; text-align: left;">
                          <div style="margin-bottom: 15px;">
                            <label>Full Name:</label>
                            <input type="text" id="fullName" name="fullName"
                              style="width: 100%; padding: 5px; margin-top: 5px; border-radius: 5px; border: 1px solid #ddd;"
                              disabled>
                          </div>
                          <div style="margin-bottom: 15px;">
                            <label>Age:</label>
                            <input type="number" id="age" name="age"
                              style="width: 100%; padding: 5px; margin-top: 5px; border-radius: 5px; border: 1px solid #ddd;"
                              disabled>
                          </div>
                          <div style="margin-bottom: 15px;">
                            <label>Fitness Level:</label>
                            <select id="fitnessLevel" name="fitnessLevel"
                              style="width: 100%; padding: 5px; margin-top: 5px; border-radius: 5px; border: 1px solid #ddd;"
                              disabled>
                              <option value="">Select Level</option>
                              <option value="Beginner">Beginner</option>
                              <option value="Intermediate">Intermediate</option>
                              <option value="Advanced">Advanced</option>
                            </select>
                          </div>
                          <p style="margin-top: 10px;">Beginner - Intermediate - Advanced</p>
                          <div style="margin-bottom: 15px;">
                            <label style="margin-top: 15px; display:block">Health Conditions:</label>
                            <textarea id="healthConditions" name="healthConditions"
                              style="width: 100%; padding: 5px; margin-top: 15px; border-radius: 5px; border: 1px solid #ddd; height: 60px;"
                              disabled></textarea>
                          </div>
                          <button type="button" onclick="editProfile()" id="editProfileBtn" class="cta-button"
                            style="width: 100%; margin-top: 15px;">Edit Profile</button>
                        </form>
                      </div>
                    </div>

                    <!-- My Progress Section -->
                    <section id="my-progress" style="margin-top: 40px;">
                      <h2>My Progress Bar</h2>
                      <div class="progress-container">
                        <div class="progress-header">
                          <span class="level-badge beginner">Beginner</span>
                          <span class="progress-text">0/300 points</span>
                        </div>
                        <div class="progress-wrapper">
                          <div class="progress-bar"></div>
                        </div>
                        <div class="calorie-container">
                          <div class="calorie-stats">
                            <div class="daily-calories">
                              <span class="daily-calories-text">Today: <?php echo number_format($todayCalories, 1); ?>
                                calories</span>
                              <span class="calories-text">Total calories burned: <span
                                  class="total-calories"><?php echo number_format($totalCalories, 1); ?></span></span>
                            </div>
                          </div>
                          <span class="congrats-text" style="display: none;">Congratulations! You've reached your daily
                            calorie goal!
                            🎉</span>
                        </div>
                      </div>
                    </section>
                  </section>

                  <!-- Contact Section -->
                  <section id="contact" style="padding: 80px 20px; text-align: center; background-color: #f5f5f5">
                    <h2>Contact Us</h2>
                    <div class="contact-info">
                      <div class="contact-item">
                        <i class="fas fa-phone" style="font-size: 48px; color: #ff4d4d; margin-bottom: 20px;"></i>
                        <h3>Call Us</h3>
                        <p><a href="tel:+639104936985" style="color: #333; text-decoration: none;">0910 493 6985</a></p>
                      </div>
                      <div class="contact-item">
                        <i class="fab fa-facebook" style="font-size: 48px; color: #1877f2; margin-bottom: 20px;"></i>
                        <h3>Follow Us</h3>
                        <p><a href="https://www.facebook.com/profile.php?id=100063801382933" target="_blank"
                            style="color: #1877f2; text-decoration: none;">Nelstar and Adam Fitness Gym</a></p>
                      </div>
                    </div>
                  </section>

                  <script>
                    function toggleMenu() {
                      const navLeft = document.querySelector('.nav-left');
                      navLeft.classList.toggle('active');
                    }

                    function toggleNotifications() {
                      const dropdown = document.getElementById('notificationsDropdown');
                      dropdown.style.display = dropdown.style.display === 'block' ? 'none' : 'block';
                    }

                    function checkForNewNotes() {
                      fetch('admin_notes.php')
                        .then(response => response.json())
                        .then(data => {
                          if (data.success) {
                            const notificationDot = document.querySelector('.notification-dot');
                            const dropdown = document.getElementById('notificationsDropdown');

                            // Show notification dot if there are unread notes
                            const hasUnreadNotes = data.notes.some(note => !note.is_read);
                            notificationDot.style.display = hasUnreadNotes ? 'block' : 'none';

                            // Update dropdown content
                            dropdown.innerHTML = data.notes.length ?
                              data.notes.map(note => {
                                // Convert the note content into a numbered list if it contains numbered items
                                const formattedContent = note.note_content.split('\n')
                                  .map(line => line.trim())
                                  .filter(line => line.length > 0)
                                  .map(line => {
                                    // Check if line starts with a number
                                    const match = line.match(/^(\d+\.)(.*)/);
                                    if (match) {
                                      return `<div class="list-item">
                        <span class="list-number">${match[1]}</span>
                        <span class="list-text">${match[2].trim()}</span>
                      </div>`;
                                    }
                                    return `<div class="list-item"><span class="list-text">${line}</span></div>`;
                                  })
                                  .join('');

                                return `
                  <div class="notification-item" data-note-id="${note.id}" ${!note.is_read ? 'style="background-color: #f0f0f0;"' : ''}>
                    <div class="note-content">${formattedContent}</div>
                    <div class="notification-time">${new Date(note.created_at).toLocaleString()}</div>
                  </div>
                `;
                              }).join('') :
                              '<div class="notification-item">No notifications</div>';

                            // Add click handlers to mark notes as read
                            document.querySelectorAll('.notification-item[data-note-id]').forEach(item => {
                              item.addEventListener('click', function () {
                                const noteId = this.dataset.noteId;
                                markNoteAsRead(noteId);
                                this.style.backgroundColor = 'white';
                              });
                            });
                          }
                        })
                        .catch(error => console.error('Error checking notes:', error));
                    }

                    function markNoteAsRead(noteId) {
                      fetch('admin_notes.php', {
                        method: 'PUT',
                        headers: {
                          'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({ note_id: noteId })
                      })
                        .then(response => response.json())
                        .then(data => {
                          if (data.success) {
                            checkForNewNotes(); // Refresh notifications
                          }
                        })
                        .catch(error => console.error('Error marking note as read:', error));
                    }

                    // Close notifications dropdown when clicking outside
                    document.addEventListener('click', function (event) {
                      const bell = document.querySelector('.notification-bell');
                      const dropdown = document.getElementById('notificationsDropdown');
                      if (!bell.contains(event.target) && dropdown.style.display === 'block') {
                        dropdown.style.display = 'none';
                      }
                    });

                    function handleLogout() {
                      fetch('logout.php')
                        .then(() => {
                          window.location.href = 'login.php';
                        })
                        .catch(error => {
                          console.error('Logout failed:', error);
                          window.location.href = 'login.php';
                        });
                    }

                    document.addEventListener('DOMContentLoaded', function () {
                      loadUserProfile();
                      loadApprovedExercises();
                      updateProgress();
                      //initializeGalleries();
                    });

                    function loadUserProfile() {
                      fetch('get_profile.php')
                        .then(response => response.json())
                        .then(data => {
                          if (data.success && data.profile) {
                            const profile = data.profile;
                            document.getElementById('fullName').value = profile.full_name || '';
                            document.getElementById('age').value = profile.age || '';
                            document.getElementById('fitnessLevel').value = profile.fitness_level || '';
                            document.getElementById('healthConditions').value = profile.health_conditions || '';

                            // Initially disable all fields
                            disableFields();
                          }
                        })
                        .catch(error => {
                          console.error('Error loading profile:', error);
                        });
                    }

                    function disableFields() {
                      const form = document.getElementById('profileForm');
                      const inputs = form.getElementsByTagName('input');
                      const select = form.getElementsByTagName('select')[0];
                      const textarea = form.getElementsByTagName('textarea')[0];

                      for (let input of inputs) {
                        input.disabled = true;
                      }
                      select.disabled = true;
                      textarea.disabled = true;
                    }

                    function enableFields() {
                      const form = document.getElementById('profileForm');
                      const inputs = form.getElementsByTagName('input');
                      const select = form.getElementsByTagName('select')[0];
                      const textarea = form.getElementsByTagName('textarea')[0];

                      for (let input of inputs) {
                        input.disabled = false;
                      }
                      select.disabled = false;
                      textarea.disabled = false;
                    }

                    function editProfile() {
                      const editBtn = document.getElementById('editProfileBtn');
                      if (editBtn.textContent === 'Edit Profile') {
                        // Enable editing
                        editBtn.textContent = 'Save Profile';
                        enableFields();
                      } else {
                        // Validate fields
                        const fullName = document.getElementById('fullName').value.trim();
                        const age = document.getElementById('age').value;
                        const fitnessLevel = document.getElementById('fitnessLevel').value;
                        const healthConditions = document.getElementById('healthConditions').value.trim();

                        if (!fullName) {
                          alert('Please enter your full name');
                          return;
                        }
                        if (!age) {
                          alert('Please enter your age');
                          return;
                        }
                        if (!fitnessLevel) {
                          alert('Please select your fitness level');
                          return;
                        }
                        if (!healthConditions) {
                          alert('Please enter your health conditions (or type "none" if none)');
                          return;
                        }

                        // Save profile
                        const profileData = {
                          fullName,
                          age,
                          fitnessLevel,
                          healthConditions
                        };

                        fetch('save_profile.php', {
                          method: 'POST',
                          headers: {
                            'Content-Type': 'application/json'
                          },
                          body: JSON.stringify(profileData)
                        })
                          .then(response => response.json())
                          .then(data => {
                            if (data.success) {
                              // Disable editing
                              editBtn.textContent = 'Edit Profile';
                              disableFields();
                              alert('Profile saved successfully!');
                            } else {
                              throw new Error(data.message || 'Failed to save profile');
                            }
                          })
                          .catch(error => {
                            console.error('Error:', error);
                            alert('Failed to save profile: ' + error.message);
                          });
                      }
                    }

                    // Load profile when page loads
                    document.addEventListener('DOMContentLoaded', loadApprovedExercises);

                    const timers = {};

                    function startTimer(exerciseId, duration) {
                      // Find the card that contains this timer
                      const timerDisplay = document.getElementById(`timer-${exerciseId}`);
                      const card = timerDisplay.closest('.feature-card');
                      
                      // Check if the card is unassigned
                      if (card && card.classList.contains('unassigned')) {
                        return; // Don't start timer for unassigned exercises
                      }

                      if (timers[exerciseId]?.interval) {
                        return; // Timer is already running
                      }

                      let timeLeft = duration;

                      if (!timers[exerciseId]) {
                        timers[exerciseId] = {
                          timeLeft: duration,
                          isRunning: false
                        };
                      }

                      timers[exerciseId].isRunning = true;
                      timers[exerciseId].interval = setInterval(() => {
                        if (timeLeft <= 0) {
                          clearInterval(timers[exerciseId].interval);
                          timerDisplay.textContent = "Time's up!";
                          // Optional: Play a sound when timer is done
                          const audio = new Audio('https://actions.google.com/sounds/v1/alarms/beep_short.ogg');
                          audio.play();
                          return;
                        }

                        const minutes = Math.floor(timeLeft / 60);
                        const seconds = timeLeft % 60;
                        timerDisplay.textContent = `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
                        timeLeft--;
                        timers[exerciseId].timeLeft = timeLeft;
                      }, 1000);
                    }

                    function pauseTimer(exerciseId) {
                      if (timers[exerciseId]?.interval) {
                        clearInterval(timers[exerciseId].interval);
                        timers[exerciseId].interval = null;
                        timers[exerciseId].isRunning = false;
                      }
                    }

                    function resetTimer(exerciseId) {
                      if (timers[exerciseId]) {
                        clearInterval(timers[exerciseId].interval);
                        const timerDisplay = document.getElementById(`timer-${exerciseId}`);
                        timerDisplay.textContent = "00:00";
                        timers[exerciseId] = {
                          timeLeft: 0,
                          isRunning: false,
                          interval: null
                        };
                      }
                    }

                    // Function to create a timer for an exercise
                    function createExerciseTimer(exerciseId, exerciseName, duration) {
                      return `
          <div class="timer-container">
            <div class="timer-display" id="timer-${exerciseId}">00:00</div>
            <div class="timer-controls">
              <button class="timer-button start-btn" onclick="startTimer('${exerciseId}', ${duration})">Start</button>
              <button class="timer-button pause-btn" onclick="pauseTimer('${exerciseId}')">Pause</button>
              <button class="timer-button reset-btn" onclick="resetTimer('${exerciseId}')">Reset</button>
            </div>
          </div>
        `;
                    }

                    function navigateGallery(galleryId, direction) {
                      const wrapper = document.getElementById(`${galleryId}-gallery`);
                      const images = wrapper.getElementsByClassName('gallery-image');
                      let currentIndex = -1;

                      // Find the currently displayed image
                      for (let i = 0; i < images.length; i++) {
                        if (images[i].style.display === 'block') {
                          currentIndex = i;
                          break;
                        }
                      }

                      // Calculate next index
                      let nextIndex;
                      if (direction > 0) {
                        nextIndex = (currentIndex + 1) % images.length;
                      } else {
                        nextIndex = (currentIndex - 1 + images.length) % images.length;
                      }

                      if (currentIndex !== -1) {
                        // Fade out current image
                        const currentImage = images[currentIndex];
                        currentImage.style.opacity = '0';

                        setTimeout(() => {
                          currentImage.style.display = 'none';

                          // Show and fade in next image
                          const nextImage = images[nextIndex];
                          nextImage.style.display = 'block';
                          // Force reflow
                          nextImage.offsetHeight;
                          nextImage.style.opacity = '1';
                        }, 300);
                      } else {
                        // If no image is displayed, show the first one
                        const nextImage = images[nextIndex];
                        nextImage.style.display = 'block';
                        nextImage.style.opacity = '1';
                      }
                    }

                    // Initialize galleries on page load
                    document.addEventListener('DOMContentLoaded', function () {
                      ['breakfast', 'preworkout', 'postworkout'].forEach(galleryId => {
                        const wrapper = document.getElementById(`${galleryId}-gallery`);
                        const images = wrapper.getElementsByClassName('gallery-image');

                        // Make sure first image is visible
                        if (images.length > 0) {
                          const firstImage = images[0];
                          firstImage.style.display = 'block';
                          firstImage.style.opacity = '1';
                        }

                        // Preload all images for smooth transitions
                        Array.from(images).forEach(img => {
                          if (!img.complete) {
                            img.style.opacity = '0';
                            img.onload = () => {
                              if (img.style.display === 'block') {
                                img.style.opacity = '1';
                              }
                            };
                          }
                        });
                      });
                    });

                    // Function to check exercise assignments and update button states
                    function checkAssignments() {
                      fetch('check_exercise_assignment.php')
                        .then(response => response.json())
                        .then(data => {
                          if (data.success) {
                            const assignments = data.assignments;
                            // Get all exercise buttons and cards
                            const buttons = document.querySelectorAll('.add-to-profile');
                            const cards = document.querySelectorAll('.feature-card');

                            // Disable all buttons and blur images first
                            buttons.forEach(button => {
                              button.disabled = true;
                              button.style.backgroundColor = '#ccc';
                              button.textContent = 'Perform';
                              
                              // Add unassigned class to parent card
                              const card = button.closest('.feature-card');
                              if (card) {
                                card.classList.add('unassigned');
                              }
                            });

                            // Enable buttons for assigned exercises and remove blur
                            assignments.forEach(assignment => {
                              const exerciseName = assignment.exercise_name;
                              const button = Array.from(buttons).find(btn => {
                                const card = btn.closest('.feature-card');
                                return card && card.querySelector('h3').textContent === exerciseName;
                              });

                              if (button) {
                                button.disabled = false;
                                button.style.backgroundColor = '#007bff';
                                button.textContent = 'Perform';
                                
                                // Remove unassigned class from parent card
                                const card = button.closest('.feature-card');
                                if (card) {
                                  card.classList.remove('unassigned');
                                }
                              }
                            });
                          }
                        })
                        .catch(error => console.error('Error:', error));
                    }

                    // Check assignments when page loads
                    document.addEventListener('DOMContentLoaded', checkAssignments);

                    function addToProfile(exerciseName) {
                      fetch('submit_exercise.php', {
                        method: 'POST',
                        headers: {
                          'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: 'exercise_name=' + encodeURIComponent(exerciseName)
                      })
                        .then(response => response.json())
                        .then(data => {
                          if (data.success) {
                            alert('Exercise added to your profile successfully!');
                            // Refresh the approved exercises list
                            loadApprovedExercises();
                          } else {
                            alert('Error: ' + data.message);
                          }
                        })
                        .catch(error => {
                          console.error('Error:', error);
                          alert('Failed to add exercise. Please try again.');
                        });
                    }

                    function loadNewExercises() {
                      // Load Body Building exercises
                      fetch('get_exercises.php?category=Body Building')
                        .then(response => response.json())
                        .then(exercises => {
                          const container = document.getElementById('body-building-dynamic');
                          container.innerHTML = ''; // Clear existing content
                          exercises.forEach(exercise => {
                            createExerciseCard(exercise, container);
                          });
                        })
                        .catch(error => console.error('Error:', error));

                      // Load Weight Reducing exercises
                      fetch('get_exercises.php?category=Weight Reducing')
                        .then(response => response.json())
                        .then(exercises => {
                          const container = document.getElementById('weight-reducing-dynamic');
                          container.innerHTML = ''; // Clear existing content
                          exercises.forEach(exercise => {
                            createExerciseCard(exercise, container);
                          });
                        })
                        .catch(error => console.error('Error:', error));
                    }

                    function createExerciseCard(exercise, container) {
                      const card = document.createElement('div');
                      card.className = 'feature-card';
                      card.innerHTML = `
          <h3>${exercise.title}</h3>
          <div class="exercise-image-container">
            <img src="${exercise.gif_path}" alt="${exercise.title} demonstration" loading="lazy">
          </div>
          <p>For Beginner: <span style="color: #007bff;">${exercise.beginner_reps} reps & ${exercise.beginner_sets} sets</span></p>
          <p>For Intermediate: <span style="color: #007bff;">${exercise.intermediate_reps} reps & ${exercise.intermediate_sets} sets</span></p>
          <div class="timer-container">
            <div class="timer-display" id="timer-${exercise.id}">00:00</div>
            <div class="timer-controls">
              <button class="timer-button start-btn" onclick="startTimer('${exercise.id}', 30)">Start</button>
              <button class="timer-button pause-btn" onclick="pauseTimer('${exercise.id}')">Pause</button>
              <button class="timer-button reset-btn" onclick="resetTimer('${exercise.id}')">Reset</button>
            </div>
          </div>
          <button class="add-to-profile" style="margin-top: 10px; background-color: #007bff; color: white; border: none; padding: 8px 16px; border-radius: 5px; cursor: pointer;" onclick="addToProfile('${exercise.title}')">Add to My Profile</button>
        `;
                      container.appendChild(card);
                    }

                    // Modify the DOMContentLoaded event listener
                    document.addEventListener('DOMContentLoaded', function () {
                      loadUserProfile();
                      loadApprovedExercises();
                      updateProgress();
                      loadNewExercises(); // Add this line to load new exercises
                      checkForNewNotes();
                      // Check for new notes every minute
                      setInterval(checkForNewNotes, 60000);

                      // Refresh exercises every 30 seconds
                      setInterval(loadNewExercises, 30000);
                    });

                    function loadApprovedExercises() {
                      fetch('get_approved_exercises.php')
                        .then(response => response.json())
                        .then(data => {
                          const container = document.getElementById('approved-exercises');
                          if (data.success && data.exercises && data.exercises.length > 0) {
                            container.innerHTML = data.exercises.map(exercise => {
                              const status = exercise.status.toLowerCase();
                              const statusClass = status === 'pending' ? 'status-pending' :
                                status === 'approved' ? 'status-approved' :
                                  'status-rejected';
                              const date = new Date(exercise.created_at).toLocaleDateString();
                              return `
                <div class="exercise-item">
                  <h4>${exercise.exercise_name}</h4>
                  <p>Status: <span class="${statusClass}">${exercise.status}</span></p>
                  <p>Requested on: ${date}</p>
                </div>
              `;
                            }).join('');
                          } else {
                            container.innerHTML = '<p style="text-align: center; color: #666;">No exercises found. Add exercises from the list above!</p>';
                          }
                          document.dispatchEvent(new Event('exercisesLoaded'));
                        })
                        .catch(error => {
                          console.error('Error:', error);
                          document.getElementById('approved-exercises').innerHTML =
                            '<p style="text-align: center; color: #f44336;">Failed to load exercises. Please try again later.</p>';
                        });
                    }

                    document.addEventListener('DOMContentLoaded', loadApprovedExercises);

                    document.querySelectorAll('.add-to-profile').forEach(button => {
                      const exerciseName = button.closest('.feature-card').querySelector('h3').textContent;
                      button.onclick = () => addToProfile(exerciseName);
                    });

                    function updateProgress() {
                      fetch('update_progress.php')
                        .then(response => response.json())
                        .then(data => {
                          if (data.success) {
                            const progressText = document.querySelector('.progress-text');
                            const progressBar = document.querySelector('.progress-bar');
                            const levelBadge = document.querySelector('.level-badge');
                            const caloriesText = document.querySelector('.calories-text');
                            const dailyCaloriesText = document.querySelector('.daily-calories-text');
                            const congratsText = document.querySelector('.congrats-text');

                            // Update progress text
                            progressText.textContent = `${data.points}/${data.next_level_points} points`;
                            caloriesText.textContent = `${data.calories_burned} calories burned`;
                            dailyCaloriesText.textContent = `Today: ${data.today_calories_burned} calories`;

                            // Update progress bar width
                            const progressPercentage = (data.points / data.next_level_points) * 100;
                            progressBar.style.width = `${Math.min(progressPercentage, 100)}%`;

                            // Update level badge
                            levelBadge.textContent = data.current_level;
                            levelBadge.className = `level-badge ${data.current_level.toLowerCase()}`;

                            // Show congratulatory text if goal is reached
                            if (data.calories_burned >= data.daily_goal) {
                              congratsText.style.display = 'block';
                            } else {
                              congratsText.style.display = 'none';
                            }

                          }
                        })
                        .catch(error => console.error('Error updating progress:', error));
                    }

                    // Add styles for progress bar
                    const style = document.createElement('style');
                    style.textContent = `
        .contact-info {
      display: flex;
      justify-content: center;
      gap: 40px;
      margin-top: 40px;
    }

    .contact-item {
      background: white;
      padding: 30px;
      border-radius: 10px;
      box-shadow: 0 4px 6px rgba(0,0,0,0.1);
      min-width: 250px;
    }

    .contact-item h3 {
      color: #333;
      margin-bottom: 15px;
      font-size: 1.5em;
    }

    .contact-item p {
      color: #666;
      font-size: 1.2em;
    }

    .progress-container {
      background: white;
      padding: 20px;
      border-radius: 10px;
          box-shadow: 0 0 10px rgba(0,0,0,0.1);
          margin: 20px auto;
          max-width: 600px;
        }
        .progress-header {
          display: flex;
          align-items: center;
          margin-bottom: 15px;
        }
        .progress-wrapper {
          background-color: #f0f0f0;
          border-radius: 20px;
          height: 20px;
          overflow: hidden;
          margin: 10px 0;
        }
        .progress-bar {
          height: 100%;
          width: 0;
          background: linear-gradient(90deg, #4CAF50, #8BC34A);
          transition: width 0.5s ease-in-out;
        }
        .calorie-container {
          margin-top: 15px;
          text-align: center;
        }
        .level-badge {
          display: inline-block;
          padding: 5px 15px;
          border-radius: 15px;
          color: white;
          font-weight: bold;
        }
        .level-badge.beginner {
          background-color: #4CAF50;
        }
        .level-badge.intermediate {
          background-color: #2196F3;
        }
        .level-badge.advanced {
          background-color: #9C27B0;
        }
        .progress-text {
          font-size: 14px;
          color: #4CAF50;
          font-weight: bold;
        }
        .calorie-stats {
          display: flex;
          flex-direction: column;
          align-items: center;
        }
        .daily-calories {
          display: flex;
          flex-direction: column;
          align-items: center;
        }
        .daily-calories-text {
          color: #28a745;
          font-size: 1.1em;
          font-weight: 500;
        }
        .congrats-text {
          display: block;
          text-align: center;
          font-size: 14px;
          color: #4CAF50;
          font-weight: bold;
        }
      `;
                    document.head.appendChild(style);

                  </script>

                  <!-- Add help button and tooltip -->
                  <button class="help-btn" onclick="toggleHelp()">?</button>
                  <div class="help-tooltip" id="helpTooltip">
                    <h4>Instructions</h4>
                    <p>1. Choose your preferred exercise category: Body Building or Weight Loss</p>
                    <p>2. If the perform is gray that's means its still temporary lock wait for the admin to approve it
                    </p>
                    <p>3. Click "Perform" to track your progress once approved by the admin so both of the progress bar
                      will
                      increase</p>
                    <p>4. Follow the instruction of the exercises</p>
                    <p>5. Stay consistent with your workout routine!</p>
                    <p>6. If you have any questions or need help, please contact the gym manager.</p>
                  </div>

                  <script>
                    function toggleHelp() {
                      document.getElementById('helpTooltip').classList.toggle('show');
                    }
                  </script>

                  <!-- Place scripts at the end of body -->
                  <script src="scripts.js"></script>
                  <script src="progress.js"></script>
                  <script>
                    // Functions for handling exercise display
                    function showExercises(category) {
                      // Hide all sections first
                      document.getElementById('body-building-section').style.display = 'none';
                      document.getElementById('weight-reducing-section').style.display = 'none';

                      // Show the selected section
                      if (category === 'body-building') {
                        document.getElementById('body-building-section').style.display = 'block';
                        loadCategoryExercises('Body Building', 'body-building-exercises');
                      } else {
                        document.getElementById('weight-reducing-section').style.display = 'block';
                        loadCategoryExercises('Weight Reducing', 'weight-reducing-exercises');
                      }

                      // Scroll to the exercises section
                      document.getElementById(category + '-section').scrollIntoView({ behavior: 'smooth' });
                    }

                    function loadCategoryExercises(category, containerId) {
                      fetch('get_exercises.php?category=' + encodeURIComponent(category))
                        .then(response => response.json())
                        .then(exercises => {
                          const container = document.getElementById(containerId);
                          container.innerHTML = ''; // Clear existing content
                          exercises.forEach(exercise => {
                            createExerciseCard(exercise, container);
                          });
                        })
                        .catch(error => console.error('Error:', error));
                    }

                    // Add hover effects to class cards
                    document.addEventListener('DOMContentLoaded', function () {
                      loadUserProfile();
                      loadApprovedExercises();
                      updateProgress();

                      // Add hover effects to class cards
                      document.querySelectorAll('.class-card').forEach(card => {
                        card.addEventListener('mouseover', function () {
                          this.style.transform = 'translateY(-5px)';
                          this.style.transition = 'transform 0.3s ease';
                        });
                        card.addEventListener('mouseout', function () {
                          this.style.transform = 'translateY(0)';
                        });
                      });
                    });
                  </script>
                  <script>
                    function toggleMobileMenu() {
                      document.querySelector('.mobile-hamburger').classList.toggle('active');
                      document.querySelector('.mobile-nav-menu').classList.toggle('active');
                    }

                    // Close menu when clicking a link
                    // Close menu when clicking outside
                    document.addEventListener('click', function (e) {
                      const hamburger = document.querySelector('.hamburger');
                      const sidebar = document.querySelector('.sidebar');

                      if (!hamburger.contains(e.target) && !sidebar.contains(e.target)) {
                        hamburger.classList.remove('active');
                        sidebar.classList.remove('active');
                      }
                    });

                    // Close menu when clicking a menu item
                    document.querySelectorAll('.nav-item').forEach(item => {
                      item.addEventListener('click', () => {
                        const hamburger = document.querySelector('.hamburger');
                        const sidebar = document.querySelector('.sidebar');

                        hamburger.classList.remove('active');
                        sidebar.classList.remove('active');
                      });
                    });
                  </script>
</body>

</html>