<!-- Navbar -->
<nav class="navbar navbar-expand-lg fixed-top px-4 py-3">
  <a class="navbar-brand me-4" href="index.php">ENGLAND SPORTS</a>
  <ul class="navbar-nav me-auto flex-row gap-3">
    <li class="nav-item"><a href="customers.php" class="nav-link highlighted-link">Customer</a></li>
    <li class="nav-item"><a href="stock.php" class="nav-link highlighted-link">Stock</a></li>
    <li class="nav-item"><a href="history.php" class="nav-link highlighted-link">History</a></li>
    <li class="nav-item"><a href="backup.php" class="nav-link highlighted-link">Backup</a></li>
    <li class="nav-item"><a href="profile.php" class="nav-link highlighted-link">Profile</a></li>
    <a href="logout.php" class="btn btn-danger btn-sm">Logout</a>

  </ul>
  <button class="btn btn-orange ms-3" data-bs-toggle="modal" data-bs-target="#addCustomerModal">+ Add Customer</button>
</nav>

<style>
    body {
        background-color: #f8f9fa;
        font-family: 'Segoe UI', sans-serif;
        padding-top: 70px; /* Space for fixed navbar */
    }

    .navbar {
        background-color: #1f2937 !important; /* Dark professional background */
        box-shadow: 0 2px 6px rgba(0,0,0,0.2);
        z-index: 9999;
    }

    .navbar-brand {
        color: #f59e0b !important; /* Soft orange */
        font-weight: 700;
        letter-spacing: 1px;
        font-size: 1.4rem;
    }

    .nav-link {
        color: #e5e7eb !important; /* Light gray */
        transition: 0.3s;
        font-weight: 500;
        padding: 8px 14px;
        border-radius: 6px;
    }

    .nav-link.highlighted-link {
        background: linear-gradient(135deg, #2563eb, #3b82f6); /* Blue gradient */
        color: #ffffff !important;
    }

    .nav-link.highlighted-link:hover {
        background: linear-gradient(135deg, #3b82f6, #2563eb);
        color: #ffffff !important;
        transform: scale(1.05);
        box-shadow: 0 4px 10px rgba(0,0,0,0.2);
    }

    .btn-orange {
        background-color: #f59e0b;
        color: #ffffff;
        font-weight: 600;
        border-radius: 8px;
        transition: 0.3s;
    }

    .btn-orange:hover {
        background-color: #d97706;
        color: #ffffff;
        transform: scale(1.05);
        box-shadow: 0 4px 10px rgba(0,0,0,0.2);
    }
</style>
