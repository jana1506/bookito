<?php
include('server.php'); ?>
    <?php if (count($errors) > 0): ?>
      <div class="error">
        <?php foreach ($errors as $error): ?>
            <p><?php echo $error; ?></p>
        <?php endforeach ?>
    </div>
<?php endif ?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Bookito Login and Signup</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: 'Georgia', serif;
    }
    
    body {
      display: flex;
      justify-content: center;
      align-items: center;
      height: 100vh;
      background: linear-gradient(rgba(54, 30, 16, 0.95), rgba(54, 30, 16, 0.9));               
      background-size: cover;
      overflow-x: hidden;
    }
    
    .library-environment {
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      pointer-events: none;
      z-index: -1;
    }
    
    .book-spines {
      position: absolute;
      bottom: 70px;
      left: 0;
      width: 100%;
      height: 150px;
      display: flex;
      justify-content: center;
      opacity: 0.7;
    }
    
    .book-spine {
      height: 100%;
      width: 25px;
      margin: 0 2px;
      background: linear-gradient(to right, rgba(0,0,0,0.1), rgba(0,0,0,0));
      position: relative;
    }
    
    .book-spine:nth-child(1) { height: 85%; background-color: #A52A2A; }
    .book-spine:nth-child(2) { height: 95%; background-color: #228B22; }
    .book-spine:nth-child(3) { height: 90%; background-color: #4169E1; }
    .book-spine:nth-child(4) { height: 80%; background-color: #800080; }
    .book-spine:nth-child(5) { height: 100%; background-color: #FF8C00; }
    .book-spine:nth-child(6) { height: 85%; background-color: #20B2AA; }
    .book-spine:nth-child(7) { height: 90%; background-color: #8B4513; }
    .book-spine:nth-child(8) { height: 80%; background-color: #4B0082; }
    .book-spine:nth-child(9) { height: 95%; background-color: #2F4F4F; }
    .book-spine:nth-child(10) { height: 85%; background-color: #9ACD32; }
    
    .bookshelf-container {
      position: relative;
      width: 350px;
      height: 450px;
      transition: all 0.8s ease;
      margin-bottom: 30px;
    }
    
    .light-effect {
      position: absolute;
      width: 700px;
      height: 700px;
      background: radial-gradient(circle, rgba(255,253,240,0.2) 0%, rgba(255,253,240,0) 70%);
      top: 50%;
      left: 50%;
      transform: translate(-50%, -50%);
      pointer-events: none;
      z-index: -1;
    }
    
    .book-container {
      perspective: 1500px;
      position: absolute;
      transition: all 0.8s ease;
      width: 350px;
      height: 450px;
    }
    
    .login-book {
      left: 0;
      z-index: 10;
      opacity: 1;
    }
    
    .signup-book {
      left: 100%;
      z-index: 5;
      opacity: 0;
      pointer-events: none;
    }
    
    .show-signup .login-book {
      left: -100%;
      opacity: 0;
      pointer-events: none;
    }
    
    .show-signup .signup-book {
      left: 0;
      opacity: 1;
      pointer-events: all;
    }
    
    .book {
      width: 350px;
      height: 450px;
      position: relative;
      transform-style: preserve-3d;
      transition: all 0.5s ease;
    }
    
    .cover {
      position: absolute;
      width: 100%;
      height: 100%;
      transform-origin: left;
      transform-style: preserve-3d;
      transition: transform 1s ease-in-out, box-shadow 0.5s ease;
      z-index: 2;
      border-radius: 5px 15px 15px 5px;
      overflow: hidden;
      display: flex;
      flex-direction: column;
      justify-content: center;
      align-items: center;
      color: white;
      text-align: center;
      padding: 20px;
      box-shadow: 
        10px 20px 40px rgba(0, 0, 0, 0.35),
        2px 0 15px rgba(0, 0, 0, 0.5) inset;
    }
    
    .book-container:hover .cover {
      box-shadow: 
        20px 30px 50px rgba(0, 0, 0, 0.4),
        2px 0 15px rgba(0, 0, 0, 0.5) inset;
    }
    
    .login-book .cover {
      background: linear-gradient(145deg, #5c1f10 0%, #8d3c22 100%);
      background-image: 
        linear-gradient(145deg, #5c1f10 0%, #8d3c22 100%),
        url('white-fine-leather-textured-background.jpg');
      background-blend-mode: multiply;
      background-size: cover;
    }
     
    .signup-book .cover {
      background: linear-gradient(145deg, #0c3b18 0%, #1c6e34 100%);
      background-image: 
        linear-gradient(145deg, #0c3b18 0%, #1c6e34 100%),
        url('white-fine-leather-textured-background.jpg');
      background-blend-mode: multiply;
      background-size: cover;
    }
    
    /* Spine effect */
    .cover::before {
      content: '';
      position: absolute;
      left: 0;
      top: 0;
      width: 30px;
      height: 100%;
      background: rgba(0, 0, 0, 0.2);
      border-right: 1px solid rgba(255, 255, 255, 0.1);
      box-shadow: inset -5px 0 10px rgba(0, 0, 0, 0.2);
    }
    
    /* Gold embossing effect */
    .cover::after {
      content: '';
      position: absolute;
      top: 15px;
      left: 50%;
      transform: translateX(-50%);
      width: 80%;
      height: 3px;
      background: linear-gradient(to right, 
        rgba(215, 175, 88, 0), 
        rgba(215, 175, 88, 0.5) 20%, 
        rgba(215, 175, 88, 0.8) 50%, 
        rgba(215, 175, 88, 0.5) 80%, 
        rgba(215, 175, 88, 0));
    }
    
    .cover h1 {
      font-size: 2.5em;
      margin-bottom: 20px;
      text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.5);
      font-family: 'Georgia', serif;
      position: relative;
    }
    
    /* Gold embossing effect for title */
    .cover h1::after {
      content: '';
      position: absolute;
      bottom: -10px;
      left: 50%;
      transform: translateX(-50%);
      width: 100%;
      height: 2px;
      background: linear-gradient(to right, 
        rgba(215, 175, 88, 0), 
        rgba(215, 175, 88, 0.7) 50%, 
        rgba(215, 175, 88, 0));
    }
    
    .cover p {
      font-size: 1.2em;
      margin-bottom: 30px;
      text-shadow: 1px 1px 3px rgba(0, 0, 0, 0.5);
      font-style: italic;
    }
    
    .cover .hover-instruction {
      font-size: 0.9em;
      margin-top: 40px;
      background: rgba(255, 255, 255, 0.2);
      padding: 10px 15px;
      border-radius: 20px;
      animation: pulse 2s infinite;
      box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
    }
    
    @keyframes pulse {
      0% { transform: scale(1); }
      50% { transform: scale(1.05); }
      100% { transform: scale(1); }
    }
    
    /* Page effects */
    .page {
      width: 100%;
      height: 100%;
      background: linear-gradient(to right, #f5f5f0 0%, #ffffff 5%, #ffffff 95%, #f5f5f0 100%);
      padding: 30px;
      border-radius: 3px 15px 15px 3px;
      box-shadow: 
        10px 20px 40px rgba(0, 0, 0, 0.3),
        -5px 0 15px rgba(0, 0, 0, 0.1) inset;
      z-index: 1;
      position: relative;
      overflow: hidden;
    }
    
    /* FIXED: Increased opacity and changed blend mode for paper texture */
    .page::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background-image: url('pastel-yellow-vignette-concrete-textured-background.jpg');
      background-blend-mode: soft-light;
      background-size: 200px;
      opacity: 0.5;  /* Increased from 0.1 to 0.3 */
      pointer-events: none;
    }
    
    /* Page edge effect */
    .page::after {
      content: '';
      position: absolute;
      right: 0;
      top: 0;
      width: 3px;
      height: 100%;
      background: linear-gradient(to left, 
        rgba(0, 0, 0, 0.1), 
        rgba(0, 0, 0, 0.05) 50%, 
        rgba(0, 0, 0, 0));
    }
    
    .page .content {
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      height: 100%;
      position: relative;
      z-index: 2;
    }
    
    /* Book lines effect */
    .page .content::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: repeating-linear-gradient(
        to bottom,
        transparent,
        transparent 24px,
        rgba(0, 0, 0, 0.05) 24px,
        rgba(0, 0, 0, 0.05) 25px
      );
      pointer-events: none;
      opacity: 0.5;
    }
    
    .page .content h2 {
      color: #333;
      text-align: center;
      margin-bottom: 25px;
      font-family: 'Georgia', serif;
      position: relative;
    }
    
    .page .content h2::after {
      content: '';
      position: absolute;
      bottom: -12px;
      left: 50%;
      transform: translateX(-50%);
      width: 50%;
      height: 1px;
      background: rgba(0, 0, 0, 0.2);
    }
    
    .page .content h2 span {
      font-size: 1.2em;
    }
    
    .login-book .content h2 span {
      color: #6c2713;
    }
    
    .signup-book .content h2 span {
      color: #155724;
    }
    
    .form {
      width: 100%;
      margin-bottom: 20px;
      position: relative;
    }
    
    .form .input-group {
      margin-bottom: 20px;
      position: relative;
    }
    
    .form input {
      width: 100%;
      padding: 12px 15px;
      border: 1px solid rgba(0, 0, 0, 0.2);
      border-radius: 4px;
      font-size: 1em;
      background-color: rgba(255, 255, 255, 0.8);
      transition: all 0.3s;
      font-family: 'Georgia', serif;
    }
    
    .form input:focus {
      outline: none;
      border-color: #6c2713;
      box-shadow: 0 0 8px rgba(108, 39, 19, 0.3);
    }
    
    .signup-book .form input:focus {
      border-color: #155724;
      box-shadow: 0 0 8px rgba(21, 87, 36, 0.3);
    }
    
    .form button {
      width: 100%;
      padding: 12px;
      color: white;
      border: none;
      border-radius: 4px;
      font-size: 1em;
      cursor: pointer;
      transition: all 0.3s;
      box-shadow: 0 4px 6px rgba(0, 0, 0, 0.15);
      font-family: 'Georgia', serif;
      position: relative;
      overflow: hidden;
    }
    
    .form button::after {
      content: '';
      position: absolute;
      top: 0;
      left: -100%;
      width: 100%;
      height: 100%;
      background: linear-gradient(
        to right,
        rgba(255, 255, 255, 0) 0%,
        rgba(255, 255, 255, 0.3) 50%,
        rgba(255, 255, 255, 0) 100%
      );
      transition: all 0.5s;
    }
    
    .form button:hover::after {
      left: 100%;
    }
    
    .login-form button {
      background: linear-gradient(to right, #5c1f10, #8d3c22);
    }
    
    .login-form button:hover {
      background: linear-gradient(to right, #6c2713, #9d4c32);
    }
    
    .signup-form button {
      background: linear-gradient(to right, #0c3b18, #1c6e34);
    }
    
    .signup-form button:hover {
      background: linear-gradient(to right, #155724, #2c7e44);
    }
    
    .switch-form {
      font-size: 0.9em;
      color: #555;
      cursor: pointer;
      margin-top: 15px;
      text-decoration: underline;
      transition: color 0.3s;
      font-family: 'Georgia', serif;
      font-style: italic;
    }
    
    .switch-form:hover {
      color: #000;
    }
    
    .social-icons {
      display: flex;
      margin-top: 20px;
    }
    
    .social-icons a {
      width: 40px;
      height: 40px;
      background: rgba(51, 51, 51, 0.9);
      color: white;
      border-radius: 50%;
      margin: 0 8px;
      display: flex;
      justify-content: center;
      align-items: center;
      text-decoration: none;
      transition: all 0.3s;
      box-shadow: 0 4px 6px rgba(0, 0, 0, 0.2);
    }
    
    .login-book .social-icons a:hover {
      background: #6c2713;
      transform: translateY(-3px);
      box-shadow: 0 7px 10px rgba(0, 0, 0, 0.3);
    }
    
    .signup-book .social-icons a:hover {
      background: #155724;
      transform: translateY(-3px);
      box-shadow: 0 7px 10px rgba(0, 0, 0, 0.3);
    }
    
    /* Hover to open like a book */
    .book-container:hover .cover {
      transform: rotateY(-140deg);
      transition: transform 1.2s ease-in-out, box-shadow 0.5s ease;
    }
    
    /* Add bookmark effect */
    .bookmark {
      position: absolute;
      top: -15px;
      right: 40px;
      width: 40px;
      height: 60px;
      background-color: #d9534f;
      border-radius: 0 0 3px 3px;
      box-shadow: 0 2px 5px rgba(0, 0, 0, 0.2);
      z-index: 3;
      transition: all 0.3s ease-out;
    }
    
    .book-container:hover .bookmark {
      top: -25px;
    }
    
    /* Bookshelf visual effect */
    .bookshelf {
      position: absolute;
      width: 800px;
      height: 30px;
      background: linear-gradient(to bottom, #5D4037 0%, #3E2723 100%);
      bottom: -50px;
      left: 50%;
      transform: translateX(-50%);
      border-radius: 5px;
      box-shadow: 0 10px 20px rgba(0,0,0,0.5);
    }
    
    .bookshelf:before {
      content: '';
      position: absolute;
      width: 100%;
      height: 20px;
      background: linear-gradient(to bottom, #4E342E 0%, #3E2723 100%);
      bottom: -20px;
      border-radius: 5px;
    }
    
    /* Book edge pages effect */
    .book-pages-edge {
      position: absolute;
      right: 0;
      top: 5px;
      bottom: 5px;
      width: 15px;
      background: #f5f5f0;
      border-radius: 0 2px 2px 0;
      transform: translateX(-5px) rotateY(15deg);
      transform-origin: left;
      z-index: -1;
      box-shadow: 1px 0 3px rgba(0,0,0,0.1);
      overflow: hidden;
    }
    
    .book-pages-edge::before {
      content: '';
      position: absolute;
      left: 0;
      top: 0;
      width: 100%;
      height: 100%;
      background: repeating-linear-gradient(
        to bottom,
        transparent,
        transparent 4px,
        rgba(0, 0, 0, 0.05) 4px,
        rgba(0, 0, 0, 0.05) 5px
      );
    }
    
    .book-container:hover .book-pages-edge {
      transform: translateX(15px) rotateY(0deg);
      opacity: 0.8;
    }
    
    @keyframes floatAnimation {
      0% { transform: translateY(0); }
      50% { transform: translateY(-10px); }
      100% { transform: translateY(0); }
    }
    
    .dust {
      position: absolute;
      width: 3px;
      height: 3px;
      background: rgba(255, 255, 255, 0.3);
      border-radius: 50%;
      pointer-events: none;
      animation: floatAnimation 8s infinite ease-in-out;
    }
  </style>
</head>
<body>
    
  <div class="library-environment">
    <div class="light-effect"></div>
    <div class="book-spines">
      <div class="book-spine"></div>
      <div class="book-spine"></div>
      <div class="book-spine"></div>
      <div class="book-spine"></div>
      <div class="book-spine"></div>
      <div class="book-spine"></div>
      <div class="book-spine"></div>
      <div class="book-spine"></div>
      <div class="book-spine"></div>
      <div class="book-spine"></div>
    </div>
  </div>

  <div class="bookshelf-container" id="bookshelf">
    <div class="book-container login-book">
      <div class="book">
        <div class="bookmark"></div>
        <div class="cover">
          <h1>Bookito</h1>
          <p>Your Gate to Knowledge</p>
          <img src="bookito bk (2).png" alt="Books illustration" class="cover-image" />
          <div class="hover-instruction">Hover to open</div>
        </div>
        <div class="page">
          <div class="content">
            <h2>Login to <br><span>bookito</span></h2>
            <form class="form login-form" action="login.php" method="post">
              <div class="input-group">
                <input type="email" name="email" placeholder="Email (name@address.format)" 
           pattern="[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$" 
           title="Please enter a valid email (name@address.format)" required>
              </div>
              <div class="input-group">
                <input type="password" placeholder="Password" required name="password">
              </div>
              <button type="submit" name="login">Login</button>
            </form>
            <div class="switch-form" id="goto-signup">Don't have an account? Sign up</div>
            <div class="social-icons">
              <a href="#" target="_blank"><i class="fab fa-facebook-f"></i></a>
              <a href="#" target="_blank"><i class="fab fa-instagram"></i></a>
              <a href="#" target="_blank"><i class="fab fa-twitter"></i></a>
            </div>
          </div>
        </div>
        <div class="book-pages-edge"></div>
      </div>
    </div>
    
    <div class="book-container signup-book">
      <div class="book">
        <div class="bookmark"></div>
        <div class="cover">
          <h1>Join Bookito</h1>
          <p>Start your reading journey</p>
          <img src="bookito bk (2).png" alt="Reading illustration" class="cover-image" />
          <div class="hover-instruction">Hover to open</div>
        </div>
        <div class="page">
          <div class="content">
            <h2>Sign up for <br><span>bookito</span></h2>
            <form class="form signup-form" action="login.php" method="post">
              <div class="input-group">
                <input type="text" placeholder="Full Name" required name="fullname">
              </div>
              <div class="input-group">
                <input type="email" name="email" placeholder="Email (name@address.format)"
           pattern="[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$"
           title="Please enter a valid email (name@address.format)" required>
              </div>
              <div class="input-group">
                <input type="password" placeholder="Password" required name="password">
              </div>
              
              <button type="submit" name="register">Create Account</button>
            </form>
            <div class="switch-form" id="goto-login">Already have an account? Login</div>
            <div class="social-icons">
              <a href="#" target="_blank"><i class="fab fa-facebook-f"></i></a>
              <a href="#" target="_blank"><i class="fab fa-instagram"></i></a>
              <a href="#" target="_blank"><i class="fab fa-twitter"></i></a>
            </div>
          </div>
        </div>
        <div class="book-pages-edge"></div>
      </div>
    </div>
    
    <div class="bookshelf"></div>
  </div>

  <script>
    document.addEventListener('DOMContentLoaded', function() {
      const bookshelf = document.getElementById('bookshelf');
      const gotoSignup = document.getElementById('goto-signup'); //refrence el signup part fo2
      const gotoLogin = document.getElementById('goto-login'); //same as above
      
      // Add dust particles
      for (let i = 0; i < 20; i++) {
        const dust = document.createElement('div');
        dust.className = 'dust';
        dust.style.left = Math.random() * 100 + '%';
        dust.style.top = Math.random() * 100 + '%';
        dust.style.opacity = Math.random() * 0.5 + 0.1;
        dust.style.animationDelay = Math.random() * 5 + 's';
        document.body.appendChild(dust);
      }
      
      gotoSignup.addEventListener('click', function() {
        bookshelf.classList.add('show-signup');
        playPageSound();
      });
      
      gotoLogin.addEventListener('click', function() {
        bookshelf.classList.remove('show-signup');
        playPageSound();
      });
      
      // Page turning sound effect
      function playPageSound() {
        const audio = new Audio();
        audio.volume =0.6;
        audio.src = 'book open.mp3';
        audio.play();
      }
      
      // Add hover sound effect
      const bookContainers = document.querySelectorAll('.book-container');
      bookContainers.forEach(container => {
        container.addEventListener('mouseenter', function() {
          setTimeout(playPageSound, 100);
        });
      });
    });
  </script>

  <script>
document.addEventListener('DOMContentLoaded', function() {
  // Email validation function
  function validateEmail(email) {
    const re = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;
    return re.test(String(email).toLowerCase());
  }

  // Validate on form submission
  const forms = document.querySelectorAll('form');
  forms.forEach(form => {
    form.addEventListener('submit', function(e) {
      const emailInput = this.querySelector('input[type="email"]');
      if (emailInput && !validateEmail(emailInput.value)) {
        e.preventDefault();
        alert('Please enter a valid email in name@address.format');
        emailInput.focus();
      }
    });
  });

  // Live validation as user types
  const emailFields = document.querySelectorAll('input[type="email"]');
  emailFields.forEach(field => {
    field.addEventListener('input', function() {
      if (this.value && !validateEmail(this.value)) {
        this.setCustomValidity('Please use name@address.format');
      } else {
        this.setCustomValidity('');
      }
    });
  });
});
</script>

</body>
</html>