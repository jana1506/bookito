<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About us</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Arial', sans-serif;
        }

        body {
            background-color: #f5f2e9;
            padding: 0;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            overflow: hidden; /* Prevent scrolling */
        }

        /* Header Styles */
        .main-header {
            background-color: #2c1a1d;
            color: #fff;
            padding: 15px 0;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .header-container {
            max-width: 1400px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 20px;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 24px;
            font-weight: bold;
            color: #f2d0a4;
            text-decoration: none;
        }

        .logo i {
            font-size: 28px;
        }

        .nav-menu {
            display: flex;
            list-style: none;
            gap: 30px;
        }

        .nav-menu li a {
            color: #fff;
            text-decoration: none;
            font-size: 16px;
            transition: color 0.3s ease;
            position: relative;
        }

        .nav-menu li a:after {
            content: '';
            position: absolute;
            width: 0;
            height: 2px;
            background: #f2d0a4;
            bottom: -5px;
            left: 0;
            transition: width 0.3s ease;
        }

        .nav-menu li a:hover {
            color: #f2d0a4;
        }

        .nav-menu li a:hover:after {
            width: 100%;
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .header-icon {
            color: #fff;
            font-size: 20px;
            position: relative;
            cursor: pointer;
            transition: color 0.3s ease;
        }

        .header-icon:hover {
            color: #f2d0a4;
        }

        .cart-count {
            position: absolute;
            top: -8px;
            right: -8px;
            background-color: #f2d0a4;
            color: #2c1a1d;
            font-size: 10px;
            font-weight: bold;
            width: 16px;
            height: 16px;
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        
        .main-content {
            flex: 1;
            padding: 30px 20px;
            overflow: auto;
        }

        .library-container {
            max-width: 1200px;
            margin: 0 auto;
            height: calc(100vh - 300px); 
        }

        .section-title {
            text-align: center;
            margin: 20px 0 40px;
            color: #3a2517;
            font-size: 32px;
            font-weight: bold;
            position: relative;
        }

        .section-title:after {
            content: "";
            position: absolute;
            bottom: -15px;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 3px;
            background-color: #d4a76a;
        }

       
        .footer {
            background-color: #2c1a1d;
            color: #fff;
            padding: 60px 20px 30px;
            position: relative;
            bottom: 210px;
        }

        .footer-container {
            max-width: 1200px;
            margin: auto;
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 40px;
        }

        .footer-column h3 {
            color: #f2d0a4;
            font-size: 20px;
            margin-bottom: 20px;
            position: relative;
        }

        .footer-column h3:after {
            content: '';
            position: absolute;
            left: 0;
            bottom: -10px;
            width: 40px;
            height: 2px;
            background-color: #f2d0a4;
        }

        .footer-links {
            list-style: none;
        }

        .footer-links li {
            margin-bottom: 12px;
        }

        .footer-links a {
            color: #a89a94;
            text-decoration: none;
            transition: color 0.3s ease;
            font-size: 14px;
        }

        .footer-links a:hover {
            color: #f2d0a4;
        }

        .footer-social {
            display: flex;
            gap: 15px;
            margin-top: 20px;
        }

        .footer-social a {
            display: flex;
            justify-content: center;
            align-items: center;
            width: 40px;
            height: 40px;
            background-color: #3d2a2e;
            color: #f2d0a4;
            border-radius: 50%;
            transition: all 0.3s ease;
        }

        .footer-social a:hover {
            background-color: #f2d0a4;
            color: #2c1a1d;
            transform: translateY(-3px);
        }

        .footer-bottom {
            text-align: center;
            padding-top: 40px;
            margin-top: 40px;
            border-top: 1px solid #3d2a2e;
            color: #a89a94;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <header class="main-header">
        <div class="header-container">
            <a href="#" class="logo">
                <i class="fas fa-book-open"></i>
                Bookitoo
            </a>
            <nav>
                <ul class="nav-menu">
                    <li><a href="homepage.php">Home</a></li>
                    <li><a href="index.php">Collection</a></li>
                    <li><a href="aboutus.php">About us</a></li>
                </ul>
            </nav>
            <div class="header-actions">
                <div class="header-icon">
                    <i class="fas fa-search"></i>
                </div>
                <div class="header-icon">
                    <i class="fas fa-user"></i>
                </div>
                <div class="header-icon">
                    <i class="fas fa-shopping-cart"></i>
                    <span class="cart-count">3</span>
                </div>
            </div>
        </div>
    </header>

    <main class="main-content">
        <div class="library-container">
            <h2 class="section-title">About us</h2>
            <div>
                <h3><pre>                     FireFlies</pre></h3>
                <pre>Ewan essam                            2305060</pre>
                <pre>Habiba Khamis                        2305062</pre>
                <pre>Jana mohamed                        2305053</pre>
                <pre>Kareem hamed                        2305019</pre>
                <br>
                <p>this a website about buying books we have a variety of books with different generes </p>
            </div>
        </div>
    </main>

    <footer class="footer">
        <div class="footer-container">
            <div class="footer-column">
                <h3>About BookHaven</h3>
                <ul class="footer-links">
                    <li><a href="aboutus.html">about us</a></li>
                    <li><a href="#">Blog</a></li>
                    <li><a href="#">Careers</a></li>
                    <li><a href="#">Press</a></li>
                    <li><a href="#">Contact Us</a></li>
                </ul>
            </div>
            <div class="footer-column">
                <h3>Customer Service</h3>
                <ul class="footer-links">
                    <li><a href="#">FAQ</a></li>
                    <li><a href="#">Shipping & Returns</a></li>
                    <li><a href="#">Payment Methods</a></li>
                    <li><a href="#">Gift Cards</a></li>
                    <li><a href="#">Help Center</a></li>
                </ul>
            </div>
            <div class="footer-column">
                <h3>Explore</h3>
                <ul class="footer-links">
                    <li><a href="#">New Releases</a></li>
                    <li><a href="#">Bestsellers</a></li>
                    <li><a href="#">Book Club Picks</a></li>
                    <li><a href="#">Author Events</a></li>
                    <li><a href="#">Gift Ideas</a></li>
                </ul>
            </div>
            <div class="footer-column">
                <h3>Connect With Us</h3>
                <p>Follow us on social media for updates, reading recommendations, and literary inspiration.</p>
                <div class="footer-social">
                    <a href="#"><i class="fab fa-facebook-f"></i></a>
                    <a href="#"><i class="fab fa-twitter"></i></a>
                    <a href="#"><i class="fab fa-instagram"></i></a>
                    <a href="#"><i class="fab fa-pinterest"></i></a>
                    <a href="#"><i class="fab fa-goodreads-g"></i></a>
                </div>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; 2025 BookHaven. All rights reserved. | Privacy Policy | Terms of Service</p>
        </div>
    </footer>
</body>
</html>