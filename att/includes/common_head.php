<?php
// Common head links and minimal shared styles
?>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
<style>
    :root {
        --ios-primary: #007AFF;
        --ios-text-secondary: #86868b;
    }

    .bottom-nav {
        position: fixed;
        bottom: 0;
        left: 0;
        right: 0;
        background: white;
        box-shadow: 0 -2px 10px rgba(0, 0, 0, 0.1);
        z-index: 1000;
        padding: 5px 0;
    }

    .nav-item {
        padding: 8px 16px;
        text-align: center;
        color: var(--ios-text-secondary);
        text-decoration: none;
        border-radius: 20px;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .nav-item.active {
        color: var(--ios-primary);
        background: rgba(0, 122, 255, 0.1);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
    }

    .nav-icon {
        font-size: 1.4rem;
        display: block;
        margin-bottom: 4px;
        transition: transform 0.2s ease;
    }

    .nav-item:active .nav-icon {
        transform: scale(0.9);
    }

    .nav-label {
        font-size: 0.75rem;
        font-weight: 500;
        letter-spacing: -0.01em;
    }
</style>




