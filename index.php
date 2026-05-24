<?php

include('server.php');

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
$cart_items = [];
$subtotal = 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>bookito</title>

    <style>
        body {
            background: url('book bg2 copy.jpg') center/cover no-repeat;
            min-height: 100vh;
            margin: 0;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        

                /* to overlay img over kol haga */
                .overlay-image {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            left: 10px; 
            z-index: 3; 
            opacity: 1  ; /* transparancy */
            pointer-events: none; /* click through */ /*element doesnt react ll pointer events*/
            filter: drop-shadow(0 100px 30px rgba(0, 0, 0, 0.4));
        }

        .floating-books-container {
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      pointer-events: none;
      overflow: hidden;
      z-index: 1; /* Above overlay but below logo/sidebar */
    }

    .floating-book {
      position: absolute;
      width: 80px; 
      height: 120px; 
      animation: float 15s infinite linear;
      box-shadow: 0 5px 15px rgba(0,0,0,0.3);
      border-radius: 4px;
      background-size: cover; /* btkhly elsora tb2a 3la ad elktab */
      background-position: center;
      opacity: 0.9;
      z-index: 5;
    }

    .floating-book::before { top: 10px; }
    .floating-book::after { top: 25px; }

    @keyframes float {
      0%   { transform: translateY(100vh) rotate(0deg); } /*by3ml animation mn el top ll bottom*/
      100% { transform: translateY(-20vh) rotate(360deg); }
    }

    .center-squares {
        position: fixed;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        display: flex;
        gap: 40px;
        z-index: 5; 
    }
    
    .glass-square {
        background: rgba(255, 255, 255, 0.2);
        -webkit-backdrop-filter: blur(10px);
        backdrop-filter: blur(10px);
        border-radius: 20px;
        width: 180px;
        height: 180px;
        display: flex;
        justify-content: center;
        align-items: center;
        box-shadow: 0 8px 32px 0 rgba(255, 255, 255, 0.2);
        border: 1px solid rgba(255, 255, 255, 0.18);
        transition: all 0.3s ease;
        cursor: pointer;
        position: relative;
        z-index: 50;
        text-decoration: none;
        padding: 20px;
        margin:25px;
        top: 100px;
        

    }
    
    .glass-square:hover {
        transform: scale(1.05);
        background: rgba(255, 255, 255, 0.3);
    }
    
    .square-content {
        display: flex;
        flex-direction: column;
        align-items: center;
        color: white;
    }
    
    .square-content i {
        font-size: 60px;
        margin-bottom: 15px;
        text-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
    }
    
    .square-content span {
        font-size: 20px;
        font-weight: 500;
    }

    
            .glassy{
                background: linear-gradient(135deg , rgba(255,255,255,0.1), rgba(255,255,255,0.1));
                -webkit-backdrop-filter: blur(20px);
                backdrop-filter: blur(20px);
                box-shadow: 0  8px 32px 0 rgba(255, 255, 255, 0.37);
                border: 1px solid rgba(255, 255, 255, 0.18);
                border-radius: 30px;
                /*rectangle size*/
                padding: 30px 40px; 
                place-items:center ;
                transition: all 0.3s ease;
                width: 100%; 
                position: fixed; /* Sticks to viewport */
                top: 0; 
                left: 0; 
                max-width: none;
                z-index: 20; 
                transition: all 0.3s ease;
            }

            .logo {
                /**size**/
            width: 180px; 
            height: auto; 
            filter: drop-shadow(0 2px 4px rgba(0,0,0,0.2));
            /* 3shaaaaaaaan ytcantar: */
            display: block;
            margin: 0 auto;
        }



    </style>
    <!--icons font-->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    
    <img src="New Project (8).png" class="overlay-image" alt="Decorative overlay">

    <div class="sidebar">
        <div class="nav-item">
            <i class="fas fa-home"></i>
            <span class="nav-text">Home</span>
        </div>
        <div class="nav-item">
            <i class="fas fa-book"></i>
            <span class="nav-text">Our Books </span>
        </div>
        <div class="nav-item">
            <i class="fas fa-user"></i>
            <span class="nav-text">Account</span>
        </div>
    </div>
    <div class="glassy">
        <img src="bookito-logo.png" alt="Bookito Logo" class="logo">
    </div>

    <div class="floating-books-container" id="floatingBooks"></div>

    <div class="center-squares">
        <a href="acc.php" class="glass-square">
            <div class="square-content">
                <i class="fas fa-shopping-cart"></i>
                <span>Cart</span>
            </div>
        </a>
        <a href="books.php" class="glass-square">
            <div class="square-content">
                <i class="fas fa-book-open"></i>
                <span>Categories</span>
            </div>
        </a>
    </div>
    <script>
         const BOOK_IMAGES = [
      'Judge a book by its cover_.jpeg', 
      'The Hacker Playbook_ Practical Guide To Penetration Testing.jpeg', 
      'They Both Die At The End by Adam Silvera.jpeg', 
      'قوانين التحرر من الصراع النفسي_pdf.jpeg', 
      'Alice in Neverland_ A mixed fairytale retelling (Mirror Islands).jpeg'  ,
      '3616ff75-d471-4bf1-8e70-8fd33259a116.jpeg',
      '75a22621-628b-4aa8-b9bf-8602fa2d2256.jpeg',
      '54d87cc2-c449-4612-b512-c53a12f27e6e.jpeg',
      '10 True Crime Books That Will Keep You Up All Night Long.jpeg',
      '7 New Must-See Harry Potter Covers.jpeg',
      '6fdd1f7c-f470-477b-94d2-2e455a8821bb.jpeg',
      '2ea01e96-ad1e-443c-8c00-073bb9e2a33b.jpeg'
      ,'hungergames.jpeg'
      ,'_A Dark and Drowning Tide_ auf Englisch kaufen.jpeg'
      ,'5e6470c7-b7b5-446f-89fc-ede4d1505eb3.jpeg'
      ,'Dance of Thieves_ Mary E_ Pearson_ 1.jpeg',
      'dde183d1-ebf2-422f-8f93-b31ef32da897.jpeg',
      'Ethical Hacking - The Basics.jpeg',
      'Fearless_ The epic conclusion to the trilogy taking the world by storm! (Volume 3) (The Powerless Trilogy).jpeg',
      'HACKING _ PREMADE Book Cover _ Budget Book Covers _ Tech.jpeg',
      'Hacking APIs_ Breaking Web Application Programming Interfaces.jpeg',
      'harry book.jpeg',
      'Homepage.jpeg',
      'It Ends With Us - Colleen Hoover.jpeg',
      'No Longer Human.jpeg',
      'When We Were Still Human (A Eulogy for Our Humanity).jpeg'

    ];
        // Preload images
        BOOK_IMAGES.forEach(img => {
        new Image().src = `images/${img}`;
        });

        // CONFIG - Change these!
        const BOOK_COUNT = 35; // Number of books
        const MIN_SPEED = 10; // Minimum animation duration (seconds)
        const MAX_SPEED = 100; // Maximum animation duration
    
        // Generate floating books
        const container = document.getElementById('floatingBooks');
        
        for (let i = 0; i < BOOK_COUNT; i++) {
          const book = document.createElement('div');
          book.className = 'floating-book';
                 // shof elimages loaded wla l222
          console.log("Checking images...");
        BOOK_IMAGES.forEach(img => {
            const testImg = new Image();
            testImg.src = `images/${img}`;
            testImg.onload = () => console.log(`Loaded: ${img}`);
            testImg.onerror = () => console.error(`Failed to load: ${img}`);

        });

        const randomImage = BOOK_IMAGES[Math.floor(Math.random() * BOOK_IMAGES.length)]; //random selection of image 3n taree2 2no ydrb fe 3dd el images we y3ml roundup ll rkm
        book.style.backgroundImage = `url('images/${randomImage}')`;
          // Randomize properties
          book.style.left = Math.random() * 100 + 'vw'; // Randomize left position viewport width 
          book.style.top = Math.random() * 100 + 'vh';
          book.style.animationDuration = 10 + Math.random() * 10 + 's';
          book.style.animationDelay = Math.random() * 5 + 's';
          book.style.transform = `rotate(${Math.random() * 360}deg)`;

          
          container.appendChild(book);

          
        }
      </script>


</body>
</html>


