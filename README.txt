SA FASHION - BEGINNER PROJECT
================================

1) Install XAMPP and start Apache + MySQL.
2) Copy the whole sa_fashion folder into: C:\xampp\htdocs\
3) Open phpMyAdmin: http://localhost/phpmyadmin
4) Import database.sql (it creates the sa_fashion database and users table).
5) Check config.php. Default XAMPP database username is root and password is blank.
6) Install Composer (https://getcomposer.org/) if you want email OTP.
   Open Command Prompt in this folder and run:
       composer install
   (Or: composer require phpmailer/phpmailer)
7) Open send_otp.php and replace:
       YOUR_GMAIL@gmail.com
       YOUR_GOOGLE_APP_PASSWORD
   with your Gmail address and a Google App Password. Do not use your normal Gmail password.
   Enable 2-Step Verification on that Google account before creating an App Password.
8) Visit:
       http://localhost/sa_fashion/index.html

IMPORTANT:
- This is a learning/demo project, not a production-ready shop.
- Product details are stored in products_data.php, not in the database.
- Cart data is stored in the PHP session; it is not a real checkout/payment system.
- Keep SMTP passwords private. Never upload them to a public GitHub repository.
- Use HTTPS, CSRF protection, rate limits, stronger validation and secure deployment settings before publishing a real store.
- Images are sample remote image links; replace them with your own licensed product photos.

HOW THE FILES CONNECT
---------------------
Browser opens index.html
  -> auth.js checks empty fields
  -> register_start.php stores temporary registration details
  -> send_otp.php creates OTP and sends email using PHPMailer/SMTP
  -> verify.html + verify.js collect the six digits
  -> verify_otp.php checks OTP and saves the new user in MySQL
  -> home.php checks the login session and displays the store

Login path:
  index.html -> auth.js -> login.php -> MySQL users table -> home.php

Store path:
  home.php / new_in.php -> products_data.php provides products
  shop.js -> api.php through AJAX
  api.php -> searches products and updates cart in PHP session
  style.css -> styles every page and the cart drawer

WHAT EACH IMPORTANT TECHNOLOGY DOES
------------------------------------
HTML: page structure and forms.
CSS: colors, layout, responsive design and product cards.
JavaScript/jQuery: reacts to clicks and typing in the browser.
AJAX: sends a request to PHP without reloading the page.
PHP: server-side work such as login, OTP and cart updates.
MySQL: permanently stores registered users.
SMTP/PHPMailer: sends the email verification code.


HOMEPAGE HERO SLIDESHOW
-----------------------
The home.php hero slideshow now uses your two supplied photos:
- assets/atik-hero-1.png (first slide)
- assets/atik-hero-2.png (second slide)

shop.js already controls the Previous/Next buttons and automatic slide change.
The original signup-page photo remains in assets/atik-hasan.png.
